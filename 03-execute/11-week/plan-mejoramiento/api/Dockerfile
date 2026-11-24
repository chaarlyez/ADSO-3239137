# Imagen del backend: PHP 8.3-fpm con las extensiones que Laravel y PostgreSQL necesitan y Composer.
# La máquina de desarrollo no tiene PHP ni Composer: todo vive aquí (RNF-5, ADR-001).

FROM php:8.3-fpm-alpine

# Extensiones de PHP + utilidades que Composer necesita para extraer paquetes (git, unzip).
#   - pdo_pgsql: driver de PostgreSQL.
#   - mbstring: requerida por Laravel 11 (depende de oniguruma).
RUN apk add --no-cache postgresql-dev libpq oniguruma-dev git unzip \
    && docker-php-ext-install pdo pdo_pgsql mbstring

# Composer desde la imagen oficial
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Instalar dependencias desde el lock (versiones fijas, reproducible hoy y en la sustentación)
# con la caché de capas: primero solo el manifiesto y el lock.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --prefer-dist --no-progress

# Luego el resto del código
COPY . .
RUN composer dump-autoload --optimize \
    && mkdir -p storage/app/photos storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
