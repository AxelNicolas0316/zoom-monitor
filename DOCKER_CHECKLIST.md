# ✅ Docker Pre-Flight Checklist - TESA Zoom Monitor

> **Verifica que todo esté listo antes de desplegar con Docker**

---

## 📋 Checklist Pre-Instalación

### 1. Verificar Software Requerido

- [ ] **Docker Desktop instalado**
  ```bash
  docker --version
  # Expected: Docker version 24.x.x
  ```

- [ ] **Docker Compose instalado**
  ```bash
  docker compose version
  # Expected: Docker Compose version 2.x.x
  ```

- [ ] **Docker ejecutándose**
  ```bash
  docker info
  # Should show Docker daemon info without errors
  ```

- [ ] **Git instalado** (opcional pero recomendado)
  ```bash
  git --version
  ```

---

## 📁 Checklist de Archivos

### 2. Verificar Archivos del Proyecto

- [ ] `Dockerfile` existe en la raíz
- [ ] `docker-compose.yml` existe en la raíz
- [ ] `docker-entrypoint.sh` existe en la raíz
- [ ] `.dockerignore` existe en la raíz
- [ ] `.env.docker.example` existe en la raíz
- [ ] `docker-start.bat` existe (Windows)
- [ ] `docker-start.sh` existe (Linux/Mac)
- [ ] `DOCKER_DEPLOYMENT.md` existe
- [ ] `DOCKER_QUICK_REFERENCE.md` existe

### 3. Verificar Archivos de Configuración

- [ ] `.env` creado desde `.env.docker.example`
- [ ] `database_schema.sql` existe
- [ ] `config/config.php` existe
- [ ] `config/database.php` existe
- [ ] `includes/zoom_api.php` existe

### 4. Verificar Directorios

- [ ] `storage/sessions/` existe
- [ ] `logs/` existe
- [ ] `cache/` existe
- [ ] `vendor/` existe (o se instalará en el contenedor)

---

## 🔐 Checklist de Configuración

### 5. Variables de Entorno Críticas (.env)

- [ ] `ZOOM_CLIENT_ID` configurado
- [ ] `ZOOM_CLIENT_SECRET` configurado
- [ ] `ZOOM_ACCOUNT_ID` configurado
- [ ] `DB_PASSWORD` configurado (contraseña segura)
- [ ] `MYSQL_ROOT_PASSWORD` configurado (contraseña segura)
- [ ] `APP_SECRET` generado (usar `openssl rand -hex 32`)
- [ ] `REDIS_PASSWORD` configurado (contraseña segura)

### 6. Verificar Credenciales de Zoom

