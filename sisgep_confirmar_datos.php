<?php
/**
 * SISGEP - Guardado Final y Encriptación de Datos Identitarios
 * Ubicación: public_html/backend/sisgep_confirmar_datos.php
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../sisgepcore/sisgep_conectarbd.php';
require_once __DIR__ . '/../../sisgepcore/sisgep_encriptado.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cuenta = intval($_POST['id_cuenta'] ?? 0);
    
    if ($id_cuenta === 0) {
        echo json_encode(["status" => "error", "message" => "ID de cuenta no válido."]);
        exit;
    }

    try {
        // 1. Encriptación de datos sensibles (AES-256-GCM)
        $p_nombre   = SisgepSecurity::encryptData(trim($_POST['p_nombre']));
        $s_nombre   = SisgepSecurity::encryptData(trim($_POST['s_nombre']));
        $p_apellido = SisgepSecurity::encryptData(trim($_POST['p_apellido']));
        $s_apellido = SisgepSecurity::encryptData(trim($_POST['s_apellido']));
        
        // ESTA ES LA VARIABLE CRÍTICA
        $cedula     = SisgepSecurity::encryptData(trim($_POST['cedula']));
        
        // Datos profesionales 
        // (Decidimos si encriptarlos o no según tu preferencia, aquí los encripto para seguir tu lógica)
        $num_colegio = !empty($_POST['num_colegio']) ? SisgepSecurity::encryptData(trim($_POST['num_colegio'])) : null;
        $num_ipsa    = !empty($_POST['num_ipsa']) ? SisgepSecurity::encryptData(trim($_POST['num_ipsa'])) : null;

        // 2. Determinar tabla según perfil
        $stmt_perfil = $pdo->prepare("SELECT perfil_tipo FROM cuentas_acceso WHERE id_cuenta = ?");
        $stmt_perfil->execute([$id_cuenta]);
        $res_perfil = $stmt_perfil->fetch();
        
        if (!$res_perfil) {
            throw new Exception("Perfil no encontrado.");
        }

        // 3. Update Maestro con nombres de columna REALES
        if ($res_perfil['perfil_tipo'] === 'abogado') {
            // CAMBIO AQUÍ: num_cedula -> num_doc_encriptado
            $sql = "UPDATE usuarios_abog SET 
                    primer_nombre = ?, segundo_nombre = ?, 
                    primer_apellido = ?, segundo_apellido = ?, 
                    num_doc_encriptado = ?, num_colegio = ?, inpreabogado = ?
                    WHERE id_cuenta = ?";
            $params = [$p_nombre, $s_nombre, $p_apellido, $s_apellido, $cedula, $num_colegio, $num_ipsa, $id_cuenta];
        } else {
            // CAMBIO AQUÍ: num_cedula -> num_doc_encriptado
            $sql = "UPDATE usuarios_client SET 
                    primer_nombre = ?, segundo_nombre = ?, 
                    primer_apellido = ?, segundo_apellido = ?, 
                    num_doc_encriptado = ?
                    WHERE id_cuenta = ?";
            $params = [$p_nombre, $s_nombre, $p_apellido, $s_apellido, $cedula, $id_cuenta];
        }

        $stmt_update = $pdo->prepare($sql);
        $stmt_update->execute($params);

        echo json_encode([
            "status" => "success", 
            "message" => "Datos encriptados y guardados correctamente en SISGEP."
        ]);

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Error de cifrado/BD: " . $e->getMessage()]);
    }
}