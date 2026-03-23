# 🎥 TESA Zoom Monitor

> **Sistema de monitoreo de reuniones Zoom para Instituto Tecnológico San Antonio**

[![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)](https://github.com/tesa-edu/zoom-monitor)
[![PHP](https://img.shields.io/badge/PHP-8.2-purple.svg)](https://php.net)
[![Docker](https://img.shields.io/badge/Docker-Ready-blue.svg)](https://docker.com)
[![License](https://img.shields.io/badge/license-TESA%20Exclusive-green.svg)](LICENSE.md)

---

## 📖 Descripción

**TESA Zoom Monitor** es un sistema web que permite visualizar y monitorear en tiempo real las reuniones de Zoom del instituto, mostrando información de profesores, clases programadas y estadísticas de uso.

### ✨ Características Principales

- 🔍 **Búsqueda de Profesores**: Encuentra profesores por nombre o email
- 📅 **Clases Programadas**: Visualiza reuniones futuras con timezone de Ecuador
- 📊 **Dashboard en Vivo**: Estadísticas actualizadas cada 60 segundos
- 🎨 **UI Premium**: Animaciones fluidas, glassmorphism y diseño moderno
- 🔄 **Sync Automático**: Cron job para sincronización cada 5 minutos
- 📱 **Responsive**: Funciona en desktop, tablet y móvil

---

## 🏗️ Arquitectura

```
┌─────────────────────────────────────────────────────────┐
│                    FRONTEND (Browser)                    │
│  index.php + main.js + style.css + Auto-refresh 60s     │
└─────────────────────────────────────────────────────────┘
                          ↕ AJAX
┌─────────────────────────────────────────────────────────┐
│                     API Layer (PHP)                      │
│  get_dashboard_stats.php                                 │
│  get_professor_meetings.php                              │
│  search_professor.php                                    │
│  sync_zoom_data.php (Cron)                               │
└─────────────────────────────────────────────────────────┘
                          ↕ SQL
┌─────────────────────────────────────────────────────────┐
│                  MySQL Database                          │
│  zoom_meetings (reuniones de Zoom)                       │
│  sync_logs (logs de sincronización)                      │
└─────────────────────────────────────────────────────────┘
                          ↕ API
┌─────────────────────────────────────────────────────────┐
│                  Zoom Cloud (API v2)                     │
│  Server-to-Server OAuth                                  │
│  Meetings + Users Endpoints                              │
└─────────────────────────────────────────────────────────┘
```

---

## 🚀 Instalación Rápida

### Opción A: Docker (Recomendado) ⭐

**Requisitos:**
- Docker Desktop 4.0+
- Docker Compose 2.0+

**Pasos:**

1. **Clonar proyecto**
   ```bash
   git clone https://github.com/tesa-edu/zoom-monitor.git
   cd zoom-monitor
   ```

2. **Configurar variables de entorno**
   ```bash
   cp .env.docker.example .env
   # Editar .env con credenciales de Zoom
   ```

3. **Iniciar con Docker (Windows)**
   ```bash
   docker-start.bat
   ```

   **O Linux/Mac:**
   ```bash
   chmod +x docker-start.sh
   ./docker-start.sh
   ```

4. **Abrir en navegador**
   ```
   http://localhost:8080
   ```

**¡Listo!** Docker configura automáticamente:
- ✅ PHP 8.2 + Apache
- ✅ MySQL 8.0
- ✅ Redis 7 (cache)
- ✅ phpMyAdmin
- ✅ Cron job (sync cada 5 min)

Ver [DOCKER_DEPLOYMENT.md](DOCKER_DEPLOYMENT.md) para guía completa.

---

### Opción B: Instalación Tradicional (XAMPP/LAMP)

**Requisitos:**

- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx con mod_rewrite
- cURL habilitado en PHP
- Cuenta de Zoom Admin

**Pasos:**

1. **Clonar/Descargar proyecto**
   ```bash
   git clone https://github.com/tesa-edu/zoom-monitor.git
   cd zoom-monitor
   ```

2. **Configurar base de datos**
   ```sql
   CREATE DATABASE zoom_monitor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. **Configurar credenciales**
   ```bash
   cp .env.example .env
   # Editar .env con tus credenciales
   ```

4. **Ejecutar sync inicial**
   ```bash
   php api/sync_zoom_data.php
   ```

5. **Abrir en navegador**
   ```
   http://localhost/zoom-monitor/
   ```

Ver [DEPLOYMENT.md](DEPLOYMENT.md) para guía tradicional completa.

---

## 📁 Estructura del Proyecto

```
zoom-monitor/
├── api/
│   ├── get_dashboard_stats.php      # Estadísticas del dashboard
│   ├── get_professor_meetings.php   # Clases de un profesor
│   ├── search_professor.php         # Búsqueda de profesores
│   └── sync_zoom_data.php           # Cron job de sincronización
├── assets/
│   ├── css/
│   │   └── style.css                # Estilos + animaciones
│   ├── js/
│   │   └── main.js                  # Lógica frontend + auto-refresh
│   └── images/
├── config/
│   ├── database.php                 # Configuración de BD
│   └── zoom.php                     # Credenciales Zoom
├── docker/                          # Configuración Docker
│   ├── Dockerfile
│   ├── docker-compose.yml
│   ├── docker-entrypoint.sh
│   └── .dockerignore
├── index.php                        # Dashboard principal
├── docker-start.bat                 # Inicio rápido (Windows)
├── docker-start.sh                  # Inicio rápido (Linux/Mac)
├── .env.docker.example              # Plantilla Docker
├── .env.example                     # Plantilla tradicional
├── .gitignore                       # Archivos a ignorar
├── DOCKER_DEPLOYMENT.md             # Guía Docker completa
├── DEPLOYMENT.md                    # Guía de deployment tradicional
├── CRON_SETUP.md                    # Configuración de cron jobs
├── INSTRUCCIONES_RAPIDAS.md         # Guía express
├── README.md                        # Este archivo
└── LICENSE.md                       # Licencia TESA
```

---
## OJO ! IMPORTANTE 
en caso de cerrar la terminal ejecutandose del ngrok abrir una terminal nueva y ejecutar el siguiente comando:  ngrok http 8090
con eso les dara un link nuevo del sistema
## 🔧 Configuración

### Base de Datos

Editar `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'zoom_monitor');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Zoom API

Editar `config/zoom.php`:

```php
define('ZOOM_CLIENT_ID', 'tu_client_id');
define('ZOOM_CLIENT_SECRET', 'tu_client_secret');
define('ZOOM_ACCOUNT_ID', 'tu_account_id');
```

### Obtener Credenciales de Zoom

1. Ir a [Zoom Marketplace](https://marketplace.zoom.us/develop)
2. Click en **Build** → **Server-to-Server OAuth**
3. Crear app: "TESA Zoom Monitor"
4. Copiar Client ID, Client Secret, Account ID
5. Agregar scopes: `meeting:read`, `user:read`

---

## ⏰ Cron Job

### Configuración Recomendada

**Frecuencia:** Cada 5 minutos

**cPanel:**
```
*/5 * * * * /usr/bin/php /home/usuario/public_html/zoom-monitor/api/sync_zoom_data.php
```

**Linux:**
```bash
crontab -e
*/5 * * * * /usr/bin/php /var/www/html/zoom-monitor/api/sync_zoom_data.php
```

**Windows:**
```
Program: C:\xampp\php\php.exe
Arguments: C:\xampp\htdocs\zoom-monitor\api\sync_zoom_data.php
```

Ver [CRON_SETUP.md](CRON_SETUP.md) para guía detallada.

---

## 🎯 Funcionalidades

### Dashboard Principal

- **Tarjeta TESA**: Total de reuniones activas
- **Búsqueda**: Por nombre o email de profesor
- **Resultados**: Lista de profesores con avatar
- **Modal**: Detalle de clases programadas

### Búsqueda de Profesores

```javascript
// Búsqueda en tiempo real
search_professor.php?q=santiago

// Respuesta:
{
  "profesores": [
    {
      "profesor": "Santiago Rojas",
      "email": "srojas@tesa.edu.ec",
      "pic": "https://ui-avatars.com/..."
    }
  ]
}
```

### Clases Programadas

- **Timezone**: America/Guayaquil (UTC-5)
- **Formato**: 12 horas con AM/PM
- **Auto-refresh**: Cada 60 segundos
- **Título dinámico**: Muestra contador de reuniones

### Animaciones UI

- `fadeIn`: Entrada suave
- `slideIn`: Deslizamiento
- `scaleIn`: Zoom in
- `bounceIn`: Rebote
- `shimmer`: Brillo
- `glow`: Resplandor
- `pulse`: Latido
- Tabla con stagger por fila (0.05s)

---

## 🛠️ API Endpoints

### GET /api/get_dashboard_stats.php

```json
{
  "total_meetings": 15,
  "active_meetings": 5,
  "domain_stats": {
    "tesa": 12,
    "itsa": 3
  },
  "profesores": [...]
}
```

### GET /api/search_professor.php?q={query}

```json
{
  "profesores": [
    {
      "profesor": "Nombre Profesor",
      "email": "email@tesa.edu.ec",
      "pic": "url_avatar"
    }
  ]
}
```

### GET /api/get_professor_meetings.php?email={email}

```json
{
  "profesor": "Nombre",
  "email": "email@tesa.edu.ec",
  "clases_futuras": [
    {
      "topic": "Matemáticas",
      "start_time": "2025-01-15 08:00:00",
      "duration": 60
    }
  ]
}
```

### POST /api/sync_zoom_data.php (CLI)

```bash
php api/sync_zoom_data.php

# Output:
# ✅ Total procesadas: 50
# ✅ Nuevas: 10
# ✏️  Actualizadas: 40
# ❌ Errores: 0
```

---

## 🎨 Capturas

### Dashboard
![Dashboard](assets/images/dashboard.png)

### Búsqueda
![Búsqueda](assets/images/search.png)

### Modal de Clases
![Modal](assets/images/modal.png)

---

## 📊 Tecnologías

| Tecnología | Versión | Uso |
|------------|---------|-----|
| PHP | 7.4+ | Backend + API |
| MySQL | 5.7+ | Base de datos |
| JavaScript | ES6+ | Frontend dinámico |
| CSS3 | Modern | Estilos + animaciones |
| cURL | Latest | API Zoom |
| PDO | Latest | Conexión BD |

---

## 🔐 Seguridad

- ✅ Prepared statements (SQL injection safe)
- ✅ Server-to-Server OAuth (Zoom)
- ✅ .env para variables sensibles
- ✅ .gitignore para archivos críticos
- ✅ HTTPS recomendado en producción
- ✅ Permisos de archivo restringidos

---

## 📝 Licencia

**© 2025 Instituto Tecnológico San Antonio (TESA)**

Este software es **PROPIEDAD EXCLUSIVA** de TESA. Queda prohibida su distribución, reproducción o uso fuera de la institución sin autorización escrita.

Ver [LICENSE.md](LICENSE.md) para detalles completos.

---

## 👥 Desarrolladores

| Nombre | Email | Rol |
|--------|-------|-----|
| **Axel Palomino** | apalomino@estud.tesa.edu.ec | Lead Developer |
| **Carlos Montiel** | cmontiel@tesa.edu.ec | Co-Developer |

---

## 📞 Soporte

**Documentación:**
- [DEPLOYMENT.md](DEPLOYMENT.md) - Guía completa de deployment
- [CRON_SETUP.md](CRON_SETUP.md) - Configuración de cron jobs
- [INSTRUCCIONES_RAPIDAS.md](INSTRUCCIONES_RAPIDAS.md) - Guía express

**Contacto:**
- Email: soporte@tesa.edu.ec
- Interno: IT Department

---

## 🗺️ Roadmap

### v1.0 (Actual)
- ✅ Dashboard básico
- ✅ Búsqueda de profesores
- ✅ Sync con Zoom API
- ✅ Cron job automático
- ✅ UI premium con animaciones

### v1.1 (Futuro)
- [ ] Notificaciones push
- [ ] Exportar reportes PDF/Excel
- [ ] Historial de reuniones
- [ ] Dashboard por departamento
- [ ] Integración con calendario institucional

---

## 🙏 Agradecimientos

- **Instituto Tecnológico San Antonio** - Por el apoyo institucional
- **Zoom Video Communications** - Por la API pública
- **Comunidad de desarrollo** - Por herramientas y librerías open source

---

**Hecho con ❤️ para TESA**
