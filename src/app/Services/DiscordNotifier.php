<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Download;
use App\Models\DownloadLead;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Post;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DiscordNotifier
{
    public static function isValidWebhookUrl(?string $url): bool
    {
        if (!$url) {
            return false;
        }
        return (bool) preg_match('#^https://(discord\.com|discordapp\.com)/api/webhooks/\d+/[A-Za-z0-9_\-]+$#', trim($url));
    }

    public static function notifyComment(Comment $comment, Post $post): bool
    {
        $webhookUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (!self::isValidWebhookUrl($webhookUrl)) {
            return false;
        }

        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');
        $targetType = $post->type === 'page' ? '固定ページ' : '記事';
        $targetUrl = $post->type === 'page'
            ? route('blog.page', $post->slug)
            : route('blog.post', $post->slug);
        $adminUrl = route('admin.comments.index', ['status' => $comment->status === 'pending' ? 'pending' : 'all']);

        $statusLabel = $comment->status === 'approved' ? '✅ 公開済み（自動承認）' : '🕒 承認待ち（管理画面で確認してください）';
        $authorInfo = $comment->author_name . ($comment->author_email ? " ({$comment->author_email})" : '');
        $bodySnippet = Str::limit(trim($comment->body), 900);

        $payload = [
            'username' => $siteTitle,
            'content' => "💬 **新しいコメント／メッセージが届きました！**",
            'embeds' => [[
                'title' => "[{$targetType}] {$post->title}",
                'url' => $targetUrl . '#comments',
                'color' => 0x1DB954,
                'fields' => [
                    ['name' => '投稿者', 'value' => $authorInfo, 'inline' => true],
                    ['name' => '状態', 'value' => $statusLabel, 'inline' => true],
                    ['name' => '内容', 'value' => $bodySnippet !== '' ? $bodySnippet : '(本文なし)', 'inline' => false],
                    ['name' => '管理画面', 'value' => "[コメント管理を開く]({$adminUrl})", 'inline' => false],
                ],
                'timestamp' => now()->toIso8601String(),
                'footer' => ['text' => 'YetAnotherPress Discord Notifier'],
            ]],
        ];

        return self::postPayload($webhookUrl, $payload);
    }

    public static function notifyDownload(
        Download $download,
        ?string $ipAddress = null,
        ?string $siteLang = null,
        ?string $countryCode = null
    ): bool {
        $webhookUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (!self::isValidWebhookUrl($webhookUrl)) {
            return false;
        }

        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');
        $titleWithVer = $download->title . ($download->version ? " ({$download->version})" : '');
        $downloadsUrl = route('blog.downloads');

        $fields = [
            ['name' => 'ファイル名', 'value' => $download->original_name, 'inline' => true],
            ['name' => 'サイズ', 'value' => $download->formattedSize(), 'inline' => true],
            ['name' => '累計ダウンロード数', 'value' => number_format((int) $download->download_count) . ' 回', 'inline' => true],
        ];
        if (!empty($download->category)) {
            $fields[] = ['name' => '種別', 'value' => (string) $download->category, 'inline' => true];
        }
        if ($siteLang) {
            $fields[] = ['name' => 'サイト言語', 'value' => self::formatLangLabel($siteLang), 'inline' => true];
        }
        $countryLabel = self::resolveCountryLabel($ipAddress, $countryCode);
        if ($countryLabel !== null) {
            $fields[] = ['name' => '国 / 地域', 'value' => $countryLabel, 'inline' => true];
        }
        if ($ipAddress) {
            $fields[] = ['name' => 'アクセス元 IP', 'value' => $ipAddress, 'inline' => true];
        }

        $payload = [
            'username' => $siteTitle,
            'content' => "📦 **配布ファイルがダウンロードされました！**",
            'embeds' => [[
                'title' => $titleWithVer,
                'url' => $downloadsUrl,
                'color' => 0x0EA5E9,
                'fields' => $fields,
                'timestamp' => now()->toIso8601String(),
                'footer' => ['text' => 'YetAnotherPress Discord Notifier'],
            ]],
        ];

        return self::postPayload($webhookUrl, $payload);
    }

    private static function formatLangLabel(string $lang): string
    {
        $map = [
            'ja' => '🇯🇵 日本語 (ja)',
            'en' => '🇺🇸 英語 (en)',
            'zh' => '🇨🇳 中国語・簡体 (zh)',
            'zh-tw' => '🇹🇼 中国語・繁体 (zh-tw)',
            'ko' => '🇰🇷 韓国語 (ko)',
            'es' => '🇪🇸 スペイン語 (es)',
            'fr' => '🇫🇷 フランス語 (fr)',
            'de' => '🇩🇪 ドイツ語 (de)',
            'pt' => '🇧🇷 ポルトガル語 (pt)',
            'it' => '🇮🇹 イタリア語 (it)',
            'ru' => '🇷🇺 ロシア語 (ru)',
            'direct' => '🌐 不明 / 直接アクセス',
            'unknown' => '🌐 不明 / 直接アクセス',
        ];

        $key = strtolower(trim($lang));
        return $map[$key] ?? strtoupper($key);
    }

    private static function isoToFlag(string $cc): string
    {
        $cc = strtoupper(trim($cc));
        if (!preg_match('/^[A-Z]{2}$/', $cc)) {
            return '🌐';
        }
        $first = 0x1F1E6 + (ord($cc[0]) - ord('A'));
        $second = 0x1F1E6 + (ord($cc[1]) - ord('A'));
        return mb_chr($first, 'UTF-8') . mb_chr($second, 'UTF-8');
    }

    private static function countryNameJa(string $cc): ?string
    {
        $names = [
            'JP' => '日本', 'US' => 'アメリカ', 'GB' => 'イギリス', 'CA' => 'カナダ',
            'AU' => 'オーストラリア', 'NZ' => 'ニュージーランド', 'DE' => 'ドイツ',
            'FR' => 'フランス', 'ES' => 'スペイン', 'IT' => 'イタリア', 'NL' => 'オランダ',
            'SE' => 'スウェーデン', 'CH' => 'スイス', 'PL' => 'ポーランド', 'RU' => 'ロシア',
            'UA' => 'ウクライナ', 'BR' => 'ブラジル', 'MX' => 'メキシコ', 'AR' => 'アルゼンチン',
            'CN' => '中国', 'TW' => '台湾', 'HK' => '香港', 'KR' => '韓国',
            'SG' => 'シンガポール', 'TH' => 'タイ', 'VN' => 'ベトナム', 'ID' => 'インドネシア',
            'PH' => 'フィリピン', 'MY' => 'マレーシア', 'IN' => 'インド',
        ];
        return $names[strtoupper($cc)] ?? null;
    }

    private static function resolveCountryLabel(?string $ipAddress, ?string $headerCountryCode = null): ?string
    {
        $cc = strtoupper(trim((string) $headerCountryCode));
        if (preg_match('/^[A-Z]{2}$/', $cc) && !in_array($cc, ['XX', 'T1'], true)) {
            $name = self::countryNameJa($cc);
            return self::isoToFlag($cc) . ' ' . ($name ? "{$name} ({$cc})" : $cc);
        }

        $ip = trim((string) $ipAddress);
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        $cacheKey = 'yap.geoip.' . md5($ip);
        try {
            $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
            if (is_string($cached)) {
                return $cached !== '' ? $cached : null;
            }

            $res = Http::timeout(2)->acceptJson()->get("http://ip-api.com/json/{$ip}", [
                'fields' => 'status,country,countryCode',
                'lang' => 'ja',
            ]);
            if ($res->successful()) {
                $data = $res->json();
                if (($data['status'] ?? '') === 'success' && !empty($data['countryCode'])) {
                    $code = strtoupper((string) $data['countryCode']);
                    $country = (string) ($data['country'] ?? self::countryNameJa($code) ?? $code);
                    $label = self::isoToFlag($code) . " {$country} ({$code})";
                    \Illuminate\Support\Facades\Cache::put($cacheKey, $label, now()->addHours(24));
                    return $label;
                }
            }
            \Illuminate\Support\Facades\Cache::put($cacheKey, '', now()->addHours(2));
        } catch (\Throwable $e) {
            // Never fail notification if GeoIP lookup times out
        }

        return null;
    }

    public static function notifyApiPost(Post $post, string $actionLabel, string $tokenName): bool
    {
        $webhookUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (!self::isValidWebhookUrl($webhookUrl)) {
            return false;
        }

        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');
        $editUrl = route('admin.posts.edit', $post);
        $publicUrl = $post->type === 'page'
            ? route('blog.page', $post->slug)
            : route('blog.post', $post->slug);
        $statusLabel = match ($post->status) {
            'published' => '🟢 公開 (published)',
            'scheduled' => '⏰ 予約公開 (scheduled)',
            default => '📝 下書き (draft)',
        };

        $fields = [
            ['name' => 'API キー', 'value' => $tokenName, 'inline' => true],
            ['name' => 'ステータス', 'value' => $statusLabel, 'inline' => true],
            ['name' => '管理画面で編集', 'value' => "[記事編集を開く]({$editUrl})", 'inline' => false],
        ];
        if ($post->status === 'published') {
            $fields[] = ['name' => '公開 URL', 'value' => $publicUrl, 'inline' => false];
        }

        $payload = [
            'username' => $siteTitle,
            'content' => "🤖 **Web API 経由で記事が{$actionLabel}されました！**",
            'embeds' => [[
                'title' => $post->title,
                'url' => $post->status === 'published' ? $publicUrl : $editUrl,
                'color' => 0x8B5CF6,
                'fields' => $fields,
                'timestamp' => now()->toIso8601String(),
                'footer' => ['text' => 'YetAnotherPress Web API'],
            ]],
        ];

        return self::postPayload($webhookUrl, $payload);
    }

    public static function notifyInquiry(Inquiry $inq): bool
    {
        $webhookUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (!self::isValidWebhookUrl($webhookUrl)) return false;
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');

        return self::postPayload($webhookUrl, [
            'username' => $siteTitle,
            'content' => '📩 **新しいお問い合わせが届きました！**',
            'embeds' => [[
                'title' => $inq->subject,
                'url' => route('admin.inquiries.index'),
                'color' => 0x2563EB,
                'fields' => [
                    ['name' => '会社名 / お名前', 'value' => trim(($inq->company ? $inq->company . ' / ' : '') . $inq->name), 'inline' => true],
                    ['name' => 'メール / 電話', 'value' => $inq->email . ($inq->phone ? " / {$inq->phone}" : ''), 'inline' => true],
                    ['name' => '種別', 'value' => Inquiry::CATEGORIES[$inq->category] ?? $inq->category, 'inline' => true],
                    ['name' => '内容', 'value' => Str::limit($inq->message, 900), 'inline' => false],
                ],
                'timestamp' => now()->toIso8601String(),
                'footer' => ['text' => 'YetAnotherPress Contact Center'],
            ]],
        ]);
    }

    public static function notifyDownloadLead(
        DownloadLead $lead,
        Download $dl,
        ?string $siteLang = null,
        ?string $countryCode = null
    ): bool {
        $webhookUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (!self::isValidWebhookUrl($webhookUrl)) return false;
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');

        $fields = [
            ['name' => '会社名 / お名前', 'value' => trim(($lead->company ? $lead->company . ' / ' : '') . $lead->name), 'inline' => true],
            ['name' => 'メールアドレス', 'value' => $lead->email, 'inline' => true],
        ];
        if ($siteLang) {
            $fields[] = ['name' => 'サイト言語', 'value' => self::formatLangLabel($siteLang), 'inline' => true];
        }
        $countryLabel = self::resolveCountryLabel($lead->ip_address, $countryCode);
        if ($countryLabel !== null) {
            $fields[] = ['name' => '国 / 地域', 'value' => $countryLabel, 'inline' => true];
        }

        return self::postPayload($webhookUrl, [
            'username' => $siteTitle,
            'content' => '📄 **資料ダウンロード（リード獲得）がありました！**',
            'embeds' => [[
                'title' => $dl->title,
                'url' => route('admin.inquiries.index'),
                'color' => 0x10B981,
                'fields' => $fields,
                'timestamp' => now()->toIso8601String(),
                'footer' => ['text' => 'YetAnotherPress Lead Capture'],
            ]],
        ]);
    }

    public static function notifyReviewRequest(Post $post, string $authorName): bool
    {
        $webhookUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (!self::isValidWebhookUrl($webhookUrl)) return false;
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');

        return self::postPayload($webhookUrl, [
            'username' => $siteTitle,
            'content' => '📝 **記事の公開承認リクエスト（レビュー待ち）が提出されました！**',
            'embeds' => [[
                'title' => $post->title,
                'url' => route('admin.posts.edit', $post),
                'color' => 0xF59E0B,
                'fields' => [
                    ['name' => '提出者', 'value' => $authorName, 'inline' => true],
                    ['name' => '確認・承認リンク', 'value' => '[管理画面でレビューする](' . route('admin.posts.edit', $post) . ')', 'inline' => false],
                ],
                'timestamp' => now()->toIso8601String(),
                'footer' => ['text' => 'YetAnotherPress Approval Workflow'],
            ]],
        ]);
    }

    public static function notifyOrderPaid(Order $order): bool
    {
        $webhookUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (!self::isValidWebhookUrl($webhookUrl)) return false;
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');

        $itemsSummary = $order->items->map(fn ($it) => "• {$it->product_name} × {$it->quantity} (¥" . number_format($it->unit_price_jpy * $it->quantity) . ")")->implode("\n");

        return self::postPayload($webhookUrl, [
            'username' => $siteTitle,
            'content' => "🛒 **新しい注文が決済完了しました！（¥" . number_format($order->total_jpy) . "）**",
            'embeds' => [[
                'title' => "注文番号: {$order->order_number}",
                'url' => route('admin.shop.index'),
                'color' => 0x16A34A,
                'fields' => [
                    ['name' => '購入者', 'value' => "{$order->customer_name} ({$order->customer_email})", 'inline' => true],
                    ['name' => '合計金額', 'value' => '¥' . number_format($order->total_jpy) . ($order->shipping_jpy > 0 ? ' (送料 ¥' . number_format($order->shipping_jpy) . ' 込)' : ' (送料無料)'), 'inline' => true],
                    ['name' => '購入商品', 'value' => Str::limit($itemsSummary, 900), 'inline' => false],
                ],
                'timestamp' => now()->toIso8601String(),
                'footer' => ['text' => 'YetAnotherPress Secure Shop'],
            ]],
        ]);
    }

    public static function sendTest(string $webhookUrl): array
    {
        $webhookUrl = trim($webhookUrl);
        if (!self::isValidWebhookUrl($webhookUrl)) {
            return ['ok' => false, 'message' => 'Discord Webhook URL の形式が正しくありません。'];
        }

        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');
        $payload = [
            'username' => $siteTitle,
            'content' => "✅ **YetAnotherPress からのテスト通知です！**\nブログの記事や自己紹介ページにコメント・メッセージが届くと、このチャンネルへ自動通知されます。",
            'embeds' => [[
                'title' => $siteTitle,
                'url' => url('/'),
                'color' => 0x1DB954,
                'timestamp' => now()->toIso8601String(),
                'footer' => ['text' => 'YetAnotherPress Discord Notifier'],
            ]],
        ];

        $ok = self::postPayload($webhookUrl, $payload);

        return $ok
            ? ['ok' => true, 'message' => 'Discord へテスト通知を送信しました。チャンネルをご確認ください。']
            : ['ok' => false, 'message' => 'Discord への送信に失敗しました。Webhook URL をご確認ください。'];
    }

    /**
     * Zero-PII Reservation notification (never sends guest name/contact over Discord).
     */
    public static function notifyReservation(\App\Models\Reservation $res, string $event = 'created'): bool
    {
        $webhookUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (!self::isValidWebhookUrl($webhookUrl)) {
            return false;
        }
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');
        $serviceTitle = $res->service?->title ?? ('Service #' . $res->service_id);
        $isCancel = $event === 'cancelled';

        return self::postPayload($webhookUrl, [
            'username' => $siteTitle,
            'content' => $isCancel
                ? '🗓️ **予約がキャンセルされました（匿名通知）**'
                : '📅 **新しい予約が入りました（個人情報非送信・暗号化保護済）**',
            'embeds' => [[
                'title' => $serviceTitle,
                'url' => route('admin.reservations.index'),
                'color' => $isCancel ? 0xEF4444 : 0x10B981,
                'fields' => [
                    ['name' => '予約コード', 'value' => '`' . $res->reservation_code . '`', 'inline' => true],
                    ['name' => '日時', 'value' => $res->reserved_date->format('Y-m-d') . ' ' . $res->time_slot, 'inline' => true],
                    ['name' => '人数', 'value' => $res->party_size . ' 名', 'inline' => true],
                    ['name' => 'ステータス', 'value' => $res->status, 'inline' => true],
                    ['name' => 'プライバシー保護', 'value' => '🔒 氏名・連絡先はDB内でAES-256暗号化済み。管理画面で復号確認してください。', 'inline' => false],
                ],
                'timestamp' => now()->toIso8601String(),
                'footer' => ['text' => 'YetAnotherPress Privacy-First Reservation'],
            ]],
        ]);
    }

    public static function notifyShowcaseSubmission(\App\Models\ShowcaseSubmission $sub): bool
    {
        $webhookUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (!self::isValidWebhookUrl($webhookUrl)) {
            return false;
        }
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');

        return self::postPayload($webhookUrl, [
            'username' => $siteTitle,
            'content' => '🌟 **公式サイト「利用されているサイト」への新しい掲載申請が届きました！**',
            'embeds' => [[
                'title' => $sub->draft_title,
                'url' => route('admin.showcase.reviews'),
                'color' => 0xF59E0B,
                'fields' => [
                    ['name' => 'サイト名', 'value' => $sub->site_title, 'inline' => true],
                    ['name' => 'URL', 'value' => $sub->site_url, 'inline' => true],
                    ['name' => '申請言語', 'value' => strtoupper($sub->source_lang), 'inline' => true],
                    ['name' => 'YAP バージョン', 'value' => $sub->yap_version ?: '-', 'inline' => true],
                    ['name' => '審査ページ', 'value' => '[管理画面で承認 / 却下する](' . route('admin.showcase.reviews') . ')', 'inline' => false],
                ],
                'timestamp' => now()->toIso8601String(),
                'footer' => ['text' => 'YetAnotherPress Official Showcase Network'],
            ]],
        ]);
    }

    private static function postPayload(string $webhookUrl, array $payload): bool
    {
        try {
            $res = Http::timeout(6)
                ->acceptJson()
                ->post($webhookUrl, $payload);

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
}
