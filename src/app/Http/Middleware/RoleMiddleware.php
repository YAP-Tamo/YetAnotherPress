<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (!$user || !$user->is_active) {
            auth()->logout();
            return redirect()->route('admin.login')->with('error', 'アカウントが無効です。');
        }

        if (!empty($roles) && !in_array($user->role, $roles, true)) {
            abort(403, 'この操作を行う権限がありません。');
        }

        return $next($request);
    }
}
