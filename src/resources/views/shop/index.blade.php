@extends('layouts.blog')

@section('title', 'ショップ — ' . $siteTitle)

@section('content')
    <div class="section-heading">
        <h2>🛒 ショップ ({{ $siteTitle }})</h2>
        <a href="{{ route('shop.cart') }}" class="cat-pill is-active">🛒 カート ({{ $cartCount ?? 0 }})</a>
    </div>

    @if($products->isEmpty())
        <div class="prose-card">
            <p style="color:var(--t-muted);">現在販売中の商品はありません。管理画面「ショップ・EC管理」から商品を登録してください。</p>
        </div>
    @else
        <div class="posts-grid-2">
            @foreach($products as $p)
                <article class="card">
                    @if($p->image_url)
                        <a href="{{ route('shop.show', $p->slug) }}">
                            <img src="{{ $p->image_url }}" alt="{{ $p->name }}" class="card-thumb" loading="lazy">
                        </a>
                    @else
                        <div class="card-accent-bar"></div>
                    @endif
                    <div class="card-body">
                        <div class="card-meta">
                            <span class="badge-cat">{{ $p->type === 'digital' ? '💾 デジタル商品' : '📦 物販' }}</span>
                            @if($p->stock !== null)
                                <span>{{ $p->stock > 0 ? "残り {$p->stock} 点" : '売り切れ' }}</span>
                            @endif
                        </div>
                        <h3 class="card-title"><a href="{{ route('shop.show', $p->slug) }}">{{ $p->name }}</a></h3>
                        <div style="font-size:1.3rem;font-weight:800;color:var(--t-primary);margin-bottom:12px;">
                            ¥{{ number_format($p->price_jpy) }} <span style="font-size:0.76rem;color:var(--t-muted);font-weight:400;">(税込)</span>
                        </div>
                        <div style="margin-top:auto;display:flex;gap:8px;">
                            <a href="{{ route('shop.show', $p->slug) }}" class="profile-btn" style="flex:1;">詳細を見る</a>
                            @if($p->isInStock())
                                <form action="{{ route('shop.cart.add') }}" method="post" style="flex:1;">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $p->id }}">
                                    <button type="submit" class="btn-cta" style="width:100%;justify-content:center;padding:8px 12px;font-size:0.84rem;">カートへ</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
