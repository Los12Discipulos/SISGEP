<?php
/**
 * SISGEP - Verificación Biométrica Facial (Versión Corregida)
 * Ubicación: public_html/frontend/sisgep_biometria.php
 */

// 1. PROTOCOLO DE RUTAS SEGURO
$public_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$path_protegido = dirname($public_path) . '/sisgepcore';

require_once $path_protegido . '/sisgep_conectarbd.php';

$id_cuenta = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_cuenta === 0) {
    die("ID de cuenta no proporcionado o inválido.");
}

// 2. VALIDACIÓN DE ACCESO (Error 1054 corregido: se eliminó la columna 'usuario')
try {
    $stmt = $pdo->prepare("SELECT perfil_tipo, estatus_verificado FROM cuentas_acceso WHERE id_cuenta = ?");
    $stmt->execute([$id_cuenta]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        die("Acceso denegado: El registro no existe.");
    }
} catch (PDOException $e) {
    die("Error técnico en SISGEP: " . $e->getMessage());
}

$perfil = $usuario['perfil_tipo'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Biometría Facial - SISGEP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        body { 
            background-color: #0a0a0a; 
            color: #fff; 
            font-family: 'Segoe UI', sans-serif;
            margin: 0; padding: 0;
            height: 100vh; display: flex; flex-direction: column;
            overflow: hidden; 
        }

        .camera-wrapper {
            position: relative;
            width: 100%; height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background-color: #000;
        }

        video { 
            position: absolute;
            width: 100%; height: 100%;
            object-fit: cover; 
            transform: scaleX(-1);
            z-index: 1;
        }

        .face-overlay {
            position: absolute;
            width: 320px; height: 420px; 
            max-width: 85vw; max-height: 70vh;
            border: 4px solid #0d6efd;
            border-radius: 50% / 48%;
            box-shadow: 0 0 0 5000px rgba(0, 0, 0, 0.75); 
            pointer-events: none;
            z-index: 10;
            display: none;
        }

        .face-overlay::after {
            content: ''; position: absolute; top: 0; left: 0;
            width: 100%; height: 4px; background: #0d6efd;
            box-shadow: 0 0 20px #0d6efd;
            animation: scan 3s infinite ease-in-out;
        }

        @keyframes scan {
            0% { top: 15%; opacity: 0.2; } 50% { opacity: 1; } 100% { top: 85%; opacity: 0.2; }
        }

        .controls-panel {
            position: absolute; bottom: 0; left: 0; width: 100%;
            background: linear-gradient(0deg, rgba(0,0,0,1) 30%, rgba(0,0,0,0) 100%);
            padding: 40px 20px; text-align: center;
            z-index: 20;
        }

        .instruction-card {
            background-color: rgba(13, 110, 253, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 15px; padding: 12px 20px;
            max-width: 350px; margin: 0 auto 25px;
            border: 1px solid rgba(13, 110, 253, 0.3);
        }

        .btn-capture {
            width: 75px; height: 75px; border-radius: 50%;
            background: #fff; border: 5px solid #0d6efd;
            cursor: pointer; transition: 0.2s;
            font-size: 1.8rem; color: #0d6efd;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto;
            box-shadow: 0 0 20px rgba(13, 110, 253, 0.4);
        }

        .btn-capture:active { transform: scale(0.9); }
        #canvas-capture { display: none; }
    </style>
</head>
<body>

<div class="camera-wrapper">
    <video id="video" autoplay playsinline></video>
    <div class="face-overlay" id="overlay"></div>
    
    <div class="controls-panel">
        <div class="instruction-card">
            <p class="mb-1 fw-bold text-primary"><i class="bi bi-person-bounding-box me-2"></i>BIOMETRÍA SISGEP</p>
            <p class="small mb-0 text-white">Centre su rostro en el marco azul y presione el botón.</p>
        </div>
        <button class="btn-capture" id="btn-snap" title="Capturar Identidad">
            <i class="bi bi-camera-fill"></i>
        </button>
    </div>
</div>

<canvas id="canvas-capture"></canvas>

<div class="modal fade" id="modalCarga" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center py-5 border-0" style="border-radius: 20px; background: #fff;">
            <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;"></div>
            <h4 class="fw-bold text-dark">Validando Identidad</h4>
            <p class="text-muted">Procesando rasgos biométricos con IA...</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas-capture');
    const btnSnap = document.getElementById('btn-snap');
    const overlay = document.getElementById('overlay');
    const modalElement = document.getElementById('modalCarga');
    const modalCarga = new bootstrap.Modal(modalElement);

    async function iniciarCamara() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 1280 }, 
                    height: { ideal: 720 }, 
                    facingMode: "user" 
                }, 
                audio: false 
            });
            video.srcObject = stream;
            video.onloadedmetadata = () => { 
                overlay.style.display = 'block'; 
            };
        } catch (err) {
            console.error(err);
            alert("No se pudo acceder a la cámara. Verifique los permisos del navegador.");
        }
    }

    btnSnap.addEventListener('click', async () => {
        if (video.videoWidth === 0) return;
        
        modalCarga.show();
        btnSnap.disabled = true;

        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');
        
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        const dataUrl = canvas.toDataURL('image/jpeg', 0.9);

        try {
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 25000); 

            const response = await fetch('../backend/faceid/sisgep_generar_hash.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    id_cuenta: "<?php echo $id_cuenta; ?>",
                    imagen_selfie: dataUrl
                }),
                signal: controller.signal
            });

            clearTimeout(timeoutId);
            const result = await response.json();

            if (result.status === 'success') {
                setTimeout(() => {
                    window.location.href = "sisgep_verificado_final.php?id=<?php echo $id_cuenta; ?>";
                }, 1000);
            } else {
                modalCarga.hide();
                btnSnap.disabled = false;
                alert("Verificación fallida: " + result.message);
            }
        } catch (error) {
            modalCarga.hide();
            btnSnap.disabled = false;
            if (error.name === 'AbortError') {
                alert("La conexión tardó demasiado. Por favor, intente de nuevo.");
            } else {
                alert("Error crítico de comunicación con SISGEP Core.");
            }
        }
    });

    iniciarCamara();
});
</script>
</body>
</html>