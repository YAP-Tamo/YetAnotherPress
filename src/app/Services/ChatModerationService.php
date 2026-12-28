<?php

namespace App\Services;

use App\Http\Middleware\SecurityGuardMiddleware;
use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\PageView;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ChatModerationService
{
    public const DEFAULT_NG_WORDS = [
        'viagra',
        'cialis',
        'online casino',
        'crypto recovery',
        'indexregister.pro',
        'buy followers',
        '無料エロ',
        '援交',
        '闇バイト',
        '裏バイト',
        '殺す',
        '死ね',
    ];

    public static function ngWords(): array
    {
        $raw = trim((string) SiteSetting::getValue('chat_ng_words', ''));
        if ($raw === '') {
            return self::DEFAULT_NG_WORDS;
        }
        $lines = preg_split('/[\r\n,]+/', $raw) ?: [];
        return array_values(array_filter(array_map('trim', $lines), fn ($w) => $w !== ''));
    }

    /**
     * Strip control chars and normalize plain text safely (HTML tags are escaped at render time).
     */
    public static function sanitizePlainText(string $text, int $maxLen = 1000): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;
        $text = preg_replace('/\r\n?/', "\n", $text) ?? $text;
        $text = preg_replace('/\n{4,}/', "\n\n\n", $text) ?? $text;
        return mb_substr(trim($text), 0, $maxLen);
    }

    /**
     * Evaluate a chat submission across 6 defense layers.
     *
     * @return array{action: 'approve'|'pending'|'block'|'reject_rate', score: string, reason: string, user_message?: string}
     */
    public static function evaluate(Request $request, ChatRoom $room, string $authorName, string $body, bool $isAdmin): array
    {
        // Logged-in admins bypass public spam checks and publish immediately with Admin badge
        if ($isAdmin) {
            return ['action' => 'approve', 'score' => 'safe', 'reason' => 'admin_post'];
        }

        // Layer 1 & 2: Bot UA, honeypot, signed form timestamp (min 2s)
        if ($request->filled('website_url')) {
            return ['action' => 'block', 'score' => 'blocked', 'reason' => 'honeypot_filled'];
        }
        if (PageView::isBotUserAgent($request->userAgent())) {
            return ['action' => 'block', 'score' => 'blocked', 'reason' => 'bot_user_agent'];
        }
        $ts = (string) $request->input('_chat_ts', '');
        $sig = (string) $request->input('_chat_sig', '');
        if ($ts === '' || !ctype_digit($ts)) {
            return ['action' => 'block', 'score' => 'blocked', 'reason' => 'missing_timestamp'];
        }
        $expected = hash_hmac('sha256', "chat:{$room->slug}:{$ts}:" . session()->getId(), (string) config('app.key'));
        if (!hash_equals($expected, $sig)) {
            return ['action' => 'block', 'score' => 'blocked', 'reason' => 'invalid_signature'];
        }
        $elapsed = time() - (int) $ts;
        if ($elapsed < 2) {
            return ['action' => 'block', 'score' => 'blocked', 'reason' => 'submitted_too_fast'];
        }

        // Layer 2b: Per-IP cooldown (15s), hourly cap (20/h), duplicate body check
        $ip = SecurityGuardMiddleware::resolveClientIp($request);
        $ipHash = sha1($ip ?: 'unknown');
        $coolKey = "yap.chat_cool:{$ipHash}";
        if (Cache::has($coolKey)) {
            return [
                'action' => 'reject_rate',
                'score' => 'blocked',
                'reason' => 'cooldown_15s',
                'user_message' => '連続投稿を防ぐため、15秒ほど空けてから再度送信してください。',
            ];
        }
        $hourKey = "yap.chat_hour:{$ipHash}:" . now()->format('YmdH');
        $hourCnt = (int) Cache::get($hourKey, 0);
        if ($hourCnt >= 20) {
            return [
                'action' => 'reject_rate',
                'score' => 'blocked',
                'reason' => 'hourly_limit_exceeded',
                'user_message' => '1時間あたりの投稿上限に達しました。しばらく経ってから再度お試しください。',
            ];
        }

        $dup = ChatMessage::where('chat_room_id', $room->id)
            ->where('body', $body)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();
        if ($dup) {
            return [
                'action' => 'reject_rate',
                'score' => 'blocked',
                'reason' => 'duplicate_message',
                'user_message' => '直前に同じ内容が投稿されています。',
            ];
        }

        // Layer 3: HTML/script tag probe & NG words & URL filter
        $combined = $authorName . "\n" . $body;
        if (preg_match('/<\s*(script|iframe|object|embed|svg|style|form)\b|javascript:/i', $combined)) {
            return ['action' => 'block', 'score' => 'blocked', 'reason' => 'html_script_injection_probe'];
        }
        foreach (self::ngWords() as $word) {
            if ($word !== '' && mb_stripos($combined, $word) !== false) {
                return ['action' => 'block', 'score' => 'blocked', 'reason' => 'ng_word_matched'];
            }
        }

        // Record cooldown + hourly counter for non-bot attempts that pass basic checks
        Cache::put($coolKey, 1, now()->addSeconds(15));
        Cache::put($hourKey, $hourCnt + 1, now()->addHour());

        // URL filter: spam bots almost always include URLs
        $hasUrl = (bool) preg_match('/(https?:\/\/|www\.|[a-z0-9\-]+\.(com|net|org|pro|xyz|top|ru|cn|info|biz|click|shop)\b)/i', $body);
        if ($room->block_urls && $hasUrl) {
            return ['action' => 'pending', 'score' => 'suspect', 'reason' => 'url_detected_held_for_review'];
        }

        // If room is strictly moderated, hold as pending without needing AI call
        if ($room->mode === 'moderated') {
            return ['action' => 'pending', 'score' => 'manual', 'reason' => 'room_moderated_mode'];
        }

        // Layer 4: Real-time Gemini AI moderation (when enabled & API key configured)
        if ($room->ai_moderation && GeminiService::hasApiKey()) {
            $aiVerdict = self::checkWithGemini($authorName, $body);
            if ($aiVerdict['verdict'] === 'BLOCK') {
                return ['action' => 'block', 'score' => 'blocked', 'reason' => 'ai_blocked: ' . $aiVerdict['reason']];
            }
            if ($aiVerdict['verdict'] === 'SUSPECT') {
                return ['action' => 'pending', 'score' => 'suspect', 'reason' => 'ai_suspect: ' . $aiVerdict['reason']];
            }
            return ['action' => 'approve', 'score' => 'safe', 'reason' => 'ai_approved'];
        }

        return ['action' => 'approve', 'score' => 'safe', 'reason' => 'rule_passed'];
    }

    /**
     * Lightweight real-time Gemini moderation call (~0.01 JPY via flash-lite).
     *
     * @return array{verdict: 'SAFE'|'SUSPECT'|'BLOCK', reason: string}
     */
    private static function checkWithGemini(string $authorName, string $body): array
    {
        $apiKey = GeminiService::getApiKey();
        if (!$apiKey) {
            return ['verdict' => 'SAFE', 'reason' => 'no_key'];
        }

        $model = GeminiService::textModel();
        $prompt = "You are a strict community chat safety moderator. Classify the following user chat message.\n"
            . "Return ONLY valid JSON: {\"verdict\":\"SAFE\"|\"SUSPECT\"|\"BLOCK\",\"reason\":\"short reason\"}\n"
            . "Criteria:\n"
            . "- BLOCK: obvious spam, phishing/scam, SEO promo, severe harassment, hate speech, threats, adult/illegal solicitation, or doxxing personal phone/address.\n"
            . "- SUSPECT: borderline promotional pitch, mildly hostile/rude language, or ambiguous external solicitation that a human admin should review.\n"
            . "- SAFE: normal friendly chat, questions, feedback, hobby/tech discussion in any language.\n\n"
            . "Author: {$authorName}\nMessage:\n{$body}";

        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
            $res = Http::timeout(8)->post($url, [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'temperature' => 0.0,
                    'maxOutputTokens' => 128,
                    'responseMimeType' => 'application/json',
                ],
            ]);
            if (!$res->successful()) {
                // Fail-safe: if AI API temporarily fails, hold for admin review rather than letting unverified spam through
                return ['verdict' => 'SUSPECT', 'reason' => 'ai_http_' . $res->status()];
            }
            $txt = (string) $res->json('candidates.0.content.parts.0.text', '');
            $parsed = json_decode($txt, true);
            $verdict = strtoupper(trim((string) ($parsed['verdict'] ?? 'SUSPECT')));
            if (!in_array($verdict, ['SAFE', 'SUSPECT', 'BLOCK'], true)) {
                $verdict = 'SUSPECT';
            }
            $reason = mb_substr(trim((string) ($parsed['reason'] ?? '')), 0, 140);
            return ['verdict' => $verdict, 'reason' => $reason ?: 'checked'];
        } catch (\Throwable $e) {
            return ['verdict' => 'SUSPECT', 'reason' => 'ai_timeout'];
        }
    }
}
