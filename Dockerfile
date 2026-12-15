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
