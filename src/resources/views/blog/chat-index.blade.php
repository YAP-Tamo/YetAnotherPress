@extends('layouts.blog')

@section('title', (($currentLang ?? 'ja') === 'ja' ? 'チャットコーナー' : 'Chat Corner') . ' — ' . $siteTitle)

@section('content')
    <div class="section-heading">
        <h2>💬 {{ ($currentLang ?? 'ja') === 'ja' ? 'チャットコーナー' : 'Community Chat Corner' }}</h2>
    </div>

    @if($rooms->isEmpty())
        <div class="prose-card">
            <p style="color:var(--t-muted);">
                {{ ($currentLang ?? 'ja') === 'ja' ? '現在公開中のチャットルームはありません。管理画面からルームを作成してください。' : 'No active chat rooms are available right now.' }}
            </p>
        </div>
    @else
        <div style="display:grid;gap:16px;">
            @foreach($rooms as $r)
                <article class="card">
                    <div class="card-body">
                        <div class="card-meta">
                            <span class="badge-cat">{{ $r->mode === 'instant' ? (($currentLang ?? 'ja') === 'ja' ? '即時反映' : 'Live') : ($r->mode === 'moderated' ? (($currentLang ?? 'ja') === 'ja' ? '承認制' : 'Moderated') : (($currentLang ?? 'ja') === 'ja' ? '閲覧専用' : 'Read-only')) }}</span>
                            <span>{{ $r->approvedMessages()->count() }} {{ ($currentLang ?? 'ja') === 'ja' ? '件の投稿' : 'messages' }}</span>
                        </div>
                        <h2 class="card-title" style="margin-bottom:6px;">
                            <a href="{{ ($langPrefix ?? '') . '/chat/' . $r->slug }}">💬 {{ $r->title }}</a>
                        </h2>
                        @if($r->description)
                            <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:12px;">{{ $r->description }}</p>
                        @endif
                        <a href="{{ ($langPrefix ?? '') . '/chat/' . $r->slug }}" class="btn-cta" style="font-size:0.86rem;padding:8px 16px;">
                            {{ ($currentLang ?? 'ja') === 'ja' ? 'ルームに入る →' : 'Enter Room →' }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
