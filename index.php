<?php
// index.php — UI Bootstrap oscuro + consola + progreso
// Cambios: delay en select (1000/2000/5000), textbox de usuario/contraseña,
// y botón para guardar el log de la consola en un .txt (guardarConsola).
date_default_timezone_set('America/Guatemala');
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Envío Masivo WiFi (Activate/Deactivate) — Prepaid</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary-color: #4e73df;
      --success-color: #1cc88a;
      --warning-color: #f6c23e;
      --danger-color: #e74a3b;
      --body-bg: #212529;
      --card-bg: #2c3034;
      --text-color: #f8f9fa;
      --border-color: #495057;
      --console-bg: #1a1a1a;
      --input-bg: #343a40;
      --progress-bg: #343a40;
    }
    [data-bs-theme="light"] {
      --body-bg: #f8f9fa;
      --card-bg: #ffffff;
      --text-color: #212529;
      --border-color: #dee2e6;
      --console-bg: #f1f1f1;
      --input-bg: #ffffff;
      --progress-bg: #e9ecef;
    }
    body { background-color: var(--body-bg); color: var(--text-color); transition: background-color .3s ease, color .3s ease; }
    .card { background-color: var(--card-bg); border-color: var(--border-color); }
    .card-header { border-bottom-color: var(--border-color); }
    .form-control, .form-select { background-color: var(--input-bg); color: var(--text-color); border-color: var(--border-color); }
    .form-control:focus, .form-select:focus {
      background-color: var(--input-bg); color: var(--text-color); border-color: var(--primary-color);
      box-shadow: 0 0 0 .25rem rgba(78, 115, 223, .25);
    }
    #console-output {
      background-color: var(--console-bg); color: var(--text-color); border: 1px solid var(--border-color);
      height: 220px; overflow-y: auto; padding: 10px; border-radius: 4px; font-family: monospace; font-size: 14px; white-space: pre-wrap;
    }
    .console-message { padding: 3px 0; border-bottom: 1px solid rgba(255,255,255,.1); }
    .console-error { color: #ff6b6b; } .console-warning { color: #ffd43b; } .console-success { color: #51cf66; } .console-info { color: #339af0; }
    #progress-container { background-color: var(--progress-bg); border: 1px solid var(--border-color); height: 30px; border-radius: 4px; overflow: hidden; margin-bottom: 10px; }
    #progress-bar { height: 100%; background-color: var(--primary-color); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; transition: width .5s ease; }
    .theme-toggle {
      position: fixed; bottom: 20px; right: 20px; width: 50px; height: 50px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center; background-color: var(--primary-color); color: white;
      border: none; cursor: pointer; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,.2); transition: all .3s ease;
    }
    .theme-toggle:hover { transform: scale(1.1); box-shadow: 0 4px 15px rgba(0,0,0,.3); }
    #estimated-time-value { font-weight: bold; margin-left: 5px; }
    .estimated-time { margin-bottom: 15px; font-size: 14px; }
    .btn-action { min-width: 90px; }
    .small-hint { font-size: .85rem; opacity: .85; }
  </style>
