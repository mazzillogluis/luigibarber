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

// Procesar acciones
$action = $_GET['action'] ?? '';
$user_id = $_GET['id'] ?? 0;

// Acción: Eliminar usuario
if ($action == 'delete' && $user_id > 0) {
    try {
        // No permitir eliminar al propio usuario administrador
        if ($user_id == $_SESSION['user_id']) {
            $error_msg = "No puedes eliminar tu propia cuenta.";
        } else {
            $query = "DELETE FROM usuarios WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $success_msg = "Usuario eliminado exitosamente.";
            } else {
                $error_msg = "Error al eliminar el usuario.";
            }
        }
    } catch(PDOException $e) {
        $error_msg = "Error: " . $e->getMessage();
    }
}

// Acción: Cambiar estado (activar/desactivar)
if ($action == 'toggle_status' && $user_id > 0) {
    try {
        // Obtener estado actual
        $query = "SELECT estado FROM usuarios WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        if ($user = $stmt->fetch()) {
            $new_status = ($user['estado'] == 'activo') ? 'inactivo' : 'activo';
            
            $query = "UPDATE usuarios SET estado = :estado WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':estado', $new_status);
            $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $success_msg = "Estado del usuario actualizado a " . $new_status;
            }
        }
    } catch(PDOException $e) {
        $error_msg = "Error: " . $e->getMessage();
    }
}

// Obtener lista de usuarios con paginación
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filtros
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Construir consulta base
$query = "SELECT * FROM usuarios WHERE 1=1";
$count_query = "SELECT COUNT(*) as total FROM usuarios WHERE 1=1";
$params = [];
$count_params = [];

if ($role_filter) {
    $query .= " AND rol = :role";
    $count_query .= " AND rol = :role";
    $params[':role'] = $role_filter;
    $count_params[':role'] = $role_filter;
}

if ($status_filter) {
    $query .= " AND estado = :status";
    $count_query .= " AND estado = :status";
    $params[':status'] = $status_filter;
    $count_params[':status'] = $status_filter;
}

// Ordenar
$order_by = $_GET['order_by'] ?? 'id';
$order_dir = $_GET['order_dir'] ?? 'DESC';
$query .= " ORDER BY $order_by $order_dir LIMIT :limit OFFSET :offset";

