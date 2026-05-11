<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro SISGEP - ResuelveTuRollo</title>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f4f7f6; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .reg-card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 100%; max-width: 450px; }
        h2 { color: #007bff; text-align: center; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; position: relative; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 14px; }
        input, select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .status-hint { font-size: 12px; margin-top: 4px; font-weight: bold; min-height: 15px; display: block; }
        .error { color: #dc3545; }
        .success { color: #28a745; }
        .pwd-box { background: #f8f9fa; padding: 10px; border-radius: 5px; border-left: 4px solid #007bff; font-size: 11px; color: #555; margin-top: 5px; }
        .btn-submit { width: 100%; padding: 14px; background-color: #007bff; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 16px; font-weight: bold; transition: 0.3s; }
        .btn-submit:disabled { background-color: #ccc; cursor: not-allowed; }
    </style>
</head>
<body>

<div class="reg-card">
    <h2>Registro SISGEP</h2>
    <form id="registroForm">
        <div class="form-group">
            <label>Tipo de Perfil</label>
            <select name="perfil" id="perfil" required>
                <option value="cliente">Soy Cliente</option>
                <option value="abogado">Soy Abogado</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Nombre de Usuario (Min. 6 caracteres)</label>
            <input type="text" name="usuario" id="usuario" maxlength="20" placeholder="Solo letras y números" required autocomplete="off">
            <span id="userStatus" class="status-hint"></span>
        </div>

        <div class="form-group">
            <label>Correo Electrónico</label>
            <input type="email" name="email" id="email" required placeholder="ejemplo@abogado.com">
        </div>

        <div class="form-group">
            <label>Confirmar Correo Electrónico</label>
            <input type="email" id="email2" required placeholder="Repita su correo">
            <span id="emailStatus" class="status-hint"></span>
        </div>

        <div class="form-group">
            <label>Contraseña</label>
            <input type="password" id="pass1" name="contrasena" required>
            <div id="pwdStrength" class="status-hint"></div>
            <div class="pwd-box">
                <b>Seguridad Requerida:</b> Min. 8 caracteres, incluir Mayúscula, Minúscula, Número y Símbolo (@#$%&*).
            </div>
        </div>

        <div class="form-group">
            <label>Repetir Contraseña</label>
            <input type="password" id="pass2" required>
            <span id="matchStatus" class="status-hint"></span>
        </div>

        <div class="form-group">
            <center><div class="g-recaptcha" data-sitekey="6LdDNcErAAAAAOg_B4k2HM5zqdB0TPA9Jx_mFsbc"></div></center>
        </div>

        <button type="submit" id="btnRegistro" class="btn-submit" disabled>Iniciar Registro</button>
        <div id="responseMsg" style="text-align:center; margin-top:15px; font-weight: bold;"></div>
    </form>
</div>

<script>
const userInp = document.getElementById('usuario');
const e1 = document.getElementById('email');
const e2 = document.getElementById('email2');
const p1 = document.getElementById('pass1');
const p2 = document.getElementById('pass2');
const btn = document.getElementById('btnRegistro');

// --- Validación de Usuario ---
userInp.addEventListener('input', function() {
    this.value = this.value.replace(/[^a-zA-Z0-9]/g, '');
    const val = this.value;
    const status = document.getElementById('userStatus');
    
    if(val.length === 0) { status.innerText = ""; checkAll(); return; }
    if(val.length < 6) {
        status.className = "status-hint error";
        status.innerText = "Mínimo 6 caracteres.";
        checkAll(); return;
    }

    status.innerText = "Verificando...";
    status.className = "status-hint";

    fetch(`../backend/sisgep_verificadordeusuarios.php?u=${encodeURIComponent(val)}`)
        .then(response => response.text())
        .then(res => {
            const cleanRes = res.trim();
            if(cleanRes === "ocupado") {
                status.className = "status-hint error";
                status.innerText = "No disponible";
            } else if(cleanRes === "disponible") {
                status.className = "status-hint success";
                status.innerText = "¡Disponible!";
            }
            checkAll();
        })
        .catch(() => {
            status.className = "status-hint error";
            status.innerText = "Error de conexión";
            checkAll();
        });
});

// --- Validación de Correos (NUEVO) ---
function validateEmailMatch() {
    const s = document.getElementById('emailStatus');
    if(e2.value.length === 0) s.innerText = "";
    else if(e1.value === e2.value && e1.value !== "") { 
        s.className = "status-hint success"; 
        s.innerText = "Correos coinciden"; 
    }
    else { 
        s.className = "status-hint error"; 
        s.innerText = "Los correos no coinciden"; 
    }
    checkAll();
}
e1.addEventListener('input', validateEmailMatch);
e2.addEventListener('input', validateEmailMatch);

// --- Validación de Contraseña ---
p1.addEventListener('input', function() {
    const v = this.value;
    const info = document.getElementById('pwdStrength');
    const strongRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[!@#\$%\^&\*])(?=.{8,})/;
    if(v.length === 0) info.innerText = "";
    else if(strongRegex.test(v)) { info.className = "status-hint success"; info.innerText = "Segura"; }
    else { info.className = "status-hint error"; info.innerText = "Insegura"; }
    validateMatch();
});

function validateMatch() {
    const s = document.getElementById('matchStatus');
    if(p2.value.length === 0) s.innerText = "";
    else if(p1.value === p2.value && p1.value !== "") { s.className = "status-hint success"; s.innerText = "Coinciden"; }
    else { s.className = "status-hint error"; s.innerText = "No coinciden"; }
    checkAll();
}
p2.addEventListener('input', validateMatch);

// --- Verificación General ---
function checkAll() {
    const userOk = document.getElementById('userStatus').classList.contains('success');
    const emailOk = document.getElementById('emailStatus').classList.contains('success');
    const pwdOk = document.getElementById('pwdStrength').classList.contains('success');
    const matchOk = document.getElementById('matchStatus').classList.contains('success');
    
    // Habilitar solo si todos los "documentos" están en regla
    btn.disabled = !(userOk && emailOk && pwdOk && matchOk);
}

// --- Envío del Formulario ---
document.getElementById('registroForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const responseMsg = document.getElementById('responseMsg');
    responseMsg.style.color = "orange";
    responseMsg.innerText = "Procesando...";
    
    fetch('../backend/sisgep_registropaso1.php', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(res => res.json())
    .then(data => {
        responseMsg.style.color = (data.status === 'success') ? "#188038" : "#d93025";
        responseMsg.innerText = data.message;
        if(data.status === 'success') {
            this.reset();
            if(typeof grecaptcha !== 'undefined') grecaptcha.reset();
            document.querySelectorAll('.status-hint').forEach(el => el.innerText = "");
            btn.disabled = true;
        }
    })
    .catch(() => {
        responseMsg.style.color = "#d93025";
        responseMsg.innerText = "Error en el envío.";
    });
});
</script>
</body>
</html>