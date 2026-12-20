# FrankenPHP, Composer, Laravel extensions
# https://youtu.be/jnwGEqOlpZ0
FROM dunglas/frankenphp:1-php8.3-bookworm

ENV SERVER_NAME=":80"

WORKDIR /app

RUN install-php-extensions \
    pdo_mysql \
    bcmath \
    gd \
    intl \
    opcache \
    zip \
    pcntl \
    exif \
    @composer

RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.validate_timestamps=1'; \
    echo 'opcache.revalidate_freq=2'; \
    echo 'opcache.memory_consumption=128'; \
    echo 'opcache.interned_strings_buffer=16'; \
    echo 'opcache.max_accelerated_files=20000'; \
    echo 'realpath_cache_size=4096K'; \
    echo 'realpath_cache_ttl=600'; \
    echo 'memory_limit=512M'; \
    echo 'max_execution_time=60'; \
} > /usr/local/etc/php/conf.d/99-performance.ini

RUN mkdir -p /app/storage/framework/cache/data /app/storage/framework/sessions

COPY composer.json composer.lock ./

RUN composer install --no-interaction --no-scripts --no-autoloader

COPY . .

RUN composer dump-autoload --optimize
