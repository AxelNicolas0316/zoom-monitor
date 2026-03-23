<?php
// debug_specific_meeting.php - Herramienta para debuggear UNA reunión específica
require_once __DIR__ . '/includes/zoom_api.php';

$meetingId = $_GET['meeting_id'] ?? '';
$userId = $_GET['user_id'] ?? '';

if (!$meetingId) {
    die('<h1>❌ Falta meeting_id</h1><p>Uso: debug_specific_meeting.php?meeting_id=93128743330&user_id=ID_DEL_PROFESOR</p>');
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Reunión <?= htmlspecialchars($meetingId) ?></title>
    <style>
        body { font-family: monospace; background: #1e1e1e; color: #d4d4d4; padding: 2rem; }
        h1 { color: #569cd6; }
        h2 { color: #4ec9b0; margin-top: 2rem; }
        .success { color: #6a9955; }
        .error { color: #f44747; }
        .warning { color: #dcdcaa; }
        pre { background: #252526; padding: 1rem; overflow-x: auto; border-radius: 4px; }
        table { border-collapse: collapse; width: 100%; margin: 1rem 0; }
        th, td { border: 1px solid #3e3e42; padding: 0.5rem; text-align: left; }
        th { background: #2d2d30; color: #569cd6; }
    </style>
</head>
<body>
    <h1>🔍 Debug Reunión: <?= htmlspecialchars($meetingId) ?></h1>
    
    <?php
    // 1. Obtener reuniones pasadas del usuario
    if ($userId) {
        echo "<h2>1️⃣ Report API (Meetings del Usuario)</h2>";
        $pastMeetings = getPastMeetings($userId, date('Y-m-d', strtotime('-180 days')), date('Y-m-d'));
        
        $foundMeeting = null;
        if (isset($pastMeetings['meetings']) && is_array($pastMeetings['meetings'])) {
            foreach ($pastMeetings['meetings'] as $m) {
                if ((string)($m['id'] ?? '') === (string)$meetingId) {
                    $foundMeeting = $m;
                    break;
                }
            }
        }
        
        if ($foundMeeting) {
            echo "<p class='success'>✅ Reunión encontrada en Report API</p>";
            echo "<pre>" . json_encode($foundMeeting, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
            
            echo "<h3>📊 Datos Extraídos:</h3>";
            echo "<table>";
            echo "<tr><th>Campo</th><th>Valor</th></tr>";
            echo "<tr><td>ID</td><td>" . htmlspecialchars($foundMeeting['id'] ?? 'N/A') . "</td></tr>";
            echo "<tr><td>Tema</td><td>" . htmlspecialchars($foundMeeting['topic'] ?? 'N/A') . "</td></tr>";
            echo "<tr><td>Inicio</td><td>" . htmlspecialchars($foundMeeting['start_time'] ?? 'N/A') . "</td></tr>";
            echo "<tr><td>Fin</td><td>" . htmlspecialchars($foundMeeting['end_time'] ?? 'N/A') . "</td></tr>";
            echo "<tr><td>Duración (min)</td><td>" . htmlspecialchars($foundMeeting['duration'] ?? 'N/A') . "</td></tr>";
            echo "<tr><td>Participantes</td><td>" . htmlspecialchars($foundMeeting['participants_count'] ?? '0') . "</td></tr>";
            echo "<tr><td>UUID</td><td>" . htmlspecialchars($foundMeeting['uuid'] ?? 'N/A') . "</td></tr>";
            echo "</table>";
            
            // Calcular duración real
            $startTS = strtotime($foundMeeting['start_time'] ?? '');
            $endTS = strtotime($foundMeeting['end_time'] ?? '');
            if ($startTS && $endTS) {
                $durationSeconds = $endTS - $startTS;
                $h = floor($durationSeconds / 3600);
                $i = floor(($durationSeconds % 3600) / 60);
                $s = $durationSeconds % 60;
                echo "<p class='success'><strong>Duración Calculada:</strong> " . sprintf('%02d:%02d:%02d', $h, $i, $s) . "</p>";
            }
        } else {
            echo "<p class='error'>❌ Reunión NO encontrada en Report API</p>";
            echo "<p class='warning'>Total reuniones encontradas: " . count($pastMeetings['meetings'] ?? []) . "</p>";
        }
        
        // 2. Obtener grabaciones
        echo "<h2>2️⃣ Grabaciones del Usuario</h2>";
        $recordings = getZoomRecordings($userId, date('Y-m-d', strtotime('-180 days')), date('Y-m-d'));
        
        $foundRecording = null;
        if (isset($recordings['meetings']) && is_array($recordings['meetings'])) {
            foreach ($recordings['meetings'] as $rm) {
                if ((string)($rm['id'] ?? '') === (string)$meetingId) {
                    $foundRecording = $rm;
                    break;
                }
            }
        }
        
        if ($foundRecording) {
            echo "<p class='success'>✅ Grabación encontrada</p>";
            echo "<pre>" . json_encode($foundRecording, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
        } else {
            echo "<p class='warning'>⚠️ Grabación NO encontrada por ID</p>";
            
            // Buscar por UUID
            if ($foundMeeting && isset($foundMeeting['uuid'])) {
                foreach ($recordings['meetings'] ?? [] as $rm) {
                    if ((string)($rm['uuid'] ?? '') === (string)($foundMeeting['uuid'] ?? '')) {
                        echo "<p class='success'>✅ Grabación encontrada por UUID</p>";
                        $foundRecording = $rm;
                        echo "<pre>" . json_encode($rm, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
                        break;
                    }
                }
            }
            
            if (!$foundRecording) {
                echo "<p class='warning'>Total grabaciones: " . count($recordings['meetings'] ?? []) . "</p>";
                echo "<h3>Últimas 5 grabaciones:</h3>";
                echo "<table>";
                echo "<tr><th>ID</th><th>Tema</th><th>Fecha</th><th>UUID</th></tr>";
                foreach (array_slice($recordings['meetings'] ?? [], 0, 5) as $rm) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($rm['id'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($rm['topic'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($rm['start_time'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($rm['uuid'] ?? 'N/A') . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        }
        
        // 3. Obtener participantes
        echo "<h2>3️⃣ Participantes</h2>";
        if ($foundMeeting && isset($foundMeeting['uuid'])) {
            $uuid = $foundMeeting['uuid'];
            $needsDouble = (strpos($uuid, '/') !== false || strpos($uuid, '+') !== false);
            $encoded = $needsDouble ? urlencode(urlencode($uuid)) : urlencode($uuid);
            
            $token = getZoomToken();
            if (!is_array($token)) {
                // Intento 1: Past Meetings
                $pUrl = "https://api.zoom.us/v2/past_meetings/$encoded";
                $pRes = zoomGet($pUrl, $token);
                echo "<h3>Intento 1: Past Meeting Instance</h3>";
                if ($pRes['http_code'] === 200) {
                    $pData = json_decode($pRes['response'], true);
                    echo "<p class='success'>✅ HTTP 200 - participants_count: " . ($pData['participants_count'] ?? 'N/A') . "</p>";
                    echo "<pre>" . json_encode($pData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
                } else {
                    echo "<p class='error'>❌ HTTP " . $pRes['http_code'] . "</p>";
                    echo "<pre>" . htmlspecialchars($pRes['response']) . "</pre>";
                }
                
                // Intento 2: Report API Participants
                $pUrl2 = "https://api.zoom.us/v2/report/meetings/$encoded/participants?page_size=300";
                $pRes2 = zoomGet($pUrl2, $token);
                echo "<h3>Intento 2: Report API Participants</h3>";
                if ($pRes2['http_code'] === 200) {
                    $pData2 = json_decode($pRes2['response'], true);
                    echo "<p class='success'>✅ HTTP 200 - Total participantes: " . count($pData2['participants'] ?? []) . "</p>";
                    echo "<pre>" . json_encode($pData2, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
                } else {
                    echo "<p class='error'>❌ HTTP " . $pRes2['http_code'] . "</p>";
                }
            }
        }
    } else {
        echo "<p class='warning'>⚠️ Proporciona user_id para obtener datos completos</p>";
        echo "<p>Ejemplo: <code>debug_specific_meeting.php?meeting_id=<?= htmlspecialchars($meetingId) ?>&user_id=ID_DEL_PROFESOR</code></p>";
    }
    ?>
    
    <hr style="margin: 3rem 0; border-color: #3e3e42;">
    <p style="color: #808080;">Debug tool - Zoom Monitor TESA</p>
</body>
</html>
