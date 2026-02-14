<?php
// C:\xampp3\htdocs\barberia_futurista\pasos\paso1_datos.php
$datos_cliente = $_SESSION['datos_cliente'];
?>

<h2 class="titulo-paso"><i class="fas fa-user"></i> Tus Datos</h2>
<p class="descripcion-paso">Por favor ingresa tus datos para la reserva. Todos los campos son requeridos.</p>

<div class="grupo-formulario">
    <label for="nombre"><i class="fas fa-user"></i> Nombre Completo *</label>
    <input type="text" 
           id="nombre" 
           name="nombre" 
           required
           value="<?= htmlspecialchars($datos_cliente['nombre'] ?? '') ?>"
           placeholder="Ej: Juan Pérez García"
           maxlength="100">
    <small style="display: block; margin-top: 5px; color: #666;">
        <i class="fas fa-info-circle"></i> Nombre completo como aparece en tu identificación
    </small>
</div>

<div class="grupo-formulario">
    <label for="email"><i class="fas fa-envelope"></i> Correo Electrónico *</label>
    <input type="email" 
           id="email" 
           name="email" 
           required
           value="<?= htmlspecialchars($datos_cliente['email'] ?? '') ?>"
           placeholder="ejemplo@email.com"
           maxlength="100">
    <small style="display: block; margin-top: 5px; color: #666;">
        <i class="fas fa-info-circle"></i> Te enviaremos la confirmación a este correo
    </small>
</div>

<div class="grupo-formulario">
    <label for="telefono"><i class="fas fa-phone"></i> Teléfono *</label>
    <input type="tel" 
           id="telefono" 
           name="telefono" 
           required
           value="<?= htmlspecialchars($datos_cliente['telefono'] ?? '') ?>"
           placeholder="Ej: 555-1234567"
           maxlength="20">
    <small style="display: block; margin-top: 5px; color: #666;">
        <i class="fas fa-info-circle"></i> Para contactarte en caso de cualquier cambio
    </small>
</div>

<div class="botones-navegacion">
    <button type="button" class="btn btn-anterior" disabled>
        <i class="fas fa-arrow-left"></i> Anterior
    </button>
    <button type="submit" class="btn btn-siguiente">
        Siguiente <i class="fas fa-arrow-right"></i>
    </button>
</div>