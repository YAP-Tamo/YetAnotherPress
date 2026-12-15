# Changelog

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
