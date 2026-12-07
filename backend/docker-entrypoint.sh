#!/bin/sh
set -e

# Tối ưu cache cấu hình khi chạy production/staging trên Render
if [ "$APP_ENV" = "production" ] || [ "$APP_ENV" = "staging" ]; then
    php artisan config:clear || true
    php artisan route:cache || true
fi

# Chạy migration tự động nếu có cấu hình DB_HOST
if [ -n "$DB_HOST" ]; then
    echo "Running database migrations..."
    php artisan migrate --force
    if [ "$RUN_SEED" = "true" ]; then
        echo "Running database seeder..."
        php artisan db:seed --force
    fi
fi

PORT="${PORT:-8000}"
echo "Starting Laravel server on port ${PORT}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT}" --no-reload
