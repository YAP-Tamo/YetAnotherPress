<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdUnit extends Model
{
    public const PROVIDERS = [
        'adsense' => 'Google AdSense',
        'a8' => 'A8.net',
        'moshimo' => 'もしもアフィリエイト',
        'amazon' => 'Amazon アソシエイト',
        'rakuten' => '楽天アフィリエイト',
        'admax' => '忍者AdMax',
        'valuecommerce' => 'バリューコマース',
        'custom' => 'その他 / 自社バナー',
    ];

    public const PLACEMENTS = [
        'header_below' => 'ヘッダー下（横長バナー）',
        'sidebar_top' => 'サイドバー上部（プロフィール直下）',
        'sidebar_bottom' => 'サイドバー最下部',
        'post_top' => '記事タイトル直下',
        'post_mid' => '記事本文中盤（最初のH2見出し直前）',
        'post_bottom' => '記事本文下（コメント欄の上）',
        'shortcode_only' => '本文内ショートコード専用 [[ad:ID]]',
    ];

    protected $fillable = [
        'name',
        'provider',
        'placement',
        'code_html',
        'target_langs',
        'target_categories',
        'weight',
        'is_active',
        'impressions',
    ];

    protected function casts(): array
    {
        return [
            'target_langs' => 'array',
            'target_categories' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
