<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['key', 'value', 'updated_at'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value, 'updated_at' => now()]
        );
        Cache::forget('YetAnotherPress.site_settings');
    }

    public static function allCached(): array
    {
        return Cache::remember('YetAnotherPress.site_settings', 60, function () {
            return static::query()->pluck('value', 'key')->toArray();
        });
    }

    public static function faviconPresets(): array
    {
        $svg = function (string $bg, string $fg, string $letter): string {
            $raw = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="' . $bg . '"/><text x="32" y="43" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" font-size="30" font-weight="900" fill="' . $fg . '">' . $letter . '</text></svg>';
            return 'data:image/svg+xml,' . rawurlencode($raw);
        };

        return [
            'yap_emerald' => ['label' => 'Emerald (YAP)', 'url' => '/favicon.svg'],
            'ocean_blue' => ['label' => 'Ocean Blue', 'url' => $svg('#0f172a', '#38bdf8', 'W')],
            'retro_amber' => ['label' => 'Retro Amber', 'url' => $svg('#1c1408', '#f59e0b', 'R')],
            'corporate_navy' => ['label' => 'Corporate Navy', 'url' => $svg('#1e3a8a', '#ffffff', 'C')],
            'crimson_rose' => ['label' => 'Crimson Rose', 'url' => $svg('#4c0519', '#fb7185', 'B')],
            'royal_violet' => ['label' => 'Royal Violet', 'url' => $svg('#2e1065', '#c4b5fd', 'P')],
        ];
    }

    public static function faviconUrl(): string
    {
        $custom = trim((string) static::getValue('site_favicon_url', ''));
        if ($custom !== '') {
            return $custom;
        }
        $host = strtolower((string) request()->getHost());
        if (in_array($host, ['yetanotherpress.net', 'www.yetanotherpress.net'], true)) {
            return '/favicon.svg';
        }
        // Distinct neutral default icon for non-official self-hosted sites
        $raw = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#1e293b"/><circle cx="32" cy="32" r="16" fill="none" stroke="#38bdf8" stroke-width="5"/><circle cx="32" cy="32" r="5" fill="#38bdf8"/></svg>';
        return 'data:image/svg+xml,' . rawurlencode($raw);
    }

    public static function adminThemes(): array
    {
        return [
            'emerald' => [
                'label' => 'Emerald Dark',
                'vars' => ['--a-bg' => '#0b1116', '--a-panel' => '#111921', '--a-panel-2' => '#17222d', '--a-border' => '#243443', '--a-text' => '#e6eef5', '--a-muted' => '#8ca0b3', '--a-accent' => '#2ee5a8', '--a-blue' => '#38bdf8'],
            ],
            'ocean' => [
                'label' => 'Ocean Navy',
                'vars' => ['--a-bg' => '#070f1e', '--a-panel' => '#0d1a30', '--a-panel-2' => '#132544', '--a-border' => '#1e3a5f', '--a-text' => '#e2eeff', '--a-muted' => '#8ba8cc', '--a-accent' => '#38bdf8', '--a-blue' => '#60a5fa'],
            ],
            'amber' => [
                'label' => 'Retro Amber',
                'vars' => ['--a-bg' => '#14100a', '--a-panel' => '#1d170f', '--a-panel-2' => '#292014', '--a-border' => '#42331f', '--a-text' => '#fef3c7', '--a-muted' => '#c2a679', '--a-accent' => '#f59e0b', '--a-blue' => '#fbbf24'],
            ],
            'violet' => [
                'label' => 'Midnight Violet',
                'vars' => ['--a-bg' => '#100c1c', '--a-panel' => '#18122b', '--a-panel-2' => '#231a3d', '--a-border' => '#382a5e', '--a-text' => '#ede9fe', '--a-muted' => '#a594cc', '--a-accent' => '#a78bfa', '--a-blue' => '#818cf8'],
            ],
            'rose' => [
                'label' => 'Crimson Slate',
                'vars' => ['--a-bg' => '#160c11', '--a-panel' => '#21121a', '--a-panel-2' => '#2e1924', '--a-border' => '#4a2839', '--a-text' => '#ffe4e6', '--a-muted' => '#c993a3', '--a-accent' => '#fb7185', '--a-blue' => '#f472b6'],
            ],
            'light' => [
                'label' => 'Clean Light',
                'vars' => ['--a-bg' => '#f1f5f9', '--a-panel' => '#ffffff', '--a-panel-2' => '#e2e8f0', '--a-border' => '#cbd5e1', '--a-text' => '#0f172a', '--a-muted' => '#475569', '--a-accent' => '#0f766e', '--a-blue' => '#2563eb'],
            ],
        ];
    }
}
