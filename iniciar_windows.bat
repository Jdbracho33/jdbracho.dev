@echo off
title Servidor Activo - Software Administrativo Multimoneda
color 0B
cls

echo =====================================================================
echo    INICIANDO SERVIDOR - SOFTWARE ADMINISTRATIVO MULTIMONEDA
echo =====================================================================
echo.
echo Abriendo el navegador en http://127.0.0.1:8000 ...
start http://127.0.0.1:8000
echo.
echo Presione CTRL+C en esta ventana para detener el servidor.
echo.
php artisan serve --port=8000
pause
