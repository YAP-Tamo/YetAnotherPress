<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Post;
use App\Models\ReservationService;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Models\ThemeConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ZipArchive;

class SitePackageService
{
    public const FORMAT_VERSION = '1.0';
    public const MAX_ZIP_ENTRIES = 500;
    public const MAX_UNCOMPRESSED_BYTES = 104857600; // 100 MB
    public const ALLOWED_IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /**
     * Strict whitelist of safe site_settings keys that may be exported/imported.
     * Secrets, API keys, webhooks, SMTP credentials, and Stripe secrets are NEVER included.
     */
    public const SAFE_SETTING_KEYS = [
        'site_title',
        'site_tagline',
        'site_mode',
        'corporate_config_json',
        'sample_notice_banner',
        'comments_enabled',
        'comments_auto_approve',
        'public_lang_switcher_mode',
        'public_enabled_langs',
    ];

    /**
     * Export selected site components into a .yap-pack.zip archive.
     *
     * @return array{path:string, filename:string, manifest:array}
     */
    public static function exportToZip(array $options): array
    {
        $packName = trim((string) ($options['pack_name'] ?? SiteSetting::getValue('site_title', 'YetAnotherPress Site')));
        $packDesc = trim((string) ($options['pack_description'] ?? ''));
        $includeTheme = (bool) ($options['include_theme'] ?? true);
        $includeSettings = (bool) ($options['include_settings'] ?? true);
        $includePosts = (bool) ($options['include_posts'] ?? false);
        $includeTranslations = (bool) ($options['include_translations'] ?? false);
        $includeReservations = (bool) ($options['include_reservations'] ?? false);
        $includeAssets = (bool) ($options['include_assets'] ?? true);

        $themePayload = null;
        if ($includeTheme) {
            $activeTheme = ThemeConfig::where('is_active', true)->latest('id')->first();
            $themePayload = [
                'name' => $activeTheme?->name ?? 'Exported Theme',
                'config_json' => $activeTheme?->config_json ?? ThemeConfig::defaultConfig(),
            ];
        }

        $settingsPayload = [];
        if ($includeSettings) {
            foreach (self::SAFE_SETTING_KEYS as $key) {
                $val = SiteSetting::getValue($key);
                if ($val !== null) {
                    $settingsPayload[$key] = $val;
                }
            }
        }

        $contentPayload = null;
        $postCount = 0;
        $pageCount = 0;
        $translationCount = 0;
        if ($includePosts) {
            $categories = Category::orderBy('sort_order')->get()->map(fn ($c) => [
                'slug' => $c->slug,
                'name' => $c->name,
                'description' => $c->description,
                'sort_order' => $c->sort_order,
            ])->values()->all();

            $tags = Tag::orderBy('id')->get()->map(fn ($t) => [
                'slug' => $t->slug,
                'name' => $t->name,
            ])->values()->all();

            $posts = Post::with(['category', 'tags'])->orderBy('id')->get()->map(function ($p) use (&$postCount, &$pageCount) {
                if ($p->type === 'page') {
                    $pageCount++;
                } else {
                    $postCount++;
                }
                return [
                    'type' => $p->type,
                    'source_lang' => $p->source_lang ?? 'ja',
                    'title' => $p->title,
                    'slug' => $p->slug,
                    'excerpt' => $p->excerpt,
                    'content_md' => $p->content_md,
                    'content_html' => $p->content_html,
                    'featured_image' => $p->featured_image,
                    'status' => $p->status,
                    'published_at' => $p->published_at?->toIso8601String(),
                    'meta_title' => $p->meta_title,
                    'meta_description' => $p->meta_description,
                    'allow_comments' => (bool) $p->allow_comments,
                    'disable_ads' => (bool) $p->disable_ads,
                    'is_pinned' => (bool) $p->is_pinned,
                    'category_slug' => $p->category?->slug,
                    'tag_slugs' => $p->tags->pluck('slug')->values()->all(),
                ];
            })->values()->all();

            $postTranslations = [];
            $siteTranslations = [];
            if ($includeTranslations) {
                if (DB::getSchemaBuilder()->hasTable('post_translations')) {
                    $slugById = Post::pluck('slug', 'id')->all();
                    foreach (DB::table('post_translations')->orderBy('id')->get() as $tr) {
                        $pslug = $slugById[$tr->post_id] ?? null;
                        if (!$pslug) {
                            continue;
                        }
                        $postTranslations[] = [
                            'post_slug' => $pslug,
                            'lang' => $tr->lang,
                            'title' => $tr->title,
                            'excerpt' => $tr->excerpt,
                            'content_md' => $tr->content_md,
                            'content_html' => $tr->content_html,
                            'meta_title' => $tr->meta_title ?? null,
                            'meta_description' => $tr->meta_description ?? null,
                        ];
                        $translationCount++;
                    }
                }
                if (DB::getSchemaBuilder()->hasTable('site_translations')) {
                    foreach (DB::table('site_translations')->orderBy('id')->get() as $st) {
                        $siteTranslations[] = [
                            'lang' => $st->lang,
                            'payload_json' => $st->payload_json ?? '{}',
                        ];
                    }
                }
            }

            $contentPayload = [
                'categories' => $categories,
                'tags' => $tags,
                'posts' => $posts,
                'post_translations' => $postTranslations,
                'site_translations' => $siteTranslations,
            ];
        }

        $reservationsPayload = [];
        if ($includeReservations && DB::getSchemaBuilder()->hasTable('reservation_services')) {
            $reservationsPayload = ReservationService::orderBy('id')->get()->map(fn ($r) => [
                'slug' => $r->slug,
                'title' => $r->title,
                'category' => $r->category,
                'description' => $r->description,
                'duration_minutes' => $r->duration_minutes,
                'capacity_per_slot' => $r->capacity_per_slot,
                'slot_times_json' => $r->slot_times_json,
                'closed_weekdays_json' => $r->closed_weekdays_json,
                'advance_days_max' => $r->advance_days_max,
                'retention_days' => $r->retention_days,
                'require_contact' => (bool) $r->require_contact,
                'auto_confirm' => (bool) $r->auto_confirm,
                'is_active' => (bool) $r->is_active,
            ])->values()->all();
        }

        // Collect local raster image assets referenced in exported JSON
        $assetFiles = []; // zip_entry => absolute_disk_path
        $assetMap = [];   // original_url => zip_entry
        if ($includeAssets) {
            $blob = json_encode([$themePayload, $settingsPayload, $contentPayload], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
            $candidates = self::extractLocalAssetUrls($blob);
            $idx = 1;
            foreach ($candidates as $origUrl) {
                $diskPath = self::resolveSafeLocalAssetPath($origUrl);
                if (!$diskPath || !is_file($diskPath)) {
                    continue;
                }
                $ext = strtolower(pathinfo($diskPath, PATHINFO_EXTENSION));
                if (!in_array($ext, self::ALLOWED_IMAGE_EXTS, true)) {
                    continue;
                }
                if (@getimagesize($diskPath) === false) {
                    continue;
                }
                $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($diskPath, PATHINFO_FILENAME));
                $baseName = trim((string) $baseName, '_') ?: 'img';
                $entry = sprintf('assets/%02d_%s.%s', $idx++, Str::limit($baseName, 40, ''), $ext);
                $assetMap[$origUrl] = $entry;
                $assetFiles[$entry] = $diskPath;
            }
        }

        $manifest = [
            'format_version' => self::FORMAT_VERSION,
            'yap_version' => config('app.version', '0.9.34-beta'),
            'pack_name' => $packName,
            'pack_description' => $packDesc,
            'exported_at' => now()->toIso8601String(),
            'includes' => [
                'theme' => $includeTheme,
                'settings' => $includeSettings,
                'posts' => $includePosts,
                'translations' => $includeTranslations,
                'reservations' => $includeReservations,
                'assets' => $includeAssets,
            ],
            'counts' => [
                'posts' => $postCount,
                'pages' => $pageCount,
                'categories' => $contentPayload ? count($contentPayload['categories']) : 0,
                'tags' => $contentPayload ? count($contentPayload['tags']) : 0,
                'translations' => $translationCount,
                'reservations' => count($reservationsPayload),
                'assets' => count($assetFiles),
            ],
            'asset_map' => $assetMap,
        ];

        $tmpDir = storage_path('app/private/yap_packages');
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }

