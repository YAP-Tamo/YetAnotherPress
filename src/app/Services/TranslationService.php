<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Download;
use App\Models\Post;
use App\Models\PostTranslation;
use App\Models\SiteSetting;
use App\Models\SiteTranslation;
use App\Models\ThemeConfig;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TranslationService
{
    public const DEFAULT_LANG = 'ja';

    /**
     * Top 10 supported global languages.
     */
    public const LANGUAGES = [
        'ja' => ['code' => 'ja', 'native' => '日本語', 'english' => 'Japanese', 'flag' => '🇯🇵'],
        'en' => ['code' => 'en', 'native' => 'English', 'english' => 'English', 'flag' => '🇺🇸'],
        'zh' => ['code' => 'zh', 'native' => '中文 (简体)', 'english' => 'Simplified Chinese', 'flag' => '🇨🇳'],
        'zh-tw' => ['code' => 'zh-tw', 'native' => '繁體中文', 'english' => 'Traditional Chinese', 'flag' => '🇹🇼'],
        'ko' => ['code' => 'ko', 'native' => '한국어', 'english' => 'Korean', 'flag' => '🇰🇷'],
        'es' => ['code' => 'es', 'native' => 'Español', 'english' => 'Spanish', 'flag' => '🇪🇸'],
        'fr' => ['code' => 'fr', 'native' => 'Français', 'english' => 'French', 'flag' => '🇫🇷'],
        'de' => ['code' => 'de', 'native' => 'Deutsch', 'english' => 'German', 'flag' => '🇩🇪'],
        'pt' => ['code' => 'pt', 'native' => 'Português', 'english' => 'Portuguese', 'flag' => '🇧🇷'],
        'it' => ['code' => 'it', 'native' => 'Italiano', 'english' => 'Italian', 'flag' => '🇮🇹'],
        'ru' => ['code' => 'ru', 'native' => 'Русский', 'english' => 'Russian', 'flag' => '🇷🇺'],
    ];

    public static function defaultLang(): string
    {
        $loc = strtolower((string) config('app.locale', self::DEFAULT_LANG));
        return isset(self::LANGUAGES[$loc]) ? $loc : self::DEFAULT_LANG;
    }

    public static function supportedCodes(): array
    {
        return array_keys(self::LANGUAGES);
    }

    public static function isSupported(string $lang): bool
    {
        return isset(self::LANGUAGES[$lang]);
    }

    public static function langInfo(string $lang): array
    {
        return self::LANGUAGES[$lang] ?? self::LANGUAGES[self::defaultLang()];
    }

    public static function localizedPath(string $path, string $lang): string
    {
        $clean = '/' . ltrim($path, '/');
        if ($lang === self::defaultLang()) {
            return $clean;
        }
        return '/' . $lang . ($clean === '/' ? '' : $clean);
    }

    /**
     * Resolve languages that should be shown in the public language switcher, hreflang tags, and sitemap.
     *
     * Modes (site_settings key: public_lang_switcher_mode):
     * - auto (default): native/default language + languages with actual site/post translations (or explicitly checked auto-translate targets).
     *                   If only 1 language exists, the public switcher is automatically hidden.
     * - custom: native/default language + admin-selected languages (site_settings key: public_enabled_langs).
     * - hidden: native/default language only (hides the public language switcher completely).
     * - all: all 11 supported languages.
     */
    public static function publicLanguages(): array
    {
        $default = self::defaultLang();
        $mode = strtolower(trim((string) SiteSetting::getValue('public_lang_switcher_mode', 'auto')));

        if ($mode === 'hidden') {
            return [$default => self::LANGUAGES[$default]];
        }

        if ($mode === 'all') {
            return self::LANGUAGES;
        }

        if ($mode === 'custom') {
            $raw = json_decode((string) SiteSetting::getValue('public_enabled_langs', '[]'), true);
            $codes = is_array($raw) ? array_values(array_intersect($raw, self::supportedCodes())) : [];
            if (!in_array($default, $codes, true)) {
                array_unshift($codes, $default);
            }
            $result = [];
            foreach (self::LANGUAGES as $lc => $meta) {
                if (in_array($lc, $codes, true)) {
                    $result[$lc] = $meta;
                }
            }
            return $result ?: [$default => self::LANGUAGES[$default]];
        }

        // Default: 'auto' — native language + languages that have actual translations (or explicit auto-translate targets)
        $active = [$default => true];

        try {
            if (Schema::hasTable('site_translations')) {
                foreach (SiteTranslation::query()->distinct()->pluck('lang') as $lc) {
                    if (isset(self::LANGUAGES[$lc])) {
                        $active[$lc] = true;
                    }
                }
            }
            if (Schema::hasTable('post_translations')) {
                $postLangs = PostTranslation::query()
                    ->whereHas('post', fn ($q) => $q->where('status', 'published'))
                    ->distinct()
                    ->pluck('lang');
                foreach ($postLangs as $lc) {
                    if (isset(self::LANGUAGES[$lc])) {
                        $active[$lc] = true;
                    }
                }
            }
        } catch (\Throwable) {
            // Safe fallback if DB tables aren't migrated yet
        }

        if (SiteSetting::getValue('auto_translate_post_on_publish', '0') === '1') {
            $autoLangs = json_decode((string) SiteSetting::getValue('auto_translate_post_langs', '[]'), true);
            if (is_array($autoLangs)) {
                foreach ($autoLangs as $lc) {
                    if (isset(self::LANGUAGES[$lc])) {
                        $active[$lc] = true;
                    }
                }
            }
        }

        $result = [];
        foreach (self::LANGUAGES as $lc => $meta) {
            if (!empty($active[$lc])) {
                $result[$lc] = $meta;
            }
        }

        return $result ?: [$default => self::LANGUAGES[$default]];
    }

    /**
     * Resolve display timezone expected by readers of each supported language.
     * English and unknown locales use UTC.
     */
    public static function timezoneFor(?string $lang): string
    {
        return match (strtolower(trim((string) $lang))) {
            'ja' => 'Asia/Tokyo',
            'ko' => 'Asia/Seoul',
            'zh' => 'Asia/Shanghai',
            'zh-tw' => 'Asia/Taipei',
            'es' => 'Europe/Madrid',
            'fr' => 'Europe/Paris',
            'de' => 'Europe/Berlin',
            'pt' => 'America/Sao_Paulo',
            'it' => 'Europe/Rome',
            'ru' => 'Europe/Moscow',
            default => 'UTC',
        };
    }

    /**
     * Lightweight UI dictionary for 10 languages so navigation & labels adapt automatically.
     */
    public static function uiLabels(string $lang): array
    {
        $ja = [
            'home' => 'ホーム',
            'latest_posts' => '新着記事',
            'total_posts' => '件',
            'all' => 'すべて',
            'theme' => 'テーマ:',
            'read_more' => '続きを読む →',
            'search_placeholder' => 'キーワードで検索...',
            'categories' => 'カテゴリー',
            'recent_posts' => '最新の記事',
            'tags' => 'タグクラウド',
            'search' => 'ブログ内検索',
            'downloads' => 'ダウンロード',
            'profile' => 'プロフィール',
            'send_message' => '💬 メッセージを送る',
            'about_lab' => 'この研究所について →',
            'comments' => 'コメント',
            'no_comments' => 'まだコメントはありません。',
            'prev' => '前へ',
            'next' => '次へ',
            'original_notice' => '原文で表示中',
            'ai_translated_badge' => 'AI 翻訳版',
        ];

        $en = [
            'home' => 'Home',
            'latest_posts' => 'Latest Articles',
            'total_posts' => 'posts',
            'all' => 'All',
            'theme' => 'Topics:',
            'read_more' => 'Read more →',
            'search_placeholder' => 'Search articles...',
            'categories' => 'Categories',
            'recent_posts' => 'Recent Posts',
            'tags' => 'Tags',
            'search' => 'Search',
            'downloads' => 'Downloads',
            'profile' => 'Profile',
            'send_message' => '💬 Send a Message',
            'about_lab' => 'About Us →',
            'comments' => 'Comments',
            'no_comments' => 'No comments yet.',
            'prev' => 'Prev',
            'next' => 'Next',
            'original_notice' => 'Shown in original language',
            'ai_translated_badge' => 'AI Translated',
        ];

        $overrides = [
            'ja' => $ja,
            'en' => $en,
            'zh' => array_merge($en, ['home' => '首页', 'latest_posts' => '最新文章', 'all' => '全部', 'theme' => '主题:', 'read_more' => '阅读全文 →', 'categories' => '分类', 'recent_posts' => '最新文章', 'search' => '站内搜索', 'downloads' => '下载', 'profile' => '简介', 'comments' => '评论', 'ai_translated_badge' => 'AI 翻译']),
            'zh-tw' => array_merge($en, ['home' => '首頁', 'latest_posts' => '最新文章', 'all' => '全部', 'theme' => '主題:', 'read_more' => '閱讀全文 →', 'search_placeholder' => '搜尋文章...', 'categories' => '分類', 'recent_posts' => '最新文章', 'tags' => '標籤雲', 'search' => '站內搜尋', 'downloads' => '下載中心', 'profile' => '簡介', 'send_message' => '💬 傳送訊息', 'about_lab' => '關於我們 →', 'comments' => '留言', 'ai_translated_badge' => 'AI 翻譯']),
            'ko' => array_merge($en, ['home' => '홈', 'latest_posts' => '최신 글', 'all' => '전체', 'theme' => '테마:', 'read_more' => '더 보기 →', 'categories' => '카테고리', 'recent_posts' => '최근 글', 'search' => '검색', 'downloads' => '다운로드', 'profile' => '프로필', 'comments' => '댓글', 'ai_translated_badge' => 'AI 번역']),
            'es' => array_merge($en, ['home' => 'Inicio', 'latest_posts' => 'Artículos Recientes', 'all' => 'Todos', 'theme' => 'Temas:', 'read_more' => 'Leer más →', 'categories' => 'Categorías', 'recent_posts' => 'Recientes', 'search' => 'Buscar', 'downloads' => 'Descargas', 'profile' => 'Perfil', 'comments' => 'Comentarios', 'ai_translated_badge' => 'Traducido por IA']),
            'fr' => array_merge($en, ['home' => 'Accueil', 'latest_posts' => 'Articles Récents', 'all' => 'Tous', 'theme' => 'Thèmes:', 'read_more' => 'Lire la suite →', 'categories' => 'Catégories', 'recent_posts' => 'Récents', 'search' => 'Rechercher', 'downloads' => 'Téléchargements', 'profile' => 'Profil', 'comments' => 'Commentaires', 'ai_translated_badge' => 'Traduit par IA']),
            'de' => array_merge($en, ['home' => 'Startseite', 'latest_posts' => 'Neueste Artikel', 'all' => 'Alle', 'theme' => 'Themen:', 'read_more' => 'Weiterlesen →', 'categories' => 'Kategorien', 'recent_posts' => 'Neueste', 'search' => 'Suche', 'downloads' => 'Downloads', 'profile' => 'Profil', 'comments' => 'Kommentare', 'ai_translated_badge' => 'KI-übersetzt']),
            'pt' => array_merge($en, ['home' => 'Início', 'latest_posts' => 'Artigos Recentes', 'all' => 'Todos', 'theme' => 'Temas:', 'read_more' => 'Ler mais →', 'categories' => 'Categorias', 'recent_posts' => 'Recentes', 'search' => 'Pesquisar', 'downloads' => 'Downloads', 'profile' => 'Perfil', 'comments' => 'Comentários', 'ai_translated_badge' => 'Traduzido por IA']),
            'it' => array_merge($en, ['home' => 'Home', 'latest_posts' => 'Articoli Recenti', 'all' => 'Tutti', 'theme' => 'Temi:', 'read_more' => 'Leggi tutto →', 'categories' => 'Categorie', 'recent_posts' => 'Recenti', 'search' => 'Cerca', 'downloads' => 'Download', 'profile' => 'Profilo', 'comments' => 'Commenti', 'ai_translated_badge' => 'Tradotto da IA']),
            'ru' => array_merge($en, ['home' => 'Главная', 'latest_posts' => 'Новые статьи', 'all' => 'Все', 'theme' => 'Темы:', 'read_more' => 'Читать далее →', 'categories' => 'Категории', 'recent_posts' => 'Свежие', 'search' => 'Поиск', 'downloads' => 'Загрузки', 'profile' => 'Профиль', 'comments' => 'Комментарии', 'ai_translated_badge' => 'Переведено ИИ']),
        ];

        return $overrides[$lang] ?? $en;
    }

    /**
     * Translate a Post or Page into a target language using Gemini and store in post_translations.
     */
    public static function translatePost(Post $post, string $targetLang): array
    {
        if (!self::isSupported($targetLang)) {
            return ['ok' => false, 'message' => "Unsupported language: {$targetLang}"];
        }

        $sourceLang = $post->source_lang ?: self::DEFAULT_LANG;
        if ($targetLang === $sourceLang) {
            return ['ok' => true, 'skipped' => true, 'lang' => $targetLang, 'message' => '原文と同じ言語のためスキップしました。'];
        }

        $srcInfo = self::langInfo($sourceLang);
        $dstInfo = self::langInfo($targetLang);

        $prompt = <<<PROMPT
You are a professional multilingual editor and technical translator for modern websites, blogs, and CMS platforms.
Translate the following blog article from {$srcInfo['english']} ({$sourceLang}) into natural, fluent, engaging {$dstInfo['english']} ({$dstInfo['native']}).

CRITICAL RULES:
- Preserve ALL Markdown formatting (headings, lists, tables, links, bold, blockquotes).
- Preserve ALL code blocks (```...```) and inline code (`...`) accurately; only translate comments inside code if appropriate.
- NEVER alter URLs in image tags `![...](/storage/...)` or download links `(/downloads/...)`.
- Keep brand and product names accurate (e.g., YetAnotherPress, YAP, Laravel, Docker, Gemini, Nano Banana, Stripe, Cloudflare, Nginx, Caddy, MariaDB, WordPress, MovableType, GitHub, Discord).

Output ONLY in this exact delimiter format (no extra commentary before or after):
<<<TITLE>>>
Translated article title on a single line
<<<EXCERPT>>>
Translated short excerpt (around 100-140 chars)
<<<META_DESCRIPTION>>>
Translated SEO meta description
<<<CONTENT_MD>>>
Full translated Markdown body (preserving all code fences, tables, links, and headings verbatim)
<<<END>>>

---
[TITLE]
{$post->title}

[EXCERPT]
{$post->excerpt}

[CONTENT_MD]
{$post->content_md}
PROMPT;

        $res = GeminiService::generateText($prompt, false, 'translate_' . $targetLang);
        if (!$res['ok']) {
            return $res;
        }

        $raw = trim((string) $res['text']);
        $title = '';
        $excerpt = null;
        $metaDesc = null;
        $trMd = '';

        if (preg_match('/<<<TITLE>>>\s*(.*?)\s*<<<EXCERPT>>>\s*(.*?)\s*<<<META_DESCRIPTION>>>\s*(.*?)\s*<<<CONTENT_MD>>>\s*(.*?)(?:\s*<<<END>>>|$)/s', $raw, $m)) {
            $title = trim($m[1]);
            $excerpt = trim($m[2]);
            $metaDesc = trim($m[3]);
            $trMd = trim($m[4]);
        } else {
            // Fallback: try JSON if model returned JSON anyway
            $cleaned = preg_replace('/^\s*```(?:json)?\s*\n?/i', '', $raw);
            $cleaned = preg_replace('/\n?```\s*$/', '', $cleaned);
            $decoded = json_decode(trim($cleaned), true);
            if (is_array($decoded) && !empty($decoded['title']) && !empty($decoded['content_md'])) {
                $title = trim((string) $decoded['title']);
                $excerpt = isset($decoded['excerpt']) ? trim((string) $decoded['excerpt']) : null;
                $metaDesc = isset($decoded['meta_description']) ? trim((string) $decoded['meta_description']) : null;
                $trMd = trim((string) $decoded['content_md']);
            }
        }

        if ($title === '' || $trMd === '') {
            return [
                'ok' => false,
                'lang' => $targetLang,
                'message' => "{$dstInfo['native']} への翻訳解析に失敗しました。",
            ];
        }

        $trHtml = SafeMarkdown::toHtml($trMd);
        $sourceHash = hash('sha256', $post->title . "\n" . $post->content_md);

        $translation = PostTranslation::updateOrCreate(
            ['post_id' => $post->id, 'lang' => $targetLang],
            [
                'title' => Str::limit($title, 250, ''),
                'excerpt' => $excerpt !== null && $excerpt !== '' ? Str::limit($excerpt, 480, '') : null,
                'content_md' => $trMd,
                'content_html' => $trHtml,
                'meta_title' => Str::limit($title, 250, ''),
                'meta_description' => $metaDesc !== null && $metaDesc !== '' ? Str::limit($metaDesc, 480, '') : null,
                'translated_by' => 'gemini',
                'source_hash' => $sourceHash,
            ]
        );

        return [
            'ok' => true,
            'lang' => $targetLang,
            'lang_native' => $dstInfo['native'],
            'translation_id' => $translation->id,
            'title' => $translation->title,
            'public_url' => url(self::localizedPath(($post->type === 'page' ? '/page/' : '/post/') . $post->slug, $targetLang)),
            'usage' => $res['usage'] ?? null,
            'monthly' => GeminiService::monthlyUsageSummary(),
        ];
    }

    /**
     * Collect all translatable site-wide UI, theme, profile, category, and download texts.
     */
    public static function collectSitePayload(): array
    {
        $theme = ThemeConfig::activeConfig();
        $categories = [];
        foreach (Category::orderBy('sort_order')->get() as $cat) {
            $categories[$cat->slug] = [
                'name' => $cat->name,
                'description' => (string) ($cat->description ?? ''),
            ];
        }

        $downloads = [];
        foreach (Download::where('is_published', true)->get() as $dl) {
            $downloads[$dl->slug] = [
                'title' => $dl->title,
                'description' => (string) ($dl->description ?? ''),
            ];
        }

        $tags = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('tags')) {
            foreach (\App\Models\Tag::orderBy('id')->get() as $tg) {
                $tags[$tg->slug] = $tg->name;
            }
        }

        $menuLabels = [];
        foreach ($theme['menu'] ?? [] as $item) {
            $u = (string) ($item['url'] ?? '/');
            $menuLabels[$u] = (string) ($item['label'] ?? '');
        }

        $profile = $theme['profile'] ?? [];
        $hero = $theme['hero'] ?? [];

        return [
            'site_title' => (string) SiteSetting::getValue('site_title', 'YetAnotherPress'),
            'site_tagline' => (string) SiteSetting::getValue('site_tagline', ''),
            'footer_text' => (string) ($theme['footer_text'] ?? ''),
            'profile' => [
                'role' => (string) ($profile['role'] ?? ''),
                'bio' => (string) ($profile['bio'] ?? ''),
                'tags' => array_values((array) ($profile['tags'] ?? [])),
                'link_label' => (string) ($profile['link_label'] ?? ''),
            ],
            'hero' => [
                'title' => (string) ($hero['title'] ?? ''),
                'subtitle' => (string) ($hero['subtitle'] ?? ''),
                'cta_label' => (string) ($hero['cta_label'] ?? ''),
            ],
            'menu' => $menuLabels,
            'categories' => $categories,
            'tags' => $tags,
            'downloads' => $downloads,
            'corporate' => [
                'hero_title' => (string) (CorporateService::settings()['hero_title'] ?? ''),
                'hero_subtitle' => (string) (CorporateService::settings()['hero_subtitle'] ?? ''),
                'hero_cta_label' => (string) (CorporateService::settings()['hero_cta_label'] ?? ''),
                'services' => array_map(fn ($s) => ['title' => (string) ($s['title'] ?? ''), 'desc' => (string) ($s['desc'] ?? '')], CorporateService::settings()['services'] ?? []),
            ],
        ];
    }

    public static function sitePayloadHash(?array $payload = null): string
    {
        $payload = $payload ?? self::collectSitePayload();
        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Translate the entire site chrome (title, tagline, menu, profile, categories, downloads) into a target language.
     */
    public static function translateSite(string $targetLang): array
    {
        if (!self::isSupported($targetLang) || $targetLang === self::DEFAULT_LANG) {
            return ['ok' => false, 'message' => 'Invalid target language for site translation.'];
        }

        $sourcePayload = self::collectSitePayload();
        $sourceHash = self::sitePayloadHash($sourcePayload);
        $dstInfo = self::langInfo($targetLang);
        $jsonIn = json_encode($sourcePayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $prompt = <<<PROMPT
You are a professional localization expert for a Japanese retro-computer blog.
Translate all Japanese text values inside the following JSON into natural, fluent {$dstInfo['english']} ({$dstInfo['native']}).

CRITICAL RULES:
- Preserve the EXACT JSON structure and ALL object keys (including URL keys in "menu", slug keys in "categories" and "downloads").
- Keep brand names, product names, and technical terms accurate (e.g., "YetAnotherPress").
- Keep menu labels and category names concise so they fit cleanly in a website navigation bar.
- Return ONLY strict valid JSON (no markdown code fences or commentary).

{$jsonIn}
PROMPT;

        $res = GeminiService::generateText($prompt, true, 'translate_site_' . $targetLang);
        if (!$res['ok']) {
            return $res;
        }

        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($res['text']));
        $decoded = json_decode(trim($cleaned), true);
        if (!is_array($decoded) || empty($decoded['site_title'])) {
            return ['ok' => false, 'lang' => $targetLang, 'message' => "{$dstInfo['native']} のサイト翻訳 JSON 解析に失敗しました。"];
        }

        SiteTranslation::updateOrCreate(
            ['lang' => $targetLang],
            [
                'payload_json' => $decoded,
                'source_hash' => $sourceHash,
            ]
        );
        SiteTranslation::clearCache($targetLang);

        return [
            'ok' => true,
            'lang' => $targetLang,
            'lang_native' => $dstInfo['native'],
            'public_url' => url('/' . $targetLang),
            'usage' => $res['usage'] ?? null,
            'monthly' => GeminiService::monthlyUsageSummary(),
        ];
    }

    /**
     * When auto-sync is enabled, refresh already-translated site languages in the background after theme/category changes.
     */
    public static function triggerAutoSyncIfEnabled(): void
    {
        if (SiteSetting::getValue('auto_translate_site_on_change', '0') !== '1') {
            return;
        }
        if (!GeminiService::hasApiKey() || !Schema::hasTable('site_translations')) {
            return;
        }

        $currentHash = self::sitePayloadHash();
        $staleLangs = SiteTranslation::where(function ($q) use ($currentHash) {
            $q->whereNull('source_hash')->orWhere('source_hash', '!=', $currentHash);
        })->pluck('lang')->all();

        if (empty($staleLangs)) {
            return;
        }

        app()->terminating(function () use ($staleLangs) {
            @ignore_user_abort(true);
            @set_time_limit(300);
            foreach ($staleLangs as $lang) {
                @set_time_limit(60);
                try {
                    self::translateSite($lang);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Auto-sync site translation failed for {$lang}: " . $e->getMessage());
                }
            }
        });
    }
}
