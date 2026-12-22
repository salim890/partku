#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

echo ">>> Configuring Apache to listen on port ${PORT}..."
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

echo ">>> Preparing Laravel storage directories & symlinks..."
mkdir -p \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/logs \
    /var/www/html/storage/app/public/payment_proofs \
    /var/www/html/public/uploads/products \
    /var/www/html/public/uploads/payments \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads

php /var/www/html/artisan storage:link --force || true

echo ">>> Clearing and rebuilding Laravel caches..."
php /var/www/html/artisan config:clear
php /var/www/html/artisan route:clear
php /var/www/html/artisan view:clear

php /var/www/html/artisan config:cache
php /var/www/html/artisan route:cache
php /var/www/html/artisan view:cache

echo ">>> Running pending database migrations..."
php /var/www/html/artisan migrate --force

echo ">>> Starting Apache server..."
exec apache2-foreground
