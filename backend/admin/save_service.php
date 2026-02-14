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
    header('Location: manage_services.php');
    exit();
}

// Obtener y sanitizar datos
$service_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$nombre = trim($_POST['nombre'] ?? '');
$categoria = trim($_POST['categoria'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$precio = isset($_POST['precio']) ? (float)$_POST['precio'] : 0;
$duracion = isset($_POST['duracion']) ? (int)$_POST['duracion'] : 30;
$activo = isset($_POST['activo']) ? (int)$_POST['activo'] : 1;
$orden = isset($_POST['orden']) ? (int)$_POST['orden'] : 1;
$caracteristicas = trim($_POST['caracteristicas'] ?? '');

// Validaciones
$errors = [];

if (empty($nombre)) {
    $errors[] = "El nombre del servicio es requerido";
}

if (empty($categoria)) {
    $errors[] = "La categoría es requerida";
}

if ($precio <= 0) {
    $errors[] = "El precio debe ser mayor a 0";
}

if ($duracion < 15 || $duracion > 180) {
    $errors[] = "La duración debe estar entre 15 y 180 minutos";
}

if (!in_array($activo, [0, 1])) {
    $errors[] = "Estado inválido";
}

// Si hay errores, redirigir con mensajes
if (!empty($errors)) {
    $_SESSION['error_msg'] = implode('<br>', $errors);
    $_SESSION['form_data'] = $_POST;
    header('Location: manage_services.php');
    exit();
}

try {
    // Verificar si ya existe un servicio con el mismo nombre (excepto el actual)
    $query = "SELECT id FROM servicios WHERE nombre = :nombre";
    
    if ($service_id > 0) {
        $query .= " AND id != :exclude_id";
    }
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':nombre', $nombre);
    
    if ($service_id > 0) {
        $stmt->bindParam(':exclude_id', $service_id, PDO::PARAM_INT);
    }
    
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['error_msg'] = "Ya existe un servicio con ese nombre";
        $_SESSION['form_data'] = $_POST;
        header('Location: manage_services.php');
        exit();
    }
    
    if ($service_id > 0) {
        // Actualizar servicio existente
        $query = "UPDATE servicios SET 
                  nombre = :nombre,
                  categoria = :categoria,
                  descripcion = :descripcion,
                  precio = :precio,
                  duracion = :duracion,
                  activo = :activo,
                  orden = :orden,
                  caracteristicas = :caracteristicas
                  WHERE id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $service_id, PDO::PARAM_INT);
        
        $message = "Servicio actualizado exitosamente";
    } else {
        // Crear nuevo servicio
        $query = "INSERT INTO servicios 
                  (nombre, categoria, descripcion, precio, duracion, activo, orden, caracteristicas) 
                  VALUES 
                  (:nombre, :categoria, :descripcion, :precio, :duracion, :activo, :orden, :caracteristicas)";
        
        $stmt = $db->prepare($query);
        $message = "Servicio creado exitosamente";
    }
    
    // Bind de parámetros
    $stmt->bindParam(':nombre', $nombre);
    $stmt->bindParam(':categoria', $categoria);
    $stmt->bindParam(':descripcion', $descripcion);
    $stmt->bindParam(':precio', $precio);
    $stmt->bindParam(':duracion', $duracion);
    $stmt->bindParam(':activo', $activo, PDO::PARAM_INT);
    $stmt->bindParam(':orden', $orden, PDO::PARAM_INT);
    $stmt->bindParam(':caracteristicas', $caracteristicas);
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = $message;
        
        // Si es nuevo servicio, obtener el ID
        if ($service_id == 0) {
            $service_id = $db->lastInsertId();
        }
    } else {
        $_SESSION['error_msg'] = "Error al guardar el servicio";
    }
    
} catch(PDOException $e) {
    $_SESSION['error_msg'] = "Error de base de datos: " . $e->getMessage();
}

// Redirigir a la página de servicios
header('Location: manage_services.php');
exit();
?>