@extends('layouts.admin')

@section('title', 'ダッシュボード')
@section('heading', 'ダッシュボード')

@section('actions')
    <a href="{{ route('admin.posts.create') }}" class="btn btn-primary">+ 新規記事を作成</a>
    @if(auth()->user()->canDesign())
        <a href="{{ route('admin.studio.index') }}" class="btn btn-blue">Visual Theme Studio</a>
    @endif
@endsection

@section('content')
    <div class="grid-4" style="margin-bottom:20px;">
        <div class="card" style="margin-bottom:0;">
            <div style="font-size:0.8rem;color:var(--a-muted);">公開記事 / 下書き</div>
            <div style="font-size:1.7rem;font-weight:800;color:var(--a-accent);">{{ $stats['published_posts'] }} <span style="font-size:1rem;color:var(--a-muted);">/ {{ $stats['draft_posts'] }}</span></div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div style="font-size:0.8rem;color:var(--a-muted);">承認待ちコメント</div>
            <div style="font-size:1.7rem;font-weight:800;color:{{ $stats['pending_comments'] > 0 ? 'var(--a-warn)' : 'var(--a-text)' }};">{{ $stats['pending_comments'] }}</div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div style="font-size:0.8rem;color:var(--a-muted);">有効な WAF ルール</div>
            <div style="font-size:1.7rem;font-weight:800;color:var(--a-blue);">{{ $stats['active_rules'] }}</div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div style="font-size:0.8rem;color:var(--a-muted);">直近24h セキュリティ警告</div>
            <div style="font-size:1.7rem;font-weight:800;color:{{ $stats['recent_warnings'] > 0 ? 'var(--a-danger)' : 'var(--a-accent)' }};">{{ $stats['recent_warnings'] }}</div>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <div class="card" style="border-color: {{ $securityMode === 'normal' ? 'var(--a-border)' : 'var(--a-warn)' }};">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div>
                    <h2 style="margin-bottom:4px;">セキュリティ即応コントロール</h2>
                    <div style="font-size:0.86rem;color:var(--a-muted);">
                        現在の稼働モード:
                        @if($securityMode === 'lockdown')
                            <span class="badge badge-danger">緊急ロックダウン中（公開停止）</span>
                        @elseif($securityMode === 'read_only')
                            <span class="badge badge-warn">読み取り専用モード（投稿・コメント停止）</span>
                        @else
                            <span class="badge badge-ok">通常稼働</span>
                        @endif
                    </div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <form action="{{ route('admin.security.quick_mode') }}" method="post">
                        @csrf
                        <input type="hidden" name="mode" value="normal">
                        <button type="submit" class="btn btn-ghost btn-sm">通常稼働</button>
                    </form>
                    <form action="{{ route('admin.security.quick_mode') }}" method="post">
                        @csrf
                        <input type="hidden" name="mode" value="read_only">
                        <button type="submit" class="btn btn-warn btn-sm">読み取り専用にする</button>
                    </form>
                    <form action="{{ route('admin.security.quick_mode') }}" method="post" onsubmit="return confirm('公開サイトを緊急ロックダウン（503停止）しますか？');">
                        @csrf
                        <input type="hidden" name="mode" value="lockdown">
                        <button type="submit" class="btn btn-danger btn-sm">緊急ロックダウン</button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="grid-2">
        <div class="card">
            <h2>最近更新した記事・ページ</h2>
            <table>
                <thead><tr><th>タイトル</th><th>状態</th><th>更新</th></tr></thead>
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
            <h2>最新セキュリティ監査ログ</h2>
            <table>
                <thead><tr><th>種別</th><th>IP</th><th>時刻</th></tr></thead>
                <tbody>
                @forelse($recentLogs as $log)
                    <tr>
                        <td>
                            <span class="badge {{ $log->severity === 'critical' ? 'badge-danger' : ($log->severity === 'warning' ? 'badge-warn' : 'badge-muted') }}">
                                {{ $log->event_type }}
                            </span>
                        </td>
                        <td style="font-family:monospace;">{{ $log->ip_address }}</td>
                        <td style="color:var(--a-muted);">{{ $log->created_at->format('m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="color:var(--a-muted);">ログはまだありません。</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
