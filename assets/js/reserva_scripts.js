// C:\xampp3\htdocs\barberia_futurista\assets\js\reserva_scripts.js

document.addEventListener('DOMContentLoaded', function() {
    console.log('Sistema de reservas Barbería Futurista cargado');
    
    // Inicializar validación
    inicializarValidacion();
    
    // Inicializar contador de tiempo
    iniciarContadorReserva();
    
    // Inicializar tooltips
    inicializarTooltips();
    
    // Inicializar selección de tarjetas
    inicializarSeleccionTarjetas();
});

// =================== VALIDACIÓN DE FORMULARIOS ===================
function inicializarValidacion() {
    const form = document.getElementById('form-reserva');
    if (form) {
        form.addEventListener('submit', validarEnvio);
        
        // Validar campos en tiempo real
        const inputs = form.querySelectorAll('input[required], select[required]');
        inputs.forEach(input => {
            input.addEventListener('blur', validarCampo);
            input.addEventListener('input', limpiarError);
        });
    }
}

function validarEnvio(e) {
    const form = e.target;
    const paso = obtenerPasoActual();
    let valido = true;
    
    switch(paso) {
        case 1:
            valido = validarPasoDatos();
            break;
        case 3:
            valido = validarFechaHora();
            break;
    }
    
    if (!valido) {
        e.preventDefault();
        mostrarNotificacion('Por favor completa todos los campos requeridos correctamente', 'error');
    }
}

function validarPasoDatos() {
    let valido = true;
    const campos = ['nombre', 'email', 'telefono'];
    
    campos.forEach(campo => {
        const input = document.getElementById(campo);
        if (input && !validarCampo({ target: input })) {
            valido = false;
        }
    });
    
    return valido;
}

function validarFechaHora() {
    const fechaInput = document.getElementById('fecha');
    const horaSeleccionada = document.querySelector('input[name="hora"]:checked');
    
    if (!fechaInput || !fechaInput.value) {
        mostrarError(fechaInput, 'Selecciona una fecha');
        return false;
    }
    
    if (!horaSeleccionada) {
        mostrarNotificacion('Selecciona un horario disponible', 'warning');
        return false;
    }
    
    return true;
}

function validarCampo(e) {
    const input = e.target;
    const valor = input.value.trim();
    let valido = true;
    let mensaje = '';
    
    // Limpiar estado anterior
    input.classList.remove('campo-valido', 'campo-invalido');
    
    // Ocultar mensaje de error anterior
    const errorSpan = input.nextElementSibling;
    if (errorSpan && errorSpan.classList.contains('mensaje-error')) {
        errorSpan.style.display = 'none';
    }
    
    // Validaciones específicas por tipo
    switch(input.type) {
        case 'email':
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(valor)) {
                valido = false;
                mensaje = 'Ingresa un email válido (ejemplo@email.com)';
            }
            break;
            
        case 'tel':
            const telefonoRegex = /^[\d\s\-\(\)\+]{8,15}$/;
            if (!telefonoRegex.test(valor.replace(/\s/g, ''))) {
                valido = false;
                mensaje = 'Ingresa un teléfono válido (8-15 dígitos)';
            }
            break;
            
        case 'text':
            if (valor.length < 2) {
                valido = false;
                mensaje = 'Debe tener al menos 2 caracteres';
            }
            break;
            
        case 'date':
            if (!valor) {
                valido = false;
                mensaje = 'Selecciona una fecha';
            } else {
                const fechaSeleccionada = new Date(valor);
                const hoy = new Date();
                hoy.setHours(0, 0, 0, 0);
                
                if (fechaSeleccionada <= hoy) {
                    valido = false;
                    mensaje = 'La fecha debe ser futura';
                }
            }
            break;
    }
    
    // Validación de campo vacío
    if (!valor && input.required) {
        valido = false;
        mensaje = 'Este campo es requerido';
    }
    
    // Aplicar estilos y mostrar mensaje
    if (valido) {
        input.classList.add('campo-valido');
    } else {
        input.classList.add('campo-invalido');
        mostrarError(input, mensaje);
    }
    
    return valido;
}

