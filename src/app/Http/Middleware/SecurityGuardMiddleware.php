<?php

namespace App\Http\Middleware;

use App\Models\RedirectRule;
use App\Models\SecurityLog;
use App\Models\SecurityRule;
use App\Models\SiteSetting;
use App\Services\AdManager;
use Closure;
use Illuminate\Http\Request;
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

        // 2. Evaluate Emergency Response Mode (normal | read_only | lockdown)
        $mode = 'normal';
        $strictCsp = false;
        try {
            $mode = (string) SiteSetting::getValue('security_mode', 'normal');
            $strictCsp = SiteSetting::getValue('strict_csp', '0') === '1';
        } catch (\Throwable $e) {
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
