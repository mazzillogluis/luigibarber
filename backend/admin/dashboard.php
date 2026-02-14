<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está autenticado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../api/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Obtener estadísticas
$stats = [];
$query = "SELECT COUNT(*) as total FROM citas";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_citas'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$query = "SELECT COUNT(*) as total FROM citas WHERE estado = 'registrada'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['citas_pendientes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$query = "SELECT COUNT(*) as total FROM usuarios WHERE rol = 'barbero' AND estado = 'activo'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_barberos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Obtener citas recientes
$query = "SELECT c.*, u.nombre as barbero_nombre 
          FROM citas c 
          LEFT JOIN usuarios u ON c.barbero_id = u.id 
          ORDER BY c.fecha_registro DESC 
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$citas_recientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Barbería Futura</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/responsive.css">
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
        
        .admin-nav ul {
            list-style: none;
        }
        
        .admin-nav li {
            margin-bottom: 10px;
        }
        
        .admin-nav a {
            display: block;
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(108, 99, 255, 0.3);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--gradient);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin: 10px 0;
        }
        
        .stat-label {
            color: #aaa;
            font-size: 0.9rem;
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
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid rgba(108, 99, 255, 0.2);
        }
        
        th {
            background: rgba(108, 99, 255, 0.1);
            color: var(--accent-color);
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-registrada { background: rgba(108, 99, 255, 0.2); color: var(--primary-color); }
        .status-confirmada { background: rgba(0, 212, 255, 0.2); color: var(--accent-color); }
        .status-completada { background: rgba(0, 255, 157, 0.2); color: var(--neon-green); }
        .status-cancelada { background: rgba(255, 107, 139, 0.2); color: var(--secondary-color); }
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
                    <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="manage_users.php"><i class="fas fa-users"></i> Usuarios</a></li>
                    <li><a href="manage_appointments.php"><i class="fas fa-calendar-alt"></i> Citas</a></li>
                    <li><a href="manage_schedules.php"><i class="fas fa-clock"></i> Horarios</a></li>
                    <li><a href="manage_services.php"><i class="fas fa-cut"></i> Servicios</a></li>
                    <li><a href="../api/logout.php"><i class="fas fa-sign-out-alt"></i> Salir</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Contenido Principal -->
        <main class="admin-main">
            <h1>Panel de Administración</h1>
            <p class="tagline">Bienvenido, <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
            
            <!-- Estadísticas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-calendar-alt fa-2x"></i>
                    <div class="stat-number"><?php echo $stats['total_citas']; ?></div>
                    <div class="stat-label">Citas Totales</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-clock fa-2x"></i>
                    <div class="stat-number"><?php echo $stats['citas_pendientes']; ?></div>
                    <div class="stat-label">Citas Pendientes</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-user-ninja fa-2x"></i>
                    <div class="stat-number"><?php echo $stats['total_barberos']; ?></div>
                    <div class="stat-label">Barberos Activos</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-chart-line fa-2x"></i>
                    <div class="stat-number">98%</div>
                    <div class="stat-label">Satisfacción</div>
                </div>
            </div>
            
            <!-- Citas Recientes -->
            <h2>Citas Recientes</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Barbero</th>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Servicio</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($citas_recientes as $cita): ?>
                        <tr>
                            <td>#<?php echo str_pad($cita['id'], 5, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo htmlspecialchars($cita['cliente_nombre']); ?></td>
                            <td><?php echo htmlspecialchars($cita['barbero_nombre'] ?? 'Sin asignar'); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></td>
                            <td><?php echo date('H:i', strtotime($cita['hora'])); ?></td>
                            <td><?php echo htmlspecialchars($cita['servicio']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $cita['estado']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $cita['estado'])); ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn-small"><i class="fas fa-edit"></i></button>
                                <button class="btn-small"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <script src="../../assets/js/main.js"></script>
</body>
</html>