#!/usr/bin/env bash
# YetAnotherPress 1-Command Updater
set -euo pipefail

echo "=== Updating YetAnotherPress ==="
git pull origin main
docker exec yap-php composer install --no-dev --optimize-autoloader
docker exec yap-php php artisan migrate --force
docker exec yap-php chown -R 33:33 storage bootstrap/cache
docker exec yap-php chmod -R 775 storage bootstrap/cache
docker exec yap-php php artisan optimize:clear
docker exec yap-php php artisan optimize
echo "=== Update complete! ==="
