#!/bin/sh
# Primer arranque con un solo comando (spec 001, D-07).
# Prepara .env, dependencias y assets si faltan, y después ejecuta el comando pedido.
set -e

cd /app

if [ -f artisan ]; then
    if [ ! -f .env ] && [ -f .env.example ]; then
        echo "[app] Creando .env a partir de .env.example"
        cp .env.example .env
    fi

    if [ ! -f vendor/autoload.php ]; then
        echo "[app] Instalando dependencias de Composer"
        composer install --no-interaction --prefer-dist --no-progress
    fi

    if [ -f .env ] && grep -qE '^APP_KEY=$' .env; then
        echo "[app] Generando APP_KEY"
        php artisan key:generate --force --no-interaction
    fi

    # Índices de MongoDB (spec 002, research D-25). Idempotente: solo aplica las migraciones pendientes.
    echo "[app] Aplicando migraciones"
    php artisan migrate --force --no-interaction

    if [ -f package.json ]; then
        if [ ! -d node_modules ]; then
            echo "[app] Instalando dependencias de npm"
            npm ci --no-audit --no-fund
        fi
        # Se compila en cada arranque (menos de 1 s) para que las clases de Tailwind
        # de las vistas nuevas nunca queden fuera del CSS.
        echo "[app] Compilando assets"
        npm run build
    fi

    mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
fi

exec "$@"
