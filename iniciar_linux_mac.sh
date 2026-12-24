#!/usr/bin/env bash

# Iniciar servidor web y worker de colas en Linux (Debian/Ubuntu/etc.) y macOS
set -e

cd "$(dirname "${BASH_SOURCE[0]}")"

if [ ! -f .env ] || [ ! -d vendor ]; then
    echo "[ERROR] El proyecto aún no está instalado (falta .env o vendor/)."
    echo "Ejecute primero: bash instalar_linux_mac.sh"
    exit 1
fi

APP_PORT="${APP_PORT:-8000}"

echo "====================================================================="
echo "   INICIANDO SERVIDOR - PLATAFORMA WEB INTEGRAL TODO-EN-UNO"
echo "====================================================================="
echo ""

mkdir -p storage/logs
echo "Iniciando worker de correos/colas en segundo plano (storage/logs/queue-worker.log)..."
php artisan queue:listen --tries=3 --sleep=2 --timeout=60 >> storage/logs/queue-worker.log 2>&1 &
QUEUE_PID=$!

cleanup() {
    if kill -0 "$QUEUE_PID" >/dev/null 2>&1; then
        kill "$QUEUE_PID" >/dev/null 2>&1 || true
        wait "$QUEUE_PID" >/dev/null 2>&1 || true
    fi
}
trap cleanup EXIT INT TERM

echo "Abriendo el navegador en http://127.0.0.1:${APP_PORT} ..."
if [[ "$OSTYPE" == "darwin"* ]]; then
    (sleep 2 && open "http://127.0.0.1:${APP_PORT}") >/dev/null 2>&1 &
elif command -v xdg-open >/dev/null 2>&1; then
    (sleep 2 && xdg-open "http://127.0.0.1:${APP_PORT}") >/dev/null 2>&1 &
fi

echo "Presione CTRL+C para detener el servidor y el worker de colas."
echo ""
php artisan serve --host=127.0.0.1 --port="${APP_PORT}"
