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
    // Verificar si el servicio existe
    $query = "SELECT id FROM servicios WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $service_id, PDO::PARAM_INT);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Servicio no encontrado']);
        exit();
    }
    
    // Verificar si el servicio está siendo usado en citas
    $query = "SELECT COUNT(*) as total FROM citas WHERE servicio = (SELECT nombre FROM servicios WHERE id = :id)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $service_id, PDO::PARAM_INT);
    $stmt->execute();
    $usage = $stmt->fetch()['total'];
    
    if ($usage > 0) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false, 
            'error' => 'No se puede eliminar el servicio porque está siendo utilizado en ' . $usage . ' citas.'
        ]);
        exit();
    }
    
    // Eliminar el servicio
    $query = "DELETE FROM servicios WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $service_id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Servicio eliminado correctamente']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'No se pudo eliminar el servicio']);
    }
    
} catch(PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Error de base de datos: ' . $e->getMessage()]);
}
?>