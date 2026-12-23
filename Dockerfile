FROM php:8.3-apache

# 1. تثبيت الحزم ومكتبات النظام مع دعم كامل لمكتبة Intervention Image (WebP, JPEG, PNG) وقاعدة بيانات PostgreSQL
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libwebp-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libpq-dev \
    zip \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pdo pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd zip opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# 2. تثبيت Composer من الصورة الرسمية
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 3. إعداد خادم Apache لقراءة مجلد public وتفعيل توجيه الروابط
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && a2enmod rewrite

# 4. نسخ ملفات المشروع إلى السيرفر
WORKDIR /var/www/html
COPY . .

# 5. تثبيت حزم الـ Composer المتوافقة تماماً مع PHP 8.3
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

# 6. ضبط صلاحيات مجلدات الكاش والتخزين للارافيل
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# 7. تجهيز سكريبت الإقلاع وحل مشكلة نهايات أسطر ويندوز (CRLF) تلقائياً
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i -e 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 80 10000

ENTRYPOINT ["docker-entrypoint.sh"]
