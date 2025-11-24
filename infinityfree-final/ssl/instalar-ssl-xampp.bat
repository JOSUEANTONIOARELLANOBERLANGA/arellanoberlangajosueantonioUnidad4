@echo off
REM ========================================
REM Instalador SSL para XAMPP
REM Sistema de Gestion de Vacaciones
REM ========================================

echo ========================================
echo Instalador SSL para XAMPP
echo ========================================
echo.

REM Verificar que estamos en la carpeta correcta
if not exist "server.crt" (
    echo ERROR: No se encontro server.crt
    echo Ejecuta este script desde la carpeta ssl/
    pause
    exit /b 1
)

echo [1/5] Verificando archivos...
if exist "server.key" (
    echo   [OK] server.key encontrado
) else (
    echo   [ERROR] server.key no encontrado
    pause
    exit /b 1
)

if exist "server.crt" (
    echo   [OK] server.crt encontrado
) else (
    echo   [ERROR] server.crt no encontrado
    pause
    exit /b 1
)

echo.
echo [2/5] Verificando XAMPP...
if exist "C:\xampp\apache\conf\httpd.conf" (
    echo   [OK] XAMPP encontrado
) else (
    echo   [ERROR] XAMPP no encontrado en C:\xampp
    pause
    exit /b 1
)

echo.
echo [3/5] Creando backup de configuracion...
if not exist "C:\xampp\apache\conf\httpd.conf.backup" (
    copy "C:\xampp\apache\conf\httpd.conf" "C:\xampp\apache\conf\httpd.conf.backup"
    echo   [OK] Backup creado
) else (
    echo   [INFO] Backup ya existe
)

echo.
echo [4/5] Configurando Apache...
echo.
echo INSTRUCCIONES MANUALES:
echo.
echo 1. Abrir: C:\xampp\apache\conf\httpd.conf
echo 2. Buscar la linea: #LoadModule ssl_module modules/mod_ssl.so
echo 3. Quitar el # para descomentar
echo 4. Agregar al final del archivo:
echo    Include "C:/xampp/htdocs/docker-vacaciones/infinityfree-final/ssl/xampp-ssl-config.conf"
echo 5. Guardar y cerrar
echo.
echo Presiona cualquier tecla cuando hayas terminado...
pause > nul

echo.
echo [5/5] Reiniciando Apache...
echo.
echo INSTRUCCIONES:
echo 1. Abrir XAMPP Control Panel
echo 2. Detener Apache (Stop)
echo 3. Iniciar Apache (Start)
echo 4. Verificar que el puerto 443 este activo
echo.

echo ========================================
echo Instalacion completada
echo ========================================
echo.
echo PROBAR:
echo   https://localhost/infinityfree-final/
echo.
echo NOTA: El navegador mostrara una advertencia de seguridad
echo       (normal para certificados autofirmados)
echo       Hacer clic en "Avanzado" y "Continuar"
echo.
pause
