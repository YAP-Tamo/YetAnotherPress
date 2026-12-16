@extends('layouts.blog')

@php
    $isJa = ($currentLang ?? 'ja') === 'ja';
    $receipt = session('reservation_receipt');
@endphp
@section('title', $service->title . ' — ' . ($isJa ? 'オンライン予約' : 'Reservation') . ' — ' . $siteTitle)

@section('content')
<div style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;font-size:0.86rem;">
    <a href="{{ ($langPrefix ?? '') . '/reserve' }}">← {{ $isJa ? '予約メニュー一覧へ戻る' : 'Back to Reservations' }}</a>
    <a href="{{ ($langPrefix ?? '') . '/reserve/lookup' }}">🔍 {{ $isJa ? '予約の確認・キャンセル' : 'Check / Cancel Booking' }}</a>
</div>

@if($receipt)
<div class="prose-card" style="margin-bottom:22px;border:2px solid var(--t-primary);background:var(--t-surface);">
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
        <span style="font-size:1.5rem;">✅</span>
        <h2 style="margin:0;font-size:1.25rem;color:var(--t-primary);">
            {{ $receipt['status'] === 'confirmed'
                ? ($isJa ? 'ご予約が確定しました！' : 'Your Reservation Is Confirmed!')
                : ($isJa ? 'ご予約リクエストを受け付けました（確認待ち）' : 'Reservation Request Received (Pending Confirmation)') }}
        </h2>
    </div>
    <p style="font-size:0.9rem;color:var(--t-text);margin-bottom:14px;">
        {{ $isJa
            ? '以下の「予約コード」と「確認・キャンセル用合言葉」を必ず控えてください（セキュリティ保護のため、合言葉は今この画面で一度だけ表示されます）。'
            : 'Please save your Reservation Code and Secret Cancel Token below. For your privacy, the token is shown only once.' }}
    </p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:14px;">
        <div style="padding:12px 14px;border-radius:10px;background:var(--t-surface-alt);border:1px solid var(--t-border);">
            <div style="font-size:0.75rem;color:var(--t-muted);">{{ $isJa ? '予約コード' : 'Reservation Code' }}</div>
            <div style="font-size:1.25rem;font-weight:800;font-family:monospace;letter-spacing:0.06em;color:var(--t-text);">{{ $receipt['code'] }}</div>
        </div>
        <div style="padding:12px 14px;border-radius:10px;background:var(--t-surface-alt);border:1px solid var(--t-primary);">
            <div style="font-size:0.75rem;color:var(--t-muted);">{{ $isJa ? '確認・キャンセル用合言葉（一回限り表示）' : 'Secret Cancel Token (Shown Once)' }}</div>
            <div style="font-size:1.2rem;font-weight:800;font-family:monospace;letter-spacing:0.05em;color:var(--t-primary);">{{ $receipt['cancel_token'] }}</div>
        </div>
    </div>
    <div style="font-size:0.86rem;color:var(--t-muted);line-height:1.7;">
        <div><strong>{{ $isJa ? 'メニュー' : 'Menu' }}:</strong> {{ $receipt['service_title'] }}</div>
        <div><strong>{{ $isJa ? '日時' : 'Date & Time' }}:</strong> {{ $receipt['date'] }} {{ $receipt['slot'] }} ({{ $receipt['party_size'] }}{{ $isJa ? '名' : ' guest(s)' }})</div>
        <div>🔒 {{ $isJa
            ? "お預かりした個人情報は暗号化保存され、利用日の {$receipt['retention_days']} 日後に自動で完全消去されます。"
            : "Your encrypted details will be automatically shredded {$receipt['retention_days']} day(s) after your visit." }}</div>
    </div>
</div>
@endif

