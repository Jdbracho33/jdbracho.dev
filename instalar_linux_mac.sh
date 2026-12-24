#!/usr/bin/env bash

# =====================================================================
#    INSTALADOR AUTOMATIZADO - PLATAFORMA WEB INTEGRAL TODO-EN-UNO
#    Compatible con Linux basado en Debian (Debian, Ubuntu, Mint, Pop!_OS),
#    otras distros Linux y macOS
# =====================================================================

set -e

# Situarse siempre en la raíz del proyecto sin importar desde dónde se invoque
cd "$(dirname "${BASH_SOURCE[0]}")"

# Colores para salida de terminal
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

echo -e "${BLUE}=====================================================================${NC}"
echo -e "${BLUE}   INSTALADOR AUTOMATIZADO - PLATAFORMA WEB INTEGRAL TODO-EN-UNO     ${NC}"
echo -e "${BLUE}   Compatible con Debian / Ubuntu / Linux y macOS                    ${NC}"
echo -e "${BLUE}=====================================================================${NC}\n"

ES_DEBIAN=0
if command -v apt-get >/dev/null 2>&1; then
    ES_DEBIAN=1
fi

EXTENSIONES_REQUERIDAS=(pdo pdo_mysql mbstring xml curl bcmath gd zip intl fileinfo openssl)

# 1. Verificar PHP y versión >= 8.2
echo -e "${GREEN}[1/8] Verificando instalación de PHP (>= 8.2) y extensiones...${NC}"
if ! command -v php >/dev/null 2>&1; then
    echo -e "${RED}[ERROR] PHP no está instalado en este equipo.${NC}"
    if [ "$ES_DEBIAN" -eq 1 ]; then
        CMD_PHP="sudo apt update && sudo apt install -y php php-cli php-mysql php-mbstring php-xml php-curl php-bcmath php-gd php-zip php-intl unzip curl"
        echo -e "En Debian/Ubuntu instale con:\n  ${YELLOW}${CMD_PHP}${NC}"
        read -r -p "¿Desea instalar PHP y sus extensiones ahora con apt? (s/n): " INSTALAR_PHP
        if [[ "$INSTALAR_PHP" =~ ^[sS]$ ]]; then
            sudo apt update && sudo apt install -y php php-cli php-mysql php-mbstring php-xml php-curl php-bcmath php-gd php-zip php-intl unzip curl
        else
            exit 1
        fi
    else
        echo "En macOS instale con: brew install php"
        exit 1
    fi
fi

PHP_VER=$(php -r "echo PHP_VERSION;")
PHP_MINOR=$(php -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;")
if ! php -r "exit(version_compare(PHP_VERSION, '8.2.0', '>=') ? 0 : 1);"; then
    echo -e "${RED}[ERROR] Se requiere PHP 8.2 o superior. Versión detectada: v${PHP_VER}.${NC}"
    if [ "$ES_DEBIAN" -eq 1 ]; then
        echo -e "En Debian/Ubuntu puede instalar PHP 8.2/8.3 (ej. desde repositorio Ondřej Surý si su versión es antigua)."
    fi
    exit 1
fi
echo -e "      PHP detectado: v${PHP_VER}"

# Verificar extensiones requeridas
FALTANTES=()
for ext in "${EXTENSIONES_REQUERIDAS[@]}"; do
    if ! php -r "exit(extension_loaded('${ext}') ? 0 : 1);"; then
        FALTANTES+=("$ext")
    fi
done

if [ "${#FALTANTES[@]}" -gt 0 ]; then
    echo -e "${RED}[ERROR] Faltan extensiones de PHP: ${FALTANTES[*]}${NC}"
    if [ "$ES_DEBIAN" -eq 1 ]; then
        PAQUETES_APT=()
        for ext in "${FALTANTES[@]}"; do
            case "$ext" in
                pdo_mysql) PAQUETES_APT+=("php${PHP_MINOR}-mysql") ;;
                mbstring|xml|curl|bcmath|gd|zip|intl) PAQUETES_APT+=("php${PHP_MINOR}-${ext}") ;;
            esac
        done
        # Eliminar posibles duplicados
        if [ "${#PAQUETES_APT[@]}" -gt 0 ]; then
            read -r -a PAQUETES_UNICOS <<< "$(printf '%s\n' "${PAQUETES_APT[@]}" | sort -u | tr '\n' ' ')"
            echo -e "En Debian/Ubuntu instale las extensiones faltantes con:\n  ${YELLOW}sudo apt update && sudo apt install -y ${PAQUETES_UNICOS[*]}${NC}"
            read -r -p "¿Desea instalarlas ahora? (s/n): " INSTALAR_EXT
            if [[ "$INSTALAR_EXT" =~ ^[sS]$ ]]; then
                sudo apt update && sudo apt install -y "${PAQUETES_UNICOS[@]}"
            else
                exit 1
            fi
        fi
    else
        exit 1
    fi
