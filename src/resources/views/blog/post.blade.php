@extends('layouts.blog')

@section('title', ($post->meta_title ?: $post->title) . ' — ' . $siteTitle)
@section('description', $post->meta_description ?: $post->excerpt)
@section('og_type', 'article')
@section('og_title', $post->meta_title ?: $post->title)
@if($post->featured_image)
    @section('og_image', str_starts_with($post->featured_image, 'http') ? $post->featured_image : url($post->featured_image))
@endif

@section('structured_data')
@php
    $ldImg = $post->featured_image
        ? (str_starts_with($post->featured_image, 'http') ? $post->featured_image : url($post->featured_image))
        : (!empty($theme['header_banner_url']) ? url($theme['header_banner_url']) : null);
    $ld = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post->title,
        'description' => $post->meta_description ?: ($post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content_html), 140)),
        'inLanguage' => $currentLang ?? 'ja',
        'datePublished' => ($post->published_at ?? $post->created_at)->toIso8601String(),
        'dateModified' => $post->updated_at->toIso8601String(),
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => url()->current()],
        'author' => ['@type' => 'Person', 'name' => $theme['profile']['name'] ?? ($post->user->name ?? 'TAMO-3')],
        'publisher' => ['@type' => 'Organization', 'name' => $siteTitle],
    ];
    if ($ldImg) $ld['image'] = [$ldImg];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@section('content')
    @if(!empty($adSettings['enabled']) && !empty($adSettings['show_pr_notice']) && !$post->disable_ads)
        <div class="pr-notice">{{ $prNoticeText ?? '' }}</div>
    @endif

    <article class="prose-card">
        <div class="card-meta" style="margin-bottom:14px;">
            @if($post->getAttribute('_is_translated'))
                <span class="badge-lang">🌐 {{ $ui['ai_translated_badge'] ?? 'AI 翻訳版' }} ({{ strtoupper($currentLang ?? 'ja') }})</span>
            @elseif(($currentLang ?? 'ja') !== ($post->source_lang ?? 'ja'))
                <span class="badge-lang">{{ $ui['original_notice'] ?? '原文で表示中' }} ({{ strtoupper($post->source_lang ?? 'ja') }})</span>
            @endif
            @if($post->category)
                <a href="{{ ($langPrefix ?? '') . '/category/' . $post->category->slug }}" class="badge-cat">{{ $post->category->name }}</a>
            @endif
            <span>公開: {{ ($post->published_at ?? $post->created_at)->format('Y-m-d H:i') }}</span>
            @if($theme['sections']['show_author'] ?? true)
                <span>著者: {{ $post->user->name }}</span>
            @endif
            <span>閲覧: {{ number_format($post->view_count) }}</span>
        </div>

        <h1 style="font-size:calc(1.75rem * var(--t-heading-scale));margin-bottom:18px;">{{ $post->title }}</h1>

        @if($post->featured_image)
            <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" style="width:100%;border-radius:10px;margin-bottom:22px;border:1px solid var(--t-border);">
        @endif

        @if(!$post->disable_ads)
            {!! \App\Services\AdManager::renderSlot('post_top', $currentLang ?? 'ja', $post->category?->slug) !!}
        @endif

        <div class="prose">
            {!! $post->content_html !!}
        </div>

        @if(!$post->disable_ads)
            {!! \App\Services\AdManager::renderSlot('post_bottom', $currentLang ?? 'ja', $post->category?->slug) !!}
        @endif

        @if($post->tags->isNotEmpty())
            <div class="tag-row" style="margin-top:26px;padding-top:16px;border-top:1px solid var(--t-border);">
                @foreach($post->tags as $t)
                    <a href="{{ ($langPrefix ?? '') . '/tag/' . $t->slug }}" class="tag-chip">#{{ $t->name }}</a>
                @endforeach
            </div>
        @endif

        @php
            $shareUrl = urlencode(url()->current());
            $shareText = urlencode($post->title . ' — ' . $siteTitle);
        @endphp
        <div class="share-bar">
            <span style="font-size:0.78rem;font-weight:700;color:var(--t-muted);">Share:</span>
            <a class="share-btn" target="_blank" rel="noopener noreferrer" href="https://x.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareText }}">𝕏 X</a>
            <a class="share-btn" target="_blank" rel="noopener noreferrer" href="https://bsky.app/intent/compose?text={{ $shareText }}%20{{ $shareUrl }}">🦋 Bluesky</a>
            <a class="share-btn" target="_blank" rel="noopener noreferrer" href="https://www.reddit.com/submit?url={{ $shareUrl }}&title={{ urlencode($post->title) }}">🤖 Reddit</a>
            <a class="share-btn" target="_blank" rel="noopener noreferrer" href="https://b.hatena.ne.jp/entry/panel/?url={{ $shareUrl }}&btitle={{ urlencode($post->title) }}">B! はてブ</a>
            <button type="button" class="share-btn" onclick="navigator.clipboard.writeText(window.location.href);this.textContent='✅ Copied!';setTimeout(()=>this.textContent='🔗 URLコピー',1800);">🔗 URLコピー</button>
        </div>
    </article>

    @if($relatedPosts->isNotEmpty())
        <section style="margin-top:32px;">
            <h3 style="margin-bottom:14px;">関連記事</h3>
            <div class="posts-grid-3">
                @foreach($relatedPosts as $rp)
                    <article class="card">
                        <div class="card-body">
                            <div class="card-meta">{{ ($rp->published_at ?? $rp->created_at)->format('Y-m-d') }}</div>
                            <h4 class="card-title" style="font-size:1rem;"><a href="{{ route('blog.post', $rp->slug) }}">{{ $rp->title }}</a></h4>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if($commentsEnabled && $post->allow_comments)
        <section class="prose-card" style="margin-top:32px;" id="comments">
            <h3 style="margin-bottom:16px;">コメント ({{ $post->approvedComments->count() }})</h3>

            @forelse($post->approvedComments as $c)
                <div style="border-bottom:1px solid var(--t-border);padding:14px 0;">
                    <div style="font-size:0.84rem;color:var(--t-muted);margin-bottom:6px;">
                        <strong style="color:var(--t-text);">{{ $c->author_name }}</strong>
                        ・ {{ $c->created_at->format('Y-m-d H:i') }}
                    </div>
                    <p style="white-space:pre-wrap;">{{ $c->body }}</p>
                </div>
            @empty
                <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:18px;">まだコメントはありません。</p>
            @endforelse

            @if($securityMode === 'normal')
                <form action="{{ route('blog.comment.store', $post->slug) }}" method="post" style="margin-top:20px;display:grid;gap:12px;">
                    @csrf
                    <div style="display:none;" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <input type="text" name="author_name" required maxlength="80" placeholder="お名前 *" value="{{ old('author_name') }}"
                               style="padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                        <input type="email" name="author_email" maxlength="160" placeholder="メールアドレス（任意・非公開）" value="{{ old('author_email') }}"
                               style="padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                    <textarea name="body" required rows="4" maxlength="2000" placeholder="コメントを入力...">{{ old('body') }}</textarea>
                    <style>
                        textarea { padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);font-family:inherit; }
                    </style>
                    <div>
                        <button type="submit" class="btn-cta" style="border:none;cursor:pointer;">コメントを送信</button>
                    </div>
                </form>
            @endif
        </section>
    @endif
@endsection
