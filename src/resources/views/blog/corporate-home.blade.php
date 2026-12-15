@extends('layouts.blog')

@section('title', $siteTitle . ($siteTagline ? ' — ' . $siteTagline : ''))

@section('hero')
    <section class="hero" style="background:linear-gradient(135deg, var(--t-surface) 0%, var(--t-surface-alt) 100%);padding:48px 0;">
        <div class="wrap" style="text-align:center;">
            <div class="hero-badge">{{ $corp['company_name'] ?? $siteTitle }}</div>
            <h1 style="max-width:780px;margin:0 auto 14px;">{{ $corp['hero_title'] ?? $siteTitle }}</h1>
            @if(!empty($corp['hero_subtitle']))
                <p style="margin:0 auto 24px;max-width:680px;">{{ $corp['hero_subtitle'] }}</p>
            @endif
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="{{ ($langPrefix ?? '') . ($corp['hero_cta_url'] ?? '/contact') }}" class="btn-cta">{{ $corp['hero_cta_label'] ?? 'お問い合わせ' }}</a>
                <a href="{{ ($langPrefix ?? '') . '/news' }}" class="cat-pill" style="padding:10px 20px;font-size:0.92rem;">お知らせ・記事一覧 →</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
    @if(!empty($corp['services']))
        <section style="margin-bottom:36px;">
            <div class="section-heading">
                <h2>事業・サービス</h2>
            </div>
            <div class="posts-grid-3">
                @foreach($corp['services'] as $sv)
                    <div class="card" style="padding:22px;text-align:center;">
                        <div style="font-size:2rem;margin-bottom:10px;">{{ $sv['icon'] ?? '✨' }}</div>
                        <h3 style="font-size:1.05rem;margin-bottom:8px;">{{ $sv['title'] ?? '' }}</h3>
                        <p style="font-size:0.88rem;color:var(--t-muted);">{{ $sv['desc'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section style="margin-bottom:36px;">
        <div class="section-heading">
            <h2>お知らせ・最新情報 (News)</h2>
            <a href="{{ ($langPrefix ?? '') . '/news' }}" style="font-size:0.84rem;font-weight:700;">一覧を見る →</a>
        </div>
        <div class="prose-card" style="padding:12px 20px;">
            @forelse($posts->take(5) as $p)
                <div style="display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--t-border);flex-wrap:wrap;">
                    <span style="font-family:monospace;font-size:0.84rem;color:var(--t-muted);">{{ ($p->published_at ?? $p->created_at)->format('Y.m.d') }}</span>
                    @if($p->category)
                        <span class="badge-cat">{{ $p->category->name }}</span>
                    @endif
                    <a href="{{ ($langPrefix ?? '') . '/post/' . $p->slug }}" style="font-weight:700;color:var(--t-text);flex:1;min-width:200px;">{{ $p->title }}</a>
                </div>
            @empty
                <p style="color:var(--t-muted);padding:10px 0;">現在公開中のお知らせはありません。</p>
            @endforelse
        </div>
    </section>

    <section class="prose-card" style="text-align:center;background:var(--t-surface-alt);">
        <h2 style="margin-bottom:8px;font-size:1.25rem;">ご相談・お問い合わせ</h2>
        <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:16px;">製品・サービス・協業・取材に関するお問い合わせはお気軽にどうぞ。</p>
        <a href="{{ ($langPrefix ?? '') . '/contact' }}" class="btn-cta">📩 お問い合わせフォームへ</a>
    </section>
@endsection
