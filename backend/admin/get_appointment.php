<?php
require_once '../config/database.php';
requireAuth();

$db = new Database();
$conn = $db->getConnection();

$id = $_GET['id'] ?? 0;
$sql = "SELECT c.*, s.precio, s.descripcion, u.nombre as nombre_barbero, u.especialidad
        FROM citas c 
        LEFT JOIN servicios s ON c.servicio = s.nombre 
        LEFT JOIN usuarios u ON c.barbero_id = u.id 
        WHERE c.id = ?";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$cita = $stmt->get_result()->fetch_assoc();

if (!$cita) {
    header('Location: manage_appointments.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Cita #<?= $cita['id'] ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #f5f5f5; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #8B4513; margin-bottom: 20px; border-bottom: 3px solid #FFD700; padding-bottom: 10px; }
        .detail-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin: 20px 0; }
        .detail-item { padding: 15px; background: #f8f9fa; border-radius: 8px; }
        .detail-label { font-weight: bold; color: #8B4513; margin-bottom: 5px; }
        .detail-value { color: #333; }
        .status { display: inline-block; padding: 5px 15px; border-radius: 20px; font-weight: bold; margin-top: 10px; }
        .status.registrada { background: #fff3cd; color: #856404; }
        .status.confirmada { background: #d4edda; color: #155724; }
        .actions { margin-top: 30px; display: flex; gap: 10px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; text-decoration: none; color: white; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary { background: #8B4513; }
        .btn-secondary { background: #6c757d; }
        .btn:hover { opacity: 0.9; }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-calendar-alt"></i> Cita #<?= $cita['id'] ?></h1>
        
        <div class="detail-grid">
            <div class="detail-item">
                <div class="detail-label">Cliente</div>
                <div class="detail-value"><?= htmlspecialchars($cita['cliente_nombre']) ?></div>
            </div>
            
            <div class="detail-item">
                <div class="detail-label">Email</div>
                <div class="detail-value"><?= htmlspecialchars($cita['cliente_email']) ?></div>
            </div>
            
            <div class="detail-item">
                <div class="detail-label">Teléfono</div>
                <div class="detail-value"><?= htmlspecialchars($cita['cliente_telefono']) ?></div>
            </div>
            
            <div class="detail-item">
                <div class="detail-label">Fecha y Hora</div>
                <div class="detail-value">
                    <?= date('d/m/Y', strtotime($cita['fecha'])) ?> 
                    a las <?= date('h:i A', strtotime($cita['hora'])) ?>
                </div>
            </div>
            
            <div class="detail-item">
                <div class="detail-label">Servicio</div>
                <div class="detail-value">
                    <strong><?= htmlspecialchars($cita['servicio']) ?></strong><br>
                    <small><?= htmlspecialchars($cita['descripcion'] ?? '') ?></small><br>
                    <small>Precio: $<?= number_format($cita['precio'], 2) ?></small>
                </div>
            </div>
            
            <div class="detail-item">
                <div class="detail-label">Barbero</div>
                <div class="detail-value">
                    <?= $cita['nombre_barbero'] ? htmlspecialchars($cita['nombre_barbero']) : 'Asignación automática' ?><br>
                    <?php if ($cita['especialidad']): ?>
                        <small>Especialidad: <?= htmlspecialchars($cita['especialidad']) ?></small>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="detail-item">
                <div class="detail-label">Estado</div>
                <div class="detail-value">
                    <span class="status <?= $cita['estado'] ?>">
                        <?= ucfirst(str_replace('_', ' ', $cita['estado'])) ?>
                    </span>
                </div>
            </div>
            
            <div class="detail-item">
                <div class="detail-label">Notas</div>
                <div class="detail-value"><?= htmlspecialchars($cita['notas'] ?? 'Sin notas') ?></div>
            </div>
        </div>
        
        <div class="actions">
            <a href="manage_appointments.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
            <a href="save_appointment.php?id=<?= $cita['id'] ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i> Editar
            </a>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>