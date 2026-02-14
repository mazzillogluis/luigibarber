<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Solo permitir acceso a administradores
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Acceso no autorizado']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Obtener parámetros del calendario
$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-t');

try {
    $query = "SELECT 
                c.id,
                c.cliente_nombre as title,
                CONCAT(c.fecha, 'T', c.hora) as start,
                DATE_ADD(CONCAT(c.fecha, 'T', c.hora), INTERVAL c.duracion MINUTE) as end,
                c.estado,
                c.servicio,
                u.nombre as barbero_nombre,
                c.cliente_telefono
              FROM citas c 
              LEFT JOIN usuarios u ON c.barbero_id = u.id 
              WHERE c.fecha BETWEEN :start_date AND :end_date
              AND c.estado != 'cancelada'
              ORDER BY c.fecha, c.hora";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':start_date', $start);
    $stmt->bindParam(':end_date', $end);
    $stmt->execute();
    
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formatear eventos para FullCalendar
    $formatted_events = [];
    foreach ($events as $event) {
        // Color según estado
        $status_colors = [
            'registrada' => '#6C63FF',
            'confirmada' => '#00D4FF',
            'en_proceso' => '#FF6B8B',
            'completada' => '#00FF9D'
        ];
        
        $color = $status_colors[$event['estado']] ?? '#6C63FF';
        
        // Tooltip/título extendido
        $extendedProps = [
            'estado' => $event['estado'],
            'servicio' => $event['servicio'],
            'barbero_nombre' => $event['barbero_nombre'] ?: 'Sin asignar',
            'telefono' => $event['cliente_telefono']
        ];
        
        $formatted_events[] = [
            'id' => $event['id'],
            'title' => $event['title'] . ' - ' . $event['servicio'],
            'start' => $event['start'],
            'end' => $event['end'],
            'color' => $color,
            'textColor' => '#FFFFFF',
            'extendedProps' => $extendedProps
        ];
    }
    
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($formatted_events, JSON_UNESCAPED_UNICODE);
    
} catch(PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error al cargar eventos: ' . $e->getMessage()]);
}
?>