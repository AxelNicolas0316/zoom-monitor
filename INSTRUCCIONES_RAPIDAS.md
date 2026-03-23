# 📋 INSTRUCCIONES RÁPIDAS - Deployment TESA Zoom Monitor

> **Guía express para desplegar en producción en 10 minutos**

---

## 🚀 Pasos Rápidos

### 1️⃣ Subir Archivos al Hosting

```bash
# Comprimir (excluir archivos sensibles)
zip -r zoom-monitor.zip . -x ".env" -x ".git/*" -x "logs/*"

# Subir vía FTP/cPanel a: public_html/zoom-monitor/
# Descomprimir en el hosting
```

---

### 2️⃣ Crear Base de Datos

**En phpMyAdmin o MySQL:**

```sql
CREATE DATABASE zoom_monitor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**Ejecutar SQL de tablas:**

```sql
USE zoom_monitor;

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

### 3️⃣ Configurar Archivos

**Editar `config/database.php`:**

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'zoom_monitor');
define('DB_USER', 'tu_usuario_bd');
define('DB_PASS', 'tu_password_bd');
```

**Editar `config/zoom.php`:**

```php
define('ZOOM_CLIENT_ID', 'tu_client_id');
define('ZOOM_CLIENT_SECRET', 'tu_client_secret');
define('ZOOM_ACCOUNT_ID', 'tu_account_id');
```

---

### 4️⃣ Configurar Cron Job

**En cPanel → Cron Jobs:**

```
Minute: */5
Hour: *
Day: *
Month: *
Weekday: *

Command: /usr/bin/php /home/usuario/public_html/zoom-monitor/api/sync_zoom_data.php
```

---

### 5️⃣ Probar

**Test manual del script:**

```bash
php api/sync_zoom_data.php
```

**Verificar en navegador:**

```
https://tudominio.com/zoom-monitor/
```

---

## ✅ Checklist

- [ ] Archivos subidos
- [ ] Base de datos creada
- [ ] `config/database.php` editado
- [ ] `config/zoom.php` editado
- [ ] Cron job configurado
- [ ] Script ejecuta sin errores
- [ ] Frontend carga correctamente
- [ ] Búsqueda de profesores funciona

---

## 🆘 Problemas Comunes

| Error | Solución |
|-------|----------|
| Connection refused | Verificar usuario/password de BD |
| Invalid Zoom credentials | Revisar Client ID/Secret en zoom.php |
| Permission denied | chmod 755 api/ y config/ |
| Cron no ejecuta | Verificar ruta de PHP con `which php` |

---

## 📞 Contacto

**Developers:**
- Axel Palomino <apalomino@estud.tesa.edu.ec>
- Carlos Montiel <cmontiel@tesa.edu.ec>

---

**© 2025 TESA - Instituto Tecnológico San Antonio**
