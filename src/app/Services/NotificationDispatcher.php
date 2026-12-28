<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NotificationDispatcher
{
    public const EVENTS = [
        'inquiry' => '📩 新しいお問い合わせ',
        'comment' => '💬 新しいコメント・メッセージ',
        'reservation' => '📅 Web予約・キャンセル（匿名通知）',
        'order' => '🛒 EC注文・決済完了',
        'download_lead' => '📄 資料ダウンロード（リード獲得）',
        'download' => '📦 配布ファイルダウンロード',
        'review' => '📝 記事の承認リクエスト',
        'api_post' => '🤖 Web API 経由の記事投稿',
        'showcase' => '🌟 公式ショーケース掲載申請',
        'poll' => '🗳️ アンケート新規回答',
        'chat' => '💬 チャットコーナー新規投稿',
        'submission' => '📤 読者ファイル投稿（承認待ち）',
        'security_alert' => '🛡️ セキュリティ自動WAF遮断アラート',
    ];

    /**
     * Validate an external HTTPS URL with basic SSRF protection (blocks localhost & private/reserved IPs).
     */
    public static function isSafeExternalHttpsUrl(?string $url): bool
    {
        $url = trim((string) $url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return false;
        }
        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }
        $ips = @gethostbynamel($host);
        if (is_array($ips) && !empty($ips)) {
            foreach ($ips as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    return false;
                }
            }
        }
        return true;
    }

    public static function enabledEvents(): array
    {
        $raw = SiteSetting::getValue('notify_enabled_events', '');
        if ($raw === '' || $raw === null) {
            return array_keys(self::EVENTS);
        }
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return array_keys(self::EVENTS);
        }
        return array_values(array_intersect($decoded, array_keys(self::EVENTS)));
    }

    public static function isEventEnabled(string $event): bool
    {
        if (!isset(self::EVENTS[$event])) {
            return true;
        }
        return in_array($event, self::enabledEvents(), true);
    }

    public static function settingsSummary(): array
    {
        $encPass = trim((string) SiteSetting::getValue('notify_mail_password_enc', ''));
        return [
            'discord_webhook_url' => trim((string) SiteSetting::getValue('discord_webhook_url', '')),
            'mail_enabled' => SiteSetting::getValue('notify_mail_enabled', '0') === '1',
            'mail_to' => trim((string) SiteSetting::getValue('notify_mail_to', '')),
            'mail_host' => trim((string) SiteSetting::getValue('notify_mail_host', '')),
            'mail_port' => trim((string) SiteSetting::getValue('notify_mail_port', '587')) ?: '587',
            'mail_encryption' => trim((string) SiteSetting::getValue('notify_mail_encryption', 'tls')) ?: 'tls',
            'mail_username' => trim((string) SiteSetting::getValue('notify_mail_username', '')),
            'mail_has_password' => $encPass !== '',
            'mail_from_address' => trim((string) SiteSetting::getValue('notify_mail_from_address', '')),
            'mail_from_name' => trim((string) SiteSetting::getValue('notify_mail_from_name', '')),
            'slack_webhook_url' => trim((string) SiteSetting::getValue('notify_slack_webhook_url', '')),
            'ntfy_url' => trim((string) SiteSetting::getValue('notify_ntfy_url', '')),
            'generic_webhook_url' => trim((string) SiteSetting::getValue('notify_generic_webhook_url', '')),
            'enabled_events' => self::enabledEvents(),
        ];
    }

    public static function saveMailPassword(string $plain): void
    {
        $plain = trim($plain);
        SiteSetting::setValue('notify_mail_password_enc', $plain !== '' ? Crypt::encryptString($plain) : '');
    }

    public static function decryptMailPassword(): string
    {
        $enc = trim((string) SiteSetting::getValue('notify_mail_password_enc', ''));
        if ($enc === '') {
            return (string) config('mail.mailers.smtp.password', '');
        }
        try {
            return Crypt::decryptString($enc);
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Dispatch a structured notification across all configured channels.
     *
     * @param  array{
     *     headline: string,
     *     title: string,
     *     url?: string,
     *     color?: int,
     *     fields?: array<int, array{name: string, value: string, inline?: bool}>,
     *     footer?: string,
     *     site_title?: string
     * } $message
     */
    public static function dispatch(string $event, array $message): bool
    {
        if (!self::isEventEnabled($event)) {
            return false;
        }

        $siteTitle = $message['site_title'] ?? (string) SiteSetting::getValue('site_title', 'YetAnotherPress');
        $message['site_title'] = $siteTitle;
        $anySent = false;

        // 1. Discord Webhook
        $discordUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (DiscordNotifier::isValidWebhookUrl($discordUrl)) {
            if (self::sendDiscord($discordUrl, $message)) {
                $anySent = true;
            }
        }

        // 2. Email (SMTP)
        if (SiteSetting::getValue('notify_mail_enabled', '0') === '1') {
            $mailRes = self::sendMail($message);
            if ($mailRes['ok']) {
                $anySent = true;
            }
        }

        // 3. Slack / Google Chat / Mattermost compatible Webhook
        $slackUrl = trim((string) SiteSetting::getValue('notify_slack_webhook_url', ''));
        if ($slackUrl !== '' && self::isSafeExternalHttpsUrl($slackUrl)) {
            if (self::sendSlackCompatible($slackUrl, $message)['ok']) {
                $anySent = true;
            }
        }

        // 4. ntfy Smartphone Push Notification
        $ntfyUrl = trim((string) SiteSetting::getValue('notify_ntfy_url', ''));
        if ($ntfyUrl !== '' && self::isSafeExternalHttpsUrl($ntfyUrl)) {
            if (self::sendNtfy($ntfyUrl, $message)['ok']) {
                $anySent = true;
            }
        }

        // 5. Generic JSON Webhook (Zapier / Make / n8n / Teams / Custom)
        $genericUrl = trim((string) SiteSetting::getValue('notify_generic_webhook_url', ''));
        if ($genericUrl !== '' && self::isSafeExternalHttpsUrl($genericUrl)) {
            if (self::sendGenericWebhook($genericUrl, $event, $message)['ok']) {
                $anySent = true;
            }
        }

        return $anySent;
    }

    public static function sendDiscord(string $webhookUrl, array $message): bool
    {
        $embed = [
            'title' => (string) ($message['title'] ?? $message['site_title'] ?? 'YetAnotherPress'),
            'color' => (int) ($message['color'] ?? 0x0EA5E9),
            'timestamp' => now()->toIso8601String(),
            'footer' => ['text' => (string) ($message['footer'] ?? 'YetAnotherPress Notifier')],
        ];
        if (!empty($message['url'])) {
            $embed['url'] = (string) $message['url'];
        }
        if (!empty($message['fields']) && is_array($message['fields'])) {
            $embed['fields'] = $message['fields'];
        }

        $payload = [
            'username' => (string) ($message['site_title'] ?? 'YetAnotherPress'),
            'content' => (string) ($message['headline'] ?? ''),
            'embeds' => [$embed],
        ];

        try {
            $res = Http::timeout(6)->acceptJson()->post($webhookUrl, $payload);
            if ($res->successful()) {
                return true;
            }
            Log::warning('Discord webhook returned non-2xx', [
                'status' => $res->status(),
                'body' => Str::limit($res->body(), 300),
            ]);
            return false;
        } catch (\Throwable $e) {
            Log::warning('Discord webhook exception: ' . $e->getMessage());
            return false;
        }
    }

    public static function sendMail(array $message): array
    {
        $toRaw = trim((string) SiteSetting::getValue('notify_mail_to', ''));
        $recipients = array_values(array_filter(
            array_map('trim', preg_split('/[,;\s]+/', $toRaw) ?: []),
            fn ($addr) => filter_var($addr, FILTER_VALIDATE_EMAIL) !== false
        ));
        if (empty($recipients)) {
            return ['ok' => false, 'message' => '送信先メールアドレスが設定されていません。'];
        }

        $host = trim((string) SiteSetting::getValue('notify_mail_host', ''));
        if ($host === '') {
            $host = (string) config('mail.mailers.smtp.host', '');
        }
        if ($host === '' || $host === '127.0.0.1') {
            return ['ok' => false, 'message' => 'SMTP ホストが設定されていません。'];
        }

        $port = (int) (SiteSetting::getValue('notify_mail_port', '587') ?: 587);
        $enc = strtolower(trim((string) SiteSetting::getValue('notify_mail_encryption', 'tls')));
        $username = trim((string) SiteSetting::getValue('notify_mail_username', ''));
        $password = self::decryptMailPassword();
        $fromAddr = trim((string) SiteSetting::getValue('notify_mail_from_address', ''));
        if (!filter_var($fromAddr, FILTER_VALIDATE_EMAIL)) {
            $fromAddr = filter_var($username, FILTER_VALIDATE_EMAIL)
                ? $username
                : (string) config('mail.from.address', 'noreply@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'example.com'));
        }
        $siteTitle = (string) ($message['site_title'] ?? SiteSetting::getValue('site_title', 'YetAnotherPress'));
        $fromName = trim((string) SiteSetting::getValue('notify_mail_from_name', '')) ?: $siteTitle;

        $scheme = match ($enc) {
            'ssl', 'smtps' => 'smtps',
            default => 'smtp',
        };
        $mailerConfig = [
            'transport' => 'smtp',
            'scheme' => $scheme,
            'host' => $host,
            'port' => $port,
            'username' => $username !== '' ? $username : null,
            'password' => $password !== '' ? $password : null,
            'timeout' => 10,
            'from' => [
                'address' => $fromAddr,
                'name' => $fromName,
            ],
        ];
        if ($enc === 'none') {
            $mailerConfig['auto_tls'] = false;
        }

        $cleanHeadline = trim(str_replace('**', '', (string) ($message['headline'] ?? '通知')));
        $title = trim((string) ($message['title'] ?? ''));
        $subject = "[{$siteTitle}] {$cleanHeadline}" . ($title !== '' && $title !== $siteTitle ? " — {$title}" : '');
        $body = self::formatPlainText($message);

        try {
            $mailer = Mail::build($mailerConfig);
            $mailer->raw($body, function ($mail) use ($recipients, $subject, $fromAddr, $fromName) {
                $mail->from($fromAddr, $fromName)
                    ->to($recipients)
                    ->subject(Str::limit($subject, 180));
            });
            return ['ok' => true, 'message' => 'テストメールを送信しました（宛先: ' . implode(', ', $recipients) . '）。受信トレイをご確認ください。'];
        } catch (\Throwable $e) {
            Log::warning('SMTP notification failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'メール送信に失敗しました: ' . Str::limit($e->getMessage(), 220)];
        }
    }

    public static function sendSlackCompatible(string $webhookUrl, array $message): array
    {
        if (!self::isSafeExternalHttpsUrl($webhookUrl)) {
            return ['ok' => false, 'message' => 'HTTPS 形式の有効な外部 Webhook URL を入力してください。'];
        }
        $text = self::formatPlainText($message);
        try {
            $res = Http::timeout(6)->acceptJson()->post($webhookUrl, ['text' => $text]);
            if ($res->successful()) {
                return ['ok' => true, 'message' => 'Slack / Google Chat 互換 Webhook へテスト通知を送信しました。'];
            }
            Log::warning('Slack/Chat webhook non-2xx', ['status' => $res->status(), 'body' => Str::limit($res->body(), 200)]);
            return ['ok' => false, 'message' => 'Webhook 送信失敗 (HTTP ' . $res->status() . ')。URLをご確認ください。'];
        } catch (\Throwable $e) {
            Log::warning('Slack/Chat webhook exception: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Webhook 送信エラー: ' . Str::limit($e->getMessage(), 180)];
        }
    }

    public static function sendNtfy(string $ntfyUrl, array $message): array
    {
        if (!self::isSafeExternalHttpsUrl($ntfyUrl)) {
            return ['ok' => false, 'message' => 'HTTPS 形式の有効な ntfy トピック URL（例: https://ntfy.sh/your-secret-topic）を入力してください。'];
        }
        $siteTitle = (string) ($message['site_title'] ?? 'YetAnotherPress');
        $cleanHeadline = trim(str_replace('**', '', (string) ($message['headline'] ?? '通知')));
        $rawTitle = Str::limit("[{$siteTitle}] {$cleanHeadline}", 120);
        $encodedTitle = '=?UTF-8?B?' . base64_encode($rawTitle) . '?=';
        $body = self::formatPlainText($message, false);

        $headers = [
            'Title' => $encodedTitle,
            'Priority' => 'default',
            'Tags' => 'bell',
        ];
        if (!empty($message['url'])) {
            $headers['Click'] = (string) $message['url'];
        }

        try {
            $res = Http::timeout(6)
                ->withHeaders($headers)
                ->withBody($body, 'text/plain; charset=utf-8')
                ->post($ntfyUrl);
            if ($res->successful()) {
                return ['ok' => true, 'message' => 'ntfy へプッシュ通知を送信しました。アプリ／ブラウザをご確認ください。'];
            }
            Log::warning('ntfy push non-2xx', ['status' => $res->status(), 'body' => Str::limit($res->body(), 200)]);
            return ['ok' => false, 'message' => 'ntfy 送信失敗 (HTTP ' . $res->status() . ')。トピック URL をご確認ください。'];
        } catch (\Throwable $e) {
            Log::warning('ntfy push exception: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'ntfy 送信エラー: ' . Str::limit($e->getMessage(), 180)];
        }
    }

    public static function sendGenericWebhook(string $webhookUrl, string $event, array $message): array
    {
        if (!self::isSafeExternalHttpsUrl($webhookUrl)) {
            return ['ok' => false, 'message' => 'HTTPS 形式の有効な外部 Webhook URL を入力してください。'];
        }

        $cleanFields = [];
        foreach (($message['fields'] ?? []) as $f) {
            $cleanFields[] = [
                'name' => (string) ($f['name'] ?? ''),
                'value' => self::stripMarkdownLinks((string) ($f['value'] ?? '')),
            ];
        }

        $payload = [
            'event' => $event,
            'site_title' => (string) ($message['site_title'] ?? 'YetAnotherPress'),
            'headline' => trim(str_replace('**', '', (string) ($message['headline'] ?? ''))),
            'title' => (string) ($message['title'] ?? ''),
            'url' => (string) ($message['url'] ?? url('/')),
            'fields' => $cleanFields,
            'text' => self::formatPlainText($message),
            'timestamp' => now()->toIso8601String(),
        ];

        try {
            $res = Http::timeout(6)->acceptJson()->post($webhookUrl, $payload);
            if ($res->successful()) {
                return ['ok' => true, 'message' => '汎用 JSON Webhook へテスト通知を送信しました。'];
            }
            Log::warning('Generic webhook non-2xx', ['status' => $res->status(), 'body' => Str::limit($res->body(), 200)]);
            return ['ok' => false, 'message' => '汎用 Webhook 送信失敗 (HTTP ' . $res->status() . ')。'];
        } catch (\Throwable $e) {
            Log::warning('Generic webhook exception: ' . $e->getMessage());
            return ['ok' => false, 'message' => '汎用 Webhook 送信エラー: ' . Str::limit($e->getMessage(), 180)];
        }
    }

    public static function sendTest(string $channel): array
    {
        $siteTitle = (string) SiteSetting::getValue('site_title', 'YetAnotherPress');
        $message = [
            'site_title' => $siteTitle,
            'headline' => '✅ **YetAnotherPress からのテスト通知です！**',
            'title' => $siteTitle,
            'url' => url('/'),
            'color' => 0x1DB954,
            'fields' => [
                ['name' => '通知チャンネル', 'value' => strtoupper($channel), 'inline' => true],
                ['name' => '送信日時', 'value' => now()->timezone('Asia/Tokyo')->format('Y-m-d H:i:s') . ' JST', 'inline' => true],
                ['name' => '説明', 'value' => 'お問い合わせ・コメント・予約・注文などのイベントが発生すると、この通知先へ自動で届きます。', 'inline' => false],
            ],
            'footer' => 'YetAnotherPress Notification Center',
        ];

        return match ($channel) {
            'mail' => self::sendMail($message),
            'discord' => DiscordNotifier::sendTest(trim((string) SiteSetting::getValue('discord_webhook_url', ''))),
            'slack' => self::sendSlackCompatible(trim((string) SiteSetting::getValue('notify_slack_webhook_url', '')), $message),
            'ntfy' => self::sendNtfy(trim((string) SiteSetting::getValue('notify_ntfy_url', '')), $message),
            'generic' => self::sendGenericWebhook(trim((string) SiteSetting::getValue('notify_generic_webhook_url', '')), 'test', $message),
            default => ['ok' => false, 'message' => '不明な通知チャンネルです。'],
        };
    }

    private static function formatPlainText(array $message, bool $includeHeader = true): string
    {
        $lines = [];
        $siteTitle = (string) ($message['site_title'] ?? 'YetAnotherPress');
        $cleanHeadline = trim(str_replace('**', '', (string) ($message['headline'] ?? '')));
        $title = trim((string) ($message['title'] ?? ''));

        if ($includeHeader && $cleanHeadline !== '') {
            $lines[] = $cleanHeadline;
        }
        if ($title !== '' && $title !== $siteTitle) {
            $lines[] = "■ {$title}";
        }
        if (!empty($message['fields']) && is_array($message['fields'])) {
            $lines[] = '';
            foreach ($message['fields'] as $f) {
                $name = trim((string) ($f['name'] ?? ''));
                $val = self::stripMarkdownLinks(trim((string) ($f['value'] ?? '')));
                if ($name !== '' || $val !== '') {
                    $lines[] = ($name !== '' ? "【{$name}】" : '') . $val;
                }
            }
        }
        if (!empty($message['url'])) {
            $lines[] = '';
            $lines[] = 'URL: ' . (string) $message['url'];
        }
        $lines[] = '';
        $lines[] = '-- ' . $siteTitle . ' (YetAnotherPress)';

        return implode("\n", $lines);
    }

    private static function stripMarkdownLinks(string $text): string
    {
        $text = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\)]+)\)/', '$1 ($2)', $text) ?? $text;
        return str_replace(['`', '**'], '', $text);
    }
}
