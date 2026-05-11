<?php
/**
 * SISGEP - Registro de Cuenta (Fase 1)
 * Estructura: 10 columnas (DBeaver)
 */

header('Content-Type: application/json');

$public_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$path_protegido = dirname($public_path) . '/sisgepcore';

require_once $path_protegido . '/sisgep_conectarbd.php';
require_once $path_protegido . '/sisgep_encriptado.php';
require_once $path_protegido . '/sisgep_robotdecorreos.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Verificación de reCAPTCHA (Usando cURL para mayor estabilidad)
    $recaptcha_secret = "6LdDNcErAAAAAKOW6R3hftKwLstr4HRJmOGzGcrB"; 
    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://www.google.com/recaptcha/api/siteverify");
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['secret' => $recaptcha_secret, 'response' => $recaptcha_response]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    $response_data = json_decode($response);

    if (!$response_data || !$response_data->success) {
        echo json_encode(["status" => "error", "message" => "Seguridad: Por favor complete el Captcha correctamente."]);
        exit;
    }

    $u_plano = trim($_POST['usuario'] ?? '');
    $e_plano = trim($_POST['email'] ?? '');
    $p_plana = $_POST['contrasena'] ?? '';
    $perfil  = $_POST['perfil'] ?? 'cliente'; 

    if (empty($u_plano) || empty($e_plano) || empty($p_plana)) {
        echo json_encode(["status" => "error", "message" => "Faltan datos obligatorios."]);
        exit;
    }

    // --- PROCESAMIENTO DE SEGURIDAD DUAL ---
    $u_busqueda = SisgepSecurity::hashUsuario($u_plano);
    $e_busqueda = SisgepSecurity::hashUsuario($e_plano);
    $u_encriptado = SisgepSecurity::encryptData($u_plano);
    $e_encriptado = SisgepSecurity::encryptData($e_plano);
    $pass_hash = password_hash($p_plana, PASSWORD_BCRYPT);

    // Token: 32 bytes aleatorios (plano para correo, encriptado para BD)
    $token_plano = bin2hex(random_bytes(32));
    $token_para_bd = SisgepSecurity::encryptData($token_plano);

    try {
        $pdo->beginTransaction();

        // 2. Inserción en cuentas_acceso
        $sql = "INSERT INTO cuentas_acceso (
                    usuario_busqueda, 
                    usuario_encriptado, 
                    email_busqueda, 
                    email_encriptado, 
                    pass_hash, 
                    perfil_tipo, 
                    estatus_verificado
                ) VALUES (?, ?, ?, ?, ?, ?, 0)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$u_busqueda, $u_encriptado, $e_busqueda, $e_encriptado, $pass_hash, $perfil]);
        
        $id_cuenta = $pdo->lastInsertId();

        // 3. Inserción en registro_tokens (Expira en 15 min)
        $sql_t = "INSERT INTO registro_tokens (id_cuenta, token_seguro, fecha_expiracion) 
                  VALUES (?, ?, (NOW() + INTERVAL 15 MINUTE))";
        $stmt_t = $pdo->prepare($sql_t);
        $stmt_t->execute([$id_cuenta, $token_para_bd]);

        // 4. Envío de correo
        // IMPORTANTE: $token_plano y $id_cuenta se pasan para que el Robot construya el link:
        // sisgep_activar.php?id=$id_cuenta&token=$token_plano
        $asunto = "Verificación de Cuenta - SISGEP";
        $envio = enviarCorreoSISGEP($e_plano, $u_plano, $asunto, $token_plano, $id_cuenta);

        if ($envio) {
            $pdo->commit();
            echo json_encode(["status" => "success", "message" => "Registro exitoso. Revisa tu correo para activar la cuenta."]);
        } else {
            $pdo->rollBack();
            echo json_encode(["status" => "error", "message" => "Error: El servidor de correos no respondió."]);
        }

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        
        if ($e->getCode() == 23000) { 
            echo json_encode(["status" => "error", "message" => "El nombre de usuario o correo ya están en uso."]);
        } else {
            echo json_encode(["status" => "error", "message" => "Error en Base de Datos: " . $e->getMessage()]);
        }
    }
}