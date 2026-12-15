@extends('layouts.blog')

@section('title', $product->name . ' — ' . $siteTitle)

@section('content')
    <article class="prose-card">
        <div class="card-meta" style="margin-bottom:12px;">
            <a href="{{ route('shop.index') }}" class="badge-cat">← ショップ一覧へ</a>
            <span class="badge-cat">{{ $product->type === 'digital' ? '💾 デジタル商品（決済後すぐDL）' : '📦 物販商品' }}</span>
        </div>

        <h1 style="font-size:calc(1.6rem * var(--t-heading-scale));margin-bottom:16px;">{{ $product->name }}</h1>

        @if($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" style="width:100%;max-height:420px;object-fit:cover;border-radius:10px;border:1px solid var(--t-border);margin-bottom:18px;">
        @endif

        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:16px;border-radius:10px;background:var(--t-surface-alt);border:1px solid var(--t-border);margin-bottom:20px;">
            <div>
                <div style="font-size:1.6rem;font-weight:800;color:var(--t-primary);">¥{{ number_format($product->price_jpy) }} <span style="font-size:0.82rem;color:var(--t-muted);font-weight:400;">(税込)</span></div>
                <div style="font-size:0.8rem;color:var(--t-muted);">
                    {{ $product->stock === null ? '在庫あり' : ($product->stock > 0 ? "残り {$product->stock} 点" : '売り切れ') }}
                    ・ クレジットカード等の決済は安全な Stripe 公式画面で行われます
                </div>
            </div>
            @if($product->isInStock())
                <form action="{{ route('shop.cart.add') }}" method="post" style="display:flex;gap:8px;align-items:center;">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock ?? 20 }}" style="width:72px;padding:8px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-surface);color:var(--t-text);">
                    <button type="submit" class="btn-cta">🛒 カートに入れる</button>
                </form>
            @else
                <span class="badge-pin" style="background:#9ca3af;">売り切れ</span>
            @endif
        </div>

        @if($product->description_html)
            <div class="prose">{!! $product->description_html !!}</div>
        @endif
    </article>
@endsection
