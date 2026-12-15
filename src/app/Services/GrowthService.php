<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Download;
use App\Models\Post;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GrowthService
{
    public static function indexNowKey(): string
    {
        $key = trim((string) SiteSetting::getValue('indexnow_key', ''));
        if (!preg_match('/^[a-f0-9]{32}$/', $key)) {
            $key = bin2hex(random_bytes(16));
            SiteSetting::setValue('indexnow_key', $key);
        }
        return $key;
    }

    /**
     * Ping IndexNow (Bing / Yandex / Naver / Seznam) when a post is published or updated.
     */
    public static function pingIndexNow(Post $post): bool
    {
        if ($post->status !== 'published') {
            return false;
        }

        $key = self::indexNowKey();
        $host = parse_url(url('/'), PHP_URL_HOST);
        if (!$host) {
            return false;
        }

        $basePath = ($post->type === 'page' ? '/page/' : '/post/') . $post->slug;
        $urls = [url($basePath)];
        foreach ($post->translations()->pluck('lang') as $lang) {
            if ($lang !== 'ja') {
                $urls[] = url('/' . $lang . $basePath);
            }
        }

        try {
            $res = Http::timeout(8)->acceptJson()->post('https://api.indexnow.org/indexnow', [
                'host' => $host,
                'key' => $key,
                'keyLocation' => url('/indexnow-key.txt'),
                'urlList' => array_values(array_unique($urls)),
            ]);
            return $res->successful() || $res->status() === 202;
        } catch (\Throwable $e) {
            Log::warning('IndexNow ping failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate bilingual (JA & EN) social promotion copy via Gemini and deliver to Discord.
     */
    public static function sendSocialPromoToDiscord(Post $post): bool
    {
        $webhookUrl = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if (!DiscordNotifier::isValidWebhookUrl($webhookUrl) || !GeminiService::hasApiKey()) {
            return false;
        }

        $jaUrl = url('/post/' . $post->slug);
        $enUrl = url('/en/post/' . $post->slug);
        $snippet = Str::limit(strip_tags($post->content_html ?: $post->content_md), 1200);

        $prompt = <<<PROMPT
以下のブログ記事が公開されました。世界中に拡散するための SNS 告知文を作成してください。
必ず以下の厳密な JSON 形式のみで出力してください（コードフェンス不要）：
{
  "x_ja": "日本語 X（旧Twitter）用の魅力的な告知文（110文字以内・ハッシュタグ3つ程度、URLは後付けするので含めない）",
  "x_en": "English X / Bluesky promo post for global retro-computing fans (under 200 chars, 3 hashtags like #RetroComputing #PC6001, no URL)",
  "reddit_title": "Catchy English title for Reddit r/retrobattlestations or r/vintagecomputing / Hacker News (under 110 chars)"
}

【記事タイトル】
{$post->title}

【本文抜粋】
{$snippet}
PROMPT;

        $res = GeminiService::generateText($prompt, true, 'social_promo');
        if (!$res['ok']) {
            return false;
        }

        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($res['text']));
        $decoded = json_decode(trim($cleaned), true);
        if (!is_array($decoded)) {
            return false;
        }

        $xJa = trim((string) ($decoded['x_ja'] ?? '')) . "\n" . $jaUrl;
        $xEn = trim((string) ($decoded['x_en'] ?? '')) . "\n" . $enUrl;
        $redditTitle = trim((string) ($decoded['reddit_title'] ?? $post->title));
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');

        try {
            $resp = Http::timeout(8)->acceptJson()->post($webhookUrl, [
                'username' => $siteTitle,
                'content' => "📣 **記事が公開されました！そのままコピペで使える日英 SNS 告知文です**",
                'embeds' => [[
                    'title' => $post->title,
                    'url' => $jaUrl,
                    'color' => 0xF59E0B,
                    'fields' => [
                        ['name' => '🇯🇵 X (Twitter) 日本語案', 'value' => Str::limit($xJa, 900), 'inline' => false],
                        ['name' => '🇺🇸 X / Bluesky 英語案（海外向け）', 'value' => Str::limit($xEn, 900), 'inline' => false],
                        ['name' => '🌍 Reddit / Hacker News 英語タイトル案', 'value' => $redditTitle . "\n" . $enUrl, 'inline' => false],
                    ],
                    'timestamp' => now()->toIso8601String(),
                    'footer' => ['text' => 'YetAnotherPress Global Growth Engine'],
                ]],
            ]);
            return $resp->successful();
        } catch (\Throwable $e) {
            Log::warning('Discord social promo send failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Trigger IndexNow + AI Social Promo asynchronously when an article is newly published.
     */
    public static function onPostPublished(Post $post): void
    {
        if ($post->type !== 'post' || $post->status !== 'published') {
            return;
        }

        $postId = $post->id;
        app()->terminating(function () use ($postId) {
            $fresh = Post::with('translations')->find($postId);
            if (!$fresh || $fresh->status !== 'published') {
                return;
            }
            self::pingIndexNow($fresh);
            self::sendSocialPromoToDiscord($fresh);
        });
    }

    /**
     * Generate AI-search-friendly /llms.txt content.
     */
    public static function buildLlmsTxt(): string
    {
        $title = SiteSetting::getValue('site_title', 'YetAnotherPress');
        $tagline = SiteSetting::getValue('site_tagline', '');
        $lines = [
            "# {$title}",
            "",
            "> {$tagline}",
            "",
            "- Website: " . url('/'),
            "- English Edition: " . url('/en'),
            "- Supported Languages: " . implode(', ', array_keys(TranslationService::LANGUAGES)),
            "- Theme: Retro 1980s Japanese Home Computers (NEC PC-6001 'Papicom', PC-8000 series), Emulators, Generative AI × RetroPC experiments, and original retro software/tools.",
            "- Author: TAMO-3 (Sendai, Northern Japan)",
            "- Sitemap: " . url('/sitemap.xml'),
            "- RSS Feed: " . url('/feed.xml'),
            "",
            "## Categories",
        ];

        foreach (Category::orderBy('sort_order')->get() as $cat) {
            $lines[] = "- [{$cat->name}](" . url('/category/' . $cat->slug) . "): " . ($cat->description ?: '');
        }

        $lines[] = "";
        $lines[] = "## Latest Published Articles";
        $posts = Post::articles()->published()->with('translations')->latest('published_at')->take(30)->get();
        foreach ($posts as $p) {
            $en = $p->translations->firstWhere('lang', 'en');
            $enPart = $en ? " | [EN: {$en->title}](" . url('/en/post/' . $p->slug) . ")" : '';
            $lines[] = "- [{$p->title}](" . url('/post/' . $p->slug) . "){$enPart}";
        }

        $downloads = Download::where('is_published', true)->latest()->take(20)->get();
        if ($downloads->isNotEmpty()) {
            $lines[] = "";
            $lines[] = "## Downloadable Retro Software & Tools";
            foreach ($downloads as $dl) {
                $ver = $dl->version ? " ({$dl->version})" : '';
                $lines[] = "- [{$dl->title}{$ver}](" . url('/downloads') . "): " . Str::limit((string) $dl->description, 120);
            }
        }

        return implode("\n", $lines) . "\n";
    }
}
