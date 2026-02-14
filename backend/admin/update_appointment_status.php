<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Solo permitir acceso a administradores
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Acceso no autorizado']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Obtener datos
$appointment_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$ids_json = $_POST['ids'] ?? '';
$new_status = $_POST['estado'] ?? '';
$notes = $_POST['notas'] ?? '';

// Validar estado
$allowed_statuses = ['registrada', 'confirmada', 'en_proceso', 'completada', 'cancelada'];
if (!in_array($new_status, $allowed_statuses)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Estado no válido']);
    exit();
}

try {
    $updated = 0;
    
    // Actualización masiva
    if (!empty($ids_json)) {
        $ids = json_decode($ids_json, true);
        
        if (!empty($ids) && is_array($ids)) {
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            
            $query = "UPDATE citas SET estado = ? WHERE id IN ($placeholders)";
            $stmt = $db->prepare($query);
            
            $params = array_merge([$new_status], $ids);
            $stmt->execute($params);
            
            $updated = $stmt->rowCount();
        }
    }
    // Actualización individual
    elseif ($appointment_id > 0) {
        $query = "UPDATE citas SET estado = :estado";
        
        if (!empty($notes)) {
            $query .= ", notas = CONCAT(COALESCE(notas, ''), '\n--- Cambio de estado: " . date('Y-m-d H:i') . " - " . $new_status . " - " . addslashes($notes) . "')";
        }
        
        $query .= " WHERE id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':estado', $new_status);
        $stmt->bindParam(':id', $appointment_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $updated = $stmt->rowCount();
    } else {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'No se especificaron citas para actualizar']);
        exit();
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'updated' => $updated,
        'message' => 'Estado actualizado correctamente'
    ]);
    
} catch(PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Error de base de datos: ' . $e->getMessage()]);
}
?>