@extends('layouts.blog')

@section('title', $archiveTitle . ' — ' . $siteTitle)

@section('content')
    <div style="margin-bottom:24px;">
        <h1 style="font-size:calc(1.55rem * var(--t-heading-scale));margin-bottom:6px;">{{ $archiveTitle }}</h1>
        @if(!empty($archiveDescription))
            <p style="color:var(--t-muted);">{{ $archiveDescription }}</p>
        @endif
    </div>

    @if($posts->isEmpty())
        <div class="prose-card">
            <p>{{ ($currentLang ?? 'ja') === 'ja' ? '該当する記事が見つかりませんでした。' : 'No matching articles found.' }}</p>
        </div>
    @else
        <div class="posts-{{ $theme['layout']['post_layout'] ?? 'grid-2' }}">
            @foreach($posts as $post)
                @include('blog.partials.post-card', ['post' => $post])
            @endforeach
        </div>
    @endif
@endsection