<div class="prose-card">
    <div class="card-meta" style="margin-bottom:8px;">
        <span class="badge-cat">{{ \App\Models\ReservationService::categories()[$service->category] ?? $service->category }}</span>
        <span>⏱️ {{ $service->duration_minutes }}{{ $isJa ? '分' : ' min' }}</span>
        <span>👥 {{ $isJa ? '各枠定員' : 'Capacity' }} {{ $service->capacity_per_slot }}</span>
        <span>{{ $service->auto_confirm ? ($isJa ? '⚡ 即時確定' : '⚡ Instant Confirm') : ($isJa ? '🕒 承認制' : '🕒 Approval Required') }}</span>
    </div>

    <h1 style="font-size:calc(1.55rem * var(--t-heading-scale));margin-bottom:10px;">{{ $service->title }}</h1>
    @if($service->description)
        <p style="color:var(--t-muted);margin-bottom:18px;white-space:pre-line;">{{ $service->description }}</p>
    @endif

    <div style="padding:10px 14px;border-radius:10px;background:var(--t-surface-alt);border:1px solid var(--t-border);font-size:0.8rem;color:var(--t-text);margin-bottom:20px;">
        🛡️ <strong>{{ $isJa ? 'プライバシー保護設計：' : 'Privacy-First Protection:' }}</strong>
        {{ $isJa
            ? "入力いただいたお名前・連絡先はサーバー内で AES-256 暗号化保存され、利用日から {$service->retention_days} 日後に自動で完全消去（シュレッダー処理）されます。会員登録は不要です。"
            : "Your name and contact are AES-256 encrypted at rest and automatically shredded {$service->retention_days} day(s) after your visit. No account required." }}
    </div>

    @if($errors->any())
        <div style="background:#fef2f2;border:1px solid #ef4444;color:#991b1b;padding:12px 14px;border-radius:10px;margin-bottom:16px;font-size:0.86rem;">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ ($langPrefix ?? '') . '/reserve/' . $service->slug }}" method="post" id="yap-reserve-form" style="display:grid;gap:16px;">
        @csrf
        <input type="hidden" name="_rendered_at" value="{{ $formRenderedAt }}">
        {{-- Anti-bot Honeypot (hidden from real users) --}}
        <div style="position:absolute;left:-9999px;top:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
            <label>Website <input type="text" name="website_hp" tabindex="-1" autocomplete="off"></label>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;">
            <div>
                <label for="res-date" style="display:block;font-weight:700;font-size:0.88rem;margin-bottom:6px;">
                    1. {{ $isJa ? 'ご希望日 *' : 'Select Date *' }}
                </label>
                <input id="res-date" type="date" name="reserved_date" required
                       min="{{ $minDate }}" max="{{ $maxDate }}"
                       value="{{ old('reserved_date', $defaultDate) }}"
                       style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-surface-alt);color:var(--t-text);font-size:0.95rem;">
            </div>
            <div>
                <label for="res-party" style="display:block;font-weight:700;font-size:0.88rem;margin-bottom:6px;">
                    2. {{ $isJa ? '人数 *' : 'Party Size *' }}
                </label>
                <select id="res-party" name="party_size" required
                        style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-surface-alt);color:var(--t-text);font-size:0.95rem;">
                    @for($n = 1; $n <= max(1, (int) $service->capacity_per_slot); $n++)
                        <option value="{{ $n }}" @selected((int) old('party_size', 1) === $n)>{{ $n }}{{ $isJa ? ' 名' : ' guest(s)' }}</option>
                    @endfor
                </select>
            </div>
        </div>

        <div>
            <label style="display:block;font-weight:700;font-size:0.88rem;margin-bottom:8px;">
                3. {{ $isJa ? 'ご希望時間帯 *' : 'Select Time Slot *' }}
            </label>
            <input type="hidden" name="time_slot" id="res-time-slot" value="{{ old('time_slot', '') }}" required>
            <div id="res-slots-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(126px,1fr));gap:8px;"></div>
            <div id="res-slots-msg" style="font-size:0.82rem;color:var(--t-muted);margin-top:6px;"></div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;padding-top:12px;border-top:1px solid var(--t-border);">
            <div>
                <label for="res-name" style="display:block;font-weight:700;font-size:0.88rem;margin-bottom:6px;">
                    {{ $isJa ? 'お名前（ニックネーム可） *' : 'Your Name / Nickname *' }}
                </label>
                <input id="res-name" type="text" name="guest_name" required maxlength="80"
                       value="{{ old('guest_name') }}"
                       placeholder="{{ $isJa ? '例: 山田 太郎 / タロウ' : 'e.g. Alex Smith' }}"
                       style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-surface-alt);color:var(--t-text);">
            </div>
            <div>
                <label for="res-contact" style="display:block;font-weight:700;font-size:0.88rem;margin-bottom:6px;">
                    {{ $isJa
                        ? ($service->require_contact ? 'ご連絡先（メールまたは電話番号） *' : 'ご連絡先（任意・空欄で匿名予約可）')
                        : ($service->require_contact ? 'Contact (Email or Phone) *' : 'Contact (Optional)') }}
                </label>
                <input id="res-contact" type="text" name="guest_contact" @if($service->require_contact) required @endif maxlength="120"
                       value="{{ old('guest_contact') }}"
                       placeholder="{{ $isJa ? 'example@mail.com または 090-xxxx-xxxx' : 'email@example.com or phone' }}"
                       style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-surface-alt);color:var(--t-text);">
            </div>
        </div>

        <div>
            <label for="res-note" style="display:block;font-weight:700;font-size:0.88rem;margin-bottom:6px;">
                {{ $isJa ? 'ご要望・備考（任意・暗号化保護されます）' : 'Notes / Requests (Optional, Encrypted)' }}
            </label>
            <textarea id="res-note" name="guest_note" rows="2" maxlength="400"
                      placeholder="{{ $isJa ? 'アレルギーや事前にお伝えしたいことがあればご記入ください' : 'Any special requests...' }}"
                      style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-surface-alt);color:var(--t-text);">{{ old('guest_note') }}</textarea>
        </div>

        <label style="display:flex;align-items:flex-start;gap:8px;font-size:0.85rem;color:var(--t-text);cursor:pointer;">
            <input type="checkbox" name="privacy_agree" value="1" required @checked(old('privacy_agree')) style="margin-top:3px;">
            <span>
                {{ $isJa
                    ? "入力情報が暗号化保存され、利用日の {$service->retention_days} 日後に自動消去されること、およびプライバシーポリシーに同意して予約を送信します。"
                    : "I agree to the Privacy Policy and understand my encrypted details will be automatically shredded {$service->retention_days} day(s) after my visit." }}
            </span>
        </label>

        <div>
            <button type="submit" id="res-submit-btn" class="btn-cta" style="padding:12px 26px;font-size:0.96rem;cursor:pointer;">
                🔒 {{ $service->auto_confirm ? ($isJa ? 'この内容で予約を確定する' : 'Confirm Reservation') : ($isJa ? '予約リクエストを送信する' : 'Submit Reservation Request') }}
            </button>
        </div>
    </form>
