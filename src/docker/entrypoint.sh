#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Ensure writable directories
mkdir -p storage/app/public/uploads \
         storage/framework/sessions \
         storage/framework/views \
         storage/framework/cache/data \
         storage/logs \
         bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Persist APP_KEY in storage volume if not supplied via env
KEY_FILE="storage/app/.yetanotherpress_app_key"
if [ -z "${APP_KEY:-}" ]; then
    if [ -f "$KEY_FILE" ]; then
        export APP_KEY="$(cat "$KEY_FILE")"
    else
        NEW_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
        echo "$NEW_KEY" > "$KEY_FILE"
        chmod 600 "$KEY_FILE"
        export APP_KEY="$NEW_KEY"
    fi
fi

# Wait for MariaDB/MySQL
echo "[YetAnotherPress] Waiting for database (${DB_HOST:-db}:${DB_PORT:-3306})..."
for i in $(seq 1 40); do
    if php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT")?:"3306").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Throwable $e) { exit(1); }'; then
        echo "[YetAnotherPress] Database is ready."
        break
    fi
    sleep 2
done

# Storage symlink
php artisan storage:link 2>/dev/null || true

# Run migrations
php artisan migrate --force

# Seed only on first boot (when users table is empty)
USER_COUNT=$(php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo App\Models\User::count();
')
if [ "$USER_COUNT" = "0" ]; then
    echo "[YetAnotherPress] First boot detected. Seeding initial admin, posts, and theme..."
    php artisan db:seed --force
fi

# Optimize caches
php artisan optimize:clear
php artisan optimize

# Start PHP-FPM in background and Nginx in foreground
php-fpm -D
exec nginx -g "daemon off;"
