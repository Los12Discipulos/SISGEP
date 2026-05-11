<?php
/**
 * SISGEP - Contrato de Servicio y Aceptación Legal
 */
session_start();

// Validar que el ID venga por URL (proviene del paso de biometría)
if (!isset($_GET['id'])) {
    header("Location: sisgep_login.php");
    exit;
}
$id_cuenta = intval($_GET['id']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contrato de Servicio - SISGEP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .contract-card { max-width: 800px; margin: 50px auto; border: none; border-radius: 20px; overflow: hidden; }
        .contract-header { background: #0d6efd; color: white; padding: 30px; text-align: center; }
        .contract-body { padding: 40px; background: white; }
        .legal-box {
            height: 350px; overflow-y: scroll; background: #f9f9f9;
            border: 1px solid #e0e0e0; padding: 20px; border-radius: 10px;
            font-size: 0.9rem; line-height: 1.6; color: #333;
        }
        .legal-box::-webkit-scrollbar { width: 8px; }
        .legal-box::-webkit-scrollbar-thumb { background: #ccc; border-radius: 4px; }
    </style>
</head>
<body>

<div class="container">
    <div class="card shadow-lg contract-card">
        <div class="contract-header">
            <i class="bi bi-file-earmark-text-fill" style="font-size: 3rem;"></i>
            <h2 class="fw-bold mt-2">Términos y Condiciones de Uso</h2>
            <p class="mb-0">Plataforma SISGEP - ResuelveTuRollo</p>
        </div>
        
        <div class="contract-body">
            <p class="text-muted mb-4">
                Por favor, lea detenidamente el siguiente contrato de servicio. Al aceptar, usted formaliza su relación jurídica con la plataforma y autoriza los protocolos de seguridad implementados.
            </p>

            <div class="legal-box mb-4">
                <h5 class="fw-bold text-dark">1. OBJETO DEL SERVICIO</h5>
                <p>El Sistema Integrado de Soporte y Gestión Procesal (SISGEP) es una herramienta tecnológica diseñada para la administración de causas judiciales y administrativas...</p>

                <h5 class="fw-bold text-dark">2. SEGURIDAD Y BIOMETRÍA</h5>
                <p>El usuario acepta que su acceso está supeditado a una validación facial. SISGEP almacena un hash criptográfico de sus rasgos faciales bajo el estándar AES-256 GCM. Usted autoriza el registro de su dirección IP y ubicación geográfica al momento de cada acceso por razones de seguridad e integridad del sistema.</p>

                <h5 class="fw-bold text-dark">3. SUSCRIPCIÓN Y PAGOS (NIVEL 4)</h5>
                <p>El uso operativo del sistema (carga de casos, gestión de actuaciones y consultas) requiere el pago de una suscripción vigente según el plan seleccionado (Abogado o Cliente). La falta de pago inhabilitará las funciones de escritura y consulta profunda.</p>

                <h5 class="fw-bold text-dark">4. RESPONSABILIDAD PROFESIONAL</h5>
                <p>El usuario es responsable exclusivo de la veracidad de la información cargada en el sistema. ResuelveTuRollo no se hace responsable por plazos procesales vencidos o negligencia en el uso de la herramienta.</p>

                <h5 class="fw-bold text-dark">5. JURISDICCIÓN</h5>
                <p>Para cualquier controversia derivada del presente contrato, las partes eligen como domicilio especial la ciudad de Maracaibo, Estado Zulia, Venezuela.</p>
                <hr>
                <p class="text-center small">Fin del Contrato de Adhesión</p>
            </div>

            <div class="alert alert-info py-2 small d-flex align-items-center mb-4">
                <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                Se registrará su IP actual y coordenadas GPS para certificar este acto jurídico.
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="checkAcepto">
                <label class="form-check-label fw-bold" for="checkAcepto">
                    He leído, comprendo y acepto los términos del contrato de servicio.
                </label>
            </div>

            <button type="button" id="btnFinalizar" class="btn btn-primary btn-lg w-100 fw-bold py-3 shadow" disabled onclick="iniciarFirma()">
                FIRMAR DIGITALMENTE Y FINALIZAR
            </button>
        </div>
    </div>
</div>

<script>
const check = document.getElementById('checkAcepto');
const btn = document.getElementById('btnFinalizar');

check.addEventListener('change', () => {
    btn.disabled = !check.checked;
});

function iniciarFirma() {
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status"></span> Certificando Ubicación...`;

    // Captura de Geolocation
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const geo = pos.coords.latitude + "," + pos.coords.longitude;
                enviarRegistroFinal(geo);
            },
            (err) => {
                console.warn("Ubicación denegada");
                enviarRegistroFinal("Denegado por usuario");
            },
            { timeout: 8000 }
        );
    } else {
        enviarRegistroFinal("No soportado por navegador");
    }
}

function enviarRegistroFinal(geoData) {
    const fd = new FormData();
    fd.append('id_cuenta', <?php echo $id_cuenta; ?>);
    fd.append('geo', geoData);

    fetch('../backend/faceid/sisgep_finalizar_contrato.php', {
        method: 'POST',
        body: fd
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            // Redirección al Nivel 4 (Suscripción/Pagos) o Bienvenida
            window.location.href = "sisgep_bienvenida.php?id=<?php echo $id_cuenta; ?>";
        } else {
            alert("Error al sellar el contrato. Intente nuevamente.");
            btn.disabled = false;
            btn.innerHTML = "FIRMAR DIGITALMENTE Y FINALIZAR";
        }
    })
    .catch(err => {
        console.error(err);
        alert("Error de conexión con el servidor.");
    });
}
</script>

</body>
</html>