# ⏰ CRON JOB SETUP GUIDE

> **Configuración detallada de cron jobs para sincronización automática de datos Zoom**

---

## 📋 Tabla de Contenidos

- [¿Qué es un Cron Job?](#-qué-es-un-cron-job)
- [Frecuencia Recomendada](#-frecuencia-recomendada)
- [Configuración por Plataforma](#-configuración-por-plataforma)
- [Monitoreo y Logs](#-monitoreo-y-logs)
- [Solución de Problemas](#-solución-de-problemas)

---

## 🤔 ¿Qué es un Cron Job?

Un **cron job** es una tarea programada que se ejecuta automáticamente en intervalos específicos. En nuestro caso, sincroniza los datos de reuniones de Zoom con la base de datos del sistema.

### ¿Por qué necesitamos un cron job?

- ✅ **Datos actualizados**: Las reuniones nuevas aparecen automáticamente
- ✅ **Sin intervención manual**: No hay que ejecutar scripts a mano
- ✅ **Consistencia**: Todos ven la misma información actualizada
- ✅ **Eficiencia**: Se ejecuta en segundo plano sin afectar el rendimiento

---

## ⏱️ Frecuencia Recomendada

### Recomendación: **Cada 5 minutos**

```
*/5 * * * *
```

### ¿Por qué 5 minutos?

| Frecuencia | Pros | Contras | Recomendado |
|------------|------|---------|-------------|
| **1 minuto** | Máxima actualización | Muchos recursos, API limits | ❌ No recomendado |
| **5 minutos** | Balance perfecto | Mínimo delay | ✅ **RECOMENDADO** |
| **10 minutos** | Menos recursos | Delay notable | ⚠️ Aceptable |
| **30 minutos** | Mínimos recursos | Datos desactualizados | ❌ No recomendado |
| **1 hora** | Mínimo impacto | Datos muy viejos | ❌ No recomendado |

### Límites de API de Zoom

- **Server-to-Server OAuth**: 100 requests por 24 horas por app
- **Cada sync**: ~2-3 requests (token + meetings)
- **Con 5 min**: ~288 requests/día → **Dentro del límite** ✅

---

## 🔧 Configuración por Plataforma

### Opción 1: cPanel (Hosting Compartido)

#### Paso a Paso:

1. **Ingresar a cPanel**
   ```
   https://tudominio.com/cpanel
   ```

2. **Buscar "Cron Jobs"**
   - Sección: **Advanced**
   - Icono: ⏰ Cron Jobs

3. **Configurar Email (opcional)**
   ```
   Email: tu_email@tesa.edu.ec
   ```
   > Recibirás notificaciones si hay errores

4. **Agregar Nuevo Cron Job**
   - **Common Settings**: `Once per 5 minutes`
   - O manualmente:
     ```
     Minute: */5
     Hour: *
     Day: *
     Month: *
     Weekday: *
     ```

5. **Comando a Ejecutar**
   ```bash
   /usr/bin/php /home/usuario/public_html/zoom-monitor/api/sync_zoom_data.php
   ```

   > ⚠️ **Importante**: Reemplazar `/home/usuario/` con tu ruta real

6. **Click en "Add New Cron Job"** ✅

#### Verificar en cPanel:

```
Current Cron Jobs:
*/5 * * * * /usr/bin/php /home/usuario/public_html/zoom-monitor/api/sync_zoom_data.php
```

---

### Opción 2: Linux VPS/Dedicado (Ubuntu/CentOS)

#### Paso 1: Conectar por SSH

```bash
ssh usuario@tudominio.com
```

#### Paso 2: Verificar ruta de PHP

```bash
which php
# Salida típica: /usr/bin/php

php -v
# Verificar versión 7.4+
```

#### Paso 3: Editar Crontab

```bash
crontab -e
```

#### Paso 4: Agregar Línea de Cron

```bash
# TESA Zoom Monitor - Sync cada 5 minutos
*/5 * * * * /usr/bin/php /var/www/html/zoom-monitor/api/sync_zoom_data.php >> /var/log/zoom_sync.log 2>&1
```

#### Paso 5: Guardar y Salir

- **nano**: `Ctrl + X` → `Y` → `Enter`
- **vim**: `:wq` → `Enter`

#### Paso 6: Verificar Cron Job

```bash
crontab -l
```

#### Paso 7: Crear Archivo de Log (opcional)

```bash
sudo touch /var/log/zoom_sync.log
sudo chmod 644 /var/log/zoom_sync.log
sudo chown www-data:www-data /var/log/zoom_sync.log
```

#### Paso 8: Verificar Servicio Cron

```bash
# Ubuntu/Debian
sudo systemctl status cron
sudo systemctl enable cron

# CentOS/RHEL
sudo systemctl status crond
sudo systemctl enable crond
```

---

### Opción 3: Windows Task Scheduler

#### Método A: Interfaz Gráfica

1. **Abrir Task Scheduler**
   ```
   Win + R → taskschd.msc → Enter
   ```

2. **Crear Tarea Básica**
   - Panel derecho: **"Create Basic Task..."**

3. **Configurar Nombre**
   ```
   Name: TESA Zoom Monitor Sync
   Description: Sincronizar reuniones de Zoom cada 5 minutos
   ```

4. **Configurar Trigger**
   - Select: **Daily**
   - Start: [Fecha y hora actual]
   - Recur every: **1** days

5. **Configurar Repetición**
   - Checkbox: **"Repeat task every"**
   - Select: **5 minutes**
   - For a duration of: **Indefinitely**

6. **Configurar Acción**
   - Select: **Start a program**
   - Program/script: `C:\xampp\php\php.exe`
   - Add arguments: `C:\xampp\htdocs\zoom-monitor\api\sync_zoom_data.php`
   - Start in: `C:\xampp\htdocs\zoom-monitor`

7. **Configurar Condiciones**
   - Uncheck: **"Start the task only if the computer is on AC power"**
   - Uncheck: **"Stop if the computer switches to battery power"**

8. **Configurar Settings**
   - Check: **"Allow task to be run on demand"**
   - Check: **"Run task as soon as possible after a scheduled start is missed"**
   - Check: **"Restart every"** → **1 minute**
   - Attempt to restart up to: **3 times**

9. **Finalizar**
   - Check: **"Open the Properties dialog..."**
   - Click: **Finish**

10. **Configurar Usuario**
    - Tab: **General**
    - Check: **"Run with highest privileges"**
    - Select: **"Run whether user is logged on or not"**

#### Método B: Command Line (SCHTASKS)

```cmd
schtasks /Create /TN "TESA Zoom Sync" /TR "C:\xampp\php\php.exe C:\xampp\htdocs\zoom-monitor\api\sync_zoom_data.php" /SC MINUTE /MO 5 /RU SYSTEM /RL HIGHEST /F
```

#### Verificar Tarea

```cmd
schtasks /Query /TN "TESA Zoom Sync"
```

#### Ejecutar Manualmente (Test)

```cmd
schtasks /Run /TN "TESA Zoom Sync"
```

#### Ver Historial

```
Task Scheduler → Library → TESA Zoom Sync → History Tab
```

---

### Opción 4: Plesk

1. **Ingresar a Plesk**
   ```
   https://tudominio.com:8443
   ```

2. **Ir a Websites & Domains**

3. **Click en "Cron Jobs"**

4. **Add New Cron Job**

5. **Configurar**:
   ```
   Run: php
   Path to PHP: /usr/bin/php
   Arguments: /var/www/vhosts/tudominio.com/httpdocs/zoom-monitor/api/sync_zoom_data.php
   Minute: */5
   Hour: *
   Day: *
   Month: *
   Weekday: *
   ```

6. **Click OK** ✅

---

### Opción 5: DirectAdmin

1. **Ingresar a DirectAdmin**

2. **Ir a "Cron Jobs"**

3. **Add New Cron Job**

4. **Configurar**:
   ```
   Minute: */5
   Hour: *
   Day: *
   Month: *
   Weekday: *
   Command: /usr/bin/php /home/usuario/domains/tudominio.com/public_html/zoom-monitor/api/sync_zoom_data.php
   ```

5. **Click "Add"** ✅

---

## 📊 Monitoreo y Logs

### Agregar Logging al Script

El script `sync_zoom_data.php` ya incluye logging básico. Para mejor monitoreo:

#### Ver Logs en Tiempo Real

```bash
# Linux
tail -f /var/log/zoom_sync.log

# Windows (PowerShell)
Get-Content C:\xampp\htdocs\zoom-monitor\logs\sync.log -Wait -Tail 50
```

### Agregar Logging a Base de Datos

```sql
-- Ver últimos logs de sincronización
SELECT * FROM sync_logs ORDER BY created_at DESC LIMIT 10;

-- Ver estadísticas de sync
SELECT 
    DATE(created_at) as fecha,
    COUNT(*) as total_syncs,
    SUM(total_inserted) as total_nuevas,
    SUM(total_updated) as total_actualizadas,
    SUM(total_errors) as total_errores
FROM sync_logs 
GROUP BY DATE(created_at)
ORDER BY fecha DESC;
```

### Configurar Alertas por Email

#### cPanel:

El email configurado en Cron Jobs recibirá:
- ✅ Output del script (éxitos)
- ❌ Errores (stderr)

#### Linux:

```bash
# Editar crontab
crontab -e

# Agregar email de notificación
MAILTO="tu_email@tesa.edu.ec"

# Cron job con output a email
*/5 * * * * /usr/bin/php /ruta/sync_zoom_data.php
```

---

## 🔧 Solución de Problemas

### Problema: Cron no ejecuta

#### Verificar si el servicio cron está activo

```bash
# Linux
sudo systemctl status cron
# o
sudo systemctl status crond

# Si no está activo:
sudo systemctl start cron
sudo systemctl enable cron
```

#### Verificar permisos del script

```bash
chmod +x /var/www/html/zoom-monitor/api/sync_zoom_data.php
ls -la /var/www/html/zoom-monitor/api/sync_zoom_data.php
```

#### Verificar ruta de PHP

```bash
which php
# Usar la ruta completa en el cron
```

### Problema: Errores de permisos

```bash
# Dueño correcto (Apache/Nginx)
sudo chown -R www-data:www-data /var/www/html/zoom-monitor/

# Permisos correctos
find /var/www/html/zoom-monitor/ -type f -exec chmod 644 {} \;
find /var/www/html/zoom-monitor/ -type d -exec chmod 755 {} \;
```

### Problema: Script no encuentra archivos

```php
// En sync_zoom_data.php, usar rutas absolutas
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/zoom.php';
```

### Problema: Timezone incorrecto

```php
// Al inicio del script
date_default_timezone_set('America/Guayaquil');
```

### Problema: Límite de memoria PHP

```ini
# php.ini
memory_limit = 256M
max_execution_time = 300
```

### Verificar Últimos Errores

```bash
# Logs de cron
grep CRON /var/log/syslog | tail -20

# Logs de PHP
tail -20 /var/log/php_errors.log

# Logs del script
tail -20 /var/log/zoom_sync.log
```

---

## 📝 Comandos Útiles

### Linux

```bash
# Ver cron jobs del usuario actual
crontab -l

# Editar cron jobs
crontab -e

# Ver cron jobs de otro usuario
sudo crontab -u username -l

# Ver logs de cron
grep CRON /var/log/syslog

# Reiniciar servicio cron
sudo systemctl restart cron
```

### Windows

```cmd
# Listar todas las tareas
schtasks /Query /FO TABLE

# Ver tarea específica
schtasks /Query /TN "TESA Zoom Sync" /V

# Ejecutar tarea manualmente
schtasks /Run /TN "TESA Zoom Sync"

# Detener tarea en ejecución
schtasks /End /TN "TESA Zoom Sync"

# Eliminar tarea
schtasks /Delete /TN "TESA Zoom Sync" /F

# Exportar tarea a XML
schtasks /Query /TN "TESA Zoom Sync" /XML > task.xml
```

---

## ✅ Checklist de Verificación

Después de configurar el cron job:

- [ ] Cron job agregado correctamente
- [ ] Ruta de PHP es correcta
- [ ] Ruta del script es absoluta
- [ ] Permisos de archivo son correctos
- [ ] Script ejecuta manualmente sin errores
- [ ] Logs se están generando
- [ ] Base de datos recibe actualizaciones
- [ ] Email de notificaciones configurado (opcional)
- [ ] Servicio cron está activo

---

## 📞 Soporte

**Developers:**
- Axel Palomino <apalomino@estud.tesa.edu.ec>
- Carlos Montiel <cmontiel@tesa.edu.ec>

---

**© 2025 Instituto Tecnológico San Antonio (TESA)**  
**Desarrollado por Axel Palomino y Carlos Montiel**