function mostrarError(input, mensaje) {
    let errorSpan = input.nextElementSibling;
    
    if (!errorSpan || !errorSpan.classList.contains('mensaje-error')) {
        errorSpan = document.createElement('span');
        errorSpan.className = 'mensaje-error';
        input.parentNode.appendChild(errorSpan);
    }
    
    errorSpan.textContent = mensaje;
    errorSpan.style.display = 'block';
    errorSpan.style.animation = 'fadeIn 0.3s ease-out';
}

function limpiarError(e) {
    const input = e.target;
    input.classList.remove('campo-invalido');
    
    const errorSpan = input.nextElementSibling;
    if (errorSpan && errorSpan.classList.contains('mensaje-error')) {
        errorSpan.style.display = 'none';
    }
}

// =================== FUNCIONES PARA PASO DE FECHA ===================
function cargarHorarios(fecha) {
    if (!fecha) {
        mostrarNotificacion('Selecciona una fecha primero', 'warning');
        return;
    }
    
    // Mostrar indicador de carga
    const contenedor = document.getElementById('contenedor-horarios');
    contenedor.innerHTML = `
        <div class="cargando-horarios">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Cargando horarios disponibles...</p>
        </div>
    `;
    
    // Obtener duración del servicio
    const duracion = document.querySelector('[name="duracion"]')?.value || 30;
    
    // Usar fetch para obtener horarios
    const url = window.location.href.split('?')[0] + '?action=get_horarios';
    
    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `fecha=${fecha}&duracion=${duracion}`
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Error en la respuesta del servidor');
        }
        return response.text();
    })
    .then(html => {
        contenedor.innerHTML = html;
        
        // Reasignar eventos a los nuevos slots
        document.querySelectorAll('.hora-slot').forEach(slot => {
            slot.addEventListener('click', function() {
                seleccionarHora(this);
            });
        });
        
        // Habilitar/deshabilitar botón siguiente
        const btnSiguiente = document.querySelector('.btn-siguiente');
        if (btnSiguiente) {
            btnSiguiente.disabled = true;
        }
        
        mostrarNotificacion('Horarios cargados correctamente', 'success');
    })
    .catch(error => {
        console.error('Error:', error);
        contenedor.innerHTML = `
            <div class="error-carga">
                <i class="fas fa-exclamation-triangle"></i>
                <p>Error al cargar horarios. Por favor, intenta de nuevo.</p>
                <button onclick="cargarHorarios('${fecha}')" class="btn-reintentar">
                    <i class="fas fa-redo"></i> Reintentar
                </button>
            </div>
        `;
        mostrarNotificacion('Error al cargar horarios', 'error');
    });
}

function seleccionarHora(elemento) {
    // Deseleccionar todos los slots
    document.querySelectorAll('.hora-slot').forEach(slot => {
        slot.classList.remove('seleccionada');
        const radio = slot.querySelector('input[type="radio"]');
        if (radio) radio.checked = false;
    });
    
    // Seleccionar el slot clickeado
    elemento.classList.add('seleccionada');
    const radio = elemento.querySelector('input[type="radio"]');
    if (radio) {
        radio.checked = true;
        
        // Habilitar botón siguiente
        const btnSiguiente = document.querySelector('.btn-siguiente');
        if (btnSiguiente) {
            btnSiguiente.disabled = false;
        }
        
        mostrarNotificacion(`Hora seleccionada: ${elemento.textContent.trim()}`, 'success');
    }
}

// =================== FUNCIONES PARA PASO DE SERVICIO ===================
function seleccionarServicio(servicioId) {
    // Deseleccionar todas las tarjetas
    document.querySelectorAll('.card-servicio').forEach(card => {
        card.classList.remove('seleccionado');
        const radio = card.querySelector('input[type="radio"]');
        if (radio) radio.checked = false;
    });
    
    // Seleccionar la tarjeta clickeada
    const card = document.querySelector(`.card-servicio input[value="${servicioId}"]`)?.closest('.card-servicio');
    if (card) {
        card.classList.add('seleccionado');
        const radio = card.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        
        // Habilitar botón siguiente
        const btnSiguiente = document.querySelector('.btn-siguiente');
        if (btnSiguiente) {
            btnSiguiente.disabled = false;
        }
        
        mostrarNotificacion('Servicio seleccionado', 'success');
    }
}

function inicializarSeleccionTarjetas() {
    // Servicios
    document.querySelectorAll('.card-servicio').forEach(card => {
        card.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            if (radio) {
                seleccionarServicio(radio.value);
            }
        });
    });
    
    // Barberos
    document.querySelectorAll('.card-barbero').forEach(card => {
        card.addEventListener('click', function() {
            seleccionarBarbero(this);
        });
    });
}

