<?php

namespace App\Services;

use App\Models\AiUsageLog;
use App\Models\Media;
use App\Models\SiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GeminiService
{
    public const DEFAULT_TEXT_MODEL = 'gemini-3.5-flash-lite';
    public const DEFAULT_IMAGE_MODEL = 'gemini-3.1-flash-image';

    public static function getApiKey(): ?string
    {
        $enc = trim((string) SiteSetting::getValue('gemini_api_key_enc', ''));
        if ($enc === '') {
            return null;
        }
        try {
            $key = trim(Crypt::decryptString($enc));
            return $key !== '' ? $key : null;
        } catch (\Throwable $e) {
            Log::warning('Failed to decrypt Gemini API key: ' . $e->getMessage());
            return null;
        }
    }

    public static function hasApiKey(): bool
    {
        return self::getApiKey() !== null;
    }

    public static function maskedApiKey(): string
    {
        $key = self::getApiKey();
        if (!$key) {
            return '';
        }
        if (strlen($key) <= 10) {
            return str_repeat('*', strlen($key));
        }
        return substr($key, 0, 6) . str_repeat('*', max(4, strlen($key) - 10)) . substr($key, -4);
    }

    public static function saveApiKey(string $plainKey): void
    {
        $plainKey = trim($plainKey);
        SiteSetting::setValue('gemini_api_key_enc', $plainKey !== '' ? Crypt::encryptString($plainKey) : '');
    }

    public static function textModel(): string
    {
        $m = trim((string) SiteSetting::getValue('gemini_text_model', self::DEFAULT_TEXT_MODEL));
        return preg_match('/^[A-Za-z0-9._\-]+$/', $m) ? $m : self::DEFAULT_TEXT_MODEL;
    }

    public static function imageModel(): string
    {
        $m = trim((string) SiteSetting::getValue('gemini_image_model', self::DEFAULT_IMAGE_MODEL));
        return preg_match('/^[A-Za-z0-9._\-]+$/', $m) ? $m : self::DEFAULT_IMAGE_MODEL;
    }

    public const CURRENCIES = [
        'USD' => ['code' => 'USD', 'symbol' => '$',   'decimals' => 4, 'default_rate' => 1.0,    'label' => 'USD ($ — US Dollar)'],
        'JPY' => ['code' => 'JPY', 'symbol' => '¥',   'decimals' => 2, 'default_rate' => 155.0,  'label' => 'JPY (¥ — 日本円)'],
        'EUR' => ['code' => 'EUR', 'symbol' => '€',   'decimals' => 3, 'default_rate' => 0.95,   'label' => 'EUR (€ — Euro)'],
        'GBP' => ['code' => 'GBP', 'symbol' => '£',   'decimals' => 3, 'default_rate' => 0.79,   'label' => 'GBP (£ — British Pound)'],
        'CNY' => ['code' => 'CNY', 'symbol' => 'CN¥', 'decimals' => 3, 'default_rate' => 7.25,   'label' => 'CNY (CN¥ — 人民币)'],
        'TWD' => ['code' => 'TWD', 'symbol' => 'NT$', 'decimals' => 2, 'default_rate' => 32.5,   'label' => 'TWD (NT$ — 新台幣)'],
        'KRW' => ['code' => 'KRW', 'symbol' => '₩',   'decimals' => 1, 'default_rate' => 1400.0, 'label' => 'KRW (₩ — 대한민국 원)'],
        'BRL' => ['code' => 'BRL', 'symbol' => 'R$',  'decimals' => 3, 'default_rate' => 6.0,    'label' => 'BRL (R$ — Real)'],
        'RUB' => ['code' => 'RUB', 'symbol' => '₽',   'decimals' => 2, 'default_rate' => 100.0,  'label' => 'RUB (₽ — Рубль)'],
    ];

    public static function usdToJpyRate(): float
    {
        $rate = (float) SiteSetting::getValue('gemini_usd_jpy', '155');
        return ($rate >= 50 && $rate <= 500) ? $rate : 155.0;
    }

    public static function defaultCurrencyForLocale(?string $locale = null): string
    {
        $loc = strtolower(trim((string) ($locale ?? AdminLocale::current())));
        return match ($loc) {
            'ja' => 'JPY',
            'zh' => 'CNY',
            'zh-tw' => 'TWD',
            'ko' => 'KRW',
            'es', 'fr', 'de', 'it' => 'EUR',
            'pt' => 'BRL',
            'ru' => 'RUB',
            default => 'USD',
        };
    }

    public static function displayCurrency(?string $locale = null): array
    {
        $setting = strtoupper(trim((string) SiteSetting::getValue('gemini_display_currency', 'AUTO')));
        $isManual = $setting !== '' && $setting !== 'AUTO' && isset(self::CURRENCIES[$setting]);
        $code = $isManual ? $setting : self::defaultCurrencyForLocale($locale);
        $meta = self::CURRENCIES[$code] ?? self::CURRENCIES['USD'];

        $customRateRaw = trim((string) SiteSetting::getValue('gemini_currency_rate', ''));
        $customRate = ($customRateRaw !== '' && is_numeric($customRateRaw)) ? (float) $customRateRaw : 0.0;

        if ($code === 'USD') {
            $rate = 1.0;
        } elseif ($customRate > 0 && $customRate <= 100000) {
            $rate = $customRate;
        } elseif ($code === 'JPY') {
            $rate = self::usdToJpyRate();
        } else {
            $rate = (float) $meta['default_rate'];
        }

        return [
            'mode' => $isManual ? $code : 'AUTO',
            'code' => $code,
            'symbol' => $meta['symbol'],
            'decimals' => (int) $meta['decimals'],
            'rate' => $rate,
            'default_rate' => (float) $meta['default_rate'],
            'custom_rate' => $customRateRaw,
            'is_usd' => $code === 'USD',
        ];
    }

    public static function formatCost(float $usd, ?array $currency = null): string
    {
        $cur = $currency ?? self::displayCurrency();
        $amount = $usd * (float) $cur['rate'];
        return $cur['symbol'] . number_format($amount, (int) $cur['decimals']);
    }

    /**
     * Approximate pay-as-you-go pricing per 1M tokens (USD) and per generated image (USD).
     */
    public static function pricingForModel(string $model): array
    {
        $m = strtolower($model);
        if (str_contains($m, 'image') || str_contains($m, 'nano-banana')) {
            $imgCost = str_contains($m, 'pro') ? 0.134 : 0.039;
            return ['input_per_1m' => 0.30, 'output_per_1m' => 2.50, 'image_usd' => $imgCost, 'label' => 'Nano Banana 画像'];
        }
        if (str_contains($m, 'pro')) {
            return ['input_per_1m' => 1.25, 'output_per_1m' => 10.00, 'image_usd' => 0.134, 'label' => 'Pro クラス'];
        }
        if (str_contains($m, 'flash-lite')) {
            return ['input_per_1m' => 0.10, 'output_per_1m' => 0.40, 'image_usd' => 0.039, 'label' => 'Flash-Lite クラス'];
        }
        // Default: Flash class
        return ['input_per_1m' => 0.30, 'output_per_1m' => 2.50, 'image_usd' => 0.039, 'label' => 'Flash クラス'];
    }

    public static function calculateCostUsd(string $model, int $inputTokens, int $outputTokens, int $imagesCount = 0): float
    {
        $p = self::pricingForModel($model);
        $tokenCost = ($inputTokens / 1_000_000) * $p['input_per_1m']
                   + ($outputTokens / 1_000_000) * $p['output_per_1m'];
        $imgCost = $imagesCount * $p['image_usd'];

        return round($tokenCost + $imgCost, 6);
    }

    public static function monthlyUsageSummary(?string $locale = null): array
    {
        $jpyRate = self::usdToJpyRate();
        $cur = self::displayCurrency($locale);
        if (!Schema::hasTable('ai_usage_logs')) {
            return [
                'calls' => 0,
                'input_tokens' => 0,
                'output_tokens' => 0,
                'usd' => 0.0,
                'jpy' => 0.0,
                'local' => 0.0,
                'local_formatted' => self::formatCost(0.0, $cur),
                'currency' => $cur,
                'rate' => $cur['rate'],
            ];
        }

        $row = AiUsageLog::where('created_at', '>=', now()->startOfMonth())
            ->selectRaw('COUNT(*) as calls, COALESCE(SUM(input_tokens),0) as inp, COALESCE(SUM(output_tokens),0) as outp, COALESCE(SUM(estimated_usd),0) as usd')
            ->first();

        $usd = (float) ($row->usd ?? 0);

        return [
            'calls' => (int) ($row->calls ?? 0),
            'input_tokens' => (int) ($row->inp ?? 0),
            'output_tokens' => (int) ($row->outp ?? 0),
            'usd' => round($usd, 5),
            'jpy' => round($usd * $jpyRate, 2),
            'local' => round($usd * (float) $cur['rate'], (int) $cur['decimals']),
            'local_formatted' => self::formatCost($usd, $cur),
            'currency' => $cur,
            'rate' => (float) $cur['rate'],
        ];
    }

    public static function settingsSummary(?string $locale = null): array
    {
        $textModel = self::textModel();
        $imageModel = self::imageModel();
        $cur = self::displayCurrency($locale);
        return [
            'has_api_key' => self::hasApiKey(),
            'masked_key' => self::maskedApiKey(),
            'text_model' => $textModel,
            'image_model' => $imageModel,
            'usd_jpy' => self::usdToJpyRate(),
            'currency' => $cur,
            'currencies' => self::CURRENCIES,
            'pricing' => self::pricingForModel($textModel),
            'image_pricing' => self::pricingForModel($imageModel),
            'monthly' => self::monthlyUsageSummary($locale),
        ];
    }

    public static function buildArticlePrompt(string $action, string $title, string $markdown, string $tone = 'editorial'): string
    {
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');
        $toneDesc = match ($tone) {
            'tech-deep' => '技術解説・実務ノウハウ重視の丁寧で専門的かつ論理的なトーン（正確な技術用語を使い、読者が実践しやすい構成にする）',
            'friendly' => '親しみやすく軽快でわかりやすいブログ調（読者にやさしく語りかける温かみのある文体）',
            default => '読みやすく洗練されたWebメディア・技術コラム調（初めて読む読者にも価値や仕組みが明快に伝わる文体）',
        };

        $safeTitle = trim($title) !== '' ? trim($title) : '（未設定）';
        $safeBody = trim($markdown);

        if ($action === 'review') {
            return <<<PROMPT
あなたは「{$siteTitle}」の敏腕編集者兼テクニカルライターです。
以下のブログ記事下書きをチェックし、次の2部構成で日本語で回答してください。

### 1. チェック結果・改善アドバイス（箇条書き）
- 誤字脱字、文法、読みにくい箇所の指摘
- 専門用語の表記ゆれや、読者にとって補足すると親切なポイント
- 構成や導入・まとめの改善提案

### 2. ブラッシュアップした修正案（Markdown）
元の意図や著者らしさを残しつつ、読みやすく整えた完成版 Markdown を ```markdown ... ``` のコードブロックで提示してください。

---
【タイトル】
{$safeTitle}

【本文（Markdown）】
{$safeBody}
PROMPT;
        }

        if ($action === 'expand') {
            return <<<PROMPT
あなたは「{$siteTitle}」の編集アシスタントです。
以下のメモ・下書きをもとに、内容を充実させて読み応えのあるブログ記事（Markdown）にボリュームアップしてください。

【条件】
- 文体・トーン：{$toneDesc}
- 元のメモにある事実・体験・コード・画像タグ（`![...](...)`）やダウンロードリンク（`[...](/downloads/...)`）は絶対に消さずに活かすこと
- 架空のベンチマーク数値や実在しない仕様を捏造しないこと（一般的な背景知識・歴史的エピソード・読者への問いかけ・導入やまとめで自然に厚みを出すこと）
- 適切な `##` / `###` 見出し、箇条書き、まとめセクションを入れて読みやすく構成すること
- 出力はそのまま記事本文として使える **Markdown 本文のみ** を返してください（前置きや挨拶は不要）。

---
【タイトル】
{$safeTitle}

【元のメモ・下書き】
{$safeBody}
PROMPT;
        }

        // metadata
        return <<<PROMPT
あなたは「{$siteTitle}」の編集者です。
以下のブログ記事から、読者がクリックしたくなるタイトル案・抜粋・おすすめタグ・SEO用説明文を生成してください。

必ず以下の厳密な JSON 形式のみで出力してください（前置き・コードフェンス不要）：
{
  "title_suggestions": ["タイトル案1", "タイトル案2", "タイトル案3"],
  "excerpt": "一覧カード用の魅力的な概要文（100〜130文字程度）",
  "tags": ["タグ1", "タグ2", "タグ3", "タグ4"],
  "meta_description": "検索結果向けの簡潔な説明文（110〜140文字程度）"
}

---
【現在のタイトル】
{$safeTitle}

【本文】
{$safeBody}
PROMPT;
    }

    public static function assistArticle(string $action, string $title, string $markdown, string $tone = 'retro-story'): array
    {
        $prompt = self::buildArticlePrompt($action, $title, $markdown, $tone);
        $expectJson = $action === 'metadata';

        $res = self::generateText($prompt, $expectJson, 'post_' . $action);
        if (!$res['ok']) {
            return $res;
        }

        $text = trim($res['text']);
        $usage = $res['usage'] ?? null;
        $monthly = self::monthlyUsageSummary();

        if ($action === 'metadata') {
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $text);
            $decoded = json_decode(trim($cleaned), true);
            if (!is_array($decoded)) {
                return [
                    'ok' => false,
                    'message' => 'AI の応答を JSON として解析できませんでした。もう一度お試しください。',
                    'raw' => $text,
                ];
            }
            return [
                'ok' => true,
                'action' => 'metadata',
                'model' => $res['model'],
                'usage' => $usage,
                'monthly' => $monthly,
                'metadata' => [
                    'title_suggestions' => array_values(array_slice((array) ($decoded['title_suggestions'] ?? []), 0, 5)),
                    'excerpt' => (string) ($decoded['excerpt'] ?? ''),
                    'tags' => array_values(array_slice((array) ($decoded['tags'] ?? []), 0, 8)),
                    'meta_description' => (string) ($decoded['meta_description'] ?? ''),
                ],
            ];
        }

        if ($action === 'expand') {
            // Strip outer ```markdown fences if model wrapped the entire response
            $cleaned = preg_match('/^```(?:markdown|md)\s*\n/', $text) ? preg_replace('/^```(?:markdown|md)\s*\n|\n```$/', '', $text) : $text;
            return [
                'ok' => true,
                'action' => 'expand',
                'model' => $res['model'],
                'usage' => $usage,
                'monthly' => $monthly,
                'markdown' => trim($cleaned),
            ];
        }

        // review: extract optional suggested markdown block if present
        $suggestedMd = null;
        if (preg_match('/```(?:markdown|md)\s*\n(.*?)\n```/s', $text, $m)) {
            $suggestedMd = trim($m[1]);
        }

        return [
            'ok' => true,
            'action' => 'review',
            'model' => $res['model'],
            'usage' => $usage,
            'monthly' => $monthly,
            'feedback' => $text,
            'suggested_markdown' => $suggestedMd,
        ];
    }

    public static function testConnection(): array
    {
        $res = self::generateText('「接続成功」と日本語で4文字だけ返答してください。', false, 'test_connection');
        if (!$res['ok']) {
            return $res;
        }
        return [
            'ok' => true,
            'message' => "Gemini API ({$res['model']}) への接続に成功しました！応答: " . Str::limit(trim($res['text']), 60),
        ];
    }

    public static function generateVisualData(string $kind, string $instruction): array
    {
        if ($kind === 'chart') {
            $prompt = <<<PROMPT
ユーザーのメモ・要望をもとに、ブログ記事に埋め込むグラフ用 JSON を生成してください。
必ず以下の厳密な JSON 形式のみで出力してください（前置き・コードフェンス不要）：
{
  "type": "bar",
  "title": "グラフのタイトル",
  "unit": "単位（例: 千円, MHz, % など不要なら空文字）",
  "labels": ["項目1", "項目2", "項目3"],
  "datasets": [{"label": "系列名", "data": [10, 20, 30]}]
}
※ type は "bar"（棒）, "line"（折れ線）, "pie"（円）, "doughnut"（ドーナツ）から要望に最も合うものを選んでください。

【要望・データメモ】
{$instruction}
PROMPT;
            $res = self::generateText($prompt, true, 'visual_chart');
            if (!$res['ok']) return $res;
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($res['text']));
            $decoded = json_decode(trim($cleaned), true);
            if (!is_array($decoded) || empty($decoded['labels'])) {
                return ['ok' => false, 'message' => 'グラフデータの生成に失敗しました。'];
            }
            return [
                'ok' => true,
                'kind' => 'chart',
                'spec' => $decoded,
                'usage' => $res['usage'] ?? null,
                'monthly' => self::monthlyUsageSummary(),
            ];
        }

        // Table
        $prompt = <<<PROMPT
