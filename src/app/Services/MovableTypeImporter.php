<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\Tag;
use Carbon\Carbon;
use Illuminate\Support\Str;

class MovableTypeImporter
{
    /**
     * Parse Movable Type (.txt) export format (MT / Hatena Blog / Livedoor / FC2 / Seesaa).
     */
    private static function parseEntries(string $rawContent): array
    {
        // Auto-convert Shift_JIS / EUC-JP to UTF-8 if needed
        if (!mb_check_encoding($rawContent, 'UTF-8')) {
            $detected = mb_detect_encoding($rawContent, ['UTF-8', 'SJIS-win', 'EUC-JP', 'ISO-2022-JP'], true);
            if ($detected && $detected !== 'UTF-8') {
                $rawContent = mb_convert_encoding($rawContent, 'UTF-8', $detected);
            }
        }
        // Strip UTF-8 BOM
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent) ?? $rawContent;
        $rawContent = str_replace(["\r\n", "\r"], "\n", $rawContent);

        $blocks = preg_split('/^-{8}\s*$/m', $rawContent);
        $entries = [];

        foreach ((array) $blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            $sections = preg_split('/^-{5}\s*$/m', $block);
            if (empty($sections)) {
                continue;
            }

            $metaRaw = trim(array_shift($sections));
            $entry = [
                'title' => '',
                'basename' => '',
                'author' => '',
                'status' => 'Publish',
                'date' => '',
                'categories' => [],
                'tags' => [],
                'allow_comments' => true,
                'body' => '',
                'extended_body' => '',
                'excerpt' => '',
                'comments' => [],
            ];

            foreach (explode("\n", $metaRaw) as $line) {
                if (!str_contains($line, ':')) {
                    continue;
                }
                [$k, $v] = explode(':', $line, 2);
                $key = strtoupper(trim($k));
                $val = trim($v);

                match ($key) {
                    'TITLE' => $entry['title'] = $val,
                    'BASENAME' => $entry['basename'] = $val,
                    'AUTHOR' => $entry['author'] = $val,
                    'STATUS' => $entry['status'] = $val,
                    'DATE' => $entry['date'] = $val,
                    'ALLOW COMMENTS' => $entry['allow_comments'] = $val !== '0',
                    'PRIMARY CATEGORY', 'CATEGORY' => $val !== '' ? $entry['categories'][] = $val : null,
                    'TAGS' => $entry['tags'] = array_merge($entry['tags'], self::parseTags($val)),
                    default => null,
                };
            }

            foreach ($sections as $sec) {
                $sec = ltrim($sec, "\n");
                if (trim($sec) === '') {
                    continue;
                }
                if (preg_match('/^BODY:\s*\n?(.*)$/s', $sec, $m)) {
                    $entry['body'] = trim($m[1]);
                } elseif (preg_match('/^EXTENDED BODY:\s*\n?(.*)$/s', $sec, $m)) {
                    $entry['extended_body'] = trim($m[1]);
                } elseif (preg_match('/^EXCERPT:\s*\n?(.*)$/s', $sec, $m)) {
                    $entry['excerpt'] = trim($m[1]);
                } elseif (preg_match('/^COMMENT:\s*\n(.*)$/s', $sec, $m)) {
                    $c = self::parseComment($m[1]);
                    if ($c !== null) {
                        $entry['comments'][] = $c;
                    }
                }
            }

            if ($entry['title'] !== '' || $entry['body'] !== '') {
                $entry['categories'] = array_values(array_unique($entry['categories']));
                $entry['tags'] = array_values(array_unique($entry['tags']));
                $entries[] = $entry;
            }
        }

        if (empty($entries)) {
            throw new \InvalidArgumentException('Movable Type 形式の記事データが見つかりませんでした（-------- 区切りを確認してください）。');
        }

