<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SecurityRule extends Model
{
    protected $fillable = [
        'rule_type',
        'pattern',
        'reason',
        'is_active',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public static function activeCached()
    {
        $rows = Cache::remember('YetAnotherPress.security_rules_rows', 30, function () {
            return static::where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->get()
                ->map(fn (self $r) => $r->getAttributes())
                ->all();
        });

        return static::hydrate($rows);
    }

    public static function clearCache(): void
    {
        Cache::forget('YetAnotherPress.security_rules');
        Cache::forget('YetAnotherPress.security_rules_rows');
    }
}
