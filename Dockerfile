# Image produksi (dipakai CI/CD). Untuk menjalankan di laptop cukup `composer setup` + `php artisan serve`.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-scripts

# FrankenPHP = web server + PHP 8.3 dalam satu proses: image kecil, hemat RAM, aman untuk SSE.
FROM dunglas/frankenphp:1-php8.3-alpine
RUN install-php-extensions pdo_mysql opcache pcntl
COPY docker/php.ini $PHP_INI_DIR/conf.d/zz-jepret.ini
COPY docker/Caddyfile /etc/caddy/Caddyfile
WORKDIR /app
COPY --from=vendor /app /app
RUN rm -f .env && rm -rf tests storage/app/private/photos \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache \
    && chmod +x docker/entrypoint.sh
ARG REVISION=dev
LABEL org.opencontainers.image.revision=$REVISION \
      org.opencontainers.image.source=https://github.com/muhammadgufindo/pencatatan-barang-cengkareng \
      org.opencontainers.image.description="Jepret — inventaris & stok Bagian Rumah Tangga"
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr APP_REVISION=$REVISION
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s --start-period=40s --retries=3 CMD wget -qO- http://127.0.0.1:8080/up >/dev/null || exit 1
ENTRYPOINT ["docker/entrypoint.sh"]
