@extends('layouts.admin')

@section('title', __('ショップ・EC管理'))
@section('heading', __('セキュア簡易 EC 管理（Stripe Checkout ゼロカード保持方式）'))

@section('content')
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
        <h2 style="margin:0;">{{ __('Stripe 決済＆送料設定（PCI DSS SAQ-A 準拠）') }}</h2>
        <div style="font-size:0.9rem;">
            {{ __('今月の確定売上：') }}<strong style="color:var(--a-accent);font-size:1.15rem;">¥{{ number_format($monthlyRevenue ?? 0) }}</strong>
            <a href="{{ url('/shop') }}" target="_blank" class="btn btn-ghost btn-sm" style="margin-left:8px;">{{ __('公開ショップを見る ↗') }}</a>
        </div>
    </div>
    <p style="font-size:0.82rem;color:var(--a-muted);margin-bottom:14px;">
        {{ __('カード情報は YAP サーバーに一切触れず Stripe 公式決済画面で処理されます。Webhook 送信先 URL：') }}<code>{{ url('/api/v1/stripe/webhook') }}</code>{{ __('（イベント：') }}<code>checkout.session.completed</code>）
    </p>
    <form action="{{ route('admin.shop.settings') }}" method="post">
        @csrf
        <div style="margin-bottom:12px;">
            <label style="display:inline-flex;align-items:center;gap:8px;color:var(--a-text);font-weight:700;cursor:pointer;">
                <input type="checkbox" name="shop_enabled" value="1" @checked($shop['enabled'])>
                {{ __('ショップ決済を有効にする') }}
            </label>
        </div>
        <div class="grid-4">
            <div class="field">
                <label>Stripe Secret Key ({{ $shop['has_secret_key'] ? __('設定済') : __('未設定') }})</label>
                <input type="password" name="stripe_secret_key" class="input" autocomplete="new-password" placeholder="sk_test_... / sk_live_...">
            </div>
            <div class="field">
                <label>Webhook Secret ({{ $shop['has_webhook_secret'] ? __('設定済') : __('未設定') }})</label>
                <input type="password" name="stripe_webhook_secret" class="input" autocomplete="new-password" placeholder="whsec_...">
            </div>
            <div class="field">
                <label>{{ __('物販送料（円）') }}</label>
                <input type="number" name="shop_shipping_fee_jpy" class="input" min="0" value="{{ $shop['shipping_fee_jpy'] }}">
            </div>
            <div class="field">
                <label>{{ __('送料無料ライン（円・0で常時課金）') }}</label>
                <input type="number" name="shop_free_shipping_threshold_jpy" class="input" min="0" value="{{ $shop['free_shipping_threshold_jpy'] }}">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">{{ __('ショップ設定を保存') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('商品を登録（物販・デジタル商品）') }}</h2>
    <form action="{{ route('admin.shop.products.store') }}" method="post">
        @csrf
        <div class="grid-4">
            <div class="field"><label>{{ __('商品名 *') }}</label><input type="text" name="name" class="input" required placeholder="{{ __('例: オリジナルハンドドリップコーヒー豆 200g') }}"></div>
            <div class="field">
                <label>{{ __('種別') }}</label>
                <select name="type">
                    <option value="physical">{{ __('📦 物販（発送あり）') }}</option>
                    <option value="digital">{{ __('💾 デジタル商品（自動納品）') }}</option>
                </select>
            </div>
            <div class="field"><label>{{ __('価格（税込・円）*') }}</label><input type="number" name="price_jpy" class="input" required min="50" value="1500"></div>
            <div class="field"><label>{{ __('在庫数（空欄で無制限）') }}</label><input type="number" name="stock" class="input" min="0" placeholder="{{ __('空欄＝無制限') }}"></div>
        </div>
        <div class="grid-2">
            <div class="field"><label>{{ __('商品画像 URL（任意）') }}</label><input type="text" name="image_url" class="input" placeholder="/storage/uploads/..."></div>
            <div class="field">
                <label>{{ __('デジタル納品ファイル（デジタル商品時・配布ファイルから選択）') }}</label>
                <select name="download_id">
                    <option value="">{{ __('なし') }}</option>
                    @foreach($downloads as $dl)
                        <option value="{{ $dl->id }}">{{ $dl->title }} ({{ $dl->original_name }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="field"><label>{{ __('商品説明（Markdown 対応）') }}</label><textarea name="description_md" rows="3"></textarea></div>
        <button type="submit" class="btn btn-primary">{{ __('商品を登録する') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('登録済み商品一覧') }}</h2>
    <table>
        <thead><tr><th>{{ __('商品名') }}</th><th>{{ __('種別 / 価格 / 在庫') }}</th><th>{{ __('状態') }}</th><th>{{ __('操作') }}</th></tr></thead>
        <tbody>
            @forelse($products as $p)
                <tr>
                    <td>
                        <strong>{{ $p->name }}</strong>
                        <div style="font-size:0.76rem;"><a href="{{ route('shop.show', $p->slug) }}" target="_blank">/shop/{{ $p->slug }} ↗</a></div>
                    </td>
                    <td>
                        {{ $p->type === 'digital' ? __('💾 デジタル') : __('📦 物販') }} /
                        <strong>¥{{ number_format($p->price_jpy) }}</strong> /
                        {{ __('在庫:') }} {{ $p->stock === null ? __('無制限') : $p->stock }}
                    </td>
                    <td><span class="badge {{ $p->is_active ? 'badge-ok' : 'badge-muted' }}">{{ $p->is_active ? __('公開中') : __('非公開') }}</span></td>
                    <td style="display:flex;gap:6px;">
                        <form action="{{ route('admin.shop.products.toggle', $p) }}" method="post">@csrf<button type="submit" class="btn btn-ghost btn-sm">{{ $p->is_active ? __('非公開') : __('公開') }}</button></form>
                        <form action="{{ route('admin.shop.products.destroy', $p) }}" method="post" onsubmit="return confirm({{ json_encode(__('削除しますか？')) }});">@csrf @method('DELETE')<button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:var(--a-muted);">{{ __('商品はまだ登録されていません。') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>{{ __('注文・発送管理（最新 40 件）') }}</h2>
    <table>
        <thead><tr><th>{{ __('注文番号 / 購入者') }}</th><th>{{ __('商品 / 合計') }}</th><th>{{ __('決済') }}</th><th>{{ __('発送・追跡番号') }}</th></tr></thead>
        <tbody>
            @forelse($orders as $o)
                <tr>
                    <td style="font-size:0.82rem;">
                        <strong>{{ $o->order_number }}</strong>
                        <div>{{ $o->customer_name }} ({{ $o->customer_email }})</div>
                        @if($o->shipping_address)<div style="color:var(--a-muted);">{{ $o->shipping_address }}</div>@endif
                        <div style="font-size:0.74rem;color:var(--a-muted);">{{ $o->created_at->format('Y-m-d H:i') }}</div>
                    </td>
                    <td style="font-size:0.82rem;">
                        @foreach($o->items as $it)
                            <div>• {{ $it->product_name }} × {{ $it->quantity }}</div>
                        @endforeach
                        <strong style="color:var(--a-accent);">{{ __('合計 ¥') }}{{ number_format($o->total_jpy) }}</strong>
                    </td>
                    <td><span class="badge {{ $o->payment_status === 'paid' ? 'badge-ok' : 'badge-warn' }}">{{ $o->payment_status }}</span></td>
                    <td>
                        <form action="{{ route('admin.shop.orders.update', $o) }}" method="post" style="display:grid;gap:5px;min-width:190px;">
                            @csrf @method('PATCH')
                            <select name="fulfillment_status" style="padding:5px;font-size:0.78rem;">
                                @foreach($fulfillmentStatuses as $fk => $fl)
                                    <option value="{{ $fk }}" @selected($o->fulfillment_status === $fk)>{{ $fl }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="tracking_number" class="input" value="{{ $o->tracking_number }}" placeholder="{{ __('追跡番号...') }}" style="padding:5px 8px;font-size:0.78rem;">
                            <button type="submit" class="btn btn-primary btn-sm">{{ __('更新') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:var(--a-muted);">{{ __('注文はまだありません。') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
