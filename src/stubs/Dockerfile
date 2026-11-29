# -----------------------------------------------
# Stage 1: php-fpm
# -----------------------------------------------
FROM php:8.5-fpm AS php-fpm

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libcurl4-openssl-dev \
    libxml2-dev \
    libonig-dev \
    libicu-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && docker-php-ext-install -j$(nproc) \
        intl \
        pdo_mysql \
        bcmath \
        zip \
        mbstring \
        curl \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        exif \
    && rm -rf /var/lib/apt/lists/*

# Redis PHP Extension
RUN pecl install redis \
    && docker-php-ext-enable redis

COPY ./docker/configs/php.ini /usr/local/etc/php/conf.d/99-production.ini

# PHP-FPM
EXPOSE 9000

CMD ["php-fpm"]


# -----------------------------------------------
# Stage 2: PHP Composer
# -----------------------------------------------
FROM php-fpm AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./

# ARG APP_ENV=production

RUN composer install \
    # $( [ "$APP_ENV" = "production" ] && echo "--no-dev" ) \
    --no-dev\
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader


# -----------------------------------------------
# Stage 3: Build Frontend Assets
# -----------------------------------------------
FROM node:27.0.0-alpha.0.1.1-bookworm-slim AS node-js

WORKDIR /app

COPY package.json package-lock.json ./

RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

# -----------------------------------------------
# Stage 4: Laravel Application
# -----------------------------------------------
FROM php-fpm AS app

WORKDIR /var/www/html

COPY . .

COPY --from=node-js /app/public/build ./public/build
COPY --from=vendor /app/vendor ./vendor

RUN rm -f bootstrap/cache/*.php \
    && mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        storage/framework/testing \
        bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

COPY ./docker/scripts/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

CMD ["php-fpm"]