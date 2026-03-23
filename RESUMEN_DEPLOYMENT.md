# 📦 RESUMEN DE DEPLOYMENT - TESA Zoom Monitor

> **Checklist definitivo antes de subir a producción**

---

## ✅ Archivos Creados para Deployment

| Archivo | Propósito | Estado |
|---------|-----------|--------|
| `api/sync_zoom_data.php` | Script para cron job de sincronización | ✅ Creado |
| `.env.example` | Plantilla de variables de entorno | ✅ Creado |
| `.gitignore` | Archivos a excluir del repo | ✅ Creado |
| `DEPLOYMENT.md` | Guía completa de instalación | ✅ Creado |
| `CRON_SETUP.md` | Configuración de cron jobs | ✅ Creado |
| `INSTRUCCIONES_RAPIDAS.md` | Guía express 10 min | ✅ Creado |
| `README.md` | Documentación general | ✅ Creado |
| `LICENSE.md` | Licencia exclusiva TESA | ✅ Creado |

---

## 📋 Checklist Pre-Deploy

### 1. Archivos del Proyecto

- [x] `index.php` - Dashboard principal
- [x] `assets/css/style.css` - Estilos + animaciones
- [x] `assets/js/main.js` - Lógica frontend
- [x] `api/get_dashboard_stats.php` - API estadísticas
- [x] `api/get_professor_meetings.php` - API clases profesor
- [x] `api/search_professor.php` - API búsqueda
- [x] `api/sync_zoom_data.php` - **NUEVO** Cron job sync
- [x] `config/database.php` - Configuración BD (editar en producción)
- [x] `config/zoom.php` - Credenciales Zoom (editar en producción)

### 2. Documentación

- [x] README.md
- [x] DEPLOYMENT.md
- [x] CRON_SETUP.md
- [x] INSTRUCCIONES_RAPIDAS.md
- [x] LICENSE.md
- [x] .env.example
- [x] .gitignore

### 3. Configuración Pendiente (EN PRODUCCIÓN)

- [ ] Editar `config/database.php` con credenciales reales
- [ ] Editar `config/zoom.php` con credenciales de Zoom
- [ ] Crear base de datos `zoom_monitor`
- [ ] Ejecutar SQL de creación de tablas
- [ ] Configurar cron job (cada 5 minutos)
- [ ] Probar script de sincronización manual
- [ ] Verificar frontend en navegador

---

## 🚀 Pasos para Deploy

### Paso 1: Preparar Archivos Locales

```bash
cd C:\xampp\htdocs\zoom-monitor

# Verificar últimos cambios
git status

# Commit final
git add .
git commit -m "Preparar para deployment a producción"

# Verificar commit
git log -1
```

### Paso 2: Subir al Hosting

**Opción A: cPanel File Manager**
1. Comprimir proyecto en ZIP
2. Subir ZIP a cPanel
3. Descomprimir en `public_html/zoom-monitor/`

**Opción B: FTP (FileZilla)**
1. Conectar al servidor FTP
2. Subir carpeta `zoom-monitor` completa
3. Excluir: `.git/`, `.env`, `logs/`

**Opción C: Git (si el hosting lo soporta)**
```bash
git push origin main
# En el hosting: git pull origin main
```

### Paso 3: Configurar en Producción

```bash
# 1. Copiar plantilla de variables
cp .env.example .env

# 2. Editar configuración
nano config/database.php
nano config/zoom.php

# 3. Crear base de datos
mysql -u root -p
CREATE DATABASE zoom_monitor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
exit;

# 4. Crear tablas (vía phpMyAdmin o CLI)
mysql -u root -p zoom_monitor < database_schema.sql

# 5. Configurar permisos
chmod 755 api/
chmod 755 config/
chmod 644 api/*.php
chmod 644 config/*.php
```

### Paso 4: Configurar Cron Job

**cPanel:**
```
Ir a: cPanel → Cron Jobs
Agregar: */5 * * * * /usr/bin/php /home/usuario/public_html/zoom-monitor/api/sync_zoom_data.php
```

**Linux VPS:**
```bash
crontab -e
Agregar: */5 * * * * /usr/bin/php /var/www/html/zoom-monitor/api/sync_zoom_data.php
```

### Paso 5: Probar

**Test de sincronización:**
```bash
php api/sync_zoom_data.php
```

**Test de APIs:**
```bash
curl https://tudominio.com/zoom-monitor/api/get_dashboard_stats.php
curl "https://tudominio.com/zoom-monitor/api/search_professor.php?q=santiago"
```

