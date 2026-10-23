FROM php:8.3-cli-alpine

RUN apk add --no-cache \
    zip \
    libzip-dev \
    git \
    linux-headers \
    $PHPIZE_DEPS \
    && docker-php-ext-install -j$(nproc) pdo pdo_mysql zip

WORKDIR /var/www/marketplace

COPY --chown=www-data:www-data . /var/www/marketplace

USER www-data

EXPOSE 8082

CMD ["php", "-S", "0.0.0.0:8082", "-t", "public", "public/index.php"]
