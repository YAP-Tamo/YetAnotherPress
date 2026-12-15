<?php

namespace App\Http\Middleware;

use App\Services\AdminLocale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminPrefix = trim((string) env('ADMIN_PATH', 'admin'), '/');
        if ($request->is($adminPrefix) || $request->is($adminPrefix . '/*')) {
            app()->setLocale(AdminLocale::current());
        }

        return $next($request);
    }
}
