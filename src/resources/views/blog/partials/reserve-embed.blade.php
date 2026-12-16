@php
    $isJa = ($currentLang ?? 'ja') === 'ja';
    $langPrefix = ($currentLang ?? 'ja') === 'ja' ? '' : '/' . $currentLang;
@endphp
<div class="yap-reserve-embed" style="margin:22px 0;padding:18px 20px;border-radius:14px;border:1px solid var(--t-border);background:var(--t-surface-alt);">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div style="flex:1;min-width:220px;">
            <div style="font-size:0.74rem;font-weight:700;color:var(--t-primary);margin-bottom:4px;">
                📅 {{ $isJa ? 'プライバシー重視・オンライン予約' : 'Privacy-First Online Reservation' }} · 🔒 AES-256
            </div>
            <div style="font-size:1.1rem;font-weight:800;color:var(--t-text);margin-bottom:4px;">{{ $service->title }}</div>
            @if($service->description)
                <div style="font-size:0.84rem;color:var(--t-muted);margin-bottom:6px;">{{ \Illuminate\Support\Str::limit($service->description, 110) }}</div>
            @endif
            <div style="font-size:0.76rem;color:var(--t-muted);">
                ⏱️ {{ $service->duration_minutes }}{{ $isJa ? '分' : ' min' }} ·
                👥 {{ $isJa ? '各枠定員' : 'Cap' }} {{ $service->capacity_per_slot }} ·
                🗑️ {{ $isJa ? "利用{$service->retention_days}日後に個人情報自動消去" : "Auto-shred {$service->retention_days}d after visit" }}
            </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:6px;min-width:160px;">
            <a href="{{ $langPrefix . '/reserve/' . $service->slug }}" class="btn-cta" style="text-align:center;padding:10px 16px;font-size:0.88rem;text-decoration:none;">
                {{ $isJa ? '空き状況を見て予約 →' : 'Check Slots & Book →' }}
            </a>
            <a href="{{ $langPrefix . '/reserve/lookup' }}" style="text-align:center;font-size:0.76rem;color:var(--t-muted);">
                {{ $isJa ? '予約の確認・キャンセル' : 'Check / Cancel' }}
            </a>
        </div>
    </div>
</div>