// =================== FUNCIONES PARA PASO DE BARBERO ===================
function seleccionarBarbero(card) {
    // Deseleccionar todas las tarjetas
    document.querySelectorAll('.card-barbero').forEach(c => {
        c.classList.remove('seleccionado');
        const radio = c.querySelector('input[type="radio"]');
        if (radio) radio.checked = false;
    });
    
    // Seleccionar la tarjeta clickeada
    card.classList.add('seleccionado');
    const radio = card.querySelector('input[type="radio"]');
    if (radio) {
        radio.checked = true;
        mostrarNotificacion('Barbero seleccionado', 'success');
    }
}

// =================== CONTADOR DE TIEMPO ===================
function iniciarContadorReserva() {
    const tiempoLimite = 15 * 60; // 15 minutos en segundos
    let tiempoRestante = localStorage.getItem('tiempo_reserva') || tiempoLimite;
    
    // Crear elemento del contador
    const contador = document.createElement('div');
    contador.id = 'contador-reserva';
    contador.innerHTML = `
        <i class="fas fa-clock"></i>
        <span id="tiempo-contador">${formatearTiempo(tiempoRestante)}</span>
        <small>tiempo restante</small>
    `;
    
    document.body.appendChild(contador);
    
    // Actualizar contador cada segundo
    const intervalo = setInterval(() => {
        tiempoRestante--;
        
        if (tiempoRestante <= 0) {
            clearInterval(intervalo);
            contador.innerHTML = `
                <i class="fas fa-exclamation-triangle"></i>
                <span>Tiempo agotado</span>
            `;
            contador.classList.add('critico');
            
            // Mostrar alerta
            setTimeout(() => {
                if (confirm('Tu tiempo de reserva ha expirado. ¿Deseas comenzar de nuevo?')) {
                    localStorage.removeItem('tiempo_reserva');
                    window.location.reload();
                }
            }, 1000);
            
            return;
        }
        
        // Actualizar tiempo en localStorage
        localStorage.setItem('tiempo_reserva', tiempoRestante);
        
        // Actualizar display
        document.getElementById('tiempo-contador').textContent = formatearTiempo(tiempoRestante);
        
        // Cambiar color cuando queden menos de 5 minutos
        if (tiempoRestante < 300) {
            contador.classList.add('critico');
        }
    }, 1000);
    
    // Limpiar cuando se complete la reserva
    document.addEventListener('reservaCompletada', () => {
        clearInterval(intervalo);
        contador.style.display = 'none';
        localStorage.removeItem('tiempo_reserva');
    });
}

function formatearTiempo(segundos) {
    const minutos = Math.floor(segundos / 60);
    const segs = segundos % 60;
    return `${minutos.toString().padStart(2, '0')}:${segs.toString().padStart(2, '0')}`;
}

