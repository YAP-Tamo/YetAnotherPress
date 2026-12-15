<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\PageView;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Services\AdminLocale;
use App\Services\TranslationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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

    public function buildReport(string $range, bool $includeBots): array
    {
        $base = PageView::query();
        if ($range !== 'all') {
            $days = max(1, (int) $range);
            $startDate = now()->subDays($days - 1)->toDateString();
            $base->where('viewed_date', '>=', $startDate);
        }

        $botViews = (clone $base)->where('is_bot', true)->count();
        if (!$includeBots) {
            $base->where('is_bot', false);
        }

        $totalViews = (clone $base)->count();
        $uniqueVisitors = (clone $base)->distinct('visitor_hash')->count('visitor_hash');
        $totalDownloads = (int) Download::sum('download_count');

        $dailyRows = (clone $base)
            ->selectRaw('viewed_date, COUNT(*) as pv, COUNT(DISTINCT visitor_hash) as uv')
            ->groupBy('viewed_date')
            ->orderBy('viewed_date')
            ->get()
            ->keyBy(fn ($r) => substr((string) $r->viewed_date, 0, 10));

        $seriesDays = $range === 'all' ? 30 : min(90, max(1, (int) $range));
        $dailySeries = [];
        for ($i = $seriesDays - 1; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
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
