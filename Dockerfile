# Demo satu perintah: docker compose up  →  http://localhost:8000
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-req=ext-*
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

FROM php:8.3-cli-alpine
RUN docker-php-ext-install pdo_mysql
WORKDIR /app
COPY --from=vendor /app /app
RUN chmod +x docker/entrypoint.sh && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
ENV PHP_CLI_SERVER_WORKERS=4
EXPOSE 8000
ENTRYPOINT ["docker/entrypoint.sh"]
