@extends('layouts.admin')

@section('title', __('予約管理'))
@section('heading', __('📅 プライバシー重視・予約システム管理'))

@section('content')
<div class="card" style="margin-bottom:18px;border-color:rgba(46,229,168,0.35);">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <div style="font-weight:700;font-size:0.95rem;margin-bottom:4px;">🛡️ {{ __('個人情報ゼロ残留・不正アクセス防御アーキテクチャ') }}</div>
            <div style="font-size:0.8rem;color:var(--a-muted);">
                {{ __('予約者の氏名・連絡先は DB 内で AES-256 暗号化保存され、復号閲覧はすべて監査ログへ記録されます。利用終了後は自動シュレッダー（または手動ボタン）で個人情報を完全物理消去できます。') }}
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('admin.reservations.services.create') }}" class="btn btn-primary btn-sm">+ {{ __('新規予約メニュー作成') }}</a>
            <form action="{{ route('admin.reservations.shred_expired') }}" method="post" style="margin:0;" onsubmit="return confirm({{ json_encode(__('保持期限を過ぎた予約の個人情報を完全消去（シュレッダー処理）しますか？')) }});">
                @csrf
                <button type="submit" class="btn btn-warn btn-sm">🗑️ {{ __('期限切れ個人情報を一括消去') }}</button>
            </form>
            <a href="{{ route('reserve.index') }}" target="_blank" class="btn btn-ghost btn-sm">{{ __('公開予約ページを見る ↗') }}</a>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:12px;margin-bottom:20px;">
    <div class="card" style="padding:14px;">
        <div style="font-size:0.74rem;color:var(--a-muted);">{{ __('受付中メニュー') }}</div>
        <div style="font-size:1.6rem;font-weight:800;color:var(--a-accent);">{{ $stats['active_services'] }}</div>
    </div>
    <div class="card" style="padding:14px;">
        <div style="font-size:0.74rem;color:var(--a-muted);">{{ __('本日以降の予約') }}</div>
        <div style="font-size:1.6rem;font-weight:800;color:var(--a-text);">{{ $stats['upcoming'] }}</div>
    </div>
    <div class="card" style="padding:14px;">
        <div style="font-size:0.74rem;color:var(--a-muted);">{{ __('承認待ち') }}</div>
        <div style="font-size:1.6rem;font-weight:800;color:#f59e0b;">{{ $stats['pending'] }}</div>
    </div>
    <div class="card" style="padding:14px;">
        <div style="font-size:0.74rem;color:var(--a-muted);">{{ __('暗号化保管中の個人情報') }}</div>
        <div style="font-size:1.6rem;font-weight:800;color:#38bdf8;">{{ $stats['encrypted_pii'] }}</div>
    </div>
    <div class="card" style="padding:14px;">
        <div style="font-size:0.74rem;color:var(--a-muted);">{{ __('シュレッダー消去済み') }}</div>
        <div style="font-size:1.6rem;font-weight:800;color:#10b981;">{{ $stats['shredded_pii'] }}</div>
    </div>
</div>

