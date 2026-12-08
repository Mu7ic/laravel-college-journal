# syntax=docker/dockerfile:1
FROM php:8.5-fpm-bookworm AS php-runtime
WORKDIR /var/www/html
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" intl pcntl zip \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' 'memory_limit = 256M' 'expose_php = Off' > "$PHP_INI_DIR/conf.d/journal.ini"

FROM php-runtime AS build
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public \
        storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && php artisan filament:assets --no-interaction

FROM php-runtime AS app
COPY --from=build /var/www/html/ /var/www/html/
RUN chown -R www-data:www-data bootstrap/cache storage \
    && printf '%s\n' 'opcache.enable = 1' 'opcache.validate_timestamps = 0' > "$PHP_INI_DIR/conf.d/opcache.ini"
USER www-data
# Settings come from the container environment, so the caches are built at startup.
ENTRYPOINT ["sh", "-ec", "php artisan optimize --no-interaction > /dev/null; exec docker-php-entrypoint \"$@\"", "journal"]
CMD ["php-fpm"]

FROM nginx:stable-alpine AS web
COPY --from=build /var/www/html/public/ /var/www/html/public/
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
