#!/bin/bash
set -e

# ربط المنفذ بالمتغير التلقائي الذي يرسله Render ($PORT)
PORT=${PORT:-80}
sed -i "s/Listen 80/Listen $PORT/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:$PORT>/g" /etc/apache2/sites-available/000-default.conf

echo "Starting Application on port $PORT..."

# إنشاء اختصار مجلد التخزين للصور والملفات
php artisan storage:link || true

# تشغيل كاش الإعدادات والمسارات لتحسين الأداء
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# تشغيل المهاجرات تلقائياً على قاعدة بيانات Render
php artisan migrate --force || true

# تشغيل خادم Apache
exec apache2-foreground
