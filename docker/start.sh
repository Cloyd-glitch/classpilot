#!/bin/sh
set -e

cd /var/www/html

if [ -n "$APP_KEY" ]; then
    # Run migrations against the direct (non-pooled) database endpoint when
    # available. DDL inside transactions through a PgBouncer-style pooler
    # (Neon's -pooler host) can fail with aborted-transaction errors.
    if [ -n "$NEON_POSTGRES_URL_NON_POOLING" ]; then
        DB_URL="$NEON_POSTGRES_URL_NON_POOLING" php artisan migrate --force
    else
        php artisan migrate --force
    fi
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