{{-- Reservation Services --}}
<div class="card" style="margin-bottom:22px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
        <h2 style="margin:0;font-size:1.05rem;">📋 {{ __('予約メニュー一覧') }}</h2>
        <span style="font-size:0.78rem;color:var(--a-muted);">{{ __('記事本文に [[reserve:ID]] を貼ると予約カードを埋め込めます') }}</span>
    </div>

    @if($services->isEmpty())
        <p style="color:var(--a-muted);font-size:0.88rem;margin:0;">{{ __('まだ予約メニューがありません。「新規予約メニュー作成」からレストラン席・相談枠・診療予約などを作成してください。') }}</p>
    @else
        <div style="overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID / {{ __('メニュー名') }}</th>
                        <th>{{ __('定員・時間') }}</th>
                        <th>{{ __('自動消去') }}</th>
                        <th>{{ __('埋込コード') }}</th>
                        <th>{{ __('状態') }}</th>
                        <th>{{ __('操作') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($services as $svc)
                        <tr>
                            <td>
                                <strong>#{{ $svc->id }} {{ $svc->title }}</strong>
                                <div style="font-size:0.74rem;color:var(--a-muted);">
                                    <a href="{{ route('reserve.show', $svc->slug) }}" target="_blank">/reserve/{{ $svc->slug }} ↗</a>
                                    · {{ __('本日以降') }}: {{ $svc->upcoming_count }} {{ __('件') }}
                                </div>
                            </td>
                            <td style="font-size:0.82rem;">
                                {{ $svc->duration_minutes }}{{ __('分') }} / {{ __('各枠') }} {{ $svc->capacity_per_slot }}{{ __('名') }}
                                <div style="font-size:0.72rem;color:var(--a-muted);">{{ count($svc->slotTimes()) }} {{ __('枠/日') }}</div>
                            </td>
                            <td style="font-size:0.82rem;">
                                🗑️ {{ $svc->retention_days }}{{ __('日後') }}
                            </td>
                            <td>
                                <code style="font-size:0.78rem;padding:2px 6px;border-radius:4px;background:var(--a-bg);border:1px solid var(--a-border);">[[reserve:{{ $svc->id }}]]</code>
                            </td>
                            <td>
                                @if($svc->is_active)
                                    <span class="badge badge-ok">{{ __('受付中') }}</span>
                                @else
                                    <span class="badge badge-muted">{{ __('停止中') }}</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                <a href="{{ route('admin.reservations.services.edit', $svc) }}" class="btn btn-ghost btn-sm">{{ __('編集') }}</a>
                                <form action="{{ route('admin.reservations.services.destroy', $svc) }}" method="post" style="display:inline;" onsubmit="return confirm({{ json_encode(__('この予約メニューと紐づく予約履歴を削除しますか？')) }});">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Reservations Ledger --}}
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:10px;">
        <h2 style="margin:0;font-size:1.05rem;">🔐 {{ __('予約台帳（個人情報は既定マスク表示）') }}</h2>
        <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <select name="service_id" class="input" style="width:auto;padding:5px 8px;font-size:0.8rem;" onchange="this.form.submit()">
                <option value="">{{ __('すべてのメニュー') }}</option>
                @foreach($services as $svc)
                    <option value="{{ $svc->id }}" @selected($serviceId === $svc->id)>{{ $svc->title }}</option>
                @endforeach
            </select>
            <select name="status" class="input" style="width:auto;padding:5px 8px;font-size:0.8rem;" onchange="this.form.submit()">
                <option value="">{{ __('すべてのステータス') }}</option>
                <option value="confirmed" @selected($statusFilter === 'confirmed')>{{ __('確定 (confirmed)') }}</option>
                <option value="pending" @selected($statusFilter === 'pending')>{{ __('承認待ち (pending)') }}</option>
                <option value="completed" @selected($statusFilter === 'completed')>{{ __('利用完了 (completed)') }}</option>
                <option value="cancelled" @selected($statusFilter === 'cancelled')>{{ __('キャンセル (cancelled)') }}</option>
            </select>
        </form>
    </div>

    @if($reservations->isEmpty())
        <p style="color:var(--a-muted);font-size:0.88rem;margin:0;">{{ __('該当する予約はまだありません。') }}</p>
    @else
        <div style="overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('予約コード') }}</th>
                        <th>{{ __('日時・人数') }}</th>
                        <th>{{ __('メニュー') }}</th>
                        <th>{{ __('個人情報（AES-256保護）') }}</th>
                        <th>{{ __('ステータス') }}</th>
                        <th>{{ __('操作') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reservations as $r)
                        <tr>
                            <td>
                                <code style="font-weight:700;">{{ $r->reservation_code }}</code>
                                <div style="font-size:0.72rem;color:var(--a-muted);">{{ $r->created_at->format('m/d H:i') }}</div>
                            </td>
                            <td style="white-space:nowrap;">
                                <strong>{{ $r->reserved_date->format('Y-m-d') }} {{ $r->time_slot }}</strong>
                                <div style="font-size:0.76rem;color:var(--a-muted);">{{ $r->party_size }}{{ __('名') }}</div>
                            </td>
                            <td style="font-size:0.84rem;">{{ $r->service?->title ?? '-' }}</td>
                            <td>
                                @if($r->isShredded())
                                    <span class="badge badge-ok">🗑️ {{ __('個人情報完全消去済み') }}</span>
                                    <div style="font-size:0.7rem;color:var(--a-muted);">{{ $r->shredded_at->format('Y-m-d H:i') }}</div>
                                @else
                                    <button type="button" class="btn btn-blue btn-sm" onclick="revealReservationPii({{ $r->id }})">
                                        🔓 {{ __('復号して確認（監査記録）') }}
                                    </button>
                                @endif
                            </td>
                            <td>
                                <form action="{{ route('admin.reservations.status', $r) }}" method="post" style="margin:0;">
                                    @csrf
                                    <select name="status" class="input" style="padding:4px 6px;font-size:0.78rem;width:auto;" onchange="this.form.submit()">
                                        <option value="confirmed" @selected($r->status === 'confirmed')>{{ __('確定') }}</option>
                                        <option value="pending" @selected($r->status === 'pending')>{{ __('承認待ち') }}</option>
                                        <option value="completed" @selected($r->status === 'completed')>{{ __('利用完了') }}</option>
                                        <option value="cancelled" @selected($r->status === 'cancelled')>{{ __('キャンセル') }}</option>
                                    </select>
                                </form>
                            </td>
                            <td style="white-space:nowrap;">
                                @if(!$r->isShredded())
                                    <form action="{{ route('admin.reservations.shred_one', $r) }}" method="post" style="display:inline;" onsubmit="return confirm({{ json_encode(__('この予約の氏名・連絡先・備考を即座に完全消去しますか？（元に戻せません）')) }});">
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-sm">🗑️ {{ __('即時消去') }}</button>
                                    </form>
                                @else
                                    <span style="font-size:0.75rem;color:var(--a-muted);">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px;">{{ $reservations->links() }}</div>
    @endif
</div>

{{-- Audited PII Reveal Modal --}}
<div id="pii-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.65);z-index:200;align-items:center;justify-content:center;padding:16px;">
    <div class="card" style="max-width:460px;width:100%;border-color:var(--a-blue);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <strong style="font-size:1rem;">🔓 {{ __('予約者情報（復号表示・監査ログ記録済）') }}</strong>
            <button type="button" class="btn btn-ghost btn-sm" onclick="closePiiModal()">×</button>
        </div>
        <div id="pii-modal-body" style="display:grid;gap:8px;font-size:0.9rem;"></div>
    </div>
</div>

<script>
const PII_REVEAL_BASE = @json(url(config('yetanotherpress.admin_path', 'admin') . '/reservations'));
const PII_CSRF = document.querySelector('meta[name="csrf-token"]').content;

async function revealReservationPii(id) {
    const modal = document.getElementById('pii-modal');
    const body = document.getElementById('pii-modal-body');
    body.innerHTML = '<div style="color:var(--a-muted);">' + @json(__('復号中...')) + '</div>';
    modal.style.display = 'flex';
    try {
        const res = await fetch(PII_REVEAL_BASE + '/' + id + '/reveal', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': PII_CSRF, 'Accept': 'application/json' }
        });
        const d = await res.json();
        body.innerHTML = `
            <div><strong>${@json(__('予約コード'))}:</strong> <code>${d.code}</code></div>
            <div><strong>${@json(__('お名前'))}:</strong> ${escapeHtml(d.name)}</div>
            <div><strong>${@json(__('ご連絡先'))}:</strong> ${escapeHtml(d.contact)}</div>
            <div><strong>${@json(__('ご要望・備考'))}:</strong><div style="white-space:pre-wrap;padding:8px;border-radius:6px;background:var(--a-bg);margin-top:4px;">${escapeHtml(d.note || '-')}</div></div>
            <div style="font-size:0.74rem;color:var(--a-muted);margin-top:4px;">🛡️ ${@json(__('この閲覧操作はセキュリティ監査ログに記録されました。'))}</div>
        `;
    } catch (e) {
        body.innerHTML = '<div style="color:#ef4444;">' + @json(__('復号に失敗しました。')) + '</div>';
    }
}
function closePiiModal() {
    document.getElementById('pii-modal').style.display = 'none';
}
function escapeHtml(s) {
    return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
</script>
@endsection
