#!/bin/sh
set -e

PORT="${PORT:-8000}"

# Render cấu hình Nginx theo đúng PORT của container (Docker Staging hoặc Render)
sed "s/\${PORT}/${PORT}/g" /etc/nginx/http.d/default.conf.template > /etc/nginx/http.d/default.conf

# Chạy migration tự động nếu có cấu hình DB_HOST
if [ -n "$DB_HOST" ]; then
    echo "Running database migrations..."
    php artisan migrate --force
    if [ "$RUN_SEED" = "true" ]; then
        echo "Running database seeder..."
        php -d memory_limit=512M artisan db:seed --force
    fi
fi

# Tối ưu cache cấu hình/route khi chạy production/staging
if [ "$APP_ENV" = "production" ] || [ "$APP_ENV" = "staging" ]; then
    php artisan config:cache || true
    php artisan route:cache || true
fi

echo "Starting PHP-FPM + Nginx on port ${PORT}..."
php-fpm -D
exec nginx -g "daemon off;"
