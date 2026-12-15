<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Order;
use App\Models\Product;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Services\SafeMarkdown;
use App\Services\StripeShopService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public function index()
    {
        return view('admin.shop.index', [
            'shop' => StripeShopService::settings(),
            'products' => Product::with('download')->orderBy('sort_order')->latest('id')->get(),
            'orders' => Order::with('items')->latest('id')->take(40)->get(),
            'downloads' => Download::latest('id')->get(),
            'fulfillmentStatuses' => Order::FULFILLMENT_STATUSES,
            'monthlyRevenue' => Order::where('payment_status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('total_jpy'),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'stripe_secret_key' => ['nullable', 'string', 'max:255'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:255'],
            'shop_shipping_fee_jpy' => ['required', 'integer', 'min:0', 'max:50000'],
            'shop_free_shipping_threshold_jpy' => ['required', 'integer', 'min:0', 'max:500000'],
        ]);

        SiteSetting::setValue('shop_enabled', $request->boolean('shop_enabled') ? '1' : '0');
        SiteSetting::setValue('shop_shipping_fee_jpy', (string) $data['shop_shipping_fee_jpy']);
        SiteSetting::setValue('shop_free_shipping_threshold_jpy', (string) $data['shop_free_shipping_threshold_jpy']);

        if (!empty(trim((string) ($data['stripe_secret_key'] ?? '')))) {
            StripeShopService::saveSecretKey($data['stripe_secret_key']);
        }
        if (!empty(trim((string) ($data['stripe_webhook_secret'] ?? '')))) {
            StripeShopService::saveWebhookSecret($data['stripe_webhook_secret']);
        }

        SecurityLog::record('admin_action', 'info', ['action' => 'shop_settings_updated']);

        return back()->with('status', __('ショップ・Stripe 設定を保存しました。'));
    }

    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180'],
            'type' => ['required', 'in:physical,digital'],
            'price_jpy' => ['required', 'integer', 'min:50', 'max:10000000'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'image_url' => ['nullable', 'string', 'max:255'],
            'download_id' => ['nullable', 'integer', 'exists:downloads,id'],
            'description_md' => ['nullable', 'string', 'max:10000'],
        ]);

        $baseSlug = Str::slug($data['slug'] ?? $data['name']) ?: ('item-' . now()->format('Ymd-His'));
        $slug = $baseSlug;
        $i = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $i++;
        }

        $md = (string) ($data['description_md'] ?? '');
        Product::create([
            'name' => trim($data['name']),
            'slug' => $slug,
            'type' => $data['type'],
            'price_jpy' => (int) $data['price_jpy'],
            'stock' => $data['stock'] !== null && $data['stock'] !== '' ? (int) $data['stock'] : null,
            'image_url' => trim((string) ($data['image_url'] ?? '')) ?: null,
            'download_id' => $data['type'] === 'digital' ? ($data['download_id'] ?? null) : null,
            'description_md' => $md,
            'description_html' => $md !== '' ? SafeMarkdown::toHtml($md) : null,
            'is_active' => true,
        ]);

        return back()->with('status', __('商品「:name」を登録しました。', ['name' => $data['name']]));
    }

    public function toggleProduct(Product $product)
    {
        $product->update(['is_active' => !$product->is_active]);
        return back()->with('status', "商品「{$product->name}」を " . ($product->is_active ? __('公開') : __('非公開')) . __(' にしました。'));
    }

    public function destroyProduct(Product $product)
    {
        $name = $product->name;
        $product->delete();
        return back()->with('status', __('商品「:name」を削除しました。', ['name' => $name]));
    }

    public function updateOrder(Request $request, Order $order)
    {
        $data = $request->validate([
            'fulfillment_status' => ['required', 'in:unfulfilled,shipped,delivered,digital_ready'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
        ]);

        $order->update($data);
        return back()->with('status', __('注文 :order の発送ステータスを更新しました。', ['order' => $order->order_number]));
    }
}
