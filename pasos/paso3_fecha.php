<?php
// C:\xampp3\htdocs\barberia_futurista\pasos\paso3_fecha.php

$servicio_id = $_SESSION['servicio_seleccionado'];
$stmt = $conn->prepare("SELECT duracion FROM servicios WHERE id = ?");
$stmt->bind_param("i", $servicio_id);
$stmt->execute();
$servicio = $stmt->get_result()->fetch_assoc();
$duracion = $servicio['duracion'];

// Fechas disponibles
$fecha_min = date('Y-m-d', strtotime('+1 day'));
$fecha_max = date('Y-m-d', strtotime('+30 days'));

// Si ya hay una fecha seleccionada, cargar sus horarios
$horarios_disponibles = [];
if (isset($_SESSION['fecha_hora_seleccionada']['fecha'])) {
    $fecha_seleccionada = $_SESSION['fecha_hora_seleccionada']['fecha'];
    $horarios_disponibles = obtenerHorariosDisponibles($fecha_seleccionada, $duracion);
}
?>

<h2 class="titulo-paso"><i class="far fa-calendar-alt"></i> Fecha y Hora</h2>
<p class="descripcion-paso">Selecciona cuándo deseas tu cita. Solo mostramos fechas disponibles.</p>

<div class="selector-fecha">
    <div class="calendario">
        <div class="grupo-formulario">
            <label for="fecha"><i class="fas fa-calendar-day"></i> Selecciona una fecha *</label>
            <input type="date" 
                   id="fecha" 
                   name="fecha" 
                   required
                   min="<?= $fecha_min ?>" 
                   max="<?= $fecha_max ?>"
                   value="<?= htmlspecialchars($_SESSION['fecha_hora_seleccionada']['fecha'] ?? '') ?>"
                   onchange="cargarHorarios(this.value)">
            <small style="display: block; margin-top: 5px; color: #666;">
                <i class="fas fa-info-circle"></i> Disponible desde mañana hasta <?= date('d/m/Y', strtotime($fecha_max)) ?>
            </small>
        </div>
    </div>
    
    <div class="horarios">
        <div class="grupo-formulario">
            <label for="hora"><i class="far fa-clock"></i> Horarios disponibles *</label>
            <div id="contenedor-horarios" class="grid-horas">
                <?php if (!empty($horarios_disponibles)): ?>
                    <?php foreach ($horarios_disponibles as $hora): ?>
                        <div class="hora-slot <?= ($_SESSION['fecha_hora_seleccionada']['hora'] == $hora) ? 'seleccionada' : '' ?>"
                             onclick="seleccionarHora(this)"
                             data-hora="<?= $hora ?>">
                            <input type="radio" 
                                   name="hora" 
                                   value="<?= $hora ?>" 
                                   <?= ($_SESSION['fecha_hora_seleccionada']['hora'] == $hora) ? 'checked' : '' ?>
                                   style="display: none;">
                            <?= date('h:i A', strtotime($hora)) ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="sin-horarios">
                        <i class="fas fa-calendar-plus"></i>
                        <p>Selecciona una fecha para ver los horarios disponibles</p>
                    </div>
                <?php endif; ?>
            </div>
            <small style="display: block; margin-top: 5px; color: #666;">
                <i class="fas fa-info-circle"></i> Duración estimada: <?= $duracion ?> minutos
            </small>
        </div>
    </div>
</div>

<!-- Campo oculto para duración -->
<input type="hidden" name="duracion" value="<?= $duracion ?>">

<div class="botones-navegacion">
    <button type="submit" name="anterior" class="btn btn-anterior">
        <i class="fas fa-arrow-left"></i> Anterior
    </button>
    <button type="submit" class="btn btn-siguiente" 
            <?= !isset($_SESSION['fecha_hora_seleccionada']['hora']) ? 'disabled' : '' ?>>
        Siguiente <i class="fas fa-arrow-right"></i>
    </button>
</div>