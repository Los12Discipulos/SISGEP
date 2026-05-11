<?php
/**
 * SISGEP - Procesador OCR Gremial
 * Versión: Integración con num_doc_encriptado y Validación Cruzada
 */

header('Content-Type: application/json');
ob_start(); 

require_once __DIR__ . '/../../sisgepcore/sisgep_conectarbd.php';
require_once __DIR__ . '/../../sisgepcore/sisgep_encriptado.php';

$api_key = "AIzaSyCrFvN8J7jGJidaFlAyMNlXAk1u97cHcyk";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cuenta = $_POST['id_cuenta'];
    $tipo_doc = $_POST['tipo_doc']; 
    $archivo = $_FILES['documento'];

    // 1. Verificación de seguridad
    $stmt_user = $pdo->prepare("SELECT id_cuenta FROM cuentas_acceso WHERE id_cuenta = ?");
    $stmt_user->execute([$id_cuenta]);
    if (!$stmt_user->fetch()) enviarRespuesta("error", "Cuenta no válida.");

    // 2. Gestión de archivos
    $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $nombre_final = "u{$id_cuenta}_{$tipo_doc}_" . time() . ".{$ext}";
    $carpeta = ($tipo_doc === 'carnetcolegio') ? "carnetcolegioabg" : "carnetipsa";
    $ruta_fisica = "../imagenesperfil/perfilabogados/{$carpeta}/{$nombre_final}";
    $ruta_bd = "imagenesperfil/perfilabogados/{$carpeta}/{$nombre_final}";

    if (!move_uploaded_file($archivo['tmp_name'], $ruta_fisica)) enviarRespuesta("error", "Error al guardar el archivo.");

    // 3. Google Vision
    $imageData = base64_encode(file_get_contents($ruta_fisica));
    $payload = json_encode(['requests' => [['image' => ['content' => $imageData], 'features' => [['type' => 'TEXT_DETECTION']]]]]);
    $ch = curl_init("https://vision.googleapis.com/v1/images:annotate?key=" . $api_key);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $res_json = curl_exec($ch);
    $texto_ia = json_decode($res_json, true)['responses'][0]['fullTextAnnotation']['text'] ?? '';
    curl_close($ch);

    // 4. MOTOR DE ANALÍTICA (IPSA vs COLEGIO)
    $texto_u = strtoupper($texto_ia);
    $num_colegio = '';
    $num_ipsa = '';
    $cedula_detectada = '';

    // Buscamos el IPSA
    if (preg_match('/(?:I\.P\.S\.A|IPSA|INPREABOGADO|INPRE)\s*(?:N[°º.]|NRO)?\s*[:\.]?\s*([0-9\.]{5,9})/i', $texto_u, $m)) {
        $num_ipsa = preg_replace('/[^0-9]/', '', $m[1]);
    }

    // Buscamos el Colegio (Excluyendo el número de IPSA si ya se encontró)
    if (preg_match('/(?:COLEGIO|MATR|C\.\s?ABOG)\s*(?:N[°º.]|NRO)?\s*[:\.]?\s*([0-9\.]{4,7})/i', $texto_u, $m)) {
        $cand_col = preg_replace('/[^0-9]/', '', $m[1]);
        if ($cand_col !== $num_ipsa) { $num_colegio = $cand_col; }
    }

    // OPCIONAL: Detectar cédula por si acaso para el formulario de confirmación
    if (preg_match('/(?:C\.I|CEDULA|DNI)\s*(?:N[°º.]|NRO)?\s*[:\.]?\s*([0-9\.]{7,9})/i', $texto_u, $m)) {
        $cedula_detectada = preg_replace('/[^0-9]/', '', $m[1]);
    }

   // 5. GUARDADO CONDICIONAL CON DESENCRIPTACIÓN
    try {
        // 1. Buscamos el registro actual
        $stmt_check = $pdo->prepare("SELECT num_doc_encriptado, num_colegio, inpreabogado FROM usuarios_abog WHERE id_cuenta = ?");
        $stmt_check->execute([$id_cuenta]);
        $registro_actual = $stmt_check->fetch(PDO::FETCH_ASSOC);

        $updates = [];
        $params = [];

        // 2. DESENCRIPTAMOS para comparar
        // Usamos tu clase SisgepSecurity para ver el número real guardado
        $cedula_guardada_plana = SisgepSecurity::decryptData($registro_actual['num_doc_encriptado']);

        // A. Comparación de Identidad
        if (!empty($cedula_detectada)) {
            // Solo si lo que envió el usuario es distinto a lo que ya tenemos...
            if ($cedula_guardada_plana !== $cedula_detectada) {
                // ENCRIPTAMOS el nuevo dato antes de enviarlo a la BD
                $updates[] = "num_doc_encriptado = ?";
                $params[] = SisgepSecurity::encryptData($cedula_detectada); 
            }
        }

        // B. Gremio e IPSA (Estos los tratamos como texto plano según tu estructura)
        if (!empty($num_colegio)) { 
            $updates[] = "num_colegio = ?"; 
            $params[] = $num_colegio; 
        }
        
        if (!empty($num_ipsa)) { 
            $updates[] = "inpreabogado = ?"; 
            $params[] = $num_ipsa; 
        }

        // C. Rutas de imagen
        if ($tipo_doc === 'carnetcolegio') { 
            $updates[] = "ruta_carnet_colegio = ?"; 
        } else { 
            $updates[] = "ruta_carnet_ipsa = ?"; 
        }
        $params[] = $ruta_bd;

        // ID de cuenta para el final
        $params[] = $id_cuenta;

        if (count($updates) > 0) {
            $sql = "UPDATE usuarios_abog SET " . implode(', ', $updates) . " WHERE id_cuenta = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            enviarRespuesta("success", "Validación y Cifrado completado", [
                "cambio_identidad" => ($cedula_guardada_plana !== $cedula_detectada) ? "SI" : "NO"
            ]);
        } else {
            enviarRespuesta("success", "Datos idénticos, no se requiere escritura.");
        }

    } catch (Exception $e) {
        enviarRespuesta("error", "Error en motor de confrontación: " . $e->getMessage());
    }
}

function enviarRespuesta($status, $msg, $extra = []) {
    ob_clean();
    echo json_encode(array_merge(["status" => $status, "message" => $msg], $extra));
    exit;
}