#!/bin/sh
set -e

if [ "${DB_CONNECTION:-}" = "sqlite" ] || { [ -z "${DB_CONNECTION:-}" ] && [ -z "${DATABASE_URL:-}" ]; }; then
    touch database/database.sqlite
fi
php artisan migrate --force
exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
