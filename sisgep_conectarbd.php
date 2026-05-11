<?php
/**
 * SISGEP - Conexi車n Segura a Base de Datos
 * Ubicaci車n: /home2/resuelve/sisgepcore/sisgep_conectarbd.php
 */

// Temporalmente en 1 para detectar si el usuario o clave de BD fallan
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$db   = 'resuelve_SISGEP';
$user = 'resuelve_admin';
$pass = 'AndresF$41001616134030'; 
$charset = 'utf8mb4';

try {
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, $user, $pass, $options);

} catch (\PDOException $e) {
    // Si falla, registramos el error real para que lo veas en el F12
    error_log("Fallo de conexi車n SISGEP: " . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    echo "Error de conexi車n BD: " . $e->getMessage();
    exit;
}