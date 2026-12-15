<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenMiddleware
{
    public function handle(Request $request, Closure $next, ?string $requiredScope = null): Response
    {
        $mode = SiteSetting::getValue('security_mode', 'normal');
        if ($mode === 'lockdown') {
            return response()->json([
                'ok' => false,
                'error' => 'Site is currently in emergency lockdown mode.',
            ], 503);
        }
        if ($mode === 'read_only' && !in_array($request->method(), ['GET', 'HEAD'], true)) {
            return response()->json([
                'ok' => false,
                'error' => 'Site is currently in read-only security mode.',
            ], 503);
        }

        $plain = $request->bearerToken() ?: (string) $request->header('X-API-Key', '');
        $plain = trim($plain);
        if ($plain === '' || !str_starts_with($plain, 'yap_live_')) {
            return response()->json([
                'ok' => false,
                'error' => 'Missing or invalid API key. Provide Authorization: Bearer yap_live_... header.',
            ], 401);
        }

        $token = ApiToken::with('user')
            ->where('token_hash', ApiToken::hashToken($plain))
            ->first();

        if (!$token || !$token->isActive() || !$token->user || !$token->user->is_active) {
            SecurityLog::record('api_auth_failed', 'warning', [
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);
            return response()->json([
                'ok' => false,
                'error' => 'API key is invalid, expired, or revoked.',
            ], 401);
        }

        if (!$token->isIpAllowed($request->ip())) {
            SecurityLog::record('api_ip_denied', 'warning', [
                'token_id' => $token->id,
                'ip' => $request->ip(),
            ]);
            return response()->json([
                'ok' => false,
                'error' => 'Access denied from this IP address.',
            ], 403);
        }

        if ($requiredScope && !$token->hasScope($requiredScope)) {
            return response()->json([
                'ok' => false,
                'error' => "Insufficient scope. Required: {$requiredScope}",
            ], 403);
        }

        auth()->setUser($token->user);
        $request->attributes->set('api_token', $token);

        $token->forceFill([
            'last_used_at' => now(),
            'last_used_ip' => $request->ip(),
        ])->save();

        return $next($request);
    }
}
