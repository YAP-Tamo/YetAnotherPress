# YetAnotherPress (YAP) — v0.9.1-beta

**AI-Native Next-Generation CMS** built with Laravel 13, PHP 8, and MariaDB.
Official Site & PDF Books: https://yetanotherpress.net/

> **Public Beta Notice (`v0.9.1-beta`):**
> YetAnotherPress originated in Japanese and is currently in Public Beta ahead of `v1.0.0`.
> - Set `APP_LOCALE=en` (or any of the 10 supported locales: `ja, en, zh, ko, es, fr, de, pt, it, ru`) in `src/.env` to launch your public site in that language by default.
> - The Admin Console includes a built-in **Japanese / English switcher** on both the Login screen and the sidebar.
> - Some deeper admin sub-labels may still contain Japanese text while we complete full internationalization for `v1.0.0`.

## 5-Step Docker Quickstart
```bash
cp .env.example .env
cp src/.env.example src/.env
# Set APP_LOCALE=en (or ja) and DB credentials in .env & src/.env, then:
docker compose up -d --build
docker exec yap-php composer install --no-dev --optimize-autoloader
docker exec yap-php php artisan key:generate --force
docker exec yap-php php artisan migrate --seed --force
docker exec yap-php php artisan storage:link
docker exec yap-php chown -R 33:33 storage bootstrap/cache
docker exec yap-php php artisan optimize
```
Open `http://localhost:8080` in your browser!
