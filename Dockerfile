FROM composer:2.8 AS vendor

WORKDIR /app
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-progress

FROM php:8.3-cli-alpine

RUN apk add --no-cache libpq-dev \
    && docker-php-ext-install pdo_pgsql opcache

WORKDIR /app
COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN chmod +x bin/console docker/entrypoint.sh \
    && mkdir -p var/cache var/log

EXPOSE 8080
ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public"]
