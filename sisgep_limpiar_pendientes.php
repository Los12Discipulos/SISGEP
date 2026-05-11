PHP

<?php
/**
 * SISGEP - Limpiador de Registros No Verificados
 */

require_once __DIR__ . '/sisgep_conectarbd.php';

try {
    // Definimos el tiempo de gracia (ejemplo: 30 minutos)
    // Borra registros donde estatus_verificado sea 0 Y hayan pasado más de 30 min desde fecha_registro
    $sql = "DELETE FROM cuentas_acceso 
            WHERE estatus_verificado = 0 
            AND fecha_registro < (NOW() - INTERVAL 05 MINUTE)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    $eliminados = $stmt->rowCount();
    
    if ($eliminados > 0) {
        error_log("SISGEP Cleanup: Se eliminaron $eliminados registros no verificados.");
    }

} catch (PDOException $e) {
    error_log("Error en limpieza SISGEP: " . $e->getMessage());
}