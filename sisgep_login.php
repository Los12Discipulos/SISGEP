<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SISGEP - Acceso al Sistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        body { background-color: #f8f9fa; }
        .card-login { max-width: 400px; width: 100%; border-radius: 15px; border: none; }
        #video-container { width: 100%; max-width: 300px; margin: 0 auto; position: relative; }
        #video { border-radius: 15px; background: #000; width: 100%; height: auto; transform: scaleX(-1); }
        .face-overlay {
            border: 2px dashed rgba(13, 110, 253, 0.6); border-radius: 50%;
            position: absolute; top: 10%; left: 15%; width: 70%; height: 80%;
            pointer-events: none;
        }
    </style>
</head>
<body>

<div class="container vh-100 d-flex justify-content-center align-items-center">
    <div class="card shadow-lg card-login">
        <div class="card-body p-5">
            <h3 class="text-center text-primary fw-bold mb-4">SISGEP LOGIN</h3>
            
            <form id="loginForm">
                <div class="mb-3">
                    <label class="form-label text-secondary">Usuario</label>
                    <input type="text" name="usuario" class="form-control" required placeholder="Ej: fbricenof">
                </div>
                
                <div class="mb-3">
                    <label class="form-label text-secondary">Contraseña</label>
                    <input type="password" name="pass" class="form-control" required>
                </div>

                <div class="mb-4 d-flex justify-content-center">
                    <div class="g-recaptcha" data-sitekey="6LdDNcErAAAAAOg_B4k2HM5zqdB0TPA9Jx_mFsbc"></div>
                </div>

                <button type="submit" id="btnEntrar" class="btn btn-primary w-100 fw-bold py-2">ENTRAR AL SISTEMA</button>
                <div id="mensaje" class="mt-3 text-center small"></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalFaceID" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 20px;">
            <div class="modal-body text-center p-4">
                
                <div id="fase-consentimiento">
                    <div class="mb-3 mt-2">
                        <i class="bi bi-eye-fill text-primary" style="font-size: 3rem;"></i>
                    </div>
                    <h4 class="fw-bold">Verificación de Identidad</h4>
                    <p class="text-muted small">
                        Para garantizar la integridad procesal de <strong>SISGEP</strong>, es necesario realizar un escaneo facial biométrico que valide su acceso.
                    </p>
                    
                    <div class="alert alert-secondary text-start small border-0" style="background-color: #f1f3f5;">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="checkConsent">
                            <label class="form-check-label" for="checkConsent">
                                Autorizo el uso de la cámara y el procesamiento de mis rasgos faciales bajo los términos de seguridad de SISGEP.
                            </label>
                        </div>
                    </div>

                    <button type="button" id="btnIniciarEscaneo" class="btn btn-primary w-100 fw-bold py-2" disabled>
                        ACEPTAR E INICIAR CÁMARA
                    </button>
                </div>

                <div id="fase-escaneo" style="display: none;">
                    <div id="video-container">
                        <video id="video" autoplay muted playsinline></video>
                        <div class="face-overlay"></div>
                    </div>
                    <canvas id="canvas" width="640" height="480" style="display:none;"></canvas>
                    <div id="msgBiometria" class="mt-3 fw-bold text-primary">
                        <div class="spinner-border spinner-border-sm me-1" role="status"></div>
                        Alinee su rostro con el círculo...
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let stream = null;
let tempIdCuenta = 0;
const modalFace = new bootstrap.Modal(document.getElementById('modalFaceID'));
const btnIniciar = document.getElementById('btnIniciarEscaneo');
const checkConsent = document.getElementById('checkConsent');

checkConsent.addEventListener('change', function() {
    btnIniciar.disabled = !this.checked;
});

document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnEntrar');
    const msg = document.getElementById('mensaje');
    
    btn.disabled = true;
    msg.style.color = "blue";
    msg.innerHTML = "Validando credenciales...";

    fetch('../backend/sisgep_login_proceso.php', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            // MODIFICACIÓN: Revisamos si el backend solicita biometría
            if(data.step === 'biometria') {
                tempIdCuenta = data.id_cuenta; 
                msg.innerHTML = "";
                modalFace.show();
            } else {
                // Si es un usuario nuevo (Estatus 1), redirigimos a donde diga el backend
                msg.style.color = "green";
                msg.innerText = "Acceso inicial correcto. Redirigiendo...";
                window.location.href = data.redirect;
            }
        } else {
            msg.style.color = "red";
            msg.innerText = data.message;
            btn.disabled = false;
            if(typeof grecaptcha !== 'undefined') grecaptcha.reset();
        }
    })
    .catch(err => {
        msg.style.color = "red";
        msg.innerText = "Error de conexión.";
        btn.disabled = false;
    });
});

btnIniciar.addEventListener('click', async function() {
    document.getElementById('fase-consentimiento').style.display = 'none';
    document.getElementById('fase-escaneo').style.display = 'block';
    
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: true });
        document.getElementById('video').srcObject = stream;
        setTimeout(ejecutarComparacion, 3500);
    } catch (err) {
        document.getElementById('msgBiometria').className = "text-danger mt-2";
        document.getElementById('msgBiometria').innerText = "Cámara no detectada o permiso denegado.";
    }
});

function ejecutarComparacion() {
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const context = canvas.getContext('2d');
    const msgB = document.getElementById('msgBiometria');

    msgB.innerText = "Procesando rasgos faciales...";

    context.drawImage(video, 0, 0, 640, 480);
    const fotoBase64 = canvas.toDataURL('image/jpeg');

    const fd = new FormData();
    fd.append('id_cuenta', tempIdCuenta);
    fd.append('foto_viva', fotoBase64);

    fetch('../backend/faceid/sisgep_biocomparacionid.php', {
        method: 'POST',
        body: fd
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            msgB.className = "text-success mt-2";
            msgB.innerText = "¡Identidad confirmada! Entrando...";
            
            if(stream) stream.getTracks().forEach(track => track.stop());
            
            setTimeout(() => {
                window.location.href = data.redirect || "../sisgep_escritorio.php";
            }, 1500);
        } else {
            msgB.className = "text-danger mt-2";
            msgB.innerText = data.message;
            setTimeout(() => { 
                if(stream) stream.getTracks().forEach(track => track.stop());
                location.reload(); 
            }, 3000);
        }
    })
    .catch(err => {
        msgB.innerText = "Error de comunicación con el motor FaceID.";
    });
}
</script>

</body>
</html>