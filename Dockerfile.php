FROM composer:2.8.4 AS vendor
COPY composer.json composer.json
RUN mkdir -p database/seeders database/factories
RUN composer install \
    --ignore-platform-reqs \
    --no-interaction \
    --no-plugins \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

FROM php:8.4-fpm-alpine AS php
WORKDIR /var/www/app
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor/ /var/www/app/vendor/

RUN apk add --no-cache \
        libxml2 \
        linux-headers \
        libzip-dev \
        libpng-dev \
        icu-dev \
        gmp-dev \
        supervisor \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        curl \
    && docker-php-ext-install \
        pdo \
        pdo_mysql \
        intl \
        zip \
        bcmath \
        gd \
    && docker-php-ext-enable \
        pdo_mysql \
        intl \
        zip \
    && apk del --no-cache .build-deps

COPY --chown=root:root ./docker/php/php.ini /usr/local/etc/php/conf.d/app.ini
COPY --chown=root:root ./docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY --chown=root:root ./docker/docker.conf /usr/local/etc/php-fpm.d/docker.conf
COPY --chown=www-data:www-data ./docker/supervisord/supervisord.conf /etc/supervisor/supervisord.conf
COPY --chown=www-data:www-data ./docker/entrypoint.sh /var/www/run.sh

RUN chmod 644 /usr/local/etc/php-fpm.d/www.conf && \
    chmod 644 /usr/local/etc/php-fpm.d/docker.conf && \
    chmod 644 /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html

RUN chown -R www-data:www-data /var/www/ && \
    chmod +x /var/www/run.sh

USER www-data
VOLUME ["/var/www/html"]

EXPOSE 9000
ENTRYPOINT [ "/var/www/run.sh" ]