@extends('layouts.blog')

@section('title', (($currentLang ?? 'ja') === 'ja' ? 'お知らせ・記事一覧' : 'News & Articles') . ' — ' . $siteTitle)

@section('content')
    <div class="section-heading">
        <h2>{{ ($currentLang ?? 'ja') === 'ja' ? 'お知らせ・記事一覧 (News)' : 'News & Articles' }}</h2>
        <span>{{ $posts->total() }} {{ $ui['total_posts'] ?? '件' }}</span>
    </div>

    <div class="prose-card" style="padding:12px 22px;margin-bottom:24px;">
        @forelse($posts as $p)
            <div style="display:flex;align-items:center;gap:12px;padding:13px 0;border-bottom:1px solid var(--t-border);flex-wrap:wrap;">
                <span style="font-family:monospace;font-size:0.84rem;color:var(--t-muted);">{{ ($p->published_at ?? $p->created_at)->copy()->timezone($displayTz ?? \App\Services\TranslationService::timezoneFor($currentLang ?? 'ja'))->format('Y.m.d') }}</span>
                @if($p->category)
                    <a href="{{ ($langPrefix ?? '') . '/category/' . $p->category->slug }}" class="badge-cat">{{ $p->category->name }}</a>
                @endif
                <a href="{{ ($langPrefix ?? '') . '/post/' . $p->slug }}" style="font-weight:700;color:var(--t-text);flex:1;min-width:220px;">{{ $p->title }}</a>
            </div>
        @empty
            <p style="color:var(--t-muted);padding:12px 0;">{{ ($currentLang ?? 'ja') === 'ja' ? '公開されている記事はありません。' : 'No published articles yet.' }}</p>
        @endforelse
    </div>

    @if($posts->hasPages())
        <div class="pager">
            @if($posts->onFirstPage())
                <span style="opacity:0.5;">{{ $ui['prev'] ?? '前へ' }}</span>
            @else
                <a href="{{ $posts->previousPageUrl() }}">{{ $ui['prev'] ?? '前へ' }}</a>
            @endif
            <span>{{ $posts->currentPage() }} / {{ $posts->lastPage() }}</span>
            @if($posts->hasMorePages())
                <a href="{{ $posts->nextPageUrl() }}">{{ $ui['next'] ?? '次へ' }}</a>
            @else
                <span style="opacity:0.5;">{{ $ui['next'] ?? '次へ' }}</span>
            @endif
        </div>
    @endif
@endsection
