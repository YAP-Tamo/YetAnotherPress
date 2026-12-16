@extends('layouts.admin')

@section('title', __('集計結果') . ' — ' . $poll->title)
@section('heading', '📊 ' . $poll->title)

@section('actions')
    <a href="{{ route('admin.polls.csv', $poll) }}" class="btn btn-primary btn-sm">📥 {{ __('CSV 出力') }}</a>
    <a href="{{ route('polls.show', $poll->slug) }}" target="_blank" class="btn btn-ghost btn-sm">{{ __('公開ページを見る ↗') }}</a>
    <a href="{{ route('admin.polls.index') }}" class="btn btn-ghost btn-sm">← {{ __('一覧へ戻る') }}</a>
@endsection

@section('content')
<div class="card" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
        <div style="font-size:0.82rem;color:var(--a-muted);">{{ __('ショートコード:') }} <code>[[poll:{{ $poll->id }}]]</code> · {{ __('専用URL:') }} <code>/survey/{{ $poll->slug }}</code></div>
        @if($poll->description)<div style="margin-top:4px;font-size:0.88rem;">{{ $poll->description }}</div>@endif
    </div>
    <div style="font-size:1.5rem;font-weight:900;color:var(--a-accent);">{{ number_format($agg['total']) }} <span style="font-size:0.85rem;font-weight:600;color:var(--a-muted);">{{ __('件の回答') }}</span></div>
</div>

@foreach($agg['questions'] as $q)
    <div class="card" style="margin-bottom:16px;">
        <h2 style="margin-bottom:12px;">{{ $q['text'] }}</h2>
        @if($q['type'] === 'text')
            @forelse($q['answers'] as $ans)
                <div style="padding:8px 12px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);margin-bottom:6px;font-size:0.88rem;">
                    <div>{{ $ans['text'] }}</div>
                    <div style="font-size:0.74rem;color:var(--a-muted);margin-top:3px;">{{ $ans['name'] ?: __('匿名') }} · {{ strtoupper($ans['lang']) }} · {{ $ans['created_at'] }}</div>
                </div>
            @empty
                <p style="color:var(--a-muted);">{{ __('自由記述の回答はまだありません。') }}</p>
            @endforelse
        @else
            @foreach($q['options'] as $opt)
                <div style="margin-bottom:10px;">
                    <div style="display:flex;justify-content:space-between;font-size:0.88rem;margin-bottom:4px;">
                        <span><strong>{{ $opt['label'] }}</strong></span>
                        <span><strong>{{ $opt['pct'] }}%</strong> ({{ number_format($opt['count']) }})</span>
                    </div>
                    <div style="height:12px;background:var(--a-bg);border:1px solid var(--a-border);border-radius:999px;overflow:hidden;">
                        <div style="height:100%;width:{{ max(1, $opt['pct']) }}%;background:linear-gradient(90deg,#14b8a6,#0f766e);border-radius:999px;"></div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
@endforeach
@endsection
