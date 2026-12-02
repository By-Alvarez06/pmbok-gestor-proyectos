#!/usr/bin/env bash
set -e

cd /var/www/html

if [ -f composer.json ] && [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
    chown -R www-data:www-data vendor composer.lock 2>/dev/null || true
fi

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
    chown www-data:www-data .env 2>/dev/null || true
fi

if [ -f artisan ] && [ -f .env ] && grep -qE '^APP_KEY=$' .env; then
    php artisan key:generate --force
fi

if [ -f package.json ] && [ ! -f public/build/manifest.json ]; then
    if [ -f package-lock.json ]; then
        npm ci --no-audit --no-fund
    else
        npm install --no-audit --no-fund
    fi
    npm run build
    chown -R www-data:www-data node_modules public/build 2>/dev/null || true
fi

if [ -d storage ] && [ -d bootstrap/cache ]; then
    chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
    chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true
fi

if [ -f artisan ]; then
    php artisan config:clear >/dev/null 2>&1 || true
    php artisan view:clear >/dev/null 2>&1 || true
fi

exec "$@"
