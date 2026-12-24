# ==============================================================================
# Dockerfile Multi-Stage de Producción — Plataforma Web Integral Todo-en-Uno
# Compatible con VPS, Render/Fly.io y despliegue local con Docker Compose
# ==============================================================================

# Etapa 1: Compilación de assets locales (Tailwind v4 + Vite 7, cero CDN)
FROM node:22-alpine AS assets
WORKDIR /build
COPY package.json package-lock.json vite.config.js ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY public ./public
RUN npm run build

# Etapa 2: Runtime PHP 8.3-FPM endurecido para producción
FROM php:8.3-fpm-alpine AS app
WORKDIR /var/www/html

RUN apk add --no-cache \
    bash \
    curl \
    freetype-dev \
    icu-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libsodium-dev \
    libzip-dev \
    mariadb-client \
    oniguruma-dev \
    postgresql-dev \
    tzdata \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        pdo_pgsql \
        sodium \
        zip \
    && apk del .build-deps \
    && rm -rf /var/cache/apk/* /tmp/pear

ENV TZ=America/Caracas

# Composer oficial para instalar dependencias de producción
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
COPY --from=assets /build/public/build ./public/build
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/99-plataforma-opcache.ini

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private/programas bootstrap/cache \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

USER www-data
EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD php -r 'exit(@fsockopen("127.0.0.1", 9000, $e, $s, 2) ? 0 : 1);'

CMD ["php-fpm"]

# Etapa 3: Nginx productivo con archivos public/ y assets compilados embebidos
FROM nginx:1.27-alpine AS nginx
WORKDIR /var/www/html

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY public ./public
COPY --from=assets /build/public/build ./public/build
RUN rm -rf ./public/storage && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage
