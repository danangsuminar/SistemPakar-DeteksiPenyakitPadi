#!/bin/sh
set -e

mkdir -p storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

echo "Menjalankan migrasi database..."
php artisan migrate --force

echo "Menjalankan seeder basis pengetahuan & akun RBAC..."
php artisan db:seed --force

echo "Menjalankan Apache..."
exec "$@"
