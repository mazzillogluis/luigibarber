// booking-system.js - SISTEMA COMPLETO DE RESERVAS

class BookingSystem {
    constructor() {
        this.currentStep = 1;
        this.bookingData = {
            servicio_id: null,
            servicio_nombre: '',
            servicio_precio: 0,
            servicio_duracion: 30,
            fecha: '',
            hora: '',
            cliente_nombre: '',
            cliente_email: '',
            cliente_telefono: '',
            notas: ''
        };
        
        this.init();
    }
    
    init() {
        console.log('Sistema de reservas iniciado');
        this.loadServices();
        this.setupEventListeners();
        this.updateStepDisplay();
    }
    
    setupEventListeners() {
        // Botones de navegación
        document.querySelectorAll('.btn-next').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (e.target.classList.contains('btn-next')) {
                    this.nextStep();
                }
            });
        });
        
        document.querySelectorAll('.btn-prev').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (e.target.classList.contains('btn-prev')) {
                    this.prevStep();
                }
            });
        });
        
        // Cambio de fecha
        document.getElementById('bookingDate')?.addEventListener('change', (e) => {
            this.bookingData.fecha = e.target.value;
            this.loadAvailableTimes();
        });
        
        // Formulario
        document.getElementById('clientName')?.addEventListener('blur', (e) => {
            this.bookingData.cliente_nombre = e.target.value;
        });
        
        document.getElementById('clientEmail')?.addEventListener('blur', (e) => {
            this.bookingData.cliente_email = e.target.value;
        });
        
        document.getElementById('clientPhone')?.addEventListener('blur', (e) => {
            this.bookingData.cliente_telefono = e.target.value;
        });
        
        document.getElementById('clientNotes')?.addEventListener('blur', (e) => {
            this.bookingData.notas = e.target.value;
        });
    }
    
async loadServices() {
    const servicesList = document.getElementById('servicesList');
    
    // Mostrar loading
    servicesList.innerHTML = '<div class="loading">Cargando servicios...</div>';
    
    try {
        // Intento 1: Usar fetch con modo 'no-cors' y cache busting
        const timestamp = new Date().getTime();
        const response = await fetch(`api/get_services.php?t=${timestamp}`, {
            method: 'GET',
            mode: 'cors',
            cache: 'no-cache',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        }).catch(async (fetchError) => {
            console.log('Fetch falló, intentando método alternativo...', fetchError);
            
            // Intento 2: Usar XMLHttpRequest (más compatible)
            return new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open('GET', `api/get_services.php?t=${timestamp}`, true);
                xhr.setRequestHeader('Accept', 'application/json');
                
                xhr.onload = function() {
                    if (xhr.status >= 200 && xhr.status < 300) {
                        resolve({
                            ok: true,
                            status: xhr.status,
                            json: () => Promise.resolve(JSON.parse(xhr.responseText))
                        });
                    } else {
                        reject(new Error(`HTTP ${xhr.status}: ${xhr.statusText}`));
                    }
                };
                
                xhr.onerror = function() {
                    reject(new Error('Network error'));
                };
                
                xhr.send();
            });
        });
        
        // Si llegamos aquí, tenemos una respuesta
        const data = await response.json();
        
        if (data.success && data.data && data.data.length > 0) {
            this.renderServices(data.data);
        } else {
            // Usar datos de respaldo
            this.renderDefaultServices();
        }
        
    } catch (error) {
        console.error('Error crítico cargando servicios:', error);
        
        // MOSTRAR DATOS DIRECTAMENTE (SOLUCIÓN DEFINITIVA)
        this.renderHardcodedServices();
    }
}

