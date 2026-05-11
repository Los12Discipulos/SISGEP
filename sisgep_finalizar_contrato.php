<?php
/**
 * SISGEP - Sellado de Registro con Metadatos
 */
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../../sisgepcore/sisgep_conectarbd.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cuenta = intval($_POST['id_cuenta']);
    $geo = $_POST['geo'] ?? 'No permitida';
    
    // Captura de IP real (considerando proxies o balanceadores)
    $ip = $_SERVER['REMOTE_ADDR'];
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    }

    try {
        // Actualizamos la tabla cuentas_acceso con los datos de auditoría
        $stmt = $pdo->prepare("UPDATE cuentas_acceso SET 
            registro_ip = ?, 
            registro_geo = ?, 
            contrato_aceptado = 1, 
            contrato_fecha = CURRENT_TIMESTAMP,
            estatus_verificado = 2 
            WHERE id_cuenta = ?");
        
        $stmt->execute([$ip, $geo, $id_cuenta]);

        echo json_encode(["status" => "success", "message" => "Metadatos de registro guardados."]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Error en BD: " . $e->getMessage()]);
    }
}