ユーザーの要望・メモをもとに、ブログ記事にそのまま貼れる見やすい Markdown の比較表（GFM テーブル）を作成してください。
前置きやコードフェンスは不要で、`| 見出し1 | 見出し2 |` から始まる Markdown テーブル本体のみを返してください。

【要望・データメモ】
{$instruction}
PROMPT;
        $res = self::generateText($prompt, false, 'visual_table');
        if (!$res['ok']) return $res;
        $cleaned = preg_replace('/^```(?:markdown|md)?\s*\n|\n```$/', '', trim($res['text']));

        return [
            'ok' => true,
            'kind' => 'table',
            'markdown' => trim($cleaned),
            'usage' => $res['usage'] ?? null,
            'monthly' => self::monthlyUsageSummary(),
        ];
    }

    public static function suggestTheme(string $instruction, array $currentConfig): array
    {
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');
        $currentSubset = [
            'colors' => $currentConfig['colors'] ?? [],
            'typography' => $currentConfig['typography'] ?? [],
            'layout' => $currentConfig['layout'] ?? [],
        ];
        $currentJson = json_encode($currentSubset, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $prompt = <<<PROMPT
あなたはブログ「{$siteTitle}」の専属 Web デザイナーです。
ユーザーの要望に合わせて、現在のテーマ設定（JSON）を魅力的で読みやすいデザインへ調整してください。

【ユーザーの要望】
{$instruction}

【現在のテーマ設定】
{$currentJson}

【厳守ルール】
- 色はすべて `#RRGGBB` の 6 桁 16 進カラーコードで指定し、背景色と文字色（text / muted）のコントラスト比を高く保って読みやすくすること
- `typography.heading_font` と `typography.body_font` は `system-sans`, `editorial-serif`, `retro-mono`, `rounded-sans` のいずれか
- `layout.post_layout` は `grid-2`, `grid-3`, `horizontal`, `magazine`, `classic` のいずれか
- `layout.thumb_fit` は `cover`（枠いっぱい切り抜き）, `contain`（縦横比維持で全体表示）のいずれか
- `layout.sidebar_position` は `right`, `left`, `none` のいずれか
- `layout.card_shadow` は `none`, `soft`, `elevated` のいずれか
- `layout.card_radius` は 0〜28 の整数、`layout.max_width` は 900〜2400 の整数、`layout.content_padding` は 16〜40 の整数

必ず以下の厳密な JSON 形式のみで返答してください（前置き・コードフェンス不要）：
{
  "theme_name": "このデザインの短い日本語名（例：秋のウォーム・オレンジテーマ）",
  "summary": "変更ポイントのわかりやすい説明（2〜3文）",
  "colors": {
    "bg": "#ffffff",
    "surface": "#ffffff",
    "surface_alt": "#f3f4f6",
    "border": "#d1d5db",
    "text": "#111827",
    "muted": "#6b7280",
    "primary": "#1db954",
    "secondary": "#f59e0b",
    "header_bg": "#ffffff",
    "footer_bg": "#f3f4f6"
  },
  "typography": {
    "heading_font": "system-sans",
    "body_font": "system-sans",
    "base_size": 16,
    "line_height": 1.8,
    "heading_scale": 1.12
  },
  "layout": {
    "post_layout": "grid-2",
    "sidebar_position": "right",
    "card_radius": 12,
    "card_shadow": "soft",
    "max_width": 1160,
    "content_padding": 22
  }
}
PROMPT;

        $res = self::generateText($prompt, true, 'studio_theme');
        if (!$res['ok']) {
            return $res;
        }

        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($res['text']));
        $decoded = json_decode(trim($cleaned), true);
        if (!is_array($decoded) || empty($decoded['colors'])) {
            return [
                'ok' => false,
                'message' => 'AI のテーマ提案 JSON を解析できませんでした。表現を少し変えて再度お試しください。',
            ];
        }

        return [
            'ok' => true,
            'model' => $res['model'],
            'theme_name' => (string) ($decoded['theme_name'] ?? 'AI デザイン案'),
            'summary' => (string) ($decoded['summary'] ?? ''),
            'patch' => [
                'colors' => (array) ($decoded['colors'] ?? []),
                'typography' => (array) ($decoded['typography'] ?? []),
                'layout' => (array) ($decoded['layout'] ?? []),
            ],
            'usage' => $res['usage'] ?? null,
            'monthly' => self::monthlyUsageSummary(),
        ];
    }

    public static function generateImage(
        string $prompt,
        string $aspectRatio = '16:9',
        string $style = 'retro-illustration',
        bool $applyWatermark = false
    ): array {
        $apiKey = self::getApiKey();
        if (!$apiKey) {
            return [
                'ok' => false,
                'message' => 'Gemini API キーが未設定です。左メニューの「AI 設定 (Gemini)」で設定してください。',
            ];
        }

        $styleHint = match ($style) {
            'pixel-art' => 'Clean crisp isometric pixel art illustration style, modern vibrant color palette, balanced composition.',
            'photo' => 'Clean bright editorial studio photography, natural lighting, sharp focus, modern business & tech blog aesthetic.',
            'diagram' => 'Clean flat vector infographic / technical illustration on a light neutral background, crisp shapes, easy to read.',
            default => 'Clean modern editorial digital illustration style, warm balanced lighting, high-craft magazine artwork.',
        };

        $ratio = in_array($aspectRatio, ['16:9', '4:3', '1:1', '3:4'], true) ? $aspectRatio : '16:9';
        $fullPrompt = trim($prompt) . "\n\nVisual style guide: {$styleHint}\nAspect ratio: {$ratio}. High quality, clean composition suitable for a modern web article.";

        $model = self::imageModel();
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $body = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $fullPrompt]],
                ],
            ],
            'generationConfig' => [
                'responseModalities' => ['TEXT', 'IMAGE'],
                'imageConfig' => [
                    'aspectRatio' => $ratio,
                ],
            ],
        ];

        try {
            $response = Http::timeout(90)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->acceptJson()
                ->post($url, $body);

            if (!$response->successful()) {
                $errMsg = data_get($response->json(), 'error.message') ?: ('HTTP ' . $response->status());
                Log::warning('Gemini Image API error', ['status' => $response->status(), 'error' => $errMsg]);
                return ['ok' => false, 'message' => 'Nano Banana API エラー: ' . $errMsg];
            }

            $parts = data_get($response->json(), 'candidates.0.content.parts', []);
            $imgData = null;
            $imgMime = 'image/png';
            foreach ((array) $parts as $p) {
                $inline = $p['inlineData'] ?? $p['inline_data'] ?? null;
                if (is_array($inline) && !empty($inline['data'])) {
                    $imgData = base64_decode($inline['data'], true);
                    $imgMime = $inline['mimeType'] ?? $inline['mime_type'] ?? 'image/png';
                    break;
                }
            }

            if (!$imgData) {
                return ['ok' => false, 'message' => '画像データが返されませんでした。プロンプトを少し変えて再度お試しください。'];
            }

            $ext = match ($imgMime) {
                'image/jpeg' => 'jpg',
                'image/webp' => 'webp',
                default => 'png',
            };
            $tmpFile = tempnam(sys_get_temp_dir(), 'yap_nb_') . '.' . $ext;
            file_put_contents($tmpFile, $imgData);

            try {
                $uploaded = new UploadedFile($tmpFile, 'nano-banana-' . now()->format('Ymd-His') . '.' . $ext, $imgMime, null, true);
                $processed = ImagePipeline::processAndStore($uploaded, [
                    'apply_watermark' => $applyWatermark,
                ]);
            } finally {
                @unlink($tmpFile);
            }

            $media = Media::create([
                'user_id' => auth()->id(),
                'original_name' => 'nano-banana-' . now()->format('Ymd-His') . '.' . $ext,
                'filename' => $processed['filename'],
                'disk_path' => $processed['disk_path'],
                'mime_type' => $processed['mime_type'],
                'size_bytes' => $processed['size_bytes'],
                'width' => $processed['width'],
                'height' => $processed['height'],
                'alt_text' => Str::limit(trim($prompt), 180),
                'exif_json' => null,
            ]);

            $inTokens = (int) data_get($response->json(), 'usageMetadata.promptTokenCount', 0);
            $outTokens = (int) data_get($response->json(), 'usageMetadata.candidatesTokenCount', 0);
            $costUsd = self::calculateCostUsd($model, $inTokens, $outTokens, 1);
            $rate = self::usdToJpyRate();

            if (Schema::hasTable('ai_usage_logs')) {
                try {
                    AiUsageLog::create([
                        'user_id' => auth()->id(),
                        'action' => 'generate_image',
                        'model' => $model,
                        'input_tokens' => $inTokens,
                        'output_tokens' => $outTokens,
                        'images_count' => 1,
                        'estimated_usd' => $costUsd,
                        'created_at' => now(),
                    ]);
                } catch (\Throwable $logErr) {
                    Log::warning('Failed to record AI image usage log: ' . $logErr->getMessage());
                }
            }

            return [
                'ok' => true,
                'model' => $model,
                'media' => [
                    'id' => $media->id,
                    'url' => $media->url,
                    'width' => $media->width,
                    'height' => $media->height,
                    'size_kb' => round($media->size_bytes / 1024, 1),
                    'alt' => $media->alt_text,
                ],
                'usage' => [
                    'input_tokens' => $inTokens,
                    'output_tokens' => $outTokens,
                    'usd' => $costUsd,
                    'jpy' => round($costUsd * $rate, 2),
                ],
                'monthly' => self::monthlyUsageSummary(),
            ];
        } catch (\Throwable $e) {
            Log::warning('Gemini Image API exception: ' . $e->getMessage());
            return ['ok' => false, 'message' => '画像生成通信エラー: ' . $e->getMessage()];
        }
    }

    public static function generateText(string $prompt, bool $expectJson = false, string $action = 'text'): array
    {
        $apiKey = self::getApiKey();
        if (!$apiKey) {
            return [
                'ok' => false,
                'message' => 'Gemini API キーが未設定です。左メニューの「AI 設定 (Gemini)」で設定するか、API 不要の「プロンプトをコピー」機能をご利用ください。',
            ];
        }

        $model = self::textModel();
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $body = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $prompt]],
                ],
            ],
            'generationConfig' => [
                'temperature' => $expectJson ? 0.3 : 0.6,
                'maxOutputTokens' => 16384,
            ],
        ];
        if ($expectJson) {
            $body['generationConfig']['responseMimeType'] = 'application/json';
        }

        try {
            $response = Http::timeout(90)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->acceptJson()
                ->post($url, $body);

            if (!$response->successful()) {
                $errMsg = data_get($response->json(), 'error.message') ?: ('HTTP ' . $response->status());
                Log::warning('Gemini API error', ['status' => $response->status(), 'error' => $errMsg]);
                return [
                    'ok' => false,
                    'message' => 'Gemini API エラー: ' . $errMsg,
                ];
            }

            $parts = data_get($response->json(), 'candidates.0.content.parts', []);
            $chunks = [];
            foreach ((array) $parts as $p) {
                if (isset($p['text']) && is_string($p['text'])) {
                    $chunks[] = $p['text'];
                }
            }
            $text = implode("\n", $chunks);
            if (trim($text) === '') {
                return [
                    'ok' => false,
                    'message' => 'Gemini から有効なテキスト応答が得られませんでした。',
                ];
            }

            $inTokens = (int) data_get($response->json(), 'usageMetadata.promptTokenCount', 0);
            $outTokens = (int) data_get($response->json(), 'usageMetadata.candidatesTokenCount', 0);
            $costUsd = self::calculateCostUsd($model, $inTokens, $outTokens, 0);
            $rate = self::usdToJpyRate();

            if (Schema::hasTable('ai_usage_logs')) {
                try {
                    AiUsageLog::create([
                        'user_id' => auth()->id(),
                        'action' => $action,
                        'model' => $model,
                        'input_tokens' => $inTokens,
                        'output_tokens' => $outTokens,
                        'images_count' => 0,
                        'estimated_usd' => $costUsd,
                        'created_at' => now(),
                    ]);
                } catch (\Throwable $logErr) {
                    Log::warning('Failed to record AI usage log: ' . $logErr->getMessage());
                }
            }

            return [
                'ok' => true,
                'model' => $model,
                'text' => $text,
                'usage' => [
                    'input_tokens' => $inTokens,
                    'output_tokens' => $outTokens,
                    'usd' => $costUsd,
                    'jpy' => round($costUsd * $rate, 2),
                ],
            ];
        } catch (\Throwable $e) {
            Log::warning('Gemini API exception: ' . $e->getMessage());
            return [
                'ok' => false,
                'message' => 'Gemini API との通信に失敗しました: ' . $e->getMessage(),
            ];
        }
    }
}
