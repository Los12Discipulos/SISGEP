<?php
// 1. Forzar errores en pantalla
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "Iniciando prueba de rutas...<br>";

// 2. Probar la conexión (Ajustado a un nivel atrás)
if (file_exists(__DIR__ . '/../sisgepcore/sisgep_conectarbd.php')) {
    echo "✅ El archivo de conexión existe.<br>";
    require_once __DIR__ . '/../sisgepcore/sisgep_conectarbd.php';
    echo "✅ Conexión cargada con éxito.<br>";
} else {
    echo "❌ Error: No se encuentra sisgep_conectarbd.php en la ruta.<br>";
}

// 3. Probar la clase de seguridad
if (file_exists(__DIR__ . '/../sisgepcore/sisgep_encriptado.php')) {
    echo "✅ El archivo de encriptado existe.<br>";
    require_once __DIR__ . '/../sisgepcore/sisgep_encriptado.php';
    echo "✅ Clase de seguridad cargada.<br>";
} else {
    echo "❌ Error: No se encuentra sisgep_encriptado.php.<br>";
}

echo "Si ves esto, el problema no son las rutas ni la base de datos.";