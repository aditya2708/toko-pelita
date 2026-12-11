FROM php:8.3-apache-bookworm AS php-runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd pdo_mysql zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

FROM php-runtime AS php-dependencies

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install \
    --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

FROM node:22-bookworm-slim AS assets

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js postcss.config.js tailwind.config.js ./
COPY resources ./resources
COPY --from=php-dependencies /var/www/html/vendor/laravel/jetstream ./vendor/laravel/jetstream
COPY --from=php-dependencies /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build

FROM php-runtime AS app

COPY . .
COPY --from=php-dependencies /usr/local/bin/composer /usr/local/bin/composer
COPY --from=php-dependencies /var/www/html/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY --chmod=755 docker/start.sh /usr/local/bin/start-pelita

RUN mkdir -p storage/app/public storage/fonts storage/framework/cache/data \
        storage/framework/sessions storage/framework/testing storage/framework/views storage/logs \
    && ln -s storage/app/.docker-env .env \
    && ln -s ../storage/app/public public/storage \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

CMD ["/usr/local/bin/start-pelita"]
