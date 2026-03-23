#!/bin/bash
# =============================================================================
# Docker Entrypoint Script - TESA Zoom Monitor
# =============================================================================
# Script de inicio para configurar el contenedor antes de iniciar Apache
# =============================================================================

set -e

echo "🚀 Iniciando TESA Zoom Monitor..."

# Función para esperar a que MySQL esté disponible
wait_for_mysql() {
    echo "⏳ Esperando a que MySQL esté disponible..."
    if [ -n "$DB_HOST" ] && [ -n "$DB_NAME" ]; then
        until php -r "
            \$host = getenv('DB_HOST') ?: '$DB_HOST';
            \$port = getenv('DB_PORT') ?: '3306';
            \$dbname = getenv('DB_NAME') ?: '$DB_NAME';
            \$user = getenv('DB_USERNAME') ?: '$DB_USER';
            \$pass = getenv('DB_PASSWORD') ?: '$DB_PASS';
            try {
                new PDO(\"mysql:host=\$host;port=\$port;dbname=\$dbname\", \$user, \$pass);
                echo '✅ MySQL conectado';
            } catch (PDOException \$e) {
                echo '⏳ Esperando MySQL...';
                exit(1);
            }
        "; do
            sleep 2
        done
    fi
}

# Función para inicializar base de datos
init_database() {
    echo "📦 Inicializando base de datos..."
    if [ -f "database_schema.sql" ]; then
        php -r "
            \$host = getenv('DB_HOST') ?: '$DB_HOST';
            \$port = getenv('DB_PORT') ?: '3306';
            \$dbname = getenv('DB_NAME') ?: '$DB_NAME';
            \$user = getenv('DB_USERNAME') ?: '$DB_USER';
            \$pass = getenv('DB_PASSWORD') ?: '$DB_PASS';
            
            try {
                \$pdo = new PDO(\"mysql:host=\$host;port=\$port\", \$user, \$pass);
                \$pdo->exec(\"CREATE DATABASE IF NOT EXISTS \`$dbname\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci\");
                echo \"✅ Base de datos '$dbname' creada/verificada\";
            } catch (PDOException \$e) {
                echo '❌ Error al crear BD: ' . \$e->getMessage();
            }
        "
    fi
}

# Función para configurar permisos
setup_permissions() {
    echo "🔧 Configurando permisos..."
    
    # Crear directorios si no existen
    mkdir -p /var/www/html/storage/sessions
    mkdir -p /var/www/html/logs
    mkdir -p /var/www/html/cache
    
    # Establecer permisos correctos
    chown -R www-data:www-data /var/www/html/storage
    chown -R www-data:www-data /var/www/html/logs
    chown -R www-data:www-data /var/www/html/cache
    
    chmod -R 775 /var/www/html/storage
    chmod -R 775 /var/www/html/logs
    chmod -R 775 /var/www/html/cache
    
    echo "✅ Permisos configurados"
}

# Función para verificar configuración
verify_config() {
    echo "🔍 Verificando configuración..."
    
    # Verificar archivo .env
    if [ ! -f ".env" ]; then
        echo "⚠️  Advertencia: Archivo .env no encontrado"
        if [ -f ".env.example" ]; then
            echo "📋 Copiando .env.example a .env"
            cp .env.example .env
        fi
    fi
    
    # Verificar variables críticas
    if [ -z "$ZOOM_CLIENT_ID" ]; then
        echo "⚠️  Advertencia: ZOOM_CLIENT_ID no configurada"
    fi
    
    if [ -z "$ZOOM_CLIENT_SECRET" ]; then
        echo "⚠️  Advertencia: ZOOM_CLIENT_SECRET no configurada"
    fi
    
    if [ -z "$ZOOM_ACCOUNT_ID" ]; then
        echo "⚠️  Advertencia: ZOOM_ACCOUNT_ID no configurada"
    fi
    
    echo "✅ Verificación completada"
}

# Función para iniciar servicio de cron
start_cron() {
    echo "⏰ Iniciando servicio de cron..."
    service cron start || true
    echo "✅ Cron iniciado (sync cada 5 minutos)"
}

# Ejecutar funciones de setup
echo ""
echo "==================================="
echo "  TESA Zoom Monitor - Setup"
echo "==================================="
echo ""

setup_permissions
verify_config

# Esperar a MySQL si está configurado
if [ -n "$DB_HOST" ]; then
    wait_for_mysql
    init_database
fi

# Iniciar cron
start_cron

echo ""
echo "==================================="
echo "  ✅ Listo para iniciar"
echo "==================================="
echo ""
echo "📍 URL: http://localhost:${APP_PORT:-80}"
echo "📂 Directorio: /var/www/html"
echo "🕐 Sync Zoom: Cada 5 minutos"
echo ""

# Ejecutar comando principal
exec "$@"
