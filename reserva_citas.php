<?php
// ============= CONFIGURACIÓN DE ERRORES =============
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

// ============= INICIAR SESIÓN =============
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============= CONTROL DE TIEMPO DE SESIÓN =============
$timeout = 1800; // 30 minutos en segundos

// Verificar si la sesión de reserva ha expirado
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $timeout)) {
    // La sesión ha expirado, destruirla completamente
    session_destroy();
    session_start();
    $_SESSION['sesion_expirada'] = true;
}

// Actualizar última actividad
$_SESSION['LAST_ACTIVITY'] = time();

// ============= REINICIAR RESERVA SI HA PASADO MUCHO TIEMPO =============
// Si hay más de 15 minutos desde que comenzó la reserva, reiniciar
if (isset($_SESSION['INICIO_RESERVA']) && (time() - $_SESSION['INICIO_RESERVA'] > 900)) { // 15 minutos
    $_SESSION['reserva_paso'] = 1;
    $_SESSION['datos_cliente'] = [
        'nombre' => '',
        'email' => '',
        'telefono' => ''
    ];
    $_SESSION['servicio_seleccionado'] = null;
    $_SESSION['fecha_hora_seleccionada'] = [
        'fecha' => '',
        'hora' => ''
    ];
    $_SESSION['barbero_seleccionado'] = null;
    $_SESSION['cita_id'] = null;
    $_SESSION['INICIO_RESERVA'] = time(); // Reiniciar timer
}

// ============= REINICIAR CON PARÁMETRO GET =============
// Permitir reiniciar con ?reset=1
if (isset($_GET['reset']) && $_GET['reset'] == 1) {
    $_SESSION['reserva_paso'] = 1;
    $_SESSION['datos_cliente'] = [
        'nombre' => '',
        'email' => '',
        'telefono' => ''
    ];
    $_SESSION['servicio_seleccionado'] = null;
    $_SESSION['fecha_hora_seleccionada'] = [
        'fecha' => '',
        'hora' => ''
    ];
    $_SESSION['barbero_seleccionado'] = null;
    $_SESSION['cita_id'] = null;
    $_SESSION['INICIO_RESERVA'] = time();
    header('Location: reserva_citas.php');
    exit;
}

// ============= INICIALIZAR VARIABLES DE SESIÓN =============
// Siempre asegurarnos de que las variables existen
if (!isset($_SESSION['reserva_paso'])) {
    $_SESSION['reserva_paso'] = 1;
}

if (!isset($_SESSION['datos_cliente'])) {
    $_SESSION['datos_cliente'] = [
        'nombre' => '',
        'email' => '',
        'telefono' => ''
    ];
}

if (!isset($_SESSION['servicio_seleccionado'])) {
    $_SESSION['servicio_seleccionado'] = null;
}

if (!isset($_SESSION['fecha_hora_seleccionada'])) {
    $_SESSION['fecha_hora_seleccionada'] = [
        'fecha' => '',
        'hora' => ''
    ];
}

if (!isset($_SESSION['barbero_seleccionado'])) {
    $_SESSION['barbero_seleccionado'] = null;
}

if (!isset($_SESSION['cita_id'])) {
    $_SESSION['cita_id'] = null;
}

if (!isset($_SESSION['INICIO_RESERVA'])) {
    $_SESSION['INICIO_RESERVA'] = time(); // Marcar inicio de reserva
}

