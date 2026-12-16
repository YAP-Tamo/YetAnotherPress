<?php

use App\Http\Controllers\Api\ShowcaseApiController;
use App\Http\Controllers\Api\V1\AiApiController;
use App\Http\Controllers\Api\V1\CommentApiController;
use App\Http\Controllers\Api\V1\DownloadApiController;
use App\Http\Controllers\Api\V1\MediaApiController;
use App\Http\Controllers\Api\V1\OpenApiController;
use App\Http\Controllers\Api\V1\PostApiController;
use App\Http\Controllers\Api\V1\TaxonomyApiController;
use App\Http\Controllers\Api\V1\ThemeApiController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['throttle:60,1'])->group(function () {
    // Public OpenAPI 3.1 schema for AI agents, n8n, Dify, MCP bridges
    Route::get('/openapi.json', [OpenApiController::class, 'schema']);

    // Public latest version endpoint for self-hosted YetAnotherPress update checks
    Route::get('/version', function () {
        $ver = \App\Services\UpdateCheckService::currentVersion();
        return response()->json([
            'ok' => true,
            'version' => $ver,
            'tag' => 'v' . $ver,
            'downloads_url' => 'https://yetanotherpress.net/downloads',
            'releases_url' => 'https://github.com/YAP-Tamo/YetAnotherPress/releases',
        ]);
    });

    // Stripe Webhook (HMAC-SHA256 signature verified inside ShopController)
    Route::post('/stripe/webhook', [ShopController::class, 'stripeWebhook']);

    // Official Showcase Self-Registration API (domain ownership challenge verified)
    Route::post('/showcase/challenge', [ShowcaseApiController::class, 'challenge'])->middleware('throttle:10,1');
    Route::post('/showcase/submit', [ShowcaseApiController::class, 'submit'])->middleware('throttle:5,1');
    Route::post('/showcase/status', [ShowcaseApiController::class, 'status'])->middleware('throttle:20,1');
    Route::post('/showcase/withdraw', [ShowcaseApiController::class, 'withdraw'])->middleware('throttle:10,1');

    // Key verification & site info
    Route::get('/me', [PostApiController::class, 'me'])->middleware('api.token');
    Route::get('/languages', [PostApiController::class, 'languages']);

    // Phase A: Posts, Pages, Categories, Tags
    Route::get('/posts', [PostApiController::class, 'index'])->middleware('api.token:posts:read');
    Route::get('/posts/{post}', [PostApiController::class, 'show'])->middleware('api.token:posts:read');
    Route::post('/posts', [PostApiController::class, 'store'])->middleware('api.token:posts:write');
    Route::put('/posts/{post}', [PostApiController::class, 'update'])->middleware('api.token:posts:write');
    Route::patch('/posts/{post}', [PostApiController::class, 'update'])->middleware('api.token:posts:write');
    Route::delete('/posts/{post}', [PostApiController::class, 'destroy'])->middleware('api.token:posts:publish');
    Route::post('/posts/{post}/translate', [PostApiController::class, 'translate'])->middleware(['api.token:ai:use', 'throttle:15,1']);

    Route::get('/categories', [TaxonomyApiController::class, 'categories'])->middleware('api.token:posts:read');
    Route::post('/categories', [TaxonomyApiController::class, 'storeCategory'])->middleware('api.token:posts:write');
    Route::get('/tags', [TaxonomyApiController::class, 'tags'])->middleware('api.token:posts:read');
    Route::post('/tags', [TaxonomyApiController::class, 'storeTag'])->middleware('api.token:posts:write');

    // Phase B: Media Upload, Programmatic Image Transform, Downloads
    Route::get('/media', [MediaApiController::class, 'index'])->middleware('api.token:posts:read');
    Route::post('/media', [MediaApiController::class, 'store'])->middleware('api.token:media:write');
    Route::post('/media/{media}/transform', [MediaApiController::class, 'transform'])->middleware('api.token:media:write');
    Route::delete('/media/{media}', [MediaApiController::class, 'destroy'])->middleware('api.token:media:write');

    Route::get('/downloads', [DownloadApiController::class, 'index'])->middleware('api.token:posts:read');
    Route::post('/downloads', [DownloadApiController::class, 'store'])->middleware('api.token:downloads:write');
    Route::patch('/downloads/{download}', [DownloadApiController::class, 'update'])->middleware('api.token:downloads:write');
    Route::delete('/downloads/{download}', [DownloadApiController::class, 'destroy'])->middleware('api.token:downloads:write');

    // Phase C: Themes, Built-in Gemini/Nano Banana AI, Comments Moderation
    Route::get('/themes', [ThemeApiController::class, 'index'])->middleware('api.token:posts:read');
    Route::post('/themes', [ThemeApiController::class, 'store'])->middleware('api.token:theme:write');
    Route::post('/themes/{themeConfig}/rollback', [ThemeApiController::class, 'rollback'])->middleware('api.token:theme:write');

    Route::get('/ai/usage', [AiApiController::class, 'usage'])->middleware('api.token:ai:use');
    Route::post('/ai/assist-post', [AiApiController::class, 'assistPost'])->middleware(['api.token:ai:use', 'throttle:20,1']);
    Route::post('/ai/generate-image', [AiApiController::class, 'generateImage'])->middleware(['api.token:ai:use', 'throttle:10,1']);
    Route::post('/ai/suggest-theme', [AiApiController::class, 'suggestTheme'])->middleware(['api.token:ai:use', 'throttle:15,1']);

    Route::get('/comments', [CommentApiController::class, 'index'])->middleware('api.token:comments:moderate');
    Route::patch('/comments/{comment}', [CommentApiController::class, 'update'])->middleware('api.token:comments:moderate');
    Route::delete('/comments/{comment}', [CommentApiController::class, 'destroy'])->middleware('api.token:comments:moderate');
});
