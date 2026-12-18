FROM php:8.3-fpm-bookworm AS base

RUN echo 'Acquire::ForceIPv4 "true";' > /etc/apt/apt.conf.d/99force-ipv4

# Dependências do sistema
RUN apt-get update && apt-get install -y \
    git \
    libzip-dev \
    unzip \
    bash \
    libfreetype6-dev \
    libjpeg-dev \
    libpng-dev \
    mariadb-client \
    nano \
    nginx \
    libxml2-dev \
    libicu-dev \
    zlib1g-dev \
    libgdal-dev \
    libonig-dev \
    curl \
    cron \
    supervisor \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Extensões PHP
RUN docker-php-ext-install \
    bcmath \
    pdo_mysql \
    zip \
    pcntl \
    fileinfo \
    dom \
    xml \
    mbstring \
    intl \
    exif \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd

WORKDIR /var/www/app

# Composer (disponível para todos os stages)
RUN curl -sS https://getcomposer.org/installer | php \
    -- --install-dir=/usr/local/bin --filename=composer

# Código da aplicação
COPY . /var/www/app

# Nginx
COPY nginx.conf /etc/nginx/sites-enabled/default
RUN rm -f /etc/nginx/sites-enabled/default.conf

# Supervisor
COPY .docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
RUN mkdir -p /var/log/supervisor

# Permissões Laravel
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# =========================
# STAGE: TEST
# =========================
FROM base AS test

RUN composer install --dev --no-interaction
RUN echo "memory_limit = 512M" > /usr/local/etc/php/conf.d/memory-limit.ini

EXPOSE 80
EXPOSE 9000

COPY entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh
ENTRYPOINT ["/entrypoint.sh"]

# =========================
# STAGE: APP
# =========================
FROM base AS app

RUN composer install --no-dev --optimize-autoloader
RUN echo "memory_limit = 256M" > /usr/local/etc/php/conf.d/memory-limit.ini

EXPOSE 80
EXPOSE 9000

COPY entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh
ENTRYPOINT ["/entrypoint.sh"]
