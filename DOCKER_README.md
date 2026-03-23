# 🐳 TESA Zoom Monitor - Docker Setup

> **Configuración Docker lista para producción**

---

## 🚀 Inicio Ultra Rápido

### Windows
```bash
docker-start.bat
```

### Linux/Mac
```bash
chmod +x docker-start.sh
./docker-start.sh
```

**¡Eso es todo!** El script hace todo automáticamente:
1. ✅ Verifica Docker
2. ✅ Crea .env si no existe
3. ✅ Construye imágenes
4. ✅ Inicia contenedores
5. ✅ Espera a que estén listos
6. ✅ Muestra URLs de acceso

---

## 📁 Archivos Docker Incluidos

| Archivo | Descripción |
|---------|-------------|
| **Dockerfile** | Imagen PHP 8.2 + Apache + extensiones |
| **docker-compose.yml** | Orquestación completa (App, MySQL, Redis, phpMyAdmin) |
| **docker-entrypoint.sh** | Script de inicio y configuración automática |
| **.dockerignore** | Archivos excluidos de la imagen Docker |
| **.env.docker.example** | Plantilla de variables de entorno |
| **docker-start.bat** | Script de inicio rápido (Windows) |
| **docker-start.sh** | Script de inicio rápido (Linux/Mac) |

---

## 📚 Documentación Docker

| Documento | Propósito |
|-----------|-----------|
| **DOCKER_DEPLOYMENT.md** | Guía completa de despliegue con Docker |
| **DOCKER_QUICK_REFERENCE.md** | Comandos Docker para el día a día |
| **DOCKER_CHECKLIST.md** | Checklist pre-vuelo para verificar todo |
| **DOCKER_README.md** | Este archivo - resumen rápido |

---

## 🏗️ Arquitectura Docker

```
┌─────────────────────────────────────────┐
│         tesa_zoom_network               │
│                                          │
│  ┌──────────────┐    ┌──────────────┐  │
│  │  PHP Apache  │───▶│   MySQL 8.0  │  │
│  │  Port: 8080  │    │  Port: 3307  │  │
│  └──────────────┘    └──────────────┘  │
│         │                    │          │
│         ▼                    ▼          │
│  ┌──────────────┐    ┌──────────────┐  │
│  │    Redis     │    │  phpMyAdmin  │  │
│  │  Port: 6379  │    │  Port: 8081  │  │
│  └──────────────┘    └──────────────┘  │
└─────────────────────────────────────────┘
```

### Servicios

| Servicio | Puerto | URL | Descripción |
|----------|--------|-----|-------------|
| **app** | 8080 | http://localhost:8080 | Aplicación principal |
| **mysql** | 3307 | localhost:3307 | Base de datos MySQL 8.0 |
| **phpmyadmin** | 8081 | http://localhost:8081 | Admin de MySQL |
| **redis** | 6379 | localhost:6379 | Cache y sesiones |

---

## ⚙️ Configuración Mínima (.env)

```bash
# Zoom API (OBLIGATORIO)
ZOOM_CLIENT_ID=tu_client_id
ZOOM_CLIENT_SECRET=tu_client_secret
ZOOM_ACCOUNT_ID=tu_account_id

# Seguridad (GENERAR)
APP_SECRET=$(openssl rand -hex 32)
DB_PASSWORD=TuPasswordSeguro2025!
MYSQL_ROOT_PASSWORD=TuPasswordRoot2025!
```

---

## 📝 Comandos Esenciales

### Iniciar
```bash
docker compose up -d
```

### Ver estado
```bash
docker compose ps
```

### Ver logs
```bash
docker compose logs -f
```

### Detener
```bash
docker compose down
```

### Acceder a PHP
```bash
docker compose exec app bash
```

### Acceder a MySQL
```bash
docker compose exec mysql mysql -u zoom_user -p zoom_monitor
```

### Ejecutar sync manual
```bash
docker compose exec app php api/sync_zoom_data.php
```

---

## ✅ Verificación Post-Instalación

1. **Abrir aplicación:** http://localhost:8080
2. **Verificar phpMyAdmin:** http://localhost:8081
3. **Ejecutar sync:** `docker compose exec app php api/sync_zoom_data.php`
4. **Ver logs:** `docker compose logs -f app`

---

## 🔧 Troubleshooting Rápido

### Error: "Port already in use"
```bash
# Cambiar puerto en .env
APP_PORT=8081
```

### Error: "MySQL connection refused"
```bash
# Esperar 1-2 minutos a que MySQL esté listo
docker compose logs -f mysql
```

### Error: "Zoom API authentication failed"
```bash
# Verificar credenciales en .env
docker compose exec app env | grep ZOOM
```

### Contenedor en estado "unhealthy"
```bash
# Ver logs
docker compose logs app

# Reiniciar
docker compose restart app
```

---

## 🌍 Producción

### HTTPS
```bash
# Generar certificados
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout ssl/zoom-monitor.key \
  -out ssl/zoom-monitor.crt

# Configurar reverse proxy (nginx/Apache)
```

### Backup Automático
```bash
# Script backup.sh
docker compose exec mysql mysqldump -u root -p zoom_monitor > backup.sql
```

### Actualización Automática
```bash
# Habilitar watchtower
docker compose --profile prod up -d
```

---

## 📞 Soporte y Documentación

- **Guía Completa:** [DOCKER_DEPLOYMENT.md](DOCKER_DEPLOYMENT.md)
- **Comandos Rápidos:** [DOCKER_QUICK_REFERENCE.md](DOCKER_QUICK_REFERENCE.md)
- **Checklist:** [DOCKER_CHECKLIST.md](DOCKER_CHECKLIST.md)
- **Deploy Tradicional:** [DEPLOYMENT.md](DEPLOYMENT.md)

---

## 🎯 ¿Listo para Docker?

Ejecuta este checklist rápido:

- [ ] Docker Desktop instalado y corriendo
- [ ] Archivos Docker presentes (verificar con `ls`)
- [ ] .env configurado con credenciales de Zoom
- [ ] Puertos 8080, 8081, 3307, 6379 disponibles

**Si todo está OK:**
```bash
docker-start.bat  # Windows
./docker-start.sh # Linux/Mac
```

---

**© 2025 Instituto Tecnológico San Antonio (TESA)**  
**Desarrollado por Axel Palomino y Carlos Montiel**

**🐳 ¡Docker Ready!**
