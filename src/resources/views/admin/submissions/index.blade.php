@extends('layouts.admin')

@section('title', __('読者ファイル投稿管理'))
@section('heading', __('📤 読者ファイル投稿（自動セキュリティ検査・承認公開）'))

@section('actions')
    <a href="/submit" target="_blank" class="btn btn-ghost btn-sm">{{ __('公開投稿フォームを開く ↗') }}</a>
    <a href="{{ route('admin.submissions.index') }}" class="btn btn-ghost btn-sm">{{ __('すべて') }}</a>
    <a href="{{ route('admin.submissions.index', ['status' => 'pending']) }}" class="btn btn-warn btn-sm">{{ __('承認待ち') }}</a>
    <a href="{{ route('admin.submissions.index', ['status' => 'approved']) }}" class="btn btn-primary btn-sm">{{ __('公開済み') }}</a>
@endsection

@section('content')
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
        <h2 style="margin:0;">{{ __('🛡️ 投稿受付・自動検査設定') }}</h2>
        <span class="badge {{ $cfg['enabled'] ? 'badge-ok' : 'badge-muted' }}">
            {{ $cfg['enabled'] ? __('受付中 (/submit)') : __('受付停止中') }}
        </span>
    </div>

    <form action="{{ route('admin.submissions.settings') }}" method="post">
        @csrf
        <div class="field">
            <label style="display:inline-flex;align-items:center;gap:8px;color:var(--a-text);cursor:pointer;font-weight:700;">
                <input type="checkbox" name="submissions_enabled" value="1" @checked($cfg['enabled'])>
                {{ __('公開フォーム（/submit）で読者からのファイル投稿を受け付ける') }}
            </label>
        </div>

        <div class="grid-3">
            <div class="field">
                <label>{{ __('1ファイル最大サイズ (MB / 1〜50)') }}</label>
                <input type="number" name="submissions_max_mb" class="input" min="1" max="50" value="{{ $cfg['max_mb'] }}">
            </div>
            <div class="field">
                <label>{{ __('隔離フォルダ総容量上限 (MB) — 現在使用:') }} {{ number_format($cfg['used_bytes'] / 1048576, 2) }} MB</label>
                <input type="number" name="submissions_quota_mb" class="input" min="50" max="5000" value="{{ $cfg['quota_mb'] }}">
            </div>
            <div class="field">
                <label>{{ __('許可する拡張子（カンマ区切り・任意データ拡張子追加可）') }}</label>
                <input type="text" name="submissions_allowed_exts" class="input" style="font-family:monospace;" value="{{ implode(', ', $cfg['allowed_exts']) }}">
            </div>
        </div>
        <div style="font-size:0.78rem;color:var(--a-muted);margin-bottom:12px;">
            🔒 {{ __('危険な実行形式・スクリプト・HTML/SVG（php, exe, dll, bat, sh, ps1, js, vbs, html, svg 等）は設定に関わらずシステム側で強制ブロックされます。自動検査が NG となった投稿は「承認して公開」できません。') }}
        </div>
        <button type="submit" class="btn btn-primary btn-sm">{{ __('設定を保存する') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('投稿ファイル一覧＆自動セキュリティ検査レポート') }}</h2>
    @forelse($submissions as $sub)
        @php
            $rep = $sub->scan_report_json ?? [];
            $checks = $rep['checks'] ?? [];
            $zipEntries = $rep['zip_entries'] ?? [];
        @endphp
        <div style="padding:14px 16px;border-radius:10px;background:var(--a-bg);border:1px solid {{ $sub->scan_status === 'ng' ? 'var(--a-danger)' : ($sub->scan_status === 'warning' ? 'var(--a-warn)' : 'var(--a-border)') }};margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
                <div>
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:4px;">
                        @if($sub->scan_status === 'ok')
                            <span class="badge badge-ok">✅ {{ __('自動検査 OK') }} ({{ $sub->scan_score }}/100)</span>
                        @elseif($sub->scan_status === 'warning')
                            <span class="badge badge-warn">⚠️ {{ __('要確認') }} ({{ $sub->scan_score }}/100)</span>
                        @else
                            <span class="badge badge-danger">🚨 {{ __('自動検査 NG・承認不可') }} ({{ $sub->scan_score }}/100)</span>
                        @endif
                        <span class="badge {{ $sub->status === 'approved' ? 'badge-ok' : ($sub->status === 'rejected' ? 'badge-danger' : 'badge-muted') }}">
                            {{ $sub->status }}
                        </span>
                        <span style="font-size:0.78rem;color:var(--a-muted);">{{ $sub->created_at->format('Y-m-d H:i') }} / IP: {{ $sub->ip_address }}</span>
                    </div>
                    <strong style="font-size:1rem;">{{ $sub->title }}</strong>
                    <span style="font-size:0.82rem;color:var(--a-muted);">（v{{ $sub->version ?: '1.0' }} / {{ \App\Models\FileSubmission::CATEGORIES[$sub->category] ?? $sub->category }}）</span>
                    <div style="font-size:0.82rem;color:var(--a-muted);margin-top:2px;">
                        {{ __('投稿者:') }} <strong>{{ $sub->submitter_name }}</strong>
                        @if($sub->submitter_email) ({{ $sub->submitter_email }}) @endif
                        ／ {{ __('ファイル:') }} <code>{{ $sub->original_name }}</code> ({{ $sub->formattedSize() }})
                    </div>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <a href="{{ route('admin.submissions.inspect_download', $sub) }}" class="btn btn-ghost btn-sm">🔍 {{ __('隔離ファイルを確認DL') }}</a>
                    @if($sub->canApprove())
                        <form action="{{ route('admin.submissions.approve', $sub) }}" method="post" onsubmit="return confirm('{{ __('自動検査レポートを確認しました。このファイルを /downloads に公開しますか？') }}');">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">✅ {{ __('承認して配布一覧へ公開') }}</button>
                        </form>
                    @elseif($sub->scan_status === 'ng')
                        <button type="button" class="btn btn-ghost btn-sm" disabled title="{{ __('自動検査NGのため承認できません') }}">🚫 {{ __('承認不可 (NG)') }}</button>
                    @endif
                    @if($sub->status === 'pending')
                        <form action="{{ route('admin.submissions.reject', $sub) }}" method="post">
                            @csrf
                            <button type="submit" class="btn btn-warn btn-sm">{{ __('却下') }}</button>
                        </form>
                    @endif
                    <form action="{{ route('admin.submissions.destroy', $sub) }}" method="post" onsubmit="return confirm('{{ __('隔離ファイルごと完全削除しますか？') }}');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-sm">{{ __('削除') }}</button>
                    </form>
                    @if($sub->scan_status === 'ng' && $sub->ip_address)
                        <form action="{{ route('admin.submissions.block_ip', $sub) }}" method="post" onsubmit="return confirm('{{ __('削除して送信元IPを動的WAFで遮断しますか？') }}');">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('削除＋IP遮断') }}</button>
                        </form>
                    @endif
                </div>
            </div>

            @if($sub->description)
                <p style="font-size:0.84rem;white-space:pre-wrap;margin:6px 0 10px;">{{ $sub->description }}</p>
            @endif

            @if(!empty($checks))
                <div style="display:grid;gap:4px;padding:10px 12px;border-radius:8px;background:var(--a-panel);border:1px solid var(--a-border);font-size:0.8rem;">
                    @foreach($checks as $chk)
                        <div style="display:flex;gap:8px;align-items:baseline;flex-wrap:wrap;">
                            <span class="badge {{ $chk['status'] === 'ok' ? 'badge-ok' : ($chk['status'] === 'warning' ? 'badge-warn' : 'badge-danger') }}">{{ strtoupper($chk['status']) }}</span>
                            <strong>{{ $chk['name'] }}:</strong>
                            <span style="color:var(--a-muted);">{{ $chk['detail'] }}</span>
                        </div>
                    @endforeach
                    <div style="font-family:monospace;font-size:0.72rem;color:var(--a-muted);margin-top:4px;">SHA-256: {{ $sub->sha256 }}</div>
                </div>
            @endif

            @if(!empty($zipEntries))
                <details style="margin-top:8px;font-size:0.8rem;">
                    <summary style="cursor:pointer;font-weight:700;color:var(--a-blue);">📦 {{ __('ZIP 内ファイル一覧を表示') }}（{{ $rep['zip_total_entries'] ?? count($zipEntries) }} {{ __('件') }}）</summary>
                    <div style="margin-top:6px;padding:8px 10px;border-radius:6px;background:var(--a-panel);border:1px solid var(--a-border);max-height:180px;overflow-y:auto;font-family:monospace;font-size:0.74rem;">
                        @foreach($zipEntries as $ze)
                            <div>{{ $ze['name'] }} ({{ number_format($ze['size']) }} B)</div>
                        @endforeach
                    </div>
                </details>
            @endif
        </div>
    @empty
        <p style="color:var(--a-muted);text-align:center;padding:20px;">{{ __('読者からのファイル投稿はまだありません。') }}</p>
    @endforelse
    <div style="margin-top:12px;">{{ $submissions->links() }}</div>
</div>
@endsection
