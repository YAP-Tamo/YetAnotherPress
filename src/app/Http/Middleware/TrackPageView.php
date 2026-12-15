<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use App\Models\Post;
use App\Services\TranslationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackPageView
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if (!$request->isMethod('GET')) {
                return $response;
            }
            if ($response->getStatusCode() !== 200) {
                return $response;
            }
            $ct = (string) $response->headers->get('Content-Type', '');
            if ($ct !== '' && !str_contains(strtolower($ct), 'text/html')) {
                return $response;
            }

            $path = '/' . ltrim($request->path(), '/');
            $adminPrefix = '/' . trim((string) env('ADMIN_PATH', 'admin'), '/');

            if (
                $path === $adminPrefix
                || str_starts_with($path, $adminPrefix . '/')
                || str_starts_with($path, '/api/')
                || str_starts_with($path, '/up')
                || str_starts_with($path, '/storage/')
                || str_starts_with($path, '/images/')
                || str_starts_with($path, '/brochures/')
                || str_starts_with($path, '/build/')
                || preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|ico|webp|pdf|zip|xml|txt|json|woff2?)$/i', $path)
            ) {
                return $response;
            }

            $supported = array_keys(TranslationService::LANGUAGES);
            $segments = array_values(array_filter(explode('/', trim($path, '/'))));
            $lang = TranslationService::defaultLang();
            $normalizedSegments = $segments;

            if (!empty($segments) && in_array($segments[0], $supported, true)) {
                $lang = $segments[0];
                array_shift($normalizedSegments);
            }

            $postId = null;
            if (count($normalizedSegments) >= 2 && in_array($normalizedSegments[0], ['post', 'page'], true)) {
                $slug = $normalizedSegments[1];
                $postId = Cache::remember("yap.pv_slug.{$slug}", 600, function () use ($slug) {
                    return Post::where('slug', $slug)->value('id');
                });
            }

            $refererHost = null;
            $ref = (string) $request->headers->get('referer', '');
            if ($ref !== '') {
                $parsedHost = strtolower((string) parse_url($ref, PHP_URL_HOST));
                $selfHost = strtolower((string) $request->getHost());
                if ($parsedHost !== '' && $parsedHost !== $selfHost) {
                    $refererHost = mb_substr($parsedHost, 0, 120);
                }
            }

            $today = now()->toDateString();
            $ua = (string) $request->userAgent();
            $key = (string) config('app.key', 'yap');
            $visitorHash = substr(hash_hmac('sha256', ($request->ip() ?? '') . '|' . $ua . '|' . $today, $key), 0, 16);

            PageView::create([
                'viewed_date' => $today,
                'lang' => $lang,
                'post_id' => $postId,
                'path' => mb_substr($path, 0, 255),
                'referer_host' => $refererHost,
                'visitor_hash' => $visitorHash,
                'is_bot' => PageView::isBotUserAgent($ua),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Never interrupt public page rendering
        }

        return $response;
    }
}
