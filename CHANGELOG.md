# Changelog

## v0.9.20-beta (2026-12-17) — Fixed False Update Banner on Latest Version in Docker Containers

### Bug Fixes
- **Unified Current Version Detection (`UpdateCheckService::APP_VERSION` + `src/VERSION`)**:
  - Previously, Docker containers mounting only `src/` could not locate the root `../VERSION` file and fell back to an older hardcoded string, causing the *"New version available"* badge to appear even when running the latest version.
  - Added `src/VERSION` inside the app root and `UpdateCheckService::APP_VERSION` as a synchronized constant, and wired the Admin sidebar footer to display `UpdateCheckService::currentVersion()` directly so the update banner only appears when the official release is strictly newer (`version_compare($latest, $current, '>')`).

## v0.9.19-beta (2026-12-17) — Locale-Aware Timezone Analytics, Dark-Theme Contrast Fix & Multilingual FAQ Rendering

### Improvements & Bug Fixes
- **Locale-Aware Timezone Daily Analytics (`AnalyticsController`)**:
  - Daily traffic trend (`dailySeries`) and report timestamps now automatically convert UTC timestamps into the timezone matching the Admin Console's selected language (e.g., `Asia/Tokyo UTC+09:00` for Japanese, `Asia/Seoul` for Korean, `Asia/Shanghai` for Simplified Chinese, `Europe/Paris` for French, etc.) via `CONVERT_TZ`, ensuring today's local date (e.g., `12/17` JST) displays accurately.
- **Fixed Dark-Theme Contrast on Analytics Screen (`/admin/analytics`)**:
  - Replaced hardcoded light-mode colors (`#0f172a`, `#f1f5f9`) with theme CSS variables (`var(--a-text)`, `var(--a-bg)`, `var(--a-border)`, `var(--a-accent)`) so KPI cards and Top Posts language-breakdown pills are crisp and readable across all 6 admin color themes.
- **Multilingual FAQ Parser & Generic AI Prompts**:
  - Enhanced `SafeMarkdown::renderFaqBlock()` to recognize multilingual FAQ prefixes (`Q/P/F/В/問`, `A/R/О/答`, optional spaces/bold) and removed legacy retro-PC bias from `GeminiService` and `TranslationService` prompts.

## v0.9.18-beta (2026-12-16) — Security Dependency Update (`Symfony 8.2.2` / `Laravel 13.47.0`) & Dual-Role Vulnerability Guidance

### Security & UX Improvements
- **Updated Dependencies (`composer.lock`)**: Upgraded `symfony/*` (`v8.2.1 → v8.2.2`) and `laravel/framework` (`v13.46.0 → v13.47.0`), resolving all 27 Symfony security advisories (`composer audit` = 0 advisories).
- **Improved Security Center Remediation Guidance (`/admin/security`)**:
  - Updated vulnerability scan notifications and inline guidance to support both **non-technical site editors** (advising to contact their server administrator with a one-click **"Copy message for server administrator"** button) and **self-hosting operators** (providing a copy-paste Docker `composer update` command).

## v0.9.17-beta (2026-12-16) — Automatic Update Checker for Self-Hosted Sites, 11-Language Article Comments & Universal Analytics Report Wording

### Highlights & Bug Fixes
- **Automatic Official Version Update Checker (`UpdateCheckService` & `/api/v1/version`)**:
  - Self-hosted (non-official) YetAnotherPress sites automatically check `https://yetanotherpress.net/api/v1/version` (12-hour cache, silent 3s timeout) and display a top-bar notification badge whenever a newer release is available, plus a manual **"Check for Updates"** button in the Admin sidebar.
- **Fixed Untranslated Japanese Comment Form & Metadata on Article Detail Pages (`blog/post.blade.php`)**:
  - Replaced the legacy hardcoded Japanese comment block in `post.blade.php` with the shared 11-language `blog.partials.comments` partial and localized `Published / Author / Views / Related Articles / Copy URL` across all 11 languages.
  - Also localized remaining empty-state and pagination labels across `index.blade.php`, `archive.blade.php`, `news.blade.php`, `corporate-home.blade.php`, and `downloads.blade.php`.
