#!/bin/sh
set -e

# Migrasi hanya dijalankan proses utama (php-fpm), bukan worker/scheduler.
if [ "$1" = "php-fpm" ]; then
    php artisan migrate --force
fi

exec "$@"
