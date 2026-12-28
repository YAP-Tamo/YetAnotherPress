@extends('layouts.admin')

@section('title', __('チャット管理'))
@section('heading', __('💬 チャットコーナー管理（6層自動防御付き）'))

@section('actions')
    <a href="{{ route('admin.chats.index') }}" class="btn btn-ghost btn-sm">{{ __('すべて') }}</a>
    <a href="{{ route('admin.chats.index', ['status' => 'pending']) }}" class="btn btn-warn btn-sm">{{ __('承認待ち') }}</a>
    <a href="{{ route('admin.chats.index', ['status' => 'approved']) }}" class="btn btn-primary btn-sm">{{ __('公開中') }}</a>
@endsection

@section('content')
<div class="grid-2">
    <div class="card">
        <h2>{{ __('＋ 新しいチャットルームを作成') }}</h2>
        <form action="{{ route('admin.chats.rooms.store') }}" method="post">
            @csrf
            <div class="field">
                <label>{{ __('ルーム名 *') }}</label>
                <input type="text" name="title" class="input" required placeholder="{{ __('例: 雑談・質問チャットコーナー') }}">
            </div>
            <div class="field">
                <label>{{ __('スラッグ（URL: /chat/スラッグ、省略時自動生成）') }}</label>
                <input type="text" name="slug" class="input" placeholder="lobby">
            </div>
            <div class="field">
                <label>{{ __('説明文（任意）') }}</label>
                <input type="text" name="description" class="input" placeholder="{{ __('ご感想・ご質問などお気軽にどうぞ！') }}">
            </div>
            <div class="field">
                <label>{{ __('公開モード') }}</label>
                <select name="mode">
                    @foreach(\App\Models\ChatRoom::MODES as $mk => $ml)
                        <option value="{{ $mk }}">{{ __($ml) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="display:grid;gap:6px;">
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                    <input type="checkbox" name="ai_moderation" value="1" checked>
                    {{ __('🤖 Gemini AI リアルタイム有害・スパム自動審査を有効にする（承認なし運用推奨）') }}
                </label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                    <input type="checkbox" name="block_urls" value="1" checked>
                    {{ __('🔗 URLを含む一般投稿を自動で「承認待ち」へ保留する（スパム対策推奨）') }}
                </label>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('ルームを作成') }}</button>
        </form>
    </div>

    <div class="card">
        <h2>{{ __('🛡️ NG ワード設定（全ルーム共通・即遮断）') }}</h2>
        <p style="font-size:0.8rem;color:var(--a-muted);margin-bottom:10px;">
            {{ __('1行に1ワード（またはカンマ区切り）で指定します。含まれる投稿はサイレント拒否され、セキュリティ監査ログへ記録されます。') }}
        </p>
        <form action="{{ route('admin.chats.settings') }}" method="post">
            @csrf
            <div class="field">
                <textarea name="chat_ng_words" rows="7" class="input" style="font-family:monospace;font-size:0.82rem;">{{ $ngWordsText }}</textarea>
            </div>
            <button type="submit" class="btn btn-blue btn-sm">{{ __('NG ワードを保存') }}</button>
        </form>
    </div>
</div>

