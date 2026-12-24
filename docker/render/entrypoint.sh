#!/usr/bin/env bash
set -eu

cd /var/www/html

PORT_ACTUAL="${PORT:-10000}"

echo "[render] Configurando Nginx en puerto ${PORT_ACTUAL}..."
rm -f /etc/nginx/http.d/*.conf
sed "s/__PORT__/${PORT_ACTUAL}/g" /etc/nginx/templates/render-default.conf.template > /etc/nginx/http.d/default.conf

# Asegurar estructura de directorios (compatible con Render Persistent Disk)
mkdir -p \
    storage/database \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/public \
    storage/app/private/programas \
    bootstrap/cache \
    /run/nginx

# Inicializar base de datos SQLite y permisos para evitar 'readonly database' en modo WAL
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    SQLITE_PATH="${DB_DATABASE:-/var/www/html/storage/database/database.sqlite}"
    if [ "${SQLITE_PATH}" != ":memory:" ]; then
        SQLITE_DIR="$(dirname "${SQLITE_PATH}")"
        mkdir -p "${SQLITE_DIR}"
        if [ ! -s "${SQLITE_PATH}" ] && [ -s /var/www/html/database/database.sqlite ]; then
            echo "[render] Precargando datos iniciales desde database/database.sqlite..."
            cp /var/www/html/database/database.sqlite "${SQLITE_PATH}"
        fi
        touch "${SQLITE_PATH}"
        chown -R www-data:www-data "${SQLITE_DIR}"
        chmod 775 "${SQLITE_DIR}"
        chmod 664 "${SQLITE_PATH}"
    fi
fi

ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Validar APP_KEY obligatoria en producción
if [ -z "${APP_KEY:-}" ]; then
    echo "[render] ERROR: La variable de entorno APP_KEY no está configurada." >&2
    echo "[render] Genera una clave con 'php artisan key:generate --show' y configúrala en Render." >&2
    exit 1
fi

echo "[render] Compilando cachés de Laravel como www-data..."
su -s /bin/bash www-data -c 'php /var/www/html/artisan config:clear >/dev/null 2>&1 || true'
su -s /bin/bash www-data -c 'php /var/www/html/artisan config:cache'
su -s /bin/bash www-data -c 'php /var/www/html/artisan route:cache'
su -s /bin/bash www-data -c 'php /var/www/html/artisan view:cache'

echo "[render] Ejecutando migraciones de base de datos como www-data..."
INTENTO=1
MAX_INTENTOS=5
until su -s /bin/bash www-data -c 'php /var/www/html/artisan migrate --force'; do
    if [ "${INTENTO}" -ge "${MAX_INTENTOS}" ]; then
        echo "[render] ERROR: No se pudieron ejecutar las migraciones tras ${MAX_INTENTOS} intentos." >&2
        exit 1
    fi
    echo "[render] Reintentando migración (${INTENTO}/${MAX_INTENTOS}) en 3 segundos..."
    INTENTO=$((INTENTO + 1))
    sleep 3
done

if [ -n "${SEED_SUPERADMIN_EMAIL:-}" ] && [ -n "${SEED_SUPERADMIN_PASSWORD:-}" ]; then
    echo "[render] Ejecutando ProduccionSeeder (idempotente) como www-data..."
    su -s /bin/bash www-data -c 'php /var/www/html/artisan db:seed --class=ProduccionSeeder --force'
else
    echo "[render] Aviso: SEED_SUPERADMIN_EMAIL o SEED_SUPERADMIN_PASSWORD vacías; omitiendo ProduccionSeeder."
fi

echo "[render] Iniciando PHP-FPM..."
php-fpm -D

# Worker de colas embebido (desactivable si se usa un Background Worker dedicado en Render)
if [ "${RUN_EMBEDDED_WORKER:-true}" = "true" ]; then
    echo "[render] Iniciando Queue Worker embebido..."
    su -s /bin/bash www-data -c 'while true; do php /var/www/html/artisan queue:work --sleep=3 --tries=3 --timeout=60 --max-time=3600; sleep 2; done' &
fi

# Scheduler embebido (desactivable si se usa un Cron Job externo en Render)
if [ "${RUN_EMBEDDED_SCHEDULER:-true}" = "true" ]; then
    echo "[render] Iniciando Scheduler embebido..."
    su -s /bin/bash www-data -c 'while true; do php /var/www/html/artisan schedule:work; sleep 5; done' &
fi

echo "[render] Iniciando Nginx en primer plano..."
exec nginx -g 'daemon off;'
