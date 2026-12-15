@extends('layouts.blog')

@section('title', 'ショッピングカート — ' . $siteTitle)

@section('content')
    <article class="prose-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h1 style="font-size:1.5rem;">🛒 ショッピングカート</h1>
            <a href="{{ route('shop.index') }}" style="font-size:0.86rem;">← 買い物を続ける</a>
        </div>

        @if(empty($items))
            <p style="color:var(--t-muted);">カートに商品は入っていません。</p>
        @else
            <div style="margin-bottom:20px;">
                @foreach($items as $it)
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--t-border);flex-wrap:wrap;">
                        <div>
                            <strong>{{ $it['product']->name }}</strong>
                            <div style="font-size:0.8rem;color:var(--t-muted);">¥{{ number_format($it['product']->price_jpy) }} × {{ $it['qty'] }}</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:12px;">
                            <strong>¥{{ number_format($it['line_total']) }}</strong>
                            <form action="{{ route('shop.cart.remove') }}" method="post">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $it['product']->id }}">
                                <button type="submit" style="background:none;border:1px solid var(--t-border);padding:4px 8px;border-radius:6px;cursor:pointer;color:var(--t-muted);font-size:0.78rem;">削除</button>
                            </form>
                        </div>
                    </div>
                @endforeach

                <div style="margin-top:14px;text-align:right;font-size:0.95rem;">
                    <div>小計: ¥{{ number_format($subtotal) }}</div>
                    <div>送料: {{ $shipping > 0 ? '¥' . number_format($shipping) : '無料' }}</div>
                    <div style="font-size:1.35rem;font-weight:800;color:var(--t-primary);margin-top:6px;">合計: ¥{{ number_format($total) }}</div>
                </div>
            </div>

            <form action="{{ route('shop.checkout') }}" method="post" style="display:grid;gap:12px;padding-top:18px;border-top:2px solid var(--t-border);">
                @csrf
                <h2 style="font-size:1.1rem;">ご注文者情報</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">お名前 *</label>
                        <input type="text" name="customer_name" required maxlength="100" value="{{ old('customer_name') }}"
                               style="width:100%;padding:10px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">メールアドレス *</label>
                        <input type="email" name="customer_email" required maxlength="160" value="{{ old('customer_email') }}"
                               style="width:100%;padding:10px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                </div>
                @if($hasPhysical)
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">お届け先住所（郵便番号・ご住所）*</label>
                        <textarea name="shipping_address" required rows="2" style="width:100%;padding:10px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">{{ old('shipping_address') }}</textarea>
                    </div>
                @endif
                <div style="font-size:0.78rem;color:var(--t-muted);">
                    🔒 クレジットカード情報は当サイトには一切保存されず、Stripe 社の安全な公式決済画面で処理されます。
                </div>
                <div>
                    <button type="submit" class="btn-cta">🔒 Stripe 安全決済画面へ進む</button>
                </div>
            </form>
        @endif
    </article>
@endsection
