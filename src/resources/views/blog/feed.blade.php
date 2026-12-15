<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<rss version="2.0">
<channel>
    <title>{{ $siteTitle }}</title>
    <link>{{ url('/') }}</link>
    <description>{{ $siteTagline }}</description>
    <language>ja</language>
    @foreach($posts as $post)
    <item>
        <title>{{ $post->title }}</title>
        <link>{{ route('blog.post', $post->slug) }}</link>
        <guid>{{ route('blog.post', $post->slug) }}</guid>
        <pubDate>{{ ($post->published_at ?? $post->created_at)->toRssString() }}</pubDate>
        <description>{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content_html), 200) }}</description>
    </item>
    @endforeach
</channel>
</rss>
