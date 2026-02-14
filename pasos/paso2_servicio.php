<?php
// C:\xampp3\htdocs\barberia_futurista\pasos\paso2_servicio.php
$servicios = obtenerServicios();
?>

<h2 class="titulo-paso"><i class="fas fa-cut"></i> Selecciona un Servicio</h2>
<p class="descripcion-paso">Elige el servicio que deseas. Todos incluyen atención personalizada.</p>

<div class="grid-servicios">
    <?php foreach ($servicios as $servicio): ?>
        <div class="card-servicio <?= ($_SESSION['servicio_seleccionado'] == $servicio['id']) ? 'seleccionado' : '' ?>"
             onclick="seleccionarServicio(<?= $servicio['id'] ?>)">
            <input type="radio" 
                   name="servicio_id" 
                   value="<?= $servicio['id'] ?>" 
                   id="servicio_<?= $servicio['id'] ?>"
                   <?= ($_SESSION['servicio_seleccionado'] == $servicio['id']) ? 'checked' : '' ?>
                   style="display: none;">
            
            <div class="precio" data-tooltip="Precio del servicio">
                $<?= number_format($servicio['precio'], 2) ?>
            </div>
            
            <h3><?= htmlspecialchars($servicio['nombre']) ?></h3>
            
            <?php if ($servicio['descripcion']): ?>
                <p><?= htmlspecialchars($servicio['descripcion']) ?></p>
            <?php endif; ?>
            
            <div class="detalles-servicio">
                <div class="duracion">
                    <i class="far fa-clock"></i> <?= $servicio['duracion'] ?> min
                </div>
                <div class="categoria">
                    <i class="fas fa-tag"></i> <?= htmlspecialchars($servicio['categoria']) ?>
                </div>
            </div>
            
            <?php if ($servicio['caracteristicas']): ?>
                <div class="caracteristicas">
                    <i class="fas fa-star"></i> <?= htmlspecialchars($servicio['caracteristicas']) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<div class="botones-navegacion">
    <button type="submit" name="anterior" class="btn btn-anterior">
        <i class="fas fa-arrow-left"></i> Anterior
    </button>
    <button type="submit" class="btn btn-siguiente" 
            <?= !$_SESSION['servicio_seleccionado'] ? 'disabled' : '' ?>>
        Siguiente <i class="fas fa-arrow-right"></i>
    </button>
</div>