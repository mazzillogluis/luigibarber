<?php
// C:\xampp3\htdocs\barberia_futurista\pasos\paso5_resumen.php

// Obtener detalles de la cita
$cita_id = $_SESSION['cita_id'] ?? null;

// Obtener información del servicio
$servicio_id = $_SESSION['servicio_seleccionado'];
$stmt = $conn->prepare("SELECT * FROM servicios WHERE id = ?");
$stmt->bind_param("i", $servicio_id);
$stmt->execute();
$servicio = $stmt->get_result()->fetch_assoc();

// Obtener información del barbero si fue seleccionado
$barbero_info = null;
if ($_SESSION['barbero_seleccionado']) {
    $stmt = $conn->prepare("SELECT nombre, especialidad FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['barbero_seleccionado']);
    $stmt->execute();
    $barbero_info = $stmt->get_result()->fetch_assoc();
}

$datos_cliente = $_SESSION['datos_cliente'];
$fecha_hora = $_SESSION['fecha_hora_seleccionada'];
?>

<div class="confirmacion-exitosa">
    <div class="icono-exito">
        <i class="fas fa-check-circle"></i>
    </div>
    
    <h2 class="titulo-paso" style="color: var(--success);">
        <i class="fas fa-check"></i> ¡Reserva Confirmada!
    </h2>
    
    <div class="mensaje-exito">
        <p>Tu cita ha sido registrada exitosamente con el ID: <strong>#<?= $cita_id ?></strong></p>
        <p>Hemos enviado un correo de confirmación a <strong><?= htmlspecialchars($datos_cliente['email']) ?></strong></p>
        <p>También hemos guardado una copia en nuestro sistema. Puedes imprimir este resumen.</p>
    </div>
</div>

<div class="resumen-cita">
    <h3><i class="fas fa-file-alt"></i> Resumen de tu Cita</h3>
    
    <div class="detalle-cita">
        <div class="info-item">
            <span class="info-label">ID de Reserva:</span>
            <span class="info-value">#<?= $cita_id ?></span>
        </div>
        
        <div class="info-item">
            <span class="info-label">Cliente:</span>
            <span class="info-value"><?= htmlspecialchars($datos_cliente['nombre']) ?></span>
        </div>
        
        <div class="info-item">
            <span class="info-label">Email:</span>
            <span class="info-value"><?= htmlspecialchars($datos_cliente['email']) ?></span>
        </div>
        
        <div class="info-item">
            <span class="info-label">Teléfono:</span>
            <span class="info-value"><?= htmlspecialchars($datos_cliente['telefono']) ?></span>
        </div>
        
        <div class="info-item">
            <span class="info-label">Servicio:</span>
            <span class="info-value">
                <strong><?= htmlspecialchars($servicio['nombre']) ?></strong><br>
                <small><?= htmlspecialchars($servicio['descripcion']) ?></small>
            </span>
        </div>
        
        <div class="info-item">
            <span class="info-label">Fecha y Hora:</span>
            <span class="info-value">
                <strong><?= date('d/m/Y', strtotime($fecha_hora['fecha'])) ?></strong><br>
                <strong><?= date('h:i A', strtotime($fecha_hora['hora'])) ?></strong><br>
                <small>Duración: <?= $servicio['duracion'] ?> minutos</small>
            </span>
        </div>
        
        <div class="info-item">
            <span class="info-label">Barbero:</span>
            <span class="info-value">
                <?php if ($barbero_info): ?>
                    <strong><?= htmlspecialchars($barbero_info['nombre']) ?></strong><br>
                    <small><?= htmlspecialchars($barbero_info['especialidad']) ?></small>
                <?php else: ?>
                    <strong>Asignación Automática</strong><br>
                    <small>Se asignará al barbero disponible</small>
                <?php endif; ?>
            </span>
        </div>
        
        <div class="info-item" style="border-top: 2px solid var(--primary); padding-top: 20px;">
            <span class="info-label" style="font-size: 1.2rem;">Total a pagar:</span>
            <span class="info-value precio-total" style="font-size: 1.2rem;">
                $<?= number_format($servicio['precio'], 2) ?>
            </span>
        </div>
    </div>
    
    <div class="instrucciones">
        <h4><i class="fas fa-info-circle"></i> Instrucciones importantes:</h4>
        <ul>
            <li><strong>Llega 10-15 minutos antes</strong> de tu cita para preparación</li>
            <li><strong>Trae tu ID de reserva (#<?= $cita_id ?>)</strong> o esta confirmación</li>
            <li><strong>Formas de pago aceptadas:</strong> Efectivo, Tarjetas, Transferencia</li>
            <li><strong>Para modificaciones o cancelaciones:</strong> Llama al 555-1234</li>
            <li><strong>Política de cancelación:</strong> 24 horas de anticipación</li>
        </ul>
    </div>
    
    <div class="acciones-finales">
        <form method="POST">
            <button type="submit" name="nueva_reserva" class="btn btn-siguiente">
                <i class="fas fa-plus-circle"></i> Hacer Otra Reserva
            </button>
        </form>
        
        <button onclick="imprimirConfirmacion()" class="btn btn-anterior">
            <i class="fas fa-print"></i> Imprimir Confirmación
        </button>
        
        <a href="index.html" class="btn" style="background: var(--primary); color: white; text-decoration: none;">
            <i class="fas fa-home"></i> Volver al Inicio
        </a>
    </div>
</div>