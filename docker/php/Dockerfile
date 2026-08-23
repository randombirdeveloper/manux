# Multi-stage Dockerfile for Enterprise PHP MVC/DDD Framework

# --- Stage 1: Base ---
FROM php:8.3-fpm-alpine AS base
WORKDIR /var/www/html

# Install system dependencies & PHP extensions
RUN apk add --no-linux-headers --no-cache \
    bash \
    curl \
    git \
    icu-dev \
    libpng-dev \
    libzip-dev \
    oniguruma-dev \
    mariadb-client \
    && docker-php-ext-install pdo pdo_mysql intl gd zip opcache

# Install Redis PHP extension
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

# Copy composer from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# --- Stage 2: Dependencies ---
FROM base AS deps
COPY composer.json composer.lock* ./
RUN composer install --no-scripts --no-autoloader --no-interaction --prefer-dist

# --- Stage 3: Development ---
FROM base AS dev
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && apk del .build-deps
COPY --from=deps /var/www/html/vendor /var/www/html/vendor
COPY . .
RUN composer dump-autoload --optimize
EXPOSE 9000
CMD ["php-fpm"]

# --- Stage 4: Production ---
FROM base AS prod
COPY --from=deps /var/www/html/vendor /var/www/html/vendor
COPY . .
RUN composer dump-autoload --no-dev --optimize
USER www-data
EXPOSE 9000
CMD ["php-fpm"]
