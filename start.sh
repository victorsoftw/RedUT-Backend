#!/bin/bash
echo "Running migrations..."
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan migrate --force
php artisan db:seed --force
php artisan route:cache
php artisan view:cache

echo "Starting PHP-FPM and Nginx..."
php-fpm -y /assets/php-fpm.conf &
nginx -c /assets/nginx.conf
