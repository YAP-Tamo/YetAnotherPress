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
        return Cache::remember('YetAnotherPress.security_rules', 30, function () {
            return static::where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->get();
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('YetAnotherPress.security_rules');
    }
}
