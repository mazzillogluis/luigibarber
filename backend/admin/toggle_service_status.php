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

// Obtener ID del servicio
$service_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($service_id <= 0) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'ID de servicio no válido']);
    exit();
}

try {
    // Obtener estado actual
    $query = "SELECT activo FROM servicios WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $service_id, PDO::PARAM_INT);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Servicio no encontrado']);
        exit();
    }
    
    $current_status = $stmt->fetch()['activo'];
    $new_status = $current_status ? 0 : 1;
    
    // Actualizar estado
    $query = "UPDATE servicios SET activo = :activo WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':activo', $new_status, PDO::PARAM_INT);
    $stmt->bindParam(':id', $service_id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true, 
            'message' => 'Estado actualizado correctamente',
            'new_status' => $new_status
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'No se pudo actualizar el estado']);
    }
    
} catch(PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Error de base de datos: ' . $e->getMessage()]);
}
?>