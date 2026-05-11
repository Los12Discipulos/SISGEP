<?php
/**
 * SISGEP - Robot de Envío de Mensajería (Versión Blindada 2.0)
 * Ubicación: /home2/resuelve/sisgepcore/sisgep_robotdecorreos.php
 */

function enviarCorreoSISGEP($destinatario, $nombre, $asunto, $token, $id_usuario) {
    // 1. Remitente Profesional
    $remitente_nombre = "SISGEP Verificacion";
    $remitente_email = "verificaremail@resuelveturollo.com";
    
    // 2. URL DE CONFIRMACIÓN (CORREGIDA)
    // Eliminamos 'frontend/' porque el archivo está en la raíz pública
    $url_confirmacion = "https://resuelveturollo.com/sisgep_confirmar.php?id=" . $id_usuario . "&token=" . $token;

    // 3. Generamos un "Boundary" único
    $boundary = md5(time());

    // 4. Versión en Texto Plano
    $mensajeTexto = "Hola $nombre,\n\n";
    $mensajeTexto .= "Bienvenido a ResuelveTuRollo.com\n";
    $mensajeTexto .= "Gracias por registrarte en el SISGEP.\n\n";
    $mensajeTexto .= "Para verificar tu cuenta, copia y pega este enlace en tu navegador:\n";
    $mensajeTexto .= $url_confirmacion . "\n\n";
    $mensajeTexto .= "Este es un mensaje automatizado, no lo respondas.";

    // 5. Versión HTML
    $mensajeHTML = "
    <html>
    <body style='font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px;'>
        <div style='max-width: 600px; margin: auto; background: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #eeeeee;'>
            <div style='background: #007bff; padding: 20px; text-align: center;'>
                <h1 style='color: #ffffff; margin: 0; font-size: 24px;'>SISGEP</h1>
            </div>
            <div style='padding: 30px; color: #333333;'>
                <h2 style='color: #007bff;'>¡Hola, $nombre!</h2>
                <p style='font-size: 16px; line-height: 1.6;'>Gracias por registrarte en el <b>Sistema Integrado de Soporte y Gestión Procesal (SISGEP)</b>.</p>
                <p style='font-size: 14px; color: #666;'>Para completar su registro legal en nuestra plataforma, es obligatorio verificar su identidad digital.</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$url_confirmacion' style='background: #007bff; color: #ffffff; padding: 15px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>Confirmar Mi Cuenta</a>
                </div>
                
                <p style='font-size: 12px; color: #999;'>Si no puede hacer clic en el botón, use este enlace:</p>
                <p style='font-size: 12px; word-break: break-all;'><a href='$url_confirmacion' style='color: #007bff;'>$url_confirmacion</a></p>
            </div>
            <div style='background: #f8f9fa; padding: 15px; text-align: center; border-top: 1px solid #eeeeee;'>
                <small style='color: #888;'>ResuelveTuRollo.com &copy; 2026 - Soporte Integrado y Gestión Procesal Inteligente</small>
            </div>
        </div>
    </body>
    </html>";

    // 6. Cabeceras (Headers)
    $headers = "From: " . $remitente_nombre . " <" . $remitente_email . ">\r\n";
    $headers .= "Reply-To: no-reply@resuelveturollo.com\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // 7. Cuerpo del mensaje
    $cuerpo = "--$boundary\r\n";
    $cuerpo .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $cuerpo .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $cuerpo .= $mensajeTexto . "\r\n\r\n";
    
    $cuerpo .= "--$boundary\r\n";
    $cuerpo .= "Content-Type: text/html; charset=UTF-8\r\n";
    $cuerpo .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $cuerpo .= $mensajeHTML . "\r\n\r\n";
    $cuerpo .= "--$boundary--";

    // 8. Envío
    return mail($destinatario, $asunto, $cuerpo, $headers, "-f" . $remitente_email);
}