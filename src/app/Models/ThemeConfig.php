<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ThemeConfig extends Model
{
    protected $fillable = ['name', 'is_active', 'config_json', 'created_by'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config_json' => 'array',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function defaultConfig(): array
    {
        return [
            'preset' => 'retro-crt',
            'colors' => [
                'bg' => '#0b1011',
                'surface' => '#131d1f',
                'surface_alt' => '#182628',
                'border' => '#253b3e',
                'text' => '#e6f2ef',
                'muted' => '#8faaa3',
                'primary' => '#2ee5a8',
                'secondary' => '#f5b942',
                'header_bg' => '#0d1517',
                'footer_bg' => '#070b0c',
            ],
            'typography' => [
                'heading_font' => 'system-sans',
                'body_font' => 'system-sans',
                'base_size' => 16,
                'line_height' => 1.8,
                'heading_scale' => 1.15,
            ],
            'layout' => [
                'max_width' => 1120,
                'width_mode' => 'fixed', // fixed | fluid
                'header_style' => 'split', // split | centered | left
                'post_layout' => 'grid-2', // grid-2 | grid-3 | horizontal | classic | magazine
                'thumb_fit' => 'cover', // cover | contain
                'sidebar_position' => 'right', // right | left | none
                'card_radius' => 14,
                'card_shadow' => 'soft', // none | soft | elevated
                'content_padding' => 26,
            ],
            'hero' => [
                'enabled' => true,
                'badge' => 'RETROPC LAB // HARDWARE & SOFTWARE ARCHIVE',
                'title' => 'レトロPCと技術の記憶を、美しく残す。',
                'subtitle' => 'PC-98・X68000・FM TOWNS から現代の低レイヤー開発まで。安全性とデザイン性を両立した個人技術ブログ。',
                'cta_label' => '記事一覧を見る',
                'cta_url' => '#articles',
                'style' => 'gradient', // gradient | minimal | bordered
            ],
            'sections' => [
                'show_category_bar' => true,
                'show_featured_strip' => true,
                'show_excerpt' => true,
                'show_author' => true,
                'show_reading_time' => true,
            ],
            'sidebar_widgets' => [
                ['id' => 'search', 'label' => '記事検索', 'enabled' => true],
                ['id' => 'about', 'label' => 'ブログについて', 'enabled' => true],
                ['id' => 'categories', 'label' => 'カテゴリー', 'enabled' => true],
                ['id' => 'recent', 'label' => '最新記事', 'enabled' => true],
                ['id' => 'tags', 'label' => 'タグクラウド', 'enabled' => true],
            ],
            'menu' => [
                ['label' => 'ホーム', 'url' => '/'],
                ['label' => 'このサイトについて', 'url' => '/page/about'],
                ['label' => 'RSS', 'url' => '/feed.xml'],
            ],
            'logo_url' => '',
            'header_banner_url' => '',
            'profile' => [
                'avatar_url' => '',
                'name' => 'Site Admin',
                'role' => 'サイト運営者',
                'bio' => '',
                'tags' => [],
                'link_url' => '/page/about',
                'link_label' => '詳しく見る →',
                'show_message_btn' => true,
            ],
            'footer_text' => '© ' . date('Y') . ' — Powered by YetAnotherPress',
        ];
    }

    public static function presets(): array
    {
        return [
            'retro-crt' => [
                'label' => 'Retro CRT（ダーク・エメラルド）',
                'colors' => [
                    'bg' => '#0b1011',
                    'surface' => '#131d1f',
                    'surface_alt' => '#182628',
                    'border' => '#253b3e',
                    'text' => '#e6f2ef',
                    'muted' => '#8faaa3',
                    'primary' => '#2ee5a8',
                    'secondary' => '#f5b942',
                    'header_bg' => '#0d1517',
                    'footer_bg' => '#070b0c',
                ],
            ],
            'editorial-paper' => [
                'label' => 'Editorial Paper（白紙・新聞調）',
                'colors' => [
                    'bg' => '#faf8f5',
                    'surface' => '#ffffff',
                    'surface_alt' => '#f3efe8',
                    'border' => '#e4ddd2',
                    'text' => '#1f1d1a',
                    'muted' => '#6b655c',
                    'primary' => '#1d4ed8',
                    'secondary' => '#c2410c',
                    'header_bg' => '#ffffff',
                    'footer_bg' => '#1f1d1a',
                ],
            ],
            'warm-kraft' => [
                'label' => 'Warm Kraft（ベージュ・クラフト）',
                'colors' => [
                    'bg' => '#f5efe6',
                    'surface' => '#fffdf9',
                    'surface_alt' => '#ede3d4',
                    'border' => '#dccbb3',
                    'text' => '#2c2219',
                    'muted' => '#74614d',
                    'primary' => '#9a3412',
                    'secondary' => '#b45309',
                    'header_bg' => '#fffaf2',
                    'footer_bg' => '#2c2219',
                ],
            ],
            'twilight-indigo' => [
                'label' => 'Twilight Indigo（藍・ナイトモード）',
                'colors' => [
                    'bg' => '#0f172a',
                    'surface' => '#1e293b',
                    'surface_alt' => '#263449',
                    'border' => '#334155',
                    'text' => '#f1f5f9',
                    'muted' => '#94a3b8',
                    'primary' => '#38bdf8',
                    'secondary' => '#c084fc',
                    'header_bg' => '#0b1120',
                    'footer_bg' => '#080d19',
                ],
            ],
            'botanical-mint' => [
                'label' => 'Botanical Mint（爽やかグリーン）',
                'colors' => [
                    'bg' => '#f4f9f6',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e8f3ec',
                    'border' => '#cfe3d7',
                    'text' => '#162b21',
                    'muted' => '#4d6b5d',
                    'primary' => '#0f766e',
                    'secondary' => '#d97706',
                    'header_bg' => '#ffffff',
                    'footer_bg' => '#12261d',
                ],
            ],
        ];
    }

    public static function activeConfig(): array
    {
        return Cache::remember('YetAnotherPress.active_theme', 300, function () {
            $active = static::where('is_active', true)->latest('id')->first();
            if (!$active || !is_array($active->config_json)) {
                return static::defaultConfig();
            }
            return array_replace_recursive(static::defaultConfig(), $active->config_json);
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('YetAnotherPress.active_theme');
    }
}
