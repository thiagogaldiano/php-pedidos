FROM composer:2 AS composer

FROM php:8.4-cli
RUN apt-get update \
    && apt-get install -y --no-install-recommends librdkafka-dev unzip \
    && pecl install rdkafka-6.0.5 \
    && docker-php-ext-enable rdkafka \
    && docker-php-ext-install pcntl \
    && rm -rf /var/lib/apt/lists/* /tmp/pear
WORKDIR /app
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist
COPY artisan ./
COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY public/ public/
COPY routes/ routes/
COPY storage/ storage/
RUN mkdir -p storage/framework/views \
    && chown -R www-data:www-data bootstrap/cache storage
ENV APP_ENV=production LOG_CHANNEL=stderr
USER www-data
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "public/index.php"]