@if($rooms->isNotEmpty())
<div class="card">
    <h2>{{ __('作成済みチャットルーム一覧') }}</h2>
    <div style="display:grid;gap:12px;">
        @foreach($rooms as $r)
            <form action="{{ route('admin.chats.rooms.update', $r) }}" method="post" style="padding:12px 14px;border-radius:10px;background:var(--a-bg);border:1px solid var(--a-border);display:grid;gap:10px;">
                @csrf @method('PUT')
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <div>
                        <strong>💬 {{ $r->title }}</strong>
                        <code style="font-size:0.78rem;margin-left:6px;">/chat/{{ $r->slug }}</code>
                        <code style="font-size:0.74rem;margin-left:6px;color:var(--a-muted);">[[chat:{{ $r->slug }}]]</code>
                        <a href="/chat/{{ $r->slug }}" target="_blank" style="margin-left:6px;font-size:0.78rem;">{{ __('公開ページを開く ↗') }}</a>
                    </div>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <span class="badge badge-muted">{{ __('総数') }} {{ $r->messages_count }}</span>
                        @if($r->pending_count > 0)
                            <span class="badge badge-warn">{{ __('承認待ち') }} {{ $r->pending_count }}</span>
                        @endif
                    </div>
                </div>
                <div class="grid-3">
                    <input type="text" name="title" class="input" value="{{ $r->title }}" required>
                    <input type="text" name="description" class="input" value="{{ $r->description }}" placeholder="{{ __('説明文') }}">
                    <select name="mode">
                        @foreach(\App\Models\ChatRoom::MODES as $mk => $ml)
                            <option value="{{ $mk }}" @selected($r->mode === $mk)>{{ __($ml) }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                    <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:0.82rem;">
                        <label style="display:inline-flex;align-items:center;gap:5px;margin:0;"><input type="checkbox" name="ai_moderation" value="1" @checked($r->ai_moderation)> {{ __('AI自動審査') }}</label>
                        <label style="display:inline-flex;align-items:center;gap:5px;margin:0;"><input type="checkbox" name="block_urls" value="1" @checked($r->block_urls)> {{ __('URL自動保留') }}</label>
                        <label style="display:inline-flex;align-items:center;gap:5px;margin:0;"><input type="checkbox" name="is_active" value="1" @checked($r->is_active)> {{ __('公開有効') }}</label>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary btn-sm">{{ __('設定を更新') }}</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="if(confirm('{{ __('このルームと全メッセージを削除しますか？') }}')) document.getElementById('del-room-{{ $r->id }}').submit();">{{ __('削除') }}</button>
                    </div>
                </div>
            </form>
            <form id="del-room-{{ $r->id }}" action="{{ route('admin.chats.rooms.destroy', $r) }}" method="post" style="display:none;">@csrf @method('DELETE')</form>
        @endforeach
    </div>
</div>
@endif

<div class="card">
    <h2>{{ __('チャット投稿ログ・モデレーション') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('日時 / ルーム') }}</th>
                <th>{{ __('投稿者 / IP') }}</th>
                <th>{{ __('本文') }}</th>
                <th>{{ __('状態 / 審査理由') }}</th>
                <th>{{ __('操作') }}</th>
            </tr>
        </thead>
        <tbody>
        @forelse($messages as $m)
            <tr>
                <td style="white-space:nowrap;font-size:0.8rem;color:var(--a-muted);">
                    {{ $m->created_at->format('Y-m-d H:i') }}<br>
                    <strong>{{ $m->room?->title ?? '-' }}</strong>
                </td>
                <td style="font-size:0.82rem;">
                    <strong>{{ $m->author_name }}</strong>
                    @if($m->is_admin) <span class="badge badge-ok">ADMIN</span> @endif
                    <div style="font-family:monospace;font-size:0.74rem;color:var(--a-muted);">{{ $m->ip_address }}</div>
                </td>
                <td style="max-width:380px;white-space:pre-wrap;word-break:break-word;font-size:0.85rem;">{{ $m->body }}</td>
                <td>
                    <span class="badge {{ $m->status === 'approved' ? 'badge-ok' : ($m->status === 'pending' ? 'badge-warn' : 'badge-danger') }}">{{ $m->status }}</span>
                    @if($m->moderation_reason)
                        <div style="font-size:0.74rem;color:var(--a-muted);margin-top:3px;">{{ $m->moderation_reason }}</div>
                    @endif
                </td>
                <td style="display:flex;gap:5px;flex-wrap:wrap;">
                    @if($m->status !== 'approved')
                        <form action="{{ route('admin.chats.messages.status', $m) }}" method="post">
                            @csrf
                            <input type="hidden" name="status" value="approved">
                            <button type="submit" class="btn btn-primary btn-sm">{{ __('承認') }}</button>
                        </form>
                    @endif
                    <form action="{{ route('admin.chats.messages.destroy', $m) }}" method="post">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-sm">{{ __('削除') }}</button>
                    </form>
                    @if(!$m->is_admin && $m->ip_address)
                        <form action="{{ route('admin.chats.messages.block_ip', $m) }}" method="post" onsubmit="return confirm('{{ __('削除してこのIPを動的WAFで遮断しますか？') }}');">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('IP遮断') }}</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" style="color:var(--a-muted);text-align:center;padding:20px;">{{ __('チャット投稿はまだありません。') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:14px;">{{ $messages->links() }}</div>
</div>
@endsection
