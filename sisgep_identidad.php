<?php
/**
 * SISGEP - Interfaz de Carga de Identidad Digital (Con Triangulación y Criterios Legales)
 * Ubicación: public_html/frontend/sisgep_identidad.php
 */

$public_path = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$path_protegido = dirname($public_path) . '/sisgepcore';

require_once $path_protegido . '/sisgep_conectarbd.php';

$id_cuenta = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Validación de acceso
$stmt = $pdo->prepare("SELECT perfil_tipo, estatus_verificado FROM cuentas_acceso WHERE id_cuenta = ?");
$stmt->execute([$id_cuenta]);
$usuario = $stmt->fetch();

if (!$usuario) { 
    header("Location: ../sisgep_login.php");
    exit; 
}

$perfil = $usuario['perfil_tipo'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISGEP - Verificación de Identidad Profesional</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f0f2f5; padding: 20px; font-family: 'Segoe UI', sans-serif; }
        .card-sisgep { background: white; max-width: 700px; margin: 20px auto; padding: 30px; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
        .step-box { padding: 25px; border: 2px dashed #cbd5e0; border-radius: 15px; margin-bottom: 20px; background: #f8fafc; transition: all 0.3s ease; }
        .d-none { display: none !important; }
        .confirm-box { background: #fff; border: 2px solid #198754; border-radius: 15px; padding: 25px; text-align: left; }
        .loader-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255,255,255,0.9); display: flex; flex-direction: column; justify-content: center; align-items: center; z-index: 9999; }
        .form-label { color: #4a5568; margin-bottom: 0.2rem; }
    </style>
</head>
<body>

<div class="container">
    <div class="card-sisgep">
        <div class="text-center">
            <h2 class="fw-bold text-primary">Identidad Digital SISGEP</h2>
            <p class="text-muted small">ID Cuenta: <?php echo $id_cuenta; ?> | Perfil: <span class="badge bg-secondary"><?php echo strtoupper($perfil); ?></span></p>
            <hr>
        </div>

        <div id="flujo-carga">
            <div id="box-cedula_frontal" class="step-box">
                <h4 class="fw-bold">1. Documento de Identidad</h4>
                <p class="small text-muted">Suba su cédula o DNI para extraer sus datos filiatorios.</p>
                <input type="file" id="file-cedula_frontal" class="form-control mb-3" accept="image/*">
                <button class="btn btn-primary w-100 fw-bold" onclick="procesarImagen('cedula_frontal')">Validar con IA</button>
            </div>

            <?php if ($perfil === 'abogado'): ?>
                <div id="box-carnetcolegio" class="step-box d-none">
                    <h4 class="fw-bold">2. Carnet del Colegio de Abogados</h4>
                    <p class="small text-muted">Extrayendo número de matrícula gremial.</p>
                    <input type="file" id="file-carnetcolegio" class="form-control mb-3" accept="image/*">
                    <button class="btn btn-primary w-100 fw-bold" onclick="procesarImagen('carnetcolegio')">Procesar Matrícula</button>
                </div>

                <div id="box-carnetipsa" class="step-box d-none">
                    <h4 class="fw-bold">3. Carnet del Inpreabogado (IPSA)</h4>
                    <p class="small text-muted">Último paso de validación gremial.</p>
                    <input type="file" id="file-carnetipsa" class="form-control mb-3" accept="image/*">
                    <button class="btn btn-primary w-100 fw-bold" onclick="procesarImagen('carnetipsa')">Procesar IPSA</button>
                </div>
            <?php endif; ?>
        </div>

        <div id="box-confirmacion" class="confirm-box d-none">
            <h4 class="fw-bold text-center border-bottom pb-2 mb-3 text-success">Validación de Datos Detectados</h4>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Primer Nombre</label>
                    <input type="text" id="val-p_nombre" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Segundo Nombre</label>
                    <input type="text" id="val-s_nombre" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Primer Apellido</label>
                    <input type="text" id="val-p_apellido" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Segundo Apellido</label>
                    <input type="text" id="val-s_apellido" class="form-control">
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-bold">Tipo Doc</label>
                    <select id="val-tipo_doc" class="form-select">
                        <option value="V">V (Venezolano)</option>
                        <option value="E">E (Extranjero)</option>
                        <option value="P">P (Pasaporte)</option>
                        <option value="DNI">DNI (Otro)</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-bold">Número de Identidad</label>
                    <input type="text" id="val-cedula" class="form-control text-primary fw-bold">
                </div>

                <?php if ($perfil === 'abogado'): ?>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">N°. Colegio de Abogados</label>
                    <input type="text" id="val-colegio" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">N°. Inpreabogado / IPSA</label>
                    <input type="text" id="val-ipsa" class="form-control">
                </div>
                <?php endif; ?>
            </div>

            <div class="alert alert-info mt-3 small py-2">
                <i class="bi bi-info-circle"></i> Verifique que los datos coincidan exactamente con sus documentos antes del cifrado.
            </div>
            
            <button class="btn btn-success btn-lg w-100 fw-bold shadow mt-2" onclick="guardarConfirmacion()">
                CIFRAR Y GUARDAR EN BASE DE DATOS
            </button>
        </div>
    </div>
</div>

<div id="loading" class="loader-overlay d-none">
    <div class="spinner-border text-primary" role="status"></div>
    <p class="mt-3 fw-bold" id="loading-text">Conectando con Google Vision AI...</p>
</div>

<script>
    const idCuenta = <?php echo $id_cuenta; ?>;
    const perfil = "<?php echo $perfil; ?>";
    
    // Pool de datos para la triangulación criminalística
    let pool_datos = { 
        p_nombre: '',
        s_nombre: '',
        p_apellido: '',
        s_apellido: '',
        tipo_doc: 'V',
        cedula: '', 
        colegio: '', 
        ipsa: '' 
    };

    async function procesarImagen(tipo) {
        const fileInput = document.getElementById('file-' + tipo);
        if (fileInput.files.length === 0) return alert("Por favor, seleccione la imagen del documento.");

        document.getElementById('loading').classList.remove('d-none');
        document.getElementById('loading-text').innerText = "Analizando documento...";

        const formData = new FormData();
        formData.append('documento', fileInput.files[0]);
        formData.append('id_cuenta', idCuenta);
        formData.append('tipo_doc', tipo);

        try {
            const response = await fetch('../backend/sisgep_ocr_identidad.php', { method: 'POST', body: formData });
            const result = await response.json();
            document.getElementById('loading').classList.add('d-none');

            if (result.status === 'success') {
                const data = result.extracted;
                
                if(tipo === 'cedula_frontal') {
                    // Sincronización con las llaves del backend criminalístico
                    pool_datos.cedula = data.cedula; 
                    pool_datos.p_nombre = data.p_nombre;
                    pool_datos.s_nombre = data.s_nombre;
                    pool_datos.p_apellido = data.p_apellido;
                    pool_datos.s_apellido = data.s_apellido;
                    pool_datos.tipo_doc = data.tipo || 'V';
                } else if(tipo === 'carnetcolegio') {
                    pool_datos.colegio = data.num_colegio;
                } else if(tipo === 'carnetipsa') {
                    pool_datos.ipsa = data.inpreabogado;
                }
                
                avanzarPaso(tipo);
            } else {
                alert("Error de Procesamiento: " + result.message);
            }
        } catch (e) {
            document.getElementById('loading').classList.add('d-none');
            alert("Error crítico de comunicación con el motor OCR.");
        }
    }

    function avanzarPaso(paso) {
        document.getElementById('box-' + paso).classList.add('d-none');
        
        let siguiente = '';
        if(paso === 'cedula_frontal') {
            siguiente = (perfil === 'abogado') ? 'carnetcolegio' : 'confirmacion';
        } else if(paso === 'carnetcolegio') {
            siguiente = 'carnetipsa';
        } else {
            siguiente = 'confirmacion';
        }

        if(siguiente === 'confirmacion') {
            mostrarConfirmacion();
        } else {
            document.getElementById('box-' + siguiente).classList.remove('d-none');
        }
    }

    function mostrarConfirmacion() {
        document.getElementById('flujo-carga').classList.add('d-none');
        document.getElementById('box-confirmacion').classList.remove('d-none');
        
        // Mapeo directo de pool a los inputs (Textbox)
        document.getElementById('val-cedula').value = pool_datos.cedula;
        document.getElementById('val-tipo_doc').value = pool_datos.tipo_doc;
        document.getElementById('val-p_nombre').value = pool_datos.p_nombre;
        document.getElementById('val-s_nombre').value = pool_datos.s_nombre;
        document.getElementById('val-p_apellido').value = pool_datos.p_apellido;
        document.getElementById('val-s_apellido').value = pool_datos.s_apellido;

        if(perfil === 'abogado'){
            document.getElementById('val-colegio').value = pool_datos.colegio || '';
            document.getElementById('val-ipsa').value = pool_datos.ipsa || '';
        }
    }

    async function guardarConfirmacion() {
        document.getElementById('loading-text').innerText = "Cifrando datos con AES-256-GCM...";
        document.getElementById('loading').classList.remove('d-none');

        const formData = new FormData();
        formData.append('id_cuenta', idCuenta);
        formData.append('p_nombre', document.getElementById('val-p_nombre').value);
        formData.append('s_nombre', document.getElementById('val-s_nombre').value);
        formData.append('p_apellido', document.getElementById('val-p_apellido').value);
        formData.append('s_apellido', document.getElementById('val-s_apellido').value);
        formData.append('tipo_doc', document.getElementById('val-tipo_doc').value);
        formData.append('cedula', document.getElementById('val-cedula').value);
        
        if(perfil === 'abogado'){
            formData.append('num_colegio', document.getElementById('val-colegio').value);
            formData.append('inpreabogado', document.getElementById('val-ipsa').value);
        }

        try {
            const resp = await fetch('../backend/sisgep_confirmar_datos.php', { method: 'POST', body: formData });
            const res = await resp.json();
            
            if (res.status === 'success') {
                window.location.href = 'sisgep_biometria.php?id=' + idCuenta;
            } else {
                document.getElementById('loading').classList.add('d-none');
                alert("Error al guardar: " + res.message);
            }
        } catch (e) {
            document.getElementById('loading').classList.add('d-none');
            alert("Error de conexión al intentar cifrar los datos.");
        }
    }
</script>
</body>
</html>