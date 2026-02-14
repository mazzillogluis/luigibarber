<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$input = json_decode(file_get_contents('php://input'), true);

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Validar datos requeridos
    $required = ['cliente_nombre', 'cliente_email', 'servicio_nombre', 'fecha', 'hora'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            throw new Exception("El campo $field es requerido");
        }
    }
    
    // Convertir fecha a día de la semana
    $date = new DateTime($input['fecha']);
    $dayOfWeek = $date->format('w');
    $daysMap = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $dia_semana = $daysMap[$dayOfWeek];
    
    // Buscar un barbero disponible
    $duracion = $input['servicio_duracion'] ?? 30;
    
    // Buscar barbero que trabaje ese día y horario
    $query = "SELECT h.barbero_id 
              FROM horarios_barberos h
              WHERE h.dia_semana = :dia_semana
              AND h.hora_inicio <= :hora
              AND h.hora_fin >= ADDTIME(:hora, SEC_TO_TIME(:duracion * 60))
              AND h.barbero_id NOT IN (
                  SELECT c.barbero_id 
                  FROM citas c
                  WHERE c.fecha = :fecha 
                  AND c.estado IN ('registrada', 'confirmada')
                  AND (
                      (c.hora <= :hora AND ADDTIME(c.hora, SEC_TO_TIME(c.duracion * 60)) > :hora)
                      OR (c.hora < ADDTIME(:hora, SEC_TO_TIME(:duracion * 60)) 
                          AND ADDTIME(c.hora, SEC_TO_TIME(c.duracion * 60)) > ADDTIME(:hora, SEC_TO_TIME(:duracion * 60)))
                  )
              )
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':dia_semana', $dia_semana);
    $stmt->bindParam(':hora', $input['hora']);
    $stmt->bindParam(':duracion', $duracion);
    $stmt->bindParam(':fecha', $input['fecha']);
    $stmt->execute();
    
    $barbero = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$barbero) {
        throw new Exception('No hay barberos disponibles en este horario');
    }
    
    $barbero_id = $barbero['barbero_id'];
    
    // Insertar la cita
    $query = "INSERT INTO citas (
                cliente_nombre, cliente_email, cliente_telefono,
                barbero_id, servicio, fecha, hora, duracion,
                estado, notas, fecha_registro
              ) VALUES (
                :cliente_nombre, :cliente_email, :cliente_telefono,
                :barbero_id, :servicio, :fecha, :hora, :duracion,
                'registrada', :notas, NOW()
              )";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':cliente_nombre', $input['cliente_nombre']);
    $stmt->bindParam(':cliente_email', $input['cliente_email']);
    $stmt->bindParam(':cliente_telefono', $input['cliente_telefono'] ?? '');
    $stmt->bindParam(':barbero_id', $barbero_id);
    $stmt->bindParam(':servicio', $input['servicio_nombre']);
    $stmt->bindParam(':fecha', $input['fecha']);
    $stmt->bindParam(':hora', $input['hora']);
    $stmt->bindParam(':duracion', $duracion);
    $stmt->bindParam(':notas', $input['notas'] ?? '');
    
    if (!$stmt->execute()) {
        throw new Exception('Error al crear la reserva');
    }
    
    $appointmentId = $db->lastInsertId();
    
    // Obtener datos de la cita creada
    $queryCita = "SELECT * FROM citas WHERE id = :id";
    $stmtCita = $db->prepare($queryCita);
    $stmtCita->bindParam(':id', $appointmentId);
    $stmtCita->execute();
    $appointment = $stmtCita->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $appointment,
        'message' => 'Reserva creada exitosamente'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>