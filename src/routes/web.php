<?php

use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AiController;
use App\Http\Controllers\Admin\ApiTokenController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ChatAdminController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\Admin\CorporateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DownloadController;
use App\Http\Controllers\Admin\FileSubmissionAdminController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PollController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\SecurityCenterController;
use App\Http\Controllers\Admin\ShowcaseController;
use App\Http\Controllers\Admin\ShopController as AdminShopController;
use App\Http\Controllers\Admin\TaxonomyController;
use App\Http\Controllers\Admin\ThemeStudioController;
use App\Http\Controllers\Admin\TotpController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\SitePackageController;
use App\Http\Controllers\Admin\WordPressImportController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\FileSubmissionController;
use App\Http\Controllers\PollPublicController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

$adminPath = config('yetanotherpress.admin_path', 'admin');

Route::get('/api/docs', function () {
    return response()->view('api-docs')
        ->header('Content-Security-Policy', "default-src 'self' https://cdn.jsdelivr.net https://fonts.googleapis.com https://fonts.gstatic.com data: blob:; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; connect-src 'self' https:;");
})->name('api.docs');

// Public Blog
Route::get('/', [BlogController::class, 'index'])->name('blog.index');
Route::get('/post/{slug}', [BlogController::class, 'showPost'])->name('blog.post');
Route::post('/post/{slug}/comments', [BlogController::class, 'storeComment'])
    ->middleware('throttle:6,1')
    ->name('blog.comment.store');
Route::get('/page/{slug}', [BlogController::class, 'showPage'])->name('blog.page');
Route::post('/page/{slug}/comments', [BlogController::class, 'storePageComment'])
    ->middleware('throttle:6,1')
    ->name('blog.page.comment.store');