- **Universal Analytics Report Wording**:
  - Removed restrictive *"Executive / Internal"* (`幹部向け` / `経営・社内共有`) labels from the Analytics screen and printable PDF report so reports can be freely submitted to clients, partners, or stakeholders.

## v0.9.16-beta (2026-12-16) — Full 11-Language Tag Localization on Post Cards, Detail Pages & Archives

### Bug Fixes & Improvements
- **Auto-Translate All Site Tags (`TranslationService::collectSitePayload`)**:
  - Included all tags (`tags` slug → name map) inside the site-wide translation payload so every existing and newly created tag is automatically translated into all 10 non-default languages when syncing site translations.
- **Localized Tags & Categories Everywhere (`BlogController::localizePostWithTaxonomies`)**:
  - Applied localized tag and category names consistently across Home (`index`), News (`news`), Post Detail (`showPost`), Category Archive (`category`), Tag Archive (`tag`), and Search Results (`search`)—eliminating untranslated Japanese tag chips on English and other language pages.

## v0.9.15-beta (2026-12-16) — Autonomous Official Showcase Network (Self-Registration, Gemini Drafting & 11-Language Moderation Queue)

### Highlights
- **Self-Registering Official Showcase (`/admin/showcase`)**:
  - Any YetAnotherPress site owner can apply to be featured in the official `yetanotherpress.net` *"Sites Powered by YetAnotherPress"* (`showcase`) category directly from their Admin Console.
  - **Gemini AI Draft + Mandatory Owner Approval**: Automatically gathers site info and recent articles, drafts an engaging showcase introduction in the owner's chosen language via Gemini (with template fallback), and never submits until the owner edits, reviews, and explicitly approves.
  - **Zero-Spoofing Domain Ownership Challenge**: Uses a short-lived HTTP challenge token published automatically at `/.well-known/yap-showcase-verify.txt` (with SSRF protection) so only verified site administrators can register, update, or withdraw their listing.
- **Official Moderation Queue with Multilingual Support (`/admin/showcase/reviews`)**:
  - **One-Click Approve & 11-Language Auto-Translation**: Approving a submission publishes it under the `showcase` category and automatically translates it into all remaining 10 languages (including translating overseas submissions into Japanese!).
  - **Rejection with Translated Reason**: Rejecting an inappropriate or incomplete site requires a reason; for overseas applicants, Gemini automatically translates and appends the reason in the applicant's language so they can view it directly from their Admin Console.
- **Full 11-Language Admin UI**: All new Showcase & Review Queue screens localized across all 11 languages.

## v0.9.14-beta (2026-12-16) — Optional 11-Language Official YetAnotherPress Supporter Banners

### Highlights
- **Optional Official YetAnotherPress Supporter Banner (`/admin/ads`)**:
  - Site owners who wish to help spread YetAnotherPress can now opt in to display a lightweight, zero-tracking, zero-affiliate official banner in any standard ad slot (`sidebar_top`, `sidebar_bottom`, `header_below`, `post_top`, `post_mid`, `post_bottom`)—even on ad-free blogs where paid ads (`ads_enabled`) are turned OFF.
  - **Automatic 11-Language Localization**: Automatically displays *"This site is powered by YetAnotherPress."* and links to the matching language page on `yetanotherpress.net` across all 11 supported languages (`ja, en, zh, zh-tw, ko, es, fr, de, pt, it, ru`).
  - **4 Built-In Styles & Optional Feature Badges**: Choose from `Emerald Dark`, `Clean Light`, `Retro CRT Cyber`, or `Minimal (Theme-Synced)` with inline SVG branding and optional badges for *"Autonomous AI Publishing"*, *"Co-created with Gemini"*, and *"Free & Open Source (MIT)"*, complete with live wide & sidebar previews inside `/admin/ads`.
- **Full 11-Language Admin UI**: All new supporter banner settings translated across all 10 non-JA admin dictionaries (`TOTAL_BAD=0`).

