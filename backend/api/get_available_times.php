<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $fecha = $_GET['fecha'] ?? '';
    $duracion = $_GET['duracion'] ?? 30;
    
    if (!$fecha) {
        throw new Exception('Fecha requerida');
    }
    
    // Convertir fecha a día de la semana en español
    $date = new DateTime($fecha);
    $dayOfWeek = $date->format('w'); // 0=domingo, 1=lunes, etc.
    
    $daysMap = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $dia_semana = $daysMap[$dayOfWeek];
    
    // 1. Obtener horarios de trabajo para este día
    $queryHorarios = "SELECT h.barbero_id, h.hora_inicio, h.hora_fin
                      FROM horarios_barberos h
                      WHERE h.dia_semana = :dia_semana
                      ORDER BY h.hora_inicio";
    
    $stmtHorarios = $db->prepare($queryHorarios);
    $stmtHorarios->bindParam(':dia_semana', $dia_semana);
    $stmtHorarios->execute();
    $horarios = $stmtHorarios->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($horarios)) {
        echo json_encode([
            'success' => true,
            'data' => [],
            'message' => 'No hay servicio este día'
        ]);
        exit();
    }
    
    // 2. Obtener citas ya reservadas para esta fecha
    $queryCitas = "SELECT barbero_id, hora, duracion 
                   FROM citas 
                   WHERE fecha = :fecha 
                   AND estado IN ('registrada', 'confirmada')";
    
    $stmtCitas = $db->prepare($queryCitas);
    $stmtCitas->bindParam(':fecha', $fecha);
    $stmtCitas->execute();
    $citas = $stmtCitas->fetchAll(PDO::FETCH_ASSOC);
    
    // 3. Generar todos los posibles slots (cada 30 minutos)
    $allSlots = [];
    
    foreach ($horarios as $horario) {
        $start = new DateTime($horario['hora_inicio']);
        $end = new DateTime($horario['hora_fin']);
        
        // Ajustar para no exceder la hora de cierre
        $endSlot = clone $end;
        $endSlot->modify("-$duracion minutes");
        
        $current = clone $start;
        
        while ($current <= $endSlot) {
            $slotTime = $current->format('H:i');
            
            if (!isset($allSlots[$slotTime])) {
                $allSlots[$slotTime] = [
                    'hora' => $slotTime,
                    'barberos_disponibles' => [],
                    'disponible' => false,
                    'disponibles_count' => 0
                ];
            }
            
            // Verificar si el barbero está disponible en este slot
            $disponible = true;
            
            foreach ($citas as $cita) {
                if ($cita['barbero_id'] == $horario['barbero_id']) {
                    $horaCita = new DateTime($cita['hora']);
                    $finCita = clone $horaCita;
                    $finCita->modify("+{$cita['duracion']} minutes");
                    
                    $finSlot = clone $current;
                    $finSlot->modify("+{$duracion} minutes");
                    
                    // Verificar solapamiento
                    if ($current < $finCita && $finSlot > $horaCita) {
                        $disponible = false;
                        break;
                    }
                }
            }
            
            if ($disponible) {
                $allSlots[$slotTime]['barberos_disponibles'][] = [
                    'id' => $horario['barbero_id']
                ];
            }
            
            $current->modify('+30 minutes');
        }
    }
    
    // Procesar slots finales
    $finalSlots = [];
    foreach ($allSlots as $slot) {
        if (!empty($slot['barberos_disponibles'])) {
            $slot['disponible'] = true;
            $slot['disponibles_count'] = count($slot['barberos_disponibles']);
        }
        $finalSlots[] = $slot;
    }
    
    // Ordenar por hora
    usort($finalSlots, function($a, $b) {
        return strcmp($a['hora'], $b['hora']);
    });
    
    echo json_encode([
        'success' => true,
        'data' => $finalSlots,
        'metadata' => [
            'fecha' => $fecha,
            'dia_semana' => $dia_semana,
            'total_slots' => count($finalSlots),
            'disponibles' => count(array_filter($finalSlots, function($s) {
                return $s['disponible'];
            }))
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'data' => []
    ]);
}
?>