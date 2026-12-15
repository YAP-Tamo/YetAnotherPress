# YetAnotherPress (YAP) — v0.9.0-beta

**AI-Native Next-Generation CMS** built with Laravel 13, PHP 8, and MariaDB.
Official Site & PDF Books: https://yetanotherpress.net/

> **Public Beta Notice (`v0.9.0-beta`):**
> This is a public beta release ahead of v1.0.0. Please test it, enjoy it, and share feedback via https://yetanotherpress.net/contact !

## Key Features
- **Hybrid Rich Editor:** Markdown + `/` slash commands (Tables, Canvas Charts, Video, Maps, 3D `.glb`, FAQ JSON-LD, `Ctrl+V` image upload)
- **Gemini & Nano Banana AI:** Free prompt-helper mode + encrypted Gemini API mode with real-time JPY cost estimator
- **10-Language Auto-Translation:** One-click post & whole-site translation (`ja, en, zh, ko, es, fr, de, pt, it, ru`) + `hreflang` SEO
- **Visual Theme Studio:** Live preview, AI theme designer, Nano Banana banner generator, 1-click version rollback
- **Zero-Card-Touch Secure EC:** Stripe Checkout external payment (PCI DSS SAQ-A), HMAC-SHA256 webhook, physical + 7-day signed digital delivery
- **Corporate CMS & Ad Manager:** LP mode, `/contact`, lead-gated downloads, multi-domain, 6-slot AdManager, `/ads.txt`, dynamic CSP
- **Migration & Automation:** WordPress (WXR) & MovableType importer with 301 redirects, REST API v1 + OpenAPI 3.1
- **Multi-Layer Security (SOC):** TOTP 2FA, 4-role RBAC, 1-click Lockdown / Read-Only, WAF/IP rules, GPS EXIF stripping, Discord alerts

## 5-Step Docker Quickstart
```bash
cp .env.example .env
cp src/.env.example src/.env
# Edit .env and src/.env with matching DB credentials, then:
docker compose up -d --build
docker exec yap-php composer install --no-dev --optimize-autoloader
docker exec yap-php php artisan key:generate --force
docker exec yap-php php artisan migrate --seed --force
docker exec yap-php php artisan storage:link
docker exec yap-php chown -R 33:33 storage bootstrap/cache
docker exec yap-php php artisan optimize
```
Open `http://localhost:8080` in your browser!
