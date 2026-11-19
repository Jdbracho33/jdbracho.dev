#!/usr/bin/env bash

# Iniciar servidor para Linux y macOS
echo "====================================================================="
echo "   INICIANDO SERVIDOR - SOFTWARE ADMINISTRATIVO MULTIMONEDA"
echo "====================================================================="
echo ""
echo "Abriendo el navegador en http://127.0.0.1:8000 ..."

# Abrir navegador segun el sistema operativo
if [[ "$OSTYPE" == "darwin"* ]]; then
    open http://127.0.0.1:8000 &
elif which xdg-open > /dev/null; then
    xdg-open http://127.0.0.1:8000 &
fi

echo "Presione CTRL+C para detener el servidor local."
echo ""
php artisan serve --port=8000
