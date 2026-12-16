<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\ShowcaseSubmission;
use App\Services\DiscordNotifier;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ShowcaseApiController extends Controller
{
    /**
     * Step 1 of domain ownership verification: issue a short-lived random challenge token.
     */
    public function challenge(Request $request)
    {
        $data = $request->validate([
            'site_url' => ['required', 'url', 'max:255'],
        ]);

        $normalized = $this->normalizeSiteUrl($data['site_url']);
        if (!$normalized) {
            return response()->json(['ok' => false, 'message' => '無効な公開URLです（ローカルIPや非公開アドレスは登録できません）。'], 422);
        }

        $token = 'yap-verify-' . Str::random(32);
        $cacheKey = 'yap.showcase.challenge.' . hash('sha256', $normalized['url']);
        Cache::put($cacheKey, $token, 180);

        return response()->json([
            'ok' => true,
            'site_url' => $normalized['url'],
            'challenge_token' => $token,
            'verify_path' => '/.well-known/yap-showcase-verify.txt',
            'expires_in' => 180,
        ]);
    }

    /**
     * Step 2: verify ownership token on applicant's site, then save submission for review.
     */
    public function submit(Request $request)
    {
        $supportedLangs = array_keys(TranslationService::LANGUAGES);
        $data = $request->validate([
            'site_url' => ['required', 'url', 'max:255'],
            'site_title' => ['required', 'string', 'max:160'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'source_lang' => ['required', 'string', 'in:' . implode(',', $supportedLangs)],
            'banner_url' => ['nullable', 'string', 'max:255'],
            'yap_version' => ['nullable', 'string', 'max:40'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:40'],
            'draft_title' => ['required', 'string', 'max:200'],
            'draft_excerpt' => ['nullable', 'string', 'max:350'],
            'draft_md' => ['required', 'string', 'min:40', 'max:20000'],
            'owner_note' => ['nullable', 'string', 'max:1000'],
            'manage_token' => ['required', 'string', 'min:16', 'max:120'],
        ]);

        $normalized = $this->normalizeSiteUrl($data['site_url']);
        if (!$normalized) {
            return response()->json(['ok' => false, 'message' => '公開可能なURLを指定してください。'], 422);
        }

        // Verify domain ownership via /.well-known/yap-showcase-verify.txt
        $cacheKey = 'yap.showcase.challenge.' . hash('sha256', $normalized['url']);
        $expectedToken = Cache::get($cacheKey);
        if (!$expectedToken) {
            return response()->json(['ok' => false, 'message' => '所有権検証トークンの有効期限が切れました。再度申請を実行してください。'], 422);
        }

        $verifyUrl = $normalized['url'] . '/.well-known/yap-showcase-verify.txt';
        try {
            $resp = Http::timeout(8)->withoutVerifying()->get($verifyUrl);
            $body = trim((string) $resp->body());
            if (!$resp->successful() || !hash_equals((string) $expectedToken, $body)) {
                SecurityLog::record('showcase_verify_failed', 'warning', [
                    'site_url' => $normalized['url'],
                    'http_status' => $resp->status(),
                ]);
                return response()->json([
                    'ok' => false,
                    'message' => 'サイトの所有権検証に失敗しました（' . $verifyUrl . ' で検証トークンを確認できませんでした）。公開アクセス可能かご確認ください。',
                ], 422);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => '申請サイトへの所有権確認アクセスに失敗しました: ' . $e->getMessage(),
            ], 422);
        }

        Cache::forget($cacheKey);

        $bannerUrl = trim((string) ($data['banner_url'] ?? ''));
        if ($bannerUrl !== '' && !str_starts_with($bannerUrl, 'https://') && !str_starts_with($bannerUrl, 'http://')) {
            $bannerUrl = '';
        }

        $existing = ShowcaseSubmission::where('site_url', $normalized['url'])->first();
        if ($existing && !$existing->verifyManageToken($data['manage_token'])) {
            // Re-verified ownership via challenge, so update manage_token_hash safely
            $existing->manage_token_hash = hash('sha256', trim($data['manage_token']));
        }

        $payload = [
            'site_domain' => $normalized['host'],
            'site_title' => trim($data['site_title']),
            'site_tagline' => trim((string) ($data['site_tagline'] ?? '')) ?: null,
            'source_lang' => $data['source_lang'],
            'banner_url' => $bannerUrl ?: null,
            'yap_version' => trim((string) ($data['yap_version'] ?? '')) ?: null,
            'features_json' => array_values(array_intersect(
                array_keys(ShowcaseSubmission::availableFeatures()),
                $data['features'] ?? []
            )),
            'draft_title' => trim($data['draft_title']),
            'draft_excerpt' => trim((string) ($data['draft_excerpt'] ?? '')) ?: null,
            'draft_md' => trim($data['draft_md']),
            'owner_note' => trim((string) ($data['owner_note'] ?? '')) ?: null,
            'manage_token_hash' => hash('sha256', trim($data['manage_token'])),
            'status' => 'pending',
            'rejection_reason' => null,
        ];

        $sub = ShowcaseSubmission::updateOrCreate(
            ['site_url' => $normalized['url']],
            $payload
        );

        SecurityLog::record('showcase_submitted', 'info', [
            'submission_id' => $sub->id,
            'site_url' => $sub->site_url,
            'source_lang' => $sub->source_lang,
        ]);

        app()->terminating(fn () => DiscordNotifier::notifyShowcaseSubmission($sub));

        return response()->json([
            'ok' => true,
            'submission_id' => $sub->id,
            'status' => $sub->status,
            'message' => '公式サイトへの掲載申請を受け付けました！審査完了後に公式サイト「利用されているサイト」へ公開されます。',
        ], 201);
    }

    /**
     * Allow applicant site to check review status (approved URL or rejection reason).
     */
    public function status(Request $request)
    {
        $data = $request->validate([
            'site_url' => ['required', 'url', 'max:255'],
            'manage_token' => ['required', 'string', 'max:120'],
        ]);

        $normalized = $this->normalizeSiteUrl($data['site_url']);
        if (!$normalized) {
            return response()->json(['ok' => false, 'message' => 'Invalid site URL.'], 422);
        }

        $sub = ShowcaseSubmission::where('site_url', $normalized['url'])->first();
        if (!$sub || !$sub->verifyManageToken($data['manage_token'])) {
            return response()->json(['ok' => false, 'message' => '申請情報が見つかりません。'], 404);
        }

        return response()->json([
            'ok' => true,
            'status' => $sub->status,
            'published_url' => $sub->published_url,
            'rejection_reason' => $sub->rejection_reason,
            'reviewed_at' => $sub->reviewed_at?->toIso8601String(),
        ]);
    }

    /**
     * Allow applicant site to withdraw their showcase listing at any time.
     */
    public function withdraw(Request $request)
    {
        $data = $request->validate([
            'site_url' => ['required', 'url', 'max:255'],
            'manage_token' => ['required', 'string', 'max:120'],
        ]);

        $normalized = $this->normalizeSiteUrl($data['site_url']);
        if (!$normalized) {
            return response()->json(['ok' => false, 'message' => 'Invalid site URL.'], 422);
        }

        $sub = ShowcaseSubmission::where('site_url', $normalized['url'])->first();
        if (!$sub || !$sub->verifyManageToken($data['manage_token'])) {
            return response()->json(['ok' => false, 'message' => '認証に失敗しました。'], 403);
        }

        if ($sub->post) {
            $sub->post->update(['status' => 'draft']);
        }
        $sub->update([
            'status' => 'withdrawn',
            'published_url' => null,
        ]);

        SecurityLog::record('showcase_withdrawn', 'info', ['submission_id' => $sub->id, 'site_url' => $sub->site_url]);

        return response()->json([
            'ok' => true,
            'status' => 'withdrawn',
            'message' => '公式サイトからの掲載を取り下げました。',
        ]);
    }

    /**
     * Normalize URL and block SSRF targets (localhost, private/reserved IPs).
     */
    private function normalizeSiteUrl(string $raw): ?array
    {
        $parts = parse_url(trim($raw));
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }
        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['https', 'http'], true)) {
            return null;
        }
        $host = strtolower($parts['host']);
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return null;
        }

        $ip = gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }

        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        return [
            'url' => "{$scheme}://{$host}{$port}",
            'host' => $host,
        ];
    }
}
