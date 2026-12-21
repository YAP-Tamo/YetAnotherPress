<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
    @php $allLangs = array_keys(\App\Services\TranslationService::publicLanguages()); @endphp

    @foreach($allLangs as $lc)
    <url>
        <loc>{{ url($lc === 'ja' ? '/' : '/' . $lc) }}</loc>
        @foreach($allLangs as $alt)
        <xhtml:link rel="alternate" hreflang="{{ $alt }}" href="{{ url($alt === 'ja' ? '/' : '/' . $alt) }}" />
        @endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/') }}" />
    </url>
    @endforeach

    @foreach($posts as $post)
        @php
            $basePath = ($post->type === 'page' ? '/page/' : '/post/') . $post->slug;
            $trLangs = $post->translations->pluck('lang')->all();
            $available = array_values(array_intersect($allLangs, array_unique(array_merge(['ja'], $trLangs))));
            if (empty($available)) { $available = ['ja']; }
        @endphp
        @foreach($available as $lc)
        <url>
            <loc>{{ url($lc === 'ja' ? $basePath : '/' . $lc . $basePath) }}</loc>
            <lastmod>{{ $post->updated_at->toAtomString() }}</lastmod>
            @foreach($available as $alt)
            <xhtml:link rel="alternate" hreflang="{{ $alt }}" href="{{ url($alt === 'ja' ? $basePath : '/' . $alt . $basePath) }}" />
            @endforeach
            <xhtml:link rel="alternate" hreflang="x-default" href="{{ url($basePath) }}" />
        </url>
        @endforeach
    @endforeach

    @foreach($categories as $cat)
    <url>
        <loc>{{ route('blog.category', $cat->slug) }}</loc>
    </url>
    @endforeach
</urlset>
