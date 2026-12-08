#!/bin/sh
# Arranque de la imagen de producción (spec 011, research D-20).
# Render Free no tiene pre-deploy ni shell: las cachés, las migraciones (índices idempotentes) y los
# datos de demostración se preparan aquí, en cada arranque.
set -eu

cd /app

faltan=""
[ -n "${APP_KEY:-}" ] || faltan="$faltan APP_KEY"
if [ -z "${DB_URI:-}" ] && [ -z "${DB_HOST:-}" ]; then
    faltan="$faltan DB_URI"
fi
if [ -n "$faltan" ]; then
    echo "[arranque] Faltan variables de entorno obligatorias:$faltan. Configúralas en el alojamiento (docs/despliegue.md)." >&2
    exit 1
fi

# Render indica el puerto en PORT.
export SERVER_NAME=":${PORT:-8000}"

echo "[arranque] Generando cachés de configuración, rutas, vistas y eventos"
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction
php artisan event:cache --no-interaction

echo "[arranque] Aplicando migraciones"
php artisan migrate --force --no-interaction

# Nunca impide el arranque (research D-25).
php artisan despliegue:demostracion --no-interaction \
    || echo "[arranque] Aviso: no se pudieron preparar los datos de demostración; la aplicación arranca igualmente." >&2

echo "[arranque] Iniciando FrankenPHP en ${SERVER_NAME}"
exec "$@"