fi
echo -e "      Todas las extensiones requeridas están activas.\n"

# 2. Verificar Composer
echo -e "${GREEN}[2/8] Verificando instalación de Composer...${NC}"
if ! command -v composer >/dev/null 2>&1; then
    echo -e "${RED}[ERROR] Composer no está instalado.${NC}"
    if [ "$ES_DEBIAN" -eq 1 ]; then
        echo -e "En Debian/Ubuntu instale con:\n  ${YELLOW}sudo apt update && sudo apt install -y composer${NC}"
    fi
    echo "O desde: https://getcomposer.org/download/"
    exit 1
fi
echo -e "      Composer detectado correctamente.\n"

# 3. Configurar archivo .env
echo -e "${GREEN}[3/8] Configurando archivo de entorno (.env)...${NC}"
if [ ! -f .env ]; then
    cp .env.example .env
    echo -e "      Archivo .env creado a partir de .env.example.\n"
else
    echo -e "      El archivo .env ya existe. Se mantendrá la configuración actual.\n"
fi

# 4. Instalar dependencias con Composer
echo -e "${GREEN}[4/8] Instalando dependencias PHP con Composer...${NC}"
composer install --no-interaction --prefer-dist --optimize-autoloader
echo ""

# 5. Generar Clave de Aplicación (solo si APP_KEY está vacía)
echo -e "${GREEN}[5/8] Verificando Clave de Aplicación (APP_KEY)...${NC}"
if grep -qE '^APP_KEY=base64:' .env; then
    echo -e "      APP_KEY ya configurada. Se conserva intacta.\n"
else
    php artisan key:generate --force
    echo ""
fi

# 6. Compilar assets locales (Tailwind v4 + Vite, 100% offline sin CDN)
echo -e "${GREEN}[6/8] Compilando assets locales (npm run build)...${NC}"
if command -v npm >/dev/null 2>&1; then
    npm ci --no-audit --no-fund || npm install --no-audit --no-fund
    npm run build
    echo ""
else
    echo -e "${YELLOW}      [AVISO] Node.js / npm no detectado.${NC}"
    if [ "$ES_DEBIAN" -eq 1 ]; then
        echo -e "      En Debian/Ubuntu instale con: ${YELLOW}sudo apt update && sudo apt install -y nodejs npm${NC}"
    fi
    echo -e "      Asegúrese de contar con la carpeta public/build precompilada.\n"
fi

# 7. Enlace de Almacenamiento y permisos de escritura
echo -e "${GREEN}[7/8] Creando enlace de almacenamiento y asegurando permisos...${NC}"
php artisan storage:link || true
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
echo -e "      Permisos aplicados en storage/ y bootstrap/cache/.\n"

# 8. Base de Datos
echo -e "${BLUE}=====================================================================${NC}"
echo -e "${BLUE}   CONFIGURACIÓN DE LA BASE DE DATOS                                 ${NC}"
echo -e "${BLUE}=====================================================================${NC}"
echo "Asegúrese de que MySQL/MariaDB esté activo y configurado en .env."
if [ "$ES_DEBIAN" -eq 1 ]; then
    echo "(En Debian/Ubuntu: sudo systemctl status mariadb || sudo systemctl status mysql)"
fi
echo ""
echo "  [1] Desarrollo / Demo (migrate:fresh --seed)  [BORRA DATOS EXISTENTES]"
echo "  [2] Producción limpia (migrate --force + ProduccionSeeder + optimize)"
echo "  [3] Omitir por ahora"
echo ""
read -r -p "Seleccione una opción (1/2/3): " OPCION_BD
case "$OPCION_BD" in
    1)
        echo "Ejecutando migraciones frescas y seeders de demostración..."
        php artisan migrate:fresh --seed
        ;;
    2)
        echo "Ejecutando migraciones y ProduccionSeeder (sin datos demo)..."
        php artisan migrate --force
        php artisan db:seed --class=ProduccionSeeder --force
        php artisan optimize
        ;;
    *)
        echo "Configuración de base de datos omitida. Puede ejecutarla luego con php artisan migrate."
        ;;
esac

echo -e "\n${GREEN}=====================================================================${NC}"
echo -e "${GREEN}   INSTALACIÓN COMPLETADA EXITOSAMENTE                               ${NC}"
echo -e "${GREEN}=====================================================================${NC}\n"
echo "Para iniciar la plataforma:"
echo "  1. Ejecute: bash iniciar_linux_mac.sh"
echo "  2. O use:   composer run dev"
echo ""
echo "Acceso al sistema:"
echo "  - URL: http://127.0.0.1:8000"
echo "  - En producción configure SEED_SUPERADMIN_EMAIL y SEED_SUPERADMIN_PASSWORD en .env."
echo ""
