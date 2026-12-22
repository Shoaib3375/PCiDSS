#!/usr/bin/env bash
# First-time setup for the SecureScope development environment (Linux/macOS).
#
# Creates .env from .env.example and generates APP_KEY, DB_PASSWORD,
# REDIS_PASSWORD and POSTGRES_PASSWORD when they are empty. Values that are
# already set are never overwritten. Run it again at any time.
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
env_file="$root/.env"
created=false

if [[ ! -f "$env_file" ]]; then
    cp "$root/.env.example" "$env_file"
    chmod 600 "$env_file"
    created=true
    echo "Created .env from .env.example"
fi

random_hex() {
    if command -v openssl >/dev/null 2>&1; then
        openssl rand -hex "$1"
    else
        head -c "$1" /dev/urandom | od -An -tx1 | tr -d ' \n'
    fi
}

random_base64() {
    if command -v openssl >/dev/null 2>&1; then
        openssl rand -base64 32
    else
        head -c 32 /dev/urandom | base64
    fi
}

# Writes KEY=VALUE, replacing an existing KEY= line or appending one.
write_value() {
    local key="$1" value="$2" tmp
    tmp="$(mktemp)"
    if grep -q "^${key}=" "$env_file"; then
        awk -v key="$key" -v value="$value" \
            'index($0, key "=") == 1 { print key "=" value; next } { print }' \
            "$env_file" > "$tmp"
    else
        cat "$env_file" > "$tmp"
        printf '%s=%s\n' "$key" "$value" >> "$tmp"
    fi
    cat "$tmp" > "$env_file"
    rm -f "$tmp"
}

# Generates a value only when KEY is missing or empty.
generate_if_empty() {
    local key="$1" value="$2"
    if grep -q "^${key}=..*" "$env_file"; then
        return
    fi
    write_value "$key" "$value"
    echo "Generated $key"
}

generate_if_empty APP_KEY "base64:$(random_base64)"
generate_if_empty DB_PASSWORD "$(random_hex 24)"
generate_if_empty REDIS_PASSWORD "$(random_hex 24)"
generate_if_empty POSTGRES_PASSWORD "$(random_hex 24)"

# Containers run as your user so files they create in the bind mounts stay
# yours. Only set on a fresh .env, to respect manual changes, and only on
# Linux and macOS (Docker Desktop on Windows does not map UIDs).
case "$(uname -s)" in
    Linux|Darwin)
        if [[ "$created" == true ]]; then
            write_value HOST_UID "$(id -u)"
            write_value HOST_GID "$(id -g)"
        fi
        ;;
esac

port="$(grep '^APP_PORT=' "$env_file" | cut -d= -f2)"

echo
echo "Next: docker compose up -d --build"
echo "Then open http://localhost:${port:-8088} (the first start takes a few minutes)."
