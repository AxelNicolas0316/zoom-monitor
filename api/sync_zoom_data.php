<?php
/**
 * =============================================================================
 * 🔄 SYNC ZOOM DATA - Script para Cron Job
 * =============================================================================
 * 
 * Este script sincroniza los datos de reuniones de Zoom con la base de datos.
 * Diseñado para ejecutarse periódicamente vía cron (recomendado cada 5-10 minutos).
 * 
 * @author Axel Palomino <apalomino@estud.tesa.edu.ec>
 * @author Carlos Montiel <cmontiel@tesa.edu.ec>
 * @copyright 2025 Instituto Tecnológico San Antonio (TESA)
 * @version 1.0
 * 
 * Uso:
 *   php sync_zoom_data.php
 * 
 * Windows Task Scheduler (cada 5 minutos):
 *   C:\xampp\php\php.exe C:\xampp\htdocs\zoom-monitor\api\sync_zoom_data.php
 * 
 * Linux Cron (cada 5 minutos):
 *   */5 * * * * /usr/bin/php /var/www/html/zoom-monitor/api/sync_zoom_data.php
 * =============================================================================
 */

// Configurar para ejecución CLI
define('CLI_MODE', true);

// Incluir configuración
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/zoom.php';

// Configurar headers para ejecución CLI
if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/plain');
}

echo "===========================================\n";
echo "🔄 TESA Zoom Monitor - Sync Data\n";
echo "===========================================\n";
echo "📅 Fecha: " . date('Y-m-d H:i:s') . "\n";
echo "⏰ Zona Horaria: " . date_default_timezone_get() . "\n";
echo "===========================================\n\n";

// Verificar conexión a base de datos
try {
    $pdo = getDB();
    echo "✅ Conexión a base de datos: EXITOSA\n";
} catch (Exception $e) {
    echo "❌ Error de conexión a BD: " . $e->getMessage() . "\n";
    exit(1);
}

// Verificar credenciales de Zoom
$zoomClientId = ZOOM_CLIENT_ID ?? '';
$zoomClientSecret = ZOOM_CLIENT_SECRET ?? '';

if (empty($zoomClientId) || empty($zoomClientSecret)) {
    echo "❌ Credenciales de Zoom no configuradas\n";
    exit(1);
}

echo "✅ Credenciales de Zoom: CONFIGURADAS\n\n";

// =============================================================================
// OBTENER TOKEN DE ACCESO DE ZOOM
// =============================================================================
function getZoomAccessToken() {
    global $zoomClientId, $zoomClientSecret;
    
    $url = 'https://zoom.us/oauth/token';
    
    $data = [
        'grant_type' => 'account_credentials',
        'account_id' => ZOOM_ACCOUNT_ID ?? ''
    ];
    
    $headers = [
        'Authorization: Basic ' . base64_encode("$zoomClientId:$zoomClientSecret"),
        'Content-Type: application/x-www-form-urlencoded'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        throw new Exception("Error obteniendo token de Zoom: HTTP $httpCode");
    }
    
    $jsonData = json_decode($response, true);
    
    if (!isset($jsonData['access_token'])) {
        throw new Exception("Token de acceso no encontrado en respuesta de Zoom");
    }
    
    return $jsonData['access_token'];
}

// =============================================================================
// OBTENER REUNIONES DE ZOOM
// =============================================================================
function getZoomMeetings($accessToken) {
    $url = 'https://api.zoom.us/v2/meetings?status=all&page_size=300';
    
    $headers = [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        throw new Exception("Error obteniendo reuniones de Zoom: HTTP $httpCode");
    }
    
    return json_decode($response, true);
}

