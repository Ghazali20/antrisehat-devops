# Stage 1: Base PHP 8.4 & Extensions
FROM php:8.4-cli-alpine AS base

RUN apk add --no-cache \
    git \
    curl \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    sqlite-dev \
    mysql-client \
    && docker-php-ext-install pdo pdo_mysql pdo_sqlite zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./

# Stage 2: Target Test (Lengkap dengan dev-dependencies & .env testing agar bebas WARN)
FROM base AS test
RUN composer install --no-interaction --prefer-dist --no-scripts
COPY . .
RUN cp .env.example .env \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && php artisan key:generate --force
ENV APP_ENV=testing
ENV DB_CONNECTION=sqlite
ENV DB_DATABASE=:memory:
ENV CACHE_STORE=array
ENV SESSION_DRIVER=array
CMD ["php", "artisan", "test"]

# Stage 3: Target Production (Hanya dependensi produksi dengan --no-dev)
FROM base AS production
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts
COPY . .
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && cp .env.example .env \
    && APP_KEY_VAL="base64:$(php -r 'echo base64_encode(random_bytes(32));')" \
    && sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY_VAL}|" .env \
    && rm -f bootstrap/cache/packages.php bootstrap/cache/services.php

EXPOSE 8000

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
