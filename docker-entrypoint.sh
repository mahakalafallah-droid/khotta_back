#!/bin/bash
set -e

# ضبط منفذ Apache ليتوافق مع المنفذ الديناميكي الذي يحدده Render ($PORT)
PORT=${PORT:-80}
sed -i "s/Listen 80/Listen $PORT/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:$PORT>/g" /etc/apache2/sites-available/000-default.conf

echo "Starting container on port $PORT..."

# إنشاء اختصار مجلد الصور والملفات
php artisan storage:link || true

# تحسين الكاش الخاص بلارافيل
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# تشغيل المهاجرات تلقائياً إن وجدت قاعدة بيانات مربوطة
php artisan migrate --force || true

# بدء تشغيل خادم Apache
exec apache2-foreground