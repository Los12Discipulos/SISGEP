<?php
/**
 * SISGEP - Confirmación de Cuenta y Vinculación de Perfil (EDITADO)
 * Ubicación: /home2/resuelve/public_html/sisgep_confirmar.php
 */

// 1. Iniciamos el buffer para evitar el error "headers already sent"
ob_start();

// Desactivar en producción después de las pruebas
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 2. Configuración de rutas al núcleo protegido
$public_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$path_protegido = dirname($public_path) . '/sisgepcore';

require_once $path_protegido . '/sisgep_conectarbd.php';
require_once $path_protegido . '/sisgep_encriptado.php';

// 3. Captura de parámetros de la URL
$id_url = isset($_GET['id']) ? intval($_GET['id']) : 0;
$token_url = $_GET['token'] ?? '';

if ($id_url === 0 || empty($token_url)) {
    die("Solicitud incompleta. Por favor, utilice el enlace enviado a su correo electrónico.");
}

try {
    // 4. Búsqueda del token en la tabla 'registro_tokens'
    $stmt = $pdo->prepare("SELECT token_seguro, fecha_expiracion FROM registro_tokens WHERE id_cuenta = ? ORDER BY id_token DESC LIMIT 1");
    $stmt->execute([$id_url]);
    $registro_token = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($registro_token) {
        // Desencriptamos el token almacenado para compararlo
        $token_real = SisgepSecurity::decryptData($registro_token['token_seguro']);
        $expiracion = strtotime($registro_token['fecha_expiracion']);

        // 5. Validación de Integridad y Tiempo
        if ($token_real === $token_url && time() <= $expiracion) {
            
            $pdo->beginTransaction();

            // 6. Actualización de Estatus en 'cuentas_acceso'
            $update = $pdo->prepare("UPDATE cuentas_acceso 
                                     SET estatus_verificado = 1, fecha_verificado = NOW() 
                                     WHERE id_cuenta = ?");
            $update->execute([$id_url]);

            // 7. Lógica de Vinculación de Perfil
            $stmt_u = $pdo->prepare("SELECT perfil_tipo FROM cuentas_acceso WHERE id_cuenta = ?");
            $stmt_u->execute([$id_url]);
            $user_data = $stmt_u->fetch(PDO::FETCH_ASSOC);

            if ($user_data) {
                $perfil = $user_data['perfil_tipo'];
                $tabla_perfil = ($perfil === 'abogado') ? "usuarios_abog" : "usuarios_client";
                
                // Insertamos en la tabla de perfil si no existe
                $pdo->prepare("INSERT IGNORE INTO $tabla_perfil (id_cuenta) VALUES (?)")->execute([$id_url]);
            }

            // 8. Limpieza: Eliminamos el token usado
            $pdo->prepare("DELETE FROM registro_tokens WHERE id_cuenta = ?")->execute([$id_url]);

            $pdo->commit();

            // 9. Redirección Automática a la Fase de Identidad
            // Usamos ruta absoluta para evitar confusiones del navegador
            header("Location: /frontend/sisgep_identidad.php?id=$id_url&status=verified");
            exit;

        } else {
            echo "<h2>Error de Verificación</h2>";
            echo "<p>El enlace es inválido o el tiempo de activación ha expirado.</p>";
        }
    } else {
        // Si no hay token, verificamos si ya está activo para no dar error falso
        $stmt_check = $pdo->prepare("SELECT estatus_verificado FROM cuentas_acceso WHERE id_cuenta = ?");
        $stmt_check->execute([$id_url]);
        $check = $stmt_check->fetch();

        if ($check && $check['estatus_verificado'] == 1) {
            header("Location: /frontend/sisgep_identidad.php?id=$id_url&status=already_verified");
            exit;
        } else {
            echo "<h2>Aviso de SISGEP</h2>";
            echo "<p>No se encontró una solicitud pendiente. Intente registrarse nuevamente.</p>";
        }
    }

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log("Fallo crítico en confirmar.php: " . $e->getMessage());
    echo "Error técnico: " . $e->getMessage();
}

// Liberamos el buffer al final
ob_end_flush();