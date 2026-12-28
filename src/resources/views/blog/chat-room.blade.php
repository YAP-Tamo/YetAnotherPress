@extends('layouts.blog')

@section('title', $room->title . ' — ' . $siteTitle)

@php
    $isJa = ($currentLang ?? 'ja') === 'ja';
    $tz = $displayTz ?? \App\Services\TranslationService::timezoneFor($currentLang ?? 'ja');
    $chatTs = (string) time();
    $chatSig = hash_hmac('sha256', "chat:{$room->slug}:{$chatTs}:" . session()->getId(), (string) config('app.key'));
    $lastMsgId = $messages->last()?->id ?? 0;
@endphp

@section('content')
    @if($rooms->count() > 1)
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
            @foreach($rooms as $r)
                <a href="{{ ($langPrefix ?? '') . '/chat/' . $r->slug }}"
                   class="cat-pill"
                   style="{{ $r->id === $room->id ? 'background:var(--t-primary);color:#fff;border-color:var(--t-primary);' : '' }}">
                    💬 {{ $r->title }}
                </a>
            @endforeach
        </div>
    @endif

    <article class="prose-card" style="margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
            <h1 style="font-size:calc(1.5rem * var(--t-heading-scale));margin:0;">💬 {{ $room->title }}</h1>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <span class="badge-cat" style="font-size:0.75rem;">
                    @if($room->mode === 'instant')
                        ⚡ {{ $isJa ? '即時表示（自動安全チェック付き）' : 'Instant (Auto-Moderated)' }}
                    @elseif($room->mode === 'moderated')
                        🛡️ {{ $isJa ? '承認制' : 'Moderated' }}
                    @else
                        🔒 {{ $isJa ? '閲覧専用' : 'Read-Only' }}
                    @endif
                </span>
            </div>
        </div>
        @if($room->description)
            <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:16px;">{{ $room->description }}</p>
        @endif

        <div id="chat-feed" style="display:grid;gap:10px;max-height:540px;overflow-y:auto;padding:12px;border-radius:10px;background:var(--t-bg);border:1px solid var(--t-border);margin-bottom:18px;">
            @forelse($messages as $m)
                <div class="chat-item" data-id="{{ $m->id }}" style="padding:10px 14px;border-radius:10px;background:var(--t-surface);border:1px solid {{ $m->is_admin ? 'var(--t-primary)' : 'var(--t-border)' }};">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px;font-size:0.78rem;color:var(--t-muted);flex-wrap:wrap;">
                        <span>
                            <strong style="color:var(--t-text);">{{ $m->author_name }}</strong>
                            @if($m->is_admin)
                                <span class="badge-pin" style="margin-left:4px;">👑 {{ $isJa ? '管理者' : 'Admin' }}</span>
                            @endif
                        </span>
                        <span style="font-variant-numeric:tabular-nums;">{{ $m->created_at->copy()->timezone($tz)->format('Y-m-d H:i') }}</span>
                    </div>
                    <div style="white-space:pre-wrap;word-break:break-word;font-size:0.92rem;line-height:1.6;">{{ $m->body }}</div>
                </div>
            @empty
                <p id="chat-empty" style="color:var(--t-muted);text-align:center;padding:24px 0;font-size:0.9rem;">
                    {{ $isJa ? 'まだメッセージはありません。最初のひとことを書いてみましょう！' : 'No messages yet. Be the first to say hello!' }}
                </p>
            @endforelse
        </div>

        @if($securityMode === 'normal' && ($room->mode !== 'readonly' || (auth()->check() && auth()->user()->canModerate())))
            <form action="{{ route('blog.chat.store', $room->slug) }}" method="post" style="display:grid;gap:12px;">
                @csrf
                <input type="hidden" name="_chat_ts" value="{{ $chatTs }}">
                <input type="hidden" name="_chat_sig" value="{{ $chatSig }}">
                <div style="position:absolute;left:-9999px;top:-9999px;opacity:0;height:0;overflow:hidden;" aria-hidden="true">
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                </div>

                <div style="display:grid;grid-template-columns:minmax(180px,280px) 1fr;gap:10px;align-items:end;">
                    <div>
                        <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">{{ $isJa ? 'ニックネーム（任意）' : 'Nickname (optional)' }}</label>
                        <input type="text" name="author_name" maxlength="60"
                               value="{{ old('author_name', auth()->check() ? auth()->user()->name : '') }}"
                               placeholder="{{ $isJa ? 'ゲスト' : 'Guest' }}"
                               style="width:100%;padding:9px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                    <div style="font-size:0.76rem;color:var(--t-muted);line-height:1.5;">
                        🛡️ {{ $isJa
                            ? 'プレーンテキスト専用です（HTML無効）。誹謗中傷・スパム・URL投稿は自動で保留または遮断されます。'
                            : 'Plain text only (no HTML). Spam, abuse, and unsolicited links are automatically filtered.' }}
                    </div>
                </div>

                <div>
                    <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:4px;">{{ $isJa ? 'メッセージ（最大1000文字）' : 'Message (max 1000 chars)' }}</label>
                    <textarea name="body" required rows="3" maxlength="1000"
                              placeholder="{{ $isJa ? 'メッセージを入力...' : 'Write a message...' }}"
                              style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);font-family:inherit;">{{ old('body') }}</textarea>
                </div>

                <div>
                    <button type="submit" class="btn-cta">💬 {{ $isJa ? '送信する' : 'Send Message' }}</button>
                </div>
            </form>
        @else
            <p style="color:var(--t-muted);font-size:0.88rem;">
                {{ $isJa ? '現在このチャットルームは閲覧専用です。' : 'This chat room is currently read-only.' }}
            </p>
        @endif
    </article>

    <script>
    (function () {
        const feed = document.getElementById('chat-feed');
        if (!feed) return;
        feed.scrollTop = feed.scrollHeight;
        let lastId = {{ (int) $lastMsgId }};
        const pollUrl = @json(route('blog.chat.poll', $room->slug)) + '?lang=' + encodeURIComponent(@json($currentLang ?? 'ja'));
        const adminBadge = @json($isJa ? '👑 管理者' : '👑 Admin');

        function appendMsg(m) {
            const empty = document.getElementById('chat-empty');
            if (empty) empty.remove();
            const item = document.createElement('div');
            item.className = 'chat-item';
            item.dataset.id = m.id;
            item.style.cssText = 'padding:10px 14px;border-radius:10px;background:var(--t-surface);border:1px solid ' + (m.is_admin ? 'var(--t-primary)' : 'var(--t-border)') + ';';

            const head = document.createElement('div');
            head.style.cssText = 'display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px;font-size:0.78rem;color:var(--t-muted);flex-wrap:wrap;';
            const left = document.createElement('span');
            const strong = document.createElement('strong');
            strong.style.color = 'var(--t-text)';
            strong.textContent = m.author_name;
            left.appendChild(strong);
            if (m.is_admin) {
                const badge = document.createElement('span');
                badge.className = 'badge-pin';
                badge.style.marginLeft = '4px';
                badge.textContent = adminBadge;
                left.appendChild(badge);
            }
            const right = document.createElement('span');
            right.textContent = m.time;
            head.appendChild(left);
            head.appendChild(right);

            const body = document.createElement('div');
            body.style.cssText = 'white-space:pre-wrap;word-break:break-word;font-size:0.92rem;line-height:1.6;';
            body.textContent = m.body;

            item.appendChild(head);
            item.appendChild(body);
            feed.appendChild(item);
            feed.scrollTop = feed.scrollHeight;
        }

        setInterval(async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(pollUrl + '&after_id=' + lastId, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (Array.isArray(data.messages) && data.messages.length > 0) {
                    for (const m of data.messages) {
                        if (m.id > lastId) {
                            appendMsg(m);
                            lastId = m.id;
                        }
                    }
                }
            } catch (e) {}
        }, 10000);
    })();
    </script>
@endsection
