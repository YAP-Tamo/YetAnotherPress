<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Inquiry;
use App\Models\PageView;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Services\AdminLocale;
use App\Services\GeminiService;
use App\Services\TranslationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $range = (string) $request->query('range', '30');
        if (!in_array($range, ['7', '30', '90', 'all'], true)) {
            $range = '30';
        }
        $includeBots = (bool) $request->boolean('bots', false);

        $data = $this->buildReport($range, $includeBots);

        return view('admin.analytics.index', array_merge($data, [
            'range' => $range,
            'includeBots' => $includeBots,
            'langsMeta' => TranslationService::LANGUAGES,
            'isEn' => AdminLocale::isEnglish(),
        ]));
    }

    public function report(Request $request): View
    {
        $range = (string) $request->query('range', '30');
        if (!in_array($range, ['7', '30', '90', 'all'], true)) {
            $range = '30';
        }
        $includeBots = (bool) $request->boolean('bots', false);
        $data = $this->buildReport($range, $includeBots);

        $tz = self::resolveDisplayTimezone();
        $nowLocal = now($tz);
        $since = $range === 'all' ? null : $nowLocal->copy()->subDays(max(1, (int) $range) - 1)->startOfDay()->utc();
        $newInquiries = Schema::hasTable('inquiries')
            ? Inquiry::when($since, fn ($q) => $q->where('created_at', '>=', $since))->count()
            : 0;
        $newPosts = Post::articles()->published()
            ->when($since, fn ($q) => $q->where('published_at', '>=', $since))
            ->count();

        $aiSummary = null;
        if ($request->boolean('ai_summary') && GeminiService::hasApiKey()) {
            $locale = AdminLocale::current();
            $langInfo = TranslationService::LANGUAGES[$locale] ?? ['english' => 'English', 'native' => 'English'];
            $topLangStr = collect($data['byLang'])->take(5)->map(fn ($l) => "{$l['lang']}: {$l['pv']} PV ({$l['pct']}%)")->implode(', ');
            $topPostStr = collect($data['topPosts'])->take(5)->map(fn ($p) => "{$p['title']} ({$p['pv']} PV)")->implode(' / ');
            $topRefStr = collect($data['topReferers'])->take(5)->map(fn ($r) => "{$r->host}: {$r->pv}")->implode(', ');
            $periodLabel = $range === 'all' ? 'All Time' : "Last {$range} days";

            $prompt = "You are a digital marketing analyst writing a concise executive report summary in {$langInfo['english']} ({$langInfo['native']}).\n"
                . "Based on the website analytics below ({$periodLabel}), write exactly 3 concise bullet points:\n"
                . "1. Overall traffic & global readership highlight\n"
                . "2. Top content & acquisition channel insight\n"
                . "3. One concrete recommendation for the next period\n\n"
                . "Metrics:\n"
                . "- Total PVs (human): {$data['totalViews']}\n"
                . "- Unique Visitors: {$data['uniqueVisitors']}\n"
                . "- Published Articles in period: {$newPosts}\n"
                . "- Inquiries/Leads in period: {$newInquiries}\n"
                . "- Total File Downloads: {$data['totalDownloads']}\n"
                . "- Languages: " . ($topLangStr ?: 'No data yet') . "\n"
                . "- Top Articles: " . ($topPostStr ?: 'No data yet') . "\n"
                . "- Referrers: " . ($topRefStr ?: 'No data yet') . "\n";

            $res = GeminiService::generateText($prompt, false, 'analytics_report');
            if (!empty($res['ok']) && !empty($res['text'])) {
                $aiSummary = trim((string) $res['text']);
            }
        }

        return view('admin.analytics.report', array_merge($data, [
            'range' => $range,
            'includeBots' => $includeBots,
            'langsMeta' => TranslationService::LANGUAGES,
            'siteName' => SiteSetting::getValue('site_name', 'YetAnotherPress'),
            'siteHost' => $request->getHost(),
            'newInquiries' => $newInquiries,
            'newPosts' => $newPosts,
            'hasApiKey' => GeminiService::hasApiKey(),
            'aiSummary' => $aiSummary,
            'generatedAt' => $nowLocal->format('Y-m-d H:i') . ' (' . $tz . ')',
        ]));
    }

    public function exportCsv(Request $request): Response
    {
        $range = (string) $request->query('range', '30');
        if (!in_array($range, ['7', '30', '90', 'all'], true)) {
            $range = '30';
        }
        $includeBots = (bool) $request->boolean('bots', false);
        $r = $this->buildReport($range, $includeBots);

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['Section', 'Key', 'Label', 'PV', 'UV', 'Share / Extra']);
        fputcsv($fh, ['SUMMARY', 'total_pv', 'Total Page Views', $r['totalViews'], $r['uniqueVisitors'], 'Bots filtered: ' . $r['botViews']]);
        fputcsv($fh, ['SUMMARY', 'downloads', 'Total Downloads', $r['totalDownloads'], '', '']);
        foreach ($r['byLang'] as $l) {
            fputcsv($fh, ['LANGUAGE', $l['lang'], $l['label'], $l['pv'], $l['uv'], $l['pct'] . '%']);
        }
        foreach ($r['dailySeries'] as $d) {
            fputcsv($fh, ['DAILY', $d['date'], $d['date'], $d['pv'], $d['uv'], '']);
        }
        foreach ($r['topPosts'] as $p) {
            $langBreak = collect($p['langs'])->map(fn ($cnt, $lg) => "{$lg}:{$cnt}")->implode(' ');
            fputcsv($fh, ['TOP_POST', $p['slug'], $p['title'], $p['pv'], $p['uv'], $langBreak]);
        }
        foreach ($r['topReferers'] as $ref) {
            fputcsv($fh, ['REFERER', $ref->host, $ref->host, $ref->pv, '', '']);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        $fname = 'yetanotherpress_analytics_' . $range . '_' . now()->format('Ymd') . '.csv';
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fname}\"",
        ]);
    }

    public function sendDigest(Request $request): RedirectResponse
    {
        $range = (string) $request->input('range', '7');
        if (!in_array($range, ['1', '7', '30', '90', 'all'], true)) {
            $range = '7';
        }
        $ok = self::dispatchDiscordDigest($range);

        return back()->with(
            $ok ? 'status' : 'error',
            $ok
                ? (AdminLocale::isEnglish() ? 'Analytics summary sent to Discord!' : __('アクセス解析サマリーをDiscordへ送信しました。'))
                : (AdminLocale::isEnglish() ? 'Discord Webhook URL is not configured or failed.' : __('Discord Webhook URLが未設定か、送信に失敗しました。'))
        );
    }

    public static function resolveDisplayTimezone(?string $locale = null): string
    {
        $loc = $locale ?? AdminLocale::current();
        return match ($loc) {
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

    public function buildReport(string $range, bool $includeBots): array
    {
        $tz = self::resolveDisplayTimezone();
        $nowLocal = now($tz);
        $tzOffset = $nowLocal->format('P'); // e.g. "+09:00"

        $base = PageView::query();
        if ($range !== 'all') {
            $days = max(1, (int) $range);
            $startUtc = $nowLocal->copy()->subDays($days - 1)->startOfDay()->utc();
            $base->where('created_at', '>=', $startUtc);
        }

        $botViews = (clone $base)->where('is_bot', true)->count();
        if (!$includeBots) {
            $base->where('is_bot', false);
        }

        $totalViews = (clone $base)->count();
        $uniqueVisitors = (clone $base)->distinct('visitor_hash')->count('visitor_hash');
        $totalDownloads = (int) Download::sum('download_count');

        $dailyRows = (clone $base)
            ->selectRaw("DATE(CONVERT_TZ(created_at, '+00:00', ?)) as local_date, COUNT(*) as pv, COUNT(DISTINCT visitor_hash) as uv", [$tzOffset])
            ->groupBy('local_date')
            ->orderBy('local_date')
            ->get()
            ->keyBy(fn ($r) => substr((string) $r->local_date, 0, 10));

        $seriesDays = $range === 'all' ? 30 : min(90, max(1, (int) $range));
        $dailySeries = [];
        for ($i = $seriesDays - 1; $i >= 0; $i--) {
            $d = $nowLocal->copy()->subDays($i)->toDateString();
            $row = $dailyRows->get($d);
            $dailySeries[] = [
                'date' => $d,
                'label' => substr($d, 5),
                'pv' => $row ? (int) $row->pv : 0,
                'uv' => $row ? (int) $row->uv : 0,
            ];
        }

        $langRows = (clone $base)
            ->selectRaw('lang, COUNT(*) as pv, COUNT(DISTINCT visitor_hash) as uv')
            ->groupBy('lang')
            ->orderByDesc('pv')
            ->get();

        $byLang = [];
        foreach ($langRows as $r) {
            $meta = TranslationService::LANGUAGES[$r->lang] ?? ['label' => strtoupper($r->lang), 'flag' => '🌐'];
            $byLang[] = [
                'lang' => $r->lang,
                'label' => $meta['label'] ?? $r->lang,
                'flag' => $meta['flag'] ?? '🌐',
                'pv' => (int) $r->pv,
                'uv' => (int) $r->uv,
                'pct' => $totalViews > 0 ? round(((int) $r->pv / $totalViews) * 100, 1) : 0.0,
            ];
        }

        $topPostIds = (clone $base)
            ->whereNotNull('post_id')
            ->selectRaw('post_id, COUNT(*) as pv, COUNT(DISTINCT visitor_hash) as uv')
            ->groupBy('post_id')
            ->orderByDesc('pv')
            ->limit(15)
            ->get();

        $postIds = $topPostIds->pluck('post_id')->all();
        $postsMap = Post::whereIn('id', $postIds)->get(['id', 'title', 'slug', 'type'])->keyBy('id');

        $postLangRows = !empty($postIds)
            ? (clone $base)
                ->whereIn('post_id', $postIds)
                ->selectRaw('post_id, lang, COUNT(*) as pv')
                ->groupBy('post_id', 'lang')
                ->orderByDesc('pv')
                ->get()
                ->groupBy('post_id')
            : collect();

        $topPosts = [];
        foreach ($topPostIds as $row) {
            $p = $postsMap->get($row->post_id);
            if (!$p) {
                continue;
            }
            $langBreak = [];
            foreach (($postLangRows->get($row->post_id) ?? []) as $lr) {
                $langBreak[$lr->lang] = (int) $lr->pv;
            }
            $topPosts[] = [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'type' => $p->type,
                'pv' => (int) $row->pv,
                'uv' => (int) $row->uv,
                'langs' => $langBreak,
            ];
        }

        $topReferers = (clone $base)
            ->selectRaw("COALESCE(referer_host, '(Direct)') as host, COUNT(*) as pv")
            ->groupBy(DB::raw("COALESCE(referer_host, '(Direct)')"))
            ->orderByDesc('pv')
            ->limit(10)
            ->get();

        $topPaths = (clone $base)
            ->selectRaw('path, lang, COUNT(*) as pv')
            ->groupBy('path', 'lang')
            ->orderByDesc('pv')
            ->limit(12)
            ->get();

        return [
            'totalViews' => $totalViews,
            'uniqueVisitors' => $uniqueVisitors,
            'botViews' => $botViews,
            'totalDownloads' => $totalDownloads,
            'dailySeries' => $dailySeries,
            'byLang' => $byLang,
            'topPosts' => $topPosts,
            'topReferers' => $topReferers,
            'topPaths' => $topPaths,
            'displayTz' => $tz,
            'displayTzOffset' => $tzOffset,
        ];
    }

    public static function dispatchDiscordDigest(string $range = '1'): bool
    {
        $webhook = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
        if ($webhook === '') {
            return false;
        }
        $ctrl = app(self::class);
        $r = $ctrl->buildReport($range, false);
        $label = $range === 'all' ? __('全期間') : ($range === '1' ? __('過去24時間') : "過去{$range}日間");

        $langLines = [];
        foreach (array_slice($r['byLang'], 0, 6) as $l) {
            $langLines[] = "{$l['flag']} **{$l['lang']}**: {$l['pv']} PV ({$l['pct']}%)";
        }
        $postLines = [];
        foreach (array_slice($r['topPosts'], 0, 5) as $idx => $p) {
            $n = $idx + 1;
            $postLines[] = "{$n}. {$p['title']} — **{$p['pv']} PV**";
        }

        $siteName = SiteSetting::getValue('site_name', 'YetAnotherPress');
        $payload = [
            'embeds' => [[
                'title' => "📊 {$siteName} アクセス解析サマリー（{$label}）",
                'color' => 0x0F766E,
                'fields' => [
                    ['name' => __('合計PV（Bot除外）'), 'value' => number_format($r['totalViews']) . ' PV', 'inline' => true],
                    ['name' => __('ユニーク訪問者'), 'value' => number_format($r['uniqueVisitors']) . ' UV', 'inline' => true],
                    ['name' => __('累計ダウンロード'), 'value' => number_format($r['totalDownloads']) . ' DL', 'inline' => true],
                    ['name' => __('言語別トップ'), 'value' => $langLines ? implode("\n", $langLines) : __('データなし'), 'inline' => false],
                    ['name' => __('人気記事トップ5'), 'value' => $postLines ? implode("\n", $postLines) : __('データなし'), 'inline' => false],
                ],
                'timestamp' => now()->toIso8601String(),
            ]],
        ];

        try {
            $resp = Http::timeout(10)->post($webhook, $payload);
            return $resp->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
