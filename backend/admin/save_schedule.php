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

// Validar y sanitizar datos
$barbero_id = (int)($_POST['barbero_id'] ?? 0);
$dia_semana = $_POST['dia_semana'] ?? '';
$hora_inicio = $_POST['hora_inicio'] ?? '';
$hora_fin = $_POST['hora_fin'] ?? '';

// Validaciones
$dias_validos = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

$errors = [];

if ($barbero_id <= 0) {
    $errors[] = "Selecciona un barbero válido";
}

if (!in_array($dia_semana, $dias_validos)) {
    $errors[] = "Día de la semana inválido";
}

if (empty($hora_inicio) || empty($hora_fin)) {
    $errors[] = "Horario inválido";
}

if ($hora_inicio >= $hora_fin) {
    $errors[] = "La hora de fin debe ser mayor que la hora de inicio";
}

// Si hay errores
if (!empty($errors)) {
    $_SESSION['error_msg'] = implode('<br>', $errors);
    header('Location: manage_schedules.php');
    exit();
}

try {
    // Verificar si ya existe un horario para este barbero en este día
    $query = "SELECT id FROM horarios_barberos WHERE barbero_id = :barbero_id AND dia_semana = :dia_semana";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':barbero_id', $barbero_id);
    $stmt->bindParam(':dia_semana', $dia_semana);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['error_msg'] = "Ya existe un horario para este barbero en el día seleccionado";
        header('Location: manage_schedules.php');
        exit();
    }
    
    // Insertar nuevo horario
    $query = "INSERT INTO horarios_barberos (barbero_id, dia_semana, hora_inicio, hora_fin) 
              VALUES (:barbero_id, :dia_semana, :hora_inicio, :hora_fin)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':barbero_id', $barbero_id);
    $stmt->bindParam(':dia_semana', $dia_semana);
    $stmt->bindParam(':hora_inicio', $hora_inicio);
    $stmt->bindParam(':hora_fin', $hora_fin);
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Horario asignado exitosamente";
    } else {
        $_SESSION['error_msg'] = "Error al asignar horario";
    }
    
} catch(PDOException $e) {
    $_SESSION['error_msg'] = "Error de base de datos: " . $e->getMessage();
}

header('Location: manage_schedules.php');
exit();
?>