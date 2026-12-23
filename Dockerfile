
FROM node:24-alpine AS base

# Build frontend assets
FROM base AS static-builder

RUN apk add --no-cache libc6-compat

WORKDIR /app

COPY package.json package-lock.json* ./

RUN if [ -f package-lock.json ]; then npm ci; \
    else echo "Lockfile not found."; \
    fi

COPY . .

RUN if [ -f package-lock.json ]; then npm run build; \
    else echo "Lockfile not found."; \
    fi


# PHP / FrankenPHP application
FROM dunglas/frankenphp:1-php8.4-bookworm

# Install Composer
RUN curl -sS https://getcomposer.org/installer \
    | php -- --install-dir=/usr/local/bin --filename=composer

# Install system dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    supervisor \
    unzip \
    git \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN install-php-extensions \
    pcntl \
    ctype \
    curl \
    dom \
    fileinfo \
    filter \
    hash \
    mbstring \
    openssl \
    pcre \
    pdo \
    pdo_mysql \
    pdo_pgsql \
    session \
    tokenizer \
    xml \
    zip \
    intl \
    gd

# Install PhpRedis without optional serializers
RUN pecl install redis --configureoptions="--enable-redis-igbinary=no --enable-redis-lzf=no --enable-redis-zstd=no --enable-redis-msgpack=no --enable-redis-phpser=no --enable-redis-lz4=no" \
    && docker-php-ext-enable redis

WORKDIR /app

COPY . /app

COPY .env.production /app/.env

# Copy frontend build
COPY --from=static-builder /app/public/build ./public/build

ENV COMPOSER_ALLOW_SUPERUSER=1

# Install Laravel dependencies
RUN composer install --optimize-autoloader --no-dev

# Laravel optimizations
RUN php artisan config:clear \
    && php artisan view:clear \
    && php artisan optimize:clear -e cache \
    && php artisan optimize \
    && php artisan storage:link

# Supervisor configuration
COPY supervisord.conf /etc/supervisor/conf.d/supervisord.conf

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]