<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Permitir CORS para desarrollo
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Parámetros requeridos
    $fecha = $_GET['fecha'] ?? null;
    $hora = $_GET['hora'] ?? null;
    $duracion = $_GET['duracion'] ?? 30;
    
    if (!$fecha || !$hora) {
        throw new Exception('Fecha y hora son requeridos');
    }
    
    // Obtener día de la semana en español
    $dias_espanol = [
        'Sunday' => 'Domingo',
        'Monday' => 'Lunes', 
        'Tuesday' => 'Martes',
        'Wednesday' => 'Miércoles',
        'Thursday' => 'Jueves',
        'Friday' => 'Viernes',
        'Saturday' => 'Sábado'
    ];
    
    $fecha_dt = new DateTime($fecha);
    $dia_semana_ingles = $fecha_dt->format('l');
    $dia_semana = $dias_espanol[$dia_semana_ingles];
    
    // Obtener barberos que trabajan en este día y horario
    $query = "SELECT b.*, h.hora_inicio, h.hora_fin
              FROM barberos b
              JOIN horarios h ON b.id = h.barbero_id
              WHERE h.dia_semana = :dia_semana
              AND b.activo = 1
              AND TIME(:hora) >= h.hora_inicio
              AND TIME(:hora) <= ADDTIME(h.hora_fin, SEC_TO_TIME(-:duracion * 60))";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':dia_semana', $dia_semana);
    $stmt->bindParam(':hora', $hora);
    $stmt->bindParam(':duracion', $duracion);
    $stmt->execute();
    
    $barberos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Filtrar barberos que no tienen citas en este horario
    $barberos_disponibles = [];
    
    foreach ($barberos as $barbero) {
        // Verificar si tiene citas en este horario
        $queryCita = "SELECT COUNT(*) as count 
                      FROM citas 
                      WHERE barbero_id = :barbero_id
                      AND fecha = :fecha
                      AND estado IN ('pendiente', 'confirmada')
                      AND (
                          (hora <= :hora AND ADDTIME(hora, SEC_TO_TIME(duracion * 60)) > :hora)
                          OR 
                          (hora < ADDTIME(:hora, SEC_TO_TIME(:duracion * 60)) 
                           AND ADDTIME(hora, SEC_TO_TIME(duracion * 60)) > ADDTIME(:hora, SEC_TO_TIME(:duracion * 60)))
                      )";
        
        $stmtCita = $db->prepare($queryCita);
        $stmtCita->bindParam(':barbero_id', $barbero['id']);
        $stmtCita->bindParam(':fecha', $fecha);
        $stmtCita->bindParam(':hora', $hora);
        $stmtCita->bindParam(':duracion', $duracion);
        $stmtCita->execute();
        
        $result = $stmtCita->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] == 0) {
            $barberos_disponibles[] = $barbero;
        }
    }
    
    // Si no hay barberos disponibles, buscar alternativas cercanas
    if (empty($barberos_disponibles)) {
        $queryAlternativas = "SELECT b.* 
                              FROM barberos b
                              WHERE b.activo = 1
                              AND b.id NOT IN (
                                  SELECT barbero_id 
                                  FROM citas 
                                  WHERE fecha = :fecha 
                                  AND hora = :hora
                                  AND estado IN ('pendiente', 'confirmada')
                              )";
        
        $stmtAlt = $db->prepare($queryAlternativas);
        $stmtAlt->bindParam(':fecha', $fecha);
        $stmtAlt->bindParam(':hora', $hora);
        $stmtAlt->execute();
        
        $barberos_disponibles = $stmtAlt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $barberos_disponibles,
        'metadata' => [
            'fecha' => $fecha,
            'hora' => $hora,
            'dia_semana' => $dia_semana,
            'total' => count($barberos_disponibles)
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'data' => []
    ]);
}
?>