## v0.9.13-beta (2026-12-16) — Laravel 13 Cache Serialization Fix (AdManager & SecurityRule) + 65KB `ads.txt` Support

### Bug Fixes & Improvements
- **Fixed HTTP 500 when Ads or Security Rules are cached on Laravel 13 (`CACHE_SERIALIZABLE_CLASSES=false`)**:
  - Updated `AdManager::activeUnits()` and `SecurityRule::activeCached()` to cache plain attribute arrays (`getAttributes()`) and reconstruct Eloquent collections via `hydrate()`, eliminating `unserialize()` failures on cache hit under Laravel 13's hardened default cache configuration.
- **Increased `ads.txt` Validation Limit to 65,000 Characters**:
  - Raised `AdController::updateSettings()` `ads_txt_content` validation limit from `max:10000` to `max:65000` so large ad-network `ads.txt` lists (e.g., Ninja AdMax ~28KB, multi-SSP setups) can be saved cleanly from the Admin Console.
- **Included `zh-tw` in `SiteTranslation::clearCache()`**: Ensures Traditional Chinese site translation caches are also cleared on full cache invalidation.

## v0.9.12-beta (2026-12-16) — Privacy-First Reservation System (AES-256 PII Encryption, Auto-Shredder & Anti-Intrusion Hardening)

### Highlights
- **Privacy-First & Zero-Retention Reservation Engine (`/reserve`, `/reserve/{slug}`, `/reserve/lookup`, `[[reserve:ID]]`)**:
  - **AES-256 Encrypted PII at Rest**: Guest names, contact details, and notes are encrypted via Laravel `Crypt::encryptString()` before touching MariaDB—zero plaintext PII is ever stored.
  - **Automatic Post-Visit PII Shredder (`php artisan yap:shred-reservations` & Admin One-Click Shred)**: Permanently overwrites encrypted PII columns with `NULL` after each service's configurable `retention_days` (default `7` days), or immediately upon guest self-cancellation, while keeping anonymous aggregate statistics.
  - **Double-Booking Immunity**: `DB::transaction()` + `lockForUpdate()` prevents race conditions even under concurrent bookings.
  - **Anti-Bot & Anti-IDOR Hardening**: Unpredictable random reservation codes (`YAP-XXXX-XXXX`), one-time SHA-256 hashed secret cancel tokens (`hash_equals`), honeypot + form dwell-time guard, strict rate limiting (`throttle:6,1`), daily-salted IP hashes, and Zero-PII Discord Webhook notifications.
  - **Audited Admin Console (`/admin/reservations`)**: Guest details are masked by default; every decryption reveal is recorded in `SecurityLog`. Supports both standalone booking pages (`/reserve`) and blog/page inline embed cards via `[[reserve:ID]]`.
- **Full 11-Language Admin UI**: All Reservation Console screens and controls translated across all 11 languages (`TOTAL_BAD=0`).

## v0.9.11-beta (2026-12-16) — Full Sidebar Profile Editor, Logo/Banner Upload, Hero CTA & Editable Widget Labels

### Highlights
- **New "Profile" Tab in Visual Theme Studio (`/admin/studio`)**:
  - Edit every sidebar profile field directly from the Admin Console with instant live preview:
    - **Profile Avatar** (one-click image upload via `/admin/studio/upload-asset`, URL input, or clear)
    - **Display Name, Role/Subtitle, Bio, Profile Tags (comma-separated, up to 12), Detail Button Label & Link URL, and "Send a Message" Button toggle**.
  - **Site Logo & Header Banner Upload**: Upload or clear `logo_url` and `header_banner_url` directly in Studio without touching files or code.
- **Completed Missing Visual Theme Studio Controls**:
  - Added **Hero CTA Button Label & Link URL** (`hero.cta_label`, `hero.cta_url`) to the Structure tab.
  - Made **Sidebar Widget Titles** (`sidebar_widgets[].label`) inline-editable directly in the widget list.
  - Added the **11-language switcher** and localized menu URLs to the banner-less header navigation as well.
  - Removed legacy hardcoded fallback strings from the sidebar profile card so new installations start completely clean.
