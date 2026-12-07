#!/bin/sh
set -e
cd /app

[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force

echo "Menunggu MySQL siap..."
until php -r 'new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' 2>/dev/null; do sleep 2; done

php artisan package:discover --ansi >/dev/null
php artisan migrate --force
# Data demo hanya diisi sekali (penanda disimpan di volume storage).
if [ ! -f storage/app/.demo-seeded ]; then
    php artisan db:seed --force && touch storage/app/.demo-seeded
fi

echo "Jepret siap di http://localhost:8000"
exec php artisan serve --host=0.0.0.0 --port=8000
