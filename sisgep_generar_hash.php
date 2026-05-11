<?php
/**
 * SISGEP - Generador de Hash con Auto-Guardado y Registro de Rutas
 * Versi車n corregida para evitar el error 1054
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../sisgepcore/sisgep_conectarbd.php';
require_once __DIR__ . '/../../../sisgepcore/sisgep_encriptado.php';

$api_key = "AIzaSyCrFvN8J7jGJidaFlAyMNlXAk1u97cHcyk";

/**
 * Funci車n para procesar con Google Vision
 */
function obtenerLandmarks($ruta_relativa, $key) {
    if (empty($ruta_relativa)) return ["error" => "Campo de ruta vac赤o en BD"];

    $ruta_completa = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($ruta_relativa, '/');

    if (!file_exists($ruta_completa)) {
        return ["error" => "Archivo f赤sico no encontrado en: " . $ruta_relativa];
    }

    $raw_content = file_get_contents($ruta_completa);
    $imageData = base64_encode($raw_content);
    
    $payload = json_encode([
        'requests' => [[
            'image' => ['content' => $imageData],
            'features' => [['type' => 'FACE_DETECTION', 'maxResults' => 1]]
        ]]
    ]);

    $ch = curl_init("https://vision.googleapis.com/v1/images:annotate?key=" . $key);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $res = curl_exec($ch);
    $data = json_decode($res, true);
    
    $landmarks = $data['responses'][0]['faceAnnotations'][0]['landmarks'] ?? null;
    return $landmarks ? $landmarks : ["error" => "Google no detect車 rostro en este archivo"];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id_cuenta = intval($_POST['id_cuenta'] ?? $input['id_cuenta'] ?? 0);
    $selfie_b64 = $input['imagen_selfie'] ?? '';

    try {
        if ($id_cuenta === 0) throw new Exception("ID de cuenta no recibido.");

        // 1. Obtener perfil
        $stmt_p = $pdo->prepare("SELECT perfil_tipo FROM cuentas_acceso WHERE id_cuenta = ?");
        $stmt_p->execute([$id_cuenta]);
        $perfil = $stmt_p->fetchColumn();

        $tabla = ($perfil === 'abogado') ? "usuarios_abog" : "usuarios_client";
        $sub_f = ($perfil === 'abogado') ? "perfilabogados" : "perfilclientes";

        // 2. AUTO-GUARDADO DE SELFIE (Si viene desde el frontend)
        if (!empty($selfie_b64)) {
            $img = str_replace(['data:image/jpeg;base64,', ' '], ['', '+'], $selfie_b64);
            $decoded = base64_decode($img);

            $nombre_selfie = "u{$id_cuenta}_selfie_" . time() . ".jpg";
            $ruta_relativa_selfie = "imagenesperfil/{$sub_f}/documentoid/{$nombre_selfie}";
            $ruta_fisica_selfie = $_SERVER['DOCUMENT_ROOT'] . "/" . $ruta_relativa_selfie;

            if (!is_dir(dirname($ruta_fisica_selfie))) mkdir(dirname($ruta_fisica_selfie), 0755, true);
            
            if (file_put_contents($ruta_fisica_selfie, $decoded)) {
                $pdo->prepare("UPDATE $tabla SET ruta_selfie = ? WHERE id_cuenta = ?")
                    ->execute([$ruta_relativa_selfie, $id_cuenta]);
            }
        }

        // 3. Consultar las rutas
        $sql = ($perfil === 'abogado') 
            ? "SELECT ruta_cedula, ruta_carnet_colegio, ruta_selfie FROM $tabla WHERE id_cuenta = ?"
            : "SELECT ruta_cedula, ruta_selfie FROM $tabla WHERE id_cuenta = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_cuenta]);
        $docs = $stmt->fetch(PDO::FETCH_ASSOC);

        $puntos_consolidados = [];
        $errores_log = [];

        // 4. Procesar con Google Vision
        foreach ($docs as $col => $ruta) {
            $resultado = obtenerLandmarks($ruta, $api_key);
            if (is_array($resultado) && isset($resultado['error'])) {
                $errores_log[] = $col . ": " . $resultado['error'];
            } else {
                $puntos_consolidados[str_replace('ruta_', '', $col)] = $resultado;
            }
        }

        // 5. Verificaci車n final
        if (empty($puntos_consolidados)) {
            throw new Exception("Fallo Biom谷trico Total. Errores detectados: " . implode(" | ", $errores_log));
        }

        // 6. Cifrado y Guardado con Blindaje para Error 1054
        $biometria_hash = SisgepSecurity::encryptData(json_encode($puntos_consolidados));
        
        // Guardar en tabla de perfil (usuarios_client / usuarios_abog)
        $pdo->prepare("UPDATE $tabla SET biometria_hash = ? WHERE id_cuenta = ?")
            ->execute([$biometria_hash, $id_cuenta]);
        
        // Actualizar estatus (esta columna siempre existe)
        $pdo->prepare("UPDATE cuentas_acceso SET estatus_verificado = 1 WHERE id_cuenta = ?")
            ->execute([$id_cuenta]);

        // Intentar guardar hash en cuentas_acceso (aqu赤 es donde fallaba)
        try {
            $pdo->prepare("UPDATE cuentas_acceso SET biometria_hash = ? WHERE id_cuenta = ?")
                ->execute([$biometria_hash, $id_cuenta]);
        } catch (PDOException $ex) {
            // Si la columna no existe en cuentas_acceso, no pasa nada, ya se guard車 en la otra tabla
        }

        echo json_encode(["status" => "success", "message" => "Enrolamiento exitoso", "puntos" => array_keys($puntos_consolidados)]);

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}