- **Full 11-Language Admin UI**: All new Profile & Branding controls translated across all 11 languages (`1,232` keys × 10 non-JA dictionaries).

## v0.9.10-beta (2026-12-16) — Thumbnail Fit Mode (`cover` / `contain`) for Uncropped Screenshots & Diagrams

### Highlights
- **Thumbnail Display Mode (`layout.thumb_fit`: `cover` | `contain`)**:
  - Added a one-click selector in Visual Theme Studio (`Layout` tab) and AI Theme Designer to switch card thumbnails between:
    - `cover` — Fill frame by cropping (ideal for photography & scenery blogs).
    - `contain` — Preserve aspect ratio without cropping (ideal for retro PC screens, game captures, and technical diagrams).
  - Works seamlessly across **all post layouts** (`horizontal`, `grid-2`, `grid-3`, `magazine`, `classic`): in `horizontal` + `contain` mode, the thumbnail container centers the image cleanly on `var(--t-surface-alt)` with zero edge clipping on both desktop and mobile (`<= 640px`).
- **Full 11-Language Admin UI**: All new thumbnail fit controls translated across all 11 languages (`1,202` keys × 10 non-JA dictionaries).

## v0.9.9-beta (2026-12-16) — Horizontal Post List Layout & 4K / Ultra-Wide Screen Width Support

### Highlights
- **New Horizontal Post List Layout (`horizontal`)**:
  - Added `横長リスト（左画像・右テキスト）` (`Horizontal List — Left Image / Right Text`) to Visual Theme Studio (`layout.post_layout`) and the AI Theme Designer.
  - Displays a crisp side-by-side card layout on desktop (fixed-width thumbnail on the left, metadata/title/excerpt on the right, or a vertical accent bar for text-only posts) and automatically stacks vertically on narrow mobile viewports (`<= 640px`).
- **4K & Ultra-Wide Monitor Flexible Page Width (`max_width` up to `2400px` + Fluid `94vw` Mode)**:
  - Expanded Visual Theme Studio's content width range from `1360px` to **`2400px`**, with one-click presets (`1120px Standard`, `1440px Wide`, `1800px 4K`, `2200px 4K Wide`).
  - Added `layout.width_mode` (`fixed` vs `fluid` — `min(94vw, max_width)`), plus balanced `@media (min-width: 1600px)` spacing and sidebar/thumbnail scaling for crisp 4K readability.
- **Full 11-Language Admin UI**: All new Theme Studio layout and 4K width controls translated across all 11 languages (`1,199` keys × 10 non-JA dictionaries).

## v0.9.8-beta (2026-12-16) — Per-Site Favicon Manager, Persistent Admin Site Banner & 6 Admin Color Themes

### Highlights
- **Per-Site Custom Favicon Manager (`/admin/studio#favicon-box`)**:
  - Upload any custom `SVG / PNG / ICO / WebP` favicon, paste a URL, or pick from **6 one-click SVG presets**—instantly updating both the public site and the Admin Console browser tab.
  - Non-official self-hosted sites automatically use a distinct neutral default favicon so they never visually collide with `yetanotherpress.net`.
- **Always-Visible Admin Site Identity Banner & Dynamic `<title>`**:
  - Every Admin Console screen now displays the site's Favicon, site name (`{Site Name} の管理画面`), and hostname in the browser tab title, sidebar header, and persistent top bar—ideal for operating multiple YetAnotherPress sites side-by-side.
- **6 Independent Admin Console Color Themes**:
  - Switch the Admin Console color theme independently of the public site (`Emerald Dark`, `Ocean Navy`, `Retro Amber`, `Midnight Violet`, `Crimson Slate`, `Clean Light`) directly from the sidebar selector.

## v0.9.7-beta (2026-12-16) — Flexible Poll & Survey Engine (`[[poll:ID]]` & `/survey/{slug}`)

