<?php
/**
 * SISGEP - Motor de Validación y Comparación Biométrica
 * Ubicación: public_html/backend/faceid/sisgep_comparar.php
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../../sisgepcore/sisgep_conectarbd.php';
require_once __DIR__ . '/../../../sisgepcore/sisgep_encriptado.php';

$api_key = "AIzaSyCrFvN8J7jGJidaFlAyMNlXAk1u97cHcyk";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cuenta = intval($_POST['id_cuenta'] ?? 0);
    $foto_viva_base64 = $_POST['foto_viva'] ?? ''; // La captura de la webcam

    if ($id_cuenta === 0 || empty($foto_viva_base64)) {
        echo json_encode(["status" => "error", "message" => "Faltan parámetros de identidad."]);
        exit;
    }

    try {
        // 1. Recuperar el Hash Maestro de la BD
        $stmt = $pdo->prepare("SELECT biometria_hash FROM usuarios_abog WHERE id_cuenta = ?");
        $stmt->execute([$id_cuenta]);
        $user = $stmt->fetch();

        if (!$user || empty($user['biometria_hash'])) {
            throw new Exception("No existe un perfil biométrico para esta cuenta.");
        }

        // 2. Desencriptar los puntos de referencia guardados (Cédula/Carnet/Selfie inicial)
        $hash_decrypted = SisgepSecurity::decryptData($user['biometria_hash']);
        $puntos_referencia = json_decode($hash_decrypted, true);

        // 3. Procesar la Foto Viva actual con Google Vision
        $image_data = str_replace('data:image/jpeg;base64,', '', $foto_viva_base64);
        $payload = json_encode([
            'requests' => [[
                'image' => ['content' => $image_data],
                'features' => [['type' => 'FACE_DETECTION', 'maxResults' => 1]]
            ]]
        ]);

        $ch = curl_init("https://vision.googleapis.com/v1/images:annotate?key=" . $api_key);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        $res = curl_exec($ch);
        curl_close($ch);

        $vision_data = json_decode($res, true);
        $face = $vision_data['responses'][0]['faceAnnotations'][0] ?? null;

        if (!$face) {
            throw new Exception("No se pudo detectar un rostro en la captura actual.");
        }

        $puntos_vivos = $face['landmarks'];

        // 4. ALGORITMO DE COMPARACIÓN (Distancia Euclidiana)
        // Comparamos la "Selfie" actual contra la "Selfie" del registro (la fuente más confiable)
        $fuente_comparacion = $puntos_referencia['selfie'] ?? $puntos_referencia['cedula'];
        
        $diferencia_total = 0;
        $puntos_criticos = ['LEFT_EYE', 'RIGHT_EYE', 'NOSE_TIP', 'MOUTH_CENTER'];
        $contador = 0;

        // Comparamos la posición relativa de los puntos clave
        foreach ($fuente_comparacion as $p_ref) {
            if (in_array($p_ref['type'], $puntos_criticos)) {
                foreach ($puntos_vivos as $p_vivo) {
                    if ($p_vivo['type'] === $p_ref['type']) {
                        // Calculamos distancia en 3D (X, Y, Z)
                        $dist = sqrt(
                            pow($p_ref['position']['x'] - $p_vivo['position']['x'], 2) +
                            pow($p_ref['position']['y'] - $p_vivo['position']['y'], 2)
                        );
                        $diferencia_total += $dist;
                        $contador++;
                    }
                }
            }
        }

        // Definimos un umbral de tolerancia (ajustable según pruebas)
        $umbral_tolerancia = 50.0; 
        $promedio_error = $diferencia_total / $contador;

        if ($promedio_error <= $umbral_tolerancia) {
            // ¡ÉXITO! Iniciamos sesión formalmente
            session_start();
            $_SESSION['id_cuenta'] = $id_cuenta;
            $_SESSION['auth_biometrica'] = true;

            echo json_encode([
                "status" => "success",
                "message" => "Identidad verificada.",
                "confianza" => round(100 - $promedio_error, 2) . "%"
            ]);
        } else {
            throw new Exception("La identidad no pudo ser validada (Error: " . round($promedio_error, 2) . ")");
        }

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}