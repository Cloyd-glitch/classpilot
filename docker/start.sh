#!/bin/sh
set -e

cd /var/www/html

if [ -n "$APP_KEY" ]; then
    php artisan migrate --force
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

# Queue worker with auto-restart so queued jobs (reports, quizzes,
# notifications) keep processing if the worker exits or crashes.
(
    while true; do
        php artisan queue:work --sleep=3 --tries=3 --max-time=3600
        sleep 5
    done
) &

# Scheduler for recurring commands (reminders, pruning).
php artisan schedule:work &

php-fpm -D
exec nginx -g "daemon off;"
