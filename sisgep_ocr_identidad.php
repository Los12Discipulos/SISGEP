<?php
/**
 * SISGEP - Extractor Heurístico con Lógica Criminalística
 * Basado en Anclaje de Etiquetas (Labels) y Variables (Textbox)
 */
ob_start(); 
error_reporting(0); 
header('Content-Type: application/json');

$public_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$path_protegido = dirname($public_path) . '/sisgepcore';
require_once $path_protegido . '/sisgep_conectarbd.php';

if(!defined('GOOGLE_VISION_KEY')) define('GOOGLE_VISION_KEY', 'AIzaSyCrFvN8J7jGJidaFlAyMNlXAk1u97cHcyk');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cuenta = intval($_POST['id_cuenta'] ?? 0);
    $tipo_doc = $_POST['tipo_doc'] ?? '';
    $archivo = $_FILES['documento'] ?? null;

    if (!$archivo || $id_cuenta === 0) enviarRespuesta("error", "Faltan datos de origen.");

    // 1. Identificar Perfil para ruta de guardado
    $stmt = $pdo->prepare("SELECT perfil_tipo FROM cuentas_acceso WHERE id_cuenta = ?");
    $stmt->execute([$id_cuenta]);
    $u = $stmt->fetch();
    $sub_perfil = ($u['perfil_tipo'] === 'abogado') ? "perfilabogados" : "perfilclientes";
    
    // 2. Guardado físico de la pieza documental
    $folder_map = [
        'cedula_frontal' => 'documentoid',
        'carnetcolegio'  => 'carnetcolegioabg',
        'carnetipsa'     => 'carnetipsa'
    ];
    $folder = $folder_map[$tipo_doc] ?? 'otros';
    $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $nombre_f = "u{$id_cuenta}_{$tipo_doc}_" . time() . ".{$ext}";
    $ruta_fisica = "{$public_path}/imagenesperfil/{$sub_perfil}/{$folder}/{$nombre_f}";
    
    if (!is_dir(dirname($ruta_fisica))) mkdir(dirname($ruta_fisica), 0755, true);
    move_uploaded_file($archivo['tmp_name'], $ruta_fisica);

    // 3. Ejecutar OCR de Google Vision
    $imageData = base64_encode(file_get_contents($ruta_fisica));
    $payload = json_encode(['requests' => [['image' => ['content' => $imageData], 'features' => [['type' => 'TEXT_DETECTION']]]]]);
    
    $ch = curl_init("https://vision.googleapis.com/v1/images:annotate?key=" . GOOGLE_VISION_KEY);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    $res_data = json_decode($response, true);
    $texto_plano = $res_data['responses'][0]['fullTextAnnotation']['text'] ?? '';

    // 4. MOTOR CRIMINALÍSTICO (Extracción Heurística)
    $extracted = motorCriminalistico($texto_plano, $tipo_doc);

    enviarRespuesta("success", "Procesamiento exitoso", $extracted);
}

/**
 * Motor de análisis basado en el patrón Label -> Textbox
 */
function motorCriminalistico($texto, $doc_input) {
    $t = strtoupper($texto);
    $data = [
        'p_nombre'=>'', 's_nombre'=>'', 
        'p_apellido'=>'', 's_apellido'=>'', 
        'cedula'=>'', 'tipo'=>'V',
        'num_colegio' => '', 'inpreabogado' => ''
    ];

    // --- HEURÍSTICA DE IDENTIDAD (Cédula / Pasaporte) ---
    // Buscamos el número que sea > 1.000.000 (Criterio de existencia)
    if (preg_match('/(?:V|E|P|N|N°|C\.I\.?)\s?([0-9\.]{6,11})/', $t, $m)) {
        $clean_num = preg_replace('/[^0-9]/', '', $m[1]);
        if ((int)$clean_num > 1000000) {
            $data['cedula'] = $clean_num;
        }
    }

    // --- DETERMINACIÓN DE TIPO ---
    if (strpos($t, 'EXTRANJERO') !== false) $data['tipo'] = 'E';
    elseif (strpos($t, 'PASAPORTE') !== false || strpos($t, 'REPUBLICA DE VENEZUELA') !== false && $doc_input === 'cedula_frontal') $data['tipo'] = 'V';
    // Nota: El pasaporte se puede detectar por la zona MRZ (P<VEN)
    if (strpos($t, 'P<VEN') !== false) $data['tipo'] = 'P';

    // --- EXTRACCIÓN DE NOMBRES Y APELLIDOS POR ANCLAJE ---
    $lineas = explode("\n", $t);
    foreach ($lineas as $idx => $linea) {
        $l = trim($linea);

        // Ancla APELLIDOS
        if (preg_match('/APELLIDOS?[:\s]?/', $l)) {
            $textbox = extraerSiguienteDato($l, 'APELLIDOS', $lineas[$idx+1] ?? '');
            $p = explode(" ", $textbox);
            $data['p_apellido'] = $p[0] ?? '';
            $data['s_apellido'] = (count($p) > 1) ? implode(" ", array_slice($p, 1)) : '';
        }

        // Ancla NOMBRES
        if (preg_match('/NOMBRES?[:\s]?/', $l)) {
            $textbox = extraerSiguienteDato($l, 'NOMBRES', $lineas[$idx+1] ?? '');
            $p = explode(" ", $textbox);
            $data['p_nombre'] = $p[0] ?? '';
            $data['s_nombre'] = (count($p) > 1) ? implode(" ", array_slice($p, 1)) : '';
        }

        // Ancla GREMIALES (Colegio e IPSA)
        if (preg_match('/(?:COLEGIO|N°)\s?([0-9\.]{5,7})/', $l, $mc) && $doc_input === 'carnetcolegio') {
            $data['num_colegio'] = preg_replace('/[^0-9]/', '', $mc[1]);
        }
        if (preg_match('/(?:INPRE|IPSA|N°)\s?([0-9\.]{6,8})/', $l, $mi) && $doc_input === 'carnetipsa') {
            $data['inpreabogado'] = preg_replace('/[^0-9]/', '', $mi[1]);
        }
    }

    return $data;
}

/**
 * Identifica si el dato está a la derecha del label o en la línea de abajo
 */
function extraerSiguienteDato($lineaActual, $label, $lineaSiguiente) {
    // Quitamos el label de la línea
    $clean = trim(preg_replace('/' . $label . 'S?[:\s]?/', '', $lineaActual));
    
    // Si la línea quedó vacía o con basura, el dato es el de abajo
    $basura = ['FIRMA', 'TITULAR', 'VENEZOLANO', 'EXTRANJERO', 'SEXO', 'ESTADO', 'CIVIL'];
    
    if (strlen($clean) < 2) {
        $clean = trim($lineaSiguiente);
    }

    foreach($basura as $b) {
        $clean = trim(str_replace($b, '', $clean));
    }
    
    return $clean;
}

function enviarRespuesta($s, $m, $d = null) {
    ob_clean();
    echo json_encode(["status" => $s, "message" => $m, "extracted" => $d]);
    exit;
}