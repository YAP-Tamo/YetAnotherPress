<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Services\DiscordNotifier;
use App\Services\NotificationDispatcher;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        return view('admin.notifications.index', [
            'cfg' => NotificationDispatcher::settingsSummary(),
            'events' => NotificationDispatcher::EVENTS,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'discord_webhook_url' => ['nullable', 'string', 'max:400'],
            'notify_mail_to' => ['nullable', 'string', 'max:500'],
            'notify_mail_host' => ['nullable', 'string', 'max:200'],
            'notify_mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'notify_mail_encryption' => ['nullable', 'in:tls,ssl,none'],
            'notify_mail_username' => ['nullable', 'string', 'max:200'],
            'notify_mail_password' => ['nullable', 'string', 'max:255'],
            'notify_mail_from_address' => ['nullable', 'email', 'max:200'],
            'notify_mail_from_name' => ['nullable', 'string', 'max:120'],
            'notify_slack_webhook_url' => ['nullable', 'string', 'max:500'],
            'notify_ntfy_url' => ['nullable', 'string', 'max:500'],
            'notify_generic_webhook_url' => ['nullable', 'string', 'max:500'],
        ]);

        // Validate Discord URL if entered
        $discordUrl = trim((string) ($data['discord_webhook_url'] ?? ''));
        if ($discordUrl !== '' && !DiscordNotifier::isValidWebhookUrl($discordUrl)) {
            return back()->withInput()->with('error', __('Discord Webhook URL は https://discord.com/api/webhooks/... 形式で入力してください。'));
        }

        // Validate external HTTPS URLs (SSRF safe)
        foreach ([
            'notify_slack_webhook_url' => 'Slack / Google Chat Webhook URL',
            'notify_ntfy_url' => 'ntfy トピック URL',
            'notify_generic_webhook_url' => '汎用 JSON Webhook URL',
        ] as $field => $label) {
            $val = trim((string) ($data[$field] ?? ''));
            if ($val !== '' && !NotificationDispatcher::isSafeExternalHttpsUrl($val)) {
                return back()->withInput()->with('error', __(':label は有効な外部 HTTPS URL を入力してください（ローカルアドレス不可）。', ['label' => $label]));
            }
        }

        // Validate recipient email list if mail enabled
        $mailEnabled = $request->boolean('notify_mail_enabled');
        $mailTo = trim((string) ($data['notify_mail_to'] ?? ''));
        if ($mailEnabled) {
            $addrs = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', $mailTo) ?: [])));
            if (empty($addrs)) {
                return back()->withInput()->with('error', __('メール通知を有効にする場合は、送信先メールアドレスを1件以上入力してください。'));
            }
            foreach ($addrs as $addr) {
                if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                    return back()->withInput()->with('error', __('無効なメールアドレスが含まれています: :addr', ['addr' => $addr]));
                }
            }
            if (trim((string) ($data['notify_mail_host'] ?? '')) === '') {
                return back()->withInput()->with('error', __('メール通知を有効にする場合は、SMTP ホストを入力してください。'));
            }
        }

        // Save all settings
        SiteSetting::setValue('discord_webhook_url', $discordUrl);
        SiteSetting::setValue('notify_mail_enabled', $mailEnabled ? '1' : '0');
        SiteSetting::setValue('notify_mail_to', $mailTo);
        SiteSetting::setValue('notify_mail_host', trim((string) ($data['notify_mail_host'] ?? '')));
        SiteSetting::setValue('notify_mail_port', (string) ($data['notify_mail_port'] ?? 587));
        SiteSetting::setValue('notify_mail_encryption', (string) ($data['notify_mail_encryption'] ?? 'tls'));
        SiteSetting::setValue('notify_mail_username', trim((string) ($data['notify_mail_username'] ?? '')));
        if ($request->boolean('clear_mail_password')) {
            NotificationDispatcher::saveMailPassword('');
        } elseif (!empty(trim((string) ($data['notify_mail_password'] ?? '')))) {
            NotificationDispatcher::saveMailPassword($data['notify_mail_password']);
        }
        SiteSetting::setValue('notify_mail_from_address', trim((string) ($data['notify_mail_from_address'] ?? '')));
        SiteSetting::setValue('notify_mail_from_name', trim((string) ($data['notify_mail_from_name'] ?? '')));

        SiteSetting::setValue('notify_slack_webhook_url', trim((string) ($data['notify_slack_webhook_url'] ?? '')));
        SiteSetting::setValue('notify_ntfy_url', trim((string) ($data['notify_ntfy_url'] ?? '')));
        SiteSetting::setValue('notify_generic_webhook_url', trim((string) ($data['notify_generic_webhook_url'] ?? '')));

        $rawEvents = $request->input('notify_enabled_events', []);
        $validEvents = is_array($rawEvents)
            ? array_values(array_intersect($rawEvents, array_keys(NotificationDispatcher::EVENTS)))
            : [];
        SiteSetting::setValue('notify_enabled_events', json_encode($validEvents));

        SecurityLog::record('admin_action', 'info', [
            'action' => 'notification_settings_updated',
            'mail_enabled' => $mailEnabled,
            'discord' => $discordUrl !== '',
            'slack' => trim((string) ($data['notify_slack_webhook_url'] ?? '')) !== '',
            'ntfy' => trim((string) ($data['notify_ntfy_url'] ?? '')) !== '',
            'generic' => trim((string) ($data['notify_generic_webhook_url'] ?? '')) !== '',
        ]);

        return back()->with('status', __('通知設定を保存しました。各チャンネルの「テスト送信」ボタンで疎通を確認できます。'));
    }

    public function test(string $channel)
    {
        if (!in_array($channel, ['mail', 'discord', 'slack', 'ntfy', 'generic'], true)) {
            abort(404);
        }
        $res = NotificationDispatcher::sendTest($channel);
        return back()->with($res['ok'] ? 'status' : 'error', $res['message']);
    }
}
