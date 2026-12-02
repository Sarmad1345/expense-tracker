# syntax=docker/dockerfile:1

##############################################
# Stage 1: PHP dependencies (composer)
# Runs first because the Vite build imports
# vendor/tightenco/ziggy (see resources/js/app.ts).
##############################################
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --ignore-platform-reqs

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts


##############################################
# Stage 2: Frontend build (Vite)
##############################################
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build


##############################################
# Stage 3: Runtime (php-fpm + nginx)
##############################################
FROM php:8.4-fpm-alpine AS app

# System packages + PHP extensions
# (mbstring and opcache are already compiled into the official php:8.4 image;
#  the check below fails the build if any required extension is missing)
RUN set -eux; \
    apk add --no-cache nginx icu-libs libzip libpq; \
    apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
        icu-dev libzip-dev postgresql-dev linux-headers; \
    docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql bcmath intl zip; \
    apk del .build-deps; \
    rm -rf /tmp/* /var/cache/apk/*; \
    for ext in pdo_pgsql pgsql mbstring bcmath intl zip "Zend OPcache"; do \
        php -m | grep -qx "$ext" || { echo "missing PHP extension: $ext"; exit 1; }; \
    done

# PHP / FPM config
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/opcache.ini      $PHP_INI_DIR/conf.d/zz-opcache.ini
COPY docker/php/app.ini          $PHP_INI_DIR/conf.d/zz-app.ini
COPY docker/php/zz-www.conf      /usr/local/etc/php-fpm.d/zz-www.conf

# nginx config (PORT placeholder is filled in by the entrypoint)
COPY docker/nginx/nginx.conf.template /etc/nginx/nginx.conf.template

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html

# Application code
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

# Fresh package manifest for --no-dev deps (local bootstrap/cache is excluded by .dockerignore)
RUN set -eux; \
    mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
             storage/logs bootstrap/cache; \
    rm -f bootstrap/cache/*.php; \
    php artisan package:discover --ansi; \
    chown -R www-data:www-data storage bootstrap/cache; \
    chmod -R ug+rwX storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PORT=10000

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
