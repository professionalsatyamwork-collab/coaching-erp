#!/bin/sh
set -eu

# Render generates a base64-encoded 256-bit value; Laravel expects its key
# to carry the base64: prefix so it decodes to the correct 32-byte key.
if [ -n "${APP_KEY_B64:-}" ]; then
    APP_KEY="base64:${APP_KEY_B64}"
    export APP_KEY
fi

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is required. Generate it with: php artisan key:generate --show" >&2
    exit 1
fi

# Free Render services do not support pre-deploy commands. Run schema updates
# before Apache starts when the preview service opts in to this setting.
if [ "${RUN_MIGRATIONS_ON_START:-false}" = "true" ]; then
    php artisan migrate --force
fi

# Render routes traffic to PORT (10000 by default); Docker Compose keeps the
# existing local default of port 80.
listen_port="${PORT:-80}"
if [ "$listen_port" != "80" ]; then
    sed -i "s/^Listen 80$/Listen $listen_port/" /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \*:80>/<VirtualHost *:$listen_port>/" /etc/apache2/sites-available/000-default.conf
fi

php artisan storage:link --force >/dev/null 2>&1 || true
exec "$@"