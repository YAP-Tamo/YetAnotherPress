@php $postUrl = ($langPrefix ?? '') . '/post/' . $post->slug; @endphp
<article class="card">
    @if($post->featured_image)
        <a href="{{ $postUrl }}">
            <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" class="card-thumb" loading="lazy">
        </a>
    @else
        <div class="card-accent-bar"></div>
    @endif
    <div class="card-body">
        <div class="card-meta">
            @if($post->is_pinned)
                <span class="badge-pin">PINNED</span>
            @endif
            @if($post->getAttribute('_is_translated'))
                <span class="badge-lang">🌐 {{ $ui['ai_translated_badge'] ?? 'AI 翻訳版' }}</span>
            @endif
            @if($post->category)
                <a href="{{ ($langPrefix ?? '') . '/category/' . $post->category->slug }}" class="badge-cat">{{ $post->category->name }}</a>
            @endif
            <span>{{ ($post->published_at ?? $post->created_at)->copy()->timezone($displayTz ?? \App\Services\TranslationService::timezoneFor($currentLang ?? 'ja'))->format('Y/m/d') }}</span>
            @if($theme['sections']['show_reading_time'] ?? true)
                <span>{{ max(1, (int) ceil(mb_strlen($post->content_md) / 500)) }} min</span>
            @endif
        </div>

        <h2 class="card-title">
            <a href="{{ $postUrl }}">{{ $post->title }}</a>
        </h2>

        @if(($theme['sections']['show_excerpt'] ?? true) && ($post->excerpt || $post->content_md))
            <p class="card-excerpt">
                {{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content_html), 120) }}
            </p>
        @endif

        <div class="card-footer-row">
            <div class="tag-row">
                @foreach($post->tags as $t)
                    <a href="{{ ($langPrefix ?? '') . '/tag/' . $t->slug }}" class="tag-chip">#{{ $t->name }}</a>
                @endforeach
            </div>
            <a href="{{ $postUrl }}" class="read-more-link">{{ $ui['read_more'] ?? '続きを読む →' }}</a>
        </div>
    </div>
</article>
