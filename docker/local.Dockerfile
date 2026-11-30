FROM php:8.5-fpm-alpine

RUN set -eux; apk add --no-cache nginx curl bash tzdata git icu-dev oniguruma-dev libzip-dev freetype-dev libjpeg-turbo-dev libpng-dev libwebp-dev
RUN set -eux; apk add --no-cache linux-headers $PHPIZE_DEPS

RUN set -eux; docker-php-ext-install -j"$(nproc)" intl; php -m | sort | grep -E '^intl$' || (echo "intl not loaded" && exit 1)
RUN set -eux; php -m | sort | grep -E '^mbstring$' || (echo "mbstring not loaded" && exit 1)
RUN set -eux; docker-php-ext-install -j"$(nproc)" zip; php -m | sort | grep -E '^zip$' || (echo "zip not loaded" && exit 1)
RUN set -eux; php -m | sort | grep -E '^Zend OPcache$' || (echo "opcache not loaded" && exit 1)
RUN set -eux; docker-php-ext-install -j"$(nproc)" bcmath; php -m | sort | grep -E '^bcmath$' || (echo "bcmath not loaded" && exit 1)
RUN set -eux; docker-php-ext-install -j"$(nproc)" pcntl; php -m | sort | grep -E '^pcntl$' || (echo "pcntl not loaded" && exit 1)
RUN set -eux; docker-php-ext-install -j"$(nproc)" sockets; php -m | sort | grep -E '^sockets$' || (echo "sockets not loaded" && exit 1)
RUN set -eux; docker-php-ext-install -j"$(nproc)" pdo_mysql; php -m | sort | grep -E '^pdo_mysql$' || (echo "pdo_mysql not loaded" && exit 1)
RUN set -eux; docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; docker-php-ext-install -j"$(nproc)" gd; php -m | sort | grep -E '^gd$' || (echo "gd not loaded" && exit 1)
RUN set -eux; pecl channel-update pecl.php.net || true; pecl install apcu || pecl install apcu-5.1.23; docker-php-ext-enable apcu; php -m | sort | grep -E '^apcu$' || (echo "apcu not loaded" && exit 1)
RUN set -eux; pecl install redis; docker-php-ext-enable redis; php -m | sort | grep -E '^redis$' || (echo "redis not loaded" && exit 1)

COPY docker/php/php.local.ini /usr/local/etc/php/php.ini

ARG SAIL_UID=1000
ARG SAIL_GID=1000

RUN set -eux; \
  addgroup -g "$SAIL_GID" sail 2>/dev/null || true; \
  adduser -D -u "$SAIL_UID" -G sail -s /bin/sh sail 2>/dev/null || true; \
  chown -R "$SAIL_UID":"$SAIL_GID" /var/lib/nginx /var/log/nginx /run/nginx

RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
    && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
    && php -r "unlink('composer-setup.php');"

RUN set -eux; \
  printf '%s\n' \
'#!/bin/sh' \
'set -e' \
'if [ -d /var/www/html/storage ]; then' \
'  chown -R sail:sail /var/www/html/storage /var/www/html/bootstrap/cache || true' \
'  chmod -R ug+rwX /var/www/html/storage /var/www/html/bootstrap/cache || true' \
'fi' \
'exec php-fpm -F' \
> /usr/local/bin/entrypoint.sh; \
  chmod +x /usr/local/bin/entrypoint.sh

USER sail
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
