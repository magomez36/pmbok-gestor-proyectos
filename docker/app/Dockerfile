# Imagen de la aplicación (spec 001, D-06 y D-07).
# FrankenPHP (Caddy + PHP 8.4) sirve Laravel en modo clásico. La imagen incluye
# Composer y Node para que el equipo no necesite PHP ni Node en su máquina.

FROM composer:2 AS composer
FROM node:26-slim AS node

FROM dunglas/frankenphp:1-php8.4

# apcu: almacén compartido de las métricas de Prometheus entre los hilos de FrankenPHP (spec 011, D-07).
RUN install-php-extensions mongodb pcov intl zip pcntl apcu \
    && apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# Cobertura con pcov solo cuando se pide (Pest --coverage); sin coste en el resto.
RUN { echo 'pcov.enabled=1'; echo 'pcov.directory=/app/app'; } > "$PHP_INI_DIR/conf.d/zz-pcov.ini" \
    && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

ENV SERVER_NAME=":8000" \
    COMPOSER_HOME=/tmp/composer \
    npm_config_cache=/tmp/npm \
    XDG_CONFIG_HOME=/tmp/caddy-config \
    XDG_DATA_HOME=/tmp/caddy-data

# Directorios escribibles por cualquier usuario (el contenedor corre con el UID del
# desarrollador para no dejar archivos de root en el repositorio).
RUN mkdir -p /tmp/composer /tmp/npm /tmp/caddy-config /tmp/caddy-data \
    && chmod 1777 /tmp/composer /tmp/npm /tmp/caddy-config /tmp/caddy-data

WORKDIR /app

COPY docker/app/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/app/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint

EXPOSE 8000

ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
