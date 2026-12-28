<?php

namespace App\Http\Middleware;

use App\Models\RedirectRule;
use App\Models\SecurityLog;
use App\Models\SecurityRule;
use App\Models\SiteSetting;
use App\Services\AdManager;
use App\Services\IpMatcher;
use App\Services\NotificationDispatcher;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class SecurityGuardMiddleware
{
    public static function resolveClientIp(?Request $request = null): string
    {
        $request = $request ?? request();
        if (!$request) {
            return '';
        }
        $cfIp = trim((string) $request->header('CF-Connecting-IP', ''));
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }
        return (string) $request->ip();
    }

    /**
     * Built-in honeypot/decoy probe paths that never exist on a clean YetAnotherPress site.
     * When ADMIN_PATH is customized away from "admin", /admin and /admin/login automatically join.
     *
     * @return array<int, string>
     */
    public static function decoyPaths(): array
    {
        $paths = [
            '/wp-login.php',
            '/wp-admin',
            '/xmlrpc.php',
            '/wp-config.php',
            '/wp-includes',
            '/phpmyadmin',
            '/pma',
            '/myadmin',
            '/.env',
            '/.git/config',
            '/.git/head',
            '/vendor/phpunit',
            '/cgi-bin',
            '/admin.php',
            '/administrator/index.php',
            '/boaform/admin',
            '/solr/admin',
        ];

        $adminPath = trim((string) config('yetanotherpress.admin_path', 'admin'), '/');
        if ($adminPath !== '' && strtolower($adminPath) !== 'admin') {
            array_unshift($paths, '/admin/login', '/admin');
        }

        return $paths;
    }

    public static function matchesDecoyPath(string $path): ?string
    {
        $norm = '/' . ltrim(strtolower(rawurldecode($path)), '/');
        foreach (self::decoyPaths() as $decoy) {
            if ($norm === $decoy || str_starts_with($norm, $decoy . '/')) {
                return $decoy;
            }
        }

        return null;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $ip = self::resolveClientIp($request);
        $ua = (string) $request->userAgent();
        $path = '/' . ltrim($request->path(), '/');
        $adminPrefix = '/' . ltrim((string) config('yetanotherpress.admin_path', 'admin'), '/');
        $isAdminArea = $path === $adminPrefix || str_starts_with($path, $adminPrefix . '/');

        // 1. Evaluate dynamic WAF rules (cached)
        $blockedRule = null;
        try {
            $rules = SecurityRule::activeCached();
            foreach ($rules as $rule) {
                $matched = match ($rule->rule_type) {
                    'ip_block' => $ip === trim($rule->pattern),
                    'ua_block' => $rule->pattern !== '' && stripos($ua, $rule->pattern) !== false,
                    'path_block' => $rule->pattern !== '' && stripos($path, $rule->pattern) !== false,
                    default => false,
                };
                if ($matched) {
                    $blockedRule = $rule;
                    break;
                }
            }
        } catch (\Throwable $e) {
            // Allow boot before migrations exist
        }

        if ($blockedRule !== null) {
            SecurityLog::record('blocked_request', 'warning', [
                'rule_id' => $blockedRule->id,
                'rule_type' => $blockedRule->rule_type,
                'pattern' => $blockedRule->pattern,
                'reason' => $blockedRule->reason,
            ]);
            abort(403, 'Access denied by YetAnotherPress Security Guard.');
        }

        // 2. Evaluate Emergency Response Mode, Admin IP Allowlist & Decoy Trap
        $mode = 'normal';
        $strictCsp = false;
        $allowlistEnabled = false;
        $allowlistEntries = [];
        $decoyEnabled = false;
        $decoyThreshold = 3;
        $decoyBlockHours = 168;
        try {
            $mode = (string) SiteSetting::getValue('security_mode', 'normal');
            $strictCsp = SiteSetting::getValue('strict_csp', '0') === '1';
            $allowlistEnabled = SiteSetting::getValue('admin_ip_allowlist_enabled', '0') === '1';
            $rawAllowlist = trim((string) SiteSetting::getValue('admin_ip_allowlist', ''))
                . "\n" . trim((string) config('yetanotherpress.admin_ip_allowlist', ''));
            $allowlistEntries = IpMatcher::parseList($rawAllowlist);
            $decoyEnabled = SiteSetting::getValue('decoy_trap_enabled', '0') === '1';
            $decoyThreshold = max(1, min(20, (int) SiteSetting::getValue('decoy_trap_threshold', '3')));
            $decoyBlockHours = max(0, min(8760, (int) SiteSetting::getValue('decoy_trap_block_hours', '168')));
        } catch (\Throwable $e) {
        }

        // 2.1 Admin IP Allowlist (blocks non-allowlisted IPs from accessing admin routes)
        if ($isAdminArea && $allowlistEnabled && !empty($allowlistEntries)) {
            if (!IpMatcher::matches($ip, $allowlistEntries)) {
                SecurityLog::record('admin_ip_blocked', 'warning', [
                    'client_ip' => $ip,
                    'reason' => 'admin_ip_allowlist',
                ]);
                abort(403, 'Admin access restricted by IP allowlist.');
            }
        }

        // 2.2 Decoy Trap & Auto-WAF Blocking for Probe Bots
        if (!$isAdminArea && $decoyEnabled && $ip !== '') {
            $matchedDecoy = self::matchesDecoyPath($path);
            if ($matchedDecoy !== null) {
                $isExempt = auth()->check()
                    || IpMatcher::isPrivateOrLoopback($ip)
                    || (!empty($allowlistEntries) && IpMatcher::matches($ip, $allowlistEntries));

                $cacheKey = 'yap:decoy:' . md5($ip);
                $hits = 1;
                try {
                    if (!Cache::has($cacheKey)) {
                        Cache::put($cacheKey, 1, now()->addMinutes(10));
                        $hits = 1;
                    } else {
                        $hits = (int) Cache::increment($cacheKey);
                    }
                } catch (\Throwable $e) {
                }

                SecurityLog::record('decoy_probe', 'warning', [
                    'path' => $path,
                    'decoy' => $matchedDecoy,
                    'hits' => $hits,
                    'threshold' => $decoyThreshold,
                    'exempt' => $isExempt,
                ]);

                if (!$isExempt && $hits >= $decoyThreshold) {
                    try {
                        $alreadyExists = SecurityRule::where('rule_type', 'ip_block')
                            ->where('pattern', $ip)
                            ->where('is_active', true)
                            ->where(function ($q) {
                                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                            })
                            ->exists();

                        if (!$alreadyExists) {
                            SecurityRule::create([
                                'rule_type' => 'ip_block',
                                'pattern' => $ip,
                                'reason' => mb_substr("Auto-WAF: Decoy trap ({$matchedDecoy}, {$hits} hits)", 0, 250),
                                'is_active' => true,
                                'expires_at' => $decoyBlockHours > 0 ? now()->addHours($decoyBlockHours) : null,
                                'created_by' => null,
                            ]);
                            SecurityRule::clearCache();
                        }

                        SecurityLog::record('decoy_auto_blocked', 'critical', [
                            'path' => $path,
                            'decoy' => $matchedDecoy,
                            'hits' => $hits,
                            'block_hours' => $decoyBlockHours,
                        ]);

                        NotificationDispatcher::dispatch('security_alert', [
                            'headline' => '🛡️ デコイ罠により攻撃ボットIPを自動WAF遮断しました',
                            'title' => "IP: {$ip} ({$matchedDecoy})",
                            'color' => 0xEF4444,
                            'fields' => [
                                ['name' => '遮断IP', 'value' => $ip, 'inline' => true],
                                ['name' => '検知パス', 'value' => $path, 'inline' => true],
                                ['name' => '検知回数（10分以内）', 'value' => "{$hits} / {$decoyThreshold} 回", 'inline' => true],
                                ['name' => '遮断期間', 'value' => $decoyBlockHours > 0 ? "{$decoyBlockHours} 時間" : '無期限', 'inline' => true],
                                ['name' => 'User-Agent', 'value' => mb_substr($ua ?: '—', 0, 120), 'inline' => false],
                            ],
                        ]);
                    } catch (\Throwable $e) {
                    }

                    abort(403, 'Access denied by YetAnotherPress Security Guard.');
                }

                abort(404);
            }
        }

        if ($mode === 'lockdown' && !$isAdminArea && !auth()->check()) {
            return response()->view('errors.lockdown', [], 503);
        }

        if ($mode === 'read_only' && !$isAdminArea && !$request->isMethodSafe()) {
            SecurityLog::record('blocked_request', 'info', ['reason' => 'read_only_mode']);
            return back()->with('error', '現在サイトはセキュリティ保護（読み取り専用モード）のため、投稿・送信を一時停止しています。');
        }

        // 2.5 Evaluate SEO 301 Redirects (WordPress legacy URLs -> YAP URLs)
        if (!$isAdminArea && $request->isMethod('GET')) {
            try {
                $map = RedirectRule::allCachedMap();
                if (!empty($map)) {
                    $candidates = [];
                    if ($request->path() === '/' && $request->filled('p')) {
                        $candidates[] = '/?p=' . (int) $request->query('p');
                    }
                    $norm = '/' . trim($request->path(), '/');
                    $candidates[] = $norm;
                    $candidates[] = rtrim($norm, '/') . '/';

                    foreach ($candidates as $cand) {
                        if (isset($map[$cand])) {
                            $hit = $map[$cand];
                            RedirectRule::where('id', $hit['id'])->increment('hits');
                            return redirect($hit['target'], $hit['code']);
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $response = $next($request);

        // 3. Apply hardened security headers
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($strictCsp && !$isAdminArea) {
            $response->headers->set(
                'Content-Security-Policy',
                AdManager::buildCspHeader()
            );
        }

        return $response;
    }
}
