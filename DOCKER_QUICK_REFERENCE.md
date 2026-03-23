# 🐳 Quick Reference - Comandos Docker TESA Zoom Monitor

> **Guía rápida de comandos Docker para el día a día**

---

## 🚀 Inicio Rápido

### Windows
```bash
docker-start.bat
```

### Linux/Mac
```bash
chmod +x docker-start.sh
./docker-start.sh
```

---

## 📋 Comandos Esenciales

### Iniciar Servicios
```bash
# Iniciar todo
docker compose up -d

# Iniciar y ver logs
docker compose up -d && docker compose logs -f

# Iniciar solo la app
docker compose up -d app

# Iniciar solo MySQL
docker compose up -d mysql
```

### Detener Servicios
```bash
# Detener todo
docker compose down

# Detener sin eliminar volúmenes
docker compose stop

# Detener y eliminar volúmenes (¡CUIDADO!)
docker compose down -v
```

### Ver Estado
```bash
# Ver contenedores
docker compose ps

# Ver logs
docker compose logs

# Ver logs de un servicio
docker compose logs -f app
docker compose logs -f mysql

# Ver uso de recursos
docker stats
```

---

## 🔧 Comandos de Desarrollo

### Acceder a Contenedores
```bash
# Shell de PHP
docker compose exec app bash

# MySQL CLI
docker compose exec mysql mysql -u zoom_user -p zoom_monitor

# Redis CLI
docker compose exec redis redis-cli -a TuPassword

# Ejecutar comando PHP
docker compose exec app php -v
docker compose exec app php api/sync_zoom_data.php
```

### Base de Datos
```bash
# Exportar backup
docker compose exec mysql mysqldump -u zoom_user -p zoom_monitor > backup.sql

# Importar backup
docker compose exec -T mysql mysql -u zoom_user -p zoom_monitor < backup.sql

# Ver tablas
docker compose exec mysql mysql -u zoom_user -p zoom_monitor -e "SHOW TABLES;"

# Ver datos
docker compose exec mysql mysql -u zoom_user -p zoom_monitor -e "SELECT * FROM zoom_meetings LIMIT 10;"
```

### Logs y Debugging
```bash
# Ver logs de sincronización
docker compose exec app tail -f /var/log/cron_sync.log

# Ver logs de errores PHP
docker compose exec app tail -f /var/log/php/error.log

# Ver logs de Apache
docker compose exec app tail -f /var/log/apache2/error.log

# Ver variables de entorno
docker compose exec app env
```

---

## 🔄 Actualización y Mantenimiento

### Actualizar Imágenes
```bash
# Pull de nuevas imágenes
docker compose pull

# Reconstruir y reiniciar
docker compose up -d --build

# Reconstruir desde cero
docker compose build --no-cache
docker compose up -d
```

### Limpieza
```bash
# Limpiar contenedores detenidos
docker compose down

# Eliminar volúmenes (¡PIERDES DATOS!)
docker compose down -v

# Eliminar imágenes
docker compose down --rmi all

# Limpieza general de Docker
docker system prune -a
```

### Backup
```bash
# Backup de MySQL
docker compose exec mysql mysqldump -u root -pRootPassword zoom_monitor > backup_$(date +%Y%m%d).sql

# Backup de volúmenes
tar -czf backup_volumes.tar.gz /var/lib/docker/volumes/tesa_zoom_*
```

---

## 🌍 Producción

### HTTPS y SSL
```bash
# Generar certificados
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout ssl/zoom-monitor.key \
  -out ssl/zoom-monitor.crt \
  -subj "/C=EC/ST=Pichincha/L=Quito/O=TESA/CN=zoom.tesa.edu.ec"

# Levantar con SSL
docker compose --profile prod up -d
```

### Monitoreo
```bash
# Ver health checks
docker inspect --format='{{json .State.Health}}' tesa_zoom_app | jq

# Ver métricas
docker stats tesa_zoom_app tesa_zoom_mysql tesa_zoom_redis

# Ver procesos dentro del contenedor
docker compose exec app top
```

### Actualización Automática
```bash
# Habilitar watchtower (actualización automática)
docker compose --profile prod up -d

# Ver logs de watchtower
docker compose logs -f watchtower
```

---

## 🎯 Solución de Problemas

