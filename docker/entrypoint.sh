#!/bin/sh
set -e
cd /app

echo "Menunggu MySQL…"
until php -r 'new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' 2>/dev/null; do sleep 2; done

php artisan migrate --force
# Data demo diisi sekali saja (penanda di volume storage).
if [ ! -f storage/app/.seeded ]; then
    php artisan db:seed --force && touch storage/app/.seeded
fi
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Demo publik: data dikembalikan ke kondisi awal setiap hari pukul 00.05 WIB.
if [ "$DEMO_RESET_DAILY" = "true" ]; then
    (
        while true; do
            sleep "$(php -r 'date_default_timezone_set("Asia/Jakarta"); echo strtotime("tomorrow 00:05") - time();')"
            php artisan demo:reset || true
        done
    ) &
fi

exec frankenphp run --config /etc/caddy/Caddyfile
