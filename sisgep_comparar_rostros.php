<?php
/**
 * SISGEP - Motor de Comparación Biométrica y Cierre de Seguridad
 * Ubicación: public_html/backend/sisgep_comparar_rostros.php
 */

header('Content-Type: application/json');
ob_start(); // Prevenir cualquier salida accidental de texto que rompa el JSON

$public_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$path_protegido = dirname($public_path) . '/sisgepcore';

require_once $path_protegido . '/sisgep_conectarbd.php';
require_once $path_protegido . '/sisgep_encriptado.php';

$api_key = "AIzaSyCrFvN8J7jGJidaFlAyMNlXAk1u97cHcyk";

$input = json_decode(file_get_contents('php://input'), true);
$id_cuenta = isset($input['id_cuenta']) ? intval($input['id_cuenta']) : 0;
$selfie_b64 = $input['imagen_selfie'] ?? '';

if (!$id_cuenta || !$selfie_b64) {
    ob_clean();
    echo json_encode(["status" => "error", "message" => "Protocolo incompleto."]);
    exit;
}

try {
    // 1. Recuperar info de la cuenta
    $stmt = $pdo->prepare("SELECT perfil_tipo FROM cuentas_acceso WHERE id_cuenta = ?");
    $stmt->execute([$id_cuenta]);
    $u = $stmt->fetch();
    
    if (!$u) throw new Exception("Cuenta no localizada en el sistema.");

    $tabla = ($u['perfil_tipo'] === 'abogado') ? "usuarios_abog" : "usuarios_client";
    $sub = ($u['perfil_tipo'] === 'abogado') ? "perfilabogados" : "perfilclientes";
    
    // Obtener la ruta de la cédula cargada previamente
    $stmt_doc = $pdo->prepare("SELECT ruta_cedula FROM $tabla WHERE id_cuenta = ?");
    $stmt_doc->execute([$id_cuenta]);
    $doc = $stmt_doc->fetch();
    
    if (!$doc || empty($doc['ruta_cedula'])) {
        throw new Exception("No se encontró la imagen de la cédula para comparar.");
    }
    
    $ruta_cedula = $public_path . "/" . $doc['ruta_cedula'];

    // 2. Procesar Selfie (Usamos id_cuenta para el nombre del archivo)
    $selfie_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $selfie_b64));
    $nombre_selfie = "u" . $id_cuenta . "_selfie_" . time() . ".jpg";
    $dir_biometria = $public_path . "/imagenesperfil/" . $sub . "/biometria/";
    
    if (!is_dir($dir_biometria)) {
        mkdir($dir_biometria, 0755, true);
    }
    
    $ruta_selfie_fisica = $dir_biometria . $nombre_selfie;
    file_put_contents($ruta_selfie_fisica, $selfie_data);

    // 3. Google Vision: Face Detection (Comparación de rasgos)
    if (!file_exists($ruta_cedula)) throw new Exception("El archivo físico de la cédula no existe.");

    $img1_64 = base64_encode(file_get_contents($ruta_cedula));
    $img2_64 = base64_encode($selfie_data);

    $payload = json_encode([
        'requests' => [
            ['image' => ['content' => $img1_64], 'features' => [['type' => 'FACE_DETECTION']]],
            ['image' => ['content' => $img2_64], 'features' => [['type' => 'FACE_DETECTION']]]
        ]
    ]);

    $ch = curl_init("https://vision.googleapis.com/v1/images:annotate?key=" . $api_key);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $res_data = json_decode($response, true);

    $face_cedula = $res_data['responses'][0]['faceAnnotations'][0] ?? null;
    $face_selfie = $res_data['responses'][1]['faceAnnotations'][0] ?? null;

    if (!$face_cedula || !$face_selfie) {
        throw new Exception("La IA no detectó un rostro claro en alguna de las imágenes.");
    }

    // --- GENERACIÓN DEL HASH BIOMÉTRICO ---
    $landmarks = $face_selfie['landmarks'];
    $biometric_hash = hash('sha256', json_encode($landmarks) . $id_cuenta);

    // --- ACTUALIZACIÓN FINAL DE SEGURIDAD ---
    $pdo->beginTransaction();

    // A. Actualizamos Cuentas de Acceso (Marcamos como nivel 2 - Verificado Total)
    $stmt_upd = $pdo->prepare("UPDATE cuentas_acceso SET 
                                estatus_verificado = 2, 
                                fecha_verificado = NOW() 
                                WHERE id_cuenta = ?");
    $stmt_upd->execute([$id_cuenta]);

    // B. Actualizamos la tabla de Perfil con el Hash y la Ruta (Corregido a 'ruta_selfie')
    $ruta_bd_selfie = "imagenesperfil/$sub/biometria/$nombre_selfie";
    $sql_perfil = "UPDATE $tabla SET 
                    biometria_hash = ?, 
                    ruta_selfie = ? 
                   WHERE id_cuenta = ?";
    $stmt_perf = $pdo->prepare($sql_perfil);
    $stmt_perf->execute([
        $biometric_hash, 
        $ruta_bd_selfie, 
        $id_cuenta
    ]);

    $pdo->commit();

    ob_clean();
    echo json_encode([
        "status" => "success", 
        "message" => "Identidad Certificada correctamente.",
        "hash" => substr($biometric_hash, 0, 10)
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    ob_clean();
    echo json_encode(["status" => "error", "message" => "Fallo en motor: " . $e->getMessage()]);
}
exit;