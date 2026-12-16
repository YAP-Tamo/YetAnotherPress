@extends('layouts.blog')

@php $isJa = ($currentLang ?? 'ja') === 'ja'; @endphp
@section('title', ($isJa ? '予約の確認・キャンセル' : 'Check / Cancel Reservation') . ' — ' . $siteTitle)

@section('content')
<div style="margin-bottom:14px;font-size:0.86rem;">
    <a href="{{ ($langPrefix ?? '') . '/reserve' }}">← {{ $isJa ? '予約メニュー一覧へ戻る' : 'Back to Reservations' }}</a>
</div>

<div class="prose-card" style="margin-bottom:20px;">
    <h1 style="font-size:calc(1.5rem * var(--t-heading-scale));margin-bottom:8px;">
        🔍 {{ $isJa ? '予約の確認・キャンセル' : 'Check or Cancel Your Reservation' }}
    </h1>
    <p style="color:var(--t-muted);font-size:0.88rem;margin-bottom:18px;">
        {{ $isJa
            ? '予約完了時に発行された「予約コード」と「確認・キャンセル用合言葉」を入力してください。キャンセルを実行すると、お預かりしていた個人情報は即座に完全消去されます。'
            : 'Enter your Reservation Code and Secret Cancel Token. Cancelling immediately shreds your encrypted personal information.' }}
    </p>

    <form action="{{ ($langPrefix ?? '') . '/reserve/lookup' }}" method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;align-items:end;">
        @csrf
        <div>
            <label style="display:block;font-weight:700;font-size:0.84rem;margin-bottom:5px;">{{ $isJa ? '予約コード' : 'Reservation Code' }}</label>
            <input type="text" name="reservation_code" required value="{{ old('reservation_code', $lookupCode) }}" placeholder="YAP-XXXX-XXXX"
                   style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-surface-alt);color:var(--t-text);font-family:monospace;">
        </div>
        <div>
            <label style="display:block;font-weight:700;font-size:0.84rem;margin-bottom:5px;">{{ $isJa ? '確認・キャンセル用合言葉' : 'Secret Cancel Token' }}</label>
            <input type="text" name="cancel_token" required value="{{ old('cancel_token', $lookupToken) }}" placeholder="XXXX-XXXX-XXXX"
                   style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-surface-alt);color:var(--t-text);font-family:monospace;">
        </div>
        <div>
            <button type="submit" class="btn-cta" style="width:100%;padding:10px 18px;cursor:pointer;">
                {{ $isJa ? '予約を照会する' : 'Look Up Booking' }}
            </button>
        </div>
    </form>
</div>

@if($found)
<div class="prose-card" style="border:2px solid var(--t-primary);">
    <h2 style="font-size:1.15rem;margin-bottom:12px;">📅 {{ $found->service?->title ?? 'Reservation' }}</h2>
    <div style="display:grid;gap:8px;font-size:0.92rem;margin-bottom:16px;">
        <div><strong>{{ $isJa ? '予約コード' : 'Code' }}:</strong> <code>{{ $found->reservation_code }}</code></div>
        <div><strong>{{ $isJa ? '日時' : 'Date & Time' }}:</strong> {{ $found->reserved_date->format('Y-m-d') }} {{ $found->time_slot }} ({{ $found->party_size }}{{ $isJa ? '名' : ' guest(s)' }})</div>
        <div><strong>{{ $isJa ? 'ステータス' : 'Status' }}:</strong>
            <span class="badge-cat">{{ strtoupper($found->status) }}</span>
        </div>
        <div><strong>{{ $isJa ? 'プライバシー状態' : 'Privacy Status' }}:</strong>
            @if($found->isShredded())
                🗑️ {{ $isJa ? '個人情報完全消去済み' : 'Personal data permanently shredded' }}
            @else
                🔒 {{ $isJa ? 'AES-256 暗号化保護中（照会画面には個人情報を表示しません）' : 'AES-256 Encrypted (PII hidden on lookup screen)' }}
            @endif
        </div>
    </div>

    @if($found->status !== 'cancelled' && $found->status !== 'completed')
        <form action="{{ ($langPrefix ?? '') . '/reserve/cancel' }}" method="post"
              onsubmit="return confirm({{ json_encode($isJa ? 'この予約をキャンセルし、個人情報を即座に完全消去しますか？' : 'Cancel this reservation and immediately shred your personal data?') }});">
            @csrf
            <input type="hidden" name="reservation_code" value="{{ $lookupCode }}">
            <input type="hidden" name="cancel_token" value="{{ $lookupToken }}">
            <button type="submit" style="padding:10px 18px;border-radius:8px;border:none;background:#dc2626;color:#fff;font-weight:700;cursor:pointer;">
                🗑️ {{ $isJa ? 'この予約をキャンセルして個人情報を消去する' : 'Cancel Reservation & Shred My Data' }}
            </button>
        </form>
    @endif
</div>
@endif
@endsection
