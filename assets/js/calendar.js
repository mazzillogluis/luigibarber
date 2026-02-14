// Funciones adicionales para el calendario
function initCalendarEvents() {
    if (typeof FullCalendar !== 'undefined') {
        // Configurar tooltips para eventos
        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            if (calendarEl) {
                // Los tooltips se manejan a través de eventClick
            }
        });
    }
}

// Función para cargar citas de un día específico
function loadDayAppointments(date) {
    const formattedDate = date.toISOString().split('T')[0];
    
    fetch(`api/get_day_appointments.php?date=${formattedDate}`)
        .then(response => response.json())
        .then(appointments => {
            displayDayAppointments(appointments, date);
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Función para mostrar citas del día
function displayDayAppointments(appointments, date) {
    const container = document.getElementById('dayAppointments');
    if (!container) return;
    
    const dateStr = date.toLocaleDateString('es-ES', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    
    let html = `<h3>Citas para ${dateStr}</h3>`;
    
    if (appointments.length === 0) {
        html += '<p class="no-data">No hay citas programadas para este día</p>';
    } else {
        html += '<div class="appointments-list">';
        
        appointments.forEach(appointment => {
            const statusNames = {
                'registrada': 'Registrada',
                'confirmada': 'Confirmada',
                'en_proceso': 'En Proceso',
                'completada': 'Completada',
                'cancelada': 'Cancelada'
            };
            
            html += `
                <div class="appointment-card" data-id="${appointment.id}">
                    <div class="appointment-time">
                        ${appointment.hora.substring(0, 5)}
                    </div>
                    <div class="appointment-details">
                        <div class="appointment-client">
                            <strong>${escapeHtml(appointment.cliente_nombre)}</strong>
                            <span class="status-badge status-${appointment.estado}">
                                ${statusNames[appointment.estado] || appointment.estado}
                            </span>
                        </div>
                        <div class="appointment-service">
                            ${escapeHtml(appointment.servicio)}
                            ${appointment.barbero_nombre ? ` - ${escapeHtml(appointment.barbero_nombre)}` : ''}
                        </div>
                        <div class="appointment-actions">
                            <button class="btn btn-small" onclick="viewAppointment(${appointment.id})">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-small" onclick="editAppointment(${appointment.id})">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
    }
    
    container.innerHTML = html;
}

// Función para verificar disponibilidad
function checkAvailability(barberoId, fecha, hora, duracion, excludeId = null) {
    const params = new URLSearchParams({
        barbero_id: barberoId,
        fecha: fecha,
        hora: hora,
        duracion: duracion
    });
    
    if (excludeId) {
        params.append('exclude_id', excludeId);
    }
    
    return fetch(`api/check_availability.php?${params}`)
        .then(response => response.json())
        .then(data => {
            return data.available;
        })
        .catch(error => {
            console.error('Error:', error);
            return false;
        });
}

// Función para obtener horarios disponibles
function getAvailableTimes(barberoId, fecha) {
    return fetch(`api/get_available_times.php?barbero_id=${barberoId}&fecha=${fecha}`)
        .then(response => response.json())
        .then(data => {
            return data.times || [];
        })
        .catch(error => {
            console.error('Error:', error);
            return [];
        });
}

// Inicializar cuando el DOM esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCalendarEvents);
} else {
    initCalendarEvents();
}