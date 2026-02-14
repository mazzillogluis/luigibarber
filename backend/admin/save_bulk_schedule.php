<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../api/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage_schedules.php');
    exit();
}

// Validar datos
$barbero_ids = $_POST['barbero_ids'] ?? [];
$dias_semana = $_POST['dias_semana'] ?? [];
$hora_inicio = $_POST['hora_inicio'] ?? '';
$hora_fin = $_POST['hora_fin'] ?? '';

if (empty($barbero_ids) || empty($dias_semana) || empty($hora_inicio) || empty($hora_fin)) {
    $_SESSION['error_msg'] = "Todos los campos son requeridos";
    header('Location: manage_schedules.php');
    exit();
}

if ($hora_inicio >= $hora_fin) {
    $_SESSION['error_msg'] = "La hora de fin debe ser mayor que la hora de inicio";
    header('Location: manage_schedules.php');
    exit();
}

try {
    $db->beginTransaction();
    
    $inserted = 0;
    $skipped = 0;
    
    foreach ($barbero_ids as $barbero_id) {
        $barbero_id = (int)$barbero_id;
        
        foreach ($dias_semana as $dia_semana) {
            // Verificar si ya existe
            $check_query = "SELECT id FROM horarios_barberos WHERE barbero_id = :barbero_id AND dia_semana = :dia_semana";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(':barbero_id', $barbero_id);
            $check_stmt->bindParam(':dia_semana', $dia_semana);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() == 0) {
                // Insertar nuevo horario
                $insert_query = "INSERT INTO horarios_barberos (barbero_id, dia_semana, hora_inicio, hora_fin) 
                                VALUES (:barbero_id, :dia_semana, :hora_inicio, :hora_fin)";
                
                $insert_stmt = $db->prepare($insert_query);
                $insert_stmt->bindParam(':barbero_id', $barbero_id);
                $insert_stmt->bindParam(':dia_semana', $dia_semana);
                $insert_stmt->bindParam(':hora_inicio', $hora_inicio);
                $insert_stmt->bindParam(':hora_fin', $hora_fin);
                
                if ($insert_stmt->execute()) {
                    $inserted++;
                }
            } else {
                $skipped++;
            }
        }
    }
    
    $db->commit();
    
    $message = "";
    if ($inserted > 0) {
        $message .= "Se asignaron $inserted horarios exitosamente. ";
    }
    if ($skipped > 0) {
        $message .= "Se omitieron $skipped horarios que ya existían.";
    }
    
    $_SESSION['success_msg'] = trim($message);
    
} catch(PDOException $e) {
    $db->rollBack();
    $_SESSION['error_msg'] = "Error de base de datos: " . $e->getMessage();
}

header('Location: manage_schedules.php');
exit();
?>