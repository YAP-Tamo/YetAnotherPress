@extends('layouts.admin')

@section('title', 'セキュリティセンター')
@section('heading', 'セキュリティ即応センター (SOC)')

@section('content')
<div class="grid-2">
    <div class="card">
        <h2>基本設定・緊急モード制御</h2>
        <form action="{{ route('admin.security.settings') }}" method="post">
            @csrf
            <div class="field">
                <label>サイトタイトル</label>
                <input type="text" name="site_title" class="input" required value="{{ $settings['site_title'] ?? 'RetroPC Lab' }}">
            </div>
            <div class="field">
                <label>キャッチフレーズ</label>
                <input type="text" name="site_tagline" class="input" value="{{ $settings['site_tagline'] ?? '' }}">
            </div>
            <div class="field">
                <label>緊急レスポンスモード</label>
                <select name="security_mode">
                    <option value="normal" @selected(($settings['security_mode'] ?? 'normal') === 'normal')>通常稼働 (normal)</option>
                    <option value="read_only" @selected(($settings['security_mode'] ?? '') === 'read_only')>読み取り専用 (read_only：全POST・コメントを即停止)</option>
                    <option value="lockdown" @selected(($settings['security_mode'] ?? '') === 'lockdown')>緊急ロックダウン (lockdown：管理者以外へ503停止画面)</option>
                </select>
            </div>
            <div class="field" style="display:grid;gap:8px;">
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                    <input type="checkbox" name="comments_enabled" value="1" @checked(($settings['comments_enabled'] ?? '1') === '1')> コメント機能を有効にする
                </label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                    <input type="checkbox" name="comments_auto_approve" value="1" @checked(($settings['comments_auto_approve'] ?? '0') === '1')> コメントを自動承認する（非推奨）
                </label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                    <input type="checkbox" name="strict_csp" value="1" @checked(($settings['strict_csp'] ?? '1') === '1')> 厳格 Content-Security-Policy ヘッダーを送出
                </label>
            </div>
            <button type="submit" class="btn btn-primary">設定を即座に反映</button>
        </form>

        <hr style="border:none;border-top:1px solid var(--a-border);margin:20px 0;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
            <div>
                <div style="font-weight:700;font-size:0.9rem;">全セッション強制切断（キルスイッチ）</div>
                <div style="font-size:0.78rem;color:var(--a-muted);">現在のセッション数: {{ $activeSessions }} 件</div>
            </div>
            <form action="{{ route('admin.security.revoke_sessions') }}" method="post" onsubmit="return confirm('自分以外の全ログインセッションを強制切断しますか？');">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm">他端末を強制切断</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>セキュリティヘルスチェック</h2>
        <table>
            <tbody>
            @foreach($health as $h)
                <tr>
                    <td style="font-weight:600;">{{ $h['label'] }}</td>
                    <td style="font-family:monospace;font-size:0.82rem;">{{ $h['value'] }}</td>
                    <td><span class="badge {{ $h['ok'] ? 'badge-ok' : 'badge-warn' }}">{{ $h['ok'] ? 'OK' : '推奨' }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div style="margin-top:12px;font-size:0.78rem;color:var(--a-muted);">
            管理画面 URL の変更方法: <code>.env</code> に <code>ADMIN_PATH=任意の英数字パス</code> を設定し <code>php artisan optimize</code> を実行すると、<code>/admin</code> への探索を完全に回避できます（現在: <code>/{{ $adminPath }}</code>）。
        </div>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
        <div>
            <h2 style="margin-bottom:4px;">依存パッケージ脆弱性スキャン（<code>composer audit</code>）</h2>
            <div style="font-size:0.8rem;color:var(--a-muted);">
                最終スキャン: {{ $auditAt ?? '未実行' }}
                @if(is_array($auditResult))
                    ／ 検出脆弱性:
                    <strong style="color:{{ ($auditResult['advisory_count'] ?? 0) > 0 ? 'var(--a-danger)' : 'var(--a-accent)' }};">
                        {{ $auditResult['advisory_count'] ?? 0 }} 件
                    </strong>
                    ／ 非推奨パッケージ: {{ $auditResult['abandoned_count'] ?? 0 }} 件
                @endif
            </div>
        </div>
        <form action="{{ route('admin.security.audit') }}" method="post">
            @csrf
            <button type="submit" class="btn btn-blue">今すぐ脆弱性スキャン実行</button>
        </form>
    </div>

    @if(is_array($auditResult))
        @if(!empty($auditResult['error']))
            <div class="alert alert-err" style="margin-bottom:0;">{{ $auditResult['message'] ?? 'スキャンエラーが発生しました。' }}</div>
        @elseif(($auditResult['advisory_count'] ?? 0) === 0)
            <div class="alert alert-ok" style="margin-bottom:0;">既知の脆弱性アドバイザリは検出されていません（0 件）。</div>
        @else
            <table>
                <thead><tr><th>パッケージ</th><th>アドバイザリ / CVE</th><th>影響バージョン</th></tr></thead>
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
        <p style="font-size:0.86rem;color:var(--a-muted);">「今すぐ脆弱性スキャン実行」ボタンを押すと、Laravel および依存ライブラリの既知 CVE をリアルタイム検査します。</p>
    @endif
</div>

<div class="card">
    <h2>動的 WAF ブロックルール（IP / User-Agent / パス）</h2>
    <form action="{{ route('admin.security.rules.store') }}" method="post" style="display:grid;grid-template-columns:160px 1fr 1fr auto;gap:10px;margin-bottom:16px;">
        @csrf
        <select name="rule_type">
            <option value="ip_block">IP アドレス遮断</option>
            <option value="path_block">パス部分一致遮断</option>
            <option value="ua_block">User-Agent 遮断</option>
        </select>
        <input type="text" name="pattern" class="input" required placeholder="例: 203.0.113.5 / wp-admin / BadBot">
        <input type="text" name="reason" class="input" placeholder="理由メモ（任意）">
        <button type="submit" class="btn btn-warn">即時ブロック追加</button>
    </form>

    <table>
        <thead><tr><th>種別</th><th>パターン</th><th>理由</th><th>状態</th><th>操作</th></tr></thead>
        <tbody>
        @foreach($rules as $r)
            <tr>
                <td><span class="badge badge-muted">{{ $r->rule_type }}</span></td>
                <td style="font-family:monospace;">{{ $r->pattern }}</td>
                <td style="color:var(--a-muted);">{{ $r->reason }}</td>
                <td><span class="badge {{ $r->is_active ? 'badge-ok' : 'badge-muted' }}">{{ $r->is_active ? '有効' : '停止' }}</span></td>
                <td style="display:flex;gap:6px;">
                    <form action="{{ route('admin.security.rules.toggle', $r) }}" method="post">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">{{ $r->is_active ? '無効化' : '有効化' }}</button>
                    </form>
                    <form action="{{ route('admin.security.rules.destroy', $r) }}" method="post">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">削除</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
        <h2 style="margin:0;">セキュリティ監査ログ</h2>
        <div style="display:flex;gap:6px;">
            <a href="{{ route('admin.security.index') }}" class="btn btn-ghost btn-sm">すべて</a>
            <a href="{{ route('admin.security.index', ['severity' => 'warning']) }}" class="btn btn-warn btn-sm">Warning</a>
            <a href="{{ route('admin.security.index', ['severity' => 'critical']) }}" class="btn btn-danger btn-sm">Critical</a>
        </div>
    </div>
    <table>
        <thead><tr><th>時刻</th><th>重要度</th><th>イベント</th><th>IP / パス</th><th>詳細</th></tr></thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td style="color:var(--a-muted);white-space:nowrap;">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                <td><span class="badge {{ $log->severity === 'critical' ? 'badge-danger' : ($log->severity === 'warning' ? 'badge-warn' : 'badge-muted') }}">{{ $log->severity }}</span></td>
                <td>{{ $log->event_type }}</td>
                <td style="font-family:monospace;font-size:0.8rem;">{{ $log->ip_address }}<br><span style="color:var(--a-muted);">{{ $log->path }}</span></td>
                <td style="font-size:0.78rem;color:var(--a-muted);max-width:300px;word-break:break-all;">{{ json_encode($log->details_json, JSON_UNESCAPED_UNICODE) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" style="color:var(--a-muted);">ログはありません。</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