### Reiniciar Servicios
```bash
# Reiniciar todo
docker compose restart

# Reiniciar un servicio
docker compose restart app
docker compose restart mysql
```

### Ver Detalles
```bash
# Inspeccionar contenedor
docker inspect tesa_zoom_app

# Ver red
docker network inspect tesa_zoom_network

# Ver volúmenes
docker volume ls
docker volume inspect tesa_zoom_mysql_data
```

### Tests de Conexión
```bash
# Testear conexión a MySQL desde app
docker compose exec app php -r "
    new PDO('mysql:host=mysql;dbname=zoom_monitor', 'zoom_user', 'password');
    echo 'MySQL OK';
"

# Testear conexión a Zoom
docker compose exec app php api/test_connection.php

# Testear puertos
docker compose port app 80
docker compose port mysql 3306
```

### Forzar Recreación
```bash
# Forzar recreación de contenedores
docker compose up -d --force-recreate

# Forzar recreación de un servicio
docker compose up -d --force-recreate app
```

---

## 📊 Puertos y URLs

| Servicio | URL | Puerto | Credenciales |
|----------|-----|--------|--------------|
| **App** | http://localhost:8080 | 8080 | - |
| **phpMyAdmin** | http://localhost:8081 | 8081 | root / password |
| **MySQL** | localhost | 3307 | zoom_user / password |
| **Redis** | localhost | 6379 | Ver .env |

---

## 🔐 Variables Críticas (.env)

```bash
# Zoom API (OBLIGATORIO)
ZOOM_CLIENT_ID=tu_id
ZOOM_CLIENT_SECRET=tu_secret
ZOOM_ACCOUNT_ID=tu_account

# Base de Datos
DB_PASSWORD=SecurePassword123!
MYSQL_ROOT_PASSWORD=RootSecurePassword123!

# Seguridad
APP_SECRET=$(openssl rand -hex 32)
```

---

## 🎓 Comandos para Principiantes

### "Quiero empezar de cero"
```bash
docker compose down -v
docker compose build --no-cache
docker compose up -d
```

### "Nada funciona, ¿qué hago?"
```bash
# 1. Ver logs
docker compose logs -f

# 2. Ver estado
docker compose ps

# 3. Reiniciar todo
docker compose down
docker compose up -d

# 4. Si persiste, empezar de cero
docker compose down -v
docker-start.bat  # o ./docker-start.sh
```

### "¿Cómo veo si está funcionando?"
```bash
# Verificar contenedores
docker compose ps

# Deberías ver todos en estado "Up" y "healthy"

# Probar aplicación
curl http://localhost:8080

# Ver logs en tiempo real
docker compose logs -f app
```

---

## 📞 Comandos de Emergencia

### "Borré algo importante"
```bash
# Ver volúmenes disponibles
docker volume ls

# Inspeccionar volumen
docker volume inspect tesa_zoom_mysql_data

# Montar volumen para recuperar datos
docker run --rm -it \
  -v tesa_zoom_mysql_data:/data \
  alpine sh
  # Luego: cp /data /backup
```

### "El contenedor no para de reiniciarse"
```bash
# Ver logs del contenedor
docker compose logs app

# Ver inspección
docker inspect tesa_zoom_app

# Iniciar en modo foreground para ver errores
docker compose up app
```

### "Ocupa demasiado espacio"
```bash
# Ver uso de disco
docker system df

# Limpiar
docker system prune -a

# Ver volúmenes grandes
docker system df -v
```

---

## 🎁 Bonus: Alias Útiles

Agregar a `.bashrc` o `.zshrc`:

```bash
# Alias para TESA Zoom Monitor
alias tesa-up='cd /path/to/zoom-monitor && docker compose up -d'
alias tesa-down='cd /path/to/zoom-monitor && docker compose down'
alias tesa-logs='cd /path/to/zoom-monitor && docker compose logs -f'
alias tesa-sh='cd /path/to/zoom-monitor && docker compose exec app bash'
alias tesa-mysql='cd /path/to/zoom-monitor && docker compose exec mysql mysql -u zoom_user -p zoom_monitor'
alias tesa-status='cd /path/to/zoom-monitor && docker compose ps'
```

Luego usar:
```bash
tesa-up
tesa-logs
tesa-sh
```

---

**© 2025 Instituto Tecnológico San Antonio (TESA)**  
**Desarrollado por Axel Palomino y Carlos Montiel**
