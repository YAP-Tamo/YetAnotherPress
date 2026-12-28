<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\SecurityLog;
use App\Models\SecurityRule;
use App\Models\SiteSetting;
use App\Services\ChatModerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatAdminController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = (string) $request->query('status', 'all');
        $roomId = (int) $request->query('room_id', 0);

        $rooms = ChatRoom::withCount([
            'messages',
            'messages as pending_count' => fn ($q) => $q->where('status', 'pending'),
        ])->orderBy('id')->get();

        $messages = ChatMessage::with('room')
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->when($roomId > 0, fn ($q) => $q->where('chat_room_id', $roomId))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.chats.index', [
            'rooms' => $rooms,
            'messages' => $messages,
            'statusFilter' => $statusFilter,
            'roomId' => $roomId,
            'ngWordsText' => SiteSetting::getValue('chat_ng_words', implode("\n", ChatModerationService::DEFAULT_NG_WORDS)),
        ]);
    }

    public function storeRoom(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_\-]+$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'mode' => ['required', 'in:instant,moderated,readonly'],
        ]);

        $slug = trim((string) ($data['slug'] ?? ''));
        if ($slug === '') {
            $slug = Str::slug($data['title']) ?: ('room-' . Str::lower(Str::random(6)));
        }
        if (ChatRoom::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }

        ChatRoom::create([
            'slug' => $slug,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'mode' => $data['mode'],
            'ai_moderation' => $request->boolean('ai_moderation'),
            'block_urls' => $request->boolean('block_urls'),
            'is_active' => true,
        ]);

        return back()->with('status', __('チャットルームを作成しました。公開URL: /chat/' . $slug));
    }

    public function updateRoom(Request $request, ChatRoom $room)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'mode' => ['required', 'in:instant,moderated,readonly'],
        ]);

        $room->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'mode' => $data['mode'],
            'ai_moderation' => $request->boolean('ai_moderation'),
            'block_urls' => $request->boolean('block_urls'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', __('チャットルーム設定を更新しました。'));
    }

    public function destroyRoom(ChatRoom $room)
    {
        $room->delete();
        return back()->with('status', __('チャットルームを削除しました。'));
    }

    public function updateSettings(Request $request)
    {
        $ngWords = trim((string) $request->input('chat_ng_words', ''));
        SiteSetting::setValue('chat_ng_words', $ngWords);
        return back()->with('status', __('チャットの NG ワード設定を保存しました。'));
    }

    public function updateMessageStatus(Request $request, ChatMessage $message)
    {
        $status = (string) $request->input('status', 'approved');
        if (!in_array($status, ['approved', 'pending', 'rejected'], true)) {
            abort(422);
        }
        $message->update(['status' => $status]);
        return back()->with('status', __('メッセージのステータスを更新しました。'));
    }

    public function destroyMessage(ChatMessage $message)
    {
        $message->delete();
        return back()->with('status', __('メッセージを削除しました。'));
    }

    public function blockIpAndDelete(ChatMessage $message)
    {
        $ip = trim((string) $message->ip_address);
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            SecurityRule::updateOrCreate(
                ['rule_type' => 'ip_block', 'pattern' => $ip],
                ['reason' => 'Blocked from Chat moderation (#' . $message->id . ')', 'is_active' => true]
            );
            SecurityRule::clearCache();
            SecurityLog::record('waf_rule_added', 'info', ['ip' => $ip, 'source' => 'chat_moderation']);
        }
        $message->delete();
        return back()->with('status', __('メッセージを削除し、送信元 IP（' . $ip . '）を動的 WAF で遮断しました。'));
    }
}
