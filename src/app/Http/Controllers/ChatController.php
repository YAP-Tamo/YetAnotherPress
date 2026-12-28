<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SecurityGuardMiddleware;
use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Services\ChatModerationService;
use App\Services\NotificationDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        if (!Schema::hasTable('chat_rooms')) {
            abort(404);
        }
        $rooms = ChatRoom::where('is_active', true)->orderBy('id')->get();
        if ($rooms->count() === 1) {
            return $this->renderRoom($request, $rooms->first(), $rooms);
        }

        $shared = app(BlogController::class)->sharedViewData($request);
        return view('blog.chat-index', array_merge($shared, [
            'rooms' => $rooms,
        ]));
    }

    public function show(Request $request)
    {
        if (!Schema::hasTable('chat_rooms')) {
            abort(404);
        }
        $slug = (string) $request->route('slug');
        $room = ChatRoom::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $rooms = ChatRoom::where('is_active', true)->orderBy('id')->get();
        return $this->renderRoom($request, $room, $rooms);
    }

    private function renderRoom(Request $request, ChatRoom $room, $rooms)
    {
        $shared = app(BlogController::class)->sharedViewData($request);
        $messages = $room->approvedMessages()
            ->latest('id')
            ->take(80)
            ->get()
            ->reverse()
            ->values();

        return view('blog.chat-room', array_merge($shared, [
            'room' => $room,
            'rooms' => $rooms,
            'messages' => $messages,
        ]));
    }

    public function pollMessages(Request $request)
    {
        $slug = (string) $request->route('slug');
        $room = ChatRoom::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $afterId = max(0, (int) $request->query('after_id', 0));
        $lang = (string) $request->query('lang', 'ja');
        $tz = \App\Services\TranslationService::timezoneFor($lang);

        $rows = $room->approvedMessages()
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->take(50)
            ->get()
            ->map(fn (ChatMessage $m) => [
                'id' => $m->id,
                'author_name' => $m->author_name,
                'body' => $m->body,
                'is_admin' => (bool) $m->is_admin,
                'time' => $m->created_at->copy()->timezone($tz)->format('Y-m-d H:i'),
            ]);

        return response()->json([
            'ok' => true,
            'mode' => $room->mode,
            'messages' => $rows,
        ]);
    }

    public function storeMessage(Request $request)
    {
        if (SiteSetting::getValue('security_mode', 'normal') !== 'normal') {
            return back()->with('error', '現在チャット投稿を一時停止しています。');
        }

        $slug = (string) $request->route('slug');
        $room = ChatRoom::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $isAdmin = auth()->check() && auth()->user()->canModerate();
        if ($room->mode === 'readonly' && !$isAdmin) {
            return back()->with('error', 'このチャットルームは現在閲覧専用です。');
        }

        $data = $request->validate([
            'author_name' => ['nullable', 'string', 'max:60'],
            'body' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $authorName = $isAdmin
            ? (trim((string) ($data['author_name'] ?? '')) ?: auth()->user()->name)
            : (ChatModerationService::sanitizePlainText((string) ($data['author_name'] ?? ''), 60) ?: 'ゲスト');
        $body = ChatModerationService::sanitizePlainText((string) $data['body'], 1000);
        if ($body === '') {
            return back()->with('error', 'メッセージを入力してください。');
        }

        $eval = ChatModerationService::evaluate($request, $room, $authorName, $body, $isAdmin);
        $ip = SecurityGuardMiddleware::resolveClientIp($request);

        if ($eval['action'] === 'reject_rate') {
            return back()->withInput()->with('error', $eval['user_message'] ?? 'しばらく待ってから再度お試しください。');
        }

        if ($eval['action'] === 'block') {
            SecurityLog::record('chat_spam_blocked', 'warning', [
                'room' => $room->slug,
                'reason' => $eval['reason'],
                'author' => $authorName,
                'snippet' => Str::limit($body, 120),
            ]);
            // Silent response so spam bots don't adapt
            return back()->with('status', 'メッセージを送信しました。');
        }

        $status = $eval['action'] === 'approve' ? 'approved' : 'pending';
        $msg = ChatMessage::create([
            'chat_room_id' => $room->id,
            'author_name' => $authorName,
            'body' => $body,
            'is_admin' => $isAdmin,
            'status' => $status,
            'moderation_score' => $eval['score'],
            'moderation_reason' => $eval['reason'],
            'ip_address' => $ip,
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 250),
        ]);

        if (!$isAdmin) {
            app()->terminating(function () use ($room, $msg, $status) {
                NotificationDispatcher::dispatch('chat', [
                    'headline' => $status === 'approved'
                        ? '💬 **チャットに新しい書き込みがありました（自動承認・即時公開）**'
                        : '🕒 **チャットに承認待ちの書き込みが保留されました**',
                    'title' => $room->title,
                    'url' => route('admin.chats.index'),
                    'color' => $status === 'approved' ? 0x10B981 : 0xF59E0B,
                    'fields' => [
                        ['name' => '投稿者', 'value' => $msg->author_name, 'inline' => true],
                        ['name' => '判定', 'value' => "{$msg->status} ({$msg->moderation_reason})", 'inline' => true],
                        ['name' => '内容', 'value' => Str::limit($msg->body, 500), 'inline' => false],
                        ['name' => 'IP', 'value' => (string) $msg->ip_address, 'inline' => true],
                    ],
                    'footer' => 'YetAnotherPress Chat Corner',
                ]);
            });
        }

        return back()->with('status', $status === 'approved'
            ? 'メッセージを投稿しました。'
            : 'メッセージを受け付けました。安全確認のため管理者の承認後に表示されます。');
    }
}
