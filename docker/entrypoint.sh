#!/bin/sh
set -eu

mkdir -p /var/www/app/storage/uploads

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data /var/www/app/storage/uploads
fi

exec docker-php-entrypoint "$@"
