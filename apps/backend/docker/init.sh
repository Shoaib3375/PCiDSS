#!/bin/sh
# One-shot initialization for the development stack, run by the backend-init
# service before the backend, queue worker and scheduler start:
#   1. installs Composer dependencies when composer.lock has changed;
#   2. applies database migrations.
set -eu

cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is not set. Run scripts/setup.sh (Linux/macOS) or scripts/setup.ps1 (Windows)." >&2
    exit 1
fi

lock_hash="$(sha256sum composer.lock | cut -d ' ' -f 1)"
stamp="vendor/.composer-lock.sha256"

if [ ! -f vendor/autoload.php ] || [ ! -f "$stamp" ] || [ "$(cat "$stamp")" != "$lock_hash" ]; then
    echo "Installing Composer dependencies..."
    composer install --no-interaction --no-progress --prefer-dist
    echo "$lock_hash" > "$stamp"
fi

php artisan migrate --force --no-interaction
