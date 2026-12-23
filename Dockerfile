# 1. PHP con las extensiones que hacen falta. La misma versión que en desarrollo.
FROM dunglas/frankenphp:1-php8.5-bookworm AS base
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions pdo_pgsql intl zip
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-descuelga.ini"
WORKDIR /app

# 2. Paquetes de PHP. Van antes que el código para no reinstalarlos en cada cambio.
FROM base AS paquetes
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# 3. Estilos y JavaScript.
FROM node:22-bookworm-slim AS estilos
WORKDIR /app
COPY package.json package-lock.json vite.config.ts ./
RUN npm ci --ignore-scripts
COPY resources ./resources
COPY --from=paquetes /app/vendor/laravel/framework/src/Illuminate/Pagination ./vendor/laravel/framework/src/Illuminate/Pagination
RUN npm run build

# 4. La aplicación montada.
# Sin config:cache ni route:cache: aquí todavía no existen APP_KEY ni las demás variables.
FROM paquetes AS montaje
COPY . .
COPY --from=estilos /app/public/build ./public/build
RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts \
    && php artisan package:discover \
    && php artisan view:cache

# 5. Imagen final: sin Composer, sin Node y sin permisos de administrador.
FROM base
COPY --from=montaje --chown=www-data:www-data /app /app
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy

# Nada secreto: APP_KEY, DB_URL y el usuario de prueba se ponen en Vercel o Render.
ENV PORT=80 \
    APP_NAME=Descuelga \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_LOCALE=es \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=pgsql \
    SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync

USER www-data
EXPOSE 80
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
