<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\RedirectRule;
use App\Models\Tag;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WordPressImporter
{
    /**
     * Parse WXR XML safely (XXE & external network entity loading disabled).
     */
    private static function parseXml(string $xmlContent): \SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $xml = simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($xml === false || !isset($xml->channel)) {
            $msg = !empty($errors) ? trim($errors[0]->message) : 'Invalid WordPress WXR XML structure.';
            throw new \InvalidArgumentException('WordPress XML の解析に失敗しました: ' . $msg);
        }

        return $xml;
    }

    /**
     * Dry-run analysis of WXR file without writing to DB.
     */
    public static function analyze(string $xmlContent): array
    {
        $xml = self::parseXml($xmlContent);
        $channel = $xml->channel;
        $ns = $xml->getNamespaces(true);
        $wpNs = $ns['wp'] ?? 'http://wordpress.org/export/1.2/';
        $contentNs = $ns['content'] ?? 'http://purl.org/rss/1.0/modules/content/';

        $stats = [
            'site_title' => trim((string) ($channel->title ?? '')),
            'site_link' => trim((string) ($channel->link ?? '')),
            'posts' => 0,
            'pages' => 0,
            'attachments' => 0,
            'categories' => 0,
            'tags' => 0,
            'comments' => 0,
            'duplicate_slugs' => 0,
            'samples' => [],
        ];

        $wpChannel = $channel->children($wpNs);
        $stats['categories'] = count($wpChannel->category ?? []);
        $stats['tags'] = count($wpChannel->tag ?? []);

        foreach ($channel->item ?? [] as $item) {
            $wp = $item->children($wpNs);
            $postType = (string) ($wp->post_type ?? '');
            $status = (string) ($wp->status ?? '');

            if ($postType === 'attachment') {
                $stats['attachments']++;
                continue;
            }
            if (!in_array($postType, ['post', 'page'], true)) {
                continue;
            }
            if (in_array($status, ['trash', 'auto-draft', 'inherit'], true)) {
                continue;
            }

            if ($postType === 'post') {
                $stats['posts']++;
            } else {
                $stats['pages']++;
            }

            $slug = urldecode(trim((string) ($wp->post_name ?? '')));
            if ($slug !== '' && Post::where('slug', $slug)->exists()) {
                $stats['duplicate_slugs']++;
            }

            foreach ($wp->comment ?? [] as $c) {
                $app = (string) ($c->comment_approved ?? '');
                if ($app !== 'spam' && $app !== 'trash') {
                    $stats['comments']++;
                }
            }

            if (count($stats['samples']) < 3) {
                $content = $item->children($contentNs);
                $rawHtml = (string) ($content->encoded ?? '');
                $stats['samples'][] = [
                    'type' => $postType,
                    'title' => trim((string) ($item->title ?? '(無題)')),
                    'slug' => $slug ?: '(自動生成)',
                    'status' => $status,
                    'markdown_preview' => Str::limit(self::htmlToMarkdown($rawHtml), 240),
                ];
            }
        }

        return $stats;
    }

    /**
     * Execute full WordPress WXR import.
     */
    public static function import(string $xmlContent, int $userId, array $options = []): array
    {
        $xml = self::parseXml($xmlContent);
        $channel = $xml->channel;
        $ns = $xml->getNamespaces(true);
        $wpNs = $ns['wp'] ?? 'http://wordpress.org/export/1.2/';
        $contentNs = $ns['content'] ?? 'http://purl.org/rss/1.0/modules/content/';
        $excerptNs = $ns['excerpt'] ?? 'http://wordpress.org/export/1.2/excerpt/';

        $duplicateMode = ($options['duplicate_mode'] ?? 'skip') === 'overwrite' ? 'overwrite' : 'skip';
        $importComments = (bool) ($options['import_comments'] ?? true);
        $downloadImages = (bool) ($options['download_images'] ?? false);
        $applyWatermark = (bool) ($options['apply_watermark'] ?? false);
        $createRedirects = (bool) ($options['create_redirects'] ?? true);
        $rawLang = (string) ($options['source_lang'] ?? 'ja');
        $sourceLang = TranslationService::isSupported($rawLang) ? $rawLang : 'ja';

        $report = [
            'categories_created' => 0,
            'tags_created' => 0,
            'posts_imported' => 0,
            'pages_imported' => 0,
            'skipped' => 0,
            'comments_imported' => 0,
            'images_downloaded' => 0,
            'redirects_created' => 0,
            'warnings' => [],
        ];

        // 1. Import top-level Categories & Tags
        $wpChannel = $channel->children($wpNs);
        foreach ($wpChannel->category ?? [] as $wpCat) {
            $slug = Str::slug(urldecode((string) ($wpCat->category_nicename ?? '')));
            $name = trim((string) ($wpCat->cat_name ?? ''));
            if ($name === '') continue;
            if ($slug === '') $slug = 'cat-' . substr(md5($name), 0, 8);
            $cat = Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => mb_substr($name, 0, 80), 'description' => mb_substr(trim((string) ($wpCat->category_description ?? '')), 0, 255), 'sort_order' => 20]
            );
            if ($cat->wasRecentlyCreated) $report['categories_created']++;
        }

        foreach ($wpChannel->tag ?? [] as $wpTag) {
            $slug = Str::slug(urldecode((string) ($wpTag->tag_slug ?? '')));
            $name = trim((string) ($wpTag->tag_name ?? ''));
            if ($name === '') continue;
            if ($slug === '') $slug = 'tag-' . substr(md5($name), 0, 8);
            $tag = Tag::firstOrCreate(['slug' => $slug], ['name' => mb_substr($name, 0, 80)]);
            if ($tag->wasRecentlyCreated) $report['tags_created']++;
        }

        // 2. Index attachments (wp_post_id => attachment_url) for featured image mapping
        $attachmentMap = [];
        foreach ($channel->item ?? [] as $item) {
            $wp = $item->children($wpNs);
            if ((string) ($wp->post_type ?? '') === 'attachment') {
                $attId = (string) ($wp->post_id ?? '');
                $attUrl = trim((string) ($wp->attachment_url ?? $item->guid ?? ''));
                if ($attId !== '' && $attUrl !== '') {
                    $attachmentMap[$attId] = $attUrl;
                }
            }
        }

        $downloadedCache = []; // oldUrl => newLocalUrl

        // 3. Import Posts & Pages
        foreach ($channel->item ?? [] as $item) {
            $wp = $item->children($wpNs);
            $postType = (string) ($wp->post_type ?? '');
            $wpStatus = (string) ($wp->status ?? '');
            if (!in_array($postType, ['post', 'page'], true)) continue;
            if (in_array($wpStatus, ['trash', 'auto-draft', 'inherit'], true)) continue;

            $title = trim((string) ($item->title ?? '')) ?: '無題の記事';
            $wpId = (int) ($wp->post_id ?? 0);
            $rawSlug = urldecode(trim((string) ($wp->post_name ?? '')));
            $slug = Str::slug($rawSlug ?: $title);
            if ($slug === '') {
                $slug = 'wp-' . ($wpId ?: substr(md5($title), 0, 8));
            }

            $existing = Post::where('slug', $slug)->first();
            if ($existing && $duplicateMode === 'skip') {
                $report['skipped']++;
                continue;
            }

            $status = match ($wpStatus) {
                'publish' => 'published',
                'future' => 'scheduled',
                default => 'draft',
            };

            $pubDateStr = trim((string) ($wp->post_date ?? ''));
            $publishedAt = null;
            if ($pubDateStr !== '' && !str_starts_with($pubDateStr, '0000-')) {
                try {
                    $publishedAt = \Carbon\Carbon::parse($pubDateStr);
                } catch (\Throwable $_) {
                }
            }
            if ($status === 'published' && !$publishedAt) {
                $publishedAt = now();
            }

            // Convert HTML/Gutenberg to YAP Markdown
            $rawHtml = (string) ($item->children($contentNs)->encoded ?? '');
            $rawExcerpt = trim(strip_tags((string) ($item->children($excerptNs)->encoded ?? '')));
            $md = self::htmlToMarkdown($rawHtml);

            // Optional: download inline images and rewrite URLs
            if ($downloadImages && $md !== '') {
                $md = preg_replace_callback('/!\[([^\]]*)\]\((https?:\/\/[^)\s]+)\)/i', function ($m) use (&$downloadedCache, &$report, $userId, $applyWatermark) {
                    $oldUrl = $m[2];
                    if (!isset($downloadedCache[$oldUrl])) {
                        $newUrl = self::downloadAndStoreImage($oldUrl, $userId, $applyWatermark);
                        if ($newUrl) {
                            $downloadedCache[$oldUrl] = $newUrl;
                            $report['images_downloaded']++;
                        } else {
                            $downloadedCache[$oldUrl] = $oldUrl;
                        }
                    }
                    return '![' . $m[1] . '](' . $downloadedCache[$oldUrl] . ')';
                }, $md) ?? $md;
            }

            // Featured image (_thumbnail_id)
            $featuredUrl = null;
            foreach ($wp->postmeta ?? [] as $pm) {
                if ((string) ($pm->meta_key ?? '') === '_thumbnail_id') {
                    $thumbId = (string) ($pm->meta_value ?? '');
                    if (isset($attachmentMap[$thumbId])) {
                        $origThumb = $attachmentMap[$thumbId];
                        if ($downloadImages) {
                            if (!isset($downloadedCache[$origThumb])) {
                                $newUrl = self::downloadAndStoreImage($origThumb, $userId, $applyWatermark);
                                if ($newUrl) {
                                    $downloadedCache[$origThumb] = $newUrl;
                                    $report['images_downloaded']++;
                                } else {
                                    $downloadedCache[$origThumb] = $origThumb;
                                }
                            }
                            $featuredUrl = $downloadedCache[$origThumb];
                        } else {
                            $featuredUrl = $origThumb;
                        }
                    }
                    break;
                }
            }

            // Categories & Tags from item
            $categoryId = null;
            $tagIds = [];
            foreach ($item->category ?? [] as $cNode) {
                $domain = (string) ($cNode['domain'] ?? '');
                $nicename = urldecode((string) ($cNode['nicename'] ?? ''));
                $label = trim((string) $cNode);
                if ($label === '') continue;

                if ($domain === 'category' && $categoryId === null && $postType === 'post') {
                    $cSlug = Str::slug($nicename ?: $label) ?: ('cat-' . substr(md5($label), 0, 8));
                    $cat = Category::firstOrCreate(['slug' => $cSlug], ['name' => mb_substr($label, 0, 80), 'sort_order' => 20]);
                    if ($cat->wasRecentlyCreated) $report['categories_created']++;
                    $categoryId = $cat->id;
                } elseif ($domain === 'post_tag') {
                    $tSlug = Str::slug($nicename ?: $label) ?: ('tag-' . substr(md5($label), 0, 8));
                    $tg = Tag::firstOrCreate(['slug' => $tSlug], ['name' => mb_substr($label, 0, 80)]);
                    if ($tg->wasRecentlyCreated) $report['tags_created']++;
                    $tagIds[] = $tg->id;
                }
            }

            $payload = [
                'user_id' => $userId,
                'category_id' => $postType === 'post' ? $categoryId : null,
                'type' => $postType,
                'source_lang' => $sourceLang,
                'title' => mb_substr($title, 0, 250),
                'slug' => $slug,
                'excerpt' => $rawExcerpt !== '' ? mb_substr($rawExcerpt, 0, 480) : null,
                'content_md' => $md !== '' ? $md : $title,
                'content_html' => SafeMarkdown::toHtml($md !== '' ? $md : $title),
                'featured_image' => $featuredUrl ? mb_substr($featuredUrl, 0, 250) : null,
                'status' => $status,
                'published_at' => $publishedAt,
                'allow_comments' => ((string) ($wp->comment_status ?? 'open')) !== 'closed',
            ];

            if ($existing) {
                $existing->update($payload);
                $post = $existing;
            } else {
                $post = Post::create($payload);
            }

            if (!empty($tagIds)) {
                $post->tags()->sync(array_unique($tagIds));
            }

            PostRevision::create([
                'post_id' => $post->id,
                'user_id' => $userId,
                'title' => $post->title,
                'content_md' => $post->content_md,
                'created_at' => now(),
            ]);

            if ($postType === 'post') {
                $report['posts_imported']++;
            } else {
                $report['pages_imported']++;
            }

            // 4. Import Comments
            if ($importComments) {
                foreach ($wp->comment ?? [] as $c) {
                    $app = (string) ($c->comment_approved ?? '');
                    if ($app === 'spam' || $app === 'trash') continue;
                    $body = trim(strip_tags((string) ($c->comment_content ?? '')));
                    if ($body === '') continue;

                    Comment::create([
                        'post_id' => $post->id,
                        'author_name' => mb_substr(trim((string) ($c->comment_author ?? 'Guest')) ?: 'Guest', 0, 80),
                        'author_email' => mb_substr(trim((string) ($c->comment_author_email ?? '')), 0, 160) ?: null,
                        'body' => mb_substr($body, 0, 2000),
                        'status' => $app === '1' ? 'approved' : 'pending',
                        'ip_address' => mb_substr(trim((string) ($c->comment_author_IP ?? '')), 0, 45) ?: null,
                        'user_agent' => 'WordPress Import',
                    ]);
                    $report['comments_imported']++;
                }
            }

            // 5. Register 301 Redirects from old WP URLs
            if ($createRedirects && $status === 'published') {
                $newTarget = ($postType === 'page' ? '/page/' : '/post/') . $post->slug;
                $oldLink = trim((string) ($item->link ?? ''));
                $oldPaths = [];
                if ($oldLink !== '') {
                    $parsedPath = parse_url($oldLink, PHP_URL_PATH);
                    if (is_string($parsedPath) && $parsedPath !== '' && $parsedPath !== '/' && $parsedPath !== $newTarget) {
                        $oldPaths[] = '/' . trim($parsedPath, '/');
                    }
                }
                if ($wpId > 0 && $postType === 'post') {
                    $oldPaths[] = '/?p=' . $wpId;
                }

                foreach (array_unique($oldPaths) as $srcPath) {
                    if (strlen($srcPath) <= 250 && !str_starts_with($srcPath, '/admin') && !str_starts_with($srcPath, '/api')) {
                        $rule = RedirectRule::firstOrCreate(
                            ['source_path' => $srcPath],
                            ['target_path' => $newTarget, 'status_code' => 301]
                        );
                        if ($rule->wasRecentlyCreated) $report['redirects_created']++;
                    }
                }
            }
        }

        RedirectRule::clearCache();

        return $report;
    }

    /**
     * Convert WordPress Gutenberg / HTML content into clean YAP Markdown (including GFM tables & video blocks).
     */
    public static function htmlToMarkdown(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        // Remove Gutenberg block comments
        $s = preg_replace('/<!--\s*\/?wp:[^>]*-->/s', '', $html) ?? $html;

        // Convert YouTube iframes into YAP ```video blocks
        $s = preg_replace_callback('/<iframe[^>]+src=["\']([^"\']*(?:youtube\.com|youtu\.be|youtube-nocookie\.com)[^"\']*)["\'][^>]*>.*?<\/iframe>/is', function ($m) {
            return "\n\n```video\n" . json_encode(['url' => $m[1], 'caption' => ''], JSON_UNESCAPED_SLASHES) . "\n```\n\n";
        }, $s) ?? $s;

        // Convert <pre><code> blocks first using placeholders
        $codePlaceholders = [];
        $s = preg_replace_callback('/<pre[^>]*>(?:<code[^>]*>)?(.*?)(?:<\/code>)?<\/pre>/is', function ($m) use (&$codePlaceholders) {
            $idx = count($codePlaceholders);
            $code = html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $codePlaceholders["%%CODEBLOCK_{$idx}%%"] = "\n\n```\n" . trim($code, "\r\n") . "\n```\n\n";
            return "%%CODEBLOCK_{$idx}%%";
        }, $s) ?? $s;

        // Convert HTML tables into GFM Markdown tables
        $s = preg_replace_callback('/<table[^>]*>(.*?)<\/table>/is', function ($m) {
            preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $m[1], $rows);
            if (empty($rows[1])) return '';
            $mdRows = [];
            foreach ($rows[1] as $rIdx => $rowHtml) {
                preg_match_all('/<t[hd][^>]*>(.*?)<\/t[hd]>/is', $rowHtml, $cells);
                $vals = array_map(fn ($c) => str_replace('|', '｜', trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($c), ENT_QUOTES | ENT_HTML5, 'UTF-8')))), $cells[1] ?? []);
                if (empty($vals)) continue;
                $mdRows[] = '| ' . implode(' | ', $vals) . ' |';
                if ($rIdx === 0) {
                    $mdRows[] = '| ' . implode(' | ', array_fill(0, count($vals), '---')) . ' |';
                }
            }
            return "\n\n" . implode("\n", $mdRows) . "\n\n";
        }, $s) ?? $s;

        // Headings h1-h6
        for ($lvl = 1; $lvl <= 6; $lvl++) {
            $hashes = str_repeat('#', $lvl);
            $s = preg_replace_callback("/<h{$lvl}[^>]*>(.*?)<\/h{$lvl}>/is", fn ($m) => "\n\n{$hashes} " . trim(strip_tags($m[1])) . "\n\n", $s) ?? $s;
        }

        // Images
        $s = preg_replace_callback('/<img[^>]+>/is', function ($m) {
            $tag = $m[0];
            $src = preg_match('/src=["\']([^"\']+)["\']/i', $tag, $sm) ? $sm[1] : '';
            $alt = preg_match('/alt=["\']([^"\']*)["\']/i', $tag, $am) ? $am[1] : '';
            if ($src === '') return '';
            return "\n\n![" . html_entity_decode($alt, ENT_QUOTES | ENT_HTML5, 'UTF-8') . "]({$src})\n\n";
        }, $s) ?? $s;

        // Links
        $s = preg_replace_callback('/<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', function ($m) {
            $label = trim(strip_tags($m[2]));
            return $label !== '' ? "[{$label}]({$m[1]})" : $m[1];
        }, $s) ?? $s;

        // Inline styles
        $s = preg_replace('/<(?:strong|b)\b[^>]*>(.*?)<\/(?:strong|b)>/is', '**$1**', $s) ?? $s;
        $s = preg_replace('/<(?:em|i)\b[^>]*>(.*?)<\/(?:em|i)>/is', '*$1*', $s) ?? $s;
        $s = preg_replace('/<code\b[^>]*>(.*?)<\/code>/is', '`$1`', $s) ?? $s;

        // Blockquotes, lists, hr, br, p
        $s = preg_replace_callback('/<blockquote[^>]*>(.*?)<\/blockquote>/is', function ($m) {
            $lines = preg_split('/\r?\n/', trim(strip_tags($m[1])));
            return "\n\n" . implode("\n", array_map(fn ($l) => '> ' . trim($l), $lines)) . "\n\n";
        }, $s) ?? $s;
        $s = preg_replace('/<li[^>]*>(.*?)<\/li>/is', "- $1\n", $s) ?? $s;
        $s = preg_replace('/<\/?(?:ul|ol|figure|figcaption|div|section|article|span|thead|tbody)[^>]*>/is', "\n", $s) ?? $s;
        $s = preg_replace('/<hr\s*\/?>/i', "\n\n---\n\n", $s) ?? $s;
        $s = preg_replace('/<br\s*\/?>/i', "\n", $s) ?? $s;
        $s = preg_replace('/<\/p>/i', "\n\n", $s) ?? $s;
        $s = preg_replace('/<p[^>]*>/i', '', $s) ?? $s;

        // Strip remaining tags & decode entities
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Restore code blocks
        foreach ($codePlaceholders as $k => $v) {
            $s = str_replace($k, $v, $s);
        }

        // Clean excess blank lines
        $s = preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\r"], "\n", $s)) ?? $s;

        return trim($s);
    }

    /**
     * Download external image with SSRF protection and save via ImagePipeline.
     */
    public static function downloadAndStoreImage(string $url, int $userId, bool $applyWatermark): ?string
    {
        $parts = parse_url($url);
        if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        // SSRF protection: resolve host and block private/reserved IPs
        $ips = @gethostbynamel($parts['host']);
        if (empty($ips)) {
            return null;
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }

        try {
            $res = Http::timeout(12)->withOptions(['allow_redirects' => ['max' => 3]])->get($url);
            if (!$res->successful()) {
                return null;
            }
            $bin = $res->body();
            if (strlen($bin) === 0 || strlen($bin) > 12 * 1024 * 1024) {
                return null;
            }

            $baseName = basename($parts['path'] ?? 'wp-image.jpg') ?: 'wp-image.jpg';
            $tmp = tempnam(sys_get_temp_dir(), 'yap_wpimg_');
            file_put_contents($tmp, $bin);
            $mime = (string) (@mime_content_type($tmp) ?: 'application/octet-stream');

            try {
                $uploaded = new UploadedFile($tmp, $baseName, $mime, null, true);
                $processed = ImagePipeline::processAndStore($uploaded, ['apply_watermark' => $applyWatermark]);
            } finally {
                @unlink($tmp);
            }

            $media = Media::create([
                'user_id' => $userId,
                'original_name' => mb_substr($baseName, 0, 250),
                'filename' => $processed['filename'],
                'disk_path' => $processed['disk_path'],
                'mime_type' => $processed['mime_type'],
                'size_bytes' => $processed['size_bytes'],
                'width' => $processed['width'],
                'height' => $processed['height'],
                'alt_text' => null,
                'exif_json' => $processed['exif_json'],
            ]);

            return $media->url;
        } catch (\Throwable $_) {
            return null;
        }
    }
}
