
# ==========================================
# STAGE 1: BUILD FRONTEND ASSETS
# ==========================================
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package*.json ./
RUN npm install

COPY . .
RUN npm run build


# ==========================================
# STAGE 2: LARAVEL APPLICATION
# ==========================================
FROM php:8.3-apache

# Install required system packages and SSL certificates
RUN apt-get update && apt-get install -y \
    ca-certificates \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && update-ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
    pdo_mysql \
    mbstring \
    bcmath \
    exif \
    pcntl \
    intl \
    zip \
    gd \
    opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*


# ==========================================
# INSTALL COMPOSER
# ==========================================
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer


# ==========================================
# LARAVEL WORKING DIRECTORY
# ==========================================
WORKDIR /var/www/html


# Copy Laravel application
COPY . .


# Copy compiled frontend assets
COPY --from=frontend /app/public/build ./public/build


# ==========================================
# INSTALL PRODUCTION DEPENDENCIES
# ==========================================
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-progress


# ==========================================
# APACHE CONFIGURATION FOR RENDER
# ==========================================
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:10000>/' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf '\n<Directory /var/www/html/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' >> /etc/apache2/apache2.conf \
    && a2enmod rewrite headers


# ==========================================
# PHP UPLOAD LIMITS & LARAVEL STORAGE
# ==========================================
RUN printf 'upload_max_filesize=10M\npost_max_size=12M\n' > /usr/local/etc/php/conf.d/uploads.ini \
    && mkdir -p \
    storage/app/public/profile-pictures \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage


# ==========================================
# RENDER PORT
# ==========================================
EXPOSE 10000


# ==========================================
# START APACHE
# ==========================================
CMD ["apache2-foreground"]
