#!/bin/sh
set -e

echo "Running Laravel Optimizations"
php artisan optimize
php artisan config:clear

echo "Creating storage link"
php artisan storage:link

echo "Running migrations"
php artisan migrate --force

echo "Uploading services"
exec supervisord -c /etc/supervisor/conf.d/supervisord.conf
