<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Verificar si el usuario está autenticado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../api/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Variables para mensajes
$success_msg = '';
$error_msg = '';

// Manejar mensajes de sesión
if (isset($_SESSION['success_msg'])) {
    $success_msg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

if (isset($_SESSION['error_msg'])) {
    $error_msg = $_SESSION['error_msg'];
    unset($_SESSION['error_msg']);
}

// Procesar acciones
$action = $_GET['action'] ?? '';
$service_id = $_GET['id'] ?? 0;

// Obtener parámetros de filtrado
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$categoria_filter = $_GET['categoria'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search_query = $_GET['search'] ?? '';

// Construir consulta base
$query = "SELECT * FROM servicios WHERE 1=1";
$count_query = "SELECT COUNT(*) as total FROM servicios WHERE 1=1";

$params = [];
$count_params = [];

// Aplicar filtros
if ($categoria_filter && $categoria_filter != 'all') {
    $query .= " AND categoria = :categoria";
    $count_query .= " AND categoria = :categoria";
    $params[':categoria'] = $categoria_filter;
    $count_params[':categoria'] = $categoria_filter;
}

if ($status_filter && $status_filter != 'all') {
    if ($status_filter == 'activo') {
        $query .= " AND activo = 1";
        $count_query .= " AND activo = 1";
    } else {
        $query .= " AND activo = 0";
        $count_query .= " AND activo = 0";
    }
}

if ($search_query) {
    $query .= " AND (nombre LIKE :search OR descripcion LIKE :search OR categoria LIKE :search)";
    $count_query .= " AND (nombre LIKE :search OR descripcion LIKE :search OR categoria LIKE :search)";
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
    $total_services = $stmt->fetch()['total'];
    $total_pages = ceil($total_services / $limit);
} catch(PDOException $e) {
    $error_msg = "Error al contar servicios: " . $e->getMessage();
}

// Ordenamiento
$order_by = $_GET['order_by'] ?? 'nombre';
$order_dir = $_GET['order_dir'] ?? 'ASC';
$allowed_columns = ['id', 'nombre', 'precio', 'duracion', 'categoria', 'activo'];
$order_by = in_array($order_by, $allowed_columns) ? $order_by : 'nombre';
$order_dir = $order_dir === 'DESC' ? 'DESC' : 'ASC';

$query .= " ORDER BY $order_by $order_dir LIMIT :limit OFFSET :offset";

// Obtener servicios
$services = [];
try {
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error_msg = "Error al cargar servicios: " . $e->getMessage();
}

// Obtener categorías únicas para filtro
$categories = [];
try {
    $query = "SELECT DISTINCT categoria FROM servicios WHERE categoria IS NOT NULL AND categoria != '' ORDER BY categoria";
    $stmt = $db->query($query);
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
} catch(PDOException $e) {
    // Error no crítico
}

// Obtener estadísticas
$stats = [];
try {
    // Total servicios
    $query = "SELECT COUNT(*) as total FROM servicios";
    $stmt = $db->query($query);
    $stats['total'] = $stmt->fetch()['total'];
    
    // Servicios activos
    $query = "SELECT COUNT(*) as total FROM servicios WHERE activo = 1";
    $stmt = $db->query($query);
    $stats['activos'] = $stmt->fetch()['total'];
    
    // Servicios inactivos
    $query = "SELECT COUNT(*) as total FROM servicios WHERE activo = 0";
    $stmt = $db->query($query);
    $stats['inactivos'] = $stmt->fetch()['total'];
    
    // Ingresos potenciales mensuales
    $query = "SELECT AVG(precio) as promedio_precio FROM servicios WHERE activo = 1";
    $stmt = $db->query($query);
    $stats['promedio_precio'] = $stmt->fetch()['promedio_precio'] ?? 0;
    
    // Categorías distintas
    $query = "SELECT COUNT(DISTINCT categoria) as total FROM servicios WHERE categoria IS NOT NULL";
    $stmt = $db->query($query);
    $stats['categorias'] = $stmt->fetch()['total'];
    
} catch(PDOException $e) {
    // Error no crítico para estadísticas
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Servicios - Barbería Futura</title>
    
    <!-- Incluir CSS base -->
    <style>
        <?php 
        // Intentar incluir el CSS base
        $css_path = __DIR__ . '/../../assets/css/style.css';
        if (file_exists($css_path)) {
            include $css_path;
        }
        ?>
    </style>
    
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
        
        /* Estilos específicos para servicios */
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
        
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .service-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            border-radius: 10px;
            padding: 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .service-card:hover {
            transform: translateY(-5px);
            border-color: var(--accent-color);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.2);
        }
        
        .service-card.inactive {
            opacity: 0.7;
            filter: grayscale(30%);
        }
        
        .service-card.inactive:hover {
            opacity: 0.9;
            filter: grayscale(0%);
        }
        
        .service-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .service-title {
            color: var(--accent-color);
            font-size: 1.3rem;
            font-weight: 600;
            margin: 0;
            flex: 1;
        }
        
        .service-status {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-active {
            background: rgba(0, 255, 157, 0.2);
            color: var(--neon-green);
            border: 1px solid var(--neon-green);
        }
        
        .status-inactive {
            background: rgba(255, 107, 139, 0.2);
            color: var(--secondary-color);
            border: 1px solid var(--secondary-color);
        }
        
        .service-price {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 10px 0;
        }
        
        .service-price span {
            font-size: 1rem;
            color: #aaa;
        }
        
        .service-duration {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: rgba(0, 212, 255, 0.1);
            color: var(--accent-color);
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .service-category {
            display: inline-block;
            background: rgba(108, 99, 255, 0.1);
            color: var(--primary-color);
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.8rem;
            margin-bottom: 15px;
        }
        
        .service-description {
            color: #ccc;
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 20px;
            min-height: 60px;
        }
        
        .service-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
            border-top: 1px solid rgba(108, 99, 255, 0.2);
            padding-top: 15px;
        }
        
        .action-btn {
            padding: 6px 12px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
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
        
        .action-toggle {
            background: rgba(0, 255, 157, 0.2);
            color: var(--neon-green);
            border: 1px solid var(--neon-green);
        }
        
        .action-toggle:hover {
            background: var(--neon-green);
            color: var(--dark-color);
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
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 30px;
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
        
        .service-form {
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
        
        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #aaa;
            grid-column: 1 / -1;
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            display: block;
            color: var(--accent-color);
        }
        
        .category-filter {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }
        
        .category-filter-btn {
            padding: 6px 12px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            color: var(--light-color);
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        
        .category-filter-btn.active {
            background: var(--gradient);
            color: white;
            border-color: transparent;
        }
        
        .category-filter-btn:hover:not(.active) {
            background: rgba(108, 99, 255, 0.2);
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
        
        .table-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .price-tag {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--gradient);
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .service-popularity {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 10px;
            font-size: 0.8rem;
            color: #aaa;
        }
        
        .stars {
            color: #FFD700;
        }
        
        .featured-badge {
            position: absolute;
            top: 15px;
            left: -5px;
            background: var(--secondary-color);
            color: white;
            padding: 5px 15px;
            font-size: 0.8rem;
            font-weight: 600;
            border-radius: 0 5px 5px 0;
            box-shadow: 2px 2px 5px rgba(0,0,0,0.2);
        }
        
        .featured-badge:before {
            content: '';
            position: absolute;
            left: 0;
            bottom: -5px;
            border-left: 5px solid transparent;
            border-right: 0 solid transparent;
            border-top: 5px solid darken(#FF6B8B, 20%);
        }
        
        .quick-actions {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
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
                    <li><a href="manage_appointments.php"><i class="fas fa-calendar-alt"></i> Citas</a></li>
                    <li><a href="manage_schedules.php"><i class="fas fa-clock"></i> Horarios</a></li>
                    <li><a href="manage_services.php" class="active"><i class="fas fa-cut"></i> Servicios</a></li>
                    <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Salir</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Contenido Principal -->
        <main class="admin-main">
            <!-- Encabezado -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-cut"></i> Gestión de Servicios
                </h1>
                <div class="quick-actions">
                    <button class="btn" onclick="openServiceModal()">
                        <i class="fas fa-plus"></i> Nuevo Servicio
                    </button>
                    <button class="btn btn-secondary" onclick="exportServices()">
                        <i class="fas fa-file-export"></i> Exportar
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
                        <i class="fas fa-cut"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                    <div class="stat-label">Total Servicios</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['activos'] ?? 0; ?></div>
                    <div class="stat-label">Servicios Activos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['inactivos'] ?? 0; ?></div>
                    <div class="stat-label">Servicios Inactivos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['categorias'] ?? 0; ?></div>
                    <div class="stat-label">Categorías</div>
                </div>
            </div>
            
            <!-- Filtros -->
            <div class="filters-container">
                <form method="GET" class="filters-form" id="filterForm">
                    <div class="form-group search-box">
                        <label for="search">Buscar:</label>
                        <i class="fas fa-search"></i>
                        <input type="text" id="search" name="search" 
                               value="<?php echo htmlspecialchars($search_query); ?>"
                               placeholder="Nombre, descripción o categoría...">
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria">Categoría:</label>
                        <select id="categoria" name="categoria">
                            <option value="all" <?php echo ($categoria_filter == 'all' || $categoria_filter == '') ? 'selected' : ''; ?>>Todas las categorías</option>
                            <?php foreach($categories as $category): ?>
                                <option value="<?php echo htmlspecialchars($category); ?>" 
                                        <?php echo ($categoria_filter == $category) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Estado:</label>
                        <select id="status" name="status">
                            <option value="all" <?php echo ($status_filter == 'all' || $status_filter == '') ? 'selected' : ''; ?>>Todos los estados</option>
                            <option value="activo" <?php echo ($status_filter == 'activo') ? 'selected' : ''; ?>>Solo activos</option>
                            <option value="inactivo" <?php echo ($status_filter == 'inactivo') ? 'selected' : ''; ?>>Solo inactivos</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">
                            <i class="fas fa-filter"></i> Aplicar Filtros
                        </button>
                        <a href="manage_services.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Filtros rápidos por categoría -->
            <?php if(!empty($categories)): ?>
            <div class="category-filter">
                <button class="category-filter-btn <?php echo (!$categoria_filter || $categoria_filter == 'all') ? 'active' : ''; ?>" 
                        onclick="filterByCategory('all')">
                    Todas
                </button>
                <?php foreach($categories as $category): ?>
                    <button class="category-filter-btn <?php echo ($categoria_filter == $category) ? 'active' : ''; ?>" 
                            onclick="filterByCategory('<?php echo htmlspecialchars($category); ?>')">
                        <?php echo htmlspecialchars($category); ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- Filtros rápidos por estado -->
            <div class="status-filter">
                <button class="status-filter-btn <?php echo (!$status_filter || $status_filter == 'all') ? 'active' : ''; ?>" 
                        onclick="filterByStatus('all')">
                    Todos
                </button>
                <button class="status-filter-btn <?php echo ($status_filter == 'activo') ? 'active' : ''; ?>" 
                        onclick="filterByStatus('activo')">
                    Activos
                </button>
                <button class="status-filter-btn <?php echo ($status_filter == 'inactivo') ? 'active' : ''; ?>" 
                        onclick="filterByStatus('inactivo')">
                    Inactivos
                </button>
            </div>
            
            <!-- Vista de servicios -->
            <div class="table-actions">
                <div>
                    Mostrando <?php echo count($services); ?> de <?php echo $total_services; ?> servicios
                </div>
                <div>
                    <button class="btn btn-small" onclick="toggleAllServices()">
                        <i class="fas fa-toggle-on"></i> Activar/Desactivar Todos
                    </button>
                </div>
            </div>
            
            <!-- Grid de servicios -->
            <div class="services-grid">
                <?php if(!empty($services)): ?>
                    <?php foreach($services as $service): ?>
                        <div class="service-card <?php echo (!$service['activo']) ? 'inactive' : ''; ?>">
                            <?php if($service['precio'] > 50): ?>
                                <div class="featured-badge">POPULAR</div>
                            <?php endif; ?>
                            
                            <div class="service-header">
                                <h3 class="service-title">
                                    <i class="fas fa-<?php 
                                        $icons = [
                                            'Corte' => 'scissors',
                                            'Barba' => 'user-tie',
                                            'Tratamiento' => 'spa',
                                            'Combo' => 'stars',
                                            'Cuidado' => 'spray-can'
                                        ];
                                        echo $icons[$service['categoria']] ?? 'cut';
                                    ?>"></i>
                                    <?php echo htmlspecialchars($service['nombre']); ?>
                                </h3>
                                <span class="service-status status-<?php echo $service['activo'] ? 'active' : 'inactive'; ?>">
                                    <?php echo $service['activo'] ? 'Activo' : 'Inactivo'; ?>
                                </span>
                            </div>
                            
                            <?php if($service['categoria']): ?>
                                <span class="service-category">
                                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($service['categoria']); ?>
                                </span>
                            <?php endif; ?>
                            
                            <div class="service-duration">
                                <i class="fas fa-clock"></i> <?php echo $service['duracion']; ?> min
                            </div>
                            
                            <div class="service-price">
                                $<?php echo number_format($service['precio'], 2); ?>
                                <span>MXN</span>
                            </div>
                            
                            <?php if($service['descripcion']): ?>
                                <div class="service-description">
                                    <?php echo nl2br(htmlspecialchars($service['descripcion'])); ?>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Popularidad simulada -->
                            <div class="service-popularity">
                                <span class="stars">
                                    <?php 
                                    $rating = min(5, ceil($service['precio'] / 10));
                                    for($i = 1; $i <= 5; $i++): 
                                    ?>
                                        <i class="fas fa-star<?php echo ($i <= $rating) ? '' : '-o'; ?>"></i>
                                    <?php endfor; ?>
                                </span>
                                <span>(<?php echo rand(10, 100); ?> reservas)</span>
                            </div>
                            
                            <div class="service-actions">
                                <button class="action-btn action-view" 
                                        onclick="viewService(<?php echo $service['id']; ?>)"
                                        title="Ver detalles">
                                    <i class="fas fa-eye"></i>
                                </button>
                                
                                <button class="action-btn action-edit" 
                                        onclick="editService(<?php echo $service['id']; ?>)"
                                        title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                
                                <button class="action-btn action-toggle"
                                        onclick="toggleServiceStatus(<?php echo $service['id']; ?>, <?php echo $service['activo']; ?>)"
                                        title="<?php echo $service['activo'] ? 'Desactivar' : 'Activar'; ?>">
                                    <i class="fas fa-toggle-<?php echo $service['activo'] ? 'on' : 'off'; ?>"></i>
                                </button>
                                
                                <button class="action-btn action-delete"
                                        onclick="deleteService(<?php echo $service['id']; ?>, '<?php echo htmlspecialchars($service['nombre']); ?>')"
                                        title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-cut"></i>
                        <h3>No se encontraron servicios</h3>
                        <p>Intenta con otros filtros o crea un nuevo servicio</p>
                        <button class="btn" onclick="openServiceModal()">
                            <i class="fas fa-plus"></i> Crear Nuevo Servicio
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            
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
        </main>
    </div>
    
    <!-- Modal para agregar/editar servicio -->
    <div id="serviceModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Nuevo Servicio</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            
            <form id="serviceForm" method="POST" action="save_service.php" class="service-form">
                <input type="hidden" id="serviceId" name="id" value="">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre">Nombre del Servicio *</label>
                        <input type="text" id="nombre" name="nombre" required 
                               placeholder="Ej: Corte Futurista">
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria">Categoría *</label>
                        <select id="categoria" name="categoria" required>
                            <option value="">Seleccionar categoría</option>
                            <option value="Corte">Corte</option>
                            <option value="Barba">Barba</option>
                            <option value="Tratamiento">Tratamiento</option>
                            <option value="Combo">Combo</option>
                            <option value="Cuidado">Cuidado</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="precio">Precio (MXN) *</label>
                        <input type="number" id="precio" name="precio" required 
                               min="0" step="0.01" placeholder="0.00">
                    </div>
                    
                    <div class="form-group">
                        <label for="duracion">Duración (minutos) *</label>
                        <input type="number" id="duracion" name="duracion" required 
                               min="15" max="180" step="15" value="30">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="4" 
                              placeholder="Describe el servicio..."></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="activo">Estado</label>
                        <select id="activo" name="activo" required>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="orden">Orden de visualización</label>
                        <input type="number" id="orden" name="orden" 
                               min="1" max="100" value="1">
                        <small>Número para ordenar los servicios (1 = primero)</small>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="caracteristicas">Características (una por línea)</label>
                    <textarea id="caracteristicas" name="caracteristicas" rows="3" 
                              placeholder="Incluye herramienta láser
Técnica de vanguardia
Resultado garantizado"></textarea>
                    <small>Separa cada característica con una nueva línea</small>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">
                        Cancelar
                    </button>
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Guardar Servicio
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para ver detalles -->
    <div id="viewModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">Detalles del Servicio</h2>
                <button class="close-modal" onclick="closeViewModal()">&times;</button>
            </div>
            
            <div id="serviceDetails" class="appointment-details">
                <!-- Los detalles se cargarán aquí -->
            </div>
            
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeViewModal()">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
    
    <script>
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
        
        let newDir = 'ASC';
        if (currentOrder === column) {
            newDir = currentDir === 'ASC' ? 'DESC' : 'ASC';
        }
        
        url.searchParams.set('order_by', column);
        url.searchParams.set('order_dir', newDir);
        window.location.href = url.toString();
    }
    
    function filterByCategory(category) {
        const url = new URL(window.location.href);
        if (category === 'all') {
            url.searchParams.delete('categoria');
        } else {
            url.searchParams.set('categoria', category);
        }
        url.searchParams.set('page', 1);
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
    
    // Funciones de modal
    function openServiceModal(serviceId = null) {
        const modal = document.getElementById('serviceModal');
        const title = document.getElementById('modalTitle');
        const form = document.getElementById('serviceForm');
        
        if (serviceId) {
            title.textContent = 'Editar Servicio';
            document.getElementById('serviceId').value = serviceId;
            
            // Cargar datos del servicio
            fetch(`get_service.php?id=${serviceId}`)
                .then(response => {
                    if (!response.ok) throw new Error('Error en la respuesta');
                    return response.json();
                })
                .then(service => {
                    if (service.error) throw new Error(service.error);
                    
                    // Llenar formulario
                    document.getElementById('nombre').value = service.nombre || '';
                    document.getElementById('categoria').value = service.categoria || '';
                    document.getElementById('precio').value = service.precio || '';
                    document.getElementById('duracion').value = service.duracion || 30;
                    document.getElementById('descripcion').value = service.descripcion || '';
                    document.getElementById('activo').value = service.activo || 1;
                    document.getElementById('orden').value = service.orden || 1;
                    document.getElementById('caracteristicas').value = service.caracteristicas || '';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos del servicio: ' + error.message);
                    closeModal();
                });
        } else {
            title.textContent = 'Nuevo Servicio';
            form.reset();
            document.getElementById('serviceId').value = '';
            document.getElementById('activo').value = 1;
            document.getElementById('duracion').value = 30;
            document.getElementById('orden').value = 1;
        }
        
        modal.style.display = 'flex';
    }
    
    function closeModal() {
        document.getElementById('serviceModal').style.display = 'none';
    }
    
    // Funciones de gestión
    function viewService(serviceId) {
        const modal = document.getElementById('viewModal');
        const details = document.getElementById('serviceDetails');
        
        fetch(`get_service.php?id=${serviceId}`)
            .then(response => response.json())
            .then(service => {
                if (service.error) throw new Error(service.error);
                
                // Icono según categoría
                const categoryIcons = {
                    'Corte': 'scissors',
                    'Barba': 'user-tie',
                    'Tratamiento': 'spa',
                    'Combo': 'stars',
                    'Cuidado': 'spray-can',
                    'Otro': 'cut'
                };
                
                const icon = categoryIcons[service.categoria] || 'cut';
                
                let characteristicsHTML = '';
                if (service.caracteristicas) {
                    const characteristics = service.caracteristicas.split('\n').filter(c => c.trim());
                    characteristicsHTML = `
                        <div class="detail-row">
                            <div class="detail-label">Características:</div>
                            <div class="detail-value">
                                <ul style="margin: 0; padding-left: 20px;">
                                    ${characteristics.map(c => `<li>${escapeHtml(c)}</li>`).join('')}
                                </ul>
                            </div>
                        </div>
                    `;
                }
                
                details.innerHTML = `
                    <div class="detail-row">
                        <div class="detail-label">ID:</div>
                        <div class="detail-value">#${String(service.id).padStart(3, '0')}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Nombre:</div>
                        <div class="detail-value">
                            <i class="fas fa-${icon}"></i> 
                            <strong>${escapeHtml(service.nombre)}</strong>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Categoría:</div>
                        <div class="detail-value">
                            <span class="service-category">
                                <i class="fas fa-tag"></i> ${escapeHtml(service.categoria || 'Sin categoría')}
                            </span>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Precio:</div>
                        <div class="detail-value" style="font-size: 1.5rem; color: var(--primary-color); font-weight: bold;">
                            $${parseFloat(service.precio).toFixed(2)} MXN
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Duración:</div>
                        <div class="detail-value">
                            <span class="service-duration">
                                <i class="fas fa-clock"></i> ${service.duracion} minutos
                            </span>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Estado:</div>
                        <div class="detail-value">
                            <span class="service-status status-${service.activo ? 'active' : 'inactive'}">
                                ${service.activo ? 'Activo' : 'Inactivo'}
                            </span>
                        </div>
                    </div>
                    ${service.descripcion ? `
                    <div class="detail-row">
                        <div class="detail-label">Descripción:</div>
                        <div class="detail-value">${escapeHtml(service.descripcion)}</div>
                    </div>
                    ` : ''}
                    ${characteristicsHTML}
                    <div class="detail-row">
                        <div class="detail-label">Orden:</div>
                        <div class="detail-value">${service.orden || 1}</div>
                    </div>
                    <div class="modal-footer" style="margin-top: 20px; border-top: none; padding-top: 0;">
                        <button class="btn" onclick="editService(${service.id})">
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
                alert('Error al cargar los detalles del servicio: ' + error.message);
            });
    }
    
    function closeViewModal() {
        document.getElementById('viewModal').style.display = 'none';
    }
    
    function editService(serviceId) {
        closeViewModal();
        openServiceModal(serviceId);
    }
    
    function toggleServiceStatus(serviceId, currentStatus) {
        const action = currentStatus ? 'desactivar' : 'activar';
        
        if (!confirm(`¿Estás seguro de ${action} este servicio?`)) {
            return;
        }
        
        fetch(`toggle_service_status.php?id=${serviceId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Estado del servicio actualizado correctamente');
                    location.reload();
                } else {
                    alert('Error: ' + (data.error || 'No se pudo cambiar el estado'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error de conexión: ' + error.message);
            });
    }
    
    function toggleAllServices() {
        if (!confirm('¿Activar/Desactivar todos los servicios mostrados?\nEsta acción afectará solo a los servicios visibles con los filtros actuales.')) {
            return;
        }
        
        // En una implementación completa, esto haría una petición AJAX
        // Por ahora, mostramos un mensaje
        alert('Funcionalidad en desarrollo. En la versión completa esto cambiará el estado de todos los servicios visibles.');
    }
    
    function deleteService(serviceId, serviceName) {
        if (!confirm(`¿Estás seguro de eliminar el servicio "${serviceName}"?\nEsta acción no se puede deshacer.\n\nNota: Los servicios ya utilizados en citas no pueden ser eliminados.`)) {
            return;
        }
        
        fetch(`delete_service.php?id=${serviceId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Servicio eliminado correctamente');
                    location.reload();
                } else {
                    alert('Error: ' + (data.error || 'No se pudo eliminar el servicio'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error de conexión: ' + error.message);
            });
    }
    
    // Funciones de exportación
    function exportServices() {
        const params = new URLSearchParams({
            categoria: '<?php echo $categoria_filter; ?>',
            status: '<?php echo $status_filter; ?>',
            search: '<?php echo $search_query; ?>'
        });
        
        window.location.href = 'export_services.php?' + params.toString();
    }
    
    // Funciones de utilidad
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Inicialización
    document.addEventListener('DOMContentLoaded', function() {
        // Configurar autosubmit en algunos filtros
        document.getElementById('categoria').addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
        
        document.getElementById('status').addEventListener('change', function() {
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
        
        // Validar formulario de servicio
        document.getElementById('serviceForm').addEventListener('submit', function(e) {
            const precio = parseFloat(document.getElementById('precio').value);
            const duracion = parseInt(document.getElementById('duracion').value);
            
            if (precio < 0) {
                e.preventDefault();
                alert('El precio no puede ser negativo');
                document.getElementById('precio').focus();
                return;
            }
            
            if (duracion < 15 || duracion > 180) {
                e.preventDefault();
                alert('La duración debe estar entre 15 y 180 minutos');
                document.getElementById('duracion').focus();
                return;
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
        
        // Cerrar modales con ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                closeViewModal();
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