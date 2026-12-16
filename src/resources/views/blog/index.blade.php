@extends('layouts.blog')

@section('title', $siteTitle . ($siteTagline ? ' — ' . $siteTagline : ''))

@section('hero')
    @if($theme['hero']['enabled'] ?? false)
        <section class="hero hero-{{ $theme['hero']['style'] ?? 'gradient' }}">
            <div class="wrap">
                <div class="hero-box">
                    @if(!empty($theme['hero']['badge']))
                        <div class="hero-badge">{{ $theme['hero']['badge'] }}</div>
                    @endif
                    <h1>{{ $theme['hero']['title'] ?? $siteTitle }}</h1>
                    @if(!empty($theme['hero']['subtitle']))
                        <p>{{ $theme['hero']['subtitle'] }}</p>
                    @endif
                    @if(!empty($theme['hero']['cta_label']))
                        <a href="{{ $theme['hero']['cta_url'] ?? '#articles' }}" class="btn-cta">{{ $theme['hero']['cta_label'] }}</a>
                    @endif
                </div>
            </div>
        </section>
    @endif
@endsection

@section('content')
    <div id="articles">
        <div class="section-heading">
            <h2>{{ $ui['latest_posts'] ?? '新着記事' }}</h2>
            <span>{{ $posts->total() }} {{ $ui['total_posts'] ?? '件' }}</span>
        </div>

        @if($posts->isEmpty())
            <div class="prose-card">
                <p>{{ ($currentLang ?? 'ja') === 'ja' ? 'まだ公開されている記事がありません。管理画面から最初の記事を投稿してください。' : 'No published articles yet.' }}</p>
            </div>
        @else
            <div class="posts-{{ $theme['layout']['post_layout'] ?? 'grid-2' }}">
                @foreach($posts as $post)
                    @include('blog.partials.post-card', ['post' => $post])
                @endforeach
            </div>

            @if($posts->hasPages())
                @php
                    $prevLbl = ($currentLang ?? 'ja') === 'ja' ? '前へ' : 'Prev';
                    $nextLbl = ($currentLang ?? 'ja') === 'ja' ? '次へ' : 'Next';
                @endphp
                <div class="pager">
                    @if($posts->onFirstPage())
                        <span style="opacity:0.5;">{{ $prevLbl }}</span>
                    @else
                        <a href="{{ $posts->previousPageUrl() }}">{{ $prevLbl }}</a>
                    @endif
                    <span>{{ $posts->currentPage() }} / {{ $posts->lastPage() }}</span>
                    @if($posts->hasMorePages())
                        <a href="{{ $posts->nextPageUrl() }}">{{ $nextLbl }}</a>
                    @else
                        <span style="opacity:0.5;">{{ $nextLbl }}</span>
                    @endif
                </div>
            @endif
        @endif
    </div>
@endsection
