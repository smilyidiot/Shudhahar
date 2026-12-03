#!/usr/bin/env bash
set -e

cd /var/www/html

# Free-tier filesystems are ephemeral — make sure the SQLite file and
# writable dirs exist every time the container starts fresh.
mkdir -p database storage/app/private storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
touch database/database.sqlite
chmod -R 775 storage bootstrap/cache database

php artisan config:clear
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link || true
# route:cache is skipped — routes/web.php has a closure-based route
# ('/' redirects based on auth state), which Laravel can't serialize.
php artisan config:cache
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
