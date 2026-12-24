@echo off
chcp 65001 >nul
cd /d "%~dp0"
title Servidor Activo - Plataforma Web Integral Todo-en-Uno
color 0B
cls

if not exist .env (
    color 0C
    echo [ERROR] Falta el archivo .env. Ejecute primero instalar_windows.bat
    pause
    exit /b 1
)
if not exist vendor (
    color 0C
    echo [ERROR] Falta la carpeta vendor\. Ejecute primero instalar_windows.bat
    pause
    exit /b 1
)

if "%APP_PORT%"=="" set "APP_PORT=8000"

echo =====================================================================
echo    INICIANDO SERVIDOR - PLATAFORMA WEB INTEGRAL TODO-EN-UNO
echo =====================================================================
echo.
echo Iniciando worker de correos/colas en segundo plano...
start "Worker Colas - Plataforma Integral" /min cmd /c "cd /d \"%~dp0\" && php artisan queue:listen --tries=3 --sleep=2 --timeout=60"

echo Abriendo el navegador en http://127.0.0.1:%APP_PORT% ...
start "" /b cmd /c "ping -n 3 127.0.0.1 >nul && start http://127.0.0.1:%APP_PORT%"

echo.
echo Presione CTRL+C en esta ventana para detener el servidor.
echo.
php artisan serve --host=127.0.0.1 --port=%APP_PORT%

echo Deteniendo worker de colas...
taskkill /FI "WINDOWTITLE eq Worker Colas - Plataforma Integral*" /T /F >nul 2>&1
pause
