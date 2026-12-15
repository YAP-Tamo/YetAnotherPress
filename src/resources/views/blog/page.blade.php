@extends('layouts.blog')

@section('title', ($page->meta_title ?: $page->title) . ' — ' . $siteTitle)

@section('content')
    <article class="prose-card">
        <h1 style="font-size:calc(1.75rem * var(--t-heading-scale));margin-bottom:18px;">{{ $page->title }}</h1>
        <div class="prose">
            {!! $page->content_html !!}
        </div>
    </article>

    @if($commentsEnabled && $page->allow_comments)
        @include('blog.partials.comments', ['target' => $page, 'actionUrl' => route('blog.page.comment.store', $page->slug)])
    @endif
@endsection