// =================== NOTIFICACIONES ===================
function mostrarNotificacion(mensaje, tipo = 'info') {
    // Crear notificación
    const notificacion = document.createElement('div');
    notificacion.className = `notificacion notificacion-${tipo}`;
    notificacion.innerHTML = `
        <i class="fas fa-${tipo === 'success' ? 'check-circle' : tipo === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${mensaje}</span>
        <button class="cerrar-notificacion"><i class="fas fa-times"></i></button>
    `;
    
    // Estilos para la notificación
    notificacion.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        background: ${tipo === 'success' ? '#d4edda' : tipo === 'error' ? '#f8d7da' : '#fff3cd'};
        color: ${tipo === 'success' ? '#155724' : tipo === 'error' ? '#721c24' : '#856404'};
        border: 1px solid ${tipo === 'success' ? '#c3e6cb' : tipo === 'error' ? '#f5c6cb' : '#ffeaa7'};
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 10000;
        animation: slideInRight 0.3s ease-out;
        max-width: 400px;
    `;
    
    document.body.appendChild(notificacion);
    
    // Botón para cerrar
    notificacion.querySelector('.cerrar-notificacion').addEventListener('click', () => {
        notificacion.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => notificacion.remove(), 300);
    });
    
    // Auto-eliminar después de 5 segundos
    setTimeout(() => {
        if (notificacion.parentNode) {
            notificacion.style.animation = 'slideOutRight 0.3s ease-out';
            setTimeout(() => notificacion.remove(), 300);
        }
    }, 5000);
}

// =================== FUNCIONES AUXILIARES ===================
function obtenerPasoActual() {
    const pasos = document.querySelectorAll('.paso');
    for (let i = 0; i < pasos.length; i++) {
        if (pasos[i].classList.contains('activo')) {
            return i + 1;
        }
    }
    return 1;
}

function inicializarTooltips() {
    // Tooltips para precios
    document.querySelectorAll('.precio').forEach(precio => {
        precio.title = 'Precio del servicio';
    });
    
    // Tooltips para íconos
    document.querySelectorAll('[data-tooltip]').forEach(elemento => {
        elemento.addEventListener('mouseenter', function() {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.dataset.tooltip;
            tooltip.style.cssText = `
                position: absolute;
                background: #333;
                color: white;
                padding: 5px 10px;
                border-radius: 4px;
                font-size: 12px;
                z-index: 1000;
                white-space: nowrap;
            `;
            
            const rect = this.getBoundingClientRect();
            tooltip.style.top = (rect.top - 30) + 'px';
            tooltip.style.left = (rect.left + rect.width / 2) + 'px';
            tooltip.style.transform = 'translateX(-50%)';
            
            document.body.appendChild(tooltip);
            this._tooltip = tooltip;
        });
        
        elemento.addEventListener('mouseleave', function() {
            if (this._tooltip) {
                this._tooltip.remove();
            }
        });
    });
}

// =================== CONFIRMACIÓN DE RESERVA ===================
function confirmarReserva() {
    if (confirm('¿Confirmas que los datos de tu reserva son correctos?')) {
        // Despachar evento de reserva completada
        const evento = new Event('reservaCompletada');
        document.dispatchEvent(evento);
        
        // Enviar formulario
        document.getElementById('form-reserva').submit();
    }
}

// =================== IMPRIMIR CONFIRMACIÓN ===================
function imprimirConfirmacion() {
    const contenido = document.querySelector('.resumen-cita').innerHTML;
    const ventana = window.open('', '_blank');
    ventana.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Confirmación de Cita - Barbería Futurista</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; max-width: 800px; margin: 0 auto; }
                .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #8B4513; padding-bottom: 20px; }
                .logo { color: #8B4513; font-size: 24px; font-weight: bold; }
                .detalle-cita { border: 2px solid #8B4513; padding: 20px; border-radius: 10px; margin: 20px 0; }
                .info-item { margin: 10px 0; display: flex; justify-content: space-between; }
                .info-label { font-weight: bold; color: #8B4513; }
                @media print {
                    button { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1 class="logo">Barbería Futurista</h1>
                <h2>Confirmación de Cita</h2>
                <p>${new Date().toLocaleDateString('es-ES', { 
                    weekday: 'long', 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric' 
                })}</p>
            </div>
            ${contenido}
            <div style="text-align: center; margin-top: 40px; font-size: 12px; color: #666;">
                <p>Documento generado automáticamente</p>
                <p>Presenta este documento al llegar a la barbería</p>
            </div>
            <script>
                window.onload = function() {
                    window.print();
                    setTimeout(() => window.close(), 1000);
                }
            </script>
        </body>
        </html>
    `);
    ventana.document.close();
}

// =================== ESTILOS PARA ANIMACIONES ===================
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    
    .cargando-horarios {
        text-align: center;
        padding: 40px;
        color: #666;
    }
    
    .cargando-horarios i {
        font-size: 2rem;
        margin-bottom: 10px;
        display: block;
    }
    
    .error-carga {
        text-align: center;
        padding: 30px;
        background: #f8d7da;
        color: #721c24;
        border-radius: 10px;
    }
    
    .error-carga i {
        font-size: 2rem;
        margin-bottom: 10px;
        display: block;
    }
    
    .btn-reintentar {
        background: #8B4513;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        margin-top: 15px;
        cursor: pointer;
        transition: background 0.3s;
    }
    
    .btn-reintentar:hover {
        background: #D2691E;
    }
    
    .cerrar-notificacion {
        background: none;
        border: none;
        color: inherit;
        cursor: pointer;
        margin-left: auto;
        padding: 0;
    }
`;
document.head.appendChild(style);