# https://aabidk.dev/blog/dockerizing-a-laravel-and-inertia-app/
# PHP 8.3 + PHP-FPM + Nginx + Composer + extention Laravel
FROM serversideup/php:8.3-fpm-nginx-alpine AS base

WORKDIR /var/www/html

# Development stage
FROM base AS development

ARG USER_ID=1000
ARG GROUP_ID=1000

USER root

RUN docker-php-serversideup-set-id www-data $USER_ID:$GROUP_ID && \
    docker-php-serversideup-set-file-permissions --owner $USER_ID:$GROUP_ID --service nginx

COPY --chown=www-data:www-data composer.json composer.lock ./

USER www-data

RUN composer install --no-interaction --no-scripts --no-autoloader

COPY --chown=www-data:www-data . .

RUN composer dump-autoload --optimize

# Composer dependencies stage (production)
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

# Frontend assets stage (Vite + Vue 3 + Tailwind CSS v4)
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./

RUN npm ci

COPY resources ./resources
COPY app ./app
COPY public ./public
COPY storage ./storage
COPY vite.config.js ./
COPY --from=vendor /app/vendor ./vendor

ARG VITE_APP_NAME=Laramerce
ENV VITE_APP_NAME=${VITE_APP_NAME}

RUN npm run build

# Production stage (Heroku Container Runtime & standalone Docker)
FROM php:8.3-fpm-alpine AS production

WORKDIR /var/www/html

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN apk add --no-cache nginx curl && \
    install-php-extensions pdo_mysql mbstring bcmath intl opcache pcntl zip exif && \
    rm -f /usr/local/bin/install-php-extensions && \
    sed -i '/^\(user\|group\) =/d' /usr/local/etc/php-fpm.d/www.conf && \
    chmod -R 0777 /var/log/nginx /var/lib/nginx

COPY docker/heroku/php.ini /usr/local/etc/php/conf.d/zz-heroku.ini
COPY docker/heroku/zz-heroku-fpm.conf /usr/local/etc/php-fpm.d/zz-heroku.conf
COPY docker/heroku/nginx.conf.template /etc/nginx/nginx.heroku.conf.template
COPY --chmod=0755 docker/heroku/start.sh /usr/local/bin/heroku-start

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --no-dev --optimize --no-interaction && \
    rm -f /usr/bin/composer && \
    mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache && \
    php artisan storage:link || true && \
    chmod -R 0777 storage bootstrap/cache

USER www-data

CMD ["/usr/local/bin/heroku-start"]