- [ ] App creada en [Zoom Marketplace](https://marketplace.zoom.us/develop)
- [ ] Scopes agregados: `meeting:read`, `meeting:write`, `user:read`
- [ ] Client ID copiado correctamente (sin espacios)
- [ ] Client Secret copiado correctamente (sin espacios)
- [ ] Account ID copiado correctamente (sin espacios)

---

## 🏗️ Checklist de Infraestructura

### 7. Puertos Disponibles

Verificar que los puertos no estén en uso:

- [ ] Puerto 8080 disponible (App)
- [ ] Puerto 8081 disponible (phpMyAdmin)
- [ ] Puerto 3307 disponible (MySQL)
- [ ] Puerto 6379 disponible (Redis)

**Comando para verificar:**
```bash
# Windows
netstat -ano | findstr :8080
netstat -ano | findstr :8081
netstat -ano | findstr :3307
netstat -ano | findstr :6379

# Linux/Mac
lsof -i :8080
lsof -i :8081
lsof -i :3307
lsof -i :6379
```

### 8. Recursos del Sistema

Verificar recursos disponibles:

- [ ] **RAM:** Mínimo 2GB libres (recomendado 4GB)
- [ ] **CPU:** Mínimo 2 cores disponibles
- [ ] **Disco:** Mínimo 5GB libres

**Comando para verificar:**
```bash
# Windows: Administrador de tareas → Rendimiento
# Linux: free -h && df -h
# Mac: Activity Monitor
```

---

## 🚀 Checklist de Despliegue

### 9. Primer Despliegue

- [ ] Navegar al directorio del proyecto
  ```bash
  cd C:\xampp\htdocs\zoom-monitor
  ```

- [ ] Copiar archivo .env
  ```bash
  copy .env.docker.example .env
  ```

- [ ] Editar .env con credenciales reales
  ```bash
  notepad .env  # Windows
  nano .env     # Linux/Mac
  ```

- [ ] Ejecutar script de inicio
  ```bash
  # Windows
  docker-start.bat
  
  # Linux/Mac
  chmod +x docker-start.sh
  ./docker-start.sh
  ```

### 10. Verificar Servicios

- [ ] Todos los contenedores en estado "Up"
  ```bash
  docker compose ps
  ```

- [ ] App está "healthy"
  ```bash
  docker compose ps app
  ```

- [ ] MySQL está "healthy"
  ```bash
  docker compose ps mysql
  ```

- [ ] Redis está "healthy"
  ```bash
  docker compose ps redis
  ```

---

## ✅ Checklist Post-Instalación

### 11. Verificar Aplicación

- [ ] Acceder a http://localhost:8080
- [ ] La página carga sin errores
- [ ] El dashboard muestra estadísticas
- [ ] La búsqueda de profesores funciona

### 12. Verificar Base de Datos

- [ ] Acceder a phpMyAdmin: http://localhost:8081
- [ ] Iniciar sesión con root y password
- [ ] Base de datos `zoom_monitor` existe
- [ ] Tablas creadas correctamente
  - zoom_meetings
  - sync_logs
  - professors
  - v_active_meetings (vista)
  - v_professor_stats (vista)

### 13. Verificar Sincronización

- [ ] Ejecutar sync manual
  ```bash
  docker compose exec app php api/sync_zoom_data.php
  ```

- [ ] Ver output del sync
  ```
  ✅ Conexión a base de datos: EXITOSA
  ✅ Credenciales de Zoom: CONFIGURADAS
  ✅ Token obtenido exitosamente
  ✅ XX reuniones encontradas
  🎉 Sincronización completada exitosamente
  ```

- [ ] Verificar datos en BD
  ```bash
  docker compose exec mysql mysql -u zoom_user -p zoom_monitor -e "SELECT COUNT(*) FROM zoom_meetings;"
  ```

- [ ] Ver logs de cron
  ```bash
  docker compose exec app tail -f /var/log/cron_sync.log
  ```

---

## 🔒 Checklist de Seguridad

### 14. Seguridad Básica

- [ ] Contraseñas seguras en .env (mínimo 12 caracteres, mayúsculas, números, símbolos)
- [ ] Archivo .env NO está en el repositorio Git
- [ ] Puertos de MySQL y Redis NO expuestos públicamente
- [ ] HTTPS configurado (para producción)
- [ ] Firewall configurado (para producción)

### 15. Verificar Git

- [ ] `.gitignore` incluye `.env`
- [ ] `.dockerignore` configurado correctamente
- [ ] Archivos sensibles NO están en Git
  ```bash
  git status
  # No debería mostrar .env, vendor/, storage/sessions/*, etc.
  ```

---

## 📊 Checklist de Producción

### 16. Producción (Solo para deploy en servidor)

- [ ] Dominio configurado (ej: zoom.tesa.edu.ec)
- [ ] Certificado SSL instalado
- [ ] Reverse proxy configurado (nginx/Apache)
- [ ] Firewall configurado (puertos 80, 443, 22)
- [ ] Backup automático configurado
- [ ] Monitoreo habilitado
- [ ] Watchtower habilitado para actualizaciones
- [ ] Logs centralizados
- [ ] Tests de carga realizados

---

## 🎯 Troubleshooting Checklist

### 17. Si Algo Sale Mal

- [ ] Ver logs de errores
  ```bash
  docker compose logs -f
  ```

- [ ] Verificar que Docker esté corriendo
  ```bash
  docker info
  ```

- [ ] Reiniciar contenedores
  ```bash
  docker compose restart
  ```

- [ ] Verificar variables de entorno
  ```bash
  docker compose exec app env | grep -E "ZOOM|DB_"
  ```

- [ ] Probar conexión a Zoom
  ```bash
  docker compose exec app php api/test_connection.php
  ```

- [ ] Verificar conexión a MySQL
  ```bash
  docker compose exec app php -r "
      new PDO('mysql:host=mysql;dbname=zoom_monitor', 'zoom_user', 'password');
      echo 'MySQL OK';
  "
  ```

---

## 📝 Resumen Final

### 18. Estado del Sistema

**Pre-Instalación:**
- [ ] Docker instalado y corriendo
- [ ] Puertos disponibles
- [ ] Recursos suficientes

**Instalación:**
- [ ] Archivos verificados
- [ ] .env configurado
- [ ] Contenedores levantados

**Post-Instalación:**
- [ ] Aplicación accesible
- [ ] Base de datos funcional
- [ ] Sincronización trabajando

**Seguridad:**
- [ ] Contraseñas seguras
- [ ] .env no en Git
- [ ] Puertos protegidos

**Producción:**
- [ ] HTTPS configurado
- [ ] Backup automático
- [ ] Monitoreo habilitado

---

## ✅ ¡Listo para Docker!

Si marcaste TODAS las casillas, tu sistema está **100% listo** para desplegar con Docker.

**Siguiente paso:**
```bash
# Windows
docker-start.bat

# Linux/Mac
./docker-start.sh
```

---

**© 2025 Instituto Tecnológico San Antonio (TESA)**  
**Desarrollado por Axel Palomino y Carlos Montiel**

**Última actualización:** Marzo 2026
