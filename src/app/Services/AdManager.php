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

    public static function yapPromoSettings(): array
    {
        $rawPlacements = trim((string) SiteSetting::getValue('yap_promo_placements', 'sidebar_bottom'));
        $placements = array_values(array_filter(array_map('trim', explode(',', $rawPlacements))));
        $allowed = ['header_below', 'sidebar_top', 'sidebar_bottom', 'post_top', 'post_mid', 'post_bottom'];
        $placements = array_values(array_intersect($placements, $allowed));

        $style = (string) SiteSetting::getValue('yap_promo_style', 'emerald');
        if (!in_array($style, ['emerald', 'light', 'cyber', 'minimal'], true)) {
            $style = 'emerald';
        }

        return [
            'enabled' => SiteSetting::getValue('yap_promo_enabled', '0') === '1',
            'placements' => $placements,
            'style' => $style,
            'badge_auto' => SiteSetting::getValue('yap_promo_badge_auto', '0') === '1',
            'badge_gemini' => SiteSetting::getValue('yap_promo_badge_gemini', '0') === '1',
            'badge_oss' => SiteSetting::getValue('yap_promo_badge_oss', '1') === '1',
        ];
    }

    public static function yapPromoTexts(string $lang): array
    {
        return match ($lang) {
            'ja' => [
                'powered' => 'このサイトは YetAnotherPress を利用しています。',
                'sub' => 'AIネイティブ・プラグイン不要の次世代オープンソースCMS',
                'badge_auto' => '🤖 自律投稿機能を使っています',
                'badge_gemini' => '✨ Gemini と協力しています',
                'badge_oss' => '🔓 無料・オープンソース（MIT）',
                'cta' => 'YetAnotherPress を見る →',
                'url' => 'https://yetanotherpress.net/',
            ],
            'zh' => [
                'powered' => '本网站由 YetAnotherPress 强力驱动。',
                'sub' => 'AI 原生、免插件的新一代开源 CMS',
                'badge_auto' => '🤖 使用 AI 自主发布功能',
                'badge_gemini' => '✨ 与 Gemini 协同创作',
                'badge_oss' => '🔓 免费开源（MIT）',
                'cta' => '了解 YetAnotherPress →',
                'url' => 'https://yetanotherpress.net/zh',
            ],
            'zh-tw' => [
                'powered' => '本網站由 YetAnotherPress 強力驅動。',
                'sub' => 'AI 原生、免外掛的新世代開源 CMS',
                'badge_auto' => '🤖 使用 AI 自主發文功能',
                'badge_gemini' => '✨ 與 Gemini 協同創作',
                'badge_oss' => '🔓 免費開源（MIT）',
                'cta' => '探索 YetAnotherPress →',
                'url' => 'https://yetanotherpress.net/zh-tw',
            ],
            'ko' => [
                'powered' => '이 사이트는 YetAnotherPress로 운영되고 있습니다.',
                'sub' => 'AI 네이티브·플러그인 없는 차세대 오픈소스 CMS',
                'badge_auto' => '🤖 AI 자율 포스팅 기능 사용 중',
                'badge_gemini' => '✨ Gemini와 함께 협업 중',
                'badge_oss' => '🔓 무료 오픈소스 (MIT)',
                'cta' => 'YetAnotherPress 보기 →',
                'url' => 'https://yetanotherpress.net/ko',
            ],
            'es' => [
                'powered' => 'Este sitio funciona con YetAnotherPress.',
                'sub' => 'CMS de código abierto nativo de IA y sin plugins',
                'badge_auto' => '🤖 Publicación autónoma con IA',
                'badge_gemini' => '✨ En colaboración con Gemini',
                'badge_oss' => '🔓 Gratis y Open Source (MIT)',
                'cta' => 'Explorar YetAnotherPress →',
                'url' => 'https://yetanotherpress.net/es',
            ],
            'fr' => [
                'powered' => 'Ce site utilise YetAnotherPress.',
                'sub' => 'CMS open source natif IA et sans plugins',
                'badge_auto' => '🤖 Publication autonome par IA',
                'badge_gemini' => '✨ En collaboration avec Gemini',
                'badge_oss' => '🔓 Gratuit & Open Source (MIT)',
                'cta' => 'Découvrir YetAnotherPress →',
                'url' => 'https://yetanotherpress.net/fr',
            ],
            'de' => [
                'powered' => 'Diese Website läuft mit YetAnotherPress.',
                'sub' => 'KI-natives Open-Source-CMS ganz ohne Plugins',
                'badge_auto' => '🤖 Autonomes KI-Publishing aktiv',
                'badge_gemini' => '✨ In Zusammenarbeit mit Gemini',
                'badge_oss' => '🔓 Kostenlos & Open Source (MIT)',
                'cta' => 'YetAnotherPress entdecken →',
                'url' => 'https://yetanotherpress.net/de',
            ],
            'pt' => [
                'powered' => 'Este site utiliza YetAnotherPress.',
                'sub' => 'CMS open source nativo de IA e sem plugins',
                'badge_auto' => '🤖 Publicação autônoma com IA',
                'badge_gemini' => '✨ Em colaboração com Gemini',
                'badge_oss' => '🔓 Grátis & Open Source (MIT)',
                'cta' => 'Conhecer YetAnotherPress →',
                'url' => 'https://yetanotherpress.net/pt',
            ],
            'it' => [
                'powered' => 'Questo sito utilizza YetAnotherPress.',
                'sub' => 'CMS open source nativo AI e senza plugin',
                'badge_auto' => '🤖 Pubblicazione autonoma AI attiva',
                'badge_gemini' => '✨ In collaborazione con Gemini',
                'badge_oss' => '🔓 Gratuito & Open Source (MIT)',
                'cta' => 'Scopri YetAnotherPress →',
                'url' => 'https://yetanotherpress.net/it',
            ],
            'ru' => [
                'powered' => 'Этот сайт работает на YetAnotherPress.',
                'sub' => 'ИИ-нативная CMS с открытым кодом без плагинов',
                'badge_auto' => '🤖 Автономные ИИ-публикации',
                'badge_gemini' => '✨ В сотрудничестве с Gemini',
                'badge_oss' => '🔓 Бесплатно и Open Source (MIT)',
                'cta' => 'Узнать о YetAnotherPress →',
                'url' => 'https://yetanotherpress.net/ru',
            ],
            default => [
                'powered' => 'This site is powered by YetAnotherPress.',
                'sub' => 'AI-native, plugin-free open-source CMS',
                'badge_auto' => '🤖 Autonomous AI Publishing',
                'badge_gemini' => '✨ Co-created with Gemini',
                'badge_oss' => '🔓 Free & Open Source (MIT)',
                'cta' => 'Explore YetAnotherPress →',
                'url' => 'https://yetanotherpress.net/en',
            ],
        };
    }

    /**
     * Render the optional official YetAnotherPress supporter banner (zero tracking, zero affiliate).
     */
    public static function renderYapPromoBanner(string $placement, string $lang = 'ja', ?array $overrideCfg = null): string
    {
        $p = $overrideCfg ?? self::yapPromoSettings();
        if (empty($p['enabled'])) {
            return '';
        }
        if ($overrideCfg === null && !in_array($placement, $p['placements'] ?? [], true)) {
            return '';
        }

        $t = self::yapPromoTexts($lang);
        $isSidebar = in_array($placement, ['sidebar_top', 'sidebar_bottom'], true);
        $style = $p['style'] ?? 'emerald';

        $theme = match ($style) {
            'light' => [
                'bg' => 'linear-gradient(135deg,#ffffff 0%,#ecfdf5 100%)',
                'border' => '#a7f3d0',
                'title' => '#064e3b',
                'sub' => '#374151',
                'chip_bg' => '#d1fae5',
                'chip_fg' => '#065f46',
                'btn_bg' => '#0f766e',
                'btn_fg' => '#ffffff',
                'logo_bg' => '#0f766e',
                'logo_fg' => '#ffffff',
            ],
            'cyber' => [
                'bg' => 'linear-gradient(135deg,#05100c 0%,#0b221a 100%)',
                'border' => '#2ee5a8',
                'title' => '#2ee5a8',
                'sub' => '#a7f3d0',
                'chip_bg' => 'rgba(46,229,168,0.14)',
                'chip_fg' => '#6ee7b7',
                'btn_bg' => '#2ee5a8',
                'btn_fg' => '#04120d',
                'logo_bg' => '#04120d',
                'logo_fg' => '#2ee5a8',
            ],
            'minimal' => [
                'bg' => 'var(--t-surface, #ffffff)',
                'border' => 'var(--t-border, #d1d5db)',
                'title' => 'var(--t-text, #111827)',
                'sub' => 'var(--t-muted, #6b7280)',
                'chip_bg' => 'var(--t-surface-alt, #f3f4f6)',
                'chip_fg' => 'var(--t-primary, #0f766e)',
                'btn_bg' => 'var(--t-primary, #0f766e)',
                'btn_fg' => '#ffffff',
                'logo_bg' => 'var(--t-primary, #0f766e)',
                'logo_fg' => '#ffffff',
            ],
            default => [ // emerald
                'bg' => 'linear-gradient(135deg,#062c25 0%,#0f5146 60%,#115e59 100%)',
                'border' => '#2dd4bf',
                'title' => '#ffffff',
                'sub' => '#ccfbf1',
                'chip_bg' => 'rgba(255,255,255,0.13)',
                'chip_fg' => '#f0fdfa',
                'btn_bg' => '#2ee5a8',
                'btn_fg' => '#052e27',
                'logo_bg' => '#2ee5a8',
                'logo_fg' => '#052e27',
            ],
        };

        $badges = [];
        if (!empty($p['badge_auto'])) {
            $badges[] = $t['badge_auto'];
        }
        if (!empty($p['badge_gemini'])) {
            $badges[] = $t['badge_gemini'];
        }
        if (!empty($p['badge_oss'])) {
            $badges[] = $t['badge_oss'];
        }

        $chipsHtml = '';
        if (!empty($badges)) {
            $items = '';
            foreach ($badges as $b) {
                $items .= '<span style="display:inline-flex;align-items:center;padding:3px 9px;border-radius:999px;font-size:0.72rem;font-weight:700;background:' . $theme['chip_bg'] . ';color:' . $theme['chip_fg'] . ';line-height:1.3;">' . e($b) . '</span>';
            }
            $chipsHtml = '<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">' . $items . '</div>';
        }

        $svgLogo = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" width="38" height="38" style="flex-shrink:0;border-radius:10px;background:' . $theme['logo_bg'] . ';padding:4px;" aria-hidden="true">'
            . '<text x="20" y="27" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" font-size="20" font-weight="900" fill="' . $theme['logo_fg'] . '">Y</text>'
            . '</svg>';

        $margin = $isSidebar ? 'margin:0 0 18px 0;' : 'margin:18px 0;';
        $flexDir = $isSidebar ? 'flex-direction:column;align-items:stretch;' : 'flex-direction:row;align-items:center;justify-content:space-between;flex-wrap:wrap;';
        $btnWidth = $isSidebar ? 'width:100%;text-align:center;margin-top:10px;' : 'white-space:nowrap;';

        return '<aside class="yap-promo-banner yap-promo-' . e($placement) . '" aria-label="Powered by YetAnotherPress" style="' . $margin . 'padding:15px 18px;border-radius:14px;border:1px solid ' . $theme['border'] . ';background:' . $theme['bg'] . ';box-shadow:0 6px 18px rgba(0,0,0,0.08);">'
            . '<div style="display:flex;' . $flexDir . 'gap:14px;">'
            . '<div style="display:flex;align-items:flex-start;gap:12px;flex:1;min-width:200px;">'
            . $svgLogo
            . '<div style="min-width:0;flex:1;">'
            . '<div style="font-size:0.94rem;font-weight:800;color:' . $theme['title'] . ';line-height:1.35;">' . e($t['powered']) . '</div>'
            . '<div style="font-size:0.78rem;color:' . $theme['sub'] . ';margin-top:2px;line-height:1.4;">' . e($t['sub']) . '</div>'
            . $chipsHtml
            . '</div></div>'
            . '<a href="' . e($t['url']) . '" target="_blank" rel="noopener" style="display:inline-block;padding:8px 14px;border-radius:999px;background:' . $theme['btn_bg'] . ';color:' . $theme['btn_fg'] . ';font-size:0.8rem;font-weight:800;text-decoration:none;' . $btnWidth . '">' . e($t['cta']) . '</a>'
            . '</div>'
            . '</aside>';
    }

    /**
     * Weighted random selection for a placement, filtered by language & category.
     */
    public static function renderSlot(string $placement, string $lang = 'ja', ?string $categorySlug = null): string
    {
        $cfg = self::settings();
        $adHtml = '';

        if ($cfg['enabled']) {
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

            if ($candidates->isNotEmpty()) {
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

                $adHtml = '<div class="ad-slot ad-slot-' . e($placement) . '" data-ad-id="' . $picked->id . '">'
                    . '<div class="ad-label">SPONSORED</div>'
                    . $picked->code_html
                    . '</div>';
            }
        }

        $promoHtml = self::renderYapPromoBanner($placement, $lang);

        return $adHtml . $promoHtml;
    }

    /**
     * Expand [[ad:ID]] shortcodes and inject post_mid ad / optional YAP promo before the first <h2>.
     */
    public static function processArticleHtml(string $html, string $lang = 'ja', ?string $categorySlug = null, bool $disableAds = false): string
    {
        $cfg = self::settings();
        if (!$cfg['enabled'] || $disableAds) {
            $html = preg_replace('/\[\[ad:\d+\]\]/', '', $html) ?? $html;
            if (!$disableAds) {
                $midPromo = self::renderYapPromoBanner('post_mid', $lang);
                if ($midPromo !== '' && str_contains($html, '<h2')) {
                    $html = preg_replace('/<h2\b/i', $midPromo . '<h2', $html, 1) ?? $html;
                }
            }
            return $html;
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
