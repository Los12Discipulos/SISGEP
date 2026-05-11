<?php
/**
 * SISGEP - Procesador de Login Blindado con Salida Biométrica
 * Ubicación: backend/sisgep_login_proceso.php
 */
header('Content-Type: application/json');
session_start();

$public_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$path_protegido = dirname($public_path) . '/sisgepcore';

require_once $path_protegido . '/sisgep_conectarbd.php';
require_once $path_protegido . '/sisgep_encriptado.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- 1. VALIDAR RECAPTCHA ---
    $recaptcha_secret = "6LdDNcErAAAAAKOW6R3hftKwLstr4HRJmOGzGcrB";
    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
    
    $opts = [
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-type: application/x-www-form-urlencoded',
            'content' => http_build_query([
                'secret'   => $recaptcha_secret,
                'response' => $recaptcha_response
            ])
        ]
    ];
    $context = stream_context_create($opts);
    $verify = file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context);
    $captcha_success = json_decode($verify);

    if (!$captcha_success || !$captcha_success->success) {
        echo json_encode(["status" => "error", "message" => "Por favor, complete el captcha correctamente."]);
        exit;
    }

    $u_plano = trim($_POST['usuario'] ?? '');
    $p_plano = $_POST['pass'] ?? '';

    try {
        // --- 2. HASHEAR USUARIO PARA BÚSQUEDA ---
        $u_hash = SisgepSecurity::hashUsuario($u_plano);

        $stmt = $pdo->prepare("SELECT id_cuenta, pass_hash, estatus_verificado, perfil_tipo FROM cuentas_acceso WHERE usuario = ?");
        $stmt->execute([$u_hash]);
        $user = $stmt->fetch();

        // --- 3. VALIDACIÓN DE CONTRASEÑA ---
        if ($user && password_verify($p_plano, $user['pass_hash'])) {
            
            if ($user['estatus_verificado'] == 0) {
                echo json_encode(["status" => "error", "message" => "Cuenta pendiente de verificación por correo."]);
                exit;
            }

            /**
             * --- 4. LÓGICA DE DERIVACIÓN BIOMÉTRICA ---
             * Si estatus es 2, significa que el usuario ya registró su biometría previamente.
             * Por lo tanto, NO lo logueamos aún; enviamos el ID para que el frontend active la cámara.
             */
            if ($user['estatus_verificado'] == 2) {
                echo json_encode([
                    "status" => "success",
                    "id_cuenta" => $user['id_cuenta'], // Requerido para buscar el biometria_hash
                    "step" => "biometria",             // Bandera para el JS del frontend
                    "message" => "Credenciales correctas. Inicie validación facial."
                ]);
                exit;
            }

            // --- 5. CASO ESTATUS 1 (Falta completar Identidad/OCR) ---
            // Creamos sesión parcial para que pueda subir sus documentos
            $_SESSION['sisgep_user_id'] = $user['id_cuenta'];
            $_SESSION['sisgep_perfil'] = $user['perfil_tipo'];
            
            echo json_encode([
                "status" => "success",
                "redirect" => "sisgep_identidad.php?id=" . $user['id_cuenta']
            ]);

        } else {
            echo json_encode(["status" => "error", "message" => "Usuario o contraseña incorrectos."]);
        }

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Error interno: " . $e->getMessage()]);
    }
}