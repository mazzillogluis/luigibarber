// Sistema de Reservas - Barbería Futura (Versión Corregida)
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
            barbero_id: 'any',
            barbero_nombre: 'Cualquier barbero',
            cliente_nombre: '',
            cliente_email: '',
            cliente_telefono: '',
            notas: ''
        };
        
        this.init();
    }
    
    async init() {
        console.log('Booking system initialized');
        await this.loadServices();
        this.setupEventListeners();
        this.setupCalendar();
        this.updateStepDisplay();
    }
    
    setupEventListeners() {
        // Botones de navegación
        document.querySelectorAll('.btn-next').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.nextStep();
            });
        });
        
        document.querySelectorAll('.btn-prev').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.prevStep();
            });
        });
        
        // Formulario
        const bookingForm = document.getElementById('bookingForm');
        if (bookingForm) {
            bookingForm.addEventListener('submit', (e) => this.submitBooking(e));
        }
    }
    
    setupCalendar() {
        // Establecer fecha mínima (mañana)
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const tomorrowStr = tomorrow.toISOString().split('T')[0];
        this.bookingData.fecha = tomorrowStr;
        
        // Botones de fecha rápida
        document.querySelectorAll('.quick-date').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const days = parseInt(e.currentTarget.dataset.days);
                this.setQuickDate(days);
            });
        });
    }
    
    async loadServices() {
        console.log('Loading services...');
        const container = document.getElementById('servicesContainer');
        
        try {
            // Intenta cargar desde la API
            const response = await fetch('api/get_services.php');
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('API response:', data);
            
            if (data.success && data.data && data.data.length > 0) {
                this.renderServices(data.data);
            } else {
                this.renderDefaultServices();
            }
        } catch (error) {
            console.error('Error loading services from API:', error);
            this.renderDefaultServices();
        }
    }
    
    renderServices(services) {
        const container = document.getElementById('servicesContainer');
        
        container.innerHTML = services.map(service => `
            <div class="service-card" 
                 data-id="${service.id}"
                 data-nombre="${service.nombre}"
                 data-precio="${service.precio}"
                 data-duracion="${service.duracion}">
                <div class="service-icon">
                    <i class="fas fa-${this.getServiceIcon(service.categoria)}"></i>
                </div>
                <h4 class="service-title">${service.nombre}</h4>
                ${service.descripcion ? `<p class="service-description">${service.descripcion}</p>` : ''}
                <div class="service-meta">
                    <span class="service-price">$${service.precio}</span>
                    <span class="service-duration">
                        <i class="fas fa-clock"></i> ${service.duracion} min
                    </span>
                </div>
                ${service.categoria ? `<div class="service-category">${service.categoria}</div>` : ''}
            </div>
        `).join('');
        
        // Agregar event listeners
        document.querySelectorAll('.service-card').forEach(card => {
            card.addEventListener('click', () => {
                this.selectService(
                    parseInt(card.dataset.id),
                    card.dataset.nombre,
                    parseFloat(card.dataset.precio),
                    parseInt(card.dataset.duracion)
                );
            });
        });
        
        console.log(`Services rendered: ${services.length}`);
    }
    
    renderDefaultServices() {
        console.log('Rendering default services');
        const services = [
            {
                id: 1,
                nombre: "Corte Futurista",
                descripcion: "Técnicas avanzadas con herramientas de última generación",
                precio: 25,
                duracion: 30,
                categoria: "Corte"
            },
            {
                id: 2,
                nombre: "Barba Digital",
                descripcion: "Diseño de barba con precisión milimétrica",
                precio: 18,
                duracion: 30,
                categoria: "Barba"
            },
            {
                id: 3,
                nombre: "Tratamiento Holográfico",
                descripcion: "Análisis capilar con tecnología holográfica",
                precio: 35,
                duracion: 45,
                categoria: "Tratamiento"
            },
            {
                id: 4,
                nombre: "Combo Galáctico",
                descripcion: "Corte + barba + tratamiento completo",
                precio: 60,
                duracion: 60,
                categoria: "Combo"
            }
        ];
        
        this.renderServices(services);
    }
    
    getServiceIcon(category) {
        const icons = {
            'Corte': 'scissors',
            'Barba': 'user-tie',
            'Tratamiento': 'spa',
            'Combo': 'stars',
            'Cuidado': 'spray-can'
        };
        return icons[category] || 'cut';
    }
    
    selectService(id, nombre, precio, duracion) {
        console.log('Selecting service:', { id, nombre, precio, duracion });
        
        // Remover selección anterior
        document.querySelectorAll('.service-card').forEach(card => {
            card.classList.remove('selected');
        });
        
        // Seleccionar nueva tarjeta
        const selectedCard = document.querySelector(`.service-card[data-id="${id}"]`);
        if (selectedCard) {
            selectedCard.classList.add('selected');
        }
        
        // Actualizar datos
        this.bookingData.servicio_id = id;
        this.bookingData.servicio_nombre = nombre;
        this.bookingData.servicio_precio = precio;
        this.bookingData.servicio_duracion = duracion;
        
        console.log('Booking data updated:', this.bookingData);
    }
    
    nextStep() {
        console.log('Moving to next step from:', this.currentStep);
        
        if (!this.validateCurrentStep()) {
            return;
        }
        
        if (this.currentStep < 4) {
            this.currentStep++;
            this.updateStepDisplay();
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
                    this.showError('Por favor selecciona un servicio');
                    return false;
                }
                return true;
                
            case 2:
                if (!this.bookingData.fecha) {
                    this.showError('Por favor selecciona una fecha');
                    return false;
                }
                if (!this.bookingData.hora) {
                    this.showError('Por favor selecciona un horario');
                    return false;
                }
                return true;
                
            case 3:
                const name = document.getElementById('clientName')?.value.trim();
                const email = document.getElementById('clientEmail')?.value.trim();
                
                if (!name || !email) {
                    this.showError('Por favor completa todos los campos requeridos');
                    return false;
                }
                
                if (!this.validateEmail(email)) {
                    this.showError('Por favor ingresa un email válido');
                    return false;
                }
                
                return true;
                
            default:
                return true;
        }
    }
    
    updateStepDisplay() {
        console.log('Updating to step:', this.currentStep);
        
        // Actualizar indicadores de paso
        document.querySelectorAll('.step').forEach(step => {
            step.classList.remove('active');
        });
        
        const currentStepEl = document.querySelector(`.step[data-step="${this.currentStep}"]`);
        if (currentStepEl) {
            currentStepEl.classList.add('active');
        }
        
        // Actualizar contenido
        document.querySelectorAll('.wizard-step').forEach(step => {
            step.classList.remove('active');
        });
        
        const currentContent = document.getElementById(`step${this.currentStep}-content`);
        if (currentContent) {
            currentContent.classList.add('active');
        }
        
        // Si estamos en el paso 3, actualizar el resumen
        if (this.currentStep === 3) {
            this.updateResume();
        }
    }
    
    updateResume() {
        const container = document.getElementById('resumeDetails');
        if (!container) return;
        
        const fecha = this.bookingData.fecha ? new Date(this.bookingData.fecha) : null;
        const fechaStr = fecha ? 
            `${fecha.getDate()}/${fecha.getMonth() + 1}/${fecha.getFullYear()}` : 
            'No seleccionada';
        
        container.innerHTML = `
            <div class="resume-item">
                <span class="resume-label">Servicio:</span>
                <span class="resume-value">${this.bookingData.servicio_nombre || 'No seleccionado'}</span>
            </div>
            <div class="resume-item">
                <span class="resume-label">Fecha:</span>
                <span class="resume-value">${fechaStr}</span>
            </div>
            <div class="resume-item">
                <span class="resume-label">Hora:</span>
                <span class="resume-value">${this.bookingData.hora || 'No seleccionada'}</span>
            </div>
            <div class="resume-item">
                <span class="resume-label">Barbero:</span>
                <span class="resume-value">${this.bookingData.barbero_nombre}</span>
            </div>
            <div class="resume-item">
                <span class="resume-label">Total:</span>
                <span class="resume-price">$${this.bookingData.servicio_precio || '0'}</span>
            </div>
        `;
    }
    
    setQuickDate(days) {
        const date = new Date();
        date.setDate(date.getDate() + days);
        const dateStr = date.toISOString().split('T')[0];
        
        this.bookingData.fecha = dateStr;
        this.showMessage(`Fecha establecida: ${dateStr}`);
    }
    
    validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    async submitBooking(e) {
        e.preventDefault();
        console.log('Submitting booking...');
        
        // Obtener datos del paso 3
        this.bookingData.cliente_nombre = document.getElementById('clientName').value.trim();
        this.bookingData.cliente_email = document.getElementById('clientEmail').value.trim();
        this.bookingData.cliente_telefono = document.getElementById('clientPhone')?.value.trim() || '';
        this.bookingData.notas = document.getElementById('clientNotes')?.value.trim() || '';
        
        // Validar términos
        const termsCheck = document.getElementById('termsCheck');
        if (termsCheck && !termsCheck.checked) {
            this.showError('Debes aceptar los términos y condiciones');
            return;
        }
        
        // Mostrar loading
        const submitBtn = document.getElementById('submitBooking');
        if (submitBtn) {
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            submitBtn.disabled = true;
        }
        
        try {
            console.log('Sending data:', this.bookingData);
            
            const response = await fetch('api/create_appointment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(this.bookingData)
            });
            
            const result = await response.json();
            console.log('API response:', result);
            
            if (result.success) {
                this.showSuccess(result.data);
            } else {
                this.showError(result.error || 'Error al crear la reserva');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Confirmar Reserva';
                    submitBtn.disabled = false;
                }
            }
        } catch (error) {
            console.error('Error submitting booking:', error);
            this.showError('Error de conexión. Intenta nuevamente.');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Confirmar Reserva';
                submitBtn.disabled = false;
            }
        }
    }
    
    showSuccess(appointmentData) {
        const wizardContent = document.querySelector('.wizard-content');
        if (!wizardContent) return;
        
        wizardContent.innerHTML = `
            <div class="success-booking">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3>¡Reserva Confirmada!</h3>
                <p class="success-code">Código: #${String(appointmentData.id).padStart(6, '0')}</p>
                
                <div class="appointment-summary">
                    <h4>Detalles de tu cita:</h4>
                    <div class="summary-item">
                        <i class="fas fa-cut"></i>
                        <span>${this.bookingData.servicio_nombre}</span>
                    </div>
                    <div class="summary-item">
                        <i class="fas fa-calendar"></i>
                        <span>${this.bookingData.fecha} a las ${this.bookingData.hora}</span>
                    </div>
                    <div class="summary-item">
                        <i class="fas fa-user-tie"></i>
                        <span>${this.bookingData.barbero_nombre}</span>
                    </div>
                    <div class="summary-item total">
                        <i class="fas fa-credit-card"></i>
                        <span>Total: $${this.bookingData.servicio_precio}</span>
                    </div>
                </div>
                
                <div class="success-actions">
                    <button onclick="location.reload()" class="btn-primary">
                        <i class="fas fa-calendar-plus"></i> Nueva Reserva
                    </button>
                </div>
            </div>
        `;
    }
    
    showError(message) {
        alert(message); // Temporal - cambiar por un toast mejor
    }
    
    showMessage(message) {
        console.log(message);
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    console.log('DOM loaded, initializing booking system...');
    window.bookingSystem = new BookingSystem();
});