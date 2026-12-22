# syntax=docker/dockerfile:1

# SecureScope backend (Laravel API on PHP-FPM).
#
# Only the development target exists so far. The production target (code baked
# into the image, no dev dependencies, read-only filesystem) is part of the
# deployment milestone; see ROADMAP.md.

FROM php:8.4-fpm-alpine AS base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions bcmath intl opcache pcntl pdo_pgsql redis zip

WORKDIR /var/www/html


FROM base AS development

RUN apk add --no-cache git unzip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Run as the host user's UID/GID so files created in the bind mount (migrations,
# generated classes) stay owned by the developer on Linux and macOS hosts.
# vendor/ is a named volume; Docker copies this directory's ownership into the
# volume when it is first created.
ARG HOST_UID=1000
ARG HOST_GID=1000

RUN set -eux; \
    if ! getent group "${HOST_GID}" >/dev/null; then addgroup -g "${HOST_GID}" app; fi; \
    if ! getent passwd "${HOST_UID}" >/dev/null; then \
        adduser -D -H -u "${HOST_UID}" -G "$(getent group "${HOST_GID}" | cut -d: -f1)" -s /sbin/nologin app; \
    fi; \
    mkdir -p /var/www/html/vendor /tmp/composer; \
    chown "${HOST_UID}:${HOST_GID}" /var/www/html/vendor /tmp/composer

ENV COMPOSER_HOME=/tmp/composer

COPY docker/php/development.ini /usr/local/etc/php/conf.d/zz-securescope.ini
COPY --chmod=0755 docker/init.sh /usr/local/bin/securescope-init

USER ${HOST_UID}:${HOST_GID}

EXPOSE 9000

CMD ["php-fpm"]
