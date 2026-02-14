<?php
// C:\xampp3\htdocs\barberia_futurista\pasos\paso4_barbero.php

$fecha = $_SESSION['fecha_hora_seleccionada']['fecha'];
$hora = $_SESSION['fecha_hora_seleccionada']['hora'];
$barberos_disponibles = obtenerBarberosDisponibles($fecha, $hora, $duracion);
?>

<h2 class="titulo-paso"><i class="fas fa-user-tie"></i> Selecciona tu Barbero (Opcional)</h2>
<p class="descripcion-paso">Puedes elegir un barbero específico o dejarlo para asignación automática.</p>

<div class="opcion-automatica">
    <div class="card-barbero <?= (!$_SESSION['barbero_seleccionado']) ? 'seleccionado' : '' ?>"
         onclick="seleccionarBarbero(this)">
        <input type="radio" 
               name="barbero_id" 
               value="" 
               id="barbero_auto" 
               <?= (!$_SESSION['barbero_seleccionado']) ? 'checked' : '' ?>
               style="display: none;">
        
        <div class="avatar-barbero">
            <i class="fas fa-random"></i>
        </div>
        
        <h3>Asignación Automática</h3>
        <p>Te asignaremos el barbero disponible más adecuado para tu servicio</p>
        
        <div class="recomendacion">
            <i class="fas fa-check-circle"></i> Recomendado para mejor disponibilidad
        </div>
    </div>
</div>

<?php if (!empty($barberos_disponibles)): ?>
    <h3 style="margin: 30px 0 15px 0; color: var(--primary);">
        <i class="fas fa-users"></i> Barberos disponibles para este horario:
    </h3>

    <div class="grid-barberos">
        <?php foreach ($barberos_disponibles as $barbero): ?>
            <div class="card-barbero <?= ($_SESSION['barbero_seleccionado'] == $barbero['id']) ? 'seleccionado' : '' ?>"
                 onclick="seleccionarBarbero(this)">
                <input type="radio" 
                       name="barbero_id" 
                       value="<?= $barbero['id'] ?>" 
                       id="barbero_<?= $barbero['id'] ?>"
                       <?= ($_SESSION['barbero_seleccionado'] == $barbero['id']) ? 'checked' : '' ?>
                       style="display: none;">
                
                <div class="avatar-barbero">
                    <i class="fas fa-user-tie"></i>
                </div>
                
                <h3><?= htmlspecialchars($barbero['nombre']) ?></h3>
                <p class="especialidad">
                    <i class="fas fa-star"></i> <?= htmlspecialchars($barbero['especialidad']) ?>
                </p>
                
                <div class="horario-barbero">
                    <i class="far fa-clock"></i> Disponible hoy
                </div>
                
                <button type="button" class="boton-seleccionar" onclick="event.stopPropagation(); seleccionarBarbero(this.parentElement)">
                    <i class="fas fa-check"></i> Seleccionar
                </button>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div style="text-align: center; padding: 30px; background: #f8f9fa; border-radius: 10px; margin: 30px 0;">
        <i class="fas fa-info-circle" style="font-size: 2rem; color: #6c757d; margin-bottom: 15px;"></i>
        <p>No hay barberos específicos disponibles para este horario.</p>
        <p>Te recomendamos usar la opción de <strong>Asignación Automática</strong>.</p>
    </div>
<?php endif; ?>

<div class="botones-navegacion">
    <button type="submit" name="anterior" class="btn btn-anterior">
        <i class="fas fa-arrow-left"></i> Anterior
    </button>
    <button type="submit" class="btn btn-confirmar" onclick="return confirm('¿Confirmas tu reserva?')">
        <i class="fas fa-check-circle"></i> Confirmar Reserva
    </button>
</div>