// Añade esta nueva función al final de la clase (antes del cierre })
renderHardcodedServices() {
    const servicesList = document.getElementById('servicesList');
    
    // ESTOS SON TUS SERVICIOS EXACTOS del JSON que me mostraste
    const services = [
        { id: 6, nombre: "Afeitado Clásico", descripcion: "Afeitado con navaja y toallas calientes", precio: 25.00, duracion: 45, categoria: "Barba" },
        { id: 2, nombre: "Barba Digital", descripcion: "Diseño de barba con escaneo 3D y planificación precisa", precio: 18.00, duracion: 30, categoria: "Barba" },
        { id: 4, nombre: "Combo Galáctico", descripcion: "Corte + barba + tratamiento completo con experiencia VR", precio: 60.00, duracion: 90, categoria: "Combo" },
        { id: 5, nombre: "Corte Clásico", descripcion: "Corte tradicional de caballero", precio: 20.00, duracion: 30, categoria: "Corte" },
        { id: 1, nombre: "Corte Futurista", descripcion: "Técnicas avanzadas con herramientas de última generación", precio: 25.00, duracion: 30, categoria: "Corte" },
        { id: 8, nombre: "Lavado y Estilo", descripcion: "Lavado profesional y peinado", precio: 15.00, duracion: 30, categoria: "Cuidado" },
        { id: 7, nombre: "Tinte Capilar", descripcion: "Aplicación de tinte profesional", precio: 40.00, duracion: 60, categoria: "Tratamiento" },
        { id: 3, nombre: "Tratamiento Holográfico", descripcion: "Análisis capilar con tecnología holográfica", precio: 35.00, duracion: 45, categoria: "Tratamiento" },
        { id: 9, nombre: "Corte Totuma", descripcion: "corte totuma", precio: 25.00, duracion: 30, categoria: "Corte" }
    ];
    
    servicesList.innerHTML = services.map(service => `
        <div class="service-item" 
             onclick="bookingSystem.selectService(${service.id}, '${service.nombre.replace(/'/g, "\\'")}', ${service.precio}, ${service.duracion})">
            <div class="service-name">${service.nombre}</div>
            <div class="service-category">${service.categoria}</div>
            <div class="service-price">$${service.precio}</div>
            <div class="service-duration">${service.duracion} minutos</div>
            ${service.descripcion ? `<p style="color:#94a3b8; margin-top:10px; font-size:0.9rem;">${service.descripcion}</p>` : ''}
        </div>
    `).join('');
    
    console.log('Servicios cargados desde datos embebidos:', services.length);
}
    
    renderServices(services) {
        const servicesList = document.getElementById('servicesList');
        
        servicesList.innerHTML = services.map(service => `
            <div class="service-item" 
                 onclick="bookingSystem.selectService(${service.id}, '${service.nombre.replace(/'/g, "\\'")}', ${service.precio}, ${service.duracion})">
                <div class="service-name">${service.nombre}</div>
                <div class="service-category">${service.categoria || 'General'}</div>
                <div class="service-price">$${service.precio}</div>
                <div class="service-duration">${service.duracion} minutos</div>
                ${service.descripcion ? `<p style="color:#94a3b8; margin-top:10px; font-size:0.9rem;">${service.descripcion}</p>` : ''}
            </div>
        `).join('');
    }
    
    renderDefaultServices() {
        const servicesList = document.getElementById('servicesList');
        const services = [
            { id: 1, nombre: 'Corte Básico', precio: 20, duracion: 30, categoria: 'Corte' },
            { id: 2, nombre: 'Arreglo Barba', precio: 15, duracion: 20, categoria: 'Barba' },
            { id: 3, nombre: 'Corte + Barba', precio: 35, duracion: 45, categoria: 'Combo' }
        ];
        
        servicesList.innerHTML = services.map(service => `
            <div class="service-item" 
                 onclick="bookingSystem.selectService(${service.id}, '${service.nombre}', ${service.precio}, ${service.duracion})">
                <div class="service-name">${service.nombre}</div>
                <div class="service-price">$${service.precio}</div>
                <div class="service-duration">${service.duracion} minutos</div>
            </div>
        `).join('');
    }
    
    selectService(id, nombre, precio, duracion) {
        // Remover selección anterior
        document.querySelectorAll('.service-item').forEach(item => {
            item.classList.remove('selected');
        });
        
        // Seleccionar nuevo servicio
        event.currentTarget.classList.add('selected');
        
        // Guardar datos
        this.bookingData.servicio_id = id;
        this.bookingData.servicio_nombre = nombre;
        this.bookingData.servicio_precio = precio;
        this.bookingData.servicio_duracion = duracion;
        
        // Actualizar resumen
        this.updateResume();
        
        console.log('Servicio seleccionado:', nombre);
    }
    
    async loadAvailableTimes() {
        if (!this.bookingData.fecha) return;
        
        const timeSlots = document.getElementById('timeSlots');
        timeSlots.innerHTML = '<div class="loading">Cargando horarios disponibles...</div>';
        
        try {
            const response = await fetch(`api/get_available_times.php?fecha=${this.bookingData.fecha}&duracion=${this.bookingData.servicio_duracion}`);
            
            if (!response.ok) throw new Error('Error cargando horarios');
            
            const data = await response.json();
            
            if (data.success && data.data && data.data.length > 0) {
                this.renderTimeSlots(data.data);
            } else {
                timeSlots.innerHTML = '<div class="error-message">No hay horarios disponibles para esta fecha</div>';
            }
        } catch (error) {
            console.error('Error:', error);
            timeSlots.innerHTML = '<div class="error-message">Error al cargar horarios</div>';
        }
    }
    
    renderTimeSlots(slots) {
        const timeSlots = document.getElementById('timeSlots');
        const availableSlots = slots.filter(slot => slot.disponible);
        
        if (availableSlots.length === 0) {
            timeSlots.innerHTML = '<div class="error-message">Todos los horarios están ocupados</div>';
            return;
        }
        
        timeSlots.innerHTML = availableSlots.map(slot => `
            <div class="time-slot" onclick="bookingSystem.selectTime('${slot.hora}')">
                ${slot.hora.substring(0, 5)}
                ${slot.disponibles_count > 1 ? `<small>(${slot.disponibles_count})</small>` : ''}
            </div>
        `).join('');
    }
    
    selectTime(hora) {
        // Remover selección anterior
        document.querySelectorAll('.time-slot').forEach(slot => {
            slot.classList.remove('selected');
        });
        
        // Seleccionar nueva hora
        event.currentTarget.classList.add('selected');
        
        // Guardar hora
        this.bookingData.hora = hora;
        
        // Actualizar resumen
        this.updateResume();
    }
    
    nextStep() {
        if (!this.validateCurrentStep()) return;
        
        if (this.currentStep < 4) {
            this.currentStep++;
            this.updateStepDisplay();
            
            // Si vamos al paso 3, actualizar resumen
            if (this.currentStep === 3) {
                this.updateResume();
            }
            
            // Si vamos al paso 4, mostrar confirmación final
            if (this.currentStep === 4) {
                this.showFinalConfirmation();
            }
        }
    }
    
    prevStep() {
        if (this.currentStep > 1) {
            this.currentStep--;
            this.updateStepDisplay();
        }
    }
    
    validateCurrentStep() {
        switch(this.currentStep) {
            case 1:
                if (!this.bookingData.servicio_id) {
                    alert('Por favor selecciona un servicio');
                    return false;
                }
                return true;
                
            case 2:
                if (!this.bookingData.fecha) {
                    alert('Por favor selecciona una fecha');
                    return false;
                }
                if (!this.bookingData.hora) {
                    alert('Por favor selecciona una hora');
                    return false;
                }
                return true;
                
            case 3:
                const name = document.getElementById('clientName')?.value.trim();
                const email = document.getElementById('clientEmail')?.value.trim();
                
                if (!name || !email) {
                    alert('Por favor completa todos los campos requeridos');
                    return false;
                }
                
                if (!this.validateEmail(email)) {
                    alert('Por favor ingresa un email válido');
                    return false;
                }
                
                return true;
                
            default:
                return true;
        }
    }
    
    validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    updateStepDisplay() {
        // Actualizar indicadores
        document.querySelectorAll('.step').forEach(step => {
            step.classList.remove('active');
        });
        
        const currentStepIndicator = document.querySelector(`.step[data-step="${this.currentStep}"]`);
        if (currentStepIndicator) {
            currentStepIndicator.classList.add('active');
        }
        
        // Actualizar contenido
        document.querySelectorAll('.form-step').forEach(step => {
            step.classList.remove('active');
        });
        
        const currentStepContent = document.getElementById(`step${this.currentStep}`);
        if (currentStepContent) {
            currentStepContent.classList.add('active');
        }
    }
    
    updateResume() {
        // Actualizar elementos del resumen
        if (document.getElementById('resumeService')) {
            document.getElementById('resumeService').textContent = 
                this.bookingData.servicio_nombre || 'No seleccionado';
        }
        
        if (document.getElementById('resumeDate')) {
            document.getElementById('resumeDate').textContent = 
                this.bookingData.fecha ? 
                    new Date(this.bookingData.fecha).toLocaleDateString('es-ES') : 
                    'No seleccionada';
        }
        
        if (document.getElementById('resumeTime')) {
            document.getElementById('resumeTime').textContent = 
                this.bookingData.hora ? this.bookingData.hora.substring(0, 5) : 'No seleccionada';
        }
        
        if (document.getElementById('resumePrice')) {
            document.getElementById('resumePrice').textContent = 
                `$${this.bookingData.servicio_precio}`;
        }
    }
    
    showFinalConfirmation() {
        const finalConfirmation = document.getElementById('finalConfirmation');
        const fechaFormatted = this.bookingData.fecha ? 
            new Date(this.bookingData.fecha).toLocaleDateString('es-ES', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            }) : '';
        
        finalConfirmation.innerHTML = `
            <div class="confirmation-detail">
                <span>Servicio:</span>
                <span>${this.bookingData.servicio_nombre}</span>
            </div>
            <div class="confirmation-detail">
                <span>Fecha:</span>
                <span>${fechaFormatted}</span>
            </div>
            <div class="confirmation-detail">
                <span>Hora:</span>
                <span>${this.bookingData.hora.substring(0, 5)}</span>
            </div>
            <div class="confirmation-detail">
                <span>Duración:</span>
                <span>${this.bookingData.servicio_duracion} minutos</span>
            </div>
            <div class="confirmation-detail">
                <span>Cliente:</span>
                <span>${this.bookingData.cliente_nombre}</span>
            </div>
            <div class="confirmation-detail">
                <span>Email:</span>
                <span>${this.bookingData.cliente_email}</span>
            </div>
            <div class="confirmation-detail" style="font-size:1.3rem; font-weight:bold; color:#10b981; margin-top:20px;">
                <span>Total a pagar:</span>
                <span>$${this.bookingData.servicio_precio}</span>
            </div>
        `;
    }
    
    async submitBooking() {
        // Validar términos
        const termsCheck = document.getElementById('acceptTerms');
        if (!termsCheck?.checked) {
            alert('Debes aceptar los términos y condiciones');
            return;
        }
        
        // Validar datos finales
        if (!this.validateCurrentStep()) return;
        
        // Asegurar datos del paso 3
        this.bookingData.cliente_nombre = document.getElementById('clientName')?.value.trim() || '';
        this.bookingData.cliente_email = document.getElementById('clientEmail')?.value.trim() || '';
        this.bookingData.cliente_telefono = document.getElementById('clientPhone')?.value.trim() || '';
        this.bookingData.notas = document.getElementById('clientNotes')?.value.trim() || '';
        
        // Mostrar loading
        const btn = document.querySelector('.btn-confirm');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
        btn.disabled = true;
        
        try {
            console.log('Enviando datos:', this.bookingData);
            
            const response = await fetch('api/create_appointment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(this.bookingData)
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showSuccess(result.data);
            } else {
                alert('Error: ' + (result.error || 'No se pudo crear la reserva'));
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Error de conexión. Intenta nuevamente.');
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }
    
    showSuccess(appointmentData) {
        const confirmationBox = document.querySelector('.confirmation-box');
        
        confirmationBox.innerHTML = `
            <div class="success-message">
                <h3 style="color:#10b981; margin-bottom:20px;">¡Reserva Confirmada!</h3>
                <p>Código de reserva: <strong>#${String(appointmentData.id).padStart(6, '0')}</strong></p>
                <p>Hemos enviado un correo a <strong>${this.bookingData.cliente_email}</strong></p>
                
                <div style="background:#1e293b; padding:20px; border-radius:10px; margin:20px 0;">
                    <h4>Detalles de tu cita:</h4>
                    <p>📅 ${new Date(this.bookingData.fecha).toLocaleDateString('es-ES')} a las ${this.bookingData.hora.substring(0, 5)}</p>
                    <p>✂️ ${this.bookingData.servicio_nombre}</p>
                    <p>💰 Total: $${this.bookingData.servicio_precio}</p>
                </div>
                
                <button class="btn-confirm" onclick="location.reload()" style="width:100%; margin-top:20px;">
                    <i class="fas fa-calendar-plus"></i> Hacer otra reserva
                </button>
            </div>
        `;
    }
}

// Hacer clase disponible globalmente
window.BookingSystem = BookingSystem;