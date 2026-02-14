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
    header('Location: manage_users.php');
    exit();
}

// Obtener datos del formulario
$user_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$nombre = trim($_POST['nombre'] ?? '');
$email = trim($_POST['email'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$rol = $_POST['rol'] ?? '';
$especialidad = trim($_POST['especialidad'] ?? '');
$estado = $_POST['estado'] ?? 'activo';
$password = $_POST['password'] ?? '';

// Validaciones básicas
$errors = [];

if (empty($nombre)) {
    $errors[] = "El nombre es requerido";
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Email inválido";
}

if (empty($rol) || !in_array($rol, ['admin', 'barbero', 'cliente'])) {
    $errors[] = "Rol inválido";
}

// Validar email único (excepto para el usuario actual)
if ($user_id > 0) {
    $query = "SELECT id FROM usuarios WHERE email = :email AND id != :id";
} else {
    $query = "SELECT id FROM usuarios WHERE email = :email";
}

$stmt = $db->prepare($query);
$stmt->bindParam(':email', $email);

if ($user_id > 0) {
    $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
}

$stmt->execute();

if ($stmt->rowCount() > 0) {
    $errors[] = "El email ya está registrado";
}

// Si hay errores, redirigir con mensajes
if (!empty($errors)) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    
    if ($user_id > 0) {
        header("Location: manage_users.php?action=edit&id=$user_id");
    } else {
        header("Location: manage_users.php?action=add");
    }
    exit();
}

try {
    if ($user_id > 0) {
        // Actualizar usuario existente
        if (!empty($password)) {
            $query = "UPDATE usuarios SET 
                      nombre = :nombre,
                      email = :email,
                      telefono = :telefono,
                      password = :password,
                      rol = :rol,
                      especialidad = :especialidad,
                      estado = :estado
                      WHERE id = :id";
        } else {
            $query = "UPDATE usuarios SET 
                      nombre = :nombre,
                      email = :email,
                      telefono = :telefono,
                      rol = :rol,
                      especialidad = :especialidad,
                      estado = :estado
                      WHERE id = :id";
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
        
        if (!empty($password)) {
            // En producción, usar password_hash()
            $stmt->bindParam(':password', $password);
        }
        
        $message = "Usuario actualizado exitosamente";
    } else {
        // Crear nuevo usuario (requiere contraseña)
        if (empty($password)) {
            $_SESSION['form_errors'] = ["La contraseña es requerida para nuevos usuarios"];
            $_SESSION['form_data'] = $_POST;
            header("Location: manage_users.php?action=add");
            exit();
        }
        
        $query = "INSERT INTO usuarios 
                  (nombre, email, telefono, password, rol, especialidad, estado) 
                  VALUES 
                  (:nombre, :email, :telefono, :password, :rol, :especialidad, :estado)";
        
        $stmt = $db->prepare($query);
        $message = "Usuario creado exitosamente";
    }
    
    // Bind de parámetros comunes
    $stmt->bindParam(':nombre', $nombre);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':telefono', $telefono);
    $stmt->bindParam(':rol', $rol);
    $stmt->bindParam(':especialidad', $especialidad);
    $stmt->bindParam(':estado', $estado);
    
    if ($user_id == 0 || !empty($password)) {
        // En producción usar: password_hash($password, PASSWORD_DEFAULT)
        $stmt->bindParam(':password', $password);
    }
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = $message;
        
        // Si es nuevo usuario, obtener el ID
        if ($user_id == 0) {
            $user_id = $db->lastInsertId();
        }
        
        // Redirigir a la página de usuarios
        header("Location: manage_users.php");
        exit();
    } else {
        $_SESSION['error_msg'] = "Error al guardar el usuario";
        header("Location: manage_users.php");
        exit();
    }
    
} catch(PDOException $e) {
    $_SESSION['error_msg'] = "Error de base de datos: " . $e->getMessage();
    header("Location: manage_users.php");
    exit();
}
?>