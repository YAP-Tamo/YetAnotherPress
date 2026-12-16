<?php

namespace App\Services;

class SafeMarkdown
{
    public static function toHtml(string $markdown): string
    {
        $markdown = str_replace(["\r\n", "\r"], "\n", trim($markdown));
        if ($markdown === '') {
            return '';
        }

        $lines = explode("\n", $markdown);
        $count = count($lines);
        $html = [];
        $inCode = false;
        $codeLang = '';
        $codeLines = [];
        $inUl = false;
        $inOl = false;
        $inQuote = false;
        $paragraph = [];

        $flushParagraph = function () use (&$paragraph, &$html) {
            if (!empty($paragraph)) {
                $joined = implode("<br>\n", array_map([self::class, 'inline'], $paragraph));
                $html[] = '<p>' . $joined . '</p>';
                $paragraph = [];
            }
        };

        $closeLists = function () use (&$inUl, &$inOl, &$inQuote, &$html) {
            if ($inUl) {
                $html[] = '</ul>';
                $inUl = false;
            }
            if ($inOl) {
                $html[] = '</ol>';
                $inOl = false;
            }
            if ($inQuote) {
                $html[] = '</blockquote>';
                $inQuote = false;
            }
        };

        for ($i = 0; $i < $count; $i++) {
            $line = $lines[$i];

            // Fenced code blocks (including special rich blocks: chart)
            if (preg_match('/^```([a-zA-Z0-9_\-]*)\s*$/', $line, $m)) {
                if (!$inCode) {
                    $flushParagraph();
                    $closeLists();
                    $inCode = true;
                    $codeLang = strtolower($m[1] ?? '');
                    $codeLines = [];
                } else {
                    $blockBody = implode("\n", $codeLines);
                    if ($codeLang === 'chart') {
                        $html[] = self::renderChartBlock($blockBody);
                    } elseif ($codeLang === 'video') {
                        $html[] = self::renderVideoBlock($blockBody);
                    } elseif ($codeLang === 'map') {
                        $html[] = self::renderMapBlock($blockBody);
                    } elseif ($codeLang === 'streetview') {
                        $html[] = self::renderStreetViewBlock($blockBody);
                    } elseif ($codeLang === '3d') {
                        $html[] = self::render3dBlock($blockBody);
                    } elseif ($codeLang === 'faq') {
                        $html[] = self::renderFaqBlock($blockBody);
                    } else {
                        $langAttr = $codeLang !== '' ? ' class="lang-' . htmlspecialchars($codeLang, ENT_QUOTES, 'UTF-8') . '"' : '';
                        $html[] = '<pre><code' . $langAttr . '>' . htmlspecialchars($blockBody, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
                    }
                    $inCode = false;
                    $codeLang = '';
                    $codeLines = [];
                }
                continue;
            }

            if ($inCode) {
                $codeLines[] = $line;
                continue;
            }

            $trimmed = trim($line);

            if ($trimmed === '') {
                $flushParagraph();
                $closeLists();
                continue;
            }

            // GFM Table detection: current line has pipes and next line is separator |---|---|
            if (
                str_contains($trimmed, '|') &&
                ($i + 1) < $count &&
                self::isTableSeparator($lines[$i + 1])
            ) {
                $flushParagraph();
                $closeLists();
                $headers = self::splitTableRow($line);
                $aligns = self::parseTableAligns($lines[$i + 1]);
                $i += 2;
                $rows = [];
                while ($i < $count && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
                    $rows[] = self::splitTableRow($lines[$i]);
                    $i++;
                }
                $i--; // compensate for loop increment
                $html[] = self::renderTable($headers, $aligns, $rows);
                continue;
            }

            // Horizontal rule
            if (preg_match('/^(---+|\*\*\*+|___+)$/', $trimmed)) {
                $flushParagraph();
                $closeLists();
                $html[] = '<hr>';
                continue;
            }

            // Headings
            if (preg_match('/^(#{1,6})\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeLists();
                $level = strlen($m[1]);
                $html[] = "<h{$level}>" . self::inline($m[2]) . "</h{$level}>";
                continue;
            }

            // Blockquote
            if (preg_match('/^>\s?(.*)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($inUl) { $html[] = '</ul>'; $inUl = false; }
                if ($inOl) { $html[] = '</ol>'; $inOl = false; }
                if (!$inQuote) {
                    $html[] = '<blockquote>';
                    $inQuote = true;
                }
                $html[] = '<p>' . self::inline($m[1]) . '</p>';
                continue;
            }

            // Unordered list
            if (preg_match('/^[-*+]\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($inOl) { $html[] = '</ol>'; $inOl = false; }
                if ($inQuote) { $html[] = '</blockquote>'; $inQuote = false; }
                if (!$inUl) {
                    $html[] = '<ul>';
                    $inUl = true;
                }
                $html[] = '<li>' . self::inline($m[1]) . '</li>';
                continue;
            }

            // Ordered list
            if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($inUl) { $html[] = '</ul>'; $inUl = false; }
                if ($inQuote) { $html[] = '</blockquote>'; $inQuote = false; }
                if (!$inOl) {
                    $html[] = '<ol>';
                    $inOl = true;
                }
                $html[] = '<li>' . self::inline($m[1]) . '</li>';
                continue;
            }

            $closeLists();
            $paragraph[] = $line;
        }

        if ($inCode) {
            $html[] = '<pre><code>' . htmlspecialchars(implode("\n", $codeLines), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }
        $flushParagraph();
        $closeLists();

        return implode("\n", $html);
    }

    private static function isTableSeparator(string $line): bool
    {
        $t = trim($line);
        if (!str_contains($t, '-') || !str_contains($t, '|')) {
            return false;
        }
        return (bool) preg_match('/^\|?[\s:\-]+(\|[\s:\-]+)+\|?$/', $t);
    }

    private static function splitTableRow(string $line): array
    {
        $t = trim($line);
        $t = preg_replace('/^\|/', '', $t);
        $t = preg_replace('/\|$/', '', $t);
        return array_map('trim', explode('|', $t));
    }

    private static function parseTableAligns(string $line): array
    {
        $cells = self::splitTableRow($line);
        return array_map(function ($c) {
            $l = str_starts_with($c, ':');
            $r = str_ends_with($c, ':');
            if ($l && $r) return 'center';
            if ($r) return 'right';
            return 'left';
        }, $cells);
    }

    private static function renderTable(array $headers, array $aligns, array $rows): string
    {
        $out = '<div class="yap-table-wrap"><table class="yap-table"><thead><tr>';
        foreach ($headers as $idx => $h) {
            $al = $aligns[$idx] ?? 'left';
            $out .= '<th style="text-align:' . $al . ';">' . self::inline($h) . '</th>';
        }
        $out .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $out .= '<tr>';
            foreach ($headers as $idx => $_) {
                $al = $aligns[$idx] ?? 'left';
                $cell = $row[$idx] ?? '';
                $out .= '<td style="text-align:' . $al . ';">' . self::inline($cell) . '</td>';
            }
            $out .= '</tr>';
        }
        $out .= '</tbody></table></div>';
        return $out;
    }

    private static function renderChartBlock(string $jsonRaw): string
    {
        $decoded = json_decode(trim($jsonRaw), true);
        if (!is_array($decoded) || empty($decoded['labels']) || !is_array($decoded['labels'])) {
            return '<pre><code class="lang-chart">' . htmlspecialchars($jsonRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }

        $type = in_array($decoded['type'] ?? 'bar', ['bar', 'line', 'pie', 'doughnut'], true) ? $decoded['type'] : 'bar';
        $title = mb_substr((string) ($decoded['title'] ?? ''), 0, 120);
        $unit = mb_substr((string) ($decoded['unit'] ?? ''), 0, 20);
        $labels = array_values(array_slice(array_map(fn ($v) => mb_substr((string) $v, 0, 40), $decoded['labels']), 0, 24));

        $datasets = [];
        foreach (array_slice((array) ($decoded['datasets'] ?? []), 0, 6) as $ds) {
            if (!is_array($ds)) continue;
            $datasets[] = [
                'label' => mb_substr((string) ($ds['label'] ?? 'Data'), 0, 40),
                'data' => array_values(array_slice(array_map(fn ($n) => is_numeric($n) ? (float) $n : 0.0, (array) ($ds['data'] ?? [])), 0, 24)),
            ];
        }
        if (empty($datasets)) {
            return '<pre><code class="lang-chart">' . htmlspecialchars($jsonRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }

        $safeSpec = [
            'type' => $type,
            'title' => $title,
            'unit' => $unit,
            'labels' => $labels,
            'datasets' => $datasets,
        ];
        $encoded = htmlspecialchars(json_encode($safeSpec, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
        $titleHtml = $title !== '' ? '<div class="yap-chart-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</div>' : '';

        return '<figure class="yap-chart-box" data-yap-chart="' . $encoded . '">'
             . $titleHtml
             . '<canvas class="yap-chart-canvas" width="680" height="340"></canvas>'
             . '<div class="yap-chart-legend"></div>'
             . '</figure>';
    }

    private static function renderVideoBlock(string $jsonRaw): string
    {
        $d = json_decode(trim($jsonRaw), true);
        if (!is_array($d) || empty($d['url'])) {
            return '<pre><code class="lang-video">' . htmlspecialchars($jsonRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }
        $url = trim((string) $d['url']);
        $caption = mb_substr(trim((string) ($d['caption'] ?? '')), 0, 180);
        $capHtml = $caption !== '' ? '<figcaption class="yap-embed-cap">' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</figcaption>' : '';

        // YouTube (watch, youtu.be, shorts, embed)
        if (preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_\-]{11})#', $url, $m)) {
            $embed = 'https://www.youtube-nocookie.com/embed/' . $m[1];
            return '<figure class="yap-embed-box"><div class="yap-embed-16x9"><iframe src="' . $embed . '" title="YouTube video" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>' . $capHtml . '</figure>';
        }

        // Niconico (sm/nm/so)
        if (preg_match('#nicovideo\.jp/watch/([a-z]{2}\d+)#i', $url, $m)) {
            $embed = 'https://embed.nicovideo.jp/watch/' . $m[1];
            return '<figure class="yap-embed-box"><div class="yap-embed-16x9"><iframe src="' . $embed . '" title="Niconico video" loading="lazy" allowfullscreen></iframe></div>' . $capHtml . '</figure>';
        }

        // Direct MP4 / WebM
        $safe = self::safeUrl($url);
        if ($safe !== null && preg_match('/\.(mp4|webm)(\?.*)?$/i', $url)) {
            return '<figure class="yap-embed-box"><video controls playsinline preload="metadata" style="width:100%;border-radius:8px;display:block;background:#000;"><source src="' . $safe . '"></video>' . $capHtml . '</figure>';
        }

        return '<pre><code class="lang-video">' . htmlspecialchars($jsonRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
    }

    private static function renderMapBlock(string $jsonRaw): string
    {
        $d = json_decode(trim($jsonRaw), true);
        if (!is_array($d)) {
            return '<pre><code class="lang-map">' . htmlspecialchars($jsonRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }
        $query = trim((string) ($d['query'] ?? ''));
        $lat = isset($d['lat']) && is_numeric($d['lat']) ? (float) $d['lat'] : null;
        $lng = isset($d['lng']) && is_numeric($d['lng']) ? (float) $d['lng'] : null;
        $zoom = max(3, min(20, (int) ($d['zoom'] ?? 15)));
        $caption = mb_substr(trim((string) ($d['caption'] ?? $query)), 0, 180);

        $qParam = $query !== '' ? $query : (($lat !== null && $lng !== null) ? "{$lat},{$lng}" : '');
        if ($qParam === '') {
            return '<pre><code class="lang-map">' . htmlspecialchars($jsonRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }

        $src = 'https://maps.google.com/maps?q=' . rawurlencode($qParam) . '&z=' . $zoom . '&output=embed';
        $capHtml = $caption !== '' ? '<figcaption class="yap-embed-cap">🗺️ ' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</figcaption>' : '';

        return '<figure class="yap-embed-box"><div class="yap-embed-16x9"><iframe src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" title="Map" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>' . $capHtml . '</figure>';
    }

    private static function renderStreetViewBlock(string $jsonRaw): string
    {
        $d = json_decode(trim($jsonRaw), true);
        if (!is_array($d)) {
            return '<pre><code class="lang-streetview">' . htmlspecialchars($jsonRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }
        $lat = isset($d['lat']) && is_numeric($d['lat']) ? (float) $d['lat'] : null;
        $lng = isset($d['lng']) && is_numeric($d['lng']) ? (float) $d['lng'] : null;
        $heading = isset($d['heading']) && is_numeric($d['heading']) ? (float) $d['heading'] : 0;
        $pitch = isset($d['pitch']) && is_numeric($d['pitch']) ? (float) $d['pitch'] : 0;
        $caption = mb_substr(trim((string) ($d['caption'] ?? '')), 0, 180);

        // Parse Google Maps Street View URL if supplied in "url"
        if (($lat === null || $lng === null) && !empty($d['url'])) {
            $u = (string) $d['url'];
            if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $u, $m)) {
                $lat = (float) $m[1];
                $lng = (float) $m[2];
            }
            if (preg_match('/,(\d+(?:\.\d+)?)h/', $u, $hm)) {
                $heading = (float) $hm[1];
            }
        }

        if ($lat === null || $lng === null) {
            return '<pre><code class="lang-streetview">' . htmlspecialchars($jsonRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }

        $src = sprintf(
            'https://maps.google.com/maps?layer=c&cbll=%.6f,%.6f&cbp=12,%.1f,0,0,%.1f&output=svembed',
            $lat,
            $lng,
            $heading,
            $pitch
        );
        $capHtml = $caption !== '' ? '<figcaption class="yap-embed-cap">🚶 ' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</figcaption>' : '';

        return '<figure class="yap-embed-box"><div class="yap-embed-16x9"><iframe src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" title="Street View" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe></div>' . $capHtml . '</figure>';
    }

    private static function render3dBlock(string $jsonRaw): string
    {
        $d = json_decode(trim($jsonRaw), true);
        if (!is_array($d) || empty($d['src'])) {
            return '<pre><code class="lang-3d">' . htmlspecialchars($jsonRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }
        $src = self::safeUrl((string) $d['src']);
        if ($src === null || !preg_match('/\.(glb|gltf)(\?.*)?$/i', (string) $d['src'])) {
            return '<pre><code class="lang-3d">' . htmlspecialchars($jsonRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }
        $caption = mb_substr(trim((string) ($d['caption'] ?? '3D モデル（ドラッグで360°回転・スクロールで拡大縮小）')), 0, 180);
        $autoRotate = !empty($d['auto_rotate']) ? ' auto-rotate' : '';

        return '<figure class="yap-embed-box yap-3d-box">'
             . '<model-viewer src="' . $src . '" alt="' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '" camera-controls' . $autoRotate . ' shadow-intensity="1" style="width:100%;height:400px;background:radial-gradient(circle,#eef9f2,#d5efe0);border-radius:8px;display:block;"></model-viewer>'
             . '<figcaption class="yap-embed-cap">🧊 ' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</figcaption>'
             . '</figure>';
    }

    private static function renderFaqBlock(string $raw): string
    {
        $items = [];
        $curQ = null;
        $curA = [];
        foreach (preg_split('/\r?\n/', trim($raw)) as $line) {
            $t = trim($line);
            if ($t === '') continue;
            if (preg_match('/^(?:\*\*)?(?:Q|P|F|В|問)\s*[:：](?:\*\*)?\s*(.+)$/iu', $t, $m)) {
                if ($curQ !== null) {
                    $items[] = ['q' => $curQ, 'a' => implode("\n", $curA)];
                }
                $curQ = trim($m[1]);
                $curA = [];
            } elseif (preg_match('/^(?:\*\*)?(?:A|R|О|答)\s*[:：](?:\*\*)?\s*(.*)$/iu', $t, $m)) {
                $curA[] = trim($m[1]);
            } elseif ($curQ !== null) {
                $curA[] = $t;
            }
        }
        if ($curQ !== null) {
            $items[] = ['q' => $curQ, 'a' => implode("\n", $curA)];
        }
        if (empty($items)) {
            return '<pre><code class="lang-faq">' . htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }

        $out = '<div class="yap-faq-list">';
        $ldEntities = [];
        foreach ($items as $it) {
            $qEsc = htmlspecialchars($it['q'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $aEsc = nl2br(htmlspecialchars($it['a'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
            $out .= '<details class="yap-faq-item"><summary><span class="yap-faq-q">Q</span> ' . $qEsc . '</summary><div class="yap-faq-a">' . $aEsc . '</div></details>';
            $ldEntities[] = [
                '@type' => 'Question',
                'name' => $it['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $it['a']],
            ];
        }
        $out .= '</div>';

        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $ldEntities,
        ];
        $out .= '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';

        return $out;
    }

    private static function inline(string $text): string
    {
        $escaped = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $escaped = preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped);

        $escaped = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($m) {
            $alt = $m[1];
            $url = self::safeUrl($m[2]);
            if ($url === null) {
                return $alt;
            }
            return '<img src="' . $url . '" alt="' . $alt . '" loading="lazy">';
        }, $escaped);

        $escaped = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
            $label = $m[1];
            $url = self::safeUrl($m[2]);
            if ($url === null) {
                return $label;
            }
            $ext = str_starts_with($url, 'http://') || str_starts_with($url, 'https://');
            $attrs = $ext ? ' target="_blank" rel="noopener noreferrer"' : '';
            return '<a href="' . $url . '"' . $attrs . '>' . $label . '</a>';
        }, $escaped);

        $escaped = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $escaped);
        $escaped = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $escaped);
        $escaped = preg_replace('/~~([^~]+)~~/', '<del>$1</del>', $escaped);

        return $escaped;
    }

    private static function safeUrl(string $raw): ?string
    {
        $url = html_entity_decode($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $url = trim($url);
        if (
            str_starts_with($url, 'https://') ||
            str_starts_with($url, 'http://') ||
            str_starts_with($url, '/') ||
            str_starts_with($url, '#')
        ) {
            return htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        return null;
    }
}
