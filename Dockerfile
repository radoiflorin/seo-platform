# syntax=docker/dockerfile:1

# 1. Dependențe PHP (fără pachetele de dezvoltare)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# 2. Interfața (React + Tailwind), compilată o singură dată la build
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# 3. Imaginea finală: PHP-FPM + Nginx într-un singur container
FROM serversideup/php:8.3-fpm-nginx AS app

ENV PHP_OPCACHE_ENABLE=1 \
    PHP_MEMORY_LIMIT=256M

COPY --chown=www-data:www-data . /var/www/html
COPY --chown=www-data:www-data --from=vendor /app/vendor /var/www/html/vendor
COPY --chown=www-data:www-data --from=assets /app/public/build /var/www/html/public/build
