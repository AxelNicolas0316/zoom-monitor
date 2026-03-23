# 🐳 Docker Deployment Guide - TESA Zoom Monitor

> **Guía completa para desplegar el sistema con Docker y Docker Compose**

[![Docker](https://img.shields.io/badge/Docker-Ready-blue.svg)](https://docker.com)
[![Docker Compose](https://img.shields.io/badge/Docker%20Compose-v3.8-orange.svg)](https://docs.docker.com/compose/)
[![PHP](https://img.shields.io/badge/PHP-8.2-purple.svg)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-blue.svg)](https://mysql.com)

---

## 📋 Tabla de Contenidos

- [Requisitos Previos](#-requisitos-previos)
- [Arquitectura Docker](#-arquitectura-docker)
- [Instalación Rápida](#-instalación-rápida)
- [Configuración](#-configuración)
- [Comandos Útiles](#-comandos-útiles)
- [Producción](#-producción)
- [Solución de Problemas](#-solución-de-problemas)
- [Migración desde XAMPP](#-migración-desde-xampp)

---

## 🛠️ Requisitos Previos

### Software Requerido

| Software | Versión Mínima | Descargar |
|----------|----------------|-----------|
| **Docker Desktop** | 4.0+ | [docker.com](https://www.docker.com/products/docker-desktop) |
| **Docker Compose** | 2.0+ | Incluido en Docker Desktop |
| **Git** | 2.0+ | [git-scm.com](https://git-scm.com) |

### Verificar Instalación

```bash
# Verificar Docker
docker --version
# Expected: Docker version 24.x.x

# Verificar Docker Compose
docker compose version
# Expected: Docker Compose version 2.x.x

# Verificar que Docker esté corriendo
docker info
# Should show Docker daemon info
```

---

## 🏗️ Arquitectura Docker

```
┌─────────────────────────────────────────────────────────────────┐
│                         Docker Network                           │
│                      tesa_zoom_network                           │
│                                                                  │
│  ┌─────────────────────┐     ┌─────────────────────┐           │
│  │   PHP Apache App    │────▶│      MySQL 8.0      │           │
│  │   Port: 8080/8443   │     │   Port: 3307        │           │
│  │   - PHP 8.2         │     │   - zoom_monitor DB │           │
│  │   - Apache          │     │   - UTF8MB4         │           │
│  │   - Cron (5min)     │     └─────────────────────┘           │
│  │   - Zoom API Sync   │                                       │
│  └─────────────────────┘     ┌─────────────────────┐           │
│               │              │       Redis 7       │           │
│               └─────────────▶│   Port: 6379        │           │
│                              │   - Cache           │           │
│  ┌─────────────────────┐     │   - Sessions        │           │
│  │    phpMyAdmin       │     └─────────────────────┘           │
│  │   Port: 8081        │                                       │
│  │   - MySQL Admin     │                                       │
│  └─────────────────────┘                                       │
│                                                                  │
│  ┌─────────────────────┐                                        │
│  │    Watchtower       │                                        │
│  │   (Auto-Update)     │                                        │
│  └─────────────────────┘                                        │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
                    ┌─────────────────┐
                    │  Host Machine   │
                    │  Ports:         │
                    │  8080 → App     │
                    │  8081 → phpMyAdmin│
                    │  3307 → MySQL   │
                    │  6379 → Redis   │
                    └─────────────────┘
```

### Servicios Incluidos

| Servicio | Puerto | Descripción |
|----------|--------|-------------|
| **app** | 8080 | Aplicación PHP + Apache |
| **mysql** | 3307 | Base de datos MySQL 8.0 |
| **phpmyadmin** | 8081 | Interfaz web para MySQL |
| **redis** | 6379 | Cache y sesiones |
| **watchtower** | - | Actualización automática (prod) |

---

## 🚀 Instalación Rápida

### Paso 1: Clonar/Preparar Proyecto

```bash
# Navegar al directorio del proyecto
cd C:\xampp\htdocs\zoom-monitor

# Si usas Git, crear commit inicial
git init
git add .
git commit -m "Initial commit - Docker ready"
```

### Paso 2: Configurar Variables de Entorno

```bash
# Copiar archivo de ejemplo
cp .env.docker.example .env

# Editar con tus credenciales de Zoom
# Windows: Notepad
notepad .env

# Linux/Mac: nano o vim
nano .env
```

**Variables CRÍTICAS a configurar:**

```bash
# Zoom API (OBLIGATORIO)
ZOOM_CLIENT_ID=tu_client_id_real
ZOOM_CLIENT_SECRET=tu_client_secret_real
ZOOM_ACCOUNT_ID=tu_account_id_real

# Seguridad (GENERAR NUEVO)
APP_SECRET=$(openssl rand -hex 32)
DB_PASSWORD=TuPasswordSeguro2025!
MYSQL_ROOT_PASSWORD=TuPasswordRootSeguro2025!
```

### Paso 3: Construir y Levantar Contenedores

```bash
# Construir imágenes (primera vez)
docker compose build

# Levantar todos los servicios
docker compose up -d

# Ver logs en tiempo real
docker compose logs -f
```

### Paso 4: Verificar Instalación

```bash
# Ver estado de contenedores
docker compose ps

# Verificar que todos estén "Up"
# NAME                    STATUS              PORTS
# tesa_zoom_app           Up (healthy)        0.0.0.0:8080->80/tcp
# tesa_zoom_mysql         Up (healthy)        0.0.0.0:3307->3306/tcp
# tesa_zoom_phpmyadmin    Up                  0.0.0.0:8081->80/tcp
# tesa_zoom_redis         Up (healthy)        0.0.0.0:6379->6379/tcp
```

### Paso 5: Acceder a la Aplicación

| Servicio | URL | Credenciales |
|----------|-----|--------------|
| **App Principal** | http://localhost:8080 | Las de tu institución |
| **phpMyAdmin** | http://localhost:8081 | root / TuPasswordRoot |
| **MySQL** | localhost:3307 | zoom_user / TuPassword |
| **Redis** | localhost:6379 | Ver .env |

---

## ⚙️ Configuración

### Configurar Zoom API

1. **Obtener Credenciales:**
   - Ir a [Zoom Marketplace](https://marketplace.zoom.us/develop)
   - Build → Server-to-Server OAuth
   - Crear app: "TESA Zoom Monitor"
   - Copiar Client ID, Client Secret, Account ID

2. **Agregar Scopes:**
   ```
   meeting:read
   meeting:write
   user:read
   user:write
   ```

3. **Actualizar .env:**
   ```bash
   ZOOM_CLIENT_ID=tu_client_id
   ZOOM_CLIENT_SECRET=tu_client_secret
   ZOOM_ACCOUNT_ID=tu_account_id
   ```

### Configurar Base de Datos

La base de datos se crea automáticamente al iniciar los contenedores. El script `database_schema.sql` se ejecuta en la primera inicialización.

```bash
# Verificar que la BD existe
docker compose exec mysql mysql -u zoom_user -p zoom_monitor -e "SHOW TABLES;"

# Debería mostrar:
# +------------------------+
# | Tables_in_zoom_monitor |
# +------------------------+
# | zoom_meetings          |
# | sync_logs              |
# | professors             |
# | v_active_meetings      |
# | v_professor_stats      |
# +------------------------+
```

### Configurar Cron Job (Sync Automático)

El cron job está pre-configurado en el Dockerfile para ejecutarse cada 5 minutos.

```bash
# Verificar cron dentro del contenedor
docker compose exec app cat /etc/cron.d/zoom-sync

# Debería mostrar:
# */5 * * * * www-data /usr/local/bin/php /var/www/html/api/sync_zoom_data.php

# Ver logs del cron
docker compose exec app tail -f /var/log/cron_sync.log
```

---

## 📝 Comandos Útiles

### Gestión de Contenedores

```bash
# Iniciar todos los servicios
docker compose up -d

# Detener todos los servicios
docker compose down

# Reiniciar un servicio específico
docker compose restart app

# Ver logs en tiempo real
docker compose logs -f

# Ver logs de un servicio específico
docker compose logs -f app
docker compose logs -f mysql

# Ver estado de contenedores
docker compose ps

# Ver uso de recursos
docker stats
```

### Acceder a Contenedores

```bash
# Acceder a shell del contenedor PHP
docker compose exec app bash

# Acceder a MySQL
docker compose exec mysql mysql -u zoom_user -p zoom_monitor

# Acceder a Redis CLI
docker compose exec redis redis-cli -a TuPassword

# Ejecutar comando PHP
docker compose exec app php -v
docker compose exec app php api/sync_zoom_data.php
```

### Base de Datos

```bash
# Exportar backup
docker compose exec mysql mysqldump -u zoom_user -p zoom_monitor > backup_$(date +%Y%m%d).sql

# Importar backup
docker compose exec -T mysql mysql -u zoom_user -p zoom_monitor < backup.sql

# Ver tamaño de BD
docker compose exec mysql du -sh /var/lib/mysql
```

### Limpieza y Mantenimiento

```bash
# Limpiar contenedores detenidos
docker compose down

# Eliminar volúmenes (¡CUIDADO! Pierdes datos)
docker compose down -v

# Eliminar imágenes
docker compose down --rmi all

# Limpiar cache de Docker
docker system prune -a

# Reconstruir desde cero
docker compose build --no-cache
docker compose up -d
```

### Actualización

```bash
# Actualizar imágenes
docker compose pull

# Reconstruir y reiniciar
docker compose up -d --build

# Con watchtower (automático)
docker compose --profile prod up -d
```

---

## 🌍 Producción

### Configuración para Producción

1. **Cambiar puertos a estándar:**
   ```bash
   # .env
   APP_PORT=80
   APP_SSL_PORT=443
   ```

2. **Habilitar HTTPS:**
   ```bash
   # Generar certificados SSL
   openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
     -keyout ssl/zoom-monitor.key \
     -out ssl/zoom-monitor.crt \
     -subj "/C=EC/ST=Pichincha/L=Quito/O=TESA/CN=tudominio.com"
   ```

3. **Configurar reverse proxy (nginx):**
   ```nginx
   server {
       listen 80;
       server_name zoom.tesa.edu.ec;
       return 301 https://$server_name$request_uri;
   }
   
   server {
       listen 443 ssl http2;
       server_name zoom.tesa.edu.ec;
       
       ssl_certificate /path/to/cert.crt;
       ssl_certificate_key /path/to/key.key;
       
       location / {
           proxy_pass http://localhost:8080;
           proxy_set_header Host $host;
           proxy_set_header X-Real-IP $remote_addr;
           proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
           proxy_set_header X-Forwarded-Proto $scheme;
       }
   }
   ```

4. **Configurar firewall:**
   ```bash
   # UFW (Ubuntu)
   ufw allow 80/tcp
   ufw allow 443/tcp
   ufw allow 22/tcp
   ufw enable
   ```

5. **Habilitar watchtower:**
   ```bash
   # En .env
   WATCHTOWER_NOTIFICATION_URL=discord://token@channel
   
   # Levantar con perfil prod
   docker compose --profile prod up -d
   ```

### Backup Automático

Crear script de backup:

```bash
#!/bin/bash
# backup.sh

BACKUP_DIR="/backups/zoom-monitor"
DATE=$(date +%Y%m%d_%H%M%S)

# Crear directorio
mkdir -p $BACKUP_DIR

# Backup MySQL
docker compose exec -T mysql mysqldump -u root -p${MYSQL_ROOT_PASSWORD} zoom_monitor > $BACKUP_DIR/db_$DATE.sql

# Comprimir
tar -czf $BACKUP_DIR/backup_$DATE.tar.gz $BACKUP_DIR/db_$DATE.sql

# Eliminar backups antiguos (más de 30 días)
find $BACKUP_DIR -name "*.tar.gz" -mtime +30 -delete

echo "Backup completado: $DATE"
```

Agregar a crontab:

```bash
# Backup diario a las 2 AM
0 2 * * * /path/to/backup.sh
```

### Monitoreo

```bash
# Instalar cAdvisor para monitoreo de recursos
docker run \
  --volume=/:/rootfs:ro \
  --volume=/var/run:/var/run:ro \
  --volume=/sys:/sys:ro \
  --volume=/var/lib/docker/:/var/lib/docker:ro \
  --volume=/dev/disk/:/dev/disk:ro \
  --publish=8082:8080 \
  --detach=true \
  --name=cadvisor \
  google/cadvisor:latest

# Acceder a http://localhost:8082
```

---

## 🔧 Solución de Problemas

### Error: "Cannot connect to the Docker daemon"

```bash
# Windows: Reiniciar Docker Desktop
# Linux:
sudo systemctl start docker
sudo systemctl enable docker

# Verificar que Docker esté corriendo
docker info
```

### Error: "Port already in use"

```bash
# Ver qué proceso usa el puerto
# Windows:
netstat -ano | findstr :8080

# Linux/Mac:
lsof -i :8080

# Cambiar puerto en .env
APP_PORT=8081
```

### Error: "MySQL connection refused"

```bash
# Verificar que MySQL esté healthy
docker compose ps mysql

# Ver logs de MySQL
docker compose logs mysql

# Esperar a que MySQL esté listo (puede tardar 1-2 min)
docker compose logs -f mysql | grep "ready for connections"
```

### Error: "Zoom API authentication failed"

```bash
# Verificar credenciales en .env
docker compose exec app env | grep ZOOM

# Testear conexión a Zoom
docker compose exec app php -r "
    require 'config/config.php';
    require 'includes/zoom_api.php';
    \$token = getZoomToken();
    var_dump(\$token);
"
```

### Error: "Permission denied" en storage/

```bash
# Corregir permisos dentro del contenedor
docker compose exec app chown -R www-data:www-data /var/www/html/storage
docker compose exec app chmod -R 775 /var/www/html/storage
```

### Contenedor en estado "unhealthy"

```bash
# Ver detalles del healthcheck
docker inspect --format='{{json .State.Health}}' tesa_zoom_app | jq

# Reiniciar contenedor
docker compose restart app

# Ver logs
docker compose logs app
```

### Cron job no ejecuta

```bash
# Verificar que cron esté corriendo
docker compose exec app service cron status

# Ver logs de cron
docker compose exec app tail -f /var/log/cron_sync.log

# Ejecutar manualmente
docker compose exec app php api/sync_zoom_data.php
```

---

## 🔄 Migración desde XAMPP

### Paso 1: Exportar Datos desde XAMPP

```bash
# Exportar base de datos desde XAMPP
cd C:\xampp\mysql\bin
mysqldump -u root zoom_monitor > zoom_monitor_backup.sql
```

### Paso 2: Copiar Archivos

```bash
# Copiar proyecto a nueva ubicación
xcopy C:\xampp\htdocs\zoom-monitor C:\docker-projects\zoom-monitor /E /I /Y
```

### Paso 3: Configurar .env

```bash
cd C:\docker-projects\zoom-monitor
copy .env.docker.example .env

# Editar .env con las mismas credenciales de Zoom
notepad .env
```

### Paso 4: Importar Base de Datos

```bash
# Levantar contenedores
docker compose up -d mysql

# Esperar a que MySQL esté listo (2 minutos)
timeout /t 120

# Importar backup
docker compose exec -T mysql mysql -u root -pRootPassword2025!Secure zoom_monitor < zoom_monitor_backup.sql
```

### Paso 5: Verificar Migración

```bash
# Verificar datos
docker compose exec mysql mysql -u zoom_user -p zoom_monitor -e "SELECT COUNT(*) FROM zoom_meetings;"

# Acceder a aplicación
# http://localhost:8080
```

### Paso 6: Detener XAMPP

```bash
# Detener servicios de XAMPP
# 1. Abrir XAMPP Control Panel
# 2. Stop Apache
# 3. Stop MySQL
# 4. Cerrar XAMPP
```

---

## 📊 Métricas y Monitoreo

### Ver Uso de Recursos

```bash
# Ver uso de CPU y memoria en tiempo real
docker stats

# Ver logs de uso
docker compose exec app top
```

### Logs de la Aplicación

```bash
# Ver logs de errores PHP
docker compose exec app tail -f /var/log/php/error.log

# Ver logs de sincronización
docker compose exec app tail -f /var/log/cron_sync.log

# Ver logs de Apache
docker compose exec app tail -f /var/log/apache2/error.log
```

---

## 📞 Soporte

**Developers:**
- Axel Palomino <apalomino@estud.tesa.edu.ec>
- Carlos Montiel <cmontiel@tesa.edu.ec>

**Documentación:**
- README.md - Información general
- DEPLOYMENT.md - Deployment tradicional (sin Docker)
- CRON_SETUP.md - Configuración de cron jobs

---

## 📝 Checklist Pre-Producción

- [ ] Variables de entorno configuradas en .env
- [ ] Credenciales de Zoom verificadas
- [ ] HTTPS configurado con certificado válido
- [ ] Firewall configurado (puertos 80, 443, 22)
- [ ] Backup automático configurado
- [ ] Monitoreo de recursos habilitado
- [ ] Logs centralizados
- [ ] Watchtower habilitado para actualizaciones
- [ ] Tests de carga realizados
- [ ] Documentación actualizada

---

**© 2025 Instituto Tecnológico San Antonio (TESA)**  
**Desarrollado por Axel Palomino y Carlos Montiel**

**🐳 ¡Listo para Docker!**
