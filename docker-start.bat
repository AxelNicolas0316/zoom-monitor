@echo off
REM =============================================================================
REM Script de Inicio Rápido - TESA Zoom Monitor (Windows)
REM =============================================================================
REM Este script configura e inicia el proyecto con Docker en Windows
REM =============================================================================

echo.
echo ==========================================
echo   TESA Zoom Monitor - Docker Setup
echo   Windows Quick Start
echo ==========================================
echo.

REM Verificar si Docker está instalado
where docker >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo [ERROR] Docker no está instalado o no está en PATH
    echo.
    echo Por favor instala Docker Desktop desde:
    echo https://www.docker.com/products/docker-desktop
    echo.
    pause
    exit /b 1
)

echo [OK] Docker detectado
echo.

REM Verificar si Docker está corriendo
docker info >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo [ERROR] Docker no está corriendo
    echo.
    echo Por favor inicia Docker Desktop y espera a que esté listo
    echo.
    pause
    exit /b 1
)

echo [OK] Docker está corriendo
echo.

REM Verificar si .env existe
if not exist ".env" (
    echo [INFO] Creando archivo .env desde plantilla...
    copy .env.docker.example .env >nul
    echo.
    echo [IMPORTANTE] Debes editar el archivo .env con tus credenciales
    echo.
    echo Edita estas variables OBLIGATORIAS:
    echo   - ZOOM_CLIENT_ID
    echo   - ZOOM_CLIENT_SECRET
    echo   - ZOOM_ACCOUNT_ID
    echo   - APP_SECRET
    echo   - DB_PASSWORD
    echo.
    echo ¿Quieres abrir el archivo .env ahora? (S/N)
    set /p open_env=""
    if /i "%open_env%"=="S" (
        notepad .env
    )
    echo.
    echo Presiona cualquier tecla cuando hayas terminado de editar .env
    pause
) else (
    echo [OK] Archivo .env encontrado
    echo.
)

REM Construir imágenes Docker
echo [STEP 1] Construyendo imágenes Docker...
echo.
docker compose build

if %ERRORLEVEL% NEQ 0 (
    echo.
    echo [ERROR] Error al construir imágenes
    pause
    exit /b 1
)

echo.
echo [OK] Imágenes construidas exitosamente
echo.

REM Levantar contenedores
echo [STEP 2] Iniciando contenedores...
echo.
docker compose up -d

if %ERRORLEVEL% NEQ 0 (
    echo.
    echo [ERROR] Error al iniciar contenedores
    pause
    exit /b 1
)

echo.
echo [OK] Contenedores iniciados
echo.

REM Esperar a que los servicios estén listos
echo [STEP 3] Esperando a que los servicios estén listos...
echo.
echo Esto puede tomar 1-2 minutos...
echo.

:wait_loop
timeout /t 5 /nobreak >nul
docker compose ps | findstr "healthy" >nul
if %ERRORLEVEL% NEQ 0 (
    echo   Esperando... (presiona Ctrl+C para cancelar)
    goto wait_loop
)

echo.
echo [OK] Servicios listos
echo.

REM Mostrar información de acceso
echo ==========================================
echo   SERVICIOS DISPONIBLES
echo ==========================================
echo.
echo   Aplicación Principal:  http://localhost:8080
echo   phpMyAdmin:           http://localhost:8081
echo   MySQL:                localhost:3307
echo   Redis:                localhost:6379
echo.
echo ==========================================
echo   COMANDOS ÚTILES
echo ==========================================
echo.
echo   Ver logs:              docker compose logs -f
echo   Ver estado:            docker compose ps
echo   Detener:               docker compose down
echo   Reiniciar:             docker compose restart
echo   Acceder a PHP:         docker compose exec app bash
echo   Acceder a MySQL:       docker compose exec mysql mysql -u zoom_user -p zoom_monitor
echo.
echo ==========================================
echo   PRÓXIMOS PASOS
echo ==========================================
echo.
echo   1. Abre http://localhost:8080 en tu navegador
echo   2. Verifica que la aplicación cargue correctamente
echo   3. Ejecuta la sincronización manual:
echo      docker compose exec app php api/sync_zoom_data.php
echo   4. Revisa los logs de sincronización:
echo      docker compose exec app tail -f /var/log/cron_sync.log
echo.
echo ==========================================
echo.

REM Preguntar si quiere ver logs
echo ¿Quieres ver los logs en tiempo real? (S/N)
set /p show_logs=""
if /i "%show_logs%"=="S" (
    docker compose logs -f
)

echo.
echo ¡Setup completado exitosamente!
echo.
pause
