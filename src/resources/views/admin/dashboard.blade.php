@extends('layouts.admin')

@section('title', __('ダッシュボード'))
@section('heading', __('ダッシュボード'))

@section('actions')
    <a href="{{ route('admin.posts.create') }}" class="btn btn-primary">{{ __('+ 新規記事を作成') }}</a>
    @if(auth()->user()->canDesign())
        <a href="{{ route('admin.studio.index') }}" class="btn btn-blue">Visual Theme Studio</a>
    @endif
@endsection

@section('content')
    <div class="grid-4" style="margin-bottom:20px;">
        <div class="card" style="margin-bottom:0;">
            <div style="font-size:0.8rem;color:var(--a-muted);">{{ __('公開記事 / 下書き') }}</div>
            <div style="font-size:1.7rem;font-weight:800;color:var(--a-accent);">{{ $stats['published_posts'] }} <span style="font-size:1rem;color:var(--a-muted);">/ {{ $stats['draft_posts'] }}</span></div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div style="font-size:0.8rem;color:var(--a-muted);">{{ __('承認待ちコメント') }}</div>
            <div style="font-size:1.7rem;font-weight:800;color:{{ $stats['pending_comments'] > 0 ? 'var(--a-warn)' : 'var(--a-text)' }};">{{ $stats['pending_comments'] }}</div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div style="font-size:0.8rem;color:var(--a-muted);">{{ __('有効な WAF ルール') }}</div>
            <div style="font-size:1.7rem;font-weight:800;color:var(--a-blue);">{{ $stats['active_rules'] }}</div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div style="font-size:0.8rem;color:var(--a-muted);">{{ __('直近24h セキュリティ警告') }}</div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;">
                <div style="font-size:1.7rem;font-weight:800;color:{{ $stats['recent_warnings'] > 0 ? 'var(--a-danger)' : 'var(--a-accent)' }};">{{ $stats['recent_warnings'] }}</div>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.security.index', ['severity' => 'alerts']) }}#audit-logs" style="font-size:0.78rem;text-decoration:none;color:var(--a-blue);">{{ __('詳細を確認 →') }}</a>
                @endif
            </div>
        </div>
    </div>

    @if(!empty($latestWarningLog) && auth()->user()->isAdmin())
        <div class="card" style="border-color: {{ $latestWarningLog->severity === 'critical' ? 'var(--a-danger)' : 'var(--a-warn)' }};background:rgba(239,68,68,0.05);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
                <div style="flex:1;min-width:260px;">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                        <span class="badge {{ $latestWarningLog->severity === 'critical' ? 'badge-danger' : 'badge-warn' }}">
                            {{ $latestWarningLog->severity === 'critical' ? __('重大') : __('警告') }}
                        </span>
                        <strong style="font-size:0.95rem;">{{ $latestWarningLog->label() }}</strong>
                        <span style="font-size:0.8rem;color:var(--a-muted);">{{ $latestWarningLog->created_at->format('Y-m-d H:i') }} / IP: {{ $latestWarningLog->ip_address }}</span>
                    </div>
                    @if($latestWarningLog->summary())
                        <div style="font-size:0.88rem;font-weight:600;margin-bottom:4px;">{{ $latestWarningLog->summary() }}</div>
                    @endif
                    @if($latestWarningLog->guidance())
                        <div style="font-size:0.83rem;color:var(--a-muted);line-height:1.6;">💡 {{ $latestWarningLog->guidance() }}</div>
                    @endif
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <a href="{{ route('admin.security.index', ['severity' => 'alerts']) }}#audit-logs" class="btn btn-ghost btn-sm">{{ __('セキュリティセンターで確認') }}</a>
                    <form action="{{ route('admin.dashboard.dismiss_warnings') }}" method="post" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">✅ {{ __('確認済みにする') }}</button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if(auth()->user()->isAdmin())
        <div class="card" style="border-color: {{ $securityMode === 'normal' ? 'var(--a-border)' : 'var(--a-warn)' }};">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div>
                    <h2 style="margin-bottom:4px;">{{ __('セキュリティ即応コントロール') }}</h2>
                    <div style="font-size:0.86rem;color:var(--a-muted);">
                        {{ __('現在の稼働モード:') }}
                        @if($securityMode === 'lockdown')
                            <span class="badge badge-danger">{{ __('緊急ロックダウン中（公開停止）') }}</span>
                        @elseif($securityMode === 'read_only')
                            <span class="badge badge-warn">{{ __('読み取り専用モード（投稿・コメント停止）') }}</span>
                        @else
                            <span class="badge badge-ok">{{ __('通常稼働') }}</span>
                        @endif
                    </div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <form action="{{ route('admin.security.quick_mode') }}" method="post">
                        @csrf
                        <input type="hidden" name="mode" value="normal">
                        <button type="submit" class="btn btn-ghost btn-sm">{{ __('通常稼働') }}</button>
                    </form>
                    <form action="{{ route('admin.security.quick_mode') }}" method="post">
                        @csrf
                        <input type="hidden" name="mode" value="read_only">
                        <button type="submit" class="btn btn-warn btn-sm">{{ __('読み取り専用にする') }}</button>
                    </form>
                    <form action="{{ route('admin.security.quick_mode') }}" method="post" onsubmit="return confirm({{ json_encode(__('公開サイトを緊急ロックダウン（503停止）しますか？')) }});">
                        @csrf
                        <input type="hidden" name="mode" value="lockdown">
                        <button type="submit" class="btn btn-danger btn-sm">{{ __('緊急ロックダウン') }}</button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="grid-2">
        <div class="card">
            <h2>{{ __('最近更新した記事・ページ') }}</h2>
            <table>
                <thead><tr><th>{{ __('タイトル') }}</th><th>{{ __('状態') }}</th><th>{{ __('更新') }}</th></tr></thead>
                <tbody>
                @foreach($recentPosts as $p)
                    <tr>
                        <td><a href="{{ route('admin.posts.edit', $p) }}">{{ $p->title }}</a></td>
                        <td><span class="badge {{ $p->status === 'published' ? 'badge-ok' : 'badge-muted' }}">{{ $p->status }}</span></td>
                        <td style="color:var(--a-muted);">{{ $p->updated_at->format('m-d H:i') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h2 style="margin:0;">{{ __('最新セキュリティ監査ログ') }}</h2>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.security.index') }}#audit-logs" style="font-size:0.8rem;text-decoration:none;color:var(--a-blue);">{{ __('すべて見る →') }}</a>
                @endif
            </div>
            <table>
                <thead><tr><th>{{ __('種別 / 内容') }}</th><th>IP</th><th>{{ __('時刻') }}</th></tr></thead>
                <tbody>
                @forelse($recentLogs as $log)
                    <tr>
                        <td>
                            <span class="badge {{ $log->severity === 'critical' ? 'badge-danger' : ($log->severity === 'warning' ? 'badge-warn' : 'badge-muted') }}">
                                {{ $log->label() }}
                            </span>
                            @if($log->summary())
                                <div style="font-size:0.76rem;color:var(--a-muted);margin-top:3px;">{{ $log->summary() }}</div>
                            @endif
                        </td>
                        <td style="font-family:monospace;font-size:0.82rem;">{{ $log->ip_address }}</td>
                        <td style="color:var(--a-muted);white-space:nowrap;">{{ $log->created_at->format('m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="color:var(--a-muted);">{{ __('ログはまだありません。') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