// ============= CONEXIÓN A BASE DE DATOS =============
try {
    $host = 'localhost';
    $dbname = 'gerardobarberdb';
    $username = 'root';
    $password = '';
    
    $conn = new mysqli($host, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Error de conexión a la base de datos: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die("Error crítico: " . $e->getMessage());
}

// ============= FUNCIONES DE BASE DE DATOS =============
function obtenerServicios($conn) {
    $sql = "SELECT id, nombre, descripcion, precio, duracion, categoria, caracteristicas 
            FROM servicios 
            WHERE activo = 1 
            ORDER BY orden, nombre";
    
    $result = $conn->query($sql);
    
    if (!$result) {
        error_log("Error en obtenerServicios: " . $conn->error);
        return [];
    }
    
    $servicios = [];
    while ($row = $result->fetch_assoc()) {
        $servicios[] = $row;
    }
    
    return $servicios;
}

function obtenerBarberos($conn) {
    $sql = "SELECT id, nombre, especialidad 
            FROM usuarios 
            WHERE rol = 'barbero' 
            AND estado = 'activo'
            ORDER BY nombre";
    
    $result = $conn->query($sql);
    
    if (!$result) {
        error_log("Error en obtenerBarberos: " . $conn->error);
        return [];
    }
    
    $barberos = [];
    while ($row = $result->fetch_assoc()) {
        $barberos[] = $row;
    }
    
    return $barberos;
}

// ============= MANEJAR ENVÍO DEL FORMULARIO =============
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Botón "Anterior"
    if (isset($_POST['anterior'])) {
        $_SESSION['reserva_paso'] = max(1, $_SESSION['reserva_paso'] - 1);
    }
    // Nueva reserva
    elseif (isset($_POST['nueva_reserva'])) {
        // Reiniciar todas las variables de sesión para la reserva
        $_SESSION['reserva_paso'] = 1;
        $_SESSION['datos_cliente'] = [
            'nombre' => '',
            'email' => '',
            'telefono' => ''
        ];
        $_SESSION['servicio_seleccionado'] = null;
        $_SESSION['fecha_hora_seleccionada'] = [
            'fecha' => '',
            'hora' => ''
        ];
        $_SESSION['barbero_seleccionado'] = null;
        $_SESSION['cita_id'] = null;
        $_SESSION['INICIO_RESERVA'] = time(); // Reiniciar timer
    }
    // Procesar paso actual
    else {
        switch ($_SESSION['reserva_paso']) {
            case 1:
                if (!empty($_POST['nombre']) && !empty($_POST['email']) && !empty($_POST['telefono'])) {
                    $_SESSION['datos_cliente'] = [
                        'nombre' => trim($_POST['nombre']),
                        'email' => trim($_POST['email']),
                        'telefono' => trim($_POST['telefono'])
                    ];
                    $_SESSION['reserva_paso'] = 2;
                }
                break;
                
            case 2:
                if (!empty($_POST['servicio_id'])) {
                    $_SESSION['servicio_seleccionado'] = (int)$_POST['servicio_id'];
                    $_SESSION['reserva_paso'] = 3;
                }
                break;
                
            case 3:
                if (!empty($_POST['fecha']) && !empty($_POST['hora'])) {
                    $_SESSION['fecha_hora_seleccionada'] = [
                        'fecha' => $_POST['fecha'],
                        'hora' => $_POST['hora']
                    ];
                    $_SESSION['reserva_paso'] = 4;
                }
                break;
                
            case 4:
                $barbero_id = !empty($_POST['barbero_id']) ? (int)$_POST['barbero_id'] : null;
                $_SESSION['barbero_seleccionado'] = $barbero_id;
                
                // Registrar la cita
                if (registrarCita($conn)) {
                    $_SESSION['reserva_paso'] = 5;
                }
                break;
        }
    }
    
    // Redirigir para evitar reenvío del formulario
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// ============= FUNCIÓN PARA REGISTRAR CITA =============
function registrarCita($conn) {
    try {
        // Verificar que tenemos todos los datos necesarios
        if (empty($_SESSION['servicio_seleccionado']) || 
            empty($_SESSION['datos_cliente']['nombre']) ||
            empty($_SESSION['fecha_hora_seleccionada']['fecha'])) {
            error_log("Datos incompletos para registrar cita");
            return false;
        }
        
        // Obtener información del servicio
        $stmt = $conn->prepare("SELECT nombre, duracion FROM servicios WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['servicio_seleccionado']);
        $stmt->execute();
        $servicio = $stmt->get_result()->fetch_assoc();
        
        if (!$servicio) {
            error_log("Servicio no encontrado: " . $_SESSION['servicio_seleccionado']);
            return false;
        }
        
        // Preparar datos
        $cliente = $_SESSION['datos_cliente'];
        $fecha_hora = $_SESSION['fecha_hora_seleccionada'];
        $barbero_id = $_SESSION['barbero_seleccionado'];
        
        // Insertar en la base de datos
        if ($barbero_id === null) {
            $sql = "INSERT INTO citas (
                cliente_nombre, cliente_email, cliente_telefono,
                servicio, fecha, hora, duracion, estado, notas
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'registrada', 'Reserva online')";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssi",
                $cliente['nombre'],
                $cliente['email'],
                $cliente['telefono'],
                $servicio['nombre'],
                $fecha_hora['fecha'],
                $fecha_hora['hora'],
                $servicio['duracion']
            );
        } else {
            $sql = "INSERT INTO citas (
                cliente_nombre, cliente_email, cliente_telefono,
                barbero_id, servicio, fecha, hora, duracion, estado, notas
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'registrada', 'Reserva online')";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssisssi",
                $cliente['nombre'],
                $cliente['email'],
                $cliente['telefono'],
                $barbero_id,
                $servicio['nombre'],
                $fecha_hora['fecha'],
                $fecha_hora['hora'],
                $servicio['duracion']
            );
        }
        
        if ($stmt->execute()) {
            $_SESSION['cita_id'] = $stmt->insert_id;
            
            // Crear directorio para correos si no existe
            $correo_dir = 'assets/correos/';
            if (!file_exists($correo_dir)) {
                mkdir($correo_dir, 0777, true);
            }
            
            // Crear archivo de confirmación
            $fecha_formateada = date('d/m/Y', strtotime($fecha_hora['fecha']));
            $hora_formateada = date('h:i A', strtotime($fecha_hora['hora']));
            
            $confirmacion = "CONFIRMACIÓN DE CITA #{$_SESSION['cita_id']}\n";
            $confirmacion .= "================================\n";
            $confirmacion .= "Cliente: {$cliente['nombre']}\n";
            $confirmacion .= "Email: {$cliente['email']}\n";
            $confirmacion .= "Teléfono: {$cliente['telefono']}\n";
            $confirmacion .= "Servicio: {$servicio['nombre']}\n";
            $confirmacion .= "Fecha: {$fecha_formateada}\n";
            $confirmacion .= "Hora: {$hora_formateada}\n";
            $confirmacion .= "Duración: {$servicio['duracion']} minutos\n";
            $confirmacion .= "Barbero: " . ($barbero_id ? "Específico" : "Asignación automática") . "\n";
            $confirmacion .= "Estado: Registrada\n";
            $confirmacion .= "Fecha de registro: " . date('d/m/Y H:i:s') . "\n";
            
            file_put_contents($correo_dir . $_SESSION['cita_id'] . '.txt', $confirmacion);
            
            return true;
        } else {
            error_log("Error al ejecutar INSERT: " . $stmt->error);
            return false;
        }
        
    } catch (Exception $e) {
        error_log("Excepción en registrarCita: " . $e->getMessage());
        return false;
    }
}

