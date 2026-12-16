@extends('layouts.blog')

@php $isJa = ($currentLang ?? 'ja') === 'ja'; @endphp
@section('title', ($isJa ? 'オンライン予約' : 'Online Reservations') . ' — ' . $siteTitle)

@section('content')
<div class="prose-card" style="margin-bottom:20px;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
        <div>
            <h1 style="font-size:calc(1.6rem * var(--t-heading-scale));margin-bottom:6px;">
                📅 {{ $isJa ? 'オンライン予約' : 'Online Reservations' }}
            </h1>
            <p style="color:var(--t-muted);font-size:0.9rem;margin:0;">
                {{ $isJa ? '個人情報を暗号化保護し、利用終了後は自動消去するプライバシー重視の予約システムです。' : 'Privacy-first booking with AES-256 encryption and automatic post-visit data shredding.' }}
            </p>
        </div>
        <a href="{{ ($langPrefix ?? '') . '/reserve/lookup' }}" class="read-more-link" style="padding:8px 14px;border:1px solid var(--t-border);border-radius:8px;background:var(--t-surface-alt);">
            🔍 {{ $isJa ? '予約の確認・キャンセル' : 'Check / Cancel Booking' }}
        </a>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:8px;padding:10px 14px;border-radius:10px;background:var(--t-surface-alt);border:1px solid var(--t-border);font-size:0.8rem;color:var(--t-text);">
        <span>🔒 {{ $isJa ? '氏名・連絡先はAES-256暗号化保存' : 'AES-256 Encrypted PII' }}</span>
        <span>·</span>
        <span>🗑️ {{ $isJa ? '利用完了後に自動シュレッダー完全消去' : 'Auto-Shredded After Visit' }}</span>
        <span>·</span>
        <span>🛡️ {{ $isJa ? '会員登録不要・トラッキングCookie不使用' : 'No Account Required · Zero Tracking Cookies' }}</span>
    </div>
</div>

@if($services->isEmpty())
    <div class="prose-card">
        <p style="color:var(--t-muted);margin:0;">
            {{ $isJa ? '現在受付中の予約メニューはありません。' : 'No reservation menus are currently open.' }}
        </p>
    </div>
@else
    <div class="posts-grid-2">
        @foreach($services as $svc)
            <article class="card">
                <div class="card-accent-bar"></div>
                <div class="card-body">
                    <div class="card-meta">
                        <span class="badge-cat">{{ \App\Models\ReservationService::categories()[$svc->category] ?? $svc->category }}</span>
                        <span>⏱️ {{ $svc->duration_minutes }}{{ $isJa ? '分' : ' min' }}</span>
                        <span>👥 {{ $isJa ? '各枠定員' : 'Cap' }} {{ $svc->capacity_per_slot }}</span>
                    </div>
                    <h2 class="card-title">
                        <a href="{{ ($langPrefix ?? '') . '/reserve/' . $svc->slug }}">{{ $svc->title }}</a>
                    </h2>
                    @if($svc->description)
                        <p class="card-excerpt">{{ \Illuminate\Support\Str::limit($svc->description, 140) }}</p>
                    @endif
                    <div class="card-footer-row" style="margin-top:auto;">
                        <span style="font-size:0.76rem;color:var(--t-muted);">
                            🗑️ {{ $isJa ? "利用{$svc->retention_days}日後に個人情報自動消去" : "Auto-shred {$svc->retention_days}d after visit" }}
                        </span>
                        <a href="{{ ($langPrefix ?? '') . '/reserve/' . $svc->slug }}" class="btn-cta" style="padding:7px 14px;font-size:0.84rem;">
                            {{ $isJa ? '日時を選ぶ →' : 'Book Now →' }}
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
