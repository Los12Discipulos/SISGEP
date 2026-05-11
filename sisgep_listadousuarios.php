<?php
/**
 * SISGEP - Listado Maestro
 */

// Reporte de errores para que NO te de pantalla blanca y veas el problema real
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: text/html; charset=utf-8');

// CORRECCIÓN DE RUTAS: 
// Subimos un nivel (../) para salir de 'backend' y entramos en 'sisgepcore'
require_once __DIR__ . '/../sisgepcore/sisgep_conectarbd.php';
require_once __DIR__ . '/../sisgepcore/sisgep_encriptado.php';

try {
    $sql = "
        SELECT ca.id_cuenta, ca.correo, ca.perfil_tipo, ca.estatus_verificado, 
               u.nombre, u.apellido, u.cedula, u.telefono, u.ruta_cedula, u.ruta_selfie, u.biometria_hash, 'cliente' as origen
        FROM cuentas_acceso ca
        INNER JOIN usuarios_client u ON ca.id_cuenta = u.id_cuenta
        UNION
        SELECT ca.id_cuenta, ca.correo, ca.perfil_tipo, ca.estatus_verificado, 
               a.nombre, a.apellido, a.cedula, a.telefono, a.ruta_cedula, a.ruta_selfie, a.biometria_hash, 'abogado' as origen
        FROM cuentas_acceso ca
        INNER JOIN usuarios_abog a ON ca.id_cuenta = a.id_cuenta
        ORDER BY id_cuenta DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error en la Base de Datos: " . $e->getMessage());
}

function mostrarDato($dato) {
    if (empty($dato)) return '<span style="color:gray;">Vacio</span>';
    try {
        return htmlspecialchars(SisgepSecurity::decryptData($dato));
    } catch (Exception $e) {
        return htmlspecialchars($dato);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>SISGEP - Auditoría de Usuarios</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #eee; }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 10px; border: 1px solid #ccc; text-align: left; }
        th { background: #333; color: white; }
        img { width: 80px; border-radius: 5px; border: 1px solid #ddd; }
        .badge { padding: 5px; border-radius: 3px; font-weight: bold; }
        .abogado { background: #e3f2fd; color: #0d47a1; }
        .cliente { background: #f1f8e9; color: #33691e; }
    </style>
</head>
<body>
    <h2>Gestión de Usuarios SISGEP</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Perfil</th>
                <th>Nombre</th>
                <th>Cédula</th>
                <th>Documentos</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($resultados as $row): ?>
            <tr>
                <td><?php echo $row['id_cuenta']; ?></td>
                <td><span class="badge <?php echo $row['origen']; ?>"><?php echo strtoupper($row['origen']); ?></span></td>
                <td><?php echo mostrarDato($row['nombre']) . " " . mostrarDato($row['apellido']); ?></td>
                <td><?php echo mostrarDato($row['cedula']); ?></td>
                <td>
                    <img src="/<?php echo $row['ruta_cedula']; ?>" title="Cédula">
                    <img src="/<?php echo $row['ruta_selfie']; ?>" title="Selfie">
                </td>
                <td><?php echo ($row['estatus_verificado'] == 1) ? '✅ SI' : '❌ NO'; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>