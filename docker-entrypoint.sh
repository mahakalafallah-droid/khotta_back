#!/bin/bash
set -e

# ضبط المنفذ الديناميكي لـ Render
PORT=${PORT:-80}
sed -i "s/Listen 80/Listen $PORT/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:$PORT>/g" /etc/apache2/sites-available/000-default.conf

echo "Fixing storage permissions..."
mkdir -p /var/www/html/storage/logs /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/storage/framework/cache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 777 /var/www/html/storage /var/www/html/bootstrap/cache

# إنشاء رابط التخزين
php artisan storage:link || true


# تشغيل المهاجرات وزرع البيانات
echo "Running migrations and seeders..."
php artisan migrate --force || true
php artisan db:seed --force || true


# مسح وتحسين الكاش
php artisan config:clear || true
php artisan cache:clear || true

echo "Starting Apache on port $PORT..."
exec apache2-foreground
