<?php
session_start();
require_once __DIR__ . '/../config/database.php';

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

// Obtener parámetros
$barbero_id = isset($_GET['barbero_id']) ? (int)$_GET['barbero_id'] : 0;
$fecha = $_GET['fecha'] ?? date('Y-m-d');

// Validar fecha
if (empty($fecha) || !strtotime($fecha)) {
    echo json_encode(['times' => [], 'error' => 'Fecha inválida']);
    exit();
}

// Verificar si es día laborable (Lunes a Sábado)
$day_of_week = date('N', strtotime($fecha));
if ($day_of_week == 7) { // Domingo
    echo json_encode(['times' => [], 'message' => 'Cerrado los domingos']);
    exit();
}

try {
    // Horario por defecto (9:00 - 20:00)
    $default_start = '09:00:00';
    $default_end = '20:00:00';
    
    // Si hay barbero específico, obtener su horario
    if ($barbero_id > 0) {
        $query = "SELECT hora_inicio, hora_fin 
                  FROM horarios_barberos 
                  WHERE barbero_id = :barbero_id 
                  AND dia_semana = :dia_semana";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':barbero_id', $barbero_id);
        
        $dias_semana = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
        $dia_semana = $dias_semana[$day_of_week];
        $stmt->bindParam(':dia_semana', $dia_semana);
        
        $stmt->execute();
        
        if ($schedule = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $default_start = $schedule['hora_inicio'];
            $default_end = $schedule['hora_fin'];
        }
    }
    
    // Obtener citas existentes para ese día/barbero
    $query = "SELECT hora, duracion 
              FROM citas 
              WHERE fecha = :fecha 
              AND estado != 'cancelada'";
    
    if ($barbero_id > 0) {
        $query .= " AND (barbero_id = :barbero_id OR barbero_id IS NULL)";
    }
    
    $query .= " ORDER BY hora";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':fecha', $fecha);
    
    if ($barbero_id > 0) {
        $stmt->bindParam(':barbero_id', $barbero_id);
    }
    
    $stmt->execute();
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generar horarios disponibles (cada 30 minutos)
    $available_times = [];
    $current_time = strtotime($default_start);
    $end_time = strtotime($default_end);
    
    while ($current_time < $end_time) {
        $time_slot = date('H:i', $current_time);
        $available = true;
        
        // Verificar si el horario está ocupado
        foreach ($appointments as $appointment) {
            $appointment_start = strtotime($appointment['hora']);
            $appointment_end = strtotime($appointment['hora']) + ($appointment['duracion'] * 60);
            $slot_start = $current_time;
            $slot_end = $current_time + (30 * 60); // 30 minutos por slot
            
            if (($slot_start >= $appointment_start && $slot_start < $appointment_end) ||
                ($slot_end > $appointment_start && $slot_end <= $appointment_end) ||
                ($slot_start <= $appointment_start && $slot_end >= $appointment_end)) {
                $available = false;
                break;
            }
        }
        
        if ($available) {
            $available_times[] = $time_slot;
        }
        
        $current_time += 1800; // 30 minutos en segundos
    }
    
    echo json_encode(['times' => $available_times, 'date' => $fecha]);
    
} catch(PDOException $e) {
    echo json_encode(['times' => [], 'error' => $e->getMessage()]);
}
?>