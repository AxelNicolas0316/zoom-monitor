<?php
/**
 * =============================================================================
 * SYNC ZOOM DATA - Script para Cron Job
 * =============================================================================
 * 
 * Este script sincroniza los datos de reuniones de Zoom con la base de datos.
 * Diseñado para ejecutarse periodicamente via cron (recomendado cada 5-10 minutos).
 * 
 * @author Axel Palomino <apalomino@estud.tesa.edu.ec>
 * @author Carlos Montiel <cmontiel@tesa.edu.ec>
 * @copyright 2025 Instituto Tecnológico San Antonio (TESA)
 * @version 2.0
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

// Configurar para ejecucion CLI
define('CLI_MODE', true);

// Incluir configuracion PRINCIPAL (carga .env y credenciales)
require_once __DIR__ . '/../config/config.php';

// Incluir clase Database
require_once __DIR__ . '/../config/database.php';

// Configurar headers para ejecucion CLI
if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/plain');
}

echo "===========================================\n";
echo "TESA Zoom Monitor - Sync Data\n";
echo "===========================================\n";
echo "Fecha: " . date('Y-m-d H:i:s') . "\n";
echo "Zona Horaria: " . date_default_timezone_get() . "\n";
echo "===========================================\n\n";

// Funcion para obtener conexion a BD
function getDB() {
    static $pdo = null;
    
    if ($pdo !== null) {
        return $pdo;
    }
    
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        return $pdo;
    } catch (PDOException $e) {
        throw new Exception("Error de conexion: " . $e->getMessage());
    }
}

// Verificar conexion a base de datos
try {
    $pdo = getDB();
    echo "OK Conexion a base de datos: EXITOSA\n";
    echo "   Host: " . DB_HOST . ":" . DB_PORT . "\n";
    echo "   Database: " . DB_NAME . "\n";
} catch (Exception $e) {
    echo "ERROR Error de conexion a BD: " . $e->getMessage() . "\n";
    exit(1);
}

// Verificar credenciales de Zoom
if (empty(ZOOM_CLIENT_ID) || empty(ZOOM_CLIENT_SECRET) || empty(ZOOM_ACCOUNT_ID)) {
    echo "ERROR Credenciales de Zoom no configuradas\n";
    echo "   Verifica el archivo .env\n";
    exit(1);
}

echo "OK Credenciales de Zoom: CONFIGURADAS\n";
echo "   Account ID: " . substr(ZOOM_ACCOUNT_ID, 0, 10) . "...\n";
echo "   Client ID: " . substr(ZOOM_CLIENT_ID, 0, 10) . "...\n";
echo "\n";

// =============================================================================
// OBTENER TOKEN DE ACCESO DE ZOOM
// =============================================================================
function getZoomAccessToken() {
    $url = 'https://zoom.us/oauth/token';
    
    $data = [
        'grant_type' => 'account_credentials',
        'account_id' => ZOOM_ACCOUNT_ID
    ];
    
    $headers = [
        'Authorization: Basic ' . base64_encode(ZOOM_CLIENT_ID . ':' . ZOOM_CLIENT_SECRET),
        'Content-Type: application/x-www-form-urlencoded'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        throw new Exception("Error obteniendo token de Zoom: HTTP $httpCode - " . substr($response, 0, 200));
    }
    
    if ($curlError) {
        throw new Exception("Error cURL: $curlError");
    }
    
    $jsonData = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Error decodificando JSON: " . json_last_error_msg());
    }
    
    if (!isset($jsonData['access_token'])) {
        throw new Exception("Token de acceso no encontrado en respuesta de Zoom");
    }
    
    return $jsonData['access_token'];
}

// =============================================================================
// OBTENER USUARIOS DE ZOOM
// =============================================================================
function getZoomUsers($accessToken) {
    $allUsers = [];
    $url = 'https://api.zoom.us/v2/users?page_size=300';
    
    $headers = [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ];
    
    do {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("Error obteniendo usuarios: HTTP $httpCode");
        }
        
        $data = json_decode($response, true);
        
        if (isset($data['users']) && is_array($data['users'])) {
            $allUsers = array_merge($allUsers, $data['users']);
        }
        
        $url = $data['next_page_token'] ?? '';
        if ($url) {
            $url = 'https://api.zoom.us/v2/users?page_size=300&next_page_token=' . $url;
        }
        
    } while ($url);
    
    return $allUsers;
}

// =============================================================================
// OBTENER REUNIONES DE UN USUARIO
// =============================================================================
function getUserMeetings($accessToken, $userId) {
    $allMeetings = [];
    $url = "https://api.zoom.us/v2/users/$userId/meetings?page_size=300";
    
    $headers = [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ];
    
    do {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            // Si es 404, el usuario no tiene reuniones
            if ($httpCode === 404) {
                return [];
            }
            throw new Exception("Error obteniendo reuniones: HTTP $httpCode");
        }
        
        $data = json_decode($response, true);
        
        if (isset($data['meetings']) && is_array($data['meetings'])) {
            $allMeetings = array_merge($allMeetings, $data['meetings']);
        }
        
        $nextPageToken = $data['next_page_token'] ?? '';
        $url = $nextPageToken ? "https://api.zoom.us/v2/users/$userId/meetings?page_size=300&next_page_token=$nextPageToken" : '';
        
    } while ($url);
    
    return $allMeetings;
}

// =============================================================================
// PROCESAR Y GUARDAR REUNIONES
// =============================================================================
try {
    echo "Obteniendo token de acceso de Zoom...\n";
    $accessToken = getZoomAccessToken();
    echo "OK Token obtenido exitosamente\n\n";
    
    echo "Obteniendo lista de usuarios de Zoom...\n";
    $users = getZoomUsers($accessToken);
    echo "OK " . count($users) . " usuarios encontrados\n\n";
    
    // Contadores
    $totalProcessed = 0;
    $totalInserted = 0;
    $totalUpdated = 0;
    $totalErrors = 0;
    $totalMeetings = 0;
    
    echo "Procesando reuniones por usuario...\n";
    echo "-------------------------------------------\n";
    
    foreach ($users as $user) {
        $userId = $user['id'] ?? '';
        $userEmail = $user['email'] ?? '';
        $userName = $user['first_name'] . ' ' . $user['last_name'];
        
        if (empty($userId)) {
            continue;
        }
        
        try {
            echo "\nUsuario: $userName ($userEmail)\n";
            
            // Obtener reuniones del usuario
            $meetings = getUserMeetings($accessToken, $userId);
            echo "   " . count($meetings) . " reuniones encontradas\n";
            
            if (empty($meetings)) {
                continue;
            }
            
            foreach ($meetings as $meeting) {
                try {
                    $totalProcessed++;
                    
                    // Extraer datos de la reunion
                    $uuid = $meeting['uuid'] ?? '';
                    $topic = $meeting['topic'] ?? 'Sin titulo';
                    $hostEmail = $meeting['host_email'] ?? $userEmail;
                    $startTime = $meeting['start_time'] ?? null;
                    $duration = $meeting['duration'] ?? 0;
                    $timezone = $meeting['timezone'] ?? 'UTC';
                    $status = $meeting['status'] ?? 'waiting';
                    $joinUrl = $meeting['join_url'] ?? '';
                    
                    // Saltar si no hay UUID
                    if (empty($uuid)) {
                        echo "   ADVERTENCIA: Reunion sin UUID\n";
                        continue;
                    }
                    
                    // Determinar estado (active/inactive)
                    $isActive = in_array($status, ['active', 'waiting']) ? 1 : 0;
                    
                    // Convertir fecha a formato MySQL (America/Guayaquil)
                    $startDateTime = null;
                    if ($startTime) {
                        try {
                            $dt = new DateTime($startTime);
                            $dt->setTimezone(new DateTimeZone('America/Guayaquil'));
                            $startDateTime = $dt->format('Y-m-d H:i:s');
                        } catch (Exception $e) {
                            $startDateTime = null;
                        }
                    }
                    
                    // Verificar si la reunion ya existe
                    $stmt = $pdo->prepare("SELECT id FROM zoom_meetings WHERE uuid = ?");
                    $stmt->execute([$uuid]);
                    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($existing) {
                        // Actualizar reunion existente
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
                    } else {
                        // Insertar nueva reunion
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
                    }
                    
                    $totalMeetings++;
                    
                } catch (Exception $e) {
                    $totalErrors++;
                    echo "   ERROR procesando reunion: " . $e->getMessage() . "\n";
                }
            }
            
        } catch (Exception $e) {
            echo "   ERROR con usuario $userId: " . $e->getMessage() . "\n";
            $totalErrors++;
        }
    }
    
    echo "\n===========================================\n";
    echo "RESUMEN DE SINCRONIZACION\n";
    echo "===========================================\n";
    echo "Total procesadas: $totalProcessed\n";
    echo "Nuevas: $totalInserted\n";
    echo "Actualizadas: $totalUpdated\n";
    echo "Errores: $totalErrors\n";
    echo "===========================================\n";
    
    if ($totalErrors > 0) {
        echo "Sincronizacion completada con errores\n";
    } else {
        echo "Sincronizacion completada exitosamente\n";
    }
    
    echo "===========================================\n";
    
} catch (Exception $e) {
    echo "\nERROR CRITICO: " . $e->getMessage() . "\n";
    echo "   Trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}

exit(0);
