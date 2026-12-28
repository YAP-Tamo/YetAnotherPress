@extends('layouts.admin')

@section('title', __('セキュリティセンター'))
@section('heading', __('セキュリティ即応センター (SOC)'))

@section('content')
<div class="grid-2">
    <div class="card">
        <h2>{{ __('基本設定・緊急モード制御') }}</h2>
        <form action="{{ route('admin.security.settings') }}" method="post">
            @csrf
            <div class="field">
                <label>{{ __('サイトタイトル') }}</label>
                <input type="text" name="site_title" class="input" required value="{{ $settings['site_title'] ?? 'YetAnotherPress' }}">
            </div>
            <div class="field">
                <label>{{ __('キャッチフレーズ') }}</label>
                <input type="text" name="site_tagline" class="input" value="{{ $settings['site_tagline'] ?? '' }}">
            </div>
            <div class="field">
                <label>{{ __('緊急レスポンスモード') }}</label>
                <select name="security_mode">
                    <option value="normal" @selected(($settings['security_mode'] ?? 'normal') === 'normal')>{{ __('通常稼働 (normal)') }}</option>
                    <option value="read_only" @selected(($settings['security_mode'] ?? '') === 'read_only')>{{ __('読み取り専用 (read_only：全POST・コメントを即停止)') }}</option>
                    <option value="lockdown" @selected(($settings['security_mode'] ?? '') === 'lockdown')>{{ __('緊急ロックダウン (lockdown：管理者以外へ503停止画面)') }}</option>
                </select>
            </div>
            <div class="field" style="display:grid;gap:8px;">
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                    <input type="checkbox" name="comments_enabled" value="1" @checked(($settings['comments_enabled'] ?? '1') === '1')> {{ __('コメント機能を有効にする') }}
                </label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                    <input type="checkbox" name="comments_auto_approve" value="1" @checked(($settings['comments_auto_approve'] ?? '0') === '1')> {{ __('コメントを自動承認する（非推奨）') }}
                </label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                    <input type="checkbox" name="strict_csp" value="1" @checked(($settings['strict_csp'] ?? '1') === '1')> {{ __('厳格 Content-Security-Policy ヘッダーを送出') }}
                </label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                    <input type="checkbox" name="external_link_confirm" value="1" @checked(($settings['external_link_confirm'] ?? '1') === '1')> {{ __('外部サイトへのリンク遷移時に確認ダイアログを表示し、新しいタブで開く') }}
                </label>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('設定を即座に反映') }}</button>
        </form>

        <hr style="border:none;border-top:1px solid var(--a-border);margin:20px 0;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
            <div>
                <div style="font-weight:700;font-size:0.9rem;">{{ __('全セッション強制切断（キルスイッチ）') }}</div>
                <div style="font-size:0.78rem;color:var(--a-muted);">{{ __('現在のセッション数:') }} {{ $activeSessions }} {{ __('件') }}</div>
            </div>
            <form action="{{ route('admin.security.revoke_sessions') }}" method="post" onsubmit="return confirm({{ json_encode(__('自分以外の全ログインセッションを強制切断しますか？')) }});">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm">{{ __('他端末を強制切断') }}</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>{{ __('セキュリティヘルスチェック') }}</h2>
        <table>
            <tbody>
            @foreach($health as $h)
                <tr>
                    <td style="font-weight:600;">{{ $h['label'] }}</td>
                    <td style="font-family:monospace;font-size:0.82rem;">{{ $h['value'] }}</td>
                    <td><span class="badge {{ $h['ok'] ? 'badge-ok' : 'badge-warn' }}">{{ $h['ok'] ? 'OK' : __('推奨') }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div style="margin-top:12px;font-size:0.78rem;color:var(--a-muted);">
            {{ __('管理画面 URL の変更方法:') }} <code>.env</code> {{ __('に') }} <code>{{ __('ADMIN_PATH=任意の英数字パス') }}</code> {{ __('を設定し') }} <code>php artisan optimize</code> {{ __('を実行すると、') }}<code>/admin</code> {{ __('への探索を完全に回避できます（現在:') }} <code>/{{ $adminPath }}</code>）。
        </div>
    </div>
</div>

<div class="card">
    <h2 style="margin-bottom:6px;">🛡️ {{ __('管理画面アクセス制御 ＆ デコイ罠（自動 WAF 遮断）') }}</h2>
    <p style="font-size:0.82rem;color:var(--a-muted);margin:0 0 14px;">
        {{ __('管理画面へのアクセス元 IP 制限（CIDR 対応）と、WordPress ログイン画面や旧 /admin 等の存在しない攻撃対象パスを探索するボットを自動 WAF 遮断するデコイ罠（ハニーポット）を設定できます。') }}
    </p>
    <form action="{{ route('admin.security.access_defense') }}" method="post">
        @csrf
        <div class="grid-2" style="margin-bottom:14px;">
            <div style="padding:14px;border-radius:10px;border:1px solid var(--a-border);background:var(--a-bg);">
                <div style="font-weight:700;font-size:0.95rem;margin-bottom:8px;">🔒 {{ __('管理画面 IP 許可リスト') }}</div>
                <div style="font-size:0.8rem;color:var(--a-muted);margin-bottom:10px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span>{{ __('現在のあなたの接続元 IP:') }} <code style="font-weight:700;color:var(--a-text);">{{ $currentIp ?: 'unknown' }}</code></span>
                    @if($currentIp)
                        <button type="button" class="btn btn-ghost btn-sm" onclick="yapAddCurrentIp({{ json_encode($currentIp) }})">
                            + {{ __('現在のIPを追加') }}
                        </button>
                    @endif
                </div>
                <div class="field" style="margin-bottom:10px;">
                    <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;cursor:pointer;">
                        <input type="checkbox" name="admin_ip_allowlist_enabled" value="1" @checked(old('admin_ip_allowlist_enabled', $allowlistEnabled))>
                        <strong>{{ __('許可リスト外の IP からの管理画面アクセスを 403 拒否する') }}</strong>
                    </label>
                </div>
                <div class="field" style="margin-bottom:8px;">
                    <label>{{ __('許可する IP アドレス / CIDR（1行に1件・IPv4/IPv6対応）') }}</label>
                    <textarea id="yap-admin-ip-allowlist" name="admin_ip_allowlist" rows="4" class="input" style="font-family:monospace;font-size:0.82rem;" placeholder="203.0.113.10&#10;198.51.100.0/24">{{ old('admin_ip_allowlist', $allowlistRaw) }}</textarea>
                </div>
                <div style="font-size:0.76rem;color:var(--a-muted);line-height:1.55;">
                    ※ {{ __('ロックアウト防止のため、現在の接続元 IP が含まれていない状態では有効化できません。') }}<br>
                    ※ {{ __('回線 IP 変更等でログインできなくなった場合は、サーバーで') }} <code>php artisan yap:unlock-admin-ip</code> {{ __('を実行すると即座に解除できます。') }}
                </div>
            </div>

            <div style="padding:14px;border-radius:10px;border:1px solid var(--a-border);background:var(--a-bg);">
                <div style="font-weight:700;font-size:0.95rem;margin-bottom:8px;">🪤 {{ __('デコイ罠・攻撃ボット自動 WAF 遮断') }}</div>
                <div class="field" style="margin-bottom:10px;">
                    <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;cursor:pointer;">
                        <input type="checkbox" name="decoy_trap_enabled" value="1" @checked(old('decoy_trap_enabled', $decoyEnabled))>
                        <strong>{{ __('存在しない攻撃対象パスへの連続探索を検知して自動 IP 遮断する') }}</strong>
                    </label>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                    <div class="field" style="margin-bottom:0;">
                        <label>{{ __('自動遮断の閾値（10分以内）') }}</label>
                        @php $selThreshold = (int) old('decoy_trap_threshold', $decoyThreshold); @endphp
                        <select name="decoy_trap_threshold">
                            <option value="1" @selected($selThreshold === 1)>1 {{ __('回（即座に遮断）') }}</option>
                            <option value="2" @selected($selThreshold === 2)>2 {{ __('回検知で遮断') }}</option>
                            <option value="3" @selected($selThreshold === 3)>3 {{ __('回検知で遮断（推奨）') }}</option>
                            <option value="5" @selected($selThreshold === 5)>5 {{ __('回検知で遮断') }}</option>
                            <option value="10" @selected($selThreshold === 10)>10 {{ __('回検知で遮断') }}</option>
                        </select>
                    </div>
                    <div class="field" style="margin-bottom:0;">
                        <label>{{ __('自動遮断の期間') }}</label>
                        @php $selHours = (int) old('decoy_trap_block_hours', $decoyBlockHours); @endphp
                        <select name="decoy_trap_block_hours">
                            <option value="24" @selected($selHours === 24)>24 {{ __('時間（1日）') }}</option>
                            <option value="168" @selected($selHours === 168)>168 {{ __('時間（7日間・推奨）') }}</option>
                            <option value="720" @selected($selHours === 720)>720 {{ __('時間（30日間）') }}</option>
                            <option value="0" @selected($selHours === 0)>{{ __('無期限（手動解除まで）') }}</option>
                        </select>
                    </div>
                </div>
                <div style="font-size:0.76rem;color:var(--a-muted);line-height:1.55;">
                    <div style="font-weight:600;color:var(--a-text);margin-bottom:4px;">{{ __('現在監視中のデコイパス（:count 件）:', ['count' => count($decoyPaths)]) }}</div>
                    <div style="font-family:monospace;font-size:0.74rem;word-break:break-all;margin-bottom:6px;">
                        {{ implode(', ', $decoyPaths) }}
                    </div>
                    @if($adminPath === 'admin')
                        <div>💡 {{ __('現在 ADMIN_PATH が初期値 (/admin) のため /admin 系は除外されています。将来 ADMIN_PATH を変更すると /admin および /admin/login も自動的にデコイ罠へ組み込まれます。') }}</div>
                    @else
                        <div>✅ {{ __('ADMIN_PATH がカスタム設定済みのため、旧 /admin および /admin/login もデコイ罠として稼働中です。') }}</div>
                    @endif
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">{{ __('アクセス制御・デコイ罠設定を保存') }}</button>
    </form>
</div>

<script>
function yapAddCurrentIp(ip) {
    const el = document.getElementById('yap-admin-ip-allowlist');
    if (!el || !ip) return;
    const lines = el.value.split(/\r?\n/).map(s => s.trim()).filter(Boolean);
    if (!lines.includes(ip)) {
        lines.push(ip);
        el.value = lines.join('\n');
    }
}
</script>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
        <div>
            <h2 style="margin-bottom:4px;">{{ __('依存パッケージ脆弱性スキャン（') }}<code>composer audit</code>）</h2>
            <div style="font-size:0.8rem;color:var(--a-muted);">
                {{ __('最終スキャン:') }} {{ $auditAt ?? __('未実行') }}
                @if(is_array($auditResult))
                    {{ __('／ 検出脆弱性:') }}
                    <strong style="color:{{ ($auditResult['advisory_count'] ?? 0) > 0 ? 'var(--a-danger)' : 'var(--a-accent)' }};">
                        {{ $auditResult['advisory_count'] ?? 0 }} {{ __('件') }}
                    </strong>
                    {{ __('／ 非推奨パッケージ:') }} {{ $auditResult['abandoned_count'] ?? 0 }} {{ __('件') }}
                @endif
            </div>
        </div>
        <form action="{{ route('admin.security.audit') }}" method="post">
            @csrf
            <button type="submit" class="btn btn-blue">{{ __('今すぐ脆弱性スキャン実行') }}</button>
        </form>
    </div>

    @if(is_array($auditResult))
        @if(!empty($auditResult['error']))
            <div class="alert alert-err" style="margin-bottom:0;">{{ $auditResult['message'] ?? __('スキャンエラーが発生しました。') }}</div>
        @elseif(($auditResult['advisory_count'] ?? 0) === 0)
            <div class="alert alert-ok" style="margin-bottom:0;">{{ __('既知の脆弱性アドバイザリは検出されていません（0 件）。') }}</div>
        @else
            @php
                $advPkgs = implode(', ', array_keys($auditResult['advisories'] ?? []));
                $reportCopyText = "[" . ($settings['site_title'] ?? config('app.name')) . " / " . request()->getHost() . "]\n"
                    . __('YetAnotherPress セキュリティセンターの脆弱性スキャンで :count 件の既知脆弱性が検出されました。', ['count' => $auditResult['advisory_count'] ?? 0]) . "\n"
                    . __('対象パッケージ:') . " {$advPkgs}\n"
                    . __('サーバー上で composer update（および php artisan optimize:clear）の実施をお願いします。');
            @endphp
            <div style="padding:12px 14px;border-radius:10px;background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.4);margin-bottom:14px;font-size:0.84rem;line-height:1.6;">
                <div style="font-weight:700;margin-bottom:6px;">🛡️ {{ __('対処方法（セキュリティ保護のため管理画面からの自動更新は無効化しています）') }}</div>
                <ul style="margin:0 0 10px 18px;padding:0;">
                    <li><strong>{{ __('サーバーを管理していない場合（ブロガー・運用担当者様）：') }}</strong> {{ __('サーバー管理者または制作・保守担当者へ以下の報告文を共有し、更新をご依頼ください。') }}</li>
                    <li><strong>{{ __('ご自身でサーバーを操作できる場合（Docker 環境の例）：') }}</strong>
                        <code style="display:block;margin-top:4px;padding:6px 8px;border-radius:6px;background:var(--a-bg);border:1px solid var(--a-border);font-size:0.78rem;word-break:break-all;">docker exec &lt;PHPコンテナ名&gt; composer update --no-dev --no-interaction &amp;&amp; docker exec &lt;PHPコンテナ名&gt; php artisan optimize:clear</code>
                    </li>
                </ul>
                <button type="button" class="btn btn-warn btn-sm"
                        onclick="navigator.clipboard.writeText({{ json_encode($reportCopyText) }});this.textContent={{ json_encode('✅ ' . __('サーバー管理者への連絡文をコピーしました')) }};">
                    📋 {{ __('サーバー管理者への連絡文をコピー') }}
                </button>
            </div>
            <table>
                <thead><tr><th>{{ __('パッケージ') }}</th><th>{{ __('アドバイザリ / CVE') }}</th><th>{{ __('影響バージョン') }}</th></tr></thead>
                <tbody>
                @foreach(($auditResult['advisories'] ?? []) as $pkg => $items)
                    @foreach($items as $adv)
                        <tr>
                            <td style="font-family:monospace;font-weight:700;">{{ $pkg }}</td>
                            <td>
                                <strong>{{ $adv['title'] ?? 'Advisory' }}</strong>
                                @if(!empty($adv['cve'])) <span class="badge badge-danger">{{ $adv['cve'] }}</span> @endif
                                @if(!empty($adv['link'])) <div style="font-size:0.76rem;"><a href="{{ $adv['link'] }}" target="_blank" rel="noopener noreferrer">{{ $adv['link'] }}</a></div> @endif
                            </td>
                            <td style="font-family:monospace;font-size:0.8rem;">{{ $adv['affectedVersions'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
            </table>
        @endif
    @else
        <p style="font-size:0.86rem;color:var(--a-muted);">{{ __('「今すぐ脆弱性スキャン実行」ボタンを押すと、Laravel および依存ライブラリの既知 CVE をリアルタイム検査します。') }}</p>
    @endif
</div>

<div class="card">
    <h2>{{ __('動的 WAF ブロックルール（IP / User-Agent / パス）') }}</h2>
    <form action="{{ route('admin.security.rules.store') }}" method="post" style="display:grid;grid-template-columns:160px 1fr 1fr auto;gap:10px;margin-bottom:16px;">
        @csrf
        <select name="rule_type">
            <option value="ip_block">{{ __('IP アドレス遮断') }}</option>
            <option value="path_block">{{ __('パス部分一致遮断') }}</option>
            <option value="ua_block">{{ __('User-Agent 遮断') }}</option>
        </select>
        <input type="text" name="pattern" class="input" required placeholder="{{ __('例: 203.0.113.5 / wp-admin / BadBot') }}">
        <input type="text" name="reason" class="input" placeholder="{{ __('理由メモ（任意）') }}">
        <button type="submit" class="btn btn-warn">{{ __('即時ブロック追加') }}</button>
    </form>

    <table>
        <thead><tr><th>{{ __('種別') }}</th><th>{{ __('パターン') }}</th><th>{{ __('理由') }}</th><th>{{ __('有効期限') }}</th><th>{{ __('状態') }}</th><th>{{ __('操作') }}</th></tr></thead>
        <tbody>
        @foreach($rules as $r)
            <tr>
                <td><span class="badge badge-muted">{{ $r->rule_type }}</span></td>
                <td style="font-family:monospace;">{{ $r->pattern }}</td>
                <td style="color:var(--a-muted);">{{ $r->reason }}</td>
                <td style="font-size:0.78rem;color:var(--a-muted);white-space:nowrap;">
                    @if($r->expires_at)
                        {{ $r->expires_at->format('Y-m-d H:i') }}
                        @if($r->expires_at->isPast()) <span class="badge badge-muted">{{ __('期限切れ') }}</span> @endif
                    @else
                        {{ __('無期限') }}
                    @endif
                </td>
                <td><span class="badge {{ $r->is_active ? 'badge-ok' : 'badge-muted' }}">{{ $r->is_active ? __('有効') : __('停止') }}</span></td>
                <td style="display:flex;gap:6px;">
                    <form action="{{ route('admin.security.rules.toggle', $r) }}" method="post">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">{{ $r->is_active ? __('無効化') : __('有効化') }}</button>
                    </form>
                    <form action="{{ route('admin.security.rules.destroy', $r) }}" method="post">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="card" id="audit-logs">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
        <h2 style="margin:0;">{{ __('セキュリティ監査ログ') }}</h2>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <a href="{{ route('admin.security.index') }}#audit-logs" class="btn {{ $severity === 'all' ? 'btn-primary' : 'btn-ghost' }} btn-sm">{{ __('すべて') }}</a>
            <a href="{{ route('admin.security.index', ['severity' => 'alerts']) }}#audit-logs" class="btn {{ $severity === 'alerts' ? 'btn-danger' : 'btn-ghost' }} btn-sm">{{ __('警告・重大のみ') }}</a>
            <a href="{{ route('admin.security.index', ['severity' => 'warning']) }}#audit-logs" class="btn {{ $severity === 'warning' ? 'btn-warn' : 'btn-ghost' }} btn-sm">Warning</a>
            <a href="{{ route('admin.security.index', ['severity' => 'critical']) }}#audit-logs" class="btn {{ $severity === 'critical' ? 'btn-danger' : 'btn-ghost' }} btn-sm">Critical</a>
        </div>
    </div>
    <table>
        <thead><tr><th>{{ __('時刻') }}</th><th>{{ __('重要度') }}</th><th>{{ __('イベント') }}</th><th>{{ __('IP / パス') }}</th><th>{{ __('内容 / 対処ガイド') }}</th></tr></thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td style="color:var(--a-muted);white-space:nowrap;">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                <td><span class="badge {{ $log->severity === 'critical' ? 'badge-danger' : ($log->severity === 'warning' ? 'badge-warn' : 'badge-muted') }}">{{ $log->severity }}</span></td>
                <td>
                    <div style="font-weight:600;">{{ $log->label() }}</div>
                    <div style="font-family:monospace;font-size:0.74rem;color:var(--a-muted);">{{ $log->event_type }}</div>
                </td>
                <td style="font-family:monospace;font-size:0.8rem;">{{ $log->ip_address }}<br><span style="color:var(--a-muted);">{{ $log->path }}</span></td>
                <td style="font-size:0.8rem;max-width:380px;">
                    @if($log->summary())
                        <div style="font-weight:600;margin-bottom:3px;">{{ $log->summary() }}</div>
                    @endif
                    @if($log->guidance())
                        <div style="font-size:0.76rem;color:var(--a-muted);background:rgba(245,158,11,0.08);border-left:2px solid var(--a-warn);padding:4px 8px;border-radius:4px;margin-bottom:4px;line-height:1.5;">💡 {{ $log->guidance() }}</div>
                    @endif
                    @if(!empty($log->details_json))
                        <details style="font-size:0.74rem;color:var(--a-muted);">
                            <summary style="cursor:pointer;">{{ __('生データ (JSON)') }}</summary>
                            <div style="font-family:monospace;word-break:break-all;margin-top:3px;">{{ json_encode($log->details_json, JSON_UNESCAPED_UNICODE) }}</div>
                        </details>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" style="color:var(--a-muted);">{{ __('ログはありません。') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
