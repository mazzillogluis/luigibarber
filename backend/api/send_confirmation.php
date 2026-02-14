<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['appointment']) || !isset($input['cliente_email'])) {
    echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
    exit();
}

$appointment = $input['appointment'];
$cliente_email = $input['cliente_email'];
$cliente_nombre = $input['cliente_nombre'] ?? 'Cliente';

try {
    // Configurar email (usando PHPMailer o función mail nativa)
    $to = $cliente_email;
    $subject = 'Confirmación de Cita - Barbería Futura';
    
    // Plantilla HTML del email
    $fecha_formateada = date('l, d F Y', strtotime($appointment['fecha']));
    $hora_formateada = $appointment['hora'];
    
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(45deg, #6C63FF, #FF6B8B); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .booking-code { font-size: 24px; font-weight: bold; color: #6C63FF; }
            .details-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            .details-table td { padding: 10px; border-bottom: 1px solid #ddd; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; }
            .btn { display: inline-block; padding: 10px 20px; background: #6C63FF; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Barbería Futura</h1>
                <h2>Confirmación de Cita</h2>
            </div>
            <div class='content'>
                <p>Hola <strong>$cliente_nombre</strong>,</p>
                <p>Tu cita ha sido confirmada exitosamente.</p>
                
                <p class='booking-code'>Código de Reserva: #" . str_pad($appointment['id'], 6, '0', STR_PAD_LEFT) . "</p>
                
                <table class='details-table'>
                    <tr><td><strong>Fecha:</strong></td><td>$fecha_formateada</td></tr>
                    <tr><td><strong>Hora:</strong></td><td>$hora_formateada</td></tr>
                    <tr><td><strong>Duración:</strong></td><td>{$appointment['duracion']} minutos</td></tr>
                    <tr><td><strong>Estado:</strong></td><td><span style='color: #00FF9D; font-weight: bold;'>Confirmada</span></td></tr>
                </table>
                
                <h3>Instrucciones importantes:</h3>
                <ul>
                    <li>Por favor llega 10 minutos antes de tu cita</li>
                    <li>Trae tu código de reserva contigo</li>
                    <li>Recibirás un recordatorio 24 horas antes de tu cita</li>
                </ul>
                
                <p>Si necesitas cancelar o reprogramar tu cita, por favor contáctanos con al menos 12 horas de anticipación.</p>
                
                <p style='text-align: center;'>
                    <a href='#' class='btn'>Ver Detalles de la Cita</a>
                </p>
            </div>
            <div class='footer'>
                <p>Barbería Futura - Estilo del mañana, hoy</p>
                <p>Avenida Futurista #123, Ciudad Tecnológica</p>
                <p>Tel: +1 234 567 8900 | Email: hola@barberiafutura.com</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Cabeceras para email HTML
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: Barbería Futura <no-reply@barberiafutura.com>\r\n";
    $headers .= "Reply-To: hola@barberiafutura.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Enviar email
    if (mail($to, $subject, $message, $headers)) {
        // Registrar en la base de datos
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "INSERT INTO email_logs (appointment_id, tipo, destinatario, enviado_en) 
                  VALUES (:appointment_id, 'confirmacion', :destinatario, NOW())";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':appointment_id', $appointment['id']);
        $stmt->bindParam(':destinatario', $cliente_email);
        $stmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Email enviado']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error enviando email']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>