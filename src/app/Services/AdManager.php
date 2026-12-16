<?php

namespace App\Services;

use App\Models\AdUnit;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class AdManager
{
    public static function settings(): array
    {
        return [
            'enabled' => SiteSetting::getValue('ads_enabled', '0') === '1',
            'adsense_client_id' => trim((string) SiteSetting::getValue('adsense_client_id', '')),
            'adsense_auto_ads' => SiteSetting::getValue('adsense_auto_ads', '1') === '1',
            'show_pr_notice' => SiteSetting::getValue('ads_show_pr_notice', '1') === '1',
            'ads_txt' => (string) SiteSetting::getValue('ads_txt_content', ''),
            'csp_extra_domains' => (string) SiteSetting::getValue('ads_csp_extra_domains', ''),
        ];
    }

    public static function activeUnits()
    {
        if (!Schema::hasTable('ad_units')) {
            return collect();
        }
        $rows = Cache::remember('yap.ad_units.active_rows', 60, function () {
            return AdUnit::where('is_active', true)
                ->orderBy('id')
                ->get()
                ->map(fn (AdUnit $u) => $u->getAttributes())
                ->all();
        });

        return AdUnit::hydrate($rows);
    }

    public static function clearCache(): void
    {
        Cache::forget('yap.ad_units.active');
        Cache::forget('yap.ad_units.active_rows');
    }

    public static function prNoticeText(string $lang): string
    {
        return match ($lang) {
            'ja' => '※ 本ページにはプロモーション（広告・アフィリエイト）が含まれています。',
            'zh' => '※ 本页面包含广告及推广链接。',
            'ko' => '※ 이 페이지에는 광고 및 제휴 링크가 포함되어 있습니다.',
            'es' => '※ Esta página contiene anuncios y enlaces de afiliados.',
            'fr' => '※ Cette page contient des publicités et des liens affiliés.',
            'de' => '※ Diese Seite enthält Werbung und Affiliate-Links.',
            'pt' => '※ Esta página contém anúncios e links de afiliados.',
            'it' => '※ Questa pagina contiene annunci pubblicitari e link di affiliazione.',
            'ru' => '※ Эта страница содержит рекламу и партнерские ссылки.',
            default => '※ This page contains advertisements and affiliate links.',
        };
    }

    /**
     * Weighted random selection for a placement, filtered by language & category.
     */
    public static function renderSlot(string $placement, string $lang = 'ja', ?string $categorySlug = null): string
    {
        $cfg = self::settings();
        if (!$cfg['enabled']) {
            return '';
        }

        $candidates = self::activeUnits()->filter(function (AdUnit $u) use ($placement, $lang, $categorySlug) {
            if ($u->placement !== $placement) {
                return false;
            }
            if (!empty($u->target_langs) && !in_array($lang, $u->target_langs, true)) {
                return false;
            }
            if (!empty($u->target_categories) && ($categorySlug === null || !in_array($categorySlug, $u->target_categories, true))) {
                return false;
            }
            return true;
        })->values();

        if ($candidates->isEmpty()) {
            return '';
        }

        $totalWeight = max(1, (int) $candidates->sum(fn ($u) => max(1, (int) $u->weight)));
        $roll = random_int(1, $totalWeight);
        $acc = 0;
        $picked = $candidates->first();
        foreach ($candidates as $u) {
            $acc += max(1, (int) $u->weight);
            if ($roll <= $acc) {
                $picked = $u;
                break;
            }
        }

        return '<div class="ad-slot ad-slot-' . e($placement) . '" data-ad-id="' . $picked->id . '">'
             . '<div class="ad-label">SPONSORED</div>'
             . $picked->code_html
             . '</div>';
    }

    /**
     * Expand [[ad:ID]] shortcodes and inject post_mid ad before the first <h2>.
     */
    public static function processArticleHtml(string $html, string $lang = 'ja', ?string $categorySlug = null, bool $disableAds = false): string
    {
        $cfg = self::settings();
        if (!$cfg['enabled'] || $disableAds) {
            return preg_replace('/\[\[ad:\d+\]\]/', '', $html) ?? $html;
        }

        // 1. Expand [[ad:ID]] shortcodes
        $unitsById = self::activeUnits()->keyBy('id');
        $html = preg_replace_callback('/\[\[ad:(\d+)\]\]/', function ($m) use ($unitsById) {
            $u = $unitsById->get((int) $m[1]);
            if (!$u) {
                return '';
            }
            return '<div class="ad-slot ad-slot-inline"><div class="ad-label">SPONSORED</div>' . $u->code_html . '</div>';
        }, $html) ?? $html;

        // 2. Inject post_mid before first <h2>
        $midAd = self::renderSlot('post_mid', $lang, $categorySlug);
        if ($midAd !== '' && str_contains($html, '<h2')) {
            $html = preg_replace('/<h2\b/i', $midAd . '<h2', $html, 1) ?? $html;
        }

        return $html;
    }

    /**
     * Build Content-Security-Policy header allowing safe rich embeds (YouTube, Niconico, Google Maps, 3D model-viewer)
     * plus only enabled ad networks.
     */
    public static function buildCspHeader(): string
    {
        $cfg = self::settings();
        $scriptHosts = [
            "'self'",
            "'unsafe-inline'",
            'https://ajax.googleapis.com',
        ];
        $frameHosts = [
            "'self'",
            'https://www.youtube-nocookie.com',
            'https://www.youtube.com',
            'https://embed.nicovideo.jp',
            'https://maps.google.com',
            'https://www.google.com',
        ];
        $connectHosts = ["'self'", 'blob:', 'data:'];

        $ga4Id = trim((string) SiteSetting::getValue('ga4_measurement_id', ''));
        if ($ga4Id !== '') {
            $scriptHosts[] = 'https://www.googletagmanager.com';
            $connectHosts[] = 'https://www.google-analytics.com';
            $connectHosts[] = 'https://region1.google-analytics.com';
            $connectHosts[] = 'https://www.googletagmanager.com';
        }

        if (!$cfg['enabled']) {
            $s = implode(' ', array_unique($scriptHosts));
            $f = implode(' ', array_unique($frameHosts));
            $c = implode(' ', array_unique($connectHosts));
            return "default-src 'self'; img-src 'self' data: blob: https:; media-src 'self' blob: https:; style-src 'self' 'unsafe-inline'; script-src {$s}; frame-src {$f}; connect-src {$c}; frame-ancestors 'self';";
        }

        $scriptHosts[] = "'unsafe-eval'";

        $hasAdsense = $cfg['adsense_client_id'] !== '' || self::activeUnits()->contains(fn ($u) => $u->provider === 'adsense');
        if ($hasAdsense) {
            $googleScript = [
                'https://pagead2.googlesyndication.com',
                'https://googleads.g.doubleclick.net',
                'https://adservice.google.com',
                'https://adservice.google.co.jp',
                'https://www.googletagservices.com',
                'https://tpc.googlesyndication.com',
                'https://ep1.adtrafficquality.google',
                'https://ep2.adtrafficquality.google',
            ];
            $googleFrame = [
                'https://googleads.g.doubleclick.net',
                'https://tpc.googlesyndication.com',
                'https://www.google.com',
                'https://ep2.adtrafficquality.google',
            ];
            $scriptHosts = array_merge($scriptHosts, $googleScript);
            $frameHosts = array_merge($frameHosts, $googleFrame);
            $connectHosts = array_merge($connectHosts, [
                'https://pagead2.googlesyndication.com',
                'https://googleads.g.doubleclick.net',
                'https://ep1.adtrafficquality.google',
                'https://ep2.adtrafficquality.google',
            ]);
        }

        // Common Japanese ASP domains when any non-adsense unit is active
        $providers = self::activeUnits()->pluck('provider')->unique()->all();
        $aspMap = [
            'a8' => ['https://px.a8.net', 'https://www20.a8.net', 'https://www21.a8.net', 'https://www22.a8.net', 'https://www23.a8.net', 'https://www24.a8.net', 'https://www25.a8.net', 'https://www26.a8.net', 'https://www27.a8.net', 'https://www28.a8.net', 'https://www29.a8.net'],
            'moshimo' => ['https://af.moshimo.com', 'https://i.moshimo.com'],
            'amazon' => ['https://ws-fe.amazon-adsystem.com', 'https://rcm-fe.amazon-adsystem.com'],
            'rakuten' => ['https://hb.afl.rakuten.co.jp', 'https://xml.affiliate.rakuten.co.jp'],
            'admax' => ['https://adm.shinobi.jp'],
            'valuecommerce' => ['https://ck.jp.ap.valuecommerce.com', 'https://ad.jp.ap.valuecommerce.com'],
        ];
        foreach ($providers as $prov) {
            if (isset($aspMap[$prov])) {
                $scriptHosts = array_merge($scriptHosts, $aspMap[$prov]);
                $frameHosts = array_merge($frameHosts, $aspMap[$prov]);
            }
        }

        // Extra custom allowed domains configured by admin
        $extraRaw = preg_split('/[\s,]+/', trim($cfg['csp_extra_domains']), -1, PREG_SPLIT_NO_EMPTY);
        foreach ((array) $extraRaw as $dom) {
            $dom = trim($dom);
            if (preg_match('/^https:\/\/[A-Za-z0-9.*\-]+$/', $dom)) {
                $scriptHosts[] = $dom;
                $frameHosts[] = $dom;
                $connectHosts[] = $dom;
            }
        }

        $s = implode(' ', array_unique($scriptHosts));
        $f = implode(' ', array_unique($frameHosts));
        $c = implode(' ', array_unique($connectHosts));

        return "default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline' https:; script-src {$s}; frame-src {$f}; connect-src {$c}; frame-ancestors 'self';";
    }
}
