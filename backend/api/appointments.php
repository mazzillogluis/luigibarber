<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        // Obtener citas
        if(isset($_GET['id'])) {
            // Obtener cita específica
            $id = $_GET['id'];
            $query = "SELECT * FROM citas WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                $cita = $stmt->fetch(PDO::FETCH_ASSOC);
                echo json_encode($cita);
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Cita no encontrada."));
            }
        } else {
            // Obtener todas las citas con filtros
            $fecha = $_GET['fecha'] ?? null;
            $barbero_id = $_GET['barbero_id'] ?? null;
            $estado = $_GET['estado'] ?? null;
            
            $query = "SELECT c.*, u.nombre as barbero_nombre FROM citas c 
                      LEFT JOIN usuarios u ON c.barbero_id = u.id 
                      WHERE 1=1";
            
            $params = array();
            
            if($fecha) {
                $query .= " AND c.fecha = :fecha";
                $params[':fecha'] = $fecha;
            }
            
            if($barbero_id) {
                $query .= " AND c.barbero_id = :barbero_id";
                $params[':barbero_id'] = $barbero_id;
            }
            
            if($estado) {
                $query .= " AND c.estado = :estado";
                $params[':estado'] = $estado;
            }
            
            $query .= " ORDER BY c.fecha, c.hora";
            
            $stmt = $db->prepare($query);
            
            foreach($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            
            $citas = array();
            while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $citas[] = $row;
            }
            
            echo json_encode($citas);
        }
        break;
        
    case 'POST':
        // Crear nueva cita
        $data = json_decode(file_get_contents("php://input"));
        
        if(
            !empty($data->cliente_nombre) &&
            !empty($data->cliente_email) &&
            !empty($data->servicio) &&
            !empty($data->fecha) &&
            !empty($data->hora)
        ) {
            $query = "INSERT INTO citas 
                      (cliente_nombre, cliente_email, cliente_telefono, barbero_id, servicio, fecha, hora, estado, notas) 
                      VALUES 
                      (:cliente_nombre, :cliente_email, :cliente_telefono, :barbero_id, :servicio, :fecha, :hora, 'registrada', :notas)";
            
            $stmt = $db->prepare($query);
            
            // Sanitizar y bindear parámetros
            $cliente_nombre = htmlspecialchars(strip_tags($data->cliente_nombre));
            $cliente_email = htmlspecialchars(strip_tags($data->cliente_email));
            $cliente_telefono = isset($data->cliente_telefono) ? htmlspecialchars(strip_tags($data->cliente_telefono)) : null;
            $barbero_id = isset($data->barbero_id) ? $data->barbero_id : null;
            $servicio = htmlspecialchars(strip_tags($data->servicio));
            $fecha = htmlspecialchars(strip_tags($data->fecha));
            $hora = htmlspecialchars(strip_tags($data->hora));
            $notas = isset($data->notas) ? htmlspecialchars(strip_tags($data->notas)) : null;
            
            $stmt->bindParam(':cliente_nombre', $cliente_nombre);
            $stmt->bindParam(':cliente_email', $cliente_email);
            $stmt->bindParam(':cliente_telefono', $cliente_telefono);
            $stmt->bindParam(':barbero_id', $barbero_id);
            $stmt->bindParam(':servicio', $servicio);
            $stmt->bindParam(':fecha', $fecha);
            $stmt->bindParam(':hora', $hora);
            $stmt->bindParam(':notas', $notas);
            
            if($stmt->execute()) {
                http_response_code(201);
                echo json_encode(array("message" => "Cita creada exitosamente.", "id" => $db->lastInsertId()));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "No se pudo crear la cita."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Datos incompletos."));
        }
        break;
        
    case 'PUT':
        // Actualizar cita
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->id)) {
            $query = "UPDATE citas SET 
                      cliente_nombre = :cliente_nombre,
                      cliente_email = :cliente_email,
                      cliente_telefono = :cliente_telefono,
                      barbero_id = :barbero_id,
                      servicio = :servicio,
                      fecha = :fecha,
                      hora = :hora,
                      estado = :estado,
                      notas = :notas
                      WHERE id = :id";
            
            $stmt = $db->prepare($query);
            
            // Sanitizar y bindear parámetros
            $id = $data->id;
            $cliente_nombre = htmlspecialchars(strip_tags($data->cliente_nombre));
            $cliente_email = htmlspecialchars(strip_tags($data->cliente_email));
            $cliente_telefono = isset($data->cliente_telefono) ? htmlspecialchars(strip_tags($data->cliente_telefono)) : null;
            $barbero_id = isset($data->barbero_id) ? $data->barbero_id : null;
            $servicio = htmlspecialchars(strip_tags($data->servicio));
            $fecha = htmlspecialchars(strip_tags($data->fecha));
            $hora = htmlspecialchars(strip_tags($data->hora));
            $estado = htmlspecialchars(strip_tags($data->estado));
            $notas = isset($data->notas) ? htmlspecialchars(strip_tags($data->notas)) : null;
            
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':cliente_nombre', $cliente_nombre);
            $stmt->bindParam(':cliente_email', $cliente_email);
            $stmt->bindParam(':cliente_telefono', $cliente_telefono);
            $stmt->bindParam(':barbero_id', $barbero_id);
            $stmt->bindParam(':servicio', $servicio);
            $stmt->bindParam(':fecha', $fecha);
            $stmt->bindParam(':hora', $hora);
            $stmt->bindParam(':estado', $estado);
            $stmt->bindParam(':notas', $notas);
            
            if($stmt->execute()) {
                http_response_code(200);
                echo json_encode(array("message" => "Cita actualizada."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "No se pudo actualizar la cita."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "ID de cita requerido."));
        }
        break;
        
    case 'DELETE':
        // Eliminar cita
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->id)) {
            $query = "DELETE FROM citas WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $data->id);
            
            if($stmt->execute()) {
                http_response_code(200);
                echo json_encode(array("message" => "Cita eliminada."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "No se pudo eliminar la cita."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "ID de cita requerido."));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Método no permitido."));
        break;
}
?>