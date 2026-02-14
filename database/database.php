<?php
<?php
/**
 * Configuración de conexión a la base de datos
 * Para el panel de administración
 */

class Database {
    private $host = 'localhost';
    private $dbname = 'gerardobarberdb';
    private $username = 'root';
    private $password = '';
    private $conn;
    
    public function __construct() {
        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->dbname);
            
            if ($this->conn->connect_error) {
                throw new Exception("Error de conexión: " . $this->conn->connect_error);
            }
            
            $this->conn->set_charset("utf8mb4");
            
        } catch (Exception $e) {
            die("Error de conexión a la base de datos: " . $e->getMessage());
        }
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function query($sql) {
        return $this->conn->query($sql);
    }
    
    public function prepare($sql) {
        return $this->conn->prepare($sql);
    }
    
    public function escape($string) {
        return $this->conn->real_escape_string($string);
    }
    
    public function insert_id() {
        return $this->conn->insert_id;
    }
    
    public function close() {
        $this->conn->close();
    }
}

// Función para verificar autenticación
function requireAuth() {
    session_start();
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
        header('Location: ../login.php');
        exit;
    }
}

// Función para mostrar mensajes
function setMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function getMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}
?>
// Configuración de la base de datos
$host = '127.0.0.1';
$dbname = 'gerardobarberdb';
$username = 'root';
$password = '';

// Crear conexión
$conn = new mysqli($host, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Configurar charset
$conn->set_charset("utf8mb4");

// Función para obtener servicios activos
function obtenerServicios() {
    global $conn;
    $sql = "SELECT id, nombre, descripcion, precio, duracion, categoria, caracteristicas 
            FROM servicios WHERE activo = 1 ORDER BY orden, nombre";
    $result = $conn->query($sql);
    
    $servicios = [];
    while ($row = $result->fetch_assoc()) {
        $servicios[] = $row;
    }
    
    return $servicios;
}

// Función para obtener barberos disponibles en una fecha y hora
function obtenerBarberosDisponibles($fecha, $hora, $duracion = 30) {
    global $conn;
    
    // Obtener día de la semana
    $dia_semana = date('N', strtotime($fecha)); // 1=Lunes, 7=Domingo
    $dias_semana = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
    $dia_nombre = $dias_semana[$dia_semana];
    
    // Calcular hora fin
    $hora_inicio = $hora;
    $hora_fin = date('H:i:s', strtotime("$hora_inicio + $duracion minutes"));
    
    // Obtener barberos con horario en ese día
    $sql = "SELECT DISTINCT u.id, u.nombre, u.especialidad, h.hora_inicio, h.hora_fin
            FROM usuarios u
            INNER JOIN horarios_barberos h ON u.id = h.barbero_id
            WHERE u.rol = 'barbero' 
            AND u.estado = 'activo'
            AND h.dia_semana = ?
            AND h.hora_inicio <= ?
            AND h.hora_fin >= ?
            ORDER BY u.nombre";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $dia_nombre, $hora_inicio, $hora_fin);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $barberos = [];
    while ($row = $result->fetch_assoc()) {
        // Verificar si el barbero ya tiene citas en ese horario
        if (!tieneCitasEnHorario($row['id'], $fecha, $hora_inicio, $hora_fin)) {
            $barberos[] = $row;
        }
    }
    
    return $barberos;
}

// Función para verificar si un barbero tiene citas en un horario
function tieneCitasEnHorario($barbero_id, $fecha, $hora_inicio, $hora_fin) {
    global $conn;
    
    $sql = "SELECT COUNT(*) as count 
            FROM citas 
            WHERE barbero_id = ? 
            AND fecha = ? 
            AND estado NOT IN ('cancelada')
            AND (
                (hora >= ? AND hora < ?) OR
                (DATE_ADD(hora, INTERVAL duracion MINUTE) > ? AND hora <= ?)
            )";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssss", $barbero_id, $fecha, $hora_inicio, $hora_fin, $hora_inicio, $hora_fin);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['count'] > 0;
}

// Función para obtener horarios disponibles de un día
function obtenerHorariosDisponibles($fecha, $duracion = 30) {
    global $conn;
    
    // Obtener día de la semana
    $dia_semana = date('N', strtotime($fecha));
    $dias_semana = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
    $dia_nombre = $dias_semana[$dia_semana];
    
    // Obtener horarios de todos los barberos para ese día
    $sql = "SELECT h.hora_inicio, h.hora_fin, u.id as barbero_id
            FROM horarios_barberos h
            INNER JOIN usuarios u ON h.barbero_id = u.id
            WHERE u.rol = 'barbero' 
            AND u.estado = 'activo'
            AND h.dia_semana = ?
            ORDER BY h.hora_inicio";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $dia_nombre);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $horarios = [];
    while ($row = $result->fetch_assoc()) {
        // Generar slots de tiempo para este barbero
        $slots = generarSlotsTiempo($row['hora_inicio'], $row['hora_fin'], $duracion);
        
        // Filtrar slots ocupados
        foreach ($slots as $slot) {
            $hora_fin_slot = date('H:i:s', strtotime("$slot + $duracion minutes"));
            
            if (!estaSlotOcupado($row['barbero_id'], $fecha, $slot, $hora_fin_slot)) {
                if (!in_array($slot, $horarios)) {
                    $horarios[] = $slot;
                }
            }
        }
    }
    
    sort($horarios);
    return $horarios;
}

function generarSlotsTiempo($hora_inicio, $hora_fin, $duracion) {
    $slots = [];
    $hora_actual = strtotime($hora_inicio);
    $hora_final = strtotime($hora_fin);
    
    while ($hora_actual <= ($hora_final - ($duracion * 60))) {
        $slots[] = date('H:i:s', $hora_actual);
        $hora_actual = strtotime("+$duracion minutes", $hora_actual);
    }
    
    return $slots;
}

function estaSlotOcupado($barbero_id, $fecha, $hora_inicio, $hora_fin) {
    global $conn;
    
    $sql = "SELECT COUNT(*) as count 
            FROM citas 
            WHERE barbero_id = ? 
            AND fecha = ? 
            AND estado NOT IN ('cancelada')
            AND (
                (hora >= ? AND hora < ?) OR
                (DATE_ADD(hora, INTERVAL duracion MINUTE) > ? AND hora <= ?)
            )";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssss", $barbero_id, $fecha, $hora_inicio, $hora_fin, $hora_inicio, $hora_fin);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['count'] > 0;
}
?>