// Obtener total de usuarios para paginación
try {
    $stmt = $db->prepare($count_query);
    foreach ($count_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $total_users = $stmt->fetch()['total'];
    $total_pages = ceil($total_users / $limit);
} catch(PDOException $e) {
    $error_msg = "Error al contar usuarios: " . $e->getMessage();
}

// Obtener usuarios
$users = [];
try {
    $stmt = $db->prepare($query);
    
    // Bind de parámetros
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error_msg = "Error al cargar usuarios: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Barbería Futura</title>
    
    <!-- Incluir CSS del dashboard -->
    <style>
        <?php include __DIR__ . '/../../assets/css/style.css'; ?>
    </style>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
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
        
        /* Estilos específicos para gestión de usuarios */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 1.8rem;
            color: var(--accent-color);
            font-family: 'Orbitron', sans-serif;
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
        }
        
        .table-container {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 20px;
            overflow-x: auto;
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
        }
        
        th.sortable:hover {
            background: rgba(108, 99, 255, 0.2);
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid rgba(108, 99, 255, 0.2);
        }
        
        .role-badge, .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .role-admin { background: rgba(255, 107, 139, 0.2); color: var(--secondary-color); }
        .role-barbero { background: rgba(0, 212, 255, 0.2); color: var(--accent-color); }
        .role-cliente { background: rgba(108, 99, 255, 0.2); color: var(--primary-color); }
        
        .status-activo { background: rgba(0, 255, 157, 0.2); color: var(--neon-green); }
        .status-inactivo { background: rgba(255, 107, 139, 0.2); color: var(--secondary-color); }
        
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
        
        .action-toggle {
            background: rgba(108, 99, 255, 0.2);
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
        }
        
        .action-toggle:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            padding: 15px;
        }
        
        .pagination a, .pagination span {
            padding: 8px 12px;
            border-radius: 5px;
            text-decoration: none;
            color: var(--light-color);
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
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
        }
        
        .modal {
            background: var(--dark-color);
            border: 2px solid var(--primary-color);
            border-radius: 15px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-title {
            color: var(--accent-color);
            font-size: 1.5rem;
        }
        
        .close-modal {
            background: none;
            border: none;
            color: var(--light-color);
            font-size: 1.5rem;
            cursor: pointer;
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
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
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
                    <li><a href="manage_users.php" class="active"><i class="fas fa-users"></i> Usuarios</a></li>
                    <li><a href="manage_appointments.php"><i class="fas fa-calendar-alt"></i> Citas</a></li>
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
                    <i class="fas fa-users"></i> Gestión de Usuarios
                </h1>
                <button class="btn" onclick="openModal('add')">
                    <i class="fas fa-user-plus"></i> Nuevo Usuario
                </button>
            </div>
            
            <!-- Mensajes de éxito/error -->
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
            
            <!-- Filtros -->
            <div class="filters-container">
                <form method="GET" class="filters-form">
                    <div class="form-group">
                        <label for="role">Rol:</label>
                        <select id="role" name="role" onchange="this.form.submit()">
                            <option value="">Todos los roles</option>
                            <option value="admin" <?php echo ($role_filter == 'admin') ? 'selected' : ''; ?>>Administrador</option>
                            <option value="barbero" <?php echo ($role_filter == 'barbero') ? 'selected' : ''; ?>>Barbero</option>
                            <option value="cliente" <?php echo ($role_filter == 'cliente') ? 'selected' : ''; ?>>Cliente</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Estado:</label>
                        <select id="status" name="status" onchange="this.form.submit()">
                            <option value="">Todos los estados</option>
                            <option value="activo" <?php echo ($status_filter == 'activo') ? 'selected' : ''; ?>>Activo</option>
                            <option value="inactivo" <?php echo ($status_filter == 'inactivo') ? 'selected' : ''; ?>>Inactivo</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                        <a href="manage_users.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Tabla de usuarios -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th class="sortable" onclick="sortTable('id')">
                                ID <?php echo ($order_by == 'id') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th class="sortable" onclick="sortTable('nombre')">
                                Nombre <?php echo ($order_by == 'nombre') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th class="sortable" onclick="sortTable('rol')">
                                Rol <?php echo ($order_by == 'rol') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th>Especialidad</th>
                            <th class="sortable" onclick="sortTable('estado')">
                                Estado <?php echo ($order_by == 'estado') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th class="sortable" onclick="sortTable('fecha_registro')">
                                Registro <?php echo ($order_by == 'fecha_registro') ? ($order_dir == 'ASC' ? '↑' : '↓') : ''; ?>
                            </th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($users)): ?>
                            <?php foreach($users as $user): ?>
                                <tr>
                                    <td>#<?php echo str_pad($user['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($user['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['telefono'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['rol']; ?>">
                                            <?php 
                                            $role_names = [
                                                'admin' => 'Administrador',
                                                'barbero' => 'Barbero',
                                                'cliente' => 'Cliente'
                                            ];
                                            echo $role_names[$user['rol']] ?? $user['rol']; 
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['especialidad'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $user['estado']; ?>">
                                            <?php echo ucfirst($user['estado']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($user['fecha_registro'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn action-edit" 
                                                    onclick="openModal('edit', <?php echo $user['id']; ?>)"
                                                    title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <button class="action-btn action-toggle"
                                                    onclick="toggleStatus(<?php echo $user['id']; ?>, '<?php echo $user['nombre']; ?>', '<?php echo $user['estado']; ?>')"
                                                    title="<?php echo ($user['estado'] == 'activo') ? 'Desactivar' : 'Activar'; ?>">
                                                <i class="fas fa-<?php echo ($user['estado'] == 'activo') ? 'toggle-on' : 'toggle-off'; ?>"></i>
                                            </button>
                                            
                                            <button class="action-btn action-delete"
                                                    onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['nombre']); ?>')"
                                                    title="Eliminar"
                                                    <?php echo ($user['id'] == $_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 30px;">
                                    <i class="fas fa-users-slash" style="font-size: 3rem; color: var(--accent-color); margin-bottom: 15px; display: block;"></i>
                                    No se encontraron usuarios
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <!-- Paginación -->
                <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php if($page > 1): ?>
                        <a href="?page=<?php echo $page-1; ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </a>
                    <?php endif; ?>
                    
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if($i == $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if($page < $total_pages): ?>
                        <a href="?page=<?php echo $page+1; ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>">
                            Siguiente <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Modal para agregar/editar usuario -->
    <div id="userModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Nuevo Usuario</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            
            <form id="userForm" method="POST" action="save_user.php" class="user-form">
                <input type="hidden" id="userId" name="id" value="">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre">Nombre completo *</label>
                        <input type="text" id="nombre" name="nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Contraseña <?php echo '<span id="passwordNote">(dejar en blanco para no cambiar)</span>'; ?></label>
                        <input type="password" id="password" name="password">
                    </div>
                    
                    <div class="form-group">
                        <label for="telefono">Teléfono</label>
                        <input type="tel" id="telefono" name="telefono">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="rol">Rol *</label>
                        <select id="rol" name="rol" required onchange="toggleSpecialtyField()">
                            <option value="">Seleccionar rol</option>
                            <option value="admin">Administrador</option>
                            <option value="barbero">Barbero</option>
                            <option value="cliente">Cliente</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="specialtyGroup" style="display: none;">
                        <label for="especialidad">Especialidad</label>
                        <input type="text" id="especialidad" name="especialidad" placeholder="Ej: Cortes Modernos">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancelar</button>
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    // Funciones JavaScript
    function sortTable(column) {
        const urlParams = new URLSearchParams(window.location.search);
        let orderDir = 'ASC';
        
        if(urlParams.get('order_by') === column) {
            orderDir = urlParams.get('order_dir') === 'ASC' ? 'DESC' : 'ASC';
        }
        
        urlParams.set('order_by', column);
        urlParams.set('order_dir', orderDir);
        
        window.location.href = `?${urlParams.toString()}`;
    }
    
    function openModal(action, userId = null) {
        const modal = document.getElementById('userModal');
        const modalTitle = document.getElementById('modalTitle');
        const form = document.getElementById('userForm');
        const passwordNote = document.getElementById('passwordNote');
        
        // Configurar modal según acción
        if(action === 'add') {
            modalTitle.textContent = 'Nuevo Usuario';
            form.reset();
            document.getElementById('userId').value = '';
            document.getElementById('estado').value = 'activo';
            passwordNote.textContent = '';
            document.getElementById('password').required = true;
        } else if(action === 'edit' && userId) {
            modalTitle.textContent = 'Editar Usuario';
            document.getElementById('userId').value = userId;
            passwordNote.textContent = '(dejar en blanco para no cambiar)';
            document.getElementById('password').required = false;
            
            // Cargar datos del usuario
            fetch(`get_user.php?id=${userId}`)
                .then(response => response.json())
                .then(user => {
                    document.getElementById('nombre').value = user.nombre || '';
                    document.getElementById('email').value = user.email || '';
                    document.getElementById('telefono').value = user.telefono || '';
                    document.getElementById('rol').value = user.rol || '';
                    document.getElementById('especialidad').value = user.especialidad || '';
                    document.getElementById('estado').value = user.estado || 'activo';
                    
                    toggleSpecialtyField();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar datos del usuario');
                });
        }
        
        modal.style.display = 'flex';
    }
    
    function closeModal() {
        document.getElementById('userModal').style.display = 'none';
    }
    
    function toggleSpecialtyField() {
        const role = document.getElementById('rol').value;
        const specialtyGroup = document.getElementById('specialtyGroup');
        
        if(role === 'barbero') {
            specialtyGroup.style.display = 'block';
            document.getElementById('especialidad').required = true;
        } else {
            specialtyGroup.style.display = 'none';
            document.getElementById('especialidad').required = false;
        }
    }
    
    function toggleStatus(userId, userName, currentStatus) {
        const newStatus = currentStatus === 'activo' ? 'inactivo' : 'activo';
        const action = newStatus === 'activo' ? 'activar' : 'desactivar';
        
        if(confirm(`¿Estás seguro de ${action} al usuario "${userName}"?`)) {
            window.location.href = `?action=toggle_status&id=${userId}`;
        }
    }
    
    function confirmDelete(userId, userName) {
        if(confirm(`¿Estás seguro de eliminar al usuario "${userName}"?\nEsta acción no se puede deshacer.`)) {
            window.location.href = `?action=delete&id=${userId}`;
        }
    }
    
    // Cerrar modal con ESC
    document.addEventListener('keydown', function(e) {
        if(e.key === 'Escape') {
            closeModal();
        }
    });
    
    // Cerrar modal al hacer clic fuera
    document.getElementById('userModal').addEventListener('click', function(e) {
        if(e.target === this) {
            closeModal();
        }
    });
    </script>
</body>
</html>