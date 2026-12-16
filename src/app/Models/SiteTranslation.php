<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SiteTranslation extends Model
{
    protected $fillable = [
        'lang',
        'payload_json',
        'source_hash',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
        ];
    }

    public static function forLang(string $lang): ?array
    {
        if ($lang === 'ja' || !Schema::hasTable('site_translations')) {
            return null;
        }

        return Cache::remember("yap.site_translation.{$lang}", 300, function () use ($lang) {
            $row = static::where('lang', $lang)->first();
            return $row ? $row->payload_json : null;
        });
    }

    public static function clearCache(?string $lang = null): void
    {
        if ($lang) {
            Cache::forget("yap.site_translation.{$lang}");
            return;
        }
        foreach (['en', 'zh', 'zh-tw', 'ko', 'es', 'fr', 'de', 'pt', 'it', 'ru'] as $code) {
            Cache::forget("yap.site_translation.{$code}");
        }
    }
}
