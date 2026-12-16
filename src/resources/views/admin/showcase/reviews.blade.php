@extends('layouts.admin')

@section('title', __('ショーケース申請の審査キュー'))
@section('heading', __('🛡️ 公式サイト「利用されているサイト」掲載申請の審査キュー'))

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('admin.showcase.reviews') }}" class="btn btn-sm {{ $statusFilter === '' ? 'btn-primary' : 'btn-ghost' }}">{{ __('すべて') }}</a>
        <a href="{{ route('admin.showcase.reviews', ['status' => 'pending']) }}" class="btn btn-sm {{ $statusFilter === 'pending' ? 'btn-warn' : 'btn-ghost' }}">🕒 {{ __('審査待ち') }} ({{ $counts['pending'] }})</a>
        <a href="{{ route('admin.showcase.reviews', ['status' => 'approved']) }}" class="btn btn-sm {{ $statusFilter === 'approved' ? 'btn-primary' : 'btn-ghost' }}">✅ {{ __('承認済み') }} ({{ $counts['approved'] }})</a>
        <a href="{{ route('admin.showcase.reviews', ['status' => 'rejected']) }}" class="btn btn-sm {{ $statusFilter === 'rejected' ? 'btn-danger' : 'btn-ghost' }}">❌ {{ __('却下') }} ({{ $counts['rejected'] }})</a>
    </div>
    <a href="{{ route('admin.showcase.index') }}" class="btn btn-ghost btn-sm">← {{ __('申請画面へ') }}</a>
</div>

@if($submissions->isEmpty())
    <div class="card">
        <p style="color:var(--a-muted);margin:0;">{{ __('該当する掲載申請はまだありません。') }}</p>
    </div>
@else
    @foreach($submissions as $sub)
        <div class="card" style="margin-bottom:16px;border-color:{{ $sub->status === 'pending' ? '#f59e0b' : ($sub->status === 'approved' ? '#10b981' : 'var(--a-border)') }};">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                <div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
                        <strong style="font-size:1.05rem;">#{{ $sub->id }} {{ $sub->site_title }}</strong>
                        <span class="badge badge-blue">{{ strtoupper($sub->source_lang) }}</span>
                        @if($sub->yap_version)<span class="badge badge-muted">{{ $sub->yap_version }}</span>@endif
                        @if($sub->status === 'pending')
                            <span class="badge badge-warn">🕒 {{ __('審査待ち') }}</span>
                        @elseif($sub->status === 'approved')
                            <span class="badge badge-ok">✅ {{ __('承認・公開中') }}</span>
                        @elseif($sub->status === 'rejected')
                            <span class="badge" style="background:rgba(239,68,68,0.18);color:#f87171;">❌ {{ __('却下') }}</span>
                        @else
                            <span class="badge badge-muted">{{ $sub->status }}</span>
                        @endif
                    </div>
                    <div style="font-size:0.82rem;color:var(--a-muted);">
                        🌐 <a href="{{ $sub->site_url }}" target="_blank" rel="noopener noreferrer">{{ $sub->site_url }} ↗</a>
                        · {{ __('申請日時:') }} {{ $sub->updated_at->format('Y-m-d H:i') }}
                        @if($sub->published_url)
                            · <a href="{{ $sub->published_url }}" target="_blank">{{ __('公開記事を見る ↗') }}</a>
                        @endif
                    </div>
                </div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <form action="{{ route('admin.showcase.approve', $sub) }}" method="post" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">✅ {{ __('承認して公開（11か国語自動翻訳）') }}</button>
                    </form>
                    <form action="{{ route('admin.showcase.destroy', $sub) }}" method="post" style="margin:0;" onsubmit="return confirm({{ json_encode(__('この申請レコードを削除しますか？')) }});">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-sm">{{ __('削除') }}</button>
                    </form>
                </div>
            </div>

            <div style="padding:12px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);margin-bottom:12px;">
                <div style="font-weight:700;font-size:0.92rem;margin-bottom:4px;">{{ $sub->draft_title }}</div>
                @if($sub->draft_excerpt)
                    <div style="font-size:0.8rem;color:var(--a-muted);margin-bottom:8px;">{{ $sub->draft_excerpt }}</div>
                @endif
                <details>
                    <summary style="cursor:pointer;font-size:0.8rem;color:var(--a-blue);">{{ __('申請記事本文（Markdown）を確認する') }}</summary>
                    <pre style="white-space:pre-wrap;font-size:0.78rem;margin-top:8px;max-height:280px;overflow:auto;color:var(--a-text);">{{ $sub->draft_md }}</pre>
                </details>
            </div>

            @if($sub->rejection_reason)
                <div style="padding:8px 12px;border-radius:8px;background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);font-size:0.8rem;margin-bottom:10px;white-space:pre-wrap;">
                    <strong>{{ __('現在の却下理由:') }}</strong> {{ $sub->rejection_reason }}
                </div>
            @endif

            <form action="{{ route('admin.showcase.reject', $sub) }}" method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                @csrf
                <input type="text" name="rejection_reason" class="input" required style="flex:1;min-width:240px;padding:6px 10px;font-size:0.82rem;" placeholder="{{ __('却下理由を入力（海外サイトの場合は申請言語へ自動翻訳して併記されます）') }}">
                <button type="submit" class="btn btn-danger btn-sm">❌ {{ __('理由を添えて却下') }}</button>
            </form>
        </div>
    @endforeach
    <div>{{ $submissions->links() }}</div>
@endif
@endsection
