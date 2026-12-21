<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Download;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Post;
use App\Models\Product;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Models\ThemeConfig;
use App\Services\AdManager;
use App\Services\CorporateService;
use App\Services\StripeShopService;
use App\Services\ThemeCssBuilder;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ShopController extends Controller
{
    private function sharedShopData(Request $request): array
    {
        $lang = (string) ($request->route('lang') ?: 'ja');
        if (!TranslationService::isSupported($lang)) $lang = 'ja';
        $theme = ThemeConfig::activeConfig();
        $siteTitle = SiteSetting::getValue('site_title', 'RetroPC Lab');
        $siteTagline = SiteSetting::getValue('site_tagline', '');
        $corp = CorporateService::settings();

        return [
            'theme' => $theme,
            'themeCss' => ThemeCssBuilder::toCssVariables($theme),
            'siteTitle' => $siteTitle,
            'siteTagline' => $siteTagline,
            'securityMode' => SiteSetting::getValue('security_mode', 'normal'),
            'commentsEnabled' => false,
            'allCategories' => Category::withCount(['posts' => fn ($q) => $q->articles()->published()])->orderBy('sort_order')->get(),
            'recentPosts' => Post::articles()->published()->latest('published_at')->take(5)->get(),
            'allTags' => Tag::withCount(['posts' => fn ($q) => $q->articles()->published()])->orderByDesc('posts_count')->take(15)->get(),
            'isStudioPreview' => false,
            'currentLang' => $lang,
            'langPrefix' => $lang === 'ja' ? '' : '/' . $lang,
            'languages' => TranslationService::publicLanguages(),
            'ui' => TranslationService::uiLabels($lang),
            'pathWithoutLang' => '/shop',
            'adSettings' => AdManager::settings(),
            'prNoticeText' => '',
            'corp' => $corp,
            'orgJsonLd' => CorporateService::buildOrganizationJsonLd($corp, $siteTitle, $theme['logo_url'] ?? null),
            'shopSettings' => StripeShopService::settings(),
            'cartCount' => array_sum(session('yap_cart', [])),
        ];
    }

    public function index(Request $request)
    {
        $products = Product::where('is_active', true)->orderBy('sort_order')->latest('id')->get();
        return view('shop.index', array_merge($this->sharedShopData($request), compact('products')));
    }

    public function show(Request $request)
    {
        $slug = (string) $request->route('slug');
        $product = Product::where('slug', $slug)->where('is_active', true)->firstOrFail();
        return view('shop.show', array_merge($this->sharedShopData($request), compact('product')));
    }

    public function cart(Request $request)
    {
        $cart = session('yap_cart', []);
        $products = Product::whereIn('id', array_keys($cart))->where('is_active', true)->get()->keyBy('id');
        $items = [];
        $subtotal = 0;
        $hasPhysical = false;

        foreach ($cart as $pid => $qty) {
            if (!isset($products[$pid]) || $qty < 1) continue;
            $p = $products[$pid];
            $line = $p->price_jpy * $qty;
            $subtotal += $line;
            if ($p->type === 'physical') $hasPhysical = true;
            $items[] = ['product' => $p, 'qty' => $qty, 'line_total' => $line];
        }

        $cfg = StripeShopService::settings();
        $shipping = ($hasPhysical && $subtotal > 0 && ($cfg['free_shipping_threshold_jpy'] === 0 || $subtotal < $cfg['free_shipping_threshold_jpy']))
            ? $cfg['shipping_fee_jpy']
            : 0;

        return view('shop.cart', array_merge($this->sharedShopData($request), [
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $subtotal + $shipping,
            'hasPhysical' => $hasPhysical,
        ]));
    }

    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $product = Product::where('id', $data['product_id'])->where('is_active', true)->firstOrFail();
        $qty = (int) ($data['quantity'] ?? 1);
        $cart = session('yap_cart', []);
        $newQty = min(20, ($cart[$product->id] ?? 0) + $qty);

        if (!$product->isInStock($newQty)) {
            return back()->with('error', "「{$product->name}」の在庫が不足しています。");
        }

        $cart[$product->id] = $newQty;
        session(['yap_cart' => $cart]);

        return redirect()->route('shop.cart')->with('status', "「{$product->name}」をカートに追加しました。");
    }

    public function removeFromCart(Request $request)
    {
        $pid = (int) $request->input('product_id');
        $cart = session('yap_cart', []);
        unset($cart[$pid]);
        session(['yap_cart' => $cart]);

        return back()->with('status', 'カートから商品を削除しました。');
    }

    public function checkout(Request $request)
    {
        $cfg = StripeShopService::settings();
        if (!$cfg['enabled'] || !$cfg['has_secret_key']) {
            return back()->with('error', '現在ショップの決済機能は準備中です。');
        }

        $cart = session('yap_cart', []);
        if (empty($cart)) {
            return redirect()->route('shop.index')->with('error', 'カートが空です。');
        }

        $products = Product::whereIn('id', array_keys($cart))->where('is_active', true)->get()->keyBy('id');
        $subtotal = 0;
        $hasPhysical = false;
        $orderLines = [];

        foreach ($cart as $pid => $qty) {
            if (!isset($products[$pid]) || $qty < 1) continue;
            $p = $products[$pid];
            if (!$p->isInStock($qty)) {
                return back()->with('error', "「{$p->name}」の在庫が不足しています。");
            }
            $subtotal += $p->price_jpy * $qty;
            if ($p->type === 'physical') $hasPhysical = true;
            $orderLines[] = ['product' => $p, 'qty' => $qty];
        }

        if (empty($orderLines)) {
            return redirect()->route('shop.index')->with('error', '有効な商品がカートにありません。');
        }

        $rules = [
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_email' => ['required', 'email', 'max:160'],
            'shipping_address' => [$hasPhysical ? 'required' : 'nullable', 'string', 'max:500'],
        ];
        $validated = $request->validate($rules);

        $shipping = ($hasPhysical && ($cfg['free_shipping_threshold_jpy'] === 0 || $subtotal < $cfg['free_shipping_threshold_jpy']))
            ? $cfg['shipping_fee_jpy']
            : 0;

        $orderNumber = 'YAP-' . now()->format('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $order = Order::create([
            'order_number' => $orderNumber,
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'],
            'shipping_address' => $validated['shipping_address'] ?? null,
            'subtotal_jpy' => $subtotal,
            'shipping_jpy' => $shipping,
            'total_jpy' => $subtotal + $shipping,
            'payment_status' => 'pending',
            'fulfillment_status' => 'unfulfilled',
        ]);

        foreach ($orderLines as $ol) {
            $p = $ol['product'];
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $p->id,
                'product_name' => $p->name,
                'product_type' => $p->type,
                'unit_price_jpy' => $p->price_jpy,
                'quantity' => $ol['qty'],
                'download_id' => $p->download_id,
            ]);
        }

        $session = StripeShopService::createCheckoutSession($order);
        if (!$session['ok']) {
            return back()->with('error', $session['message']);
        }

        session()->forget('yap_cart');

        return redirect()->away($session['url']);
    }

    public function showOrder(Request $request, string $orderNumber)
    {
        $order = Order::with(['items.download'])->where('order_number', $orderNumber)->firstOrFail();
        $sessionId = (string) $request->query('session_id', '');
        $token = (string) $request->query('token', '');

        $authorized = ($sessionId !== '' && $order->stripe_session_id && hash_equals($order->stripe_session_id, $sessionId))
            || ($token !== '' && $order->download_token && hash_equals($order->download_token, $token))
            || (auth()->check() && auth()->user()->isAdmin());

        abort_unless($authorized, 403, '注文詳細を閲覧する権限がありません。');

        return view('shop.order', array_merge($this->sharedShopData($request), compact('order')));
    }

    public function downloadDigital(Request $request, string $orderNumber, int $downloadId)
    {
        $order = Order::with('items')->where('order_number', $orderNumber)->firstOrFail();
        $token = (string) $request->query('token', '');

        if (
            $order->payment_status !== 'paid' ||
            !$order->download_token ||
            !hash_equals($order->download_token, $token) ||
            ($order->download_expires_at && $order->download_expires_at->isPast())
        ) {
            abort(403, 'ダウンロードリンクが無効または期限切れです。');
        }

        $allowed = $order->items->contains(fn ($it) => (int) $it->download_id === $downloadId);
        abort_unless($allowed, 403, 'この注文には該当ファイルが含まれていません。');

        $dl = Download::findOrFail($downloadId);
        if (!Storage::disk('local')->exists($dl->disk_path)) {
            abort(404, 'ファイルが見つかりません。');
        }

        $dl->increment('download_count');

        return Storage::disk('local')->download($dl->disk_path, $dl->original_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-transform',
        ]);
    }

    public function stripeWebhook(Request $request)
    {
        $payload = $request->getContent();
        $sig = (string) $request->header('Stripe-Signature', '');

        if (!StripeShopService::verifyWebhookSignature($payload, $sig)) {
            SecurityLog::record('stripe_webhook_invalid', 'warning', ['ip' => $request->ip()]);
            return response()->json(['ok' => false, 'error' => 'Invalid signature'], 400);
        }

        $event = json_decode($payload, true);
        if (!is_array($event)) {
            return response()->json(['ok' => false], 400);
        }

        $type = $event['type'] ?? '';
        if ($type === 'checkout.session.completed') {
            $sessionId = (string) data_get($event, 'data.object.id', '');
            $orderNum = (string) data_get($event, 'data.object.client_reference_id', '');
            $order = Order::where('stripe_session_id', $sessionId)
                ->when($orderNum !== '', fn ($q) => $q->orWhere('order_number', $orderNum))
                ->first();

            if ($order) {
                StripeShopService::markOrderPaid($order);
            }
        }

        return response()->json(['ok' => true]);
    }
}
