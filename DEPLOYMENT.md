# 🚀 DEPLOYMENT GUIDE - TESA Zoom Monitor

> **Guía completa para desplegar el sistema de monitoreo de reuniones Zoom en producción**

---

## 📋 Tabla de Contenidos

- [Requisitos Previos](#-requisitos-previos)
- [Estructura del Proyecto](#-estructura-del-proyecto)
- [Configuración del Servidor](#-configuración-del-servidor)
- [Base de Datos](#-base-de-datos)
- [Configuración de Zoom API](#-configuración-de-zoom-api)
- [Cron Job para Sincronización](#-cron-job-para-sincronización)
- [Verificación](#-verificación)
- [Solución de Problemas](#-solución-de-problemas)

---

## 🛠️ Requisitos Previos

### Servidor Web

- **PHP**: 7.4 o superior
- **MySQL/MariaDB**: 5.7 o superior
- **Apache/Nginx**: Con mod_rewrite habilitado
- **cURL**: Habilitado en PHP
- **SSL**: Certificado HTTPS recomendado

### Credenciales de Zoom

- Cuenta de Zoom Admin o Developer
- Zoom App creada en [Zoom Marketplace](https://marketplace.zoom.us/develop)
- **Client ID**, **Client Secret**, **Account ID**

---

## 📁 Estructura del Proyecto

```
zoom-monitor/
├── api/
│   ├── get_dashboard_stats.php
│   ├── get_professor_meetings.php
│   ├── search_professor.php
│   └── sync_zoom_data.php      ← Script para cron job
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── main.js
│   └── images/
├── config/
│   ├── database.php            ← Configurar aquí
│   └── zoom.php                ← Configurar aquí
├── index.php
├── .env.example
├── .gitignore
└── README.md
```

---

## 🔧 Configuración del Servidor

### Paso 1: Subir Archivos

```bash
# 1. Comprimir proyecto
cd C:\xampp\htdocs\zoom-monitor
zip -r zoom-monitor.zip . -x "*.git*" -x ".env" -x "logs/*"

# 2. Subir al hosting vía FTP/SFTP o cPanel File Manager
# 3. Descomprimir en la carpeta pública (public_html/zoom-monitor)
```

### Paso 2: Configurar Permisos

```bash
# Linux/Unix
chmod 755 api/
chmod 755 config/
chmod 644 api/*.php
chmod 644 config/*.php
chmod 777 logs/  # Si existe la carpeta logs
```

### Paso 3: Configurar .htaccess

Crear archivo `.htaccess` en la raíz:

```apache
# TESA Zoom Monitor - .htaccess

# Forzar HTTPS
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Prevenir acceso a archivos sensibles
<FilesMatch "^\.">
    Order allow,deny
    Deny from all
</FilesMatch>

# Prevenir listado de directorios
Options -Indexes

# PHP Security Settings
php_value display_errors 0
php_value log_errors 1
php_value error_log /home/usuario/logs/php_errors.log
```

---

## 🗄️ Base de Datos

### Paso 1: Crear Base de Datos

```sql
-- 1. Crear base de datos
CREATE DATABASE zoom_monitor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2. Crear usuario (opcional pero recomendado)
CREATE USER 'zoom_user'@'localhost' IDENTIFIED BY 'tu_password_seguro';
GRANT ALL PRIVILEGES ON zoom_monitor.* TO 'zoom_user'@'localhost';
FLUSH PRIVILEGES;
```

### Paso 2: Crear Tablas

```sql
USE zoom_monitor;

-- Tabla de reuniones de Zoom
CREATE TABLE IF NOT EXISTS zoom_meetings (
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

-- Tabla de profesores (opcional, se puede obtener de Zoom)
CREATE TABLE IF NOT EXISTS professors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    department VARCHAR(100),
    zoom_user_id VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de logs de sincronización
CREATE TABLE IF NOT EXISTS sync_logs (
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### Paso 3: Configurar Conexión

Editar `config/database.php`:

```php
<?php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'zoom_monitor');
define('DB_USER', 'zoom_user');
define('DB_PASS', 'tu_password_seguro');
define('DB_CHARSET', 'utf8mb4');

function getDB() {
    global $pdo;
    if ($pdo) return $pdo;
    
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        return $pdo;
    } catch (PDOException $e) {
        error_log("Error de conexión: " . $e->getMessage());
        throw $e;
    }
}
```

---

## 🔑 Configuración de Zoom API

### Paso 1: Crear Zoom App

1. Ir a [Zoom Marketplace](https://marketplace.zoom.us/develop)
2. Click en **"Build"** → **"Server-to-Server OAuth"**
3. Completar información:
   - **App Name**: TESA Zoom Monitor
   - **Company**: Instituto Tecnológico San Antonio
4. Guardar **Client ID**, **Client Secret**, **Account ID**

### Paso 2: Configurar Permisos

En la app de Zoom, agregar estos scopes:

```
meeting:read
meeting:write
user:read
```

### Paso 3: Configurar Credenciales

Editar `config/zoom.php`:

```php
<?php
define('ZOOM_CLIENT_ID', 'tu_client_id_aqui');
define('ZOOM_CLIENT_SECRET', 'tu_client_secret_aqui');
define('ZOOM_ACCOUNT_ID', 'tu_account_id_aqui');
```

---

## ⏰ Cron Job para Sincronización

### Opción 1: cPanel (Recomendado)

1. Ir a **cPanel** → **Cron Jobs**
2. Click en **"Add New Cron Job"**
3. Configurar:

```
Common Settings: Once per minute (5 min)

Command:
/usr/bin/php /home/usuario/public_html/zoom-monitor/api/sync_zoom_data.php
```

4. Click en **"Add New Cron Job"**

### Opción 2: Linux Terminal

```bash
# Editar crontab
crontab -e

# Agregar línea (cada 5 minutos)
*/5 * * * * /usr/bin/php /var/www/html/zoom-monitor/api/sync_zoom_data.php >> /var/log/zoom_sync.log 2>&1

# Guardar y salir
```

### Opción 3: Windows Task Scheduler

1. Abrir **Task Scheduler**
2. Click en **"Create Basic Task"**
3. Configurar:
   - **Name**: TESA Zoom Sync
   - **Trigger**: Daily → Repeat every 5 minutes
   - **Action**: Start a program
   - **Program**: `C:\xampp\php\php.exe`
   - **Arguments**: `C:\xampp\htdocs\zoom-monitor\api\sync_zoom_data.php`
   - **Start in**: `C:\xampp\htdocs\zoom-monitor`

### Opción 4: Script Manual (Testing)

```bash
# Linux
php /var/www/html/zoom-monitor/api/sync_zoom_data.php

# Windows
C:\xampp\php\php.exe C:\xampp\htdocs\zoom-monitor\api\sync_zoom_data.php
```

---

## ✅ Verificación

### Checklist Pre-Deploy

- [ ] Archivos subidos al hosting
- [ ] Base de datos creada
- [ ] Tablas creadas correctamente
- [ ] `config/database.php` configurado
- [ ] `config/zoom.php` configurado
- [ ] Permisos de archivos correctos
- [ ] Cron job configurado
- [ ] HTTPS habilitado

### Test de Sincronización

```bash
# Ejecutar script manualmente
php api/sync_zoom_data.php

# Verificar salida:
# ✅ Conexión a base de datos: EXITOSA
# ✅ Credenciales de Zoom: CONFIGURADAS
# ✅ Token obtenido exitosamente
# ✅ XX reuniones encontradas
# 🎉 Sincronización completada exitosamente
```

### Test de API

```bash
# Test dashboard stats
curl https://tudominio.com/zoom-monitor/api/get_dashboard_stats.php

# Test búsqueda de profesores
curl "https://tudominio.com/zoom-monitor/api/search_professor.php?q=santiago"
```

### Test de Frontend

1. Abrir `https://tudominio.com/zoom-monitor/`
2. Verificar que cargue el dashboard
3. Buscar un profesor
4. Verificar que muestre resultados
5. Click en "💎 Consultar Clases"
6. Verificar modal con botón X

---

## 🔧 Solución de Problemas

### Error: "Connection refused"

```php
// Verificar configuración de BD
// config/database.php
define('DB_HOST', 'localhost');  // ¿Es correcto el host?
define('DB_USER', 'zoom_user');  // ¿Usuario existe?
define('DB_PASS', 'password');   // ¿Password correcto?
```

### Error: "Invalid Zoom credentials"

```php
// Verificar credenciales de Zoom
// config/zoom.php
define('ZOOM_CLIENT_ID', '...');      // ¿Copiado correctamente?
define('ZOOM_CLIENT_SECRET', '...');  // ¿Sin espacios extra?
define('ZOOM_ACCOUNT_ID', '...');     // ¿Account ID correcto?
```

### Error: "cURL not enabled"

```bash
# Habilitar cURL en PHP
# php.ini
extension=curl

# Reiniciar Apache
sudo systemctl restart apache2
```

### Error: "Permission denied"

```bash
# Corregir permisos
chmod 755 api/
chmod 755 config/
chmod 644 api/*.php
chmod 644 config/*.php
```

### Cron job no ejecuta

```bash
# Verificar ruta de PHP
which php

# Verificar logs de cron
tail -f /var/log/cron

# Test manual
php /ruta/completa/api/sync_zoom_data.php
```

---

## 📞 Soporte

**Developers:**
- Axel Palomino <apalomino@estud.tesa.edu.ec>
- Carlos Montiel <cmontiel@tesa.edu.ec>

**Documentación:**
- README.md - Información general
- CRON_SETUP.md - Configuración detallada de cron jobs
- INSTRUCCIONES_RAPIDAS.md - Guía rápida

---

## 📝 Notas Importantes

1. **NUNCA** subir archivos `.env` o `config/*.php` al repositorio
2. **SIEMPRE** usar HTTPS en producción
3. **RECOMENDADO**: Backup diario de la base de datos
4. **RECOMENDADO**: Monitorear logs de sincronización
5. **IMPORTANTE**: Rotar credenciales de Zoom cada 90 días

---

**© 2025 Instituto Tecnológico San Antonio (TESA)**  
**Desarrollado por Axel Palomino y Carlos Montiel**
