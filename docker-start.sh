#!/bin/bash
# =============================================================================
# Script de Inicio Rápido - TESA Zoom Monitor (Linux/Mac)
# =============================================================================
# Este script configura e inicia el proyecto con Docker en Linux/Mac
# =============================================================================

set -e

# Colores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

echo ""
echo "=========================================="
echo "  TESA Zoom Monitor - Docker Setup"
echo "  Linux/Mac Quick Start"
echo "=========================================="
echo ""

# Verificar si Docker está instalado
if ! command -v docker &> /dev/null; then
    echo -e "${RED}[ERROR] Docker no está instalado${NC}"
    echo ""
    echo "Por favor instala Docker:"
    echo "  Ubuntu/Debian: https://docs.docker.com/engine/install/ubuntu/"
    echo "  macOS: https://docs.docker.com/docker-for-mac/install/"
    echo ""
    exit 1
fi

echo -e "${GREEN}[OK]${NC} Docker detectado"
echo ""

# Verificar si Docker está corriendo
if ! docker info &> /dev/null; then
    echo -e "${RED}[ERROR] Docker no está corriendo${NC}"
    echo ""
    echo "Por favor inicia el servicio de Docker:"
    echo "  Linux: sudo systemctl start docker"
    echo "  Mac: Abre Docker Desktop"
    echo ""
    exit 1
fi

echo -e "${GREEN}[OK]${NC} Docker está corriendo"
echo ""

# Verificar si Docker Compose está instalado
if ! command -v docker compose &> /dev/null; then
    echo -e "${RED}[ERROR] Docker Compose no está instalado${NC}"
    echo ""
    echo "Por favor instala Docker Compose:"
    echo "  https://docs.docker.com/compose/install/"
    echo ""
    exit 1
fi

echo -e "${GREEN}[OK]${NC} Docker Compose detectado"
echo ""

# Verificar si .env existe
if [ ! -f ".env" ]; then
    echo -e "${YELLOW}[INFO]${NC} Creando archivo .env desde plantilla..."
    cp .env.docker.example .env
    echo ""
    echo -e "${YELLOW}[IMPORTANTE]${NC} Debes editar el archivo .env con tus credenciales"
    echo ""
    echo "Edita estas variables OBLIGATORIAS:"
    echo "  - ZOOM_CLIENT_ID"
    echo "  - ZOOM_CLIENT_SECRET"
    echo "  - ZOOM_ACCOUNT_ID"
    echo "  - APP_SECRET"
    echo "  - DB_PASSWORD"
    echo ""
    
    read -p "¿Quieres abrir el archivo .env ahora? (s/n): " open_env
    if [ "$open_env" = "s" ] || [ "$open_env" = "S" ]; then
        ${EDITOR:-nano} .env
    fi
    echo ""
    read -p "Presiona Enter cuando hayas terminado de editar .env"
else
    echo -e "${GREEN}[OK]${NC} Archivo .env encontrado"
    echo ""
fi

# Construir imágenes Docker
echo -e "${BLUE}[STEP 1]${NC} Construyendo imágenes Docker..."
echo ""
docker compose build

if [ $? -ne 0 ]; then
    echo ""
    echo -e "${RED}[ERROR]${NC} Error al construir imágenes"
    exit 1
fi

echo ""
echo -e "${GREEN}[OK]${NC} Imágenes construidas exitosamente"
echo ""

# Levantar contenedores
echo -e "${BLUE}[STEP 2]${NC} Iniciando contenedores..."
echo ""
docker compose up -d

if [ $? -ne 0 ]; then
    echo ""
    echo -e "${RED}[ERROR]${NC} Error al iniciar contenedores"
    exit 1
fi

echo ""
echo -e "${GREEN}[OK]${NC} Contenedores iniciados"
echo ""

# Esperar a que los servicios estén listos
echo -e "${BLUE}[STEP 3]${NC} Esperando a que los servicios estén listos..."
echo ""
echo "Esto puede tomar 1-2 minutos..."
echo ""

# Función para verificar salud de servicios
check_health() {
    local service=$1
    local max_attempts=30
    local attempt=1
    
    while [ $attempt -le $max_attempts ]; do
        local status=$(docker compose ps $service 2>/dev/null | grep -c "healthy" || true)
        if [ "$status" -gt 0 ]; then
            echo -e "  ${GREEN}✓${NC} $service está listo"
            return 0
        fi
        echo -n "."
        sleep 2
        attempt=$((attempt + 1))
    done
    
    echo -e "  ${YELLOW}⚠${NC} $service no reportó healthy pero puede estar funcionando"
    return 0
}

echo "Verificando servicios..."
check_health "mysql"
check_health "app"
check_health "redis"

echo ""
echo -e "${GREEN}[OK]${NC} Servicios listos"
echo ""

# Mostrar información de acceso
echo "=========================================="
echo "  SERVICIOS DISPONIBLES"
echo "=========================================="
echo ""
echo "  Aplicación Principal:  http://localhost:8080"
echo "  phpMyAdmin:           http://localhost:8081"
echo "  MySQL:                localhost:3307"
echo "  Redis:                localhost:6379"
echo ""
echo "=========================================="
echo "  COMANDOS ÚTILES"
echo "=========================================="
echo ""
echo "  Ver logs:              docker compose logs -f"
echo "  Ver estado:            docker compose ps"
echo "  Detener:               docker compose down"
echo "  Reiniciar:             docker compose restart"
echo "  Acceder a PHP:         docker compose exec app bash"
echo "  Acceder a MySQL:       docker compose exec mysql mysql -u zoom_user -p zoom_monitor"
echo ""
echo "=========================================="
echo "  PRÓXIMOS PASOS"
echo "=========================================="
echo ""
echo "  1. Abre http://localhost:8080 en tu navegador"
echo "  2. Verifica que la aplicación cargue correctamente"
echo "  3. Ejecuta la sincronización manual:"
echo "     docker compose exec app php api/sync_zoom_data.php"
echo "  4. Revisa los logs de sincronización:"
echo "     docker compose exec app tail -f /var/log/cron_sync.log"
echo ""
echo "=========================================="
echo ""

# Preguntar si quiere ver logs
read -p "¿Quieres ver los logs en tiempo real? (s/n): " show_logs
if [ "$show_logs" = "s" ] || [ "$show_logs" = "S" ]; then
    docker compose logs -f
fi

echo ""
echo -e "${GREEN}¡Setup completado exitosamente!${NC}"
echo ""
