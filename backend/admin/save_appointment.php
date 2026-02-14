<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Solo permitir acceso a administradores
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../api/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Verificar si es POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage_appointments.php');
    exit();
}

// Obtener y sanitizar datos
$appointment_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$cliente_nombre = trim($_POST['cliente_nombre'] ?? '');
$cliente_email = trim($_POST['cliente_email'] ?? '');
$cliente_telefono = trim($_POST['cliente_telefono'] ?? '');
$servicio = trim($_POST['servicio'] ?? '');
$fecha = $_POST['fecha'] ?? '';
$hora = $_POST['hora'] ?? '';
$barbero_id = !empty($_POST['barbero_id']) ? (int)$_POST['barbero_id'] : null;
$estado = $_POST['estado'] ?? 'registrada';
$duracion = isset($_POST['duracion']) ? (int)$_POST['duracion'] : 30;
$notas = trim($_POST['notas'] ?? '');

// Validaciones
$errors = [];

if (empty($cliente_nombre)) {
    $errors[] = "El nombre del cliente es requerido";
}

if (empty($cliente_email) || !filter_var($cliente_email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Email inválido";
}

if (empty($servicio)) {
    $errors[] = "El servicio es requerido";
}

if (empty($fecha) || !strtotime($fecha)) {
    $errors[] = "Fecha inválida";
}

if (empty($hora)) {
    $errors[] = "La hora es requerida";
}

// Validar horario de trabajo (9:00 - 20:00)
$hora_num = (int)str_replace(':', '', $hora);
if ($hora_num < 900 || $hora_num > 2000) {
    $errors[] = "El horario debe estar entre 9:00 y 20:00";
}

// Validar estados permitidos
$estados_permitidos = ['registrada', 'confirmada', 'en_proceso', 'completada', 'cancelada'];
if (!in_array($estado, $estados_permitidos)) {
    $errors[] = "Estado inválido";
}

// Si hay errores, redirigir con mensajes
if (!empty($errors)) {
    $_SESSION['error_msg'] = implode('<br>', $errors);
    $_SESSION['form_data'] = $_POST;
    header('Location: manage_appointments.php');
    exit();
}

try {
    // Verificar conflicto de horario si se asigna barbero
    if ($barbero_id) {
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
        
        if ($appointment_id > 0) {
            $query .= " AND id != :exclude_id";
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':barbero_id', $barbero_id);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->bindParam(':hora_inicio', $hora);
        
        // Calcular hora de fin
        $hora_fin = date('H:i:s', strtotime("$hora + $duracion minutes"));
        $stmt->bindParam(':hora_fin', $hora_fin);
        
        if ($appointment_id > 0) {
            $stmt->bindParam(':exclude_id', $appointment_id, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['error_msg'] = "El barbero ya tiene una cita en ese horario";
            $_SESSION['form_data'] = $_POST;
            header('Location: manage_appointments.php');
            exit();
        }
    }
    
    if ($appointment_id > 0) {
        // Actualizar cita existente
        $query = "UPDATE citas SET 
                  cliente_nombre = :cliente_nombre,
                  cliente_email = :cliente_email,
                  cliente_telefono = :cliente_telefono,
                  servicio = :servicio,
                  fecha = :fecha,
                  hora = :hora,
                  barbero_id = :barbero_id,
                  estado = :estado,
                  duracion = :duracion,
                  notas = :notas
                  WHERE id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $appointment_id, PDO::PARAM_INT);
        
        $message = "Cita actualizada exitosamente";
    } else {
        // Crear nueva cita
        $query = "INSERT INTO citas 
                  (cliente_nombre, cliente_email, cliente_telefono, servicio, 
                   fecha, hora, barbero_id, estado, duracion, notas) 
                  VALUES 
                  (:cliente_nombre, :cliente_email, :cliente_telefono, :servicio, 
                   :fecha, :hora, :barbero_id, :estado, :duracion, :notas)";
        
        $stmt = $db->prepare($query);
        $message = "Cita creada exitosamente";
    }
    
    // Bind de parámetros
    $stmt->bindParam(':cliente_nombre', $cliente_nombre);
    $stmt->bindParam(':cliente_email', $cliente_email);
    $stmt->bindParam(':cliente_telefono', $cliente_telefono);
    $stmt->bindParam(':servicio', $servicio);
    $stmt->bindParam(':fecha', $fecha);
    $stmt->bindParam(':hora', $hora);
    $stmt->bindParam(':barbero_id', $barbero_id, $barbero_id ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindParam(':estado', $estado);
    $stmt->bindParam(':duracion', $duracion, PDO::PARAM_INT);
    $stmt->bindParam(':notas', $notas);
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = $message;
        
        // Si es nueva cita, obtener el ID
        if ($appointment_id == 0) {
            $appointment_id = $db->lastInsertId();
        }
    } else {
        $_SESSION['error_msg'] = "Error al guardar la cita";
    }
    
} catch(PDOException $e) {
    $_SESSION['error_msg'] = "Error de base de datos: " . $e->getMessage();
}

// Redirigir a la página de citas
header('Location: manage_appointments.php');
exit();
?>