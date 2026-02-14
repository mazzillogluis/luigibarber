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
$schedule_id = $_GET['id'] ?? 0;

// Acción: Eliminar horario
if ($action == 'delete' && $schedule_id > 0) {
    try {
        $query = "DELETE FROM horarios_barberos WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $schedule_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $_SESSION['success_msg'] = "Horario eliminado exitosamente.";
        } else {
            $_SESSION['error_msg'] = "Error al eliminar el horario.";
        }
    } catch(PDOException $e) {
        $_SESSION['error_msg'] = "Error: " . $e->getMessage();
    }
    
    header("Location: manage_schedules.php");
    exit();
}

// Obtener barberos activos
$barbers = [];
try {
    $query = "SELECT id, nombre FROM usuarios WHERE rol = 'barbero' AND estado = 'activo' ORDER BY nombre";
    $stmt = $db->query($query);
    $barbers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error_msg = "Error al cargar barberos: " . $e->getMessage();
}

// Obtener horarios
$schedules = [];
try {
    $query = "SELECT h.*, u.nombre as barbero_nombre 
              FROM horarios_barberos h 
              JOIN usuarios u ON h.barbero_id = u.id 
              ORDER BY u.nombre, FIELD(h.dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), h.hora_inicio";
    $stmt = $db->query($query);
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error_msg = "Error al cargar horarios: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Horarios - Barbería Futura</title>
    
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
        
        /* Estilos específicos para horarios */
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
            max-width: 500px;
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
        
        .user-form {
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
        
        /* Estilos específicos para horarios */
        .schedule-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .barber-schedule {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        .barber-schedule:hover {
            border-color: var(--accent-color);
            transform: translateY(-3px);
        }
        
        .barber-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(108, 99, 255, 0.2);
        }
        
        .barber-name {
            color: var(--accent-color);
            font-size: 1.2rem;
            font-weight: 600;
        }
        
        .schedule-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .schedule-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .schedule-item:hover {
            background: rgba(108, 99, 255, 0.1);
        }
        
        .schedule-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .day-badge {
            padding: 5px 10px;
            border-radius: 4px;
            background: rgba(0, 212, 255, 0.2);
            color: var(--accent-color);
            font-size: 0.8rem;
            font-weight: 600;
            min-width: 80px;
            text-align: center;
        }
        
        .time-range {
            color: var(--light-color);
            font-family: monospace;
            font-size: 0.9rem;
        }
        
        .no-schedule {
            text-align: center;
            padding: 20px;
            color: #aaa;
            font-style: italic;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .action-btn {
            padding: 5px 10px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 35px;
            height: 35px;
            font-size: 0.9rem;
        }
        
        .action-edit {
            background: rgba(0, 212, 255, 0.2);
            color: var(--accent-color);
            border: 1px solid var(--accent-color);
        }
        
        .action-edit:hover {
            background: var(--accent-color);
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
        
        .day-selector {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .day-option {
            padding: 10px;
            text-align: center;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .day-option:hover {
            background: rgba(108, 99, 255, 0.2);
        }
        
        .day-option.selected {
            background: var(--gradient);
            color: white;
            border-color: transparent;
        }
        
        .time-inputs {
            display: flex;
            gap: 10px;
            align-items: center;
            justify-content: center;
        }
        
        .time-inputs input {
            width: 100px;
            text-align: center;
        }
        
        .time-separator {
            color: var(--accent-color);
            font-weight: bold;
        }
        
        .bulk-schedule {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        small {
            color: #aaa;
            font-size: 0.85rem;
            margin-top: 5px;
            display: block;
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
                    <li><a href="manage_schedules.php" class="active"><i class="fas fa-clock"></i> Horarios</a></li>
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
                    <i class="fas fa-clock"></i> Gestión de Horarios
                </h1>
                <button class="btn" onclick="openBulkScheduleModal()">
                    <i class="fas fa-calendar-plus"></i> Asignar Horarios Masivos
                </button>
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
            
            <!-- Agregar horario individual -->
            <div class="filters-container">
                <h3 style="margin-top: 0; color: var(--accent-color);">
                    <i class="fas fa-plus-circle"></i> Agregar Horario Individual
                </h3>
                <form method="POST" action="save_schedule.php" class="filters-form">
                    <div class="form-group">
                        <label for="barbero_id">Barbero:</label>
                        <select id="barbero_id" name="barbero_id" required>
                            <option value="">Seleccionar barbero</option>
                            <?php foreach($barbers as $barber): ?>
                                <option value="<?php echo $barber['id']; ?>">
                                    <?php echo htmlspecialchars($barber['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="dia_semana">Día de la semana:</label>
                        <select id="dia_semana" name="dia_semana" required>
                            <option value="">Seleccionar día</option>
                            <option value="Lunes">Lunes</option>
                            <option value="Martes">Martes</option>
                            <option value="Miércoles">Miércoles</option>
                            <option value="Jueves">Jueves</option>
                            <option value="Viernes">Viernes</option>
                            <option value="Sábado">Sábado</option>
                            <option value="Domingo">Domingo</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Horario:</label>
                        <div class="time-inputs">
                            <input type="time" id="hora_inicio" name="hora_inicio" required 
                                   min="09:00" max="20:00" value="09:00">
                            <span class="time-separator">a</span>
                            <input type="time" id="hora_fin" name="hora_fin" required 
                                   min="09:00" max="21:00" value="18:00">
                        </div>
                        <small>Horario de atención: 9:00 - 21:00</small>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">
                            <i class="fas fa-save"></i> Guardar Horario
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Lista de horarios por barbero -->
            <h2 style="margin-top: 30px; color: var(--accent-color);">
                <i class="fas fa-list-alt"></i> Horarios Asignados
            </h2>
            
            <?php if(empty($barbers)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i> No hay barberos activos registrados.
                    <a href="manage_users.php" class="btn btn-secondary" style="margin-left: 10px;">
                        <i class="fas fa-user-plus"></i> Agregar Barbero
                    </a>
                </div>
            <?php else: ?>
                <div class="schedule-grid">
                    <?php 
                    // Agrupar horarios por barbero
                    $schedules_by_barber = [];
                    foreach($schedules as $schedule) {
                        $barbero_id = $schedule['barbero_id'];
                        if(!isset($schedules_by_barber[$barbero_id])) {
                            $schedules_by_barber[$barbero_id] = [
                                'barbero_nombre' => $schedule['barbero_nombre'],
                                'schedules' => []
                            ];
                        }
                        $schedules_by_barber[$barbero_id]['schedules'][] = $schedule;
                    }
                    
                    // Mostrar barberos con y sin horarios
                    foreach($barbers as $barber):
                        $barber_id = $barber['id'];
                        $has_schedules = isset($schedules_by_barber[$barber_id]);
                    ?>
                        <div class="barber-schedule">
                            <div class="barber-header">
                                <div class="barber-name">
                                    <i class="fas fa-user-ninja"></i> 
                                    <?php echo htmlspecialchars($barber['nombre']); ?>
                                </div>
                                <button class="btn btn-secondary" 
                                        onclick="openBarberScheduleModal(<?php echo $barber_id; ?>, '<?php echo htmlspecialchars($barber['nombre']); ?>')">
                                    <i class="fas fa-plus"></i> Agregar
                                </button>
                            </div>
                            
                            <div class="schedule-list">
                                <?php if($has_schedules && !empty($schedules_by_barber[$barber_id]['schedules'])): ?>
                                    <?php foreach($schedules_by_barber[$barber_id]['schedules'] as $schedule): ?>
                                        <div class="schedule-item">
                                            <div class="schedule-info">
                                                <span class="day-badge"><?php echo $schedule['dia_semana']; ?></span>
                                                <span class="time-range">
                                                    <?php echo substr($schedule['hora_inicio'], 0, 5); ?> - 
                                                    <?php echo substr($schedule['hora_fin'], 0, 5); ?>
                                                </span>
                                            </div>
                                            <div class="action-buttons">
                                                <button class="action-btn action-edit"
                                                        onclick="editSchedule(<?php echo $schedule['id']; ?>)"
                                                        title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="action-btn action-delete"
                                                        onclick="confirmDeleteSchedule(<?php echo $schedule['id']; ?>, '<?php echo $schedule['dia_semana']; ?>')"
                                                        title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="no-schedule">
                                        <i class="far fa-clock fa-2x"></i><br>
                                        <p>No tiene horarios asignados</p>
                                        <button class="btn btn-small" 
                                                onclick="openBarberScheduleModal(<?php echo $barber_id; ?>, '<?php echo htmlspecialchars($barber['nombre']); ?>')">
                                            <i class="fas fa-plus"></i> Agregar primer horario
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Modal para horarios masivos -->
    <div id="bulkScheduleModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">
                    <i class="fas fa-calendar-plus"></i> Asignar Horarios Masivos
                </h2>
                <button class="close-modal" onclick="closeBulkScheduleModal()">&times;</button>
            </div>
            
            <form method="POST" action="save_bulk_schedule.php" class="user-form">
                <div class="form-group">
                    <label for="bulk_barberos">Barberos:</label>
                    <select id="bulk_barberos" name="barbero_ids[]" multiple required style="height: 150px;">
                        <?php foreach($barbers as $barber): ?>
                            <option value="<?php echo $barber['id']; ?>">
                                <?php echo htmlspecialchars($barber['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small>Mantén presionada la tecla Ctrl (Cmd en Mac) para seleccionar múltiples barberos</small>
                </div>
                
                <div class="form-group">
                    <label>Días de la semana:</label>
                    <div class="day-selector">
                        <?php 
                        $dias_semana = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
                        foreach($dias_semana as $dia): 
                        ?>
                            <div class="day-option" onclick="toggleDaySelection(this)">
                                <input type="checkbox" name="dias_semana[]" value="<?php echo $dia; ?>" style="display: none;">
                                <?php echo $dia; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Horario:</label>
                    <div class="time-inputs">
                        <input type="time" id="bulk_hora_inicio" name="hora_inicio" required 
                               min="09:00" max="20:00" value="09:00">
                        <span class="time-separator">a</span>
                        <input type="time" id="bulk_hora_fin" name="hora_fin" required 
                               min="09:00" max="21:00" value="18:00">
                    </div>
                    <small>Horario de atención: 9:00 - 21:00</small>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeBulkScheduleModal()">
                        Cancelar
                    </button>
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Asignar Horarios
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para horario de barbero específico -->
    <div id="barberScheduleModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title" id="barberModalTitle">Agregar Horario</h2>
                <button class="close-modal" onclick="closeBarberScheduleModal()">&times;</button>
            </div>
            
            <form method="POST" action="save_schedule.php" class="user-form">
                <input type="hidden" id="modal_barbero_id" name="barbero_id">
                
                <div class="form-group">
                    <label for="modal_dia_semana">Día de la semana:</label>
                    <select id="modal_dia_semana" name="dia_semana" required>
                        <option value="">Seleccionar día</option>
                        <option value="Lunes">Lunes</option>
                        <option value="Martes">Martes</option>
                        <option value="Miércoles">Miércoles</option>
                        <option value="Jueves">Jueves</option>
                        <option value="Viernes">Viernes</option>
                        <option value="Sábado">Sábado</option>
                        <option value="Domingo">Domingo</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Horario:</label>
                    <div class="time-inputs">
                        <input type="time" id="modal_hora_inicio" name="hora_inicio" required 
                               min="09:00" max="20:00" value="09:00">
                        <span class="time-separator">a</span>
                        <input type="time" id="modal_hora_fin" name="hora_fin" required 
                               min="09:00" max="21:00" value="18:00">
                    </div>
                    <small>Horario de atención: 9:00 - 21:00</small>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeBarberScheduleModal()">
                        Cancelar
                    </button>
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Guardar Horario
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    // Funciones JavaScript para horarios
    function openBulkScheduleModal() {
        document.getElementById('bulkScheduleModal').style.display = 'flex';
    }
    
    function closeBulkScheduleModal() {
        document.getElementById('bulkScheduleModal').style.display = 'none';
    }
    
    function openBarberScheduleModal(barberoId, barberoNombre) {
        document.getElementById('barberModalTitle').textContent = 'Agregar Horario - ' + barberoNombre;
        document.getElementById('modal_barbero_id').value = barberoId;
        
        // Resetear formulario
        document.getElementById('modal_dia_semana').value = '';
        document.getElementById('modal_hora_inicio').value = '09:00';
        document.getElementById('modal_hora_fin').value = '18:00';
        
        document.getElementById('barberScheduleModal').style.display = 'flex';
    }
    
    function closeBarberScheduleModal() {
        document.getElementById('barberScheduleModal').style.display = 'none';
    }
    
    function toggleDaySelection(element) {
        const checkbox = element.querySelector('input[type="checkbox"]');
        checkbox.checked = !checkbox.checked;
        element.classList.toggle('selected', checkbox.checked);
    }
    
    function editSchedule(scheduleId) {
        // En una versión futura, esto cargaría el formulario con los datos del horario
        alert('Para editar un horario, elimínalo y créalo nuevamente.\nEsta funcionalidad estará disponible en la próxima actualización.');
    }
    
    function confirmDeleteSchedule(scheduleId, dayName) {
        if(confirm(`¿Estás seguro de eliminar el horario del ${dayName}?\nEsta acción no se puede deshacer.`)) {
            window.location.href = `?action=delete&id=${scheduleId}`;
        }
    }
    
    // Validar que hora_fin sea mayor que hora_inicio
    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const horaInicio = form.querySelector('input[name="hora_inicio"]');
                const horaFin = form.querySelector('input[name="hora_fin"]');
                
                if (horaInicio && horaFin) {
                    const inicio = horaInicio.value;
                    const fin = horaFin.value;
                    
                    if (inicio && fin && inicio >= fin) {
                        e.preventDefault();
                        alert('La hora de fin debe ser mayor que la hora de inicio');
                        horaFin.focus();
                    }
                }
            });
        });
    });
    
    // Cerrar modales con ESC
    document.addEventListener('keydown', function(e) {
        if(e.key === 'Escape') {
            closeBulkScheduleModal();
            closeBarberScheduleModal();
        }
    });
    
    // Cerrar modales al hacer clic fuera
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if(e.target === this) {
                this.style.display = 'none';
            }
        });
    });
    </script>
</body>
</html>