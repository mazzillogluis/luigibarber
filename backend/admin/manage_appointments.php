<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Verificar si el usuario está autenticado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../api/login.php');
    exit();
}



$db = new Database();
$conn = $db->getConnection();
// Variables para mensajes
$success_msg = '';
$error_msg = '';

// Procesar acciones de URL
$action = $_GET['action'] ?? '';
$appointment_id = $_GET['id'] ?? 0;

// Manejar mensajes de sesión
if (isset($_SESSION['success_msg'])) {
    $success_msg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

if (isset($_SESSION['error_msg'])) {
    $error_msg = $_SESSION['error_msg'];
    unset($_SESSION['error_msg']);
}

// Obtener parámetros de filtrado
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

$date_filter = $_GET['date'] ?? '';
$status_filter = $_GET['status'] ?? '';
$barbero_filter = $_GET['barbero'] ?? '';
$search_query = $_GET['search'] ?? '';

// Construir consulta base
$query = "SELECT c.*, u.nombre as barbero_nombre 
          FROM citas c 
          LEFT JOIN usuarios u ON c.barbero_id = u.id 
          WHERE 1=1";
          
$count_query = "SELECT COUNT(*) as total 
                FROM citas c 
                LEFT JOIN usuarios u ON c.barbero_id = u.id 
                WHERE 1=1";
                
$params = [];
$count_params = [];

// Aplicar filtros
if ($date_filter) {
    $query .= " AND c.fecha = :fecha";
    $count_query .= " AND c.fecha = :fecha";
    $params[':fecha'] = $date_filter;
    $count_params[':fecha'] = $date_filter;
}

if ($status_filter && $status_filter != 'all') {
    $query .= " AND c.estado = :estado";
    $count_query .= " AND c.estado = :estado";
    $params[':estado'] = $status_filter;
    $count_params[':estado'] = $status_filter;
}

if ($barbero_filter && $barbero_filter != 'all') {
    if ($barbero_filter == 'sin_asignar') {
        $query .= " AND c.barbero_id IS NULL";
        $count_query .= " AND c.barbero_id IS NULL";
    } else {
        $query .= " AND c.barbero_id = :barbero_id";
        $count_query .= " AND c.barbero_id = :barbero_id";
        $params[':barbero_id'] = $barbero_filter;
        $count_params[':barbero_id'] = $barbero_filter;
    }
}

if ($search_query) {
    $query .= " AND (c.cliente_nombre LIKE :search OR c.cliente_email LIKE :search OR c.servicio LIKE :search)";
    $count_query .= " AND (c.cliente_nombre LIKE :search OR c.cliente_email LIKE :search OR c.servicio LIKE :search)";
    $search_param = "%$search_query%";
    $params[':search'] = $search_param;
    $count_params[':search'] = $search_param;
}

// Obtener total para paginación
try {
    $stmt = $db->prepare($count_query);
    foreach ($count_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $total_appointments = $stmt->fetch()['total'];
    $total_pages = ceil($total_appointments / $limit);
} catch(PDOException $e) {
    $error_msg = "Error al contar citas: " . $e->getMessage();
}

// Ordenamiento
$order_by = $_GET['order_by'] ?? 'fecha';
$order_dir = $_GET['order_dir'] ?? 'DESC';
$allowed_columns = ['id', 'cliente_nombre', 'fecha', 'hora', 'estado', 'servicio', 'barbero_id'];
$order_by = in_array($order_by, $allowed_columns) ? $order_by : 'fecha';
$order_dir = $order_dir === 'ASC' ? 'ASC' : 'DESC';

$query .= " ORDER BY $order_by $order_dir, c.hora $order_dir LIMIT :limit OFFSET :offset";

// Obtener citas
$appointments = [];
try {
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error_msg = "Error al cargar citas: " . $e->getMessage();
}

// Obtener barberos para filtro
$barbers = [];
try {
    $query = "SELECT id, nombre FROM usuarios WHERE rol = 'barbero' AND estado = 'activo' ORDER BY nombre";
    $stmt = $db->query($query);
    $barbers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Error no crítico
}

// Obtener servicios para filtro
$services = [];
try {
    $query = "SELECT DISTINCT servicio FROM citas WHERE servicio IS NOT NULL AND servicio != '' ORDER BY servicio";
    $stmt = $db->query($query);
    $services = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
} catch(PDOException $e) {
    // Error no crítico
}

// Obtener estadísticas rápidas
$stats = [];
try {
    // Total citas hoy
    $query = "SELECT COUNT(*) as total FROM citas WHERE fecha = CURDATE()";
    $stmt = $db->query($query);
    $stats['hoy'] = $stmt->fetch()['total'];
    
    // Citas pendientes
    $query = "SELECT COUNT(*) as total FROM citas WHERE estado IN ('registrada', 'confirmada') AND fecha >= CURDATE()";
    $stmt = $db->query($query);
    $stats['pendientes'] = $stmt->fetch()['total'];
    
    // Citas esta semana
    $query = "SELECT COUNT(*) as total FROM citas WHERE YEARWEEK(fecha, 1) = YEARWEEK(CURDATE(), 1)";
    $stmt = $db->query($query);
    $stats['semana'] = $stmt->fetch()['total'];
    
    // Ingresos estimados del mes
    $query = "SELECT SUM(s.precio) as total 
              FROM citas c 
              JOIN servicios s ON c.servicio = s.nombre 
              WHERE MONTH(c.fecha) = MONTH(CURDATE()) 
              AND YEAR(c.fecha) = YEAR(CURDATE())
              AND c.estado != 'cancelada'";
    $stmt = $db->query($query);
    $stats['ingresos'] = $stmt->fetch()['total'] ?? 0;
} catch(PDOException $e) {
    // Error no crítico para estadísticas
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Citas - Barbería Futura</title>
    
    <!-- Incluir CSS base -->
    <style>
        <?php 
        // Intentar incluir el CSS base, si no existe, definir estilos básicos
        $css_path = __DIR__ . '/../../assets/css/style.css';
        if (file_exists($css_path)) {
            include $css_path;
        }
        ?>
    </style>
    
    <!-- Incluir CSS de calendario -->
    <link rel="stylesheet" href="../../assets/css/calendar.css">
    
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- FullCalendar -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/es.js"></script>
    
    <style>
        :root {
            --primary-color: #6C63FF;
            --secondary-color: #FF6B8B;
            --accent-color: #00D4FF;
            --dark-color: #0F0F1E;
            --light-color: #F0F0FF;
            --neon-green: #00FF9D;
            --neon-purple: #9D00FF;
            --gradient: linear-gradient(45deg, var(--primary-color), var(--secondary-color), var(--accent-color));
        }
        
        /* Estilos base del admin */
        body {
            margin: 0;
            font-family: 'Exo 2', sans-serif;
            background: var(--dark-color);
            color: var(--light-color);
        }
        
        .admin-container {
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }
        
        .admin-sidebar {
            background: rgba(15, 15, 30, 0.95);
            border-right: 2px solid var(--primary-color);
            padding: 20px;
        }
        
        .admin-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .admin-logo h2 {
            color: var(--accent-color);
            font-family: 'Orbitron', sans-serif;
        }
        
        .admin-nav ul {
            list-style: none;
            padding: 0;
        }
        
        .admin-nav li {
            margin-bottom: 10px;
        }
        
        .admin-nav a {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: var(--light-color);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .admin-nav a:hover, .admin-nav a.active {
            background: var(--gradient);
            color: white;
        }
        
        .admin-nav i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .admin-main {
            padding: 20px;
            background: rgba(15, 15, 30, 0.8);
        }
        
        /* Estilos específicos para citas */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .page-title {
            font-size: 1.8rem;
            color: var(--accent-color);
            font-family: 'Orbitron', sans-serif;
            margin: 0;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: var(--gradient);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(108, 99, 255, 0.4);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid var(--primary-color);
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 0.9rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            border-color: var(--accent-color);
        }
        
        .stat-icon {
            font-size: 1.8rem;
            color: var(--accent-color);
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            background: var(--gradient);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin: 5px 0;
        }
        
        .stat-label {
            color: #aaa;
            font-size: 0.9rem;
        }
        
        .filters-container {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .filters-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 5px;
            color: var(--accent-color);
            font-weight: 600;
        }
        
        .form-group select,
        .form-group input {
            padding: 10px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(108, 99, 255, 0.5);
            border-radius: 5px;
            color: var(--light-color);
            font-family: 'Exo 2', sans-serif;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.3);
        }
        
        .table-container {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 20px;
            overflow-x: auto;
            margin-bottom: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        th {
            background: rgba(108, 99, 255, 0.1);
            color: var(--accent-color);
            padding: 12px 15px;
            text-align: left;
            cursor: pointer;
            user-select: none;
            white-space: nowrap;
        }
        
        th.sortable:hover {
            background: rgba(108, 99, 255, 0.2);
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid rgba(108, 99, 255, 0.2);
            vertical-align: middle;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-align: center;
            min-width: 100px;
        }
        
        .status-registrada { background: rgba(108, 99, 255, 0.2); color: var(--primary-color); border: 1px solid var(--primary-color); }
        .status-confirmada { background: rgba(0, 212, 255, 0.2); color: var(--accent-color); border: 1px solid var(--accent-color); }
        .status-en_proceso { background: rgba(255, 107, 139, 0.2); color: var(--secondary-color); border: 1px solid var(--secondary-color); }
        .status-completada { background: rgba(0, 255, 157, 0.2); color: var(--neon-green); border: 1px solid var(--neon-green); }
        .status-cancelada { background: rgba(255, 255, 255, 0.1); color: #aaa; border: 1px solid #666; }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 6px 10px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 35px;
            height: 35px;
            font-size: 0.9rem;
        }
        
        .action-view {
            background: rgba(0, 212, 255, 0.2);
            color: var(--accent-color);
            border: 1px solid var(--accent-color);
        }
        
        .action-view:hover {
            background: var(--accent-color);
            color: white;
        }
        
        .action-edit {
            background: rgba(108, 99, 255, 0.2);
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
        }
        
        .action-edit:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .action-delete {
            background: rgba(255, 107, 139, 0.2);
            color: var(--secondary-color);
            border: 1px solid var(--secondary-color);
        }
        
        .action-delete:hover {
            background: var(--secondary-color);
            color: white;
        }
        
        .action-status {
            background: rgba(0, 255, 157, 0.2);
            color: var(--neon-green);
            border: 1px solid var(--neon-green);
        }
        
        .action-status:hover {
            background: var(--neon-green);
            color: var(--dark-color);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 20px;
            padding: 15px;
            flex-wrap: wrap;
        }
        
        .pagination a, .pagination span {
            padding: 8px 12px;
            border-radius: 5px;
            text-decoration: none;
            color: var(--light-color);
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            min-width: 40px;
            text-align: center;
        }
        
        .pagination a:hover {
            background: var(--gradient);
            color: white;
        }
        
        .pagination .current {
            background: var(--gradient);
            color: white;
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: rgba(0, 255, 157, 0.2);
            border: 1px solid var(--neon-green);
            color: var(--neon-green);
        }
        
        .alert-error {
            background: rgba(255, 107, 139, 0.2);
            border: 1px solid var(--secondary-color);
            color: var(--secondary-color);
        }
        
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .modal {
            background: var(--dark-color);
            border: 2px solid var(--primary-color);
            border-radius: 15px;
            padding: 30px;
            width: 100%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(108, 99, 255, 0.3);
        }
        
        .modal-title {
            color: var(--accent-color);
            font-size: 1.5rem;
            margin: 0;
        }
        
        .close-modal {
            background: none;
            border: none;
            color: var(--light-color);
            font-size: 1.8rem;
            cursor: pointer;
            line-height: 1;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .close-modal:hover {
            color: var(--accent-color);
        }
        
        .appointment-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(108, 99, 255, 0.3);
        }
        
        .view-toggle {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 10px;
        }
        
        .view-btn {
            flex: 1;
            padding: 12px 20px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            border-radius: 8px;
            color: var(--light-color);
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .view-btn.active {
            background: var(--gradient);
            color: white;
            border-color: transparent;
        }
        
        .view-btn:hover:not(.active) {
            background: rgba(108, 99, 255, 0.2);
        }
        
        .calendar-container {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .calendar-tools {
            display: flex;
            gap: 10px;
        }
        
        #calendar {
            background: rgba(255, 255, 255, 0.02);
            border-radius: 10px;
            padding: 20px;
        }
        
        .appointment-details {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 20px;
            margin-top: 15px;
        }
        
        .detail-row {
            display: flex;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .detail-label {
            width: 120px;
            color: var(--accent-color);
            font-weight: 600;
        }
        
        .detail-value {
            flex: 1;
        }
        
        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #aaa;
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            display: block;
            color: var(--accent-color);
        }
        
        .quick-actions {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .status-filter {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }
        
        .status-filter-btn {
            padding: 6px 12px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            color: var(--light-color);
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        
        .status-filter-btn.active {
            background: var(--gradient);
            color: white;
            border-color: transparent;
        }
        
        .status-filter-btn:hover:not(.active) {
            background: rgba(108, 99, 255, 0.2);
        }
        
        .appointment-notes {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(108, 99, 255, 0.2);
            border-radius: 5px;
            padding: 10px;
            margin-top: 5px;
            font-size: 0.9rem;
            color: #ccc;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--accent-color);
        }
        
        .search-box input {
            padding-left: 40px;
            width: 100%;
        }
        
        .table-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <h2><i class="fas fa-cogs"></i> ADMIN</h2>
                <p>Barbería Futura</p>
            </div>
            <nav class="admin-nav">
                <ul>
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="manage_users.php"><i class="fas fa-users"></i> Usuarios</a></li>
                    <li><a href="manage_appointments.php" class="active"><i class="fas fa-calendar-alt"></i> Citas</a></li>
                    <li><a href="manage_schedules.php"><i class="fas fa-clock"></i> Horarios</a></li>
                    <li><a href="manage_services.php"><i class="fas fa-cut"></i> Servicios</a></li>
                    <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Salir</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Contenido Principal -->
        <main class="admin-main">
            <!-- Encabezado -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-calendar-alt"></i> Gestión de Citas
                </h1>
                <div class="quick-actions">
                    <button class="btn" onclick="openAppointmentModal()">
                        <i class="fas fa-plus"></i> Nueva Cita
                    </button>
                    <button class="btn btn-secondary" onclick="exportToExcel()">
                        <i class="fas fa-file-excel"></i> Exportar
                    </button>
                    <button class="btn btn-secondary" onclick="window.print()">
                        <i class="fas fa-print"></i> Imprimir
                    </button>
                </div>
            </div>
            
            <!-- Mensajes -->
            <?php if($success_msg): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error_msg): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>
            
            <!-- Estadísticas rápidas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['hoy'] ?? 0; ?></div>
                    <div class="stat-label">Citas Hoy</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['pendientes'] ?? 0; ?></div>
                    <div class="stat-label">Pendientes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-week"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['semana'] ?? 0; ?></div>
                    <div class="stat-label">Esta Semana</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['ingresos'] ?? 0, 2); ?></div>
                    <div class="stat-label">Ingresos Mes</div>
                </div>
            </div>
            
            <!-- Selector de vista -->
            <div class="view-toggle">
                <button class="view-btn active" id="listViewBtn" onclick="showListView()">
                    <i class="fas fa-list"></i> Vista Lista
                </button>
                <button class="view-btn" id="calendarViewBtn" onclick="showCalendarView()">
                    <i class="fas fa-calendar"></i> Vista Calendario
                </button>
            </div>
            
            <!-- Filtros -->
            <div class="filters-container">
                <form method="GET" class="filters-form" id="filterForm">
                    <div class="form-group search-box">
                        <label for="search">Buscar:</label>
                        <i class="fas fa-search"></i>
                        <input type="text" id="search" name="search" 
                               value="<?php echo htmlspecialchars($search_query); ?>"
                               placeholder="Cliente, email o servicio...">
                    </div>
                    
                    <div class="form-group">
                        <label for="date">Fecha:</label>
                        <input type="date" id="date" name="date" 
                               value="<?php echo htmlspecialchars($date_filter); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Estado:</label>
                        <select id="status" name="status">
                            <option value="all" <?php echo ($status_filter == 'all' || $status_filter == '') ? 'selected' : ''; ?>>Todos los estados</option>
                            <option value="registrada" <?php echo ($status_filter == 'registrada') ? 'selected' : ''; ?>>Registrada</option>
                            <option value="confirmada" <?php echo ($status_filter == 'confirmada') ? 'selected' : ''; ?>>Confirmada</option>
                            <option value="en_proceso" <?php echo ($status_filter == 'en_proceso') ? 'selected' : ''; ?>>En Proceso</option>
                            <option value="completada" <?php echo ($status_filter == 'completada') ? 'selected' : ''; ?>>Completada</option>
                            <option value="cancelada" <?php echo ($status_filter == 'cancelada') ? 'selected' : ''; ?>>Cancelada</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="barbero">Barbero:</label>
                        <select id="barbero" name="barbero">
                            <option value="all" <?php echo ($barbero_filter == 'all' || $barbero_filter == '') ? 'selected' : ''; ?>>Todos los barberos</option>
                            <option value="sin_asignar" <?php echo ($barbero_filter == 'sin_asignar') ? 'selected' : ''; ?>>Sin asignar</option>
                            <?php foreach($barbers as $barber): ?>
                                <option value="<?php echo $barber['id']; ?>" 
                                        <?php echo ($barbero_filter == $barber['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($barber['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">
                            <i class="fas fa-filter"></i> Aplicar Filtros
                        </button>
                        <a href="manage_appointments.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Filtros rápidos por estado -->
            <div class="status-filter">
                <button class="status-filter-btn <?php echo (!$status_filter || $status_filter == 'all') ? 'active' : ''; ?>" 
                        onclick="filterByStatus('all')">
                    Todos (<?php echo $total_appointments ?? 0; ?>)
                </button>
                <button class="status-filter-btn <?php echo ($status_filter == 'registrada') ? 'active' : ''; ?>" 
                        onclick="filterByStatus('registrada')">
                    Registradas
                </button>
                <button class="status-filter-btn <?php echo ($status_filter == 'confirmada') ? 'active' : ''; ?>" 
                        onclick="filterByStatus('confirmada')">
                    Confirmadas
                </button>
                <button class="status-filter-btn <?php echo ($status_filter == 'en_proceso') ? 'active' : ''; ?>" 
                        onclick="filterByStatus('en_proceso')">
                    En Proceso
                </button>
                <button class="status-filter-btn <?php echo ($status_filter == 'completada') ? 'active' : ''; ?>" 
                        onclick="filterByStatus('completada')">
                    Completadas
                </button>
                <button class="status-filter-btn <?php echo ($status_filter == 'cancelada') ? 'active' : ''; ?>" 
                        onclick="filterByStatus('cancelada')">
                    Canceladas
                </button>
            </div>
            
            <!-- Vista Lista -->
            <div id="listView" class="table-container">
                <div class="table-actions">
                    <div>
                        Mostrando <?php echo count($appointments); ?> de <?php echo $total_appointments; ?> citas
                    </div>
                    <div>
                        <button class="btn btn-small" onclick="selectAllAppointments()">
                            <i class="fas fa-check-square"></i> Seleccionar Todos
                        </button>
                        <button class="btn btn-small btn-secondary" onclick="bulkUpdateStatus()">
                            <i class="fas fa-sync-alt"></i> Cambiar Estado
                        </button>
                    </div>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th width="50">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                            </th>
                            <th class="sortable" onclick="sortTable('id')">
                                ID <?php echo ($order_by == 'id') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th class="sortable" onclick="sortTable('cliente_nombre')">
                                Cliente <?php echo ($order_by == 'cliente_nombre') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th>Contacto</th>
                            <th class="sortable" onclick="sortTable('servicio')">
                                Servicio <?php echo ($order_by == 'servicio') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th class="sortable" onclick="sortTable('fecha')">
                                Fecha <?php echo ($order_by == 'fecha') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th class="sortable" onclick="sortTable('hora')">
                                Hora <?php echo ($order_by == 'hora') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th class="sortable" onclick="sortTable('estado')">
                                Estado <?php echo ($order_by == 'estado') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th>Barbero</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($appointments)): ?>
                            <?php foreach($appointments as $appointment): ?>
                                <tr data-id="<?php echo $appointment['id']; ?>" 
                                    data-status="<?php echo $appointment['estado']; ?>">
                                    <td>
                                        <input type="checkbox" class="appointment-checkbox" 
                                               value="<?php echo $appointment['id']; ?>">
                                    </td>
                                    <td>#<?php echo str_pad($appointment['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($appointment['cliente_nombre']); ?></strong>
                                        <?php if($appointment['notas']): ?>
                                            <div class="appointment-notes" title="<?php echo htmlspecialchars($appointment['notas']); ?>">
                                                <i class="fas fa-sticky-note"></i> Tiene notas
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small>
                                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($appointment['cliente_email']); ?><br>
                                            <?php if($appointment['cliente_telefono']): ?>
                                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($appointment['cliente_telefono']); ?>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($appointment['servicio']); ?></td>
                                    <td>
                                        <?php echo date('d/m/Y', strtotime($appointment['fecha'])); ?><br>
                                        <small><?php echo date('D', strtotime($appointment['fecha'])); ?></small>
                                    </td>
                                    <td><?php echo date('H:i', strtotime($appointment['hora'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $appointment['estado']; ?>">
                                            <?php 
                                            $status_names = [
                                                'registrada' => 'Registrada',
                                                'confirmada' => 'Confirmada',
                                                'en_proceso' => 'En Proceso',
                                                'completada' => 'Completada',
                                                'cancelada' => 'Cancelada'
                                            ];
                                            echo $status_names[$appointment['estado']] ?? $appointment['estado']; 
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($appointment['barbero_nombre']): ?>
                                            <?php echo htmlspecialchars($appointment['barbero_nombre']); ?>
                                        <?php else: ?>
                                            <span class="status-badge status-cancelada">Sin asignar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn action-view" 
                                                    onclick="viewAppointment(<?php echo $appointment['id']; ?>)"
                                                    title="Ver detalles">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            
                                            <button class="action-btn action-edit" 
                                                    onclick="editAppointment(<?php echo $appointment['id']; ?>)"
                                                    title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <button class="action-btn action-status" 
                                                    onclick="changeAppointmentStatus(<?php echo $appointment['id']; ?>, '<?php echo $appointment['estado']; ?>')"
                                                    title="Cambiar estado">
                                                <i class="fas fa-exchange-alt"></i>
                                            </button>
                                            
                                            <button class="action-btn action-delete"
                                                    onclick="deleteAppointment(<?php echo $appointment['id']; ?>, '<?php echo htmlspecialchars($appointment['cliente_nombre']); ?>')"
                                                    title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="no-data">
                                    <i class="fas fa-calendar-times"></i>
                                    <h3>No se encontraron citas</h3>
                                    <p>Intenta con otros filtros o crea una nueva cita</p>
                                    <button class="btn" onclick="openAppointmentModal()">
                                        <i class="fas fa-plus"></i> Crear Nueva Cita
                                    </button>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <!-- Paginación -->
                <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php if($page > 1): ?>
                        <a href="<?php echo buildPaginationUrl(1); ?>">
                            <i class="fas fa-angle-double-left"></i>
                        </a>
                        <a href="<?php echo buildPaginationUrl($page - 1); ?>">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </a>
                    <?php endif; ?>
                    
                    <?php 
                    // Mostrar números de página
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    
                    for($i = $start; $i <= $end; $i++): 
                    ?>
                        <?php if($i == $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="<?php echo buildPaginationUrl($i); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if($page < $total_pages): ?>
                        <a href="<?php echo buildPaginationUrl($page + 1); ?>">
                            Siguiente <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="<?php echo buildPaginationUrl($total_pages); ?>">
                            <i class="fas fa-angle-double-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Vista Calendario -->
            <div id="calendarView" class="calendar-container" style="display: none;">
                <div class="calendar-header">
                    <h3>Calendario de Citas</h3>
                    <div class="calendar-tools">
                        <button class="btn btn-small" onclick="calendarView('day')">
                            <i class="fas fa-calendar-day"></i> Día
                        </button>
                        <button class="btn btn-small" onclick="calendarView('week')">
                            <i class="fas fa-calendar-week"></i> Semana
                        </button>
                        <button class="btn btn-small" onclick="calendarView('month')">
                            <i class="fas fa-calendar-alt"></i> Mes
                        </button>
                        <button class="btn btn-small btn-secondary" onclick="todayCalendar()">
                            <i class="fas fa-calendar-check"></i> Hoy
                        </button>
                    </div>
                </div>
                <div id="calendar"></div>
            </div>
        </main>
    </div>
    
    <!-- Modal para detalles/edición de cita -->
    <div id="appointmentModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Nueva Cita</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            
            <form id="appointmentForm" method="POST" action="save_appointment.php" class="appointment-form">
                <input type="hidden" id="appointmentId" name="id" value="">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="cliente_nombre">Nombre del Cliente *</label>
                        <input type="text" id="cliente_nombre" name="cliente_nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="cliente_email">Email *</label>
                        <input type="email" id="cliente_email" name="cliente_email" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="cliente_telefono">Teléfono</label>
                        <input type="tel" id="cliente_telefono" name="cliente_telefono">
                    </div>
                    
                    <div class="form-group">
                        <label for="servicio">Servicio *</label>
                        <select id="servicio" name="servicio" required>
                            <option value="">Seleccionar servicio</option>
                            <?php foreach($services as $service): ?>
                                <option value="<?php echo htmlspecialchars($service); ?>">
                                    <?php echo htmlspecialchars($service); ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="Otro">Otro (especificar en notas)</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="fecha">Fecha *</label>
                        <input type="date" id="fecha" name="fecha" required 
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="hora">Hora *</label>
                        <input type="time" id="hora" name="hora" required 
                               min="09:00" max="20:00" step="900">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="barbero_id">Barbero</label>
                        <select id="barbero_id" name="barbero_id">
                            <option value="">Seleccionar barbero (opcional)</option>
                            <option value="">Cualquier barbero disponible</option>
                            <?php foreach($barbers as $barber): ?>
                                <option value="<?php echo $barber['id']; ?>">
                                    <?php echo htmlspecialchars($barber['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="estado">Estado</label>
                        <select id="estado" name="estado" required>
                            <option value="registrada">Registrada</option>
                            <option value="confirmada">Confirmada</option>
                            <option value="en_proceso">En Proceso</option>
                            <option value="completada">Completada</option>
                            <option value="cancelada">Cancelada</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="duracion">Duración (minutos)</label>
                    <input type="number" id="duracion" name="duracion" value="30" min="15" max="180" step="15">
                </div>
                
                <div class="form-group">
                    <label for="notas">Notas</label>
                    <textarea id="notas" name="notas" rows="3" placeholder="Notas adicionales..."></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">
                        Cancelar
                    </button>
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Guardar Cita
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para ver detalles -->
    <div id="viewModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">Detalles de la Cita</h2>
                <button class="close-modal" onclick="closeViewModal()">&times;</button>
            </div>
            
            <div id="appointmentDetails" class="appointment-details">
                <!-- Los detalles se cargarán aquí -->
            </div>
            
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeViewModal()">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
    
    <!-- Modal para cambiar estado -->
    <div id="statusModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">Cambiar Estado</h2>
                <button class="close-modal" onclick="closeStatusModal()">&times;</button>
            </div>
            
            <div class="appointment-form">
                <input type="hidden" id="statusAppointmentId" value="">
                
                <div class="form-group">
                    <label for="newStatus">Nuevo Estado:</label>
                    <select id="newStatus" class="form-control">
                        <option value="registrada">Registrada</option>
                        <option value="confirmada">Confirmada</option>
                        <option value="en_proceso">En Proceso</option>
                        <option value="completada">Completada</option>
                        <option value="cancelada">Cancelada</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="statusNotes">Notas del cambio (opcional):</label>
                    <textarea id="statusNotes" rows="3" placeholder="Motivo del cambio de estado..."></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">
                        Cancelar
                    </button>
                    <button type="button" class="btn" onclick="saveStatusChange()">
                        <i class="fas fa-check"></i> Actualizar Estado
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="../../assets/js/calendar.js"></script>
    <script>
    // Variables globales
    let calendar;
    let currentView = 'list';
    
    // Funciones de ayuda para URLs
    function buildPaginationUrl(page) {
        const url = new URL(window.location.href);
        url.searchParams.set('page', page);
        return url.toString();
    }
    
    function sortTable(column) {
        const url = new URL(window.location.href);
        const currentOrder = url.searchParams.get('order_by');
        const currentDir = url.searchParams.get('order_dir');
        
        let newDir = 'DESC';
        if (currentOrder === column) {
            newDir = currentDir === 'ASC' ? 'DESC' : 'ASC';
        }
        
        url.searchParams.set('order_by', column);
        url.searchParams.set('order_dir', newDir);
        window.location.href = url.toString();
    }
    
    function filterByStatus(status) {
        const url = new URL(window.location.href);
        if (status === 'all') {
            url.searchParams.delete('status');
        } else {
            url.searchParams.set('status', status);
        }
        url.searchParams.set('page', 1);
        window.location.href = url.toString();
    }
    
    // Funciones de vista
    function showListView() {
        document.getElementById('listView').style.display = 'block';
        document.getElementById('calendarView').style.display = 'none';
        
        document.getElementById('listViewBtn').classList.add('active');
        document.getElementById('calendarViewBtn').classList.remove('active');
        
        currentView = 'list';
    }
    
    function showCalendarView() {
        document.getElementById('listView').style.display = 'none';
        document.getElementById('calendarView').style.display = 'block';
        
        document.getElementById('listViewBtn').classList.remove('active');
        document.getElementById('calendarViewBtn').classList.add('active');
        
        currentView = 'calendar';
        
        // Inicializar calendario si no está inicializado
        if (!calendar) {
            initCalendar();
        }
    }
    
    // Funciones de calendario
    function initCalendar() {
    const calendarEl = document.getElementById('calendar');
    
    if (!calendarEl) {
        console.error('Elemento #calendar no encontrado');
        return;
    }
    
    console.log('Inicializando calendario...');
    
    calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'es',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        buttonText: {
            today: 'Hoy',
            month: 'Mes',
            week: 'Semana',
            day: 'Día'
        },
        events: function(fetchInfo, successCallback, failureCallback) {
            console.log('Solicitando eventos para:', fetchInfo.startStr, 'al', fetchInfo.endStr);
            
            fetch(`../api/get_calendar_events.php?start=${fetchInfo.startStr}&end=${fetchInfo.endStr}`)
                .then(response => {
                    console.log('Respuesta recibida, status:', response.status);
                    if (!response.ok) {
                        throw new Error('Error en la respuesta: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Eventos recibidos:', data.length);
                    if (data.error) {
                        console.error('Error en datos:', data.error);
                        alert('Error al cargar eventos: ' + data.error);
                        successCallback([]);
                    } else {
                        successCallback(data);
                    }
                })
                .catch(error => {
                    console.error('Error al cargar eventos:', error);
                    alert('Error de conexión: ' + error.message);
                    successCallback([]);
                });
        },
        eventClick: function(info) {
            console.log('Evento clickeado:', info.event.id);
            viewAppointment(info.event.id);
        },
        dateClick: function(info) {
            console.log('Fecha clickeada:', info.dateStr);
            openAppointmentModalWithDate(info.dateStr);
        },
        eventColor: function(info) {
            // Colores según estado
            const statusColors = {
                'registrada': '#6C63FF',
                'confirmada': '#00D4FF',
                'en_proceso': '#FF6B8B',
                'completada': '#00FF9D',
                'cancelada': '#666666'
            };
            return statusColors[info.event.extendedProps.estado] || '#6C63FF';
        },
        eventTimeFormat: {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
        },
        slotMinTime: '08:00:00',
        slotMaxTime: '21:00:00',
        weekends: true,
        navLinks: true,
        editable: false,
        selectable: true,
        businessHours: {
            daysOfWeek: [1, 2, 3, 4, 5, 6], // Lunes a Sábado
            startTime: '09:00',
            endTime: '20:00'
        },
        eventDidMount: function(info) {
            console.log('Evento montado:', info.event.title);
            
            // Tooltip para eventos
            info.el.title = `
Cliente: ${info.event.title}
Servicio: ${info.event.extendedProps.servicio}
Barbero: ${info.event.extendedProps.barbero_nombre}
Estado: ${info.event.extendedProps.estado}
${info.event.extendedProps.notas ? 'Notas: ' + info.event.extendedProps.notas : ''}
            `.trim();
        },
        loading: function(isLoading) {
            console.log('Calendario ' + (isLoading ? 'cargando...' : 'cargado'));
        }
    });
    
    calendar.render();
    console.log('Calendario renderizado');
}
    
    function calendarView(view) {
        if (calendar) {
            calendar.changeView(view);
        }
    }
    
    function todayCalendar() {
        if (calendar) {
            calendar.today();
        }
    }
    
    // Funciones de modal
    function openAppointmentModal(appointmentId = null) {
        const modal = document.getElementById('appointmentModal');
        const title = document.getElementById('modalTitle');
        const form = document.getElementById('appointmentForm');
        
        if (appointmentId) {
            title.textContent = 'Editar Cita';
            document.getElementById('appointmentId').value = appointmentId;
            
            // Cargar datos de la cita
            fetch(`get_appointment.php?id=${appointmentId}`)
                .then(response => {
                    if (!response.ok) throw new Error('Error en la respuesta');
                    return response.json();
                })
                .then(appointment => {
                    if (appointment.error) throw new Error(appointment.error);
                    
                    // Llenar formulario
                    document.getElementById('cliente_nombre').value = appointment.cliente_nombre || '';
                    document.getElementById('cliente_email').value = appointment.cliente_email || '';
                    document.getElementById('cliente_telefono').value = appointment.cliente_telefono || '';
                    document.getElementById('servicio').value = appointment.servicio || '';
                    document.getElementById('fecha').value = appointment.fecha || '';
                    document.getElementById('hora').value = appointment.hora.substring(0, 5) || '';
                    document.getElementById('barbero_id').value = appointment.barbero_id || '';
                    document.getElementById('estado').value = appointment.estado || 'registrada';
                    document.getElementById('duracion').value = appointment.duracion || 30;
                    document.getElementById('notas').value = appointment.notas || '';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos de la cita: ' + error.message);
                    closeModal();
                });
        } else {
            title.textContent = 'Nueva Cita';
            form.reset();
            document.getElementById('appointmentId').value = '';
            document.getElementById('fecha').value = '<?php echo date("Y-m-d"); ?>';
            document.getElementById('hora').value = '10:00';
            document.getElementById('estado').value = 'registrada';
        }
        
        modal.style.display = 'flex';
    }
    
    function openAppointmentModalWithDate(date) {
        openAppointmentModal();
        document.getElementById('fecha').value = date;
    }
    
    function closeModal() {
        document.getElementById('appointmentModal').style.display = 'none';
    }
    
    // Funciones de gestión
    function viewAppointment(appointmentId) {
        const modal = document.getElementById('viewModal');
        const details = document.getElementById('appointmentDetails');
        
        fetch(`get_appointment.php?id=${appointmentId}`)
            .then(response => response.json())
            .then(appointment => {
                if (appointment.error) throw new Error(appointment.error);
                
                const statusNames = {
                    'registrada': 'Registrada',
                    'confirmada': 'Confirmada',
                    'en_proceso': 'En Proceso',
                    'completada': 'Completada',
                    'cancelada': 'Cancelada'
                };
                
                details.innerHTML = `
                    <div class="detail-row">
                        <div class="detail-label">ID:</div>
                        <div class="detail-value">#${String(appointment.id).padStart(5, '0')}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Cliente:</div>
                        <div class="detail-value">
                            <strong>${escapeHtml(appointment.cliente_nombre)}</strong><br>
                            <small>${escapeHtml(appointment.cliente_email)}</small>
                            ${appointment.cliente_telefono ? `<br><small>${escapeHtml(appointment.cliente_telefono)}</small>` : ''}
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Servicio:</div>
                        <div class="detail-value">${escapeHtml(appointment.servicio)}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Fecha y Hora:</div>
                        <div class="detail-value">
                            ${formatDate(appointment.fecha)}<br>
                            ${appointment.hora.substring(0, 5)}
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Duración:</div>
                        <div class="detail-value">${appointment.duracion || 30} minutos</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Estado:</div>
                        <div class="detail-value">
                            <span class="status-badge status-${appointment.estado}">
                                ${statusNames[appointment.estado] || appointment.estado}
                            </span>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Barbero:</div>
                        <div class="detail-value">
                            ${appointment.barbero_nombre ? escapeHtml(appointment.barbero_nombre) : '<span class="status-badge status-cancelada">Sin asignar</span>'}
                        </div>
                    </div>
                    ${appointment.notas ? `
                    <div class="detail-row">
                        <div class="detail-label">Notas:</div>
                        <div class="detail-value">${escapeHtml(appointment.notas)}</div>
                    </div>
                    ` : ''}
                    <div class="detail-row">
                        <div class="detail-label">Registrada:</div>
                        <div class="detail-value">${formatDateTime(appointment.fecha_registro)}</div>
                    </div>
                    <div class="modal-footer" style="margin-top: 20px; border-top: none; padding-top: 0;">
                        <button class="btn" onclick="editAppointment(${appointment.id})">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <button class="btn btn-secondary" onclick="closeViewModal()">
                            Cerrar
                        </button>
                    </div>
                `;
                
                modal.style.display = 'flex';
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al cargar los detalles de la cita: ' + error.message);
            });
    }
    
    function closeViewModal() {
        document.getElementById('viewModal').style.display = 'none';
    }
    
    function editAppointment(appointmentId) {
        closeViewModal();
        openAppointmentModal(appointmentId);
    }
    
    function changeAppointmentStatus(appointmentId, currentStatus) {
        const modal = document.getElementById('statusModal');
        document.getElementById('statusAppointmentId').value = appointmentId;
        
        const select = document.getElementById('newStatus');
        select.value = currentStatus;
        
        modal.style.display = 'flex';
    }
    
    function closeStatusModal() {
        document.getElementById('statusModal').style.display = 'none';
    }
    
    function saveStatusChange() {
        const appointmentId = document.getElementById('statusAppointmentId').value;
        const newStatus = document.getElementById('newStatus').value;
        const notes = document.getElementById('statusNotes').value;
        
        if (!appointmentId || !newStatus) {
            alert('Datos incompletos');
            return;
        }
        
        const formData = new FormData();
        formData.append('id', appointmentId);
        formData.append('estado', newStatus);
        if (notes) formData.append('notas', notes);
        
        fetch('update_appointment_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Estado actualizado correctamente');
                closeStatusModal();
                location.reload(); // Recargar para ver cambios
            } else {
                alert('Error: ' + (data.error || 'No se pudo actualizar el estado'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error de conexión: ' + error.message);
        });
    }
    
    function deleteAppointment(appointmentId, clientName) {
        if (!confirm(`¿Estás seguro de eliminar la cita de "${clientName}"?\nEsta acción no se puede deshacer.`)) {
            return;
        }
        
        fetch(`delete_appointment.php?id=${appointmentId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Cita eliminada correctamente');
                    location.reload(); // Recargar para ver cambios
                } else {
                    alert('Error: ' + (data.error || 'No se pudo eliminar la cita'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error de conexión: ' + error.message);
            });
    }
    
    // Funciones de selección masiva
    function toggleSelectAll(checkbox) {
        const checkboxes = document.querySelectorAll('.appointment-checkbox');
        checkboxes.forEach(cb => {
            cb.checked = checkbox.checked;
        });
    }
    
    function selectAllAppointments() {
        const checkbox = document.getElementById('selectAll');
        checkbox.checked = !checkbox.checked;
        toggleSelectAll(checkbox);
    }
    
    function getSelectedAppointments() {
        const checkboxes = document.querySelectorAll('.appointment-checkbox:checked');
        return Array.from(checkboxes).map(cb => cb.value);
    }
    
    function bulkUpdateStatus() {
        const selectedIds = getSelectedAppointments();
        if (selectedIds.length === 0) {
            alert('Por favor, selecciona al menos una cita');
            return;
        }
        
        const newStatus = prompt('Ingresa el nuevo estado (registrada, confirmada, en_proceso, completada, cancelada):');
        if (!newStatus || !['registrada', 'confirmada', 'en_proceso', 'completada', 'cancelada'].includes(newStatus)) {
            alert('Estado inválido');
            return;
        }
        
        if (!confirm(`¿Cambiar estado de ${selectedIds.length} citas a "${newStatus}"?`)) {
            return;
        }
        
        const formData = new FormData();
        formData.append('ids', JSON.stringify(selectedIds));
        formData.append('estado', newStatus);
        
        fetch('update_appointment_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(`Estado de ${data.updated || 0} citas actualizado correctamente`);
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'No se pudieron actualizar las citas'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error de conexión: ' + error.message);
        });
    }
    
    // Funciones de exportación
    function exportToExcel() {
        window.location.href = 'export_appointments.php?' + new URLSearchParams({
            date: '<?php echo $date_filter; ?>',
            status: '<?php echo $status_filter; ?>',
            barbero: '<?php echo $barbero_filter; ?>',
            search: '<?php echo $search_query; ?>'
        }).toString();
    }
    
    // Funciones de utilidad
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('es-ES', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
    
    function formatDateTime(dateTimeString) {
        const date = new Date(dateTimeString);
        return date.toLocaleString('es-ES', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    // Inicialización
    document.addEventListener('DOMContentLoaded', function() {
        // Mostrar vista lista por defecto
        showListView();
        
        // Configurar autosubmit en algunos filtros
        document.getElementById('date').addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
        
        document.getElementById('status').addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
        
        document.getElementById('barbero').addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
        
        // Configurar búsqueda con debounce
        let searchTimeout;
        document.getElementById('search').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                document.getElementById('filterForm').submit();
            }, 500);
        });
        
        // Cerrar modales con ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                closeViewModal();
                closeStatusModal();
            }
        });
        
        // Cerrar modales al hacer clic fuera
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.style.display = 'none';
                }
            });
        });
        
        // Validar formulario de cita
        document.getElementById('appointmentForm').addEventListener('submit', function(e) {
            const fecha = document.getElementById('fecha').value;
            const hora = document.getElementById('hora').value;
            
            if (!fecha || !hora) {
                e.preventDefault();
                alert('Por favor, completa fecha y hora');
                return;
            }
            
            const appointmentDate = new Date(fecha + 'T' + hora);
            const now = new Date();
            
            if (appointmentDate < now) {
                if (!confirm('La cita está programada para una fecha/hora pasada. ¿Deseas continuar?')) {
                    e.preventDefault();
                    return;
                }
            }
            
            // Mostrar loading
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
            submitBtn.disabled = true;
            
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
        });
    });
    </script>
</body>
</html>

<?php
// Función para construir URLs de paginación
function buildPaginationUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return '?' . http_build_query($params);
}
?>