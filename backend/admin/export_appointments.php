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

// Obtener parámetros de filtrado
$date_filter = $_GET['date'] ?? '';
$status_filter = $_GET['status'] ?? '';
$barbero_filter = $_GET['barbero'] ?? '';
$search_query = $_GET['search'] ?? '';

// Construir consulta
$query = "SELECT 
            c.id,
            c.cliente_nombre as 'Cliente',
            c.cliente_email as 'Email',
            c.cliente_telefono as 'Teléfono',
            c.servicio as 'Servicio',
            c.fecha as 'Fecha',
            c.hora as 'Hora',
            c.duracion as 'Duración (min)',
            c.estado as 'Estado',
            u.nombre as 'Barbero',
            c.notas as 'Notas',
            c.fecha_registro as 'Fecha Registro'
          FROM citas c 
          LEFT JOIN usuarios u ON c.barbero_id = u.id 
          WHERE 1=1";
          
$params = [];

// Aplicar filtros
if ($date_filter) {
    $query .= " AND c.fecha = :fecha";
    $params[':fecha'] = $date_filter;
}

if ($status_filter && $status_filter != 'all') {
    $query .= " AND c.estado = :estado";
    $params[':estado'] = $status_filter;
}

if ($barbero_filter && $barbero_filter != 'all') {
    if ($barbero_filter == 'sin_asignar') {
        $query .= " AND c.barbero_id IS NULL";
    } else {
        $query .= " AND c.barbero_id = :barbero_id";
        $params[':barbero_id'] = $barbero_filter;
    }
}

if ($search_query) {
    $query .= " AND (c.cliente_nombre LIKE :search OR c.cliente_email LIKE :search OR c.servicio LIKE :search)";
    $params[':search'] = "%$search_query%";
}

$query .= " ORDER BY c.fecha DESC, c.hora DESC";

// Obtener citas
try {
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Error al obtener citas: " . $e->getMessage());
}

// Configurar headers para descarga CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="citas_barberia_' . date('Y-m-d') . '.csv"');

// Crear output
$output = fopen('php://output', 'w');

// Escribir headers
if (!empty($appointments)) {
    fputcsv($output, array_keys($appointments[0]), ';');
    
    // Escribir datos
    foreach ($appointments as $appointment) {
        // Convertir estados a español
        $status_map = [
            'registrada' => 'Registrada',
            'confirmada' => 'Confirmada',
            'en_proceso' => 'En Proceso',
            'completada' => 'Completada',
            'cancelada' => 'Cancelada'
        ];
        
        $appointment['Estado'] = $status_map[$appointment['Estado']] ?? $appointment['Estado'];
        
        fputcsv($output, $appointment, ';');
    }
} else {
    fputcsv($output, ['No hay datos para exportar'], ';');
}

fclose($output);
exit();
?>