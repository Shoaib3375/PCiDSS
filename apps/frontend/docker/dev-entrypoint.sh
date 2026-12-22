#!/bin/sh
# Development entrypoint for the frontend container: installs npm dependencies
# into the node_modules volume when package-lock.json has changed, then starts
# the Vite dev server. nginx proxies it, including the HMR websocket.
set -eu

cd /app

lock_hash="$(sha256sum package-lock.json | cut -d ' ' -f 1)"
stamp="node_modules/.package-lock.sha256"

if [ ! -f "$stamp" ] || [ "$(cat "$stamp")" != "$lock_hash" ]; then
    echo "Installing npm dependencies..."
    npm ci --no-audit --no-fund
    echo "$lock_hash" > "$stamp"
fi

exec node_modules/.bin/vite --host 0.0.0.0 --port 5173 --strictPort
