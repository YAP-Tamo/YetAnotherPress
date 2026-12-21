<?php

namespace App\Services;

use App\Models\ShowcaseSubmission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class UpdateCheckService
{
    public const APP_VERSION = '0.9.29-beta';
    public const VERSION_ENDPOINT = 'https://yetanotherpress.net/api/v1/version';
    public const CACHE_KEY = 'yap.latest_version_info';

    public static function currentVersion(): string
    {
        $paths = [
            base_path('VERSION'),
            base_path('../VERSION'),
        ];
        foreach ($paths as $p) {
            if (is_file($p)) {
                $v = ltrim(trim((string) file_get_contents($p)), 'vV');
                if ($v !== '') {
                    // Use whichever is higher between file and compiled code constant
                    return version_compare($v, self::APP_VERSION, '>=') ? $v : self::APP_VERSION;
                }
            }
        }
        return self::APP_VERSION;
    }

    /**
     * Check official yetanotherpress.net for newer releases (non-official self-hosted sites only).
     */
    public static function check(bool $force = false): array
    {
        $current = self::currentVersion();
        if (ShowcaseSubmission::isOfficialHost()) {
            return [
                'is_official' => true,
                'current' => $current,
                'latest' => $current,
                'has_update' => false,
                'downloads_url' => 'https://yetanotherpress.net/downloads',
                'releases_url' => 'https://github.com/YAP-Tamo/YetAnotherPress/releases',
                'checked_at' => now()->toIso8601String(),
                'ok' => true,
            ];
        }

        if ($force) {
            Cache::forget(self::CACHE_KEY);
        }

        $remote = Cache::remember(self::CACHE_KEY, 43200, function () {
            try {
                $endpoint = rtrim((string) config('yetanotherpress.official_showcase_url', 'https://yetanotherpress.net'), '/') . '/api/v1/version';
                $res = Http::timeout(3)->acceptJson()->get($endpoint);
                if ($res->successful()) {
                    $j = $res->json();
                    if (!empty($j['version'])) {
                        return [
                            'ok' => true,
                            'latest' => ltrim(trim((string) $j['version']), 'vV'),
                            'downloads_url' => (string) ($j['downloads_url'] ?? 'https://yetanotherpress.net/downloads'),
                            'releases_url' => (string) ($j['releases_url'] ?? 'https://github.com/YAP-Tamo/YetAnotherPress/releases'),
                            'checked_at' => now()->toIso8601String(),
                        ];
                    }
                }
            } catch (\Throwable) {
                // Fail silently so admin console never slows down or errors if offline
            }
            return [
                'ok' => false,
                'latest' => null,
                'downloads_url' => 'https://yetanotherpress.net/downloads',
                'releases_url' => 'https://github.com/YAP-Tamo/YetAnotherPress/releases',
                'checked_at' => now()->toIso8601String(),
            ];
        });

        $latest = $remote['latest'] ?: $current;
        $hasUpdate = !empty($remote['ok']) && version_compare($latest, $current, '>');

        return [
            'is_official' => false,
            'current' => $current,
            'latest' => $latest,
            'has_update' => $hasUpdate,
            'downloads_url' => $remote['downloads_url'],
            'releases_url' => $remote['releases_url'],
            'checked_at' => $remote['checked_at'],
            'ok' => !empty($remote['ok']),
        ];
    }
}
