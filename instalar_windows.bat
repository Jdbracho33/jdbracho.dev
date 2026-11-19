@echo off
title Instalador Automatizado - ERP Administrativo Multimoneda
color 0A
cls

echo =====================================================================
echo    INSTALADOR AUTOMATIZADO - SOFTWARE ADMINISTRATIVO MULTIMONEDA
echo    Compatible con Windows 10, 11 y Windows Server
echo =====================================================================
echo.

:: 1. Verificar PHP
echo [1/6] Verificando instalacion de PHP...
php -v >nul 2>&1
if %errorlevel% neq 0 (
    color 0C
    echo [ERROR] PHP no esta instalado o no se encuentra en la variable PATH.
    echo Por favor instale PHP 8.2 o superior, o use Laragon / XAMPP.
    echo Descargue Laragon desde: https://laragon.org/download/
    pause
    exit /b
)
echo      PHP detectado correctamente.
echo.

:: 2. Verificar Composer
echo [2/6] Verificando instalacion de Composer...
composer --version >nul 2>&1
if %errorlevel% neq 0 (
    color 0C
    echo [ERROR] Composer no esta instalado o no se encuentra en el PATH.
    echo Descargue Composer desde: https://getcomposer.org/download/
    pause
    exit /b
)
echo      Composer detectado correctamente.
echo.

:: 3. Configurar archivo de entorno (.env)
echo [3/6] Configurando archivo de entorno (.env)...
if not exist .env (
    copy .env.example .env >nul
    echo      Archivo .env creado a partir de .env.example.
) else (
    echo      El archivo .env ya existe. Se mantendra la configuracion actual.
)
echo.

:: 4. Instalar dependencias de Composer
echo [4/6] Instalando dependencias del sistema con Composer...
call composer install --no-interaction --prefer-dist --optimize-autoloader
echo.

:: 5. Generar Clave de Cifrado
echo [5/6] Generando Clave de Aplicacion (APP_KEY)...
call php artisan key:generate --force
echo.

:: 6. Enlace de Almacenamiento (Storage Link)
echo [6/6] Creando enlace de almacenamiento para logotipos e imagenes...
call php artisan storage:link
echo.

:: 7. Migraciones y Seeders
echo =====================================================================
echo    CONFIGURACION DE LA BASE DE DATOS
echo =====================================================================
echo Asegurese de que su servidor MySQL (Laragon, XAMPP o MySQL Service)
echo este ENCENDIDO y con la base de datos creada (por defecto: laravel).
echo.
set /p correrMigraciones="Desea ejecutar las migraciones y datos iniciales ahora? (S/N): "
if /i "%correrMigraciones%"=="S" (
    echo Ejecutando migraciones y seeders...
    call php artisan migrate --seed --force
)
echo.

color 0A
echo =====================================================================
echo    INSTALACION COMPLETADA EXITOSAMENTE!
echo =====================================================================
echo.
echo Para iniciar el software:
echo  1. Haga doble clic en el archivo: iniciar_windows.bat
echo  2. O ejecute en la consola: php artisan serve
echo.
echo Acceso al sistema:
echo  - URL: http://127.0.0.1:8000
echo  - Usuario: admin@admin.com
echo.
pause