// =============================================================================
// PROCESAR Y GUARDAR REUNIONES
// =============================================================================
try {
    echo "🔄 Obteniendo token de acceso de Zoom...\n";
    $accessToken = getZoomAccessToken();
    echo "✅ Token obtenido exitosamente\n\n";
    
    echo "📋 Obteniendo reuniones de Zoom...\n";
    $meetingsData = getZoomMeetings($accessToken);
    
    if (!isset($meetingsData['meetings'])) {
        throw new Exception("No se encontraron reuniones en la respuesta de Zoom");
    }
    
    $meetings = $meetingsData['meetings'];
    echo "✅ " . count($meetings) . " reuniones encontradas\n\n";
    
    // Contadores
    $totalProcessed = 0;
    $totalInserted = 0;
    $totalUpdated = 0;
    $totalErrors = 0;
    
    echo "🔄 Procesando reuniones...\n";
    echo "-------------------------------------------\n";
    
    foreach ($meetings as $meeting) {
        try {
            $totalProcessed++;
            
            // Extraer datos de la reunión
            $uuid = $meeting['uuid'] ?? '';
            $topic = $meeting['topic'] ?? 'Sin título';
            $hostEmail = $meeting['host_email'] ?? '';
            $startTime = $meeting['start_time'] ?? null;
            $duration = $meeting['duration'] ?? 0;
            $timezone = $meeting['timezone'] ?? 'UTC';
            $status = $meeting['status'] ?? 'waiting';
            $joinUrl = $meeting['join_url'] ?? '';
            
            // Saltar si no hay email del host
            if (empty($hostEmail)) {
                echo "⚠️  Reunión sin email de host (UUID: $uuid)\n";
                continue;
            }
            
            // Determinar estado (active/inactive)
            $isActive = in_array($status, ['active', 'waiting']) ? 1 : 0;
            
            // Convertir fecha a formato MySQL
            $startDateTime = null;
            if ($startTime) {
                $dt = new DateTime($startTime);
                $dt->setTimezone(new DateTimeZone('America/Guayaquil'));
                $startDateTime = $dt->format('Y-m-d H:i:s');
            }
            
            // Verificar si la reunión ya existe
            $stmt = $pdo->prepare("SELECT id FROM zoom_meetings WHERE uuid = ?");
            $stmt->execute([$uuid]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                // Actualizar reunión existente
                $updateStmt = $pdo->prepare("
                    UPDATE zoom_meetings 
                    SET topic = ?, 
                        start_time = ?, 
                        duration = ?, 
                        timezone = ?, 
                        status = ?, 
                        join_url = ?,
                        is_active = ?,
                        updated_at = NOW()
                    WHERE uuid = ?
                ");
                
                $updateStmt->execute([
                    $topic,
                    $startDateTime,
                    $duration,
                    $timezone,
                    $status,
                    $joinUrl,
                    $isActive,
                    $uuid
                ]);
                
                $totalUpdated++;
                echo "✏️  Actualizada: $topic ($hostEmail)\n";
            } else {
                // Insertar nueva reunión
                $insertStmt = $pdo->prepare("
                    INSERT INTO zoom_meetings 
                    (uuid, topic, host_email, start_time, duration, timezone, status, join_url, is_active, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");
                
                $insertStmt->execute([
                    $uuid,
                    $topic,
                    $hostEmail,
                    $startDateTime,
                    $duration,
                    $timezone,
                    $status,
                    $joinUrl,
                    $isActive
                ]);
                
                $totalInserted++;
                echo "✅ Insertada: $topic ($hostEmail)\n";
            }
            
        } catch (Exception $e) {
            $totalErrors++;
            echo "❌ Error procesando reunión: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n===========================================\n";
    echo "📊 RESUMEN DE SINCRONIZACIÓN\n";
    echo "===========================================\n";
    echo "✅ Total procesadas: $totalProcessed\n";
    echo "✅ Nuevas: $totalInserted\n";
    echo "✏️  Actualizadas: $totalUpdated\n";
    echo "❌ Errores: $totalErrors\n";
    echo "===========================================\n";
    echo "🎉 Sincronización completada exitosamente\n";
    echo "===========================================\n";
    
} catch (Exception $e) {
    echo "\n❌ ERROR CRÍTICO: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
