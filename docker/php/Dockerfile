FROM php:8.3.16-fpm-alpine3.21 AS base
WORKDIR /var/www/html

RUN apk add --no-cache \
    bash \
    curl \
    git \
    icu-dev \
    libpng-dev \
    libzip-dev \
    oniguruma-dev \
    sqlite-dev \
    mariadb-client \
    && docker-php-ext-install pdo pdo_mysql pdo_sqlite intl gd zip opcache pcntl

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

FROM node:24-alpine AS asset-builder
WORKDIR /app
RUN apk add --no-cache php83 php83-iconv php83-mbstring php83-tokenizer && ln -sf /usr/bin/php83 /usr/bin/php
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM base AS deps-prod
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

FROM base AS deps-dev
COPY composer.json composer.lock* ./
RUN composer install --no-scripts --no-autoloader --no-interaction --prefer-dist

FROM base AS dev
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && apk del .build-deps
COPY docker/php/php-dev.ini /usr/local/etc/php/conf.d/zz-dev.ini
COPY --from=deps-dev /var/www/html/vendor /var/www/html/vendor
COPY . .
RUN composer dump-autoload --optimize
EXPOSE 9000
CMD ["php-fpm"]

FROM base AS prod
RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.enable_cli=1'; \
        echo 'opcache.memory_consumption=256'; \
        echo 'opcache.interned_strings_buffer=16'; \
        echo 'opcache.max_accelerated_files=20000'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.preload=/var/www/html/config/preload.php'; \
        echo 'opcache.preload_user=www-data'; \
        echo 'opcache.jit=off'; \
        echo 'opcache.jit_buffer_size=0'; \
    } > /usr/local/etc/php/conf.d/opcache-recommended.ini
RUN { \
        echo '[www]'; \
        echo 'pm = dynamic'; \
        echo 'pm.max_children = 50'; \
        echo 'pm.start_servers = 10'; \
        echo 'pm.min_spare_servers = 5'; \
        echo 'pm.max_spare_servers = 20'; \
        echo 'pm.max_requests = 1000'; \
        echo 'pm.status_path = /status'; \
        echo 'ping.path = /ping'; \
    } > /usr/local/etc/php-fpm.d/zz-docker-prod.conf
COPY --from=deps-prod /var/www/html/vendor /var/www/html/vendor
COPY . .
COPY --from=asset-builder /app/public/build /var/www/html/public/build
RUN composer dump-autoload --no-dev --optimize
USER www-data
EXPOSE 9000
CMD ["php-fpm"]