</head>
<body>
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <div class="card shadow-lg mb-5">
          <div class="card-header bg-primary text-white py-3 d-flex align-items-center justify-content-between">
            <h3 class="mb-0">
              <i class="fas fa-wifi me-2"></i>Envío Masivo WiFi — Prepaid (Activate / Deactivate)
            </h3>
            <span id="status-display" class="badge bg-secondary">Inactivo</span>
          </div>
          <div class="card-body p-4">
            <form id="formulario" action="procesar.php" method="POST" enctype="multipart/form-data" target="iframe_oculto">
              <div class="row g-3">
                <!-- ENDPOINT -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">1. Seleccione el Endpoint SOAP:</label>
                  <select name="endpoint_select" id="endpoint_select" class="form-select" onchange="toggleCustomEndpoint()">
                    <option value="">Seleccione un endpoint</option>
                    <option value="http://172.20.190.94:8080/CAI3G1.2/services/CAI3G1.2/async">EDA GT Balanceador(172.20.190.94)</option>
                    </select>
                  <input type="text" name="endpoint" id="endpoint_custom" class="form-control mt-2" style="display:none;" placeholder="Ingrese endpoint personalizado...">
                  <div class="small-hint text-info mt-1">
                    Ejemplo: <code>http://host:puerto/CAI3G1.2/services/CAI3G1.2/async</code>
                  </div>
                </div>

                <!-- USUARIO / CONTRASEÑA EN TEXTBOX -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">2. Credenciales SOAP</label>
                  <div class="row g-2">
                    <div class="col-6">
                      <input type="text" class="form-control" name="usuario" id="usuario" placeholder="Usuario (p.ej. EmaCmdGT)" required>
                    </div>
                    <div class="col-6">
                      <input type="password" class="form-control" name="contrasena" id="contrasena" placeholder="Contraseña" required>
                    </div>
                  </div>
                  <small class="text-muted">Se enviarán en el header SOAP como UsernameToken.</small>
                </div>

                <!-- PAÍS -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">3. País destino</label>
                  <select id="pais_select" class="form-select" required>
                    <option value="">Seleccione país</option>
                    <option value="Guatemala">Guatemala</option>
                  </select>
                </div>

                <!-- ARCHIVO -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">4. Seleccione un Archivo (.csv,.txt):</label>
                  <input type="file" name="archivo" class="form-control" required accept=".csv,.txt">
                  <small class="text-warning form-label fw-bold">
                    Formato requerido: <code>MSISDN,IMSI</code> (una pareja por línea). Ej.: <code>50247653962,704012088959232</code>
                  </small>
                </div>

                <!-- CASOS DE USO -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">5. Casos de uso a enviar</label>
                  <select name="modo" id="modo" class="form-select" required>
                    <option value="solo_activate">WIFIACTIVATE</option>
                    <option value="solo_deactivate">WIFIDEACTIVATE</option>
                  </select>
                  <small class="text-info d-block mt-1">
                    <strong>MessageID</strong> y <strong>Context</strong> = <code>MSISDN + IMSI</code> (concatenados, sin separadores)
                  </small>
                </div>

                <!-- PARÁMETROS -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">6. Parámetros</label>
                  <div class="row g-2">
                    <div class="col-6">
                      <div class="input-group">
                        <span class="input-group-text">Delay</span>
                        <select class="form-select" name="delay" id="delay" onchange="actualizarDelay(this.value)">
                          <option value="1000">1,000 ms</option>
                          <option value="2000">2,000 ms</option>
                          <option value="5000">5,000 ms</option>
                        </select>
                      </div>
                      <small class="text-muted">Afecta estimación y backend.</small>
                    </div>
                    <div class="col-6">
                      <div class="input-group">
                        <span class="input-group-text">Hilos</span>
                        <select class="form-select" name="threads">
                          <option value="1" selected>1</option>
                          <option value="2">2</option>
                          <option value="3">3</option>
                          <option value="4">4</option>
                        </select>
                      </div>
                      <small class="text-muted">Solo para estimación visual.</small>
                    </div>
                  </div>
                </div>

              </div>

              <div class="mt-4 text-center">
                <button type="button" onclick="iniciarEnvio()" id="main-start-btn" class="btn btn-success btn-lg">
                  <i class="fas fa-play-circle me-2"></i>Iniciar Envío Masivo
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- PROGRESO -->
        <div class="card shadow mb-4" id="progress-card" style="display: none;">
          <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Progreso del Envío</h6>
            <div>
              <button type="button" onclick="pausarEnvio()" id="pause-btn" class="btn btn-warning btn-sm me-2 btn-action">
                <i class="fas fa-pause me-1"></i>Pausar
              </button>
              <button type="button" onclick="reanudarEnvio()" id="resume-btn" class="btn btn-success btn-sm me-2 btn-action" style="display:none;">
                <i class="fas fa-play me-1"></i>Reanudar
              </button>
              <button type="button" onclick="confirmarDetener()" class="btn btn-danger btn-sm btn-action">
                <i class="fas fa-stop me-1"></i>Detener
              </button>
            </div>
          </div>
          <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
              <span id="progress-text">0% completado</span>
              <span id="counters">0/0 registros</span>
            </div>
            <div id="progress-container" class="mb-3">
              <div id="progress-bar"></div>
            </div>
            <div id="estimated-completion" class="estimated-time">
              <span id="estimated-time-label">Finalización estimada:</span>
              <span id="estimated-time-value" class="fw-bold">--/--/---- --:--:--</span>
            </div>
            <div id="console-output"></div>
            <div class="mt-3 text-center">
              <button type="button" onclick="descargarLog()" id="download-btn" class="btn btn-primary" style="display:none;">
                <i class="fas fa-download me-1"></i>Descargar Log Completo (servidor)
              </button>
              <!-- NUEVO: Guardar consola a .txt (cliente) -->
              <button type="button" onclick="guardarConsola()" id="save-console-btn" class="btn btn-outline-light ms-2">
                <i class="fas fa-file-arrow-down me-1"></i>Guardar Consola (.txt)
              </button>
            </div>
          </div>
        </div>

        <iframe name="iframe_oculto" id="iframe_oculto" style="display:none;"></iframe>
      </div>
    </div>
  </div>

  <button class="theme-toggle" onclick="toggleTheme()" data-bs-toggle="tooltip" data-bs-placement="right" title="Cambiar tema">
    <i class="fas fa-moon"></i>
  </button>

  <div class="toast-container position-fixed top-0 end-0 p-3"></div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    // ======= Variables globales =======
    let estadoEnvio = 'inactivo';
    let logFileName = '';
    let totalRegistros = 0;
    let delayMs = 1000; // default 1000 ms (coincide con la primera opción del select)
    let intervaloEstimado;
    let estadoIntervalo;
    let progreso = 0;

    // ======= Tema =======
    function toggleTheme() {
      const html = document.documentElement;
      const themeIcon = document.querySelector('.theme-toggle i');
      if (html.getAttribute('data-bs-theme') === 'dark') {
        html.setAttribute('data-bs-theme', 'light');
        themeIcon.classList.replace('fa-moon', 'fa-sun');
        localStorage.setItem('theme', 'light');
      } else {
        html.setAttribute('data-bs-theme', 'dark');
        themeIcon.classList.replace('fa-sun', 'fa-moon');
        localStorage.setItem('theme', 'dark');
      }
    }

    // ======= Toast =======
    function showToast(message, type = 'info', duration = 5000) {
      const toastContainer = document.querySelector('.toast-container');
      const toastId = 'toast-' + Date.now();
      const toastEl = document.createElement('div');
      toastEl.id = toastId;
      toastEl.className = `toast bg-${type === 'info' ? 'primary' : type} text-white`;
      toastEl.setAttribute('role', 'alert');
      toastEl.setAttribute('aria-live', 'assertive');
      toastEl.setAttribute('aria-atomic', 'true');
      toastEl.innerHTML = `
        <div class="toast-header">
          <strong class="me-auto">Notificación</strong>
          <small>Ahora</small>
          <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body">${message}</div>
      `;
      toastContainer.appendChild(toastEl);
      const bsToast = new bootstrap.Toast(toastEl);
      bsToast.show();
      setTimeout(() => bsToast.hide(), duration);
      toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    }

    // ======= Consola =======
    function actualizarConsola(mensaje) {
      const consoleOutput = document.getElementById('console-output');
      const messageEl = document.createElement('div');
      messageEl.textContent = mensaje;
      if (mensaje.includes('❌') || mensaje.includes('Error')) {
        messageEl.className = 'console-message console-error';
      } else if (mensaje.includes('⚠️') || mensaje.includes('Saltado')) {
        messageEl.className = 'console-message console-warning';
      } else if (mensaje.includes('✅') || mensaje.includes('OK')) {
        messageEl.className = 'console-message console-success';
      } else {
        messageEl.className = 'console-message console-info';
      }
      consoleOutput.appendChild(messageEl);
      consoleOutput.scrollTop = consoleOutput.scrollHeight;
    }

    // ======= Guardar consola a TXT (cliente) =======
    function guardarConsola() {
      const consoleOutput = document.getElementById('console-output');
      const items = consoleOutput.querySelectorAll('.console-message, div'); // fallback si no tiene clase
      const lines = [];
      for (var i = 0; i < items.length; i++) {
        const t = (items[i].textContent || '').trim();
        if (t) lines.push(t);
      }
      if (lines.length === 0) {
        showToast('No hay mensajes en la consola para guardar.', 'warning');
        return;
      }
      const text = lines.join('\n');
      const blob = new Blob([text], { type: 'text/plain' });
      const url = URL.createObjectURL(blob);
      const ts = new Date().toISOString().replace(/[:.]/g, '-');
      const a = document.createElement('a');
      a.href = url;
      a.download = 'consola_' + ts + '.txt';
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    }

    // ======= Progreso =======
    function actualizarBarraEnvio(nuevoProgreso) {
      progreso = nuevoProgreso;
      document.getElementById("progress-bar").style.width = progreso + "%";
      document.getElementById("progress-bar").textContent = progreso + "%";
      document.getElementById("progress-text").textContent = progreso + "% completado";
      calcularTiempoFinalizacion();
    }

    function actualizarContadores(enviados, total) {
      document.getElementById('counters').textContent = enviados + '/' + total + ' registros';
      totalRegistros = total;
      calcularTiempoFinalizacion();
    }

    function actualizarLogFileName(nombreArchivo) {
      logFileName = nombreArchivo;
      document.getElementById('download-btn').style.display = 'inline-block';
    }

    function actualizarTotalRegistros(total) {
      totalRegistros = total;
      calcularTiempoFinalizacion();
    }

    function finalizarBarra() {
      actualizarBarraEnvio(100);
      showToast('Proceso completado', 'success');
      clearInterval(intervaloEstimado);
      clearInterval(estadoIntervalo);
      estadoEnvio = 'inactivo';
      actualizarEstadoUI();
      document.getElementById('download-btn').style.display = 'inline-block';
    }

    // ======= Estimación =======
    function calcularTiempoFinalizacion() {
      if (!totalRegistros || totalRegistros <= 0 || progreso >= 100) {
        document.getElementById("estimated-time-value").textContent = "Calculando…";
        return;
      }
      const threadsSel = document.querySelector('select[name="threads"]');
      const threads = threadsSel ? parseInt(threadsSel.value) || 1 : 1;
      const modoSel = document.getElementById('modo');
      const peticionesPorRegistro = (modoSel && modoSel.value === 'doble') ? 2 : 1;
      const peticionesTotales = totalRegistros * peticionesPorRegistro;
      const peticionesCompletadas = (progreso / 100) * peticionesTotales;
      const peticionesRestantes = Math.max(0, peticionesTotales - peticionesCompletadas);
      const tiempoEstimadoMs = (peticionesRestantes * delayMs) / Math.max(1, threads);

      if (tiempoEstimadoMs <= 0) {
        document.getElementById("estimated-time-value").textContent = "Completado";
      } else if (tiempoEstimadoMs < 60000) {
        const segundos = Math.ceil(tiempoEstimadoMs / 1000);
        document.getElementById("estimated-time-value").textContent = `Menos de ${segundos} segundos`;
      } else {
        const fechaFinalizacion = new Date(Date.now() + tiempoEstimadoMs);
        document.getElementById("estimated-time-value").textContent = fechaFinalizacion.toLocaleString();
      }
    }

    function actualizarDelay(valor) {
      delayMs = parseInt(valor) || 1000;
      calcularTiempoFinalizacion();
    }

    // ======= Estado/UI =======
    function actualizarEstadoUI() {
      const statusDisplay = document.getElementById('status-display');
      const pauseBtn = document.getElementById('pause-btn');
      const resumeBtn = document.getElementById('resume-btn');
      const mainStartBtn = document.getElementById('main-start-btn');
      switch (estadoEnvio) {
        case 'activo':
          statusDisplay.className = 'badge bg-primary'; statusDisplay.textContent = 'Activo';
          pauseBtn.style.display = 'inline-block'; resumeBtn.style.display = 'none';
          mainStartBtn.disabled = true; mainStartBtn.innerHTML = '<i class="fas fa-sync-alt fa-spin me-2"></i>Enviando...';
          break;
        case 'pausado':
          statusDisplay.className = 'badge bg-warning text-dark'; statusDisplay.textContent = 'Pausado';
          pauseBtn.style.display = 'none'; resumeBtn.style.display = 'inline-block';
          mainStartBtn.disabled = true; mainStartBtn.innerHTML = '<i class="fas fa-pause me-2"></i>Envio Pausado';
          break;
        default:
          statusDisplay.className = 'badge bg-secondary'; statusDisplay.textContent = 'Inactivo';
          pauseBtn.style.display = 'none'; resumeBtn.style.display = 'none';
          mainStartBtn.disabled = false; mainStartBtn.innerHTML = '<i class="fas fa-play-circle me-2"></i>Iniciar Envío Masivo';
      }
    }

    // ======= Controles backend =======
    function pausarEnvio() {
      fetch('control.php?accion=pausar').then(r => r.text()).then(msg => {
        showToast(msg, 'warning'); estadoEnvio = 'pausado'; actualizarEstadoUI();
      }).catch(err => showToast('Error al pausar: ' + err, 'error'));
    }
    function reanudarEnvio() {
      fetch('reanudar.php').then(r => r.text()).then(msg => {
        showToast(msg, 'success'); estadoEnvio = 'activo'; actualizarEstadoUI();
      }).catch(err => showToast('Error al reanudar: ' + err, 'error'));
    }
    function confirmarDetener() {
      const confirmToast = document.createElement('div');
      confirmToast.className = 'toast bg-dark text-white'; confirmToast.setAttribute('role','alert');
      confirmToast.setAttribute('aria-live','assertive'); confirmToast.setAttribute('aria-atomic','true');
      confirmToast.innerHTML = `
        <div class="toast-body">
          <p>¿Está seguro de detener el envío actual?</p>
          <div class="mt-2 pt-2 border-top d-flex justify-content-end">
            <button type="button" class="btn btn-sm btn-outline-light me-2" data-bs-dismiss="toast">Cancelar</button>
            <button type="button" class="btn btn-sm btn-danger" id="confirm-stop">Detener</button>
          </div>
        </div>`;
      document.querySelector('.toast-container').appendChild(confirmToast);
      const bsToast = new bootstrap.Toast(confirmToast); bsToast.show();
      confirmToast.addEventListener('hidden.bs.toast', () => confirmToast.remove());
      document.addEventListener('click', function handler(e){
        if (e.target && e.target.id === 'confirm-stop') {
          bsToast.hide();
          fetch('control.php?accion=detener').then(r => r.text()).then(msg => {
            showToast(msg, 'error'); estadoEnvio = 'inactivo'; actualizarEstadoUI();
            clearInterval(intervaloEstimado); clearInterval(estadoIntervalo);
            document.getElementById('iframe_oculto').src = 'about:blank';
          }).catch(err => showToast('Error al detener: ' + err, 'error'));
          document.removeEventListener('click', handler);
        }
      });
    }
    function verificarEstado() {
      fetch('estado.php').then(r => r.text()).then(estado => {
        if (estado === 'detenido') {
          estadoEnvio = 'inactivo'; actualizarEstadoUI();
          clearInterval(intervaloEstimado); clearInterval(estadoIntervalo);
        }
      }).catch(err => console.error('Error al verificar estado:', err));
    }

    // ======= Inicio de envío =======
    function iniciarEnvio() {
      const archivoInput = document.querySelector('input[name="archivo"]');
      const formulario = document.getElementById('formulario');

      const usuarioOK  = (document.getElementById('usuario').value || '').trim() !== '';
      const passOK     = (document.getElementById('contrasena').value || '').trim() !== '';
      const endpointOK = document.getElementById('endpoint_select').value !== '' ||
                         (document.getElementById('endpoint_custom').value || '').trim() !== '';
      const paisOK     = document.getElementById('pais_select').value !== '';

      if (!usuarioOK || !passOK || !endpointOK || !paisOK) {
        showToast("Debe ingresar usuario y contraseña, seleccionar un endpoint y un país antes de iniciar", "error");
        return;
      }
      if (!archivoInput.files || archivoInput.files.length === 0) {
        showToast("Debe seleccionar un archivo para procesar", "error");
        return;
      }

      fetch('control.php?accion=limpiar').then(r => r.text()).then(_ => {
        document.getElementById('progress-card').style.display = 'block';
        document.getElementById('progress-bar').style.width = '0%';
        document.getElementById('progress-text').textContent = '0% completado';
        document.getElementById('counters').textContent = '0/0 registros';
        document.getElementById('console-output').innerHTML = '';
        document.getElementById('download-btn').style.display = 'none';

        formulario.submit();
        estadoEnvio = 'activo'; actualizarEstadoUI();

        estadoIntervalo = setInterval(verificarEstado, 2000);
        intervaloEstimado = setInterval(calcularTiempoFinalizacion, 1000);
      }).catch(err => showToast('Error al limpiar estados: ' + err, 'error'));
    }

    // ======= Descargar log del servidor =======
    function descargarLog() {
      if (logFileName) {
        const link = document.createElement('a');
        link.href = logFileName; link.download = logFileName.split('/').pop();
        document.body.appendChild(link); link.click(); document.body.removeChild(link);
      } else { showToast('No hay archivo de log disponible', 'warning'); }
    }

    // ======= Toggle endpoint personalizado =======
    function toggleCustomEndpoint() {
      const sel = document.getElementById("endpoint_select");
      const custom = document.getElementById("endpoint_custom");
      if (sel.value === "otro") { custom.style.display = "block"; custom.required = true; custom.value = ""; }
      else { custom.style.display = "none"; custom.required = false; custom.value = sel.value; }
    }

    // ======= Inicialización =======
    document.addEventListener('DOMContentLoaded', function() {
      const savedTheme = localStorage.getItem('theme') || 'dark';
      const html = document.documentElement;
      const themeIcon = document.querySelector('.theme-toggle i');
      html.setAttribute('data-bs-theme', savedTheme);
      themeIcon.classList.toggle('fa-sun', savedTheme === 'light');
      themeIcon.classList.toggle('fa-moon', savedTheme !== 'light');
      new bootstrap.Tooltip(document.querySelector('[data-bs-toggle="tooltip"]'));
      toggleCustomEndpoint();
      document.getElementById('progress-bar').style.width = '0%';

      const delaySelect = document.getElementById('delay');
      delayMs = parseInt(delaySelect.value, 10) || 1000;
    });

    // Exponer funciones al iframe
    window.actualizarConsola = actualizarConsola;
    window.actualizarBarraEnvio = actualizarBarraEnvio;
    window.actualizarContadores = actualizarContadores;
    window.finalizarBarra = finalizarBarra;
    window.actualizarTotalRegistros = actualizarTotalRegistros;
    window.actualizarLogFileName = actualizarLogFileName;
    window.toggleTheme = toggleTheme;
  </script>
</body>
</html>