</div>

<script>
(function() {
    const SLOTS_URL = @json(($langPrefix ?? '') . '/reserve/' . $service->slug . '/slots');
    const IS_JA = @json($isJa);
    const initialData = @json($initialAvailability);
    const dateInput = document.getElementById('res-date');
    const partySelect = document.getElementById('res-party');
    const hiddenSlot = document.getElementById('res-time-slot');
    const grid = document.getElementById('res-slots-grid');
    const msg = document.getElementById('res-slots-msg');
    let currentData = initialData;

    function renderSlots(data) {
        currentData = data;
        const need = parseInt(partySelect.value || '1', 10);
        grid.innerHTML = '';
        if (!data.bookable) {
            hiddenSlot.value = '';
            msg.textContent = IS_JA ? 'この日は休業日または受付期間外です。別の日付をお選びください。' : 'Closed or outside booking window. Please choose another date.';
            return;
        }
        msg.textContent = '';
        let anyAvail = false;
        (data.slots || []).forEach(s => {
            const ok = s.available && s.remaining >= need;
            if (ok) anyAvail = true;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.disabled = !ok;
            const selected = ok && hiddenSlot.value === s.time;
            btn.style.cssText = 'padding:10px 8px;border-radius:8px;border:1px solid ' + (selected ? 'var(--t-primary)' : 'var(--t-border)') + ';background:' + (selected ? 'var(--t-primary)' : (ok ? 'var(--t-surface-alt)' : 'transparent')) + ';color:' + (selected ? '#fff' : (ok ? 'var(--t-text)' : 'var(--t-muted)')) + ';cursor:' + (ok ? 'pointer' : 'not-allowed') + ';opacity:' + (ok ? '1' : '0.45') + ';text-align:center;font-weight:700;font-size:0.88rem;';
            const sub = ok
                ? (IS_JA ? ('残 ' + s.remaining) : (s.remaining + ' left'))
                : (IS_JA ? '満席' : 'Full');
            btn.innerHTML = '<div>' + s.time + '</div><div style="font-size:0.72rem;font-weight:600;opacity:0.85;">' + sub + '</div>';
            if (ok) {
                btn.onclick = () => {
                    hiddenSlot.value = s.time;
                    renderSlots(currentData);
                };
            }
            grid.appendChild(btn);
        });
        if (!anyAvail) {
            hiddenSlot.value = '';
            msg.textContent = IS_JA ? '選択人数で予約可能な時間枠がありません。日付または人数を変更してください。' : 'No available slots for this party size.';
        } else if (!hiddenSlot.value || !(data.slots || []).some(s => s.time === hiddenSlot.value && s.available && s.remaining >= need)) {
            const firstOk = (data.slots || []).find(s => s.available && s.remaining >= need);
            if (firstOk) {
                hiddenSlot.value = firstOk.time;
                renderSlots(currentData);
            }
        }
    }

    async function loadSlots() {
        msg.textContent = IS_JA ? '空き状況を確認中...' : 'Checking availability...';
        try {
            const r = await fetch(SLOTS_URL + '?date=' + encodeURIComponent(dateInput.value));
            const j = await r.json();
            renderSlots(j);
        } catch (e) {
            msg.textContent = IS_JA ? '空き状況の取得に失敗しました。' : 'Failed to load availability.';
        }
    }

    dateInput.addEventListener('change', loadSlots);
    partySelect.addEventListener('change', () => renderSlots(currentData));
    renderSlots(initialData);
})();
</script>
@endsection
