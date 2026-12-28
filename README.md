<div align="center">

![YetAnotherPress — AI-Native Next-Generation CMS](docs/images/yetanotherpress-banner.jpg)

# YetAnotherPress (YAP)

**End plugin hell with an AI-native, self-hosted, plugin-free CMS built on Laravel 13.**

[![Version](https://img.shields.io/badge/release-v0.9.39--beta-0f766e?style=for-the-badge)](https://github.com/YAP-Tamo/YetAnotherPress/releases)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg?style=for-the-badge)](LICENSE)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Docker Ready](https://img.shields.io/badge/Docker-Ready-2496ED?style=for-the-badge&logo=docker&logoColor=white)](compose.yaml)
[![11 Languages](https://img.shields.io/badge/Languages-11%20Built--in-10b981?style=for-the-badge)](https://yetanotherpress.net/en)

[**Live Official Site (Running on YAP)**](https://yetanotherpress.net/en) ·
[**Interactive OpenAPI 3.1 Docs**](https://yetanotherpress.net/api/docs) ·
[**Free 11-Language PDF Books (33 PDFs)**](https://yetanotherpress.net/en/downloads) ·
[**日本語 README**](README.ja.md)

</div>

---

## Why YetAnotherPress?

Traditional CMS platforms force you to stack 20–30 fragile third-party plugins just to get SEO, multilingual pages, visual blocks, security hardening, e-commerce, and API automation—creating a constant maintenance and security nightmare.

**YetAnotherPress (YAP)** condenses everything a modern blog, media site, corporate website, or digital storefront needs into **one fast, hardened, MIT-licensed Laravel 13 core**—co-created by a human developer and Gemini AI.

### Key Highlights (All Built-in, Zero Plugins)

| Capability | What's Built In Out of the Box |
|---|---|
| **Hybrid Rich Editor** | Write at Markdown speed OR insert visual `/table` (Excel paste), `/chart` (Chart.js), `/video`, `/3d` (glTF/GLB), `/map`, `/faq` (JSON-LD), and `/callout` blocks. |
| **11-Language Auto-Translation** | One-click Gemini AI translation for posts, menus, categories, tags, and site UI across **JA, EN, ZH, ZH-TW, KO, ES, FR, DE, PT, IT, RU** with automatic `hreflang` and localized sitemaps. |
| **Gemini AI & Nano Banana** | AI writing assistant (works even on free plans via Copy-Prompt Mode, or 1-click via API), USD-based multi-currency cost estimator (auto-adapting across all 11 admin locales), and AI image generation + EXIF/watermark processing. |
| **Autonomous AI Ops (REST API v1)** | Full OpenAPI 3.1 REST API (`/api/v1/openapi.json` + Scalar UI at `/api/docs`), scoped Bearer tokens with IP allowlists, ready for n8n, Dify, MCP, and autonomous agents. |
| **Zero-Card-Touch Secure EC** | Stripe Checkout (`PCI DSS SAQ-A`) for physical & digital products, HMAC-SHA256 webhook verification, DB row-locked inventory, and 7-day signed digital downloads. |
| **Corporate & Multi-Domain** | Corporate LP homepage mode, RBAC approval workflow (`pending_review`), B2B lead-gated downloads, Organization JSON-LD, GA4 + Cookie banner, and multi-domain routing. |
| **Ad & Revenue Manager** | 6 ad slots, AdSense + ASP affiliate weighted A/B rotation, `/ads.txt` editor, dynamic CSP allowlist, and automatic PR/ad disclosure across all languages. |
| **4-Layer SOC Security** | TOTP 2FA, custom `/admin` URL, 1-click Lockdown Mode, session revocation, SSRF-safe media fetcher, CSP/HSTS headers, and built-in security audit score. |
| **WordPress & MovableType Migrator** | Dry-run WXR / MT importer, Gutenberg block converter, SSRF-safe image migration, and automatic 301 redirect registration to preserve SEO. |
| **SEO + AI Search (GEO)** | Automatic `sitemap.xml`, `robots.txt`, JSON-LD (`Article`, `FAQPage`, `Organization`), IndexNow instant ping, `/llms.txt` for AI search engines, and Discord notifications. |
| **Built-in Multilingual Analytics** | Privacy-friendly (zero cookies, no raw IPs) dashboard at `/admin/analytics` showing daily PV/UV trends, 11-language readership share, per-article language breakdown, top referrers, unified bot filtering, and 1-click / scheduled digests (`yap:analytics-digest`). |
| **6-Layer Auto-Moderated Chat Corner** | Zero-approval community chat rooms (`/chat/{slug}` & `[[chat:slug]]` embeds) protected by a 6-layer shield: Dynamic WAF + Cloudflare real-IP resolution, session-bound HMAC tokens + honeypot, burst rate limiting, NG-word/URL rules, real-time Gemini AI moderation (`SAFE`/`SUSPECT`/`BLOCK`), and strict XSS escaping. |
| **Quarantined Reader File Submissions** | Safe reader file uploads (`/submit`) with non-public quarantine storage and automated deep security scanning (customizable extension allowlist, hardcoded executable blocklist, Magic Bytes verification, GD image re-encoding, unextracted ZIP bomb / path-traversal / member scan, PDF JS/Launch inspection, optional ClamAV, hard `NG` approval lock, and 1-click publish to `/downloads`). |
| **Multi-Channel Notification Center** | Zero-plugin notifications via SMTP Email (AES-256 encrypted password), Discord, Slack / Google Chat, ntfy smartphone push, and Generic JSON Webhooks with SSRF guards and per-event toggles. |
| **Smart Language Switcher & Bot Shield** | Public language selector modes (`auto` / `custom` / `hidden` / `all`) synced with `hreflang` and `sitemap.xml`, plus session-bound HMAC-signed POST downloads with 5-minute deduplication and stealth scraper blocking. |

---

## Live Demo & Proof in Production

The official website **[yetanotherpress.net](https://yetanotherpress.net/en)** runs directly on YetAnotherPress itself—including:
- **11 live languages**: [EN](https://yetanotherpress.net/en) · [JA](https://yetanotherpress.net/) · [ZH](https://yetanotherpress.net/zh) · [ZH-TW](https://yetanotherpress.net/zh-tw) · [KO](https://yetanotherpress.net/ko) · [ES](https://yetanotherpress.net/es) · [FR](https://yetanotherpress.net/fr) · [DE](https://yetanotherpress.net/de) · [PT](https://yetanotherpress.net/pt) · [IT](https://yetanotherpress.net/it) · [RU](https://yetanotherpress.net/ru)
- **Daily Autonomous AI Publishing**: Every day at 08:00 JST, an autonomous agent publishes a deep-dive technical article via `POST /api/v1/posts` and translates it across all languages automatically.
- **Live OpenAPI 3.1 Reference**: [yetanotherpress.net/api/docs](https://yetanotherpress.net/api/docs)

---

## Quickstart with Docker (Under 3 Minutes)

```bash
git clone https://github.com/YAP-Tamo/YetAnotherPress.git
cd YetAnotherPress

cp .env.example .env
cp src/.env.example src/.env
# Edit .env and src/.env (set APP_LOCALE=en or ja, plus DB credentials)

docker compose up -d --build
docker exec yap-php composer install --no-dev --optimize-autoloader
docker exec yap-php php artisan key:generate --force
docker exec yap-php php artisan migrate --seed --force
docker exec yap-php php artisan storage:link
docker exec yap-php chown -R 33:33 storage bootstrap/cache
docker exec yap-php php artisan optimize
```

Open **`http://localhost:8080`** in your browser!

### Updating an Existing Installation
```bash
chmod +x update.sh
./update.sh
```

> **Public Beta (`v0.9.39-beta` — 6-Layer Auto-Moderated Chat Corner & Quarantined Reader File Submissions with Deep ZIP/Magic-Bytes Security Scanner):**
> Both the public site AND the entire Admin Console (all 21 screens, 1,106 UI strings, and controller flash messages) are now **100% localized across all 11 languages** (`ja, en, zh, zh-tw, ko, es, fr, de, pt, it, ru`). Setting `APP_LOCALE=en` (or any supported locale) boots both the site and Admin Console in that language immediately, and administrators can switch languages anytime via the 11-language selector on the login screen or sidebar. Bug reports and PRs are warmly welcomed!

---

## Free Official Book Series (33 A4 Print-Ready PDFs in 11 Languages!)

We publish a complete 3-volume A4 illustrated book series (with 36 custom SVG architecture diagrams) **free in all 11 languages** (`JA, EN, ZH, ZH-TW, KO, ES, FR, DE, PT, IT, RU`):

| Volume | Title | Format | Download (11-Lang ZIP) |
|---|---|---|---|
| **Vol. 1** | **Complete Operations Manual (Rev 2.2)** | 32 pages · 15 SVG diagrams | [Download 11-Lang Pack](https://yetanotherpress.net/en/downloads) |
| **Vol. 2** | **Beginner's Docker Setup Guide (Rev 2.2)** | 22 pages · 10 SVG diagrams | [Download 11-Lang Pack](https://yetanotherpress.net/en/downloads) |
| **Vol. 3** | **Production & Commercial Operations Guide (Rev 2.2)** | 17 pages · 11 SVG diagrams | [Download 11-Lang Pack](https://yetanotherpress.net/en/downloads) |
| **Brochure** | **3-Page Promotional Overview (EN / JA · v0.9.39-beta)** | 3 pages · A4 Full-Color | [EN PDF](docs/YetAnotherPress_Brochure_EN.pdf) · [JA PDF](docs/YetAnotherPress_Brochure_JA.pdf) |

---

## Architecture at a Glance

```text
Internet ──▶ Caddy / Nginx (HTTPS / HTTP3)
                 └──▶ yap-nginx (Hardened Static & Reverse Proxy)
                          └──▶ yap-php (Laravel 13 + PHP 8.3 + OPcache)
                                   ├──▶ yap-db (MariaDB 11.4)
                                   ├──▶ Gemini API (AI Writing / Nano Banana / 11-Lang i18n)
                                   ├──▶ Stripe Checkout (Zero-Card-Touch SAQ-A EC)
                                   └──▶ REST API v1 / OpenAPI 3.1 (Autonomous AI Agents)
```

---

## Contributing & Feedback

- **Bug Reports & Feature Requests**: [Open a GitHub Issue](https://github.com/YAP-Tamo/YetAnotherPress/issues)
- **Public Feedback Page**: [yetanotherpress.net/en/page/feedback](https://yetanotherpress.net/en/page/feedback)
- **Contact**: `info@yetanotherpress.net`

## License

Released under the **[MIT License](LICENSE)** — free for personal, commercial, corporate, and agency use.
