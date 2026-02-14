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

// Obtener ID de la cita
$appointment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($appointment_id <= 0) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'ID de cita no válido']);
    exit();
}

try {
    // Verificar si la cita existe
    $query = "SELECT id FROM citas WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $appointment_id, PDO::PARAM_INT);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Cita no encontrada']);
        exit();
    }
    
    // Eliminar la cita
    $query = "DELETE FROM citas WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $appointment_id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Cita eliminada correctamente']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'No se pudo eliminar la cita']);
    }
    
} catch(PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Error de base de datos: ' . $e->getMessage()]);
}
?>