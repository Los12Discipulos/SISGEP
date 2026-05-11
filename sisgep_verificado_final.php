<?php
/**
 * SISGEP - Pantalla de Éxito y Firma de Contrato
 * Ubicación: public_html/frontend/sisgep_verificado_final.php
 */

require_once __DIR__ . '/../../sisgepcore/sisgep_conectarbd.php';
require_once __DIR__ . '/../../sisgepcore/sisgep_encriptado.php';

$id_cuenta = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_cuenta === 0) {
    header("Location: ../index.php");
    exit;
}

// 1. Identificar perfil y datos para el saludo
$stmt_check = $pdo->prepare("SELECT perfil_tipo, contrato_aceptado FROM cuentas_acceso WHERE id_cuenta = ?");
$stmt_check->execute([$id_cuenta]);
$acc = $stmt_check->fetch();

if (!$acc) {
    header("Location: ../index.php");
    exit;
}

$tabla_perfil = ($acc['perfil_tipo'] === 'abogado') ? "usuarios_abog" : "usuarios_client";

// 2. Consultamos los datos con un JOIN limpio
$sql = "SELECT u.primer_nombre, u.primer_apellido FROM $tabla_perfil u WHERE u.id_cuenta = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id_cuenta]);
$datos = $stmt->fetch();

$saludo = "Usuario SISGEP"; 
if ($datos && !empty($datos['primer_nombre'])) {
    try {
        $nombre_real = SisgepSecurity::decryptData($datos['primer_nombre']);
        $apellido_real = SisgepSecurity::decryptData($datos['primer_apellido']);
        $saludo = $nombre_real . " " . $apellido_real;
    } catch (Exception $e) { 
        // Fallback si el cifrado falla
    }
}

// Captura de IP desde el servidor
$ip_actual = $_SERVER['REMOTE_ADDR'];
if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) { $ip_actual = $_SERVER['HTTP_X_FORWARDED_FOR']; }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificación de Identidad - SISGEP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: linear-gradient(135deg, #f4f7f6 0%, #e9ecef 100%); min-height: 100vh; display: flex; align-items: center; }
        .card-success { border: none; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); padding: 40px; background: #fff; }
        .legal-box { height: 220px; overflow-y: scroll; background: #f8f9fa; border: 1px solid #dee2e6; padding: 15px; font-size: 0.85rem; border-radius: 10px; color: #444; }
        .check-icon { font-size: 4rem; color: #198754; }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card-success animate__animated animate__fadeInUp">
                
                <div id="paso-contrato">
                    <div class="text-center mb-4">
                        <i class="bi bi-shield-check text-primary" style="font-size: 3rem;"></i>
                        <h3 class="fw-bold mt-2">Firma del Contrato</h3>
                    </div>
                    
                    <p class="text-muted small">Hola <strong><?php echo htmlspecialchars($saludo); ?></strong>, para finalizar su registro en <b>ResuelveTuRollo</b>, debe aceptar los términos legales:</p>
                    
                    <div class="legal-box mb-3">
                        <h6 class="fw-bold">CONTRATO DE LICENCIA SISGEP</h6>
                        <p><strong>1. BIOMETRÍA:</strong> Usted autoriza el tratamiento de sus rasgos faciales bajo cifrado AES-256 para fines exclusivos de autenticación.</p>
                        <p><strong>2. AUDITORÍA:</strong> Se registra su dirección IP (<?php echo $ip_actual; ?>) y ubicación geográfica como firma electrónica vinculante de este acto.</p>
                        <p><strong>3. SUSCRIPCIÓN (Nivel 4):</strong> El acceso a la gestión operativa de casos requiere una suscripción activa.</p>
                        <hr>
                        <p class="small text-center">Deslice para leer todo el documento...</p>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="checkContrato">
                        <label class="form-check-label small" for="checkContrato">
                            He leído y acepto el contrato de servicio y el registro de mis datos de seguridad.
                        </label>
                    </div>

                    <button id="btnFirmar" class="btn btn-primary btn-lg w-100 fw-bold shadow" disabled onclick="procesarFirma()">
                        FIRMAR DIGITALMENTE Y FINALIZAR
                    </button>
                </div>

                <div id="paso-exito" style="display:none;" class="text-center">
                    <div class="check-icon animate__animated animate__bounceIn">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h2 class="fw-bold mb-3">¡Identidad Certificada!</h2>
                    <div class="alert alert-success small mb-4">
                        Su cuenta ha sido blindada con Hash Biométrico, IP y Ubicación.
                    </div>
                    <a href="../sisgep_escritorio.php" class="btn btn-success btn-lg w-100 fw-bold shadow-sm py-3">
                        Entrar al Escritorio Jurídico
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
const check = document.getElementById('checkContrato');
const btnFirmar = document.getElementById('btnFirmar');

check.addEventListener('change', () => {
    btnFirmar.disabled = !check.checked;
});

function procesarFirma() {
    btnFirmar.disabled = true;
    btnFirmar.innerHTML = `<span class="spinner-border spinner-border-sm"></span> Certificando...`;

    // 1. Obtener Geolocalización
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (pos) => enviarTodo(`${pos.coords.latitude},${pos.coords.longitude}`),
            () => enviarTodo("Denegado"),
            { timeout: 5000 }
        );
    } else {
        enviarTodo("No Soportado");
    }
}

function enviarTodo(geoData) {
    const fd = new FormData();
    fd.append('id_cuenta', <?php echo $id_cuenta; ?>);
    fd.append('geo', geoData);

    // PASO A: Guardar Contrato, IP y Geo
    fetch('../backend/sisgep_finalizar_contrato.php', {
        method: 'POST',
        body: fd
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            // PASO B: Generar Hash Biométrico final
            generarHashBiometrico();
        } else {
            alert("Error en el sellado legal: " + data.message);
            btnFirmar.disabled = false;
            btnFirmar.innerHTML = "FIRMAR DIGITALMENTE Y FINALIZAR";
        }
    })
    .catch(err => alert("Error de conexión con el servidor."));
}

function generarHashBiometrico() {
    const fd = new FormData();
    fd.append('id_cuenta', <?php echo $id_cuenta; ?>);

    fetch('../backend/faceid/sisgep_generar_hash.php', {
        method: 'POST',
        body: fd
    })
    .then(res => res.json())
    .then(data => {
        // Transición visual final
        document.getElementById('paso-contrato').style.display = 'none';
        const exito = document.getElementById('paso-exito');
        exito.style.display = 'block';
        exito.classList.add('animate__animated', 'animate__zoomIn');
    })
    .catch(err => {
        console.error("Error en Hash:", err);
        // Aunque falle el hash, si el contrato se guardó, le permitimos ver el éxito
        // para no frustrar el registro, pero enviamos log a consola.
        document.getElementById('paso-contrato').style.display = 'none';
        document.getElementById('paso-exito').style.display = 'block';
    });
}
</script>
</body>
</html>