<?php
/**
 * SISGEP - Validador de Usuario (Sincronizado con BD Real)
 * Ubicaci¨®n: public_html/backend/sisgep_verificadordeusuarios.php
 */

// 1. Carga silenciosa del n¨²cleo
require_once "../../sisgepcore/sisgep_conectarbd.php";
require_once "../../sisgepcore/sisgep_encriptado.php";

// 2. Captura de par¨¢metros (u o usuario)
$u = $_GET['u'] ?? $_GET['usuario'] ?? '';

if (strlen($u) < 6) {
    die("corto");
}

// 3. Conversi¨®n del usuario al formato de b¨²squeda (Hash de b¨²squeda)
$hash_busqueda = SisgepSecurity::hashUsuario($u);

// 4. Consulta usando el nombre real de tu columna: usuario_busqueda
$stmt = $pdo->prepare("SELECT id_cuenta FROM cuentas_acceso WHERE usuario_busqueda = ? LIMIT 1");
$stmt->execute([$hash_busqueda]);
$existe = $stmt->fetch();

// 5. Respuesta para el AJAX
if ($existe) {
    echo "ocupado";
} else {
    echo "disponible";
}