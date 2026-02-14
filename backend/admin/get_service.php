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

// Obtener ID del servicio
$service_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($service_id <= 0) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'ID de servicio no válido']);
    exit();
}

try {
    $query = "SELECT * FROM servicios WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $service_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($service) {
        // Convertir valores a tipos apropiados
        $service['precio'] = (float)$service['precio'];
        $service['duracion'] = (int)$service['duracion'];
        $service['activo'] = (bool)$service['activo'];
        $service['orden'] = (int)$service['orden'];
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($service, JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Servicio no encontrado']);
    }
} catch(PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>