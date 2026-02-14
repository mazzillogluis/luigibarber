<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Permitir acceso desde el frontend
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

// Obtener parámetros
$barbero_id = isset($_GET['barbero_id']) ? (int)$_GET['barbero_id'] : 0;
$fecha = $_GET['fecha'] ?? '';
$hora = $_GET['hora'] ?? '';
$duracion = isset($_GET['duracion']) ? (int)$_GET['duracion'] : 30;
$exclude_id = isset($_GET['exclude_id']) ? (int)$_GET['exclude_id'] : 0;

// Validaciones básicas
if (empty($fecha) || empty($hora)) {
    echo json_encode(['available' => false, 'error' => 'Fecha y hora requeridas']);
    exit();
}

try {
    $available = true;
    
    // Si se especifica barbero, verificar sus citas
    if ($barbero_id > 0) {
        $query = "SELECT id FROM citas 
                  WHERE barbero_id = :barbero_id 
                  AND fecha = :fecha 
                  AND estado != 'cancelada'
                  AND (
                    (:hora_inicio BETWEEN hora AND DATE_ADD(hora, INTERVAL duracion MINUTE))
                    OR 
                    (DATE_ADD(:hora_fin, INTERVAL -1 SECOND) BETWEEN hora AND DATE_ADD(hora, INTERVAL duracion MINUTE))
                    OR
                    (hora BETWEEN :hora_inicio AND DATE_ADD(:hora_fin, INTERVAL -1 SECOND))
                  )";
        
        if ($exclude_id > 0) {
            $query .= " AND id != :exclude_id";
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':barbero_id', $barbero_id);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->bindParam(':hora_inicio', $hora);
        
        // Calcular hora de fin
        $hora_fin = date('H:i:s', strtotime("$hora + $duracion minutes"));
        $stmt->bindParam(':hora_fin', $hora_fin);
        
        if ($exclude_id > 0) {
            $stmt->bindParam(':exclude_id', $exclude_id, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $available = false;
        }
    }
    
    echo json_encode(['available' => $available]);
    
} catch(PDOException $e) {
    echo json_encode(['available' => false, 'error' => $e->getMessage()]);
}
?>