<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Download;
use App\Models\DownloadLead;
use App\Models\Inquiry;
use App\Models\PageView;
use App\Models\Post;
use App\Models\SecurityLog;
use App\Models\SiteDomain;
use App\Models\SiteSetting;
use App\Models\SiteTranslation;
use App\Models\Tag;
use App\Models\ThemeConfig;
use App\Services\AdManager;
use App\Services\CorporateService;
use App\Services\DiscordNotifier;
use App\Services\GrowthService;
use App\Services\ThemeCssBuilder;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BlogController extends Controller
{
    private function isBotRequest(Request $request): bool
    {
        return PageView::isBotUserAgent($request->userAgent());
    }

    private function resolveDownloadLang(Request $request): string
    {
        $candidates = [
            (string) $request->route('lang'),
            (string) $request->input('lang'),
            (string) $request->query('lang'),
        ];
        $referer = (string) $request->headers->get('referer', '');
        if ($referer !== '') {
            $path = (string) parse_url($referer, PHP_URL_PATH);
            if (preg_match('#^/(en|zh-tw|zh|ko|es|fr|de|pt|it|ru)(/|$)#i', $path, $m)) {
                $candidates[] = strtolower($m[1]);
            }
            $query = (string) parse_url($referer, PHP_URL_QUERY);
            if ($query !== '') {
                parse_str($query, $q);
                if (!empty($q['lang'])) {
                    $candidates[] = strtolower((string) $q['lang']);
                }
            }
        }
        foreach ($candidates as $c) {
            $c = strtolower(trim($c));
            if ($c !== '' && TranslationService::isSupported($c)) {
                return $c;
            }
        }
        if ($referer !== '') {
            $refHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
            $curHost = strtolower((string) $request->getHost());
            if ($refHost !== '' && $refHost === $curHost) {
                return TranslationService::defaultLang();
            }
        }
        return 'direct';
    }

    private function resolveLang(Request $request): string
    {
        $lang = (string) ($request->route('lang') ?: TranslationService::defaultLang());
        return TranslationService::isSupported($lang) ? $lang : TranslationService::DEFAULT_LANG;
    }

    public function publicSharedData(Request $request): array
    {
        return $this->sharedViewData($request);
    }

    public function sharedViewData(Request $request): array
    {
        $lang = $this->resolveLang($request);
        $langPrefix = $lang === TranslationService::defaultLang() ? '' : '/' . $lang;

        // Path without language prefix (for switching languages on the same page/article)
        $rawPath = '/' . ltrim($request->path(), '/');
        $pathWithoutLang = $rawPath;
        if ($lang !== TranslationService::DEFAULT_LANG) {
            $stripped = preg_replace('#^/' . preg_quote($lang, '#') . '(/|$)#', '/', $rawPath);
            $pathWithoutLang = $stripped ?: '/';
        }

        $theme = ThemeConfig::activeConfig();
        if ($request->boolean('studio_preview') && auth()->check() && auth()->user()->canDesign()) {
            $draft = session('studio_preview_config');
            if (is_array($draft)) {
                $theme = array_replace_recursive(ThemeConfig::defaultConfig(), $draft);
            }
        }

        $recentPosts = Post::articles()
            ->published()
            ->with('translations')
            ->latest('published_at')
            ->take(5)
            ->get()
            ->each(fn (Post $p) => $p->localizeFor($lang));

        $siteTitle = SiteSetting::getValue('site_title', 'RetroPC Lab');
        $siteTagline = SiteSetting::getValue('site_tagline', '');
        $corp = CorporateService::settings();

        // Multi-site domain resolver (overrides title/tagline/mode/theme per host)
        $domainEntry = SiteDomain::resolveForHost((string) $request->getHost());
        if (is_array($domainEntry)) {
            $siteTitle = $domainEntry['site_title'];
            if (!empty($domainEntry['site_tagline'])) {
                $siteTagline = $domainEntry['site_tagline'];
            }
            $corp['site_mode'] = $domainEntry['site_mode'];
            if (!empty($domainEntry['theme_config'])) {
                $theme = array_replace_recursive(ThemeConfig::defaultConfig(), $domainEntry['theme_config']);
            }
        }
        $allCategories = Category::withCount(['posts' => fn ($q) => $q->articles()->published()])->orderBy('sort_order')->get();
        $freshSince = now()->subHours(24);
        $freshCategoryIds = Post::articles()->published()->where('published_at', '>=', $freshSince)->whereNotNull('category_id')->distinct()->pluck('category_id')->all();
        $hasFreshPosts = Post::articles()->published()->where('published_at', '>=', $freshSince)->exists();

        // Overlay whole-site translation pack if available for this language
        $siteTr = SiteTranslation::forLang($lang);
        if (is_array($siteTr)) {
            if (!empty($siteTr['site_title'])) {
                $siteTitle = $siteTr['site_title'];
            }
            if (isset($siteTr['site_tagline']) && $siteTr['site_tagline'] !== '') {
                $siteTagline = $siteTr['site_tagline'];
            }
            if (!empty($siteTr['footer_text'])) {
                $theme['footer_text'] = $siteTr['footer_text'];
            } elseif ($lang !== 'ja' && !empty($siteTr['site_title'])) {
                $theme['footer_text'] = '© ' . date('Y') . ' ' . $siteTr['site_title'] . ' — Powered by YetAnotherPress';
            }
            if (!empty($siteTr['profile']) && is_array($siteTr['profile'])) {
                foreach (['role', 'bio', 'link_label'] as $pf) {
                    if (!empty($siteTr['profile'][$pf])) {
                        $theme['profile'][$pf] = $siteTr['profile'][$pf];
                    }
                }
                if (!empty($siteTr['profile']['tags']) && is_array($siteTr['profile']['tags'])) {
                    $theme['profile']['tags'] = $siteTr['profile']['tags'];
                }
            }
            if (!empty($siteTr['hero']) && is_array($siteTr['hero'])) {
                foreach (['title', 'subtitle', 'cta_label'] as $hf) {
                    if (!empty($siteTr['hero'][$hf])) {
                        $theme['hero'][$hf] = $siteTr['hero'][$hf];
                    }
                }
            }
            if (!empty($siteTr['menu']) && is_array($siteTr['menu']) && !empty($theme['menu'])) {
                foreach ($theme['menu'] as $idx => $mItem) {
                    $u = (string) ($mItem['url'] ?? '/');
                    if (!empty($siteTr['menu'][$u])) {
                        $theme['menu'][$idx]['label'] = $siteTr['menu'][$u];
                    } elseif (!empty($siteTr['menu'][$idx]) && is_string($siteTr['menu'][$idx])) {
                        $theme['menu'][$idx]['label'] = $siteTr['menu'][$idx];
                    }
                }
            }
            if (!empty($siteTr['corporate']) && is_array($siteTr['corporate'])) {
                foreach (['company_name', 'hero_title', 'hero_subtitle', 'hero_cta_label'] as $cf) {
                    if (!empty($siteTr['corporate'][$cf])) {
                        $corp[$cf] = $siteTr['corporate'][$cf];
                    }
                }
                if (!empty($siteTr['corporate']['services']) && is_array($siteTr['corporate']['services']) && !empty($corp['services'])) {
                    foreach ($corp['services'] as $idx => $svc) {
                        if (!empty($siteTr['corporate']['services'][$idx]['title'])) {
                            $corp['services'][$idx]['title'] = $siteTr['corporate']['services'][$idx]['title'];
                        }
                        if (!empty($siteTr['corporate']['services'][$idx]['desc'])) {
                            $corp['services'][$idx]['desc'] = $siteTr['corporate']['services'][$idx]['desc'];
                        }
                    }
                }
                if (!empty($siteTr['corporate']['extra']) && is_array($siteTr['corporate']['extra'])) {
                    $trEx = $siteTr['corporate']['extra'];
                    $corp['extra'] = array_replace_recursive($corp['extra'] ?? [], $trEx);
                    if (!empty($trEx['access']['details']) && is_array($trEx['access']['details'])) {
                        $corp['extra']['access']['details'] = $trEx['access']['details'];
                    }
                    if (!empty($trEx['hours']['headers']) && is_array($trEx['hours']['headers'])) {
                        $corp['extra']['hours']['headers'] = $trEx['hours']['headers'];
                    }
                    if (!empty($trEx['hours']['rows']) && is_array($trEx['hours']['rows'])) {
                        $corp['extra']['hours']['rows'] = $trEx['hours']['rows'];
                    }
                    if (!empty($trEx['menu_sections']) && is_array($trEx['menu_sections'])) {
                        $corp['extra']['menu_sections'] = $trEx['menu_sections'];
                    }
                    if (!empty($trEx['testimonials']) && is_array($trEx['testimonials'])) {
                        $corp['extra']['testimonials'] = $trEx['testimonials'];
                    }
                }
            }
            if (!empty($siteTr['sample_notice_banner']) && is_string($siteTr['sample_notice_banner'])) {
                view()->share('localizedSampleNotice', $siteTr['sample_notice_banner']);
            }
            if (!empty($siteTr['categories']) && is_array($siteTr['categories'])) {
                foreach ($allCategories as $cat) {
                    if (!empty($siteTr['categories'][$cat->slug]['name'])) {
                        $cat->name = $siteTr['categories'][$cat->slug]['name'];
                    } elseif (!empty($siteTr['categories'][(string)$cat->id]) && is_string($siteTr['categories'][(string)$cat->id])) {
                        $cat->name = $siteTr['categories'][(string)$cat->id];
                    }
                    if (!empty($siteTr['categories'][$cat->slug]['description'])) {
                        $cat->description = $siteTr['categories'][$cat->slug]['description'];
                    }
                }
            }
        }

        return [
            'theme' => $theme,
            'themeCss' => ThemeCssBuilder::toCssVariables($theme),
            'siteTitle' => $siteTitle,
            'siteTagline' => $siteTagline,
            'securityMode' => SiteSetting::getValue('security_mode', 'normal'),
            'commentsEnabled' => SiteSetting::getValue('comments_enabled', '1') === '1',
            'allCategories' => $allCategories,
            'freshCategoryIds' => $freshCategoryIds,
            'hasFreshPosts' => $hasFreshPosts,
            'recentPosts' => $recentPosts,
            'allTags' => (function () use ($siteTr) { /* localized-tags */ $tags = Tag::withCount(['posts' => fn ($q) => $q->articles()->published()])->orderByDesc('posts_count')->take(20)->get(); if (is_array($siteTr) && !empty($siteTr['tags'])) { foreach ($tags as $tg) { if (!empty($siteTr['tags'][$tg->slug])) { $tg->name = $siteTr['tags'][$tg->slug]; } } } return $tags; })(),
            'isStudioPreview' => $request->boolean('studio_preview'),
            'currentLang' => $lang,
            'displayTz' => TranslationService::timezoneFor($lang),
            'langPrefix' => $langPrefix,
            'languages' => TranslationService::publicLanguages(),
            'ui' => TranslationService::uiLabels($lang),
            'pathWithoutLang' => $pathWithoutLang,
            'adSettings' => AdManager::settings(),
            'prNoticeText' => AdManager::prNoticeText($lang),
            'corp' => $corp,
            'orgJsonLd' => CorporateService::buildOrganizationJsonLd($corp, $siteTitle, $theme['logo_url'] ?? null),
        ];
    }

    protected function localizePostWithTaxonomies(Post $p, string $lang): void
    {
        $p->localizeFor($lang);
        if ($lang === 'ja') {
            return;
        }
        $siteTr = SiteTranslation::forLang($lang);
        if (!is_array($siteTr)) {
            return;
        }
        if ($p->category && !empty($siteTr['categories'])) {
            $cTr = $siteTr['categories'][$p->category->slug] ?? $siteTr['categories'][(string)$p->category->id] ?? null;
            if (is_array($cTr) && !empty($cTr['name'])) {
                $p->category->name = $cTr['name'];
            } elseif (is_string($cTr) && $cTr !== '') {
                $p->category->name = $cTr;
            }
        }
        if ($p->relationLoaded('tags') && !empty($siteTr['tags'])) {
            foreach ($p->tags as $tg) {
                if (!empty($siteTr['tags'][$tg->slug])) {
                    $tg->name = $siteTr['tags'][$tg->slug];
                }
            }
        }
    }

    public function index(Request $request)
    {
        $lang = $this->resolveLang($request);
        $posts = Post::articles()
            ->published()
            ->with(['category', 'user', 'tags', 'translations'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(9);

        $posts->getCollection()->each(fn (Post $p) => $this->localizePostWithTaxonomies($p, $lang));

        $featured = Post::articles()
            ->published()
            ->where('is_pinned', true)
            ->with(['category', 'tags', 'translations'])
            ->latest('published_at')
            ->take(3)
            ->get()
            ->each(fn (Post $p) => $this->localizePostWithTaxonomies($p, $lang));

        $shared = $this->sharedViewData($request);
        $corpExtra = $shared['corp']['extra'] ?? [];
        $hasIndustryLayout = !empty($corpExtra['hero_image']) || !empty($corpExtra['hours']) || !empty($corpExtra['menu_sections']);
        $viewName = ($shared['corp']['site_mode'] ?? 'blog') === 'corporate'
            ? ($hasIndustryLayout ? 'blog.corporate-industry-home' : 'blog.corporate-home')
            : 'blog.index';

        return view($viewName, array_merge($shared, [
            'posts' => $posts,
            'featuredPosts' => $featured,
        ]));
    }

    public function news(Request $request)
    {
        $lang = $this->resolveLang($request);
        $posts = Post::articles()
            ->published()
            ->with(['category', 'user', 'tags', 'translations'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(15);

        $posts->getCollection()->each(fn (Post $p) => $this->localizePostWithTaxonomies($p, $lang));

        return view('blog.news', array_merge($this->sharedViewData($request), [
            'posts' => $posts,
        ]));
    }

    public function showContact(Request $request)
    {
        return view('blog.contact', $this->sharedViewData($request));
    }

    private function detectContactSpam(Request $request, array $data): ?string
    {
        if ($this->isBotRequest($request)) {
            return 'bot_user_agent';
        }

        // Signed minimum fill-time check (catches automated instant POSTs & forged requests)
        $ts = (string) $request->input('_form_ts', '');
        $sig = (string) $request->input('_form_sig', '');
        if ($ts !== '' && ctype_digit($ts)) {
            $expected = hash_hmac('sha256', 'contact:' . $ts, (string) config('app.key'));
            if (!hash_equals($expected, $sig)) {
                return 'invalid_form_signature';
            }
            $elapsed = time() - (int) $ts;
            if ($elapsed < 3) {
                return 'submitted_too_fast';
            }
        } else {
            return 'missing_form_timestamp';
        }

        // Forged email domain embedding the target host (e.g. domains@search-yetanotherpress.net)
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $emailDomain = str_contains($email, '@') ? substr(strrchr($email, '@'), 1) : '';
        $siteHost = strtolower(preg_replace('/^www\./i', '', (string) $request->getHost()));
        if ($emailDomain !== '' && $siteHost !== '' && $emailDomain !== $siteHost) {
            if (preg_match('/^(search|seo|index|domains|register|rank|marketing|promo|info|mail)-' . preg_quote($siteHost, '/') . '$/i', $emailDomain)) {
                return 'spoofed_target_domain_email';
            }
        }
        if (preg_match('/^domains@search-/i', $email)) {
            return 'spoofed_search_prefix_email';
        }

        // Known SEO / Search Index / Domain / Backlink / Scam templates
        $haystack = trim((string) ($data['subject'] ?? '')) . "\n" . trim((string) ($data['message'] ?? ''));
        $spamPatterns = [
            '/indexregister\./i',
            '/searchregister\./i',
            '/googlesearchindex/i',
            '/register\s+.{1,80}\s+in\s+google[\'’]?s?\s+search\s+index/i',
            '/google[\'’]?s?\s+search\s+index/i',
            '/appear\s+in\s+online\s+search\s+results/i',
            '/submit\s+.{1,60}\s+to\s+(google|search\s+engines?)/i',
            '/first\s+page\s+of\s+google/i',
            '/guaranteed\s+(#1|top|google)\s+rank/i',
            '/\bseo\s+(proposal|audit|package|services?)\b/i',
            '/\bbacklinks?\s+(service|package|offer)\b/i',
            '/\bbuy\s+(followers|traffic|backlinks)\b/i',
            '/domain\s+.{0,25}(expir|renewal|suspension)/i',
            '/\b(viagra|cialis|online\s+casino|crypto\s+recovery)\b/i',
        ];
        foreach ($spamPatterns as $pat) {
            if (preg_match($pat, $haystack)) {
                return 'seo_or_scam_spam_pattern';
            }
        }

        return null;
    }

    public function storeContact(Request $request)
    {
        if (SiteSetting::getValue('security_mode', 'normal') !== 'normal') {
            return back()->with('error', '現在お問い合わせ受付を一時停止しています。');
        }
        if ($request->filled('website_url')) {
            SecurityLog::record('contact_spam_blocked', 'info', [
                'reason' => 'honeypot_filled',
                'email' => mb_substr((string) $request->input('email', ''), 0, 120),
            ]);
            return back()->with('status', 'お問い合わせを受け付けました。ご連絡ありがとうございます。');
        }

        $data = $request->validate([
            'company' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'category' => ['required', 'in:' . implode(',', array_keys(Inquiry::CATEGORIES))],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:5', 'max:4000'],
            'privacy_agreed' => ['accepted'],
            'lang' => ['nullable', 'string', 'max:10'],
        ]);

        if ($spamReason = $this->detectContactSpam($request, $data)) {
            SecurityLog::record('contact_spam_blocked', 'warning', [
                'reason' => $spamReason,
                'email' => mb_substr((string) $data['email'], 0, 120),
                'subject' => mb_substr((string) $data['subject'], 0, 120),
            ]);
            return back()->with('status', 'お問い合わせを受け付けました。ご連絡ありがとうございます。');
        }

        $inq = Inquiry::create([
            'company' => $data['company'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'new',
            'ip_address' => $request->ip(),
            'lang' => $data['lang'] ?? 'ja',
        ]);

        app()->terminating(fn () => DiscordNotifier::notifyInquiry($inq));

        return back()->with('status', 'お問い合わせを送信しました。内容を確認の上、担当者よりご連絡いたします。');
    }

    public function captureDownloadLead(Request $request)
    {
        $slug = (string) $request->route('slug');
        $dl = Download::where('slug', $slug)->where('is_published', true)->firstOrFail();

        $data = $request->validate([
            'company' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:160'],
        ]);

        $lead = DownloadLead::create([
            'download_id' => $dl->id,
            'company' => $data['company'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        $dl->increment('download_count');
        $dlLang = $this->resolveDownloadLang($request);
        $cfCountry = $request->header('CF-IPCountry');
        app()->terminating(fn () => DiscordNotifier::notifyDownloadLead($lead, $dl, $dlLang, $cfCountry));

        if (!Storage::disk('local')->exists($dl->disk_path)) {
            abort(404, 'ファイルが見つかりません。');
        }

        return Storage::disk('local')->download($dl->disk_path, $dl->original_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-transform',
        ]);
    }

    public function showPost(Request $request)
    {
        $lang = $this->resolveLang($request);
        $slug = (string) $request->route('slug');

        $post = Post::articles()
            ->published()
            ->where('slug', $slug)
            ->with(['category', 'user', 'tags', 'approvedComments', 'translations'])
            ->firstOrFail();

        if (!$request->boolean('studio_preview') && !$this->isBotRequest($request)) {
            $post->increment('view_count');
        }

        $this->localizePostWithTaxonomies($post, $lang);
        $catSlug = $post->category?->slug;
        $post->content_html = AdManager::processArticleHtml($post->content_html, $lang, $catSlug, (bool) $post->disable_ads);
        $post->content_html = \App\Models\Poll::expandShortcodes($post->content_html, $lang);
        $post->content_html = \App\Models\ReservationService::expandShortcodes($post->content_html, $lang);
        $post->content_html = \App\Models\ChatRoom::expandShortcodes($post->content_html, $lang);

        $related = Post::articles()
            ->published()
            ->where('id', '!=', $post->id)
            ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
            ->with('translations')
            ->latest('published_at')
            ->take(3)
            ->get()
            ->each(fn (Post $p) => $p->localizeFor($lang));

        return view('blog.post', array_merge($this->sharedViewData($request), [
            'post' => $post,
            'relatedPosts' => $related,
        ]));
    }

    public function showPage(Request $request)
    {
        $lang = $this->resolveLang($request);
        $slug = (string) $request->route('slug');

        $page = Post::pages()
            ->published()
            ->where('slug', $slug)
            ->with(['user', 'approvedComments', 'translations'])
            ->firstOrFail();

        $page->localizeFor($lang);
        $page->content_html = \App\Models\Poll::expandShortcodes($page->content_html, $lang);
        $page->content_html = \App\Models\ReservationService::expandShortcodes($page->content_html, $lang);
        $page->content_html = \App\Models\ChatRoom::expandShortcodes($page->content_html, $lang);

        return view('blog.page', array_merge($this->sharedViewData($request), [
            'page' => $page,
        ]));
    }

    public function category(Request $request)
    {
        $lang = $this->resolveLang($request);
        $slug = (string) $request->route('slug');
        $category = Category::where('slug', $slug)->firstOrFail();

        $posts = Post::articles()
            ->published()
            ->where('category_id', $category->id)
            ->with(['category', 'user', 'tags', 'translations'])
            ->orderByDesc('published_at')
            ->paginate(9);

        $posts->getCollection()->each(fn (Post $p) => $this->localizePostWithTaxonomies($p, $lang));

        /* localized-archive-cat */
        $siteTrArc = SiteTranslation::forLang($lang);
        if (is_array($siteTrArc) && !empty($siteTrArc['categories'])) {
            $cTr = $siteTrArc['categories'][$category->slug] ?? $siteTrArc['categories'][(string)$category->id] ?? null;
            if (is_array($cTr) && !empty($cTr['name'])) {
                $category->name = $cTr['name'];
            } elseif (is_string($cTr) && $cTr !== '') {
                $category->name = $cTr;
            }
        }
        if (is_array($siteTrArc) && !empty($siteTrArc['categories'][$category->slug]['description'])) {
            $category->description = $siteTrArc['categories'][$category->slug]['description'];
        }
        return view('blog.archive', array_merge($this->sharedViewData($request), [
            'archiveTitle' => $category->name,
            'archiveDescription' => $category->description,
            'posts' => $posts,
        ]));
    }

    public function tag(Request $request)
    {
        $lang = $this->resolveLang($request);
        $slug = (string) $request->route('slug');
        $tag = Tag::where('slug', $slug)->firstOrFail();

        $posts = $tag->posts()
            ->articles()
            ->published()
            ->with(['category', 'user', 'tags', 'translations'])
            ->orderByDesc('published_at')
            ->paginate(9);

        $posts->getCollection()->each(fn (Post $p) => $this->localizePostWithTaxonomies($p, $lang));

        return view('blog.archive', array_merge($this->sharedViewData($request), [
            'archiveTitle' => '#' . (/* localized-archive-tag */ (SiteTranslation::forLang($lang)['tags'][$tag->slug] ?? $tag->name)),
            'archiveDescription' => null,
            'posts' => $posts,
        ]));
    }

    public function search(Request $request)
    {
        $lang = $this->resolveLang($request);
        $q = trim((string) $request->query('q', ''));
        $posts = Post::articles()
            ->published()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('title', 'like', $like)
                        ->orWhere('excerpt', 'like', $like)
                        ->orWhere('content_md', 'like', $like)
                        ->orWhereHas('translations', function ($tr) use ($like) {
                            $tr->where('title', 'like', $like)->orWhere('content_md', 'like', $like);
                        });
                });
            })
            ->with(['category', 'user', 'tags', 'translations'])
            ->orderByDesc('published_at')
            ->paginate(9)
            ->withQueryString();

        $posts->getCollection()->each(fn (Post $p) => $this->localizePostWithTaxonomies($p, $lang));

        return view('blog.archive', array_merge($this->sharedViewData($request), [
            'archiveTitle' => $q !== '' ? "Search: {$q}" : 'Search',
            'archiveDescription' => null,
            'searchQuery' => $q,
            'posts' => $posts,
        ]));
    }

    public function storeComment(Request $request)
    {
        $slug = (string) $request->route('slug');
        $post = Post::articles()->published()->where('slug', $slug)->firstOrFail();
        return $this->handleCommentSubmission($request, $post, $slug);
    }

    public function storePageComment(Request $request)
    {
        $slug = (string) $request->route('slug');
        $page = Post::pages()->published()->where('slug', $slug)->firstOrFail();
        return $this->handleCommentSubmission($request, $page, $slug);
    }

    private function handleCommentSubmission(Request $request, Post $post, string $slug)
    {
        if (SiteSetting::getValue('comments_enabled', '1') !== '1') {
            return back()->with('error', '現在コメント投稿は無効化されています。');
        }

        if ($request->filled('website_url')) {
            SecurityLog::record('blocked_request', 'info', ['reason' => 'comment_honeypot', 'slug' => $slug]);
            return back()->with('status', 'コメントを受け付けました。承認後に表示されます。');
        }

        if (!$post->allow_comments) {
            return back()->with('error', 'このページへのコメントは受け付けていません。');
        }

        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:80'],
            'author_email' => ['nullable', 'email', 'max:160'],
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $autoApprove = SiteSetting::getValue('comments_auto_approve', '0') === '1';

        $comment = Comment::create([
            'post_id' => $post->id,
            'author_name' => $validated['author_name'],
            'author_email' => $validated['author_email'] ?? null,
            'body' => $validated['body'],
            'status' => $autoApprove ? 'approved' : 'pending',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 250),
        ]);

        DiscordNotifier::notifyComment($comment, $post);

        return back()->with('status', $autoApprove
            ? 'コメントを投稿しました。'
            : 'コメントを受け付けました。管理者の承認後に公開されます。');
    }

    public function adsTxt()
    {
        $txt = trim((string) SiteSetting::getValue('ads_txt_content', ''));
        return response($txt !== '' ? $txt . "\n" : '', 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function llmsTxt()
    {
        return response(GrowthService::buildLlmsTxt(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function indexNowKeyTxt()
    {
        return response(GrowthService::indexNowKey() . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function feed(Request $request)
    {
        $posts = Post::articles()->published()->latest('published_at')->take(20)->get();
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');
        $siteTagline = SiteSetting::getValue('site_tagline', '');
        $corp = CorporateService::settings();

        // Multi-site domain resolver (overrides title/tagline/mode/theme per host)
        $domainEntry = SiteDomain::resolveForHost((string) $request->getHost());
        if (is_array($domainEntry)) {
            $siteTitle = $domainEntry['site_title'];
            if (!empty($domainEntry['site_tagline'])) {
                $siteTagline = $domainEntry['site_tagline'];
            }
            $corp['site_mode'] = $domainEntry['site_mode'];
            if (!empty($domainEntry['theme_config'])) {
                $theme = array_replace_recursive(ThemeConfig::defaultConfig(), $domainEntry['theme_config']);
            }
        }

        return response()
            ->view('blog.feed', compact('posts', 'siteTitle', 'siteTagline'))
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function sitemap()
    {
        $posts = Post::published()->with('translations')->latest('updated_at')->get();
        $categories = Category::all();

        return response()
            ->view('blog.sitemap', compact('posts', 'categories'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function downloads(Request $request)
    {
        $lang = $this->resolveLang($request);
        $downloads = Download::where('is_published', true)->latest()->get();
        $siteTr = SiteTranslation::forLang($lang);
        if (!empty($siteTr['downloads']) && is_array($siteTr['downloads'])) {
            foreach ($downloads as $dl) {
                if (!empty($siteTr['downloads'][$dl->slug]['title'])) {
                    $dl->title = $siteTr['downloads'][$dl->slug]['title'];
                }
                if (!empty($siteTr['downloads'][$dl->slug]['description'])) {
                    $dl->description = $siteTr['downloads'][$dl->slug]['description'];
                }
            }
        }

        return view('blog.downloads', array_merge($this->sharedViewData($request), [
            'downloads' => $downloads,
        ]));
    }

    public function downloadFileRedirect(Request $request)
    {
        $slug = (string) $request->route('slug');
        $lang = $this->resolveDownloadLang($request);
        $prefix = ($lang !== '' && $lang !== 'direct' && $lang !== 'ja' && TranslationService::isSupported($lang))
            ? '/' . $lang
            : '';
        return redirect($prefix . '/downloads#dl-' . urlencode($slug), 302, [
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function downloadFile(Request $request)
    {
        $slug = (string) $request->route('slug');
        $dl = Download::where('slug', $slug)->where('is_published', true)->firstOrFail();

        // Verify signed session-bound download token (blocks direct-link scrapers & rotating-proxy bots)
        $ts = (string) $request->input('_dl_ts', '');
        $sig = (string) $request->input('_dl_sig', '');
        $expectedSig = ($ts !== '' && ctype_digit($ts))
            ? hash_hmac('sha256', "dl:{$slug}:{$ts}:" . session()->getId(), (string) config('app.key'))
            : '';
        $age = ($ts !== '' && ctype_digit($ts)) ? (time() - (int) $ts) : -1;

        if ($expectedSig === '' || !hash_equals($expectedSig, $sig) || $age < 0 || $age > 7200) {
            $lang = $this->resolveDownloadLang($request);
            $prefix = ($lang !== '' && $lang !== 'direct' && $lang !== 'ja' && TranslationService::isSupported($lang))
                ? '/' . $lang
                : '';
            return redirect($prefix . '/downloads#dl-' . urlencode($slug))
                ->with('error', $lang !== 'ja' && $lang !== 'direct'
                    ? 'Your download token has expired. Please click the download button again.'
                    : 'ダウンロードトークンの有効期限が切れました。お手数ですがもう一度ダウンロードボタンを押してください。');
        }

        if (!Storage::disk('local')->exists($dl->disk_path)) {
            abort(404, 'ファイルが見つかりません。');
        }

        if (!$this->isBotRequest($request)) {
            // Suppress duplicate count & notification within 5 minutes for the same session + file
            $dedupKey = 'yap.dl_dedup:' . sha1(session()->getId() . ':' . $dl->id);
            $isFirstInWindow = \Illuminate\Support\Facades\Cache::add($dedupKey, 1, now()->addMinutes(5));

            if ($isFirstInWindow) {
                $dl->increment('download_count');
                $dl->refresh();
                $ip = \App\Http\Middleware\SecurityGuardMiddleware::resolveClientIp($request);
                $dlLang = $this->resolveDownloadLang($request);
                $cfCountry = $request->header('CF-IPCountry');

                app()->terminating(function () use ($dl, $ip, $dlLang, $cfCountry) {
                    DiscordNotifier::notifyDownload($dl, $ip, $dlLang, $cfCountry);
                });
            }
        }

        return Storage::disk('local')->download($dl->disk_path, $dl->original_name, [
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'private, no-store, no-transform',
        ]);
    }
}
