@extends('layouts.admin')

@section('title', 'コメント管理')
@section('heading', 'コメント管理・モデレーション')

@section('actions')
    <a href="{{ route('admin.comments.index') }}" class="btn btn-ghost btn-sm">すべて</a>
    <a href="{{ route('admin.comments.index', ['status' => 'pending']) }}" class="btn btn-warn btn-sm">承認待ち</a>
    <a href="{{ route('admin.comments.index', ['status' => 'approved']) }}" class="btn btn-primary btn-sm">承認済み</a>
    <a href="{{ route('admin.comments.index', ['status' => 'spam']) }}" class="btn btn-danger btn-sm">スパム</a>
@endsection

@section('content')
<div class="card" style="margin-bottom:20px;">
    <h3 style="margin-bottom:10px;font-size:1rem;">Discord 通知設定（コメント・メッセージ・ダウンロード通知）</h3>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:12px;">
        Discord チャンネルの Webhook URL を登録すると、記事や自己紹介ページにコメント／メッセージが届いた際や、配布ファイルがダウンロードされた際にリアルタイム通知します（空欄で保存すると無効化）。
    </p>
    <form action="{{ route('admin.comments.notification') }}" method="post" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
        @csrf
        <input type="url" name="discord_webhook_url"
               value="{{ old('discord_webhook_url', $discordWebhookUrl) }}"
               placeholder="https://discord.com/api/webhooks/..."
               style="flex:1;min-width:280px;padding:9px 12px;border-radius:8px;border:1px solid var(--a-border);background:var(--a-bg);color:var(--a-text);font-family:monospace;font-size:0.84rem;">
        <button type="submit" class="btn btn-primary btn-sm">Webhook URL を保存</button>
    </form>
    @if(!empty($discordWebhookUrl))
        <form action="{{ route('admin.comments.notification.test') }}" method="post" style="margin-top:10px;">
            @csrf
            <button type="submit" class="btn btn-ghost btn-sm">Discord へテスト通知を送信</button>
        </form>
    @endif
</div>

<div class="card">
    <table>
        <thead>
        <tr>
            <th>投稿者 / IP</th>
            <th>内容 / 対象ページ</th>
            <th>状態</th>
            <th>操作</th>
        </tr>
        </thead>
        <tbody>
        @forelse($comments as $c)
            <tr>
                <td>
                    <strong>{{ $c->author_name }}</strong>
                    @if($c->author_email)
                        <div style="font-size:0.76rem;color:var(--a-muted);">{{ $c->author_email }}</div>
                    @endif
                    <div style="font-size:0.76rem;color:var(--a-muted);font-family:monospace;">{{ $c->ip_address }}</div>
                    <div style="font-size:0.74rem;color:var(--a-muted);">{{ $c->created_at->format('Y-m-d H:i') }}</div>
                </td>
                <td>
                    <div style="font-size:0.8rem;color:var(--a-blue);margin-bottom:4px;">
                        @if($c->post)
                            [{{ $c->post->type === 'page' ? '固定ページ' : '記事' }}] {{ $c->post->title }}
                        @else
                            削除済み記事
                        @endif
                    </div>
                    <div style="white-space:pre-wrap;">{{ $c->body }}</div>
                </td>
                <td>
                    <span class="badge {{ $c->status === 'approved' ? 'badge-ok' : ($c->status === 'spam' ? 'badge-danger' : 'badge-warn') }}">
                        {{ $c->status }}
                    </span>
                </td>
                <td style="display:flex;flex-wrap:wrap;gap:6px;">
                    @if($c->status !== 'approved')
                        <form action="{{ route('admin.comments.status', $c) }}" method="post">
                            @csrf <input type="hidden" name="status" value="approved">
                            <button type="submit" class="btn btn-primary btn-sm">承認</button>
                        </form>
                    @endif
                    <form action="{{ route('admin.comments.block_ip', $c) }}" method="post" onsubmit="return confirm('スパム判定して IP をブロックしますか？');">
                        @csrf
                        <button type="submit" class="btn btn-warn btn-sm">スパム+IP遮断</button>
                    </form>
                    <form action="{{ route('admin.comments.destroy', $c) }}" method="post" onsubmit="return confirm('削除しますか？');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">削除</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" style="color:var(--a-muted);">コメントはありません。</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
