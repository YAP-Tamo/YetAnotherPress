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
        'author' => ['@type' => 'Person', 'name' => $theme['profile']['name'] ?? ($post->user->name ?? 'Site Admin')],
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
@php
    $postUiAll = [
        'ja' => ['pub' => '公開:', 'author' => '著者:', 'views' => '閲覧:', 'related' => '関連記事', 'copy_url' => '🔗 URLコピー', 'copied' => '✅ コピーしました'],
        'en' => ['pub' => 'Published:', 'author' => 'Author:', 'views' => 'Views:', 'related' => 'Related Articles', 'copy_url' => '🔗 Copy URL', 'copied' => '✅ Copied!'],
        'zh' => ['pub' => '发布:', 'author' => '作者:', 'views' => '浏览:', 'related' => '相关文章', 'copy_url' => '🔗 复制链接', 'copied' => '✅ 已复制'],
        'zh-tw' => ['pub' => '發布:', 'author' => '作者:', 'views' => '瀏覽:', 'related' => '相關文章', 'copy_url' => '🔗 複製連結', 'copied' => '✅ 已複製'],
        'ko' => ['pub' => '게시:', 'author' => '작성자:', 'views' => '조회:', 'related' => '관련 글', 'copy_url' => '🔗 URL 복사', 'copied' => '✅ 복사됨'],
        'es' => ['pub' => 'Publicado:', 'author' => 'Autor:', 'views' => 'Vistas:', 'related' => 'Artículos relacionados', 'copy_url' => '🔗 Copiar URL', 'copied' => '✅ ¡Copiado!'],
        'fr' => ['pub' => 'Publié :', 'author' => 'Auteur :', 'views' => 'Vues :', 'related' => 'Articles similaires', 'copy_url' => '🔗 Copier l\'URL', 'copied' => '✅ Copié !'],
        'de' => ['pub' => 'Veröffentlicht:', 'author' => 'Autor:', 'views' => 'Aufrufe:', 'related' => 'Ähnliche Beiträge', 'copy_url' => '🔗 URL kopieren', 'copied' => '✅ Kopiert!'],
        'pt' => ['pub' => 'Publicado:', 'author' => 'Autor:', 'views' => 'Visualizações:', 'related' => 'Artigos relacionados', 'copy_url' => '🔗 Copiar URL', 'copied' => '✅ Copiado!'],
        'it' => ['pub' => 'Pubblicato:', 'author' => 'Autore:', 'views' => 'Visite:', 'related' => 'Articoli correlati', 'copy_url' => '🔗 Copia URL', 'copied' => '✅ Copiato!'],
        'ru' => ['pub' => 'Опубликовано:', 'author' => 'Автор:', 'views' => 'Просмотры:', 'related' => 'Похожие статьи', 'copy_url' => '🔗 Копировать URL', 'copied' => '✅ Скопировано!'],
    ];
    $pui = $postUiAll[$currentLang ?? 'ja'] ?? $postUiAll['en'];
@endphp
            <span>{{ $pui['pub'] }} {{ ($post->published_at ?? $post->created_at)->copy()->timezone($displayTz ?? \App\Services\TranslationService::timezoneFor($currentLang ?? 'ja'))->format('Y-m-d H:i T') }}</span>
            @if($theme['sections']['show_author'] ?? true)
                <span>{{ $pui['author'] }} {{ $post->user->name }}</span>
            @endif
            <span>{{ $pui['views'] }} {{ number_format($post->view_count) }}</span>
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
            @if(($currentLang ?? 'ja') === 'ja')
                <a class="share-btn" target="_blank" rel="noopener noreferrer" href="https://b.hatena.ne.jp/entry/panel/?url={{ $shareUrl }}&btitle={{ urlencode($post->title) }}">B! はてブ</a>
            @endif
            <button type="button" class="share-btn" onclick="navigator.clipboard.writeText(window.location.href);this.textContent={{ json_encode($pui['copied']) }};setTimeout(()=>this.textContent={{ json_encode($pui['copy_url']) }},1800);">{{ $pui['copy_url'] }}</button>
        </div>
    </article>

    @if($relatedPosts->isNotEmpty())
        <section style="margin-top:32px;">
            <h3 style="margin-bottom:14px;">{{ $pui['related'] }}</h3>
            <div class="posts-grid-3">
                @foreach($relatedPosts as $rp)
                    <article class="card">
                        <div class="card-body">
                            <div class="card-meta">{{ ($rp->published_at ?? $rp->created_at)->copy()->timezone($displayTz ?? \App\Services\TranslationService::timezoneFor($currentLang ?? 'ja'))->format('Y-m-d') }}</div>
                            <h4 class="card-title" style="font-size:1rem;"><a href="{{ ($langPrefix ?? '') . '/post/' . $rp->slug }}">{{ $rp->title }}</a></h4>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if($commentsEnabled && $post->allow_comments)
        @include('blog.partials.comments', ['target' => $post, 'actionUrl' => route('blog.comment.store', $post->slug)])
    @endif
@endsection
