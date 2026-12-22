# ==============================================================================
# PartKu Laravel 12 + Vite + PostgreSQL (Supabase) Production Dockerfile
# Optimized for Render.com Web Service (Free & Paid Plans)
# ==============================================================================
FROM php:8.3-apache

# 1. Install system dependencies & PostgreSQL/GD libraries
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    unzip \
    ca-certificates \
    gnupg \
    libpq-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libzip-dev \
    libonig-dev \
    libxml2-dev \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

# 2. Configure & install PHP extensions (including pgsql + pdo_pgsql)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        pgsql \
        gd \
        zip \
        mbstring \
        bcmath \
        pcntl \
        opcache

# 3. Enable Apache mod_rewrite & mod_headers, point DocumentRoot to /public
RUN a2enmod rewrite headers

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# 4. Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 5. Copy application source
WORKDIR /var/www/html
COPY . .

# 6. Install PHP dependencies & build Vite frontend assets
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist \
    && npm ci --no-audit --no-fund \
    && npm run build \
    && rm -rf node_modules

# 7. Ensure writable permissions for Laravel storage & cache + start script
RUN mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs storage/app/public/payment_proofs public/uploads/products public/uploads/payments bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads \
    && chmod -R 775 storage bootstrap/cache public/uploads \
    && sed -i 's/\r$//' /var/www/html/start.sh \
    && chmod +x /var/www/html/start.sh

# Render binds to $PORT (default 10000)
EXPOSE 10000

CMD ["/var/www/html/start.sh"]
