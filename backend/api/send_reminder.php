<?php
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

try {
    // Obtener citas para mañana que necesitan recordatorio
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    
    $query = "SELECT c.*, s.nombre as servicio_nombre 
              FROM citas c
              LEFT JOIN servicios s ON c.servicio_id = s.id
              WHERE c.fecha = :fecha_mañana 
              AND c.estado IN ('confirmada', 'pendiente')
              AND c.id NOT IN (
                  SELECT appointment_id FROM email_logs 
                  WHERE tipo = 'recordatorio' 
                  AND DATE(enviado_en) = CURDATE()
              )";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':fecha_mañana', $tomorrow);
    $stmt->execute();
    
    $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($citas as $cita) {
        // Enviar email de recordatorio
        $to = $cita['cliente_email'];
        $subject = 'Recordatorio de tu Cita - Barbería Futura';
        
        $message = "
        <html>
        <body>
            <h2>Recordatorio de Cita</h2>
            <p>Hola {$cita['cliente_nombre']},</p>
            <p>Te recordamos que tienes una cita mañana:</p>
            <p><strong>Fecha:</strong> {$tomorrow}</p>
            <p><strong>Hora:</strong> {$cita['hora']}</p>
            <p><strong>Servicio:</strong> {$cita['servicio_nombre']}</p>
            <p>Por favor llega 10 minutos antes.</p>
            <p>Si no puedes asistir, por favor cancela con al menos 12 horas de anticipación.</p>
        </body>
        </html>
        ";
        
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: Barbería Futura <recordatorios@barberiafutura.com>\r\n";
        
        if (mail($to, $subject, $message, $headers)) {
            // Registrar envío
            $logQuery = "INSERT INTO email_logs (appointment_id, tipo, destinatario, enviado_en) 
                         VALUES (:appointment_id, 'recordatorio', :destinatario, NOW())";
            $logStmt = $db->prepare($logQuery);
            $logStmt->bindParam(':appointment_id', $cita['id']);
            $logStmt->bindParam(':destinatario', $to);
            $logStmt->execute();
        }
    }
    
    echo "Recordatorios enviados: " . count($citas);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>