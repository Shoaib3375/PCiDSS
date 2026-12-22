# syntax=docker/dockerfile:1

# SecureScope frontend (Vue 3 + Vite).
#
# Only the development target exists so far: the Vite dev server with the source
# bind-mounted and node_modules in a named volume. The production target (static
# build served by nginx) is part of the deployment milestone; see ROADMAP.md.

FROM node:26-alpine AS development

# Run as the host user's UID/GID so files written to the bind mount (for example
# package-lock.json) stay owned by the developer on Linux and macOS hosts.
# node_modules is a named volume; Docker copies this directory's ownership into
# the volume when it is first created.
ARG HOST_UID=1000
ARG HOST_GID=1000

RUN set -eux; \
    if ! getent group "${HOST_GID}" >/dev/null; then addgroup -g "${HOST_GID}" app; fi; \
    if ! getent passwd "${HOST_UID}" >/dev/null; then \
        adduser -D -H -u "${HOST_UID}" -G "$(getent group "${HOST_GID}" | cut -d: -f1)" -s /sbin/nologin app; \
    fi; \
    mkdir -p /app/node_modules /tmp/npm-cache; \
    chown "${HOST_UID}:${HOST_GID}" /app/node_modules /tmp/npm-cache

ENV npm_config_cache=/tmp/npm-cache \
    npm_config_update_notifier=false

WORKDIR /app

COPY --chmod=0755 docker/dev-entrypoint.sh /usr/local/bin/securescope-frontend-dev

USER ${HOST_UID}:${HOST_GID}

EXPOSE 5173

CMD ["securescope-frontend-dev"]
