# syntax=docker/dockerfile:1

# ── Stage 1: PHP dependencies ────────────────────────────────────────────────
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev --no-interaction --no-progress --prefer-dist \
        --no-scripts --no-autoloader --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# ── Stage 2: Frontend build (needs vendor/tightenco/ziggy) ───────────────────
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ── Stage 3: Runtime (Nginx + PHP-FPM under supervisord) ─────────────────────
FROM php:8.3-fpm-alpine AS runtime

# mariadb-client provides mysqldump for the in-app Backup feature;
# mariadb-connector-c provides the caching_sha2_password plugin MySQL 8 uses.
RUN apk add --no-cache nginx supervisor mariadb-client mariadb-connector-c tzdata

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql gd zip intl bcmath opcache

COPY docker/php.ini           /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php-fpm.conf      /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/nginx.conf        /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf  /etc/supervisord.conf
COPY docker/mysql-client.cnf  /etc/my.cnf.d/zz-client.cnf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

RUN php artisan package:discover --ansi \
 && mkdir -p storage/app/backups storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    TZ=Pacific/Port_Moresby

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD wget -qO- http://127.0.0.1/up >/dev/null || exit 1

ENTRYPOINT ["entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
