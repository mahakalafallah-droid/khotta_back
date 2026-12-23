#!/bin/bash
set -e

# ربط المنفذ
PORT=${PORT:-80}
sed -i "s/Listen 80/Listen $PORT/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:$PORT>/g" /etc/apache2/sites-available/000-default.conf

echo "Starting Application on port $PORT..."

# اختصار التخزين
php artisan storage:link || true

# الكاش
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# إنشاء الجداول وتنزيل الكتب والمستخدمين في قاعدة بيانات Render تلقائياً
php artisan migrate --force || true
php artisan db:seed --force || true

# تشغيل خادم Apache
exec apache2-foreground