<?php
// Habilitar errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Incluir la conexión a la base de datos
require_once __DIR__ . '/../config/database.php';

// Verificar si es una solicitud POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Obtener parámetros
$fecha = $_POST['fecha'] ?? '';
$duracion = $_POST['duracion'] ?? 30;

if (empty($fecha)) {
    http_response_code(400);
    echo json_encode(['error' => 'Fecha no proporcionada']);
    exit;
}

// Función para obtener horarios disponibles
function obtenerHorariosDisponiblesDesdeAjax($fecha, $duracion = 30) {
    global $conn;
    
    // Obtener día de la semana
    $dia_semana = date('N', strtotime($fecha)); // 1=Lunes, 7=Domingo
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
            
            if (!estaSlotOcupadoDesdeAjax($row['barbero_id'], $fecha, $slot, $hora_fin_slot)) {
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

function estaSlotOcupadoDesdeAjax($barbero_id, $fecha, $hora_inicio, $hora_fin) {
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

// Obtener horarios
$horarios = obtenerHorariosDisponiblesDesdeAjax($fecha, $duracion);

// Devolver HTML con los horarios
if (empty($horarios)) {
    echo '<p class="sin-horarios" style="grid-column: 1/-1; text-align: center; padding: 20px; background: #f8d7da; color: #721c24; border-radius: 8px;">
            <i class="fas fa-calendar-times"></i> No hay horarios disponibles para esta fecha.
          </p>';
} else {
    foreach ($horarios as $hora) {
        $hora_formateada = date('g:i A', strtotime($hora));
        $hora_id = str_replace(':', '', $hora);
        
        echo "<div class='hora-slot' onclick='seleccionarHora(\"$hora\")'>
                <input type='radio' name='hora' value='$hora' id='hora_$hora_id' style='display: none;'>
                $hora_formateada
              </div>";
    }
}
?>