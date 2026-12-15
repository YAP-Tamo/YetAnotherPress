<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StripeShopService
{
    public static function settings(): array
    {
        return [
            'enabled' => SiteSetting::getValue('shop_enabled', '0') === '1',
            'has_secret_key' => self::getSecretKey() !== null,
            'has_webhook_secret' => self::getWebhookSecret() !== null,
            'shipping_fee_jpy' => max(0, (int) SiteSetting::getValue('shop_shipping_fee_jpy', '500')),
            'free_shipping_threshold_jpy' => max(0, (int) SiteSetting::getValue('shop_free_shipping_threshold_jpy', '5000')),
        ];
    }

    public static function getSecretKey(): ?string
    {
        return self::decryptSetting('stripe_secret_key_enc');
    }

    public static function getWebhookSecret(): ?string
    {
        return self::decryptSetting('stripe_webhook_secret_enc');
    }

    public static function saveSecretKey(string $plain): void
    {
        $plain = trim($plain);
        SiteSetting::setValue('stripe_secret_key_enc', $plain !== '' ? Crypt::encryptString($plain) : '');
    }

    public static function saveWebhookSecret(string $plain): void
    {
        $plain = trim($plain);
        SiteSetting::setValue('stripe_webhook_secret_enc', $plain !== '' ? Crypt::encryptString($plain) : '');
    }

    private static function decryptSetting(string $key): ?string
    {
        $enc = trim((string) SiteSetting::getValue($key, ''));
        if ($enc === '') return null;
        try {
            $v = trim(Crypt::decryptString($enc));
            return $v !== '' ? $v : null;
        } catch (\Throwable $_) {
            return null;
        }
    }

    /**
     * Create a Stripe Checkout Session directly via REST API (Zero-Card-Touch, PCI DSS SAQ-A).
     */
    public static function createCheckoutSession(Order $order): array
    {
        $secret = self::getSecretKey();
        if (!$secret) {
            return ['ok' => false, 'message' => 'Stripe Secret Key が未設定です。管理画面「ショップ・EC管理」で設定してください。'];
        }

        $order->load('items');
        $form = [
            'mode' => 'payment',
            'customer_email' => $order->customer_email,
            'client_reference_id' => $order->order_number,
            'success_url' => route('shop.order.show', ['orderNumber' => $order->order_number]) . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('shop.cart'),
            'metadata[order_number]' => $order->order_number,
        ];

        $idx = 0;
        foreach ($order->items as $item) {
            $form["line_items[{$idx}][price_data][currency]"] = 'jpy';
            $form["line_items[{$idx}][price_data][unit_amount]"] = (string) $item->unit_price_jpy;
            $form["line_items[{$idx}][price_data][product_data][name]"] = $item->product_name;
            $form["line_items[{$idx}][quantity]"] = (string) $item->quantity;
            $idx++;
        }

        if ($order->shipping_jpy > 0) {
            $form["line_items[{$idx}][price_data][currency]"] = 'jpy';
            $form["line_items[{$idx}][price_data][unit_amount]"] = (string) $order->shipping_jpy;
            $form["line_items[{$idx}][price_data][product_data][name]"] = '送料 (Shipping)';
            $form["line_items[{$idx}][quantity]"] = '1';
        }

        try {
            $res = Http::timeout(20)
                ->withBasicAuth($secret, '')
                ->asForm()
                ->post('https://api.stripe.com/v1/checkout/sessions', $form);

            if (!$res->successful()) {
                $err = data_get($res->json(), 'error.message') ?: ('HTTP ' . $res->status());
                Log::warning('Stripe checkout error', ['error' => $err]);
                return ['ok' => false, 'message' => 'Stripe 決済セッション作成エラー: ' . $err];
            }

            $sessionId = (string) $res->json('id');
            $checkoutUrl = (string) $res->json('url');
            $order->update(['stripe_session_id' => $sessionId]);

            return ['ok' => true, 'session_id' => $sessionId, 'url' => $checkoutUrl];
        } catch (\Throwable $e) {
            Log::warning('Stripe checkout exception: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Stripe 通信エラー: ' . $e->getMessage()];
        }
    }

    /**
     * Verify Stripe-Signature header using HMAC-SHA256 and 5-minute replay window.
     */
    public static function verifyWebhookSignature(string $payload, string $sigHeader): bool
    {
        $secret = self::getWebhookSecret();
        if (!$secret || $sigHeader === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $sigHeader) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) !== 2) continue;
            if ($kv[0] === 't') $timestamp = (int) $kv[1];
            elseif ($kv[0] === 'v1') $signatures[] = $kv[1];
        }

        if (!$timestamp || empty($signatures) || abs(time() - $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Idempotently finalize a paid order: decrement stock, issue digital download token, notify Discord.
     */
    public static function markOrderPaid(Order $order): bool
    {
        $justPaid = false;

        DB::transaction(function () use ($order, &$justPaid) {
            $locked = Order::where('id', $order->id)->lockForUpdate()->with('items')->first();
            if (!$locked || $locked->payment_status === 'paid') {
                return;
            }

            foreach ($locked->items as $item) {
                if ($item->product_id) {
                    $prod = Product::where('id', $item->product_id)->lockForUpdate()->first();
                    if ($prod && $prod->stock !== null) {
                        $prod->stock = max(0, $prod->stock - $item->quantity);
                        $prod->save();
                    }
                }
            }

            $hasDigital = $locked->hasDigitalItems();
            $hasPhysical = $locked->hasPhysicalItems();

            $locked->payment_status = 'paid';
            $locked->paid_at = now();
            if ($hasDigital) {
                $locked->download_token = bin2hex(random_bytes(32));
                $locked->download_expires_at = now()->addDays(7);
            }
            if ($hasDigital && !$hasPhysical) {
                $locked->fulfillment_status = 'digital_ready';
            }
            $locked->save();
            $justPaid = true;
        });

        if ($justPaid) {
            $fresh = $order->fresh('items');
            app()->terminating(fn () => DiscordNotifier::notifyOrderPaid($fresh));
        }

        return $justPaid;
    }
}
