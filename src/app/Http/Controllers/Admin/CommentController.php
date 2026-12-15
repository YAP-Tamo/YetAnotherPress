<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\SecurityLog;
use App\Models\SecurityRule;
use App\Models\SiteSetting;
use App\Services\DiscordNotifier;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $comments = Comment::with('post')
            ->when(in_array($status, ['pending', 'approved', 'spam'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $discordWebhookUrl = SiteSetting::getValue('discord_webhook_url', '');

        return view('admin.comments.index', compact('comments', 'status', 'discordWebhookUrl'));
    }

    public function updateNotification(Request $request)
    {
        $url = trim((string) $request->input('discord_webhook_url', ''));

        if ($url !== '' && !DiscordNotifier::isValidWebhookUrl($url)) {
            return back()
                ->withInput()
                ->with('error', __('Discord Webhook URL は https://discord.com/api/webhooks/... の形式で入力してください。'));
        }

        SiteSetting::updateOrCreate(
            ['key' => 'discord_webhook_url'],
            ['value' => $url]
        );
        SecurityLog::record('admin_action', 'info', [
            'action' => 'discord_webhook_updated',
            'enabled' => $url !== '',
        ]);

        return back()->with('status', $url !== ''
            ? __('Discord Webhook URL を保存しました。')
            : __('Discord 通知を無効化しました。'));
    }

    public function testNotification()
    {
        $url = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if ($url === '') {
            return back()->with('error', __('先に Discord Webhook URL を入力して保存してください。'));
        }

        $result = DiscordNotifier::sendTest($url);

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function updateStatus(Request $request, Comment $comment)
    {
        $data = $request->validate(['status' => ['required', 'in:pending,approved,spam']]);
        $comment->update(['status' => $data['status']]);
        SecurityLog::record('admin_action', 'info', ['action' => 'comment_status', 'comment_id' => $comment->id, 'status' => $data['status']]);

        return back()->with('status', __('コメントのステータスを更新しました。'));
    }

    public function blockIpAndSpam(Comment $comment)
    {
        $comment->update(['status' => 'spam']);
        if ($comment->ip_address) {
            SecurityRule::firstOrCreate(
                ['rule_type' => 'ip_block', 'pattern' => $comment->ip_address],
                ['reason' => __('スパムコメント発信元 (Comment #') . $comment->id . ')', 'is_active' => true, 'created_by' => auth()->id()]
            );
            SecurityRule::clearCache();
            SecurityLog::record('security_change', 'warning', ['action' => 'ip_blocked_from_comment', 'ip' => $comment->ip_address]);
        }

        return back()->with('status', __('スパム判定し、発信元 IP を即座にブロックしました。'));
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();
        return back()->with('status', __('コメントを削除しました。'));
    }
}
