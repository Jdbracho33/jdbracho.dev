#!/usr/bin/env bash

# =====================================================================
#    INSTALADOR AUTOMATIZADO - SOFTWARE ADMINISTRATIVO MULTIMONEDA
#    Compatible con Linux (Ubuntu, Debian, Arch, CentOS) y macOS
# =====================================================================

set -e

# Colores para salida de terminal
GREEN='\033[0;32m'
BLUE='\033[0;34m'
RED='\033[0;31m'
NC='\033[0m' # No Color

echo -e "${BLUE}=====================================================================${NC}"
echo -e "${BLUE}   INSTALADOR AUTOMATIZADO - SOFTWARE ADMINISTRATIVO MULTIMONEDA     ${NC}"
echo -e "${BLUE}   Compatible con Linux y macOS                                      ${NC}"
echo -e "${BLUE}=====================================================================${NC}\n"

# 1. Verificar PHP
echo -e "${GREEN}[1/6] Verificando instalacion de PHP...${NC}"
if ! command -v php &> /dev/null; then
    echo -e "${RED}[ERROR] PHP no esta instalado en este equipo.${NC}"
    echo "En Ubuntu/Debian instale con: sudo apt install php8.2 php8.2-cli php8.2-mysql php8.2-mbstring php8.2-xml php8.2-curl php8.2-bcmath"
    echo "En macOS instale con: brew install php"
    exit 1
fi
PHP_VER=$(php -r "echo PHP_VERSION;")
echo -e "      PHP detectado: v${PHP_VER}\n"

# 2. Verificar Composer
echo -e "${GREEN}[2/6] Verificando instalacion de Composer...${NC}"
if ! command -v composer &> /dev/null; then
    echo -e "${RED}[ERROR] Composer no esta instalado.${NC}"
    echo "Descarguelo e instale desde: https://getcomposer.org/download/"
    exit 1
fi
echo -e "      Composer detectado correctamente.\n"

# 3. Configurar archivo .env
echo -e "${GREEN}[3/6] Configurando archivo de entorno (.env)...${NC}"
if [ ! -f .env ]; then
    cp .env.example .env
    echo -e "      Archivo .env creado a partir de .env.example.\n"
else
    echo -e "      El archivo .env ya existe. Se mantendra la configuracion actual.\n"
fi

# 4. Instalar dependencias con Composer
echo -e "${GREEN}[4/6] Instalando dependencias del proyecto...${NC}"
composer install --no-interaction --prefer-dist --optimize-autoloader
echo ""

# 5. Generar Clave de Aplicacion
echo -e "${GREEN}[5/6] Generando Clave de Aplicacion (APP_KEY)...${NC}"
php artisan key:generate --force
echo ""

# 6. Enlace de Almacenamiento
echo -e "${GREEN}[6/6] Creando enlace de almacenamiento (storage:link)...${NC}"
php artisan storage:link || true
echo ""

# 7. Base de Datos
echo -e "${BLUE}=====================================================================${NC}"
echo -e "${BLUE}   CONFIGURACION DE LA BASE DE DATOS                                 ${NC}"
echo -e "${BLUE}=====================================================================${NC}"
read -p "¿Desea ejecutar las migraciones y seeders iniciales ahora? (s/n): " RUN_MIGRATE
if [[ "$RUN_MIGRATE" =~ ^[sS]$ ]]; then
    echo "Ejecutando migraciones y seeders..."
    php artisan migrate --seed --force
fi

echo -e "\n${GREEN}=====================================================================${NC}"
echo -e "${GREEN}   INSTALACION COMPLETADA EXITOSAMENTE!                              ${NC}"
echo -e "${GREEN}=====================================================================${NC}\n"
echo "Para iniciar el servidor:"
echo " 1. Ejecute el script: bash iniciar_linux_mac.sh"
echo " 2. O ejecute directamente: php artisan serve"
echo ""
echo "Acceso al sistema:"
echo " - URL: http://127.0.0.1:8000"
echo " - Usuario: admin@admin.com"
echo ""
