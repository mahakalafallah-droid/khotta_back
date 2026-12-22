FROM php:8.2-apache

# 1. تثبيت الحزم ومكتبات النظام الأساسية (لدعم الصور والاتصال بقواعد البيانات)
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    libpq-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd zip opcache

# 2. تثبيت Composer من الصورة الرسمية
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 3. إعداد خادم Apache لدعم لارافيل وقراءة مجلد public
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# تفعيل خاصية mod_rewrite في Apache لتوجيه مسارات الـ API (api/...)
RUN a2enmod rewrite

# 4. نسخ ملفات المشروع إلى داخل الحاوية
WORKDIR /var/www/html
COPY . .

# 5. تثبيت حزم الملحقات الخاصة بـ Composer بدون حزم التطوير لتحسين السرعة
RUN composer install --no-dev --optimize-autoloader --no-interaction

# 6. ضبط صلاحيات مجلدي storage و bootstrap/cache لتجنب أخطاء 500
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# 7. تجهيز سكريبت بدء التشغيل
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Render يحدد المنفذ تلقائياً عبر المتغير $PORT
EXPOSE 80 10000

ENTRYPOINT ["docker-entrypoint.sh"]