        return $entries;
    }

    private static function parseTags(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }
        // Handle quoted tags like "PC-6001",retro-pc or comma-separated
        preg_match_all('/"([^"]+)"|([^,]+)/', $raw, $matches);
        $tags = [];
        foreach ($matches[0] as $i => $_) {
            $t = trim($matches[1][$i] !== '' ? $matches[1][$i] : $matches[2][$i]);
            if ($t !== '') {
                $tags[] = $t;
            }
        }
        return $tags;
    }

    private static function parseComment(string $raw): ?array
    {
        $lines = explode("\n", trim($raw));
        $author = 'Guest';
        $email = null;
        $ip = null;
        $bodyLines = [];
        $inHeader = true;

        foreach ($lines as $line) {
            if ($inHeader && preg_match('/^(AUTHOR|EMAIL|IP|URL|DATE):\s*(.*)$/i', $line, $m)) {
                $k = strtoupper($m[1]);
                $v = trim($m[2]);
                if ($k === 'AUTHOR' && $v !== '') $author = $v;
                elseif ($k === 'EMAIL' && $v !== '') $email = $v;
                elseif ($k === 'IP' && $v !== '') $ip = $v;
            } else {
                $inHeader = false;
                $bodyLines[] = $line;
            }
        }

        $body = trim(strip_tags(implode("\n", $bodyLines)));
        if ($body === '') {
            return null;
        }

        return [
            'author' => $author,
            'email' => $email,
            'ip' => $ip,
            'body' => $body,
        ];
    }

    public static function analyze(string $rawContent): array
    {
        $entries = self::parseEntries($rawContent);
        $cats = [];
        $tags = [];
        $comments = 0;
        $duplicates = 0;
        $samples = [];

        foreach ($entries as $e) {
            foreach ($e['categories'] as $c) $cats[$c] = true;
            foreach ($e['tags'] as $t) $tags[$t] = true;
            $comments += count($e['comments']);

            $slug = Str::slug($e['basename'] ?: $e['title']);
            if ($slug !== '' && Post::where('slug', $slug)->exists()) {
                $duplicates++;
            }

            if (count($samples) < 3) {
                $fullHtml = $e['body'] . ($e['extended_body'] !== '' ? "\n\n" . $e['extended_body'] : '');
                $samples[] = [
                    'type' => 'post (MT)',
                    'title' => $e['title'] ?: '(無題)',
                    'slug' => $slug ?: '(自動生成)',
                    'status' => strtolower($e['status']),
                    'markdown_preview' => Str::limit(WordPressImporter::htmlToMarkdown($fullHtml), 240),
                ];
            }
        }

        return [
            'site_title' => 'Movable Type Export',
            'site_link' => '',
            'posts' => count($entries),
            'pages' => 0,
            'attachments' => 0,
            'categories' => count($cats),
            'tags' => count($tags),
            'comments' => $comments,
            'duplicate_slugs' => $duplicates,
            'samples' => $samples,
        ];
    }

    public static function import(string $rawContent, int $userId, array $options = []): array
    {
        $entries = self::parseEntries($rawContent);
        $duplicateMode = ($options['duplicate_mode'] ?? 'skip') === 'overwrite' ? 'overwrite' : 'skip';
        $importComments = (bool) ($options['import_comments'] ?? true);
        $downloadImages = (bool) ($options['download_images'] ?? false);
        $applyWatermark = (bool) ($options['apply_watermark'] ?? false);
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

        $downloadedCache = [];

        foreach ($entries as $idx => $e) {
            $title = $e['title'] ?: ('MT移行記事 #' . ($idx + 1));
            $slug = Str::slug($e['basename'] ?: $title);
            if ($slug === '') {
                $slug = 'mt-' . substr(md5($title . $e['date']), 0, 10);
            }

            $existing = Post::where('slug', $slug)->first();
            if ($existing && $duplicateMode === 'skip') {
                $report['skipped']++;
                continue;
            }

            $stLow = strtolower($e['status']);
            $status = match (true) {
                str_contains($stLow, 'publish') => 'published',
                str_contains($stLow, 'future') => 'scheduled',
                default => 'draft',
            };

            $publishedAt = null;
            if ($e['date'] !== '') {
                try {
                    $publishedAt = Carbon::parse($e['date']);
                } catch (\Throwable $_) {
                }
            }
            if ($status === 'published' && !$publishedAt) {
                $publishedAt = now();
            }

            $fullHtml = $e['body'] . ($e['extended_body'] !== '' ? "\n\n" . $e['extended_body'] : '');
            $md = WordPressImporter::htmlToMarkdown($fullHtml);

            if ($downloadImages && $md !== '') {
                $md = preg_replace_callback('/!\[([^\]]*)\]\((https?:\/\/[^)\s]+)\)/i', function ($m) use (&$downloadedCache, &$report, $userId, $applyWatermark) {
                    $oldUrl = $m[2];
                    if (!isset($downloadedCache[$oldUrl])) {
                        $newUrl = WordPressImporter::downloadAndStoreImage($oldUrl, $userId, $applyWatermark);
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

            $categoryId = null;
            if (!empty($e['categories'])) {
                $cName = $e['categories'][0];
                $cSlug = Str::slug($cName) ?: ('cat-' . substr(md5($cName), 0, 8));
                $cat = Category::firstOrCreate(['slug' => $cSlug], ['name' => mb_substr($cName, 0, 80), 'sort_order' => 20]);
                if ($cat->wasRecentlyCreated) $report['categories_created']++;
                $categoryId = $cat->id;
            }

            $tagIds = [];
            foreach ($e['tags'] as $tName) {
                $tSlug = Str::slug($tName) ?: ('tag-' . substr(md5($tName), 0, 8));
                $tg = Tag::firstOrCreate(['slug' => $tSlug], ['name' => mb_substr($tName, 0, 80)]);
                if ($tg->wasRecentlyCreated) $report['tags_created']++;
                $tagIds[] = $tg->id;
            }

            $payload = [
                'user_id' => $userId,
                'category_id' => $categoryId,
                'type' => 'post',
                'source_lang' => $sourceLang,
                'title' => mb_substr($title, 0, 250),
                'slug' => $slug,
                'excerpt' => $e['excerpt'] !== '' ? mb_substr(strip_tags($e['excerpt']), 0, 480) : null,
                'content_md' => $md !== '' ? $md : $title,
                'content_html' => SafeMarkdown::toHtml($md !== '' ? $md : $title),
                'status' => $status,
                'published_at' => $publishedAt,
                'allow_comments' => (bool) $e['allow_comments'],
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

            $report['posts_imported']++;

            if ($importComments) {
                foreach ($e['comments'] as $c) {
                    Comment::create([
                        'post_id' => $post->id,
                        'author_name' => mb_substr($c['author'], 0, 80),
                        'author_email' => $c['email'] ? mb_substr($c['email'], 0, 160) : null,
                        'body' => mb_substr($c['body'], 0, 2000),
                        'status' => 'approved',
                        'ip_address' => $c['ip'] ? mb_substr($c['ip'], 0, 45) : null,
                        'user_agent' => 'MovableType Import',
                    ]);
                    $report['comments_imported']++;
                }
            }
        }

        return $report;
    }
}