### Highlights
- **Blog Poll Mode (Instant Live Bar Charts)**:
  - Embed interactive radio/checkbox polls directly inside any post or page via `[[poll:ID]]`.
  - AJAX submission with zero page reload, immediate live percentage bar charts, and cookie-free privacy-preserving duplicate prevention (`voter_hash`).
- **Enterprise Multi-Question Survey Mode (`/admin/polls` & `/survey/{slug}`)**:
  - Build multi-question surveys supporting single-choice (`radio`), multi-choice (`checkbox`), and free-text (`text`) answers.
  - Toggle public results ON/OFF (private enterprise collection), export UTF-8 BOM Excel CSV (`/admin/polls/{poll}/csv`), view rich visual graphs in `/admin/polls/{poll}`, and receive optional instant Discord Webhook notifications.
- **Full 11-Language Admin UI**: All new Poll & Survey admin screens and messages localized across all 11 languages.

## v0.9.6-beta (2026-12-16) — 24h Fresh Topic Badges, Executive Analytics Reports & Resilient Translation

### Highlights
- **24-Hour Fresh Update Badge (`NEW`) on Top Topic Tabs**:
  - Top navigation category pills automatically display a crisp `NEW` badge whenever a post has been published in that topic within the last 24 hours.
- **Enterprise Executive Analytics Report (`/admin/analytics/report`) & CSV Export (`/admin/analytics/csv`)**:
  - 1-click A4 print/PDF-ready report view designed for sharing with executives and teams without requiring admin logins.
  - Includes KPIs (PVs, UVs, new posts/inquiries, downloads), daily trend chart, 11-language breakdown, top articles, top referrers, UTF-8 BOM Excel CSV export, and optional **1-click Gemini AI Executive Summary & Action Plan** in the current admin language.
- **Resilient Long-Article Translation (`TranslationService` & `GeminiService`)**:
  - Switched post translation from fragile JSON to a resilient delimiter format with `maxOutputTokens: 16384` and 90s timeout, eliminating parse failures on long Markdown articles with tables and code blocks.

## v0.9.5-beta (2026-12-16) — Hotfix for Auto-Translate on Publish (`Post::sourceHash()`)

### Bug Fixes
- **Fixed `Call to undefined method App\Models\Post::sourceHash()`**:
  - Added `Post::sourceHash()` (`hash('sha256', $this->title . "\n" . $this->content_md)`) to `app/Models/Post.php` matching `TranslationService::translatePost()`, resolving a crash in the background auto-translation callback introduced in `v0.9.4-beta`.

## v0.9.4-beta (2026-12-16) — Auto-Translate on Publish, `zh-tw` UI Fix & Clean Self-Hosted Downloads

### Highlights
- **Auto-Translate on Publish (`/admin/ai` & Post Editor)**:
  - When a Gemini API key is configured, administrators can now enable **"Auto-translate posts/pages on publish"** (and pick target languages) in `/admin/ai`, and toggle it per post right inside the Publish Settings panel.
  - Runs asynchronously in `app()->terminating(...)` after saving so publishing stays instant, and skips languages whose `source_hash` is unchanged to save API credits.
- **Fixed Traditional Chinese (`zh-tw`) Public UI Labels**:
  - Fixed `TranslationService::LANGUAGES` / `uiLabels()` so `/zh-tw` navigation, search, and sidebar labels render in native Traditional Chinese instead of falling back to English.
- **Official-Site-Only Promotional Banners**:
  - Restricted the YetAnotherPress GitHub repository promo and Public Beta notice on `/downloads` (and the GitHub/API CTA on Corporate LP) to `yetanotherpress.net` only, keeping self-hosted user sites completely clean.
- **Post Editor Polish**:
  - Fixed featured-image thumbnail click handler and localized all new v0.9.4-beta UI strings across all 11 languages (`1,114 keys × 10 languages`).

## v0.9.3-beta (2026-12-16) — Full 11-Language Admin Console (Zero Japanese Leftovers)