// ============= HTML Y PRESENTACIÓN =============
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserva de Citas - Barbería Futurista</title>
    <link rel="stylesheet" href="assets/css/reserva_estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap">
    <style>
        /* Estilos adicionales para mejorar la presentación */
        body { 
            font-family: 'Montserrat', sans-serif; 
            margin: 0; 
            padding: 20px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(90deg, #8B4513, #D2691E);
            color: white;
            padding: 30px;
            position: relative;
        }
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            position: relative;
            z-index: 2;
        }
        .logo i {
            font-size: 2.8rem;
            color: #FFD700;
        }
        .logo h1 {
            font-size: 2.2rem;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        .progreso {
            position: relative;
            z-index: 2;
        }
        .pasos {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }
        .paso {
            display: flex;
            flex-direction: column;
            align-items: center;
            z-index: 2;
            flex: 1;
        }
        .circulo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: white;
            color: #8B4513;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.4rem;
            border: 4px solid white;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            transition: all 0.3s;
        }
        .paso.activo .circulo {
            background: #FFD700;
            color: #222;
            transform: scale(1.1);
        }
        .paso.completado .circulo {
            background: #28a745;
            color: white;
        }
        .texto-paso {
            margin-top: 10px;
            font-size: 0.95rem;
            text-align: center;
            font-weight: 600;
            text-transform: uppercase;
        }
        .linea {
            flex: 1;
            height: 6px;
            background: white;
            margin: 0 10px;
            position: relative;
            top: -30px;
            border-radius: 3px;
        }
        .linea.completada {
            background: #28a745;
        }
        .contenido-principal {
            padding: 40px;
            min-height: 500px;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
        }
        .formulario-reserva {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .titulo-paso {
            color: #8B4513;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 4px solid #FFD700;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .grupo-formulario {
            margin-bottom: 25px;
        }
        .grupo-formulario label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #222;
        }
        .grupo-formulario input,
        .grupo-formulario select {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: 'Montserrat', sans-serif;
        }
        .grupo-formulario input:focus,
        .grupo-formulario select:focus {
            border-color: #8B4513;
            outline: none;
            box-shadow: 0 0 0 4px rgba(139, 69, 19, 0.1);
            transform: translateY(-2px);
        }
        .grid-servicios {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin: 30px 0;
        }
        .card-servicio {
            background: white;
            border-radius: 15px;
            padding: 25px;
            border: 3px solid transparent;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .card-servicio:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        .card-servicio.seleccionado {
            border-color: #8B4513;
            background: linear-gradient(135deg, #fff, #F5F5DC);
        }
        .precio {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #8B4513;
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: bold;
            font-size: 1.1rem;
        }
        .card-servicio h3 {
            color: #8B4513;
            margin-bottom: 10px;
            font-size: 1.4rem;
        }
        .detalles-servicio {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            font-size: 0.9rem;
        }
        .detalles-servicio i {
            color: #D2691E;
            margin-right: 5px;
        }
        .selector-fecha {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        .calendario, .horarios {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .grid-horas {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 12px;
            margin-top: 20px;
            max-height: 300px;
            overflow-y: auto;
            padding: 10px;
        }
        .hora-slot {
            padding: 15px;
            background: #f8f9fa;
            border: 2px solid #ddd;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }
        .hora-slot:hover {
            background: #F5F5DC;
            border-color: #D2691E;
            transform: scale(1.05);
        }
        .hora-slot.seleccionada {
            background: #8B4513;
            color: white;
            border-color: #8B4513;
            transform: scale(1.05);
        }
        .grid-barberos {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin: 30px 0;
        }
        .card-barbero {
            background: white;
            border-radius: 15px;
            padding: 25px;
            border: 3px solid transparent;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .card-barbero:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        .card-barbero.seleccionado {
            border-color: #8B4513;
            background: linear-gradient(135deg, #fff, #F5F5DC);
        }
        .avatar-barbero {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, #8B4513, #D2691E);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
        }
        .recomendacion {
            color: #28a745;
            font-weight: 500;
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .botones-navegacion {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding-top: 25px;
            border-top: 3px solid #eee;
        }
        .btn {
            padding: 14px 35px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'Montserrat', sans-serif;
            text-transform: uppercase;
        }
        .btn-anterior {
            background: #f8f9fa;
            color: #6c757d;
        }
        .btn-anterior:hover {
            background: #e9ecef;
            transform: translateX(-5px);
        }
        .btn-siguiente {
            background: #8B4513;
            color: white;
            box-shadow: 0 4px 15px rgba(139, 69, 19, 0.3);
        }
        .btn-siguiente:hover {
            background: #D2691E;
            transform: translateY(-5px);
        }
        .btn-confirmar {
            background: #28a745;
            color: white;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }
        .btn-confirmar:hover {
            background: #218838;
            transform: translateY(-5px);
        }
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }
        .confirmacion-exitosa {
            text-align: center;
            padding: 40px;
        }
        .icono-exito {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 20px;
        }
        .resumen-cita {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .detalle-cita {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #ddd;
            align-items: flex-start;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 700;
            color: #8B4513;
            flex: 1;
        }
        .info-value {
            color: #222;
            flex: 2;
            text-align: right;
        }
        .instrucciones {
            background: #F5F5DC;
            padding: 25px;
            border-radius: 10px;
            margin: 30px 0;
            border-left: 5px solid #ffc107;
        }
        .acciones-finales {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 40px;
            flex-wrap: wrap;
        }
        .footer {
            background: #222;
            color: white;
            padding: 25px;
            text-align: center;
        }
        .contacto {
            margin-top: 15px;
            display: flex;
            justify-content: center;
            gap: 25px;
            flex-wrap: wrap;
        }
        .contacto i {
            margin-right: 8px;
            color: #FFD700;
        }
        
        /* Contador de tiempo */
        #contador-tiempo {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #FFD700;
            color: #222;
            padding: 10px 15px;
            border-radius: 10px;
            font-weight: bold;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        #contador-tiempo.critico {
            background: #dc3545;
            color: white;
            animation: pulse 1s infinite;
        }
        
        /* Botón de reinicio rápido */
        .reinicio-rapido {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #8B4513;
            color: white;
            border: none;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            font-size: 1.5rem;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(139, 69, 19, 0.3);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        .reinicio-rapido:hover {
            background: #D2691E;
            transform: scale(1.1);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        @media (max-width: 768px) {
            .container { border-radius: 10px; }
            .header { padding: 20px; }
            .contenido-principal { padding: 20px; }
            .formulario-reserva { padding: 25px; }
            .selector-fecha { grid-template-columns: 1fr; }
            .grid-servicios, .grid-barberos { grid-template-columns: 1fr; }
            .botones-navegacion { flex-direction: column; gap: 15px; }
            .btn { width: 100%; justify-content: center; }
            .acciones-finales { flex-direction: column; }
            .contacto { flex-direction: column; gap: 10px; }
            #contador-tiempo { display: none; }
            .reinicio-rapido { bottom: 10px; right: 10px; }
        }
    </style>
</head>
<body>
    <!-- Contador de tiempo -->
    <?php if ($_SESSION['reserva_paso'] != 5): ?>
        <div id="contador-tiempo">
            <i class="fas fa-clock"></i>
            <span id="tiempo-restante">15:00</span>
        </div>
        
        <!-- Botón de reinicio rápido -->
        <button class="reinicio-rapido" onclick="reiniciarReserva()" title="Reiniciar reserva">
            <i class="fas fa-redo"></i>
        </button>
    <?php endif; ?>
    
    <div class="container">
        <header class="header">
            <div class="logo">
                <i class="fas fa-cut"></i>
                <h1>Barbería Futurista</h1>
            </div>
            
            <!-- Barra de progreso -->
            <div class="progreso">
                <div class="pasos">
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                        <div class="paso <?= ($i == $_SESSION['reserva_paso']) ? 'activo' : (($i < $_SESSION['reserva_paso']) ? 'completado' : '') ?>">
                            <div class="circulo"><?= $i ?></div>
                            <span class="texto-paso">
                                <?= ['Datos', 'Servicio', 'Fecha/Hora', 'Barbero'][$i-1] ?>
                            </span>
                        </div>
                        <?php if ($i < 4): ?>
                            <div class="linea <?= ($i < $_SESSION['reserva_paso']) ? 'completada' : '' ?>"></div>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            </div>
        </header>

        <main class="contenido-principal">
            <?php 
            // Mostrar mensaje si la sesión expiró
            if (isset($_SESSION['sesion_expirada'])): 
                unset($_SESSION['sesion_expirada']);
            ?>
                <div style="text-align: center; padding: 40px;">
                    <div style="font-size: 4rem; color: #dc3545; margin-bottom: 20px;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h2 style="color: #dc3545;">Sesión Expirada</h2>
                    <p>Tu sesión de reserva ha expirado por inactividad.</p>
                    <p>Serás redirigido automáticamente para comenzar una nueva reserva.</p>
                    <script>
                        setTimeout(function() {
                            window.location.href = 'reserva_citas.php?reset=1';
                        }, 3000);
                    </script>
                </div>
                
            <?php elseif ($_SESSION['reserva_paso'] == 5): ?>
                <!-- ============= PASO 5: RESUMEN ============= -->
                <div class="confirmacion-exitosa">
                    <div class="icono-exito">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    
                    <h2 class="titulo-paso" style="color: #28a745;">
                        <i class="fas fa-check"></i> ¡Reserva Confirmada!
                    </h2>
                    
                    <div style="background: #d4edda; padding: 30px; border-radius: 15px; margin: 30px 0; border-left: 5px solid #28a745;">
                        <p>Tu cita ha sido registrada exitosamente con el ID: <strong>#<?= $_SESSION['cita_id'] ?? 'N/A' ?></strong></p>
                        <p>Hemos guardado una confirmación en nuestro sistema.</p>
                        <p>Puedes imprimir este resumen para presentarlo en la barbería.</p>
                    </div>
                </div>

                <div class="resumen-cita">
                    <h3><i class="fas fa-file-alt"></i> Resumen de tu Cita</h3>
                    
                    <div class="detalle-cita">
                        <div class="info-item">
                            <span class="info-label">ID de Reserva:</span>
                            <span class="info-value">#<?= $_SESSION['cita_id'] ?? 'N/A' ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Cliente:</span>
                            <span class="info-value"><?= htmlspecialchars($_SESSION['datos_cliente']['nombre'] ?? '') ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Email:</span>
                            <span class="info-value"><?= htmlspecialchars($_SESSION['datos_cliente']['email'] ?? '') ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Teléfono:</span>
                            <span class="info-value"><?= htmlspecialchars($_SESSION['datos_cliente']['telefono'] ?? '') ?></span>
                        </div>
                        
                        <?php
                        // Obtener detalles del servicio
                        $servicio = null;
                        if ($_SESSION['servicio_seleccionado']) {
                            $stmt = $conn->prepare("SELECT nombre, precio, duracion FROM servicios WHERE id = ?");
                            $stmt->bind_param("i", $_SESSION['servicio_seleccionado']);
                            $stmt->execute();
                            $servicio = $stmt->get_result()->fetch_assoc();
                        }
                        ?>
                        
                        <div class="info-item">
                            <span class="info-label">Servicio:</span>
                            <span class="info-value">
                                <?= htmlspecialchars($servicio['nombre'] ?? 'No especificado') ?><br>
                                <small>Duración: <?= $servicio['duracion'] ?? '30' ?> minutos</small>
                            </span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Fecha y Hora:</span>
                            <span class="info-value">
                                <?= date('d/m/Y', strtotime($_SESSION['fecha_hora_seleccionada']['fecha'] ?? '')) ?><br>
                                <?= date('h:i A', strtotime($_SESSION['fecha_hora_seleccionada']['hora'] ?? '')) ?>
                            </span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Barbero:</span>
                            <span class="info-value">
                                <?php if ($_SESSION['barbero_seleccionado']): 
                                    $stmt = $conn->prepare("SELECT nombre FROM usuarios WHERE id = ?");
                                    $stmt->bind_param("i", $_SESSION['barbero_seleccionado']);
                                    $stmt->execute();
                                    $barbero = $stmt->get_result()->fetch_assoc();
                                    echo htmlspecialchars($barbero['nombre'] ?? 'Barbero específico');
                                else: ?>
                                    Asignación Automática
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <div class="info-item" style="border-top: 2px solid #8B4513; padding-top: 20px;">
                            <span class="info-label" style="font-size: 1.2rem;">Total:</span>
                            <span class="info-value" style="font-size: 1.2rem; font-weight: bold; color: #8B4513;">
                                $<?= number_format($servicio['precio'] ?? 0, 2) ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="instrucciones">
                        <h4><i class="fas fa-info-circle"></i> Instrucciones importantes:</h4>
                        <ul>
                            <li>Llega 10-15 minutos antes de tu cita</li>
                            <li>Trae tu ID de reserva (#<?= $_SESSION['cita_id'] ?? 'N/A' ?>)</li>
                            <li>Para modificaciones o cancelaciones: 555-1234</li>
                            <li>Política de cancelación: 24 horas de anticipación</li>
                        </ul>
                    </div>
                    
                    <div class="acciones-finales">
                        <form method="POST">
                            <button type="submit" name="nueva_reserva" class="btn btn-siguiente">
                                <i class="fas fa-plus-circle"></i> Hacer Otra Reserva
                            </button>
                        </form>
                        
                        <button onclick="window.print()" class="btn btn-anterior">
                            <i class="fas fa-print"></i> Imprimir Confirmación
                        </button>
                        
                        <a href="reserva_citas.php?reset=1" class="btn" style="background: #6c757d; color: white; text-decoration: none;">
                            <i class="fas fa-home"></i> Volver al Inicio
                        </a>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- ============= FORMULARIO DE RESERVA ============= -->
                <form method="POST" class="formulario-reserva" id="form-reserva">
                    <?php if ($_SESSION['reserva_paso'] == 1): ?>
                        <!-- ============= PASO 1: DATOS DEL CLIENTE ============= -->
                        <h2 class="titulo-paso"><i class="fas fa-user"></i> Tus Datos</h2>
                        <p style="color: #666; margin-bottom: 30px;">Por favor ingresa tus datos para la reserva. Todos los campos son requeridos.</p>
                        
                        <div class="grupo-formulario">
                            <label for="nombre"><i class="fas fa-user"></i> Nombre Completo *</label>
                            <input type="text" id="nombre" name="nombre" required 
                                   value="<?= htmlspecialchars($_SESSION['datos_cliente']['nombre'] ?? '') ?>"
                                   placeholder="Ej: Juan Pérez García">
                        </div>
                        
                        <div class="grupo-formulario">
                            <label for="email"><i class="fas fa-envelope"></i> Correo Electrónico *</label>
                            <input type="email" id="email" name="email" required 
                                   value="<?= htmlspecialchars($_SESSION['datos_cliente']['email'] ?? '') ?>"
                                   placeholder="ejemplo@email.com">
                        </div>
                        
                        <div class="grupo-formulario">
                            <label for="telefono"><i class="fas fa-phone"></i> Teléfono *</label>
                            <input type="tel" id="telefono" name="telefono" required 
                                   value="<?= htmlspecialchars($_SESSION['datos_cliente']['telefono'] ?? '') ?>"
                                   placeholder="Ej: 555-1234567">
                        </div>
                        
                        <div class="botones-navegacion">
                            <button type="button" class="btn btn-anterior" disabled>
                                <i class="fas fa-arrow-left"></i> Anterior
                            </button>
                            <button type="submit" class="btn btn-siguiente">
                                Siguiente <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                        
                    <?php elseif ($_SESSION['reserva_paso'] == 2): 
                        $servicios = obtenerServicios($conn);
                        ?>
                        <!-- ============= PASO 2: SERVICIOS ============= -->
                        <h2 class="titulo-paso"><i class="fas fa-cut"></i> Selecciona un Servicio</h2>
                        <p style="color: #666; margin-bottom: 30px;">Elige el servicio que deseas. Todos incluyen atención personalizada.</p>
                        
                        <?php if (!empty($servicios)): ?>
                            <div class="grid-servicios">
                                <?php foreach ($servicios as $servicio): ?>
                                    <div class="card-servicio <?= ($_SESSION['servicio_seleccionado'] == $servicio['id']) ? 'seleccionado' : '' ?>"
                                         onclick="seleccionarServicio(<?= $servicio['id'] ?>)">
                                        <input type="radio" name="servicio_id" value="<?= $servicio['id'] ?>" 
                                               id="servicio_<?= $servicio['id'] ?>"
                                               <?= ($_SESSION['servicio_seleccionado'] == $servicio['id']) ? 'checked' : '' ?>
                                               style="display: none;">
                                        
                                        <div class="precio">
                                            $<?= number_format($servicio['precio'], 2) ?>
                                        </div>
                                        
                                        <h3><?= htmlspecialchars($servicio['nombre']) ?></h3>
                                        
                                        <?php if ($servicio['descripcion']): ?>
                                            <p style="color: #666;"><?= htmlspecialchars($servicio['descripcion']) ?></p>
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
                                            <div style="margin-top: 10px; font-size: 0.9em; color: #D2691E;">
                                                <i class="fas fa-star"></i> <?= htmlspecialchars($servicio['caracteristicas']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <script>
                            function seleccionarServicio(servicioId) {
                                // Deseleccionar todos
                                document.querySelectorAll('.card-servicio').forEach(card => {
                                    card.classList.remove('seleccionado');
                                });
                                
                                // Seleccionar este
                                const card = document.querySelector(`.card-servicio[onclick*="${servicioId}"]`);
                                if (card) {
                                    card.classList.add('seleccionado');
                                    document.getElementById(`servicio_${servicioId}`).checked = true;
                                    
                                    // Habilitar botón siguiente
                                    document.querySelector('.btn-siguiente').disabled = false;
                                }
                            }
                            </script>
                            
                        <?php else: ?>
                            <div style="text-align: center; padding: 40px; background: #f8d7da; color: #721c24; border-radius: 10px;">
                                <i class="fas fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 15px;"></i>
                                <p>No hay servicios disponibles en este momento.</p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="botones-navegacion">
                            <button type="submit" name="anterior" class="btn btn-anterior">
                                <i class="fas fa-arrow-left"></i> Anterior
                            </button>
                            <button type="submit" class="btn btn-siguiente" 
                                    <?= !$_SESSION['servicio_seleccionado'] ? 'disabled' : '' ?>>
                                Siguiente <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                        
                    <?php elseif ($_SESSION['reserva_paso'] == 3): ?>
                        <!-- ============= PASO 3: FECHA Y HORA ============= -->
                        <h2 class="titulo-paso"><i class="far fa-calendar-alt"></i> Fecha y Hora</h2>
                        <p style="color: #666; margin-bottom: 30px;">Selecciona cuándo deseas tu cita. Solo mostramos fechas futuras.</p>
                        
                        <div class="selector-fecha">
                            <div class="calendario">
                                <div class="grupo-formulario">
                                    <label for="fecha"><i class="fas fa-calendar-day"></i> Fecha *</label>
                                    <input type="date" id="fecha" name="fecha" required 
                                           value="<?= htmlspecialchars($_SESSION['fecha_hora_seleccionada']['fecha'] ?? '') ?>"
                                           min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                                           max="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                                    <small style="display: block; margin-top: 5px; color: #666;">
                                        <i class="fas fa-info-circle"></i> Disponible desde mañana hasta <?= date('d/m/Y', strtotime('+30 days')) ?>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="horarios">
                                <div class="grupo-formulario">
                                    <label for="hora"><i class="far fa-clock"></i> Hora *</label>
                                    <select id="hora" name="hora" required style="width: 100%;">
                                        <option value="">Selecciona una hora</option>
                                        <?php
                                        // Generar horas de 9:00 AM a 6:00 PM, cada 30 minutos
                                        for ($hora = 9; $hora <= 18; $hora++) {
                                            for ($minuto = 0; $minuto < 60; $minuto += 30) {
                                                if ($hora == 18 && $minuto > 0) break;
                                                
                                                $hora_str = sprintf('%02d:%02d:00', $hora, $minuto);
                                                $hora_formateada = date('h:i A', strtotime($hora_str));
                                                
                                                $selected = (isset($_SESSION['fecha_hora_seleccionada']['hora']) && $_SESSION['fecha_hora_seleccionada']['hora'] == $hora_str) ? 'selected' : '';
                                                echo "<option value='$hora_str' $selected>$hora_formateada</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                    <small style="display: block; margin-top: 5px; color: #666;">
                                        <i class="fas fa-info-circle"></i> Horario de atención: 9:00 AM - 6:00 PM
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="botones-navegacion">
                            <button type="submit" name="anterior" class="btn btn-anterior">
                                <i class="fas fa-arrow-left"></i> Anterior
                            </button>
                            <button type="submit" class="btn btn-siguiente">
                                Siguiente <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                        
                    <?php elseif ($_SESSION['reserva_paso'] == 4): 
                        $barberos = obtenerBarberos($conn);
                        ?>
                        <!-- ============= PASO 4: BARBERO ============= -->
                        <h2 class="titulo-paso"><i class="fas fa-user-tie"></i> Selecciona tu Barbero (Opcional)</h2>
                        <p style="color: #666; margin-bottom: 30px;">Puedes elegir un barbero específico o dejarlo para asignación automática.</p>
                        
                        <div class="opcion-automatica">
                            <div class="card-barbero <?= (!$_SESSION['barbero_seleccionado']) ? 'seleccionado' : '' ?>"
                                 onclick="seleccionarBarbero('auto')">
                                <input type="radio" name="barbero_id" value="" id="barbero_auto" 
                                       <?= (!$_SESSION['barbero_seleccionado']) ? 'checked' : '' ?> style="display: none;">
                                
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
                        
                        <?php if (!empty($barberos)): ?>
                            <h3 style="margin: 30px 0 15px 0; color: #8B4513;">
                                <i class="fas fa-users"></i> Barberos disponibles:
                            </h3>

                            <div class="grid-barberos">
                                <?php foreach ($barberos as $barbero): ?>
                                    <div class="card-barbero <?= ($_SESSION['barbero_seleccionado'] == $barbero['id']) ? 'seleccionado' : '' ?>"
                                         onclick="seleccionarBarbero(<?= $barbero['id'] ?>)">
                                        <input type="radio" name="barbero_id" value="<?= $barbero['id'] ?>" 
                                               id="barbero_<?= $barbero['id'] ?>"
                                               <?= ($_SESSION['barbero_seleccionado'] == $barbero['id']) ? 'checked' : '' ?>
                                               style="display: none;">
                                        
                                        <div class="avatar-barbero">
                                            <i class="fas fa-user-tie"></i>
                                        </div>
                                        
                                        <h3><?= htmlspecialchars($barbero['nombre']) ?></h3>
                                        <p class="especialidad" style="color: #D2691E; font-weight: 500;">
                                            <i class="fas fa-star"></i> <?= htmlspecialchars($barbero['especialidad']) ?>
                                        </p>
                                        
                                        <button type="button" class="boton-seleccionar" onclick="event.stopPropagation(); seleccionarBarbero(<?= $barbero['id'] ?>)">
                                            <i class="fas fa-check"></i> Seleccionar
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <script>
                            function seleccionarBarbero(barberoId) {
                                // Deseleccionar todos
                                document.querySelectorAll('.card-barbero').forEach(card => {
                                    card.classList.remove('seleccionado');
                                });
                                
                                if (barberoId === 'auto') {
                                    // Seleccionar opción automática
                                    document.querySelector('.opcion-automatica .card-barbero').classList.add('seleccionado');
                                    document.getElementById('barbero_auto').checked = true;
                                } else {
                                    // Seleccionar barbero específico
                                    const card = document.querySelector(`.card-barbero[onclick*="${barberoId}"]`);
                                    if (card) {
                                        card.classList.add('seleccionado');
                                        document.getElementById(`barbero_${barberoId}`).checked = true;
                                        document.getElementById('barbero_auto').checked = false;
                                    }
                                }
                            }
                            </script>
                            
                        <?php endif; ?>
                        
                        <div class="botones-navegacion">
                            <button type="submit" name="anterior" class="btn btn-anterior">
                                <i class="fas fa-arrow-left"></i> Anterior
                            </button>
                            <button type="submit" class="btn btn-confirmar">
                                <i class="fas fa-check-circle"></i> Confirmar Reserva
                            </button>
                        </div>
                        
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </main>

        <footer class="footer">
            <p>© 2026 Barbería Futurista - Todos los derechos reservados</p>
            <div class="contacto">
                <i class="fas fa-phone"></i> 555-1234
                <i class="fas fa-envelope"></i> info@barberiafuturista.com
                <i class="fas fa-map-marker-alt"></i> Calle Principal #123
            </div>
        </footer>
    </div>
    
    <script>
    // ============= CONTADOR DE TIEMPO =============
    let tiempoRestante = 15 * 60; // 15 minutos en segundos
    
    function actualizarContador() {
        tiempoRestante--;
        
        if (tiempoRestante <= 0) {
            // Tiempo agotado, reiniciar reserva
            clearInterval(intervaloContador);
            document.getElementById('contador-tiempo').innerHTML = `
                <i class="fas fa-exclamation-triangle"></i>
                <span>Tiempo agotado</span>
            `;
            document.getElementById('contador-tiempo').classList.add('critico');
            
            // Mostrar alerta y reiniciar
            setTimeout(function() {
                if (confirm('Tu tiempo de reserva ha expirado. ¿Deseas comenzar de nuevo?')) {
                    reiniciarReserva();
                } else {
                    reiniciarReserva();
                }
            }, 1000);
            
            return;
        }
        
        // Actualizar display
        const minutos = Math.floor(tiempoRestante / 60);
        const segundos = tiempoRestante % 60;
        document.getElementById('tiempo-restante').textContent = 
            `${minutos.toString().padStart(2, '0')}:${segundos.toString().padStart(2, '0')}`;
        
        // Cambiar color cuando queden menos de 5 minutos
        if (tiempoRestante < 300) {
            document.getElementById('contador-tiempo').classList.add('critico');
        }
    }
    
    // Iniciar contador si no estamos en el paso 5
    <?php if ($_SESSION['reserva_paso'] != 5): ?>
        let intervaloContador = setInterval(actualizarContador, 1000);
    <?php endif; ?>
    
    // ============= FUNCIÓN PARA REINICIAR RESERVA =============
    function reiniciarReserva() {
        if (confirm('¿Estás seguro de que deseas reiniciar la reserva? Se perderán los datos ingresados.')) {
            window.location.href = 'reserva_citas.php?reset=1';
        }
    }
    
    // ============= VALIDACIÓN BÁSICA DEL FORMULARIO =============
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('form-reserva');
        if (form) {
            form.addEventListener('submit', function(e) {
                const paso = <?= $_SESSION['reserva_paso'] ?>;
                
                if (paso === 3) {
                    const fecha = document.getElementById('fecha');
                    const hora = document.getElementById('hora');
                    
                    if (fecha && !fecha.value) {
                        e.preventDefault();
                        alert('Por favor selecciona una fecha');
                        fecha.focus();
                        return;
                    }
                    
                    if (hora && !hora.value) {
                        e.preventDefault();
                        alert('Por favor selecciona una hora');
                        hora.focus();
                        return;
                    }
                }
                
                if (paso === 4) {
                    if (!confirm('¿Confirmas que los datos de tu reserva son correctos?')) {
                        e.preventDefault();
                        return;
                    }
                }
            });
        }
        
        // Validar fecha mínima
        const fechaInput = document.getElementById('fecha');
        if (fechaInput) {
            const hoy = new Date();
            hoy.setDate(hoy.getDate() + 1); // Mañana
            const fechaMin = hoy.toISOString().split('T')[0];
            
            const maxFecha = new Date();
            maxFecha.setDate(maxFecha.getDate() + 30);
            const fechaMax = maxFecha.toISOString().split('T')[0];
            
            fechaInput.min = fechaMin;
            fechaInput.max = fechaMax;
        }
        
        // Resetear contador al interactuar con el formulario
        document.querySelectorAll('input, select, button').forEach(elemento => {
            elemento.addEventListener('click', function() {
                tiempoRestante = 15 * 60; // Resetear a 15 minutos
            });
        });
    });
    
    // ============= DETECTAR SALIDA DE LA PÁGINA =============
    window.addEventListener('beforeunload', function(e) {
        // Podemos mostrar un mensaje si el usuario intenta salir
        if (<?= $_SESSION['reserva_paso'] ?> != 5 && <?= $_SESSION['reserva_paso'] ?> != 1) {
            // e.returnValue = 'Si sales de la página, perderás el progreso de tu reserva.';
        }
    });
    </script>
</body>
</html>