#!/usr/bin/env bash
set -e

cd /var/www/html

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    if [ ! -f .env ]; then
        echo "[entrypoint] .env отсутствует — копирую из .env.example..."
        cp .env.example .env
    fi

    if ! grep -q "^APP_KEY=base64:" .env 2>/dev/null; then
        echo "[entrypoint] Генерирую APP_KEY..."
        php artisan key:generate --force --no-interaction || true
    fi
fi

# Права на каталоги
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

if [ "${WAIT_FOR_DB:-true}" = "true" ]; then
    echo "[entrypoint] Ожидаю PostgreSQL (${DB_HOST:-postgres}:${DB_PORT:-5432})..."
    until php -r "exit(@fsockopen(getenv('DB_HOST')?:'postgres', (int)(getenv('DB_PORT')?:5432)) ? 0 : 1);" 2>/dev/null; do
        sleep 2
    done
    echo "[entrypoint] PostgreSQL доступен."
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] Применяю миграции..."
    php artisan migrate --force --no-interaction || true
fi

exec "$@"