### Highlights
- **100% 11-Language Admin Console**:
  - Upgraded `AdminLocale` and added `SetAdminLocale` middleware backed by Laravel's standard JSON dictionaries (`lang/{en,zh,zh-tw,ko,es,fr,de,pt,it,ru}.json`, 1,106 UI keys × 10 languages = 11,060 verified translations).
  - Replaced the 2-language toggle with an **11-language selector dropdown** on both `/admin/login` and the Admin sidebar (`ja, en, zh, zh-tw, ko, es, fr, de, pt, it, ru`).
  - Internationalized all 22 Admin Blade views (Dashboard, Analytics, Hybrid Post Editor, Media Library, Visual Theme Studio, AI Settings, API Tokens, Ad Manager, WP/MT Import, Corporate, Inquiries, Shop/EC, Security Center, Users, 2FA, Downloads, Comments, Taxonomy, Login) and all 19 Admin Controllers.
  - Verified **0 HTTP errors and 0 Japanese leftovers** across all 21 admin screens × all 10 non-Japanese languages (210 full renders).

## v0.9.2-beta (2026-12-16) — Built-in Multilingual Analytics & 11-Language Support

### Highlights
- **Built-in Multilingual Analytics (`/admin/analytics`)**:
  - Privacy-friendly tracking middleware (`TrackPageView`) with zero cookies and no raw IP storage (daily salted visitor hash).
  - Automatic bot/crawler filtering (`is_bot`) with toggleable view.
  - Visual dashboard featuring Daily PV/UV trend bar chart, 11-language readership share, Top Articles with per-language badges, Top Referrer Domains, and Top URLs.
  - 1-click **"Send Discord Summary"** button + `php artisan yap:analytics-digest --days=1` Artisan command for scheduled daily reports.
- **11th Language Added — Traditional Chinese (`zh-tw` / 繁體中文 🇹🇼)**:
  - Full routing, UI localization, corporate LP, contact form, downloads, comments, and autonomous publishing support for `zh-tw`.
- **Official SVG & ICO Favicons** wired across public, admin, login, and OpenAPI docs layouts.
- **Updated 11-Language Official Book Series (Rev 1.1)**: All 3 volumes updated with Built-in Analytics & 11-language documentation across all 11 languages.

## v0.9.1-beta (2026-12-15) — Public Beta & Global i18n Release

### Highlights
- **Multi-language Default Locale (`APP_LOCALE`)**: Launch your site in English (`en`), Japanese (`ja`), or any supported language out of the box via `.env`.
- **Admin Console Bilingual Switcher**: 1-click **日本語 / English** UI toggle on both the Admin Login screen and Admin Sidebar.
- **Interactive OpenAPI 3.1 Reference**: Added Scalar API docs UI at `/api/docs` powered by `/api/v1/openapi.json`.
- **11-Language Official Book Series**: Complete A4 print-ready PDF manuals (Vol. 1–3, 33 PDFs total with 36 SVG diagrams) available free at `https://yetanotherpress.net/downloads`.
- **3-Page Promotional Brochures**: Added English & Japanese A4 promotional brochures in `docs/`.
- **Community & Automation**: Added bilingual GitHub Issue templates (`.github/ISSUE_TEMPLATE/`), `update.sh` 1-command updater, and GHCR Docker CI/CD workflow.
- **Fixes**:
  - Fixed `GeminiService` markdown code-fence stripping so internal `faq` / `chart` fenced blocks are preserved intact.
  - Localized corporate LP, contact form categories, comment forms, downloads UI, and category/tag archive headings across all languages.

## v0.9.0-beta (2026-12-15) — Initial Public Release
- Initial open-source release of YetAnotherPress (Laravel 13 / PHP 8 / MariaDB / Docker).
- Hybrid Rich Editor, Gemini AI & Nano Banana integration, 10-language auto-translation, Ad Manager, WordPress/MovableType Migrator, Corporate LP & multi-domain, Zero-Card-Touch Stripe EC, REST API v1, and 4-layer SOC Security Center.
