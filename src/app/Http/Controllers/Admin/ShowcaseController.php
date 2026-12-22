<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\SecurityLog;
use App\Models\ShowcaseSubmission;
use App\Models\SiteSetting;
use App\Models\ThemeConfig;
use App\Services\GeminiService;
use App\Services\SafeMarkdown;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ShowcaseController extends Controller
{
    public const OFFICIAL_ENDPOINT = 'https://yetanotherpress.net';

    /**
     * Applicant-side UI: Prepare, generate Gemini draft, preview, and submit to official showcase.
     */
    public function index()
    {
        $theme = ThemeConfig::activeConfig();
        $siteTitle = (string) SiteSetting::getValue('site_title', config('app.name', 'YetAnotherPress'));
        $siteTagline = (string) SiteSetting::getValue('site_tagline', '');
        $defaultUrl = rtrim((string) SiteSetting::getValue('showcase_site_url', request()->getSchemeAndHttpHost()), '/');
        $sourceLang = (string) SiteSetting::getValue('showcase_source_lang', TranslationService::defaultLang());

        $recentPosts = Post::articles()->published()->latest('published_at')->take(3)->pluck('title')->all();
        $savedFeatures = array_values(array_filter(explode(',', (string) SiteSetting::getValue('showcase_features', 'gemini,multilingual'))));

        $bannerUrl = '';
        if (!empty($theme['header_banner_url'])) {
            $b = $theme['header_banner_url'];
            $bannerUrl = str_starts_with($b, 'http') ? $b : ($defaultUrl . '/' . ltrim($b, '/'));
        }

        $state = [
            'status' => (string) SiteSetting::getValue('showcase_status', ''),
            'published_url' => (string) SiteSetting::getValue('showcase_published_url', ''),
            'rejection_reason' => (string) SiteSetting::getValue('showcase_rejection_reason', ''),
            'draft_title' => (string) SiteSetting::getValue('showcase_draft_title', ''),
            'draft_excerpt' => (string) SiteSetting::getValue('showcase_draft_excerpt', ''),
            'draft_md' => (string) SiteSetting::getValue('showcase_draft_md', ''),
            'owner_note' => (string) SiteSetting::getValue('showcase_owner_note', ''),
            'has_manage_token' => SiteSetting::getValue('showcase_manage_token', '') !== '',
        ];

        $pendingReviewCount = ShowcaseSubmission::where('status', 'pending')->count();

        return view('admin.showcase.index', [
            'siteTitle' => $siteTitle,
            'siteTagline' => $siteTagline,
            'defaultUrl' => $defaultUrl,
            'sourceLang' => $sourceLang,
            'bannerUrl' => $bannerUrl,
            'recentPosts' => $recentPosts,
            'savedFeatures' => $savedFeatures,
            'availableFeatures' => ShowcaseSubmission::availableFeatures(),
            'languages' => TranslationService::LANGUAGES,
            'hasGeminiKey' => GeminiService::hasApiKey(),
            'state' => $state,
            'isOfficialHost' => ShowcaseSubmission::isOfficialHost(),
            'pendingReviewCount' => $pendingReviewCount,
        ]);
    }

    /**
     * Generate a showcase introduction article draft via Gemini (or clean template fallback).
     */
    public function generateDraft(Request $request)
    {
        $supported = array_keys(TranslationService::LANGUAGES);
        $data = $request->validate([
            'site_url' => ['required', 'url', 'max:255'],
            'site_title' => ['required', 'string', 'max:160'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'source_lang' => ['required', 'string', 'in:' . implode(',', $supported)],
            'features' => ['nullable', 'array'],
            'owner_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $langInfo = TranslationService::langInfo($data['source_lang']);
        $recentPosts = Post::articles()->published()->latest('published_at')->take(5)->get(['title', 'excerpt']);
        $featureMap = ShowcaseSubmission::availableFeatures();
        $selectedFeatureLabels = [];
        foreach (($data['features'] ?? []) as $fk) {
            if (isset($featureMap[$fk])) {
                $selectedFeatureLabels[] = $featureMap[$fk];
            }
        }

        $recentText = $recentPosts->map(fn ($p) => '- ' . $p->title)->implode("\n");
        $featuresText = implode(', ', $selectedFeatureLabels);
        $siteUrl = rtrim($data['site_url'], '/');

        if (GeminiService::hasApiKey()) {
            $prompt = <<<PROMPT
You are an editorial writer for the YetAnotherPress official showcase ("Sites Powered by YetAnotherPress").
Write a warm, engaging, well-structured showcase introduction article about the following website in {$langInfo['english']} ({$langInfo['native']}).

[SITE INFO]
- Site Title: {$data['site_title']}
- URL: {$siteUrl}
- Tagline: {$data['site_tagline']}
- YetAnotherPress Features Used: {$featuresText}
- Site Owner's Note: {$data['owner_note']}
- Recent Published Articles:
{$recentText}

[RULES]
- Write ENTIRELY in {$langInfo['english']} ({$langInfo['native']}).
- Highlight what makes this site interesting for readers, how it uses YetAnotherPress, and why visitors should check it out.
- Use clean Markdown with 2-3 headings (`##`), bullet points, and an inviting tone (around 400-700 words or 600-1000 Japanese characters).
- Do NOT fabricate facts not provided above.

Output ONLY in this exact delimiter format:
<<<TITLE>>>
Catchy showcase article title (single line)
<<<EXCERPT>>>
Short 1-2 sentence summary (max 140 chars)
<<<CONTENT_MD>>>
Full Markdown article body
<<<END>>>
PROMPT;

            $res = GeminiService::generateText($prompt, false, 'showcase_draft');
            if (!empty($res['ok']) && !empty($res['text'])) {
                $parsed = $this->parseDelimitedDraft((string) $res['text']);
                if ($parsed) {
                    return response()->json([
                        'ok' => true,
                        'used_ai' => true,
                        'draft_title' => $parsed['title'],
                        'draft_excerpt' => $parsed['excerpt'],
                        'draft_md' => $parsed['content_md'],
                    ]);
                }
            }
        }

        // Clean fallback template when Gemini key is not configured
        $isJa = $data['source_lang'] === 'ja';
        $title = $isJa
            ? "【導入事例】{$data['site_title']} — YetAnotherPress で構築されたサイトのご紹介"
            : "[Showcase] {$data['site_title']} — Built with YetAnotherPress";
        $excerpt = $data['site_tagline'] ?: ($isJa
            ? "{$data['site_title']} の特徴や YetAnotherPress の活用ポイントをご紹介します。"
            : "Discover how {$data['site_title']} is powered by YetAnotherPress.");

        $bullets = '';
        foreach ($selectedFeatureLabels as $fl) {
            $bullets .= "- {$fl}\n";
        }
        $md = $isJa
            ? "## サイトのご紹介\n\n**{$data['site_title']}** は、YetAnotherPress を利用して運営されているサイトです。\n\n"
              . ($data['site_tagline'] ? "> {$data['site_tagline']}\n\n" : '')
              . ($data['owner_note'] ? "## 運営者からのメッセージ\n\n{$data['owner_note']}\n\n" : '')
              . ($bullets ? "## 活用している YetAnotherPress の機能\n\n{$bullets}\n" : '')
              . ($recentText ? "## 最近の公開記事\n\n{$recentText}\n" : '')
            : "## About This Site\n\n**{$data['site_title']}** is proudly powered by YetAnotherPress.\n\n"
              . ($data['site_tagline'] ? "> {$data['site_tagline']}\n\n" : '')
              . ($data['owner_note'] ? "## Note from the Site Owner\n\n{$data['owner_note']}\n\n" : '')
              . ($bullets ? "## YetAnotherPress Features in Use\n\n{$bullets}\n" : '')
              . ($recentText ? "## Recent Articles\n\n{$recentText}\n" : '');

        return response()->json([
            'ok' => true,
            'used_ai' => false,
            'draft_title' => $title,
            'draft_excerpt' => mb_substr($excerpt, 0, 200),
            'draft_md' => trim($md),
        ]);
    }

    /**
     * Submit applicant-approved draft to yetanotherpress.net after automatic domain ownership challenge.
     */
    public function submit(Request $request)
    {
        $supported = array_keys(TranslationService::LANGUAGES);
        $data = $request->validate([
            'site_url' => ['required', 'url', 'max:255'],
            'site_title' => ['required', 'string', 'max:160'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'source_lang' => ['required', 'string', 'in:' . implode(',', $supported)],
            'banner_url' => ['nullable', 'string', 'max:255'],
            'features' => ['nullable', 'array'],
            'draft_title' => ['required', 'string', 'max:200'],
            'draft_excerpt' => ['nullable', 'string', 'max:350'],
            'draft_md' => ['required', 'string', 'min:40', 'max:20000'],
            'owner_note' => ['nullable', 'string', 'max:1000'],
            'owner_approved' => ['accepted'],
        ]);

        $siteUrl = rtrim($data['site_url'], '/');
        $endpoint = rtrim((string) config('yetanotherpress.official_showcase_url', self::OFFICIAL_ENDPOINT), '/');

        // Persist applicant draft locally
        SiteSetting::setValue('showcase_site_url', $siteUrl);
        SiteSetting::setValue('showcase_source_lang', $data['source_lang']);
        SiteSetting::setValue('showcase_features', implode(',', $data['features'] ?? []));
        SiteSetting::setValue('showcase_draft_title', $data['draft_title']);
        SiteSetting::setValue('showcase_draft_excerpt', (string) ($data['draft_excerpt'] ?? ''));
        SiteSetting::setValue('showcase_draft_md', $data['draft_md']);
        SiteSetting::setValue('showcase_owner_note', (string) ($data['owner_note'] ?? ''));

        $manageToken = (string) SiteSetting::getValue('showcase_manage_token', '');
        if ($manageToken === '') {
            $manageToken = 'yap_sc_' . Str::random(40);
            SiteSetting::setValue('showcase_manage_token', $manageToken);
        }

        // Step 1: Request ownership challenge token from official site
        try {
            $chRes = Http::timeout(10)->acceptJson()->post($endpoint . '/api/v1/showcase/challenge', [
                'site_url' => $siteUrl,
            ]);
            $chJson = $chRes->json();
            if (!$chRes->successful() || empty($chJson['ok']) || empty($chJson['challenge_token'])) {
                return back()->withInput()->with('error', __('公式サイトからの検証トークン取得に失敗しました: ') . ($chJson['message'] ?? ('HTTP ' . $chRes->status())));
            }

            // Publish challenge token at /.well-known/yap-showcase-verify.txt for 180s
            Cache::put('yap.showcase_verify_token', (string) $chJson['challenge_token'], 180);

            // Read local VERSION file if available
            $verPath = base_path('../VERSION');
            $yapVer = is_file($verPath) ? ('v' . trim((string) file_get_contents($verPath))) : 'v0.9.15-beta';

            // Step 2: Submit applicant-approved payload
            $subRes = Http::timeout(15)->acceptJson()->post($endpoint . '/api/v1/showcase/submit', [
                'site_url' => $siteUrl,
                'site_title' => $data['site_title'],
                'site_tagline' => $data['site_tagline'] ?? '',
                'source_lang' => $data['source_lang'],
                'banner_url' => $data['banner_url'] ?? '',
                'yap_version' => $yapVer,
                'features' => $data['features'] ?? [],
                'draft_title' => $data['draft_title'],
                'draft_excerpt' => $data['draft_excerpt'] ?? '',
                'draft_md' => $data['draft_md'],
                'owner_note' => $data['owner_note'] ?? '',
                'manage_token' => $manageToken,
            ]);

            $subJson = $subRes->json();
            if (!$subRes->successful() || empty($subJson['ok'])) {
                return back()->withInput()->with('error', __('公式サイトへの掲載申請に失敗しました: ') . ($subJson['message'] ?? ('HTTP ' . $subRes->status())));
            }

            SiteSetting::setValue('showcase_status', (string) ($subJson['status'] ?? 'pending'));
            SiteSetting::setValue('showcase_rejection_reason', '');

            SecurityLog::record('showcase_submitted_client', 'info', ['site_url' => $siteUrl]);

            return redirect()->route('admin.showcase.index')
                ->with('status', __('公式サイトへ掲載申請を送信しました！公式サイト側の審査承認後、11か国語で公開されます。'));
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', __('公式サイトへの通信エラーが発生しました: ') . $e->getMessage());
        }
    }

    public function refreshStatus()
    {
        $siteUrl = (string) SiteSetting::getValue('showcase_site_url', '');
        $manageToken = (string) SiteSetting::getValue('showcase_manage_token', '');
        if ($siteUrl === '' || $manageToken === '') {
            return back()->with('error', __('まだ申請履歴がありません。'));
        }

        $endpoint = rtrim((string) config('yetanotherpress.official_showcase_url', self::OFFICIAL_ENDPOINT), '/');
        try {
            $res = Http::timeout(10)->acceptJson()->post($endpoint . '/api/v1/showcase/status', [
                'site_url' => $siteUrl,
                'manage_token' => $manageToken,
            ]);
            $j = $res->json();
            if (!$res->successful() || empty($j['ok'])) {
                return back()->with('error', __('ステータス確認に失敗しました: ') . ($j['message'] ?? ('HTTP ' . $res->status())));
            }

            SiteSetting::setValue('showcase_status', (string) ($j['status'] ?? ''));
            SiteSetting::setValue('showcase_published_url', (string) ($j['published_url'] ?? ''));
            SiteSetting::setValue('showcase_rejection_reason', (string) ($j['rejection_reason'] ?? ''));

            return back()->with('status', __('公式サイトから最新の審査ステータスを取得しました。'));
        } catch (\Throwable $e) {
            return back()->with('error', __('公式サイトへの通信エラー: ') . $e->getMessage());
        }
    }

    public function withdraw()
    {
        $siteUrl = (string) SiteSetting::getValue('showcase_site_url', '');
        $manageToken = (string) SiteSetting::getValue('showcase_manage_token', '');
        if ($siteUrl === '' || $manageToken === '') {
            return back()->with('error', __('取り下げる申請がありません。'));
        }

        $endpoint = rtrim((string) config('yetanotherpress.official_showcase_url', self::OFFICIAL_ENDPOINT), '/');
        try {
            $res = Http::timeout(10)->acceptJson()->post($endpoint . '/api/v1/showcase/withdraw', [
                'site_url' => $siteUrl,
                'manage_token' => $manageToken,
            ]);
            $j = $res->json();
            if (!$res->successful() || empty($j['ok'])) {
                return back()->with('error', __('取り下げに失敗しました: ') . ($j['message'] ?? ('HTTP ' . $res->status())));
            }

            SiteSetting::setValue('showcase_status', 'withdrawn');
            SiteSetting::setValue('showcase_published_url', '');

            return back()->with('status', __('公式サイトからの掲載を取り下げました。'));
        } catch (\Throwable $e) {
            return back()->with('error', __('公式サイトへの通信エラー: ') . $e->getMessage());
        }
    }

    // =========================================================================
    // Official Site Moderation Queue (/admin/showcase/reviews)
    // =========================================================================

    public function reviews(Request $request)
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $submissions = ShowcaseSubmission::with(['post', 'reviewer'])
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected', 'withdrawn')")
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'pending' => ShowcaseSubmission::where('status', 'pending')->count(),
            'approved' => ShowcaseSubmission::where('status', 'approved')->count(),
            'rejected' => ShowcaseSubmission::where('status', 'rejected')->count(),
        ];

        return view('admin.showcase.reviews', compact('submissions', 'counts', 'statusFilter'));
    }

    /**
     * Approve submission: publish article under "showcase" category and auto-translate to all 11 languages (including JA for overseas sites!).
     */
    public function approve(Request $request, ShowcaseSubmission $submission)
    {
        $cat = Category::firstOrCreate(
            ['slug' => 'showcase'],
            ['name' => '利用されているサイト', 'description' => 'YetAnotherPress を利用して運営されているサイト・ブログの導入事例をご紹介します。', 'sort_order' => 60]
        );

        $featureMap = ShowcaseSubmission::availableFeatures();
        $featLines = [];
        foreach (($submission->features_json ?? []) as $fk) {
            if (isset($featureMap[$fk])) {
                $featLines[] = $featureMap[$fk];
            }
        }

        $visitLabel = $submission->source_lang === 'ja' ? '🌐 このサイトを訪問する ↗' : '🌐 Visit This Site ↗';
        $infoHeading = $submission->source_lang === 'ja' ? 'サイト情報' : 'Site Overview';

        $footerBlock = "\n\n---\n\n## {$infoHeading}\n\n"
            . "- **Site**: [{$submission->site_title}]({$submission->site_url})\n"
            . "- **URL**: {$submission->site_url}\n"
            . ($submission->yap_version ? "- **YetAnotherPress**: `{$submission->yap_version}`\n" : '')
            . (!empty($featLines) ? "- **Features**: " . implode(' / ', $featLines) . "\n" : '')
            . "\n[{$visitLabel}]({$submission->site_url})\n";

        $fullMd = trim($submission->draft_md) . $footerBlock;
        $html = SafeMarkdown::toHtml($fullMd);

        $slug = 'showcase-' . Str::slug($submission->site_domain);
        $post = $submission->post;
        if ($post) {
            $post->update([
                'category_id' => $cat->id,
                'title' => $submission->draft_title,
                'excerpt' => $submission->draft_excerpt ?: Str::limit(strip_tags($html), 140),
                'content_md' => $fullMd,
                'content_html' => $html,
                'featured_image' => $submission->banner_url ?: $post->featured_image,
                'source_lang' => $submission->source_lang ?: 'ja',
                'status' => 'published',
                'published_at' => $post->published_at ?? now(),
            ]);
        } else {
            $post = Post::updateOrCreate(
                ['slug' => $slug],
                [
                    'user_id' => auth()->id(),
                    'category_id' => $cat->id,
                    'type' => 'post',
                    'title' => $submission->draft_title,
                    'excerpt' => $submission->draft_excerpt ?: Str::limit(strip_tags($html), 140),
                    'content_md' => $fullMd,
                    'content_html' => $html,
                    'featured_image' => $submission->banner_url ?: null,
                    'source_lang' => $submission->source_lang ?: 'ja',
                    'status' => 'published',
                    'published_at' => now(),
                ]
            );
        }

        $publishedUrl = url('/post/' . $post->slug);
        $submission->update([
            'status' => 'approved',
            'rejection_reason' => null,
            'post_id' => $post->id,
            'published_url' => $publishedUrl,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        SecurityLog::record('showcase_approved', 'info', [
            'submission_id' => $submission->id,
            'post_id' => $post->id,
            'site_url' => $submission->site_url,
            'source_lang' => $submission->source_lang,
        ]);

        // Auto-translate into ALL remaining 10 languages (including Japanese for overseas sites!)
        if (GeminiService::hasApiKey()) {
            $postId = $post->id;
            app()->terminating(function () use ($postId) {
                @ignore_user_abort(true);
                @set_time_limit(300);
                $p = Post::find($postId);
                if (!$p) {
                    return;
                }
                $src = $p->source_lang ?: 'ja';
                $targets = array_values(array_diff(array_keys(TranslationService::LANGUAGES), [$src]));
                foreach ($targets as $lang) {
                    @set_time_limit(60);
                    try {
                        TranslationService::translatePost($p, $lang);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning("Showcase auto-translate post #{$postId} failed for {$lang}: " . $e->getMessage());
                    }
                }
            });
        }

        return back()->with('status', __('「:title」を承認して公開しました！残り10か国語（海外申請の場合は日本語を含む）への自動翻訳をバックグラウンドで実行中です。', ['title' => $submission->site_title]));
    }

    /**
     * Reject submission with reason (auto-translates reason to applicant's language if overseas!).
     */
    public function reject(Request $request, ShowcaseSubmission $submission)
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $reason = trim($data['rejection_reason']);
        $srcLang = $submission->source_lang ?: 'ja';

        // If applicant is overseas (non-JA) and reason contains Japanese, append translated reason!
        if ($srcLang !== 'ja' && preg_match('/[\x{3040}-\x{30FF}\x{4E00}-\x{9FFF}]/u', $reason) && GeminiService::hasApiKey()) {
            $dstInfo = TranslationService::langInfo($srcLang);
            $tr = GeminiService::generateText(
                "Translate the following polite website showcase rejection reason into natural {$dstInfo['english']} ({$dstInfo['native']}). Return ONLY the translated text without quotes:\n\n{$reason}",
                false,
                'showcase_reject_translate'
            );
            if (!empty($tr['ok']) && !empty($tr['text'])) {
                $translated = trim((string) $tr['text']);
                if ($translated !== '') {
                    $reason = $translated . "\n\n---\n[Original / 日本語]\n" . $reason;
                }
            }
        }

        if ($submission->post) {
            $submission->post->update(['status' => 'draft']);
        }

        $submission->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'published_url' => null,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        SecurityLog::record('showcase_rejected', 'info', [
            'submission_id' => $submission->id,
            'site_url' => $submission->site_url,
        ]);

        return back()->with('status', __('「:title」を理由付きで却下しました（申請サイト側で却下理由を確認できます）。', ['title' => $submission->site_title]));
    }

    public function destroy(ShowcaseSubmission $submission)
    {
        $title = $submission->site_title;
        $submission->delete();
        return back()->with('status', __('申請「:title」を削除しました。', ['title' => $title]));
    }

    private function parseDelimitedDraft(string $text): ?array
    {
        if (!preg_match('/<<<TITLE>>>\s*(.*?)\s*<<<EXCERPT>>>\s*(.*?)\s*<<<CONTENT_MD>>>\s*(.*?)(?:<<<END>>>|$)/s', $text, $m)) {
            return null;
        }
        $title = trim($m[1]);
        $excerpt = trim($m[2]);
        $md = trim($m[3]);
        if ($title === '' || $md === '') {
            return null;
        }
        return [
            'title' => mb_substr($title, 0, 200),
            'excerpt' => mb_substr($excerpt, 0, 350),
            'content_md' => $md,
        ];
    }
}
