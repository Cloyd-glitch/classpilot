#!/bin/sh
set -e

cd /var/www/html

if [ -n "$APP_KEY" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

php-fpm -D
exec nginx -g "daemon off;"