Route::get('/category/{slug}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/tag/{slug}', [BlogController::class, 'tag'])->name('blog.tag');
Route::get('/search', [BlogController::class, 'search'])->name('blog.search');
Route::get('/feed.xml', [BlogController::class, 'feed'])->name('blog.feed');
Route::get('/sitemap.xml', [BlogController::class, 'sitemap'])->name('blog.sitemap');
Route::get('/ads.txt', [BlogController::class, 'adsTxt'])->name('blog.ads_txt');
Route::get('/llms.txt', [BlogController::class, 'llmsTxt'])->name('blog.llms_txt');
Route::get('/indexnow-key.txt', [BlogController::class, 'indexNowKeyTxt'])->name('blog.indexnow_key');
Route::get('/.well-known/yap-showcase-verify.txt', function () {
    $token = (string) \Illuminate\Support\Facades\Cache::get('yap.showcase_verify_token', '');
    if ($token === '') {
        abort(404);
    }
    return response($token, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store']);
});
Route::get('/downloads', [BlogController::class, 'downloads'])->name('blog.downloads');
Route::get('/survey/{slug}', [PollPublicController::class, 'show'])->name('polls.show');
Route::post('/polls/{poll}/vote', [PollPublicController::class, 'vote'])->middleware('throttle:20,1')->name('polls.vote');
Route::post('/downloads/{slug}/file', [BlogController::class, 'downloadFile'])
    ->middleware('throttle:30,1')
    ->name('blog.downloads.file');
Route::get('/downloads/{slug}/file', [BlogController::class, 'downloadFileRedirect'])
    ->middleware('throttle:30,1')
    ->name('blog.downloads.file.get');
Route::post('/downloads/{slug}/lead', [BlogController::class, 'captureDownloadLead'])
    ->middleware('throttle:10,1')
    ->name('blog.downloads.lead');
Route::get('/news', [BlogController::class, 'news'])->name('blog.news');
Route::get('/contact', [BlogController::class, 'showContact'])->name('blog.contact');
Route::post('/contact', [BlogController::class, 'storeContact'])
    ->middleware('throttle:6,1')
    ->name('blog.contact.store');

// Community Chat Corner (6-layer auto-moderated chat)
Route::get('/chat', [ChatController::class, 'index'])->name('blog.chat.index');
Route::get('/chat/{slug}', [ChatController::class, 'show'])->name('blog.chat.show');
Route::get('/chat/{slug}/messages', [ChatController::class, 'pollMessages'])
    ->middleware('throttle:60,1')
    ->name('blog.chat.poll');
Route::post('/chat/{slug}/messages', [ChatController::class, 'storeMessage'])
    ->middleware('throttle:15,1')
    ->name('blog.chat.store');

// Safe Reader File Submissions (Quarantine + Automated Security Scan + Admin Approval)
Route::get('/submit', [FileSubmissionController::class, 'create'])->name('blog.submit.create');
Route::post('/submit', [FileSubmissionController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('blog.submit.store');

// Privacy-First Online Reservations
Route::get('/reserve', [ReservationController::class, 'index'])->name('reserve.index');
Route::get('/reserve/lookup', [ReservationController::class, 'lookupForm'])->name('reserve.lookup');
Route::post('/reserve/lookup', [ReservationController::class, 'lookup'])
    ->middleware('throttle:10,1')
    ->name('reserve.lookup.post');
Route::post('/reserve/cancel', [ReservationController::class, 'cancel'])
    ->middleware('throttle:10,1')
    ->name('reserve.cancel');
Route::get('/reserve/{slug}', [ReservationController::class, 'show'])->name('reserve.show');
Route::get('/reserve/{slug}/slots', [ReservationController::class, 'slots'])->name('reserve.slots');
Route::post('/reserve/{slug}', [ReservationController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('reserve.store');

// Secure Shop (Zero-Card-Touch Stripe Checkout)
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{slug}', [ShopController::class, 'show'])->name('shop.show');
Route::get('/cart', [ShopController::class, 'cart'])->name('shop.cart');
Route::post('/cart/add', [ShopController::class, 'addToCart'])->name('shop.cart.add');
Route::post('/cart/remove', [ShopController::class, 'removeFromCart'])->name('shop.cart.remove');
Route::post('/cart/checkout', [ShopController::class, 'checkout'])
    ->middleware('throttle:10,1')
    ->name('shop.checkout');
Route::get('/shop/order/{orderNumber}', [ShopController::class, 'showOrder'])->name('shop.order.show');
Route::get('/shop/order/{orderNumber}/download/{downloadId}', [ShopController::class, 'downloadDigital'])->name('shop.order.download');

// Multilingual Public Blog Routes (en, zh, ko, es, fr, de, pt, it, ru)
Route::prefix('{lang}')
    ->whereIn('lang', ['ja', 'en', 'zh', 'zh-tw', 'ko', 'es', 'fr', 'de', 'pt', 'it', 'ru'])
    ->group(function () {
        Route::get('/', [BlogController::class, 'index']);
        Route::get('/post/{slug}', [BlogController::class, 'showPost']);
        Route::get('/page/{slug}', [BlogController::class, 'showPage']);
        Route::get('/category/{slug}', [BlogController::class, 'category']);
        Route::get('/tag/{slug}', [BlogController::class, 'tag']);
        Route::get('/search', [BlogController::class, 'search']);
        Route::get('/downloads', [BlogController::class, 'downloads']);
        Route::get('/survey/{slug}', [PollPublicController::class, 'show']);
        Route::get('/news', [BlogController::class, 'news']);
        Route::get('/contact', [BlogController::class, 'showContact']);
        Route::get('/chat', [ChatController::class, 'index']);
        Route::get('/chat/{slug}', [ChatController::class, 'show']);
        Route::get('/submit', [FileSubmissionController::class, 'create']);
        Route::get('/reserve', [ReservationController::class, 'index']);
        Route::get('/reserve/lookup', [ReservationController::class, 'lookupForm']);
        Route::post('/reserve/lookup', [ReservationController::class, 'lookup'])->middleware('throttle:10,1');
        Route::post('/reserve/cancel', [ReservationController::class, 'cancel'])->middleware('throttle:10,1');
        Route::get('/reserve/{slug}', [ReservationController::class, 'show']);
        Route::get('/reserve/{slug}/slots', [ReservationController::class, 'slots']);
        Route::post('/reserve/{slug}', [ReservationController::class, 'store'])->middleware('throttle:6,1');
    });

// Admin Auth (dynamic ADMIN_PATH prefix)
Route::prefix($adminPath)->group(function () {
    Route::get('/locale/{lang}', function (string $lang) {
        if (in_array($lang, array_keys(\App\Services\TranslationService::LANGUAGES), true)) {
            session(['admin_locale' => $lang]);
            return back()->withCookie(cookie('yap_admin_locale', $lang, 60 * 24 * 365));
        }
        return back();
    })->name('admin.locale.switch');
    Route::get('/theme/{theme}', function (string $theme) {
        if (array_key_exists($theme, \App\Models\SiteSetting::adminThemes())) {
            \App\Models\SiteSetting::setValue('admin_theme', $theme);
        }
        return back();
    })->middleware('auth')->name('admin.theme.switch');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('admin.login.post');
    Route::get('/2fa/challenge', [AuthController::class, 'show2faChallenge'])->name('admin.2fa.challenge');
    Route::post('/2fa/challenge', [AuthController::class, 'verify2faChallenge'])
        ->middleware('throttle:5,1')
        ->name('admin.2fa.verify');
    Route::post('/logout', [AuthController::class, 'logout'])
        ->middleware('auth')
        ->name('admin.logout');
});

// Admin Panel (dynamic ADMIN_PATH prefix)
Route::prefix($adminPath)->name('admin.')->middleware(['auth', 'role:admin,designer,editor,author'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Personal 2FA (TOTP) Setup
    Route::get('/2fa', [TotpController::class, 'index'])->name('2fa.setup');
    Route::post('/2fa/enable', [TotpController::class, 'enable'])->name('2fa.enable');
    Route::post('/2fa/disable', [TotpController::class, 'disable'])->name('2fa.disable');

    // Posts & Pages
    Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
    Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::post('/posts/{post}/revisions/{revision}/restore', [PostController::class, 'restoreRevision'])->name('posts.revisions.restore');
    Route::post('/posts/{post}/translate', [PostController::class, 'translate'])
        ->middleware('throttle:30,1')
        ->name('posts.translate');
    Route::post('/markdown-preview', [PostController::class, 'previewMarkdown'])->name('markdown.preview');

    // AI Article Assistant (available to all authors/editors)
    Route::post('/ai/assist-post', [AiController::class, 'assistPost'])
        ->middleware('throttle:20,1')
        ->name('ai.assist_post');
    Route::post('/ai/build-prompt', [AiController::class, 'buildPrompt'])
        ->name('ai.build_prompt');
    Route::post('/ai/generate-image', [AiController::class, 'generateImage'])
        ->middleware('throttle:10,1')
        ->name('ai.generate_image');
    Route::post('/ai/generate-visual', [AiController::class, 'generateVisualData'])
        ->middleware('throttle:20,1')
        ->name('ai.generate_visual');

    // Taxonomy
    Route::get('/taxonomy', [TaxonomyController::class, 'index'])->name('taxonomy.index');
    Route::post('/categories', [TaxonomyController::class, 'storeCategory'])->name('categories.store');
    Route::delete('/categories/{category}', [TaxonomyController::class, 'destroyCategory'])->name('categories.destroy');
    Route::post('/tags', [TaxonomyController::class, 'storeTag'])->name('tags.store');
    Route::delete('/tags/{tag}', [TaxonomyController::class, 'destroyTag'])->name('tags.destroy');

    // Media Library
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::post('/media/asset', [MediaController::class, 'storeAsset'])->name('media.asset');
    Route::post('/media/settings', [MediaController::class, 'updateSettings'])->name('media.settings');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

    // Game & Software Downloads
    Route::get('/downloads', [DownloadController::class, 'index'])->name('downloads.index');
    Route::post('/downloads', [DownloadController::class, 'store'])->name('downloads.store');
    Route::post('/downloads/{download}/toggle', [DownloadController::class, 'toggle'])->name('downloads.toggle');
    Route::delete('/downloads/{download}', [DownloadController::class, 'destroy'])->name('downloads.destroy');

    // Comments Moderation (admin & editor)
    Route::middleware('role:admin,editor')->group(function () {
        Route::get('/comments', [CommentController::class, 'index'])->name('comments.index');
        Route::post('/comments/notification', [CommentController::class, 'updateNotification'])->name('comments.notification');
        Route::post('/comments/notification/test', [CommentController::class, 'testNotification'])->name('comments.notification.test');
        Route::post('/comments/{comment}/status', [CommentController::class, 'updateStatus'])->name('comments.status');
        Route::post('/comments/{comment}/block-ip', [CommentController::class, 'blockIpAndSpam'])->name('comments.block_ip');
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

        // Chat Corner Moderation
        Route::get('/chats', [ChatAdminController::class, 'index'])->name('chats.index');
        Route::post('/chats/rooms', [ChatAdminController::class, 'storeRoom'])->name('chats.rooms.store');
        Route::put('/chats/rooms/{room}', [ChatAdminController::class, 'updateRoom'])->name('chats.rooms.update');
        Route::delete('/chats/rooms/{room}', [ChatAdminController::class, 'destroyRoom'])->name('chats.rooms.destroy');
        Route::post('/chats/settings', [ChatAdminController::class, 'updateSettings'])->name('chats.settings');
        Route::post('/chats/messages/{message}/status', [ChatAdminController::class, 'updateMessageStatus'])->name('chats.messages.status');
        Route::delete('/chats/messages/{message}', [ChatAdminController::class, 'destroyMessage'])->name('chats.messages.destroy');
        Route::post('/chats/messages/{message}/block-ip', [ChatAdminController::class, 'blockIpAndDelete'])->name('chats.messages.block_ip');
    });

    // Visual Theme Studio (admin & designer)
    Route::middleware('role:admin,designer')->group(function () {
        Route::get('/studio', [ThemeStudioController::class, 'index'])->name('studio.index');
        Route::post('/studio/preview', [ThemeStudioController::class, 'preview'])->name('studio.preview');
        Route::post('/studio/ai-suggest', [ThemeStudioController::class, 'aiSuggest'])
            ->middleware('throttle:15,1')
            ->name('studio.ai_suggest');
        Route::post('/studio/publish', [ThemeStudioController::class, 'publish'])->name('studio.publish');
        Route::post('/studio/favicon', [ThemeStudioController::class, 'updateFavicon'])->name('studio.favicon');
        Route::post('/studio/upload-asset', [ThemeStudioController::class, 'uploadAsset'])->name('studio.upload_asset');
        Route::post('/studio/{themeConfig}/rollback', [ThemeStudioController::class, 'rollback'])->name('studio.rollback');
    });

    // Security Operations Center & Users (admin only)
    Route::middleware('role:admin')->group(function () {
        Route::post('/dashboard/dismiss-warnings', [DashboardController::class, 'dismissWarnings'])->name('dashboard.dismiss_warnings');
        Route::get('/security', [SecurityCenterController::class, 'index'])->name('security.index');
        Route::post('/security/audit', [SecurityCenterController::class, 'runAudit'])->name('security.audit');
        Route::post('/security/settings', [SecurityCenterController::class, 'updateSettings'])->name('security.settings');
        Route::post('/security/access-defense', [SecurityCenterController::class, 'updateAccessDefense'])->name('security.access_defense');
        Route::post('/security/quick-mode', [SecurityCenterController::class, 'quickMode'])->name('security.quick_mode');
        Route::post('/security/rules', [SecurityCenterController::class, 'storeRule'])->name('security.rules.store');
        Route::post('/security/rules/{rule}/toggle', [SecurityCenterController::class, 'toggleRule'])->name('security.rules.toggle');
        Route::delete('/security/rules/{rule}', [SecurityCenterController::class, 'destroyRule'])->name('security.rules.destroy');
        Route::post('/security/revoke-sessions', [SecurityCenterController::class, 'revokeOtherSessions'])->name('security.revoke_sessions');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications', [NotificationController::class, 'update'])->name('notifications.update');
        Route::post('/notifications/test/{channel}', [NotificationController::class, 'test'])
            ->middleware('throttle:10,1')
            ->name('notifications.test');

        // Reader File Submissions & Automated Security Scanner
        Route::get('/submissions', [FileSubmissionAdminController::class, 'index'])->name('submissions.index');
        Route::post('/submissions/settings', [FileSubmissionAdminController::class, 'updateSettings'])->name('submissions.settings');
        Route::get('/submissions/{submission}/inspect', [FileSubmissionAdminController::class, 'inspectDownload'])->name('submissions.inspect_download');
        Route::post('/submissions/{submission}/approve', [FileSubmissionAdminController::class, 'approve'])->name('submissions.approve');
        Route::post('/submissions/{submission}/reject', [FileSubmissionAdminController::class, 'reject'])->name('submissions.reject');
        Route::delete('/submissions/{submission}', [FileSubmissionAdminController::class, 'destroy'])->name('submissions.destroy');
        Route::post('/submissions/{submission}/block-ip', [FileSubmissionAdminController::class, 'blockIpAndDestroy'])->name('submissions.block_ip');

        Route::get('/ai', [AiController::class, 'index'])->name('ai.index');
        Route::post('/ai/settings', [AiController::class, 'updateSettings'])->name('ai.settings');
        Route::post('/ai/test', [AiController::class, 'testConnection'])->name('ai.test');
        Route::post('/ai/translate-site', [AiController::class, 'translateSite'])
            ->middleware('throttle:20,1')
            ->name('ai.translate_site');

        Route::get('/api-tokens', [ApiTokenController::class, 'index'])->name('api_tokens.index');
        Route::post('/api-tokens', [ApiTokenController::class, 'store'])->name('api_tokens.store');
        Route::post('/api-tokens/{apiToken}/revoke', [ApiTokenController::class, 'revoke'])->name('api_tokens.revoke');
        Route::delete('/api-tokens/{apiToken}', [ApiTokenController::class, 'destroy'])->name('api_tokens.destroy');

        Route::get('/ads', [AdController::class, 'index'])->name('ads.index');
        Route::post('/ads/settings', [AdController::class, 'updateSettings'])->name('ads.settings');
        Route::post('/ads/promo', [AdController::class, 'updatePromo'])->name('ads.promo');
        Route::post('/ads', [AdController::class, 'store'])->name('ads.store');
        Route::post('/ads/{adUnit}/toggle', [AdController::class, 'toggle'])->name('ads.toggle');
        Route::delete('/ads/{adUnit}', [AdController::class, 'destroy'])->name('ads.destroy');

        Route::get('/import-wp', [WordPressImportController::class, 'index'])->name('import_wp.index');
        Route::post('/import-wp', [WordPressImportController::class, 'handle'])->name('import_wp.handle');
        Route::delete('/import-wp/redirects/{redirectRule}', [WordPressImportController::class, 'destroyRedirect'])->name('import_wp.redirect_destroy');

        // Site & Template Export / Import (.yap-pack.zip)
        Route::get('/packages', [SitePackageController::class, 'index'])->name('packages.index');
        Route::post('/packages/export', [SitePackageController::class, 'export'])->name('packages.export');
        Route::post('/packages/preview', [SitePackageController::class, 'previewImport'])->name('packages.preview');
        Route::post('/packages/apply', [SitePackageController::class, 'applyImport'])->name('packages.apply');
        Route::post('/packages/cancel', [SitePackageController::class, 'cancelImport'])->name('packages.cancel');

        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/report', [AnalyticsController::class, 'report'])->name('analytics.report');
        Route::get('/analytics/csv', [AnalyticsController::class, 'exportCsv'])->name('analytics.csv');
        Route::post('/analytics/digest', [AnalyticsController::class, 'sendDigest'])->name('analytics.digest');

        Route::get('/polls', [PollController::class, 'index'])->name('polls.index');
        Route::post('/polls', [PollController::class, 'store'])->name('polls.store');
        Route::get('/polls/{poll}', [PollController::class, 'show'])->name('polls.show');
        Route::get('/polls/{poll}/csv', [PollController::class, 'exportCsv'])->name('polls.csv');
        Route::patch('/polls/{poll}/toggle', [PollController::class, 'toggle'])->name('polls.toggle');
        Route::delete('/polls/{poll}', [PollController::class, 'destroy'])->name('polls.destroy');

        Route::get('/corporate', [CorporateController::class, 'index'])->name('corporate.index');
        Route::post('/corporate/settings', [CorporateController::class, 'updateSettings'])->name('corporate.settings');
        Route::post('/corporate/starter-pages', [CorporateController::class, 'generateStarterPages'])->name('corporate.starter_pages');
        Route::post('/corporate/domains', [CorporateController::class, 'storeDomain'])->name('corporate.domains.store');
        Route::delete('/corporate/domains/{siteDomain}', [CorporateController::class, 'destroyDomain'])->name('corporate.domains.destroy');

        Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/csv', [InquiryController::class, 'exportCsv'])->name('inquiries.csv');
        Route::patch('/inquiries/{inquiry}', [InquiryController::class, 'update'])->name('inquiries.update');
        Route::delete('/inquiries/{inquiry}', [InquiryController::class, 'destroy'])->name('inquiries.destroy');

        Route::get('/shop', [AdminShopController::class, 'index'])->name('shop.index');
        Route::post('/shop/settings', [AdminShopController::class, 'updateSettings'])->name('shop.settings');
        Route::post('/shop/products', [AdminShopController::class, 'storeProduct'])->name('shop.products.store');
        Route::post('/shop/products/{product}/toggle', [AdminShopController::class, 'toggleProduct'])->name('shop.products.toggle');
        Route::delete('/shop/products/{product}', [AdminShopController::class, 'destroyProduct'])->name('shop.products.destroy');
        Route::patch('/shop/orders/{order}', [AdminShopController::class, 'updateOrder'])->name('shop.orders.update');

        Route::get('/reservations', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/services/create', [AdminReservationController::class, 'createService'])->name('reservations.services.create');
        Route::post('/reservations/services', [AdminReservationController::class, 'storeService'])->name('reservations.services.store');
        Route::get('/reservations/services/{service}/edit', [AdminReservationController::class, 'editService'])->name('reservations.services.edit');
        Route::put('/reservations/services/{service}', [AdminReservationController::class, 'updateService'])->name('reservations.services.update');
        Route::delete('/reservations/services/{service}', [AdminReservationController::class, 'destroyService'])->name('reservations.services.destroy');
        Route::post('/reservations/{reservation}/reveal', [AdminReservationController::class, 'revealPii'])->name('reservations.reveal');
        Route::post('/reservations/{reservation}/status', [AdminReservationController::class, 'updateStatus'])->name('reservations.status');
        Route::post('/reservations/{reservation}/shred', [AdminReservationController::class, 'shredOne'])->name('reservations.shred_one');
        Route::post('/reservations/shred-expired', [AdminReservationController::class, 'shredExpired'])->name('reservations.shred_expired');

        // Official Showcase Self-Registration & Moderation Queue
        Route::get('/showcase', [ShowcaseController::class, 'index'])->name('showcase.index');
        Route::post('/showcase/generate-draft', [ShowcaseController::class, 'generateDraft'])->middleware('throttle:10,1')->name('showcase.generate_draft');
        Route::post('/showcase/submit', [ShowcaseController::class, 'submit'])->middleware('throttle:5,1')->name('showcase.submit');
        Route::post('/showcase/status', [ShowcaseController::class, 'refreshStatus'])->name('showcase.status');
        Route::post('/showcase/withdraw', [ShowcaseController::class, 'withdraw'])->name('showcase.withdraw');
        Route::get('/showcase/reviews', [ShowcaseController::class, 'reviews'])->name('showcase.reviews');
        Route::post('/showcase/reviews/{submission}/approve', [ShowcaseController::class, 'approve'])->name('showcase.approve');
        Route::post('/showcase/reviews/{submission}/reject', [ShowcaseController::class, 'reject'])->name('showcase.reject');
        Route::delete('/showcase/reviews/{submission}', [ShowcaseController::class, 'destroy'])->name('showcase.destroy');

        // Manual version update check for self-hosted sites
        Route::post('/check-update', function () {
            $info = \App\Services\UpdateCheckService::check(true);
            if (!$info['ok']) {
                return back()->with('error', __('公式サイトからの最新バージョン確認に失敗しました。しばらくしてから再度お試しください。'));
            }
            if ($info['has_update']) {
                return back()->with('status', __('新バージョン v:latest が公開されています！（現在: v:current）公式サイトのダウンロードページまたは GitHub から更新してください。', ['latest' => $info['latest'], 'current' => $info['current']]));
            }
            return back()->with('status', __('最新バージョン（v:current）をご利用中です。', ['current' => $info['current']]));
        })->name('check_update');
    });
});

// Fallback for SEO 301 Redirects (legacy WordPress permalinks like /2024/05/slug/)
Route::fallback(function (\Illuminate\Http\Request $request) {
    if ($request->isMethod('GET')) {
        $map = \App\Models\RedirectRule::allCachedMap();
        $norm = '/' . trim($request->path(), '/');
        foreach ([$norm, rtrim($norm, '/') . '/'] as $cand) {
            if (isset($map[$cand])) {
                $hit = $map[$cand];
                \App\Models\RedirectRule::where('id', $hit['id'])->increment('hits');
                return redirect($hit['target'], $hit['code']);
            }
        }
    }
    abort(404);
});
