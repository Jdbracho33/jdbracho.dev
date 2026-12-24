@echo off
chcp 65001 >nul
cd /d "%~dp0"
title Instalador Automatizado - Plataforma Web Integral Todo-en-Uno
color 0A
cls

echo =====================================================================
echo    INSTALADOR AUTOMATIZADO - PLATAFORMA WEB INTEGRAL TODO-EN-UNO
echo    Compatible con Windows 10, 11 y Windows Server
echo =====================================================================
echo.

:: 1. Verificar PHP, version >= 8.2 y extensiones requeridas
echo [1/8] Verificando instalacion de PHP (^>= 8.2) y extensiones...
php -v >nul 2>&1
if %errorlevel% neq 0 (
    color 0C
    echo [ERROR] PHP no esta instalado o no se encuentra en la variable PATH.
    echo Instale PHP 8.2+ o use Laragon / XAMPP:
    echo   https://laragon.org/download/
    pause
    exit /b 1
)

php -r "exit(version_compare(PHP_VERSION, '8.2.0', '>=') ? 0 : 1);"
if %errorlevel% neq 0 (
    color 0C
    echo [ERROR] Se requiere PHP 8.2 o superior.
    php -r "echo 'Version detectada: v'.PHP_VERSION.PHP_EOL;"
    pause
    exit /b 1
)
for /f "delims=" %%v in ('php -r "echo PHP_VERSION;"') do echo      PHP detectado: v%%v

php -r "$req=['pdo','pdo_mysql','mbstring','xml','curl','bcmath','gd','zip','intl','fileinfo','openssl']; $miss=array_values(array_filter($req, fn($e)=>!extension_loaded($e))); if($miss){fwrite(STDERR, 'Faltan extensiones: '.implode(', ', $miss).PHP_EOL); exit(1);}"
if %errorlevel% neq 0 (
    color 0C
    echo [ERROR] Habilite las extensiones indicadas en su archivo php.ini
    echo         (quite el punto y coma ';' inicial en extension=...).
    echo         Puede ubicar php.ini ejecutando: php --ini
    pause
    exit /b 1
)
echo      Todas las extensiones requeridas estan activas.
echo.

:: 2. Verificar Composer
echo [2/8] Verificando instalacion de Composer...
composer --version >nul 2>&1
if %errorlevel% neq 0 (
    color 0C
    echo [ERROR] Composer no esta instalado o no se encuentra en el PATH.
    echo Descargue Composer desde: https://getcomposer.org/download/
    pause
    exit /b 1
)
echo      Composer detectado correctamente.
echo.

:: 3. Configurar archivo de entorno (.env)
echo [3/8] Configurando archivo de entorno (.env)...
if not exist .env (
    copy .env.example .env >nul
    echo      Archivo .env creado a partir de .env.example.
) else (
    echo      El archivo .env ya existe. Se mantendra la configuracion actual.
)
echo.

:: 4. Instalar dependencias de Composer
echo [4/8] Instalando dependencias PHP con Composer...
call composer install --no-interaction --prefer-dist --optimize-autoloader
if %errorlevel% neq 0 (
    color 0C
    echo [ERROR] Fallo la instalacion de dependencias de Composer.
    pause
    exit /b 1
)
echo.

:: 5. Generar Clave de Cifrado (solo si APP_KEY esta vacia)
echo [5/8] Verificando Clave de Aplicacion (APP_KEY)...
findstr /R "^APP_KEY=base64:" .env >nul 2>&1
if %errorlevel% equ 0 (
    echo      APP_KEY ya configurada. Se conserva intacta.
) else (
    call php artisan key:generate --force
    if %errorlevel% neq 0 (
        color 0C
        echo [ERROR] No se pudo generar APP_KEY.
        pause
        exit /b 1
    )
)
echo.

:: 6. Compilar assets locales (Tailwind v4 + Vite, 100%% offline)
echo [6/8] Compilando assets locales (npm run build)...
where npm >nul 2>&1
if %errorlevel% equ 0 (
    call npm ci --no-audit --no-fund
    if %errorlevel% neq 0 call npm install --no-audit --no-fund
    call npm run build
    if %errorlevel% neq 0 (
        color 0C
        echo [ERROR] Fallo la compilacion de assets con Vite.
        pause
        exit /b 1
    )
) else (
    echo      [AVISO] Node.js / npm no detectado. Asegurese de incluir public\build precompilado.
)
echo.

:: 7. Enlace de Almacenamiento (Storage Link)
echo [7/8] Creando enlace de almacenamiento para logotipos e imagenes...
call php artisan storage:link
if %errorlevel% neq 0 (
    echo      [AVISO] No se pudo crear el enlace simbolico storage:link.
    echo              En Windows, ejecute este script como Administrador o active
    echo              el Modo de Desarrollador en Configuracion de Windows.
)
echo.

:: 8. Base de Datos
echo =====================================================================
echo    CONFIGURACION DE LA BASE DE DATOS
echo =====================================================================
echo Asegurese de que MySQL/MariaDB (Laragon, XAMPP o servicio MySQL)
echo este ENCENDIDO y configurado en .env.
echo.
echo   [1] Desarrollo / Demo (migrate:fresh --seed)  [BORRA DATOS EXISTENTES]
echo   [2] Produccion limpia (migrate --force + ProduccionSeeder + optimize)
echo   [3] Omitir por ahora
echo.
set /p opcionBD="Seleccione una opcion (1/2/3): "
if "%opcionBD%"=="1" (
    echo Ejecutando migraciones frescas y seeders de demostracion...
    call php artisan migrate:fresh --seed
) else if "%opcionBD%"=="2" (
    echo Ejecutando migraciones y ProduccionSeeder ^(sin datos demo^)...
    call php artisan migrate --force
    call php artisan db:seed --class=ProduccionSeeder --force
    call php artisan optimize
) else (
    echo Configuracion de base de datos omitida.
)
echo.

color 0A
echo =====================================================================
echo    INSTALACION COMPLETADA EXITOSAMENTE
echo =====================================================================
echo.
echo Para iniciar la plataforma:
echo  1. Haga doble clic en: iniciar_windows.bat
echo  2. O ejecute en consola: composer run dev:win
echo.
echo Acceso al sistema:
echo  - URL: http://127.0.0.1:8000
echo  - En produccion configure SEED_SUPERADMIN_EMAIL y SEED_SUPERADMIN_PASSWORD en .env.
echo.
pause
