<?php

namespace App\Services;

use App\Models\Post;
use App\Models\SiteSetting;

class CorporateService
{
    public static function settings(): array
    {
        $rawCorp = SiteSetting::getValue('corporate_config_json', '');
        $corp = is_string($rawCorp) && $rawCorp !== '' ? (json_decode($rawCorp, true) ?: []) : [];

        return [
            'site_mode' => SiteSetting::getValue('site_mode', 'blog') === 'corporate' ? 'corporate' : 'blog',
            'ga4_measurement_id' => trim((string) SiteSetting::getValue('ga4_measurement_id', '')),
            'cookie_banner_enabled' => SiteSetting::getValue('cookie_banner_enabled', '0') === '1',
            'company_name' => (string) ($corp['company_name'] ?? SiteSetting::getValue('site_title', 'YetAnotherPress')),
            'ceo_name' => (string) ($corp['ceo_name'] ?? 'Site Administrator'),
            'address' => (string) ($corp['address'] ?? '宮城県仙台市'),
            'phone' => (string) ($corp['phone'] ?? ''),
            'email' => (string) ($corp['email'] ?? ''),
            'founded' => (string) ($corp['founded'] ?? '2026年'),
            'hero_title' => (string) ($corp['hero_title'] ?? '令和の時代に、最新の技術と創造力で価値を届ける'),
            'hero_subtitle' => (string) ($corp['hero_subtitle'] ?? '確かな技術力と柔軟な発想で、システム開発・製品保守・デジタル発信をサポートします。'),
            'hero_cta_label' => (string) ($corp['hero_cta_label'] ?? 'お問い合わせ・ご相談'),
            'hero_cta_url' => (string) ($corp['hero_cta_url'] ?? '/contact'),
            'extra' => is_array($corp['extra'] ?? null) ? $corp['extra'] : [],
            'services' => !empty($corp['services']) && is_array($corp['services']) ? $corp['services'] : [
                ['icon' => '💻', 'title' => '技術研究・開発', 'desc' => '最新AIと確かな基礎技術を組み合わせたソフトウェア・システム開発。'],
                ['icon' => '🔧', 'title' => '保守・アーカイブ', 'desc' => 'レガシー資産の解析・保守・長期保存に向けた技術支援。'],
                ['icon' => '🌐', 'title' => 'グローバル情報発信', 'desc' => '多言語対応コンテンツや製品資料・ソフトウェアの安全な配信。'],
            ],
        ];
    }

    public static function buildOrganizationJsonLd(array $cfg, string $siteTitle, ?string $logoUrl = null): string
    {
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $cfg['company_name'] ?: $siteTitle,
            'url' => url('/'),
        ];
        if ($logoUrl) {
            $ld['logo'] = str_starts_with($logoUrl, 'http') ? $logoUrl : url($logoUrl);
        }
        if (!empty($cfg['address'])) {
            $ld['address'] = [
                '@type' => 'PostalAddress',
                'addressLocality' => $cfg['address'],
                'addressCountry' => 'JP',
            ];
        }
        if (!empty($cfg['phone'])) {
            $ld['telephone'] = $cfg['phone'];
        }
        if (!empty($cfg['email'])) {
            $ld['email'] = $cfg['email'];
        }

        return '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
    }

    /**
     * Generate corporate starter pages (Company, Services, Careers, Legal) as drafts without overwriting existing slugs.
     */
    public static function createStarterPages(int $userId): array
    {
        $cfg = self::settings();
        $co = $cfg['company_name'];
        $addr = $cfg['address'];
        $ceo = $cfg['ceo_name'];

        $templates = [
            [
                'slug' => 'company',
                'title' => '会社概要',
                'md' => "## 会社概要\n\n| 項目 | 内容 |\n| --- | --- |\n| 会社名 / 屋号 | {$co} |\n| 代表者 | {$ceo} |\n| 設立 | {$cfg['founded']} |\n| 所在地 | {$addr} |\n| 事業内容 | ソフトウェア開発・技術研究・情報発信 |\n\n## アクセス\n\n```map\n{\"query\":\"{$addr}\",\"zoom\":15,\"caption\":\"{$co} 所在地\"}\n```\n\nお問い合わせは [お問い合わせフォーム](/contact) よりご連絡ください。",
            ],
            [
                'slug' => 'services',
                'title' => '事業・サービス紹介',
                'md' => "## 提供サービス\n\n### 1. システム・ソフトウェア開発\nお客様の課題に合わせたWebシステム・ツール・AI連携基盤を設計・開発します。\n\n### 2. 技術検証・保守サポート\nハードウェア・ソフトウェアの解析や長期保守をサポートします。\n\n### よくあるご質問\n\n```faq\nQ: 相談やお見積りは無料ですか？\nA: はい、初回のご相談・概算お見積りは無料で承っております。\nQ: 遠方からの依頼も可能ですか？\nA: オンライン打ち合わせにて全国・海外からのご依頼に対応しております。\n```\n\nお気軽に [お問い合わせフォーム](/contact) よりご相談ください。",
            ],
            [
                'slug' => 'careers',
                'title' => '採用情報',
                'md' => "## 採用メッセージ\n\n{$co} では、ものづくりと新しい技術を楽しむ仲間を募集しています。\n\n### 募集職種\n- ソフトウェアエンジニア（Web / AI / 組込み）\n- コンテンツ・技術ライター\n\nご応募・カジュアル面談のご希望は [お問い合わせフォーム](/contact) よりご連絡ください。",
            ],
            [
                'slug' => 'legal',
                'title' => '特定商取引法に基づく表記',
                'md' => "## 特定商取引法に基づく表記\n\n| 項目 | 内容 |\n| --- | --- |\n| 販売事業者名 | {$co} |\n| 運営統括責任者 | {$ceo} |\n| 所在地 | {$addr} |\n| お問い合わせ | [お問い合わせフォーム](/contact) よりご連絡ください |\n| 販売価格 | 各サービス・商品ページに記載 |\n| 返品・キャンセル | デジタルコンテンツの性質上、提供後の返品は原則不可（不具合時は誠意対応） |",
            ],
        ];

        $created = [];
        $skipped = [];
        foreach ($templates as $t) {
            if (Post::where('slug', $t['slug'])->exists()) {
                $skipped[] = $t['title'];
                continue;
            }
            Post::create([
                'user_id' => $userId,
                'type' => 'page',
                'source_lang' => 'ja',
                'title' => $t['title'],
                'slug' => $t['slug'],
                'content_md' => $t['md'],
                'content_html' => SafeMarkdown::toHtml($t['md']),
                'status' => 'draft',
                'allow_comments' => false,
                'disable_ads' => true,
            ]);
            $created[] = $t['title'];
        }

        return ['created' => $created, 'skipped' => $skipped];
    }
}
