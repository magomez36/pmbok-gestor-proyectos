# Imagen de producción (spec 011, research D-19 y D-20).
# La misma imagen se mide en el entorno temporal de cada PR y se despliega en Render.
# Sin Composer, Node, pcov ni git; usuario no root; configuración no secreta en ENV.
#
#   docker build -f docker/produccion/Dockerfile --build-arg APP_COMMIT=$(git rev-parse HEAD) -t pmbok-app:produccion .

# --- base: PHP con las extensiones que usa la aplicación ---------------------------------
FROM dunglas/frankenphp:1-php8.4 AS base

RUN install-php-extensions mongodb intl zip pcntl apcu opcache

# --- dependencias: vendor/ sin paquetes de desarrollo y con el autoload optimizado --------
FROM base AS dependencias

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY routes ./routes
COPY artisan ./
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative --no-interaction --no-scripts \
    && php artisan package:discover --ansi

# --- assets: CSS y JS compilados con Vite --------------------------------------------------
FROM node:26-slim AS assets

WORKDIR /app

COPY package.json package-lock.json .npmrc vite.config.js ./
RUN npm ci --no-audit --no-fund

COPY resources ./resources
COPY app ./app
RUN npm run build

# --- final -----------------------------------------------------------------------------------
FROM base AS final

ARG APP_COMMIT=""

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && useradd --uid 10001 --user-group --no-create-home --shell /usr/sbin/nologin app \
    # Sin capacidades extra: escucha en un puerto alto (8000 o el PORT de Render).
    && setcap -r /usr/local/bin/frankenphp

COPY docker/produccion/php.ini "$PHP_INI_DIR/conf.d/zz-produccion.ini"
COPY docker/produccion/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/produccion/entrypoint.sh /usr/local/bin/app-entrypoint

WORKDIR /app

COPY --chown=app:app app ./app
COPY --chown=app:app config ./config
COPY --chown=app:app database ./database
COPY --chown=app:app lang ./lang
COPY --chown=app:app public ./public
COPY --chown=app:app resources ./resources
COPY --chown=app:app routes ./routes
COPY --chown=app:app artisan composer.json VERSION ./
COPY --from=dependencias --chown=app:app /app/vendor ./vendor
COPY --from=dependencias --chown=app:app /app/bootstrap ./bootstrap
COPY --from=assets --chown=app:app /app/public/build ./public/build

RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs \
    && chown -R app:app storage /config /data \
    && chmod +x /usr/local/bin/app-entrypoint

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_COMMIT=${APP_COMMIT} \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=file \
    CACHE_STORE=file \
    MAIL_MAILER=log \
    DB_TIMEOUT_MS=10000 \
    APP_MEMORIA_LIMITE_MB=512 \
    FRANKENPHP_HILOS=4 \
    PORT=8000

USER app

EXPOSE 8000

ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