**Test de frontend:**
```
Abrir: https://tudominio.com/zoom-monitor/
- Verificar que cargue el dashboard
- Buscar un profesor
- Verificar resultados
- Abrir modal de clases
```

---

## 🔧 Configuración de Zoom API

### Obtener Credenciales

1. Ir a https://marketplace.zoom.us/develop
2. Click **Build** → **Server-to-Server OAuth**
3. Crear app: "TESA Zoom Monitor"
4. Copiar:
   - Client ID
   - Client Secret
   - Account ID

### Configurar Scopes

Agregar estos permisos a la app:
- `meeting:read`
- `user:read`

### Editar `config/zoom.php`

```php
<?php
define('ZOOM_CLIENT_ID', 'tu_client_id_aqui');
define('ZOOM_CLIENT_SECRET', 'tu_client_secret_aqui');
define('ZOOM_ACCOUNT_ID', 'tu_account_id_aqui');
```

---

## 📊 Estructura de Base de Datos

### Tabla: zoom_meetings

```sql
CREATE TABLE zoom_meetings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(255) UNIQUE NOT NULL,
    topic VARCHAR(500),
    host_email VARCHAR(255),
    start_time DATETIME,
    duration INT,
    timezone VARCHAR(100),
    status VARCHAR(50),
    join_url TEXT,
    is_active TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_host_email (host_email),
    INDEX idx_start_time (start_time),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### Tabla: sync_logs

```sql
CREATE TABLE sync_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sync_type VARCHAR(50),
    status VARCHAR(20),
    total_processed INT,
    total_inserted INT,
    total_updated INT,
    total_errors INT,
    started_at DATETIME,
    completed_at DATETIME,
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 🎯 Features Implementadas

### Frontend
- ✅ Búsqueda de profesores en tiempo real
- ✅ Modal de clases programadas con botón X
- ✅ Auto-refresh de estadísticas cada 60 segundos
- ✅ Título de página dinámico con contador
- ✅ Animaciones premium (fadeIn, slideIn, shimmer, glow, etc.)
- ✅ Glassmorphism y efectos visuales modernos
- ✅ Tabla con animación escalonada por filas
- ✅ Scrollbar personalizado
- ✅ Badges pulsantes para reuniones activas

### Backend
- ✅ API de búsqueda de profesores
- ✅ API de clases por profesor
- ✅ API de estadísticas del dashboard
- ✅ Script de sincronización Zoom
- ✅ Timezone forzado America/Guayaquil
- ✅ Formato de fecha 12 horas (AM/PM)

### Deployment
- ✅ Script para cron job (cada 5 minutos)
- ✅ Documentación completa
- ✅ Archivos de configuración de ejemplo
- ✅ Licencia exclusiva TESA
- ✅ .gitignore para archivos sensibles

---

## 🆘 Solución de Problemas Comunes

| Problema | Solución |
|----------|----------|
| Connection refused | Verificar usuario/password en `config/database.php` |
| Invalid Zoom credentials | Revisar Client ID/Secret en `config/zoom.php` |
| Permission denied | `chmod 755 api/` y `chmod 755 config/` |
| Cron no ejecuta | Verificar ruta de PHP con `which php` |
| Frontend no carga | Verificar ruta en navegador (ej: `/zoom-monitor/`) |
| Búsqueda no funciona | Verificar consola del navegador (F12) por errores JS |
| Fechas incorrectas | Verificar timezone en `config/database.php` |

---

## 📞 Soporte Post-Deploy

**Monitoreo:**
- Revisar logs de sincronización diariamente
- Verificar que cron job se ejecute cada 5 minutos
- Monitorear errores en consola del navegador

**Mantenimiento:**
- Backup diario de base de datos
- Rotar credenciales de Zoom cada 90 días
- Actualizar documentación si hay cambios

**Contacto:**
- Axel Palomino: apalomino@estud.tesa.edu.ec
- Carlos Montiel: cmontiel@tesa.edu.ec

---

## 🎉 Deploy Exitoso

Después de completar todos los pasos:

1. ✅ Archivos subidos al hosting
2. ✅ Base de datos configurada
3. ✅ Credenciales de Zoom configuradas
4. ✅ Cron job activo
5. ✅ Frontend funcionando
6. ✅ Sincronización automática

**¡Sistema listo para producción!** 🚀

---

**© 2025 Instituto Tecnológico San Antonio (TESA)**  
**Desarrollado por Axel Palomino y Carlos Montiel**
