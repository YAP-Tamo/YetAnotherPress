<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class RedirectRule extends Model
{
    protected $table = 'redirects';

    protected $fillable = [
        'source_path',
        'target_path',
        'status_code',
        'hits',
    ];

    public static function allCachedMap(): array
    {
        if (!Schema::hasTable('redirects')) {
            return [];
        }
        return Cache::remember('yap.redirects.map', 120, function () {
            return static::all(['id', 'source_path', 'target_path', 'status_code'])
                ->keyBy('source_path')
                ->map(fn ($r) => ['id' => $r->id, 'target' => $r->target_path, 'code' => (int) $r->status_code])
                ->toArray();
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('yap.redirects.map');
    }
}
