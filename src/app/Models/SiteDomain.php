<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SiteDomain extends Model
{
    protected $fillable = [
        'domain',
        'site_title',
        'site_tagline',
        'site_mode',
        'theme_config_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function themeConfig()
    {
        return $this->belongsTo(ThemeConfig::class);
    }

    public static function resolveForHost(string $host): ?array
    {
        $host = strtolower(trim($host));
        if ($host === '' || !Schema::hasTable('site_domains')) {
            return null;
        }
        $all = Cache::remember('yap.site_domains.map', 120, function () {
            $map = [];
            foreach (static::with('themeConfig')->where('is_active', true)->get() as $d) {
                $map[strtolower($d->domain)] = [
                    'site_title' => $d->site_title,
                    'site_tagline' => $d->site_tagline,
                    'site_mode' => $d->site_mode,
                    'theme_config' => ($d->themeConfig && is_array($d->themeConfig->config_json)) ? $d->themeConfig->config_json : null,
                ];
            }
            return $map;
        });

        return $all[$host] ?? null;
    }

    public static function clearCache(): void
    {
        Cache::forget('yap.site_domains.map');
    }
}
