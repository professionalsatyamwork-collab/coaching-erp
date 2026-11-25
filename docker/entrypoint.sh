#!/bin/sh
set -eu

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is required. Generate it with: php artisan key:generate --show" >&2
    exit 1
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