        $slug = Str::slug($packName) ?: 'yap-site';
        $filename = $slug . '-' . now()->format('Ymd-His') . '.yap-pack.zip';
        $zipPath = $tmpDir . DIRECTORY_SEPARATOR . $filename;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('ZIPアーカイブの作成に失敗しました。');
        }

        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT;
        $zip->addFromString('manifest.json', json_encode($manifest, $flags));
        if ($themePayload !== null) {
            $zip->addFromString('theme.json', json_encode($themePayload, $flags));
        }
        if (!empty($settingsPayload)) {
            $zip->addFromString('settings.json', json_encode($settingsPayload, $flags));
        }
        if ($contentPayload !== null) {
            $zip->addFromString('content.json', json_encode($contentPayload, $flags));
        }
        if (!empty($reservationsPayload)) {
            $zip->addFromString('reservations.json', json_encode($reservationsPayload, $flags));
        }
        foreach ($assetFiles as $entry => $diskPath) {
            $zip->addFile($diskPath, $entry);
        }
        $zip->close();

        return [
            'path' => $zipPath,
            'filename' => $filename,
            'manifest' => $manifest,
        ];
    }

    /**
     * Validate a .yap-pack.zip archive strictly and return its parsed manifest for preview.
     */
    public static function inspectZip(string $zipPath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \InvalidArgumentException('有効な ZIP ファイルとして開けませんでした。');
        }

        try {
            $numFiles = $zip->numFiles;
            if ($numFiles < 1 || $numFiles > self::MAX_ZIP_ENTRIES) {
                throw new \InvalidArgumentException('ZIP内のファイル数が許容範囲外です（上限 ' . self::MAX_ZIP_ENTRIES . ' 件）。');
            }

            $totalUncompressed = 0;
            $allowedJson = ['manifest.json', 'theme.json', 'settings.json', 'content.json', 'reservations.json'];

            for ($i = 0; $i < $numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (!$stat) {
                    continue;
                }
                $name = (string) $stat['name'];
                // Zip Slip / path traversal guard
                if (
                    str_contains($name, '..') ||
                    str_starts_with($name, '/') ||
                    str_contains($name, '\\') ||
                    str_contains($name, "\0")
                ) {
                    throw new \InvalidArgumentException('不正なパスを含むZIPエントリが検出されました: ' . $name);
                }
                $totalUncompressed += (int) ($stat['size'] ?? 0);
                if ($totalUncompressed > self::MAX_UNCOMPRESSED_BYTES) {
                    throw new \InvalidArgumentException('展開後の合計サイズが上限（100MB）を超えています。');
                }
                if (str_ends_with($name, '/')) {
                    continue;
                }
                if (in_array($name, $allowedJson, true)) {
                    continue;
                }
                if (str_starts_with($name, 'assets/')) {
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    if (!in_array($ext, self::ALLOWED_IMAGE_EXTS, true)) {
                        throw new \InvalidArgumentException('許可されていないファイル形式が assets 内に含まれています: ' . $name);
                    }
                    continue;
                }
                throw new \InvalidArgumentException('想定外のファイルがZIP内に含まれています: ' . $name);
            }

            $manifestRaw = $zip->getFromName('manifest.json');
            if ($manifestRaw === false) {
                throw new \InvalidArgumentException('manifest.json が見つかりません。YetAnotherPress のパッケージZIPではありません。');
            }
            $manifest = json_decode($manifestRaw, true);
            if (!is_array($manifest) || empty($manifest['format_version'])) {
                throw new \InvalidArgumentException('manifest.json の形式が正しくありません。');
            }

            $themeRaw = $zip->getFromName('theme.json');
            $theme = $themeRaw !== false ? json_decode($themeRaw, true) : null;

            return [
                'manifest' => $manifest,
                'theme_name' => $theme['name'] ?? null,
                'has_theme' => $themeRaw !== false,
                'has_settings' => $zip->locateName('settings.json') !== false,
                'has_content' => $zip->locateName('content.json') !== false,
                'has_reservations' => $zip->locateName('reservations.json') !== false,
                'total_uncompressed_bytes' => $totalUncompressed,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Safely import a validated .yap-pack.zip archive.
     *
     * @param string $mode design_only | merge | replace_content
     */
    public static function importFromZip(string $zipPath, string $mode, int $userId): array
    {
        $info = self::inspectZip($zipPath);
        $manifest = $info['manifest'];

        if (!in_array($mode, ['design_only', 'merge', 'replace_content'], true)) {
            $mode = 'design_only';
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('ZIPファイルを開けませんでした。');
        }

        $stats = [
            'theme_applied' => false,
            'settings_updated' => 0,
            'assets_imported' => 0,
            'categories_imported' => 0,
            'posts_imported' => 0,
            'translations_imported' => 0,
            'reservations_imported' => 0,
        ];

        try {
            // 1. Extract & verify raster image assets into public/storage/imported/{packId}/
            $packId = now()->format('Ymd_His') . '_' . Str::lower(Str::random(6));
            $destDir = storage_path('app/public/imported/' . $packId);
            $urlRewriteMap = [];
            $assetMap = is_array($manifest['asset_map'] ?? null) ? $manifest['asset_map'] : [];

            foreach ($assetMap as $origUrl => $zipEntry) {
                $binary = $zip->getFromName((string) $zipEntry);
                if ($binary === false || strlen($binary) === 0) {
                    continue;
                }
                $ext = strtolower(pathinfo((string) $zipEntry, PATHINFO_EXTENSION));
                if (!in_array($ext, self::ALLOWED_IMAGE_EXTS, true)) {
                    continue;
                }
                $tmpFile = tempnam(sys_get_temp_dir(), 'yapimg_');
                file_put_contents($tmpFile, $binary);
                $imgInfo = @getimagesize($tmpFile);
                if ($imgInfo === false) {
                    @unlink($tmpFile);
                    continue;
                }
                if (!is_dir($destDir)) {
                    @mkdir($destDir, 0775, true);
                }
                $safeFile = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string) $zipEntry));
                $finalPath = $destDir . DIRECTORY_SEPARATOR . $safeFile;
                @rename($tmpFile, $finalPath);
                @chmod($finalPath, 0644);
                $urlRewriteMap[(string) $origUrl] = '/storage/imported/' . $packId . '/' . $safeFile;
                $stats['assets_imported']++;
            }

            $rewriteStr = function (?string $text) use ($urlRewriteMap): ?string {
                if ($text === null || $text === '' || empty($urlRewriteMap)) {
                    return $text;
                }
                return strtr($text, $urlRewriteMap);
            };

            // 2. Apply ThemeConfig (preserve previous themes for 1-click rollback in Visual Theme Studio)
            $themeRaw = $zip->getFromName('theme.json');
            if ($themeRaw !== false) {
                $themeRaw = $rewriteStr($themeRaw);
                $themeData = json_decode($themeRaw, true);
                if (is_array($themeData) && is_array($themeData['config_json'] ?? null)) {
                    ThemeConfig::query()->update(['is_active' => false]);
                    ThemeConfig::create([
                        'name' => '[Imported] ' . Str::limit((string) ($themeData['name'] ?? $manifest['pack_name'] ?? 'Template'), 80, ''),
                        'is_active' => true,
                        'config_json' => array_replace_recursive(ThemeConfig::defaultConfig(), $themeData['config_json']),
                        'created_by' => $userId,
                    ]);
                    $stats['theme_applied'] = true;
                }
            }

            // 3. Apply safe whitelisted site_settings
            $settingsRaw = $zip->getFromName('settings.json');
            if ($settingsRaw !== false) {
                $settingsRaw = $rewriteStr($settingsRaw);
                $settingsData = json_decode($settingsRaw, true);
                if (is_array($settingsData)) {
                    foreach (self::SAFE_SETTING_KEYS as $key) {
                        if (array_key_exists($key, $settingsData) && $settingsData[$key] !== null) {
                            SiteSetting::setValue($key, (string) $settingsData[$key]);
                            $stats['settings_updated']++;
                        }
                    }
                }
            }

            // 4. Apply Content & Reservations if mode !== design_only
            if ($mode !== 'design_only') {
                $contentRaw = $zip->getFromName('content.json');
                if ($contentRaw !== false) {
                    $contentRaw = $rewriteStr($contentRaw);
                    $contentData = json_decode($contentRaw, true);
                    if (is_array($contentData)) {
                        if ($mode === 'replace_content') {
                            Post::query()->delete();
                        }

                        $catMap = [];
                        foreach ((array) ($contentData['categories'] ?? []) as $c) {
                            $slug = (string) ($c['slug'] ?? '');
                            if ($slug === '') {
                                continue;
                            }
                            $cat = Category::firstOrCreate(
                                ['slug' => $slug],
                                [
                                    'name' => (string) ($c['name'] ?? $slug),
                                    'description' => (string) ($c['description'] ?? ''),
                                    'sort_order' => (int) ($c['sort_order'] ?? 0),
                                ]
                            );
                            $catMap[$slug] = $cat->id;
                            $stats['categories_imported']++;
                        }

                        $tagMap = [];
                        foreach ((array) ($contentData['tags'] ?? []) as $t) {
                            $slug = (string) ($t['slug'] ?? '');
                            if ($slug === '') {
                                continue;
                            }
                            $tag = Tag::firstOrCreate(['slug' => $slug], ['name' => (string) ($t['name'] ?? $slug)]);
                            $tagMap[$slug] = $tag->id;
                        }

                        $importedPostIdByOrigSlug = [];
                        foreach ((array) ($contentData['posts'] ?? []) as $p) {
                            $origSlug = (string) ($p['slug'] ?? Str::slug((string) ($p['title'] ?? 'post')));
                            $slug = $origSlug;
                            if ($mode === 'merge' && Post::where('slug', $slug)->exists()) {
                                $slug = $origSlug . '-imp-' . Str::lower(Str::random(4));
                            }
                            $md = (string) ($p['content_md'] ?? '');
                            $html = (string) ($p['content_html'] ?? '') ?: SafeMarkdown::toHtml($md);

                            $post = Post::create([
                                'user_id' => $userId,
                                'category_id' => $catMap[$p['category_slug'] ?? ''] ?? null,
                                'type' => in_array($p['type'] ?? 'post', ['post', 'page'], true) ? $p['type'] : 'post',
                                'source_lang' => (string) ($p['source_lang'] ?? 'ja'),
                                'title' => (string) ($p['title'] ?? 'Untitled'),
                                'slug' => $slug,
                                'excerpt' => $p['excerpt'] ?? null,
                                'content_md' => $md,
                                'content_html' => $html,
                                'featured_image' => $p['featured_image'] ?? null,
                                'status' => in_array($p['status'] ?? 'published', ['draft', 'pending', 'published', 'scheduled'], true) ? $p['status'] : 'published',
                                'published_at' => !empty($p['published_at']) ? \Carbon\Carbon::parse($p['published_at']) : now(),
                                'meta_title' => $p['meta_title'] ?? null,
                                'meta_description' => $p['meta_description'] ?? null,
                                'allow_comments' => (bool) ($p['allow_comments'] ?? false),
                                'disable_ads' => (bool) ($p['disable_ads'] ?? false),
                                'is_pinned' => (bool) ($p['is_pinned'] ?? false),
                            ]);

                            $syncTagIds = [];
                            foreach ((array) ($p['tag_slugs'] ?? []) as $ts) {
                                if (isset($tagMap[$ts])) {
                                    $syncTagIds[] = $tagMap[$ts];
                                }
                            }
                            if (!empty($syncTagIds)) {
                                $post->tags()->sync($syncTagIds);
                            }

                            $importedPostIdByOrigSlug[$origSlug] = $post->id;
                            $stats['posts_imported']++;
                        }

                        // Post translations
                        if (DB::getSchemaBuilder()->hasTable('post_translations')) {
                            foreach ((array) ($contentData['post_translations'] ?? []) as $tr) {
                                $postId = $importedPostIdByOrigSlug[$tr['post_slug'] ?? ''] ?? null;
                                if (!$postId || empty($tr['lang'])) {
                                    continue;
                                }
                                DB::table('post_translations')->updateOrInsert(
                                    ['post_id' => $postId, 'lang' => $tr['lang']],
                                    [
                                        'title' => (string) ($tr['title'] ?? ''),
                                        'excerpt' => $tr['excerpt'] ?? null,
                                        'content_md' => (string) ($tr['content_md'] ?? ''),
                                        'content_html' => (string) ($tr['content_html'] ?? ''),
                                        'meta_title' => $tr['meta_title'] ?? null,
                                        'meta_description' => $tr['meta_description'] ?? null,
                                        'updated_at' => now(),
                                        'created_at' => now(),
                                    ]
                                );
                                $stats['translations_imported']++;
                            }
                        }
                    }
                }

                // Reservation service definitions
                $resRaw = $zip->getFromName('reservations.json');
                if ($resRaw !== false && DB::getSchemaBuilder()->hasTable('reservation_services')) {
                    $resData = json_decode($resRaw, true);
                    if (is_array($resData)) {
                        if ($mode === 'replace_content') {
                            ReservationService::query()->delete();
                        }
                        foreach ($resData as $rv) {
                            $rSlug = (string) ($rv['slug'] ?? '');
                            if ($rSlug === '') {
                                continue;
                            }
                            if ($mode === 'merge' && ReservationService::where('slug', $rSlug)->exists()) {
                                continue;
                            }
                            ReservationService::create([
                                'user_id' => $userId,
                                'slug' => $rSlug,
                                'title' => (string) ($rv['title'] ?? $rSlug),
                                'category' => $rv['category'] ?? null,
                                'description' => $rv['description'] ?? null,
                                'duration_minutes' => (int) ($rv['duration_minutes'] ?? 30),
                                'capacity_per_slot' => (int) ($rv['capacity_per_slot'] ?? 1),
                                'slot_times_json' => is_array($rv['slot_times_json'] ?? null) ? $rv['slot_times_json'] : ['10:00', '14:00'],
                                'closed_weekdays_json' => is_array($rv['closed_weekdays_json'] ?? null) ? $rv['closed_weekdays_json'] : [0],
                                'advance_days_max' => (int) ($rv['advance_days_max'] ?? 60),
                                'retention_days' => (int) ($rv['retention_days'] ?? 14),
                                'require_contact' => (bool) ($rv['require_contact'] ?? true),
                                'auto_confirm' => (bool) ($rv['auto_confirm'] ?? true),
                                'notify_discord' => false,
                                'is_active' => (bool) ($rv['is_active'] ?? true),
                            ]);
                            $stats['reservations_imported']++;
                        }
                    }
                }
            }

            Cache::flush();

            SecurityLog::record('site_package_imported', 'info', [
                'pack_name' => $manifest['pack_name'] ?? '',
                'mode' => $mode,
                'stats' => $stats,
            ]);

            return $stats;
        } finally {
            $zip->close();
        }
    }

    /**
     * Find local asset URLs (/images/... or /storage/...) referenced inside serialized JSON.
     *
     * @return string[]
     */
    private static function extractLocalAssetUrls(string $jsonBlob): array
    {
        $urls = [];
        if (preg_match_all('#(/(?:images|storage)/[A-Za-z0-9_./-]+\.(?:jpg|jpeg|png|webp|gif))#i', $jsonBlob, $m)) {
            foreach ($m[1] as $u) {
                $urls[$u] = true;
            }
        }
        return array_keys($urls);
    }

    /**
     * Safely resolve a local /images/... or /storage/... URL to an absolute path inside public/ or storage/app/public/.
     */
    private static function resolveSafeLocalAssetPath(string $url): ?string
    {
        if (str_contains($url, '..') || str_contains($url, "\0")) {
            return null;
        }
        if (str_starts_with($url, '/storage/')) {
            $rel = ltrim(substr($url, strlen('/storage/')), '/');
            $base = realpath(storage_path('app/public'));
            $full = $base ? realpath($base . DIRECTORY_SEPARATOR . $rel) : false;
            return ($full && $base && str_starts_with($full, $base)) ? $full : null;
        }
        if (str_starts_with($url, '/images/')) {
            $rel = ltrim($url, '/');
            $base = realpath(public_path('images'));
            $full = $base ? realpath(public_path($rel)) : false;
            return ($full && $base && str_starts_with($full, $base)) ? $full : null;
        }
        return null;
    }
}
