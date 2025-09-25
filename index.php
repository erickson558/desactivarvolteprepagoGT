<?php
// index.php – Look & Feel estilo “Bloqueo Prepago GT”, con Usecase WiFi y endpoint seleccionable.
// Compatible PHP 5.4.x

if (!is_dir(__DIR__ . '/data')) { @mkdir(__DIR__ . '/data', 0777, true); }
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Envío Masivo de Activación Prepago GT VOLTE</title>

  <!-- UI libs -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

  <style>
    :root{
      --primary-color:#4e73df; --success-color:#1cc88a; --warning-color:#f6c23e; --danger-color:#e74a3b;
      --body-bg:#212529; --card-bg:#2c3034; --text-color:#f8f9fa; --border-color:#495057; --console-bg:#1a1a1a; --input-bg:#343a40; --progress-bg:#343a40;
    }
    [data-bs-theme="light"]{
      --body-bg:#f8f9fa; --card-bg:#ffffff; --text-color:#212529; --border-color:#dee2e6; --console-bg:#f1f1f1; --input-bg:#ffffff; --progress-bg:#e9ecef;
    }
    body{ background:var(--body-bg); color:var(--text-color); }
    .card{ background:var(--card-bg); border-color:var(--border-color); }
    .card-header{ border-bottom-color:var(--border-color); }
    .form-control,.form-select{ background:var(--input-bg); color:var(--text-color); border-color:var(--border-color); }
    .form-control:focus,.form-select:focus{ background:var(--input-bg); color:var(--text-color); border-color:var(--primary-color); box-shadow:0 0 0 .25rem rgba(78,115,223,.25); }
    #console-output{ background:var(--console-bg); color:var(--text-color); border:1px solid var(--border-color); height:200px; overflow-y:auto; padding:10px; border-radius:4px; font-family:Consolas,monospace; font-size:14px; white-space:pre-wrap; }
    #progress-container{ background:var(--progress-bg); border:1px solid var(--border-color); height:30px; border-radius:4px; overflow:hidden; }
    #progress-bar{ height:100%; background:linear-gradient(90deg, var(--primary-color), var(--success-color)); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:bold; transition:width .5s ease; }
    .theme-toggle{ position:fixed; bottom:20px; right:20px; width:50px; height:50px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:var(--primary-color); color:#fff; border:none; cursor:pointer; z-index:1000; box-shadow:0 2px 10px rgba(0,0,0,.2); }
    .theme-toggle:hover{ transform:scale(1.1); }
    .btn-action{ min-width:100px; }
    .form-hint{ font-size:.85rem; opacity:.85; }
  </style>
</head>
<body>
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <!-- Header estilo GT -->
        <div class="card shadow-lg mb-5">
          <div class="card-header bg-primary text-white py-3">
            <h3 class="mb-0"><i class="fas fa-satellite-dish me-2"></i>Envío Masivo de Activación Prepago GT VOLTE</h3>
          </div>

          <div class="card-body p-4">
            <form id="formulario" action="procesar.php" method="POST" enctype="multipart/form-data" target="iframe_oculto">
              <div class="row g-3">

                <!-- 1. Endpoint -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">1. Endpoint SOAP:</label>
                  <select name="endpoint" id="endpoint_select" class="form-select" required>
                    <option value="">Seleccione un endpoint</option>
                    <option value="http://172.20.190.94:8080/CAI3G1.2/services/CAI3G1.2/async">EDAGT - Guatemala</option>
                    <option value="otro">Otro (especificar abajo)</option>
                  </select>
                </div>
                <div class="col-md-6" id="endpoint_custom_wrap" style="display:none;">
                  <label class="form-label fw-bold">1.1 Endpoint personalizado:</label>
                  <input type="url" id="endpoint_custom" class="form-control" placeholder="http(s)://host:puerto/CAI3G1.2/services/CAI3G1.2/async">
                  <small class="form-hint">Se usará si eliges “Otro”.</small>
                </div>

                <!-- 2/3. Credenciales -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">2. Usuario SOAP:</label>
                  <input type="text" name="usuario" class="form-control" required placeholder="Ej: EmaCrmGT" value="EmaCrmGT">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-bold">3. Contraseña SOAP:</label>
                  <div class="input-group">
                    <input type="password" name="password" id="contrasena" class="form-control" required placeholder="Contraseña SOAP" value="EmaCrmGT@1">
                    <button class="btn btn-outline-secondary" type="button" id="togglePassword" title="Mostrar/Ocultar"><i class="fas fa-eye"></i></button>
                  </div>
                </div>

                <!-- 4. País -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">4. Seleccione el país:</label>
                  <select name="pais" id="pais_select" class="form-select">
                    <option value="Guatemala" selected>Guatemala</option>
                  </select>
                </div>

                <!-- 5. Archivo -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">5. Seleccione un Archivo (.csv,.txt):</label>
                  <input type="file" name="archivo" class="form-control" required accept=".csv,.txt">
                  <small class="text-warning fw-bold">Formato requerido: <code>msisdn,imsi</code> (sin encabezado). Ejemplo: <code>50254618207,704012052549215</code></small>
                </div>

                <!-- 6. Usecase -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">6. Usecase (WiFi) Click para seleccionar:</label>
                  <select name="usecase" id="usecase" class="form-select" required>
                    <option value="WIFIACTIVATE">WIFIACTIVATE (Activar WiFi)</option>
                    <option value="WIFIDEACTIVATE">WIFIDEACTIVATE (Desactivar WiFi)</option>
                  </select>
                </div>

                <!-- 7. Delay -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">Tiempo entre peticiones (ms):</label>
                  <select name="delay" id="delay_select" class="form-select">
                    <option value="1000" selected>1,000 ms</option>
                    </select>
                  <small class="form-hint">Retraso entre llamadas SOAP.</small>
                </div>

                <!-- 8. Hilos (placeholder) -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">Número de hilos (conexiones simultáneas):</label>
                  <select name="threads" class="form-select" disabled>
                    <option value="1" selected>1 hilo</option>
                  </select>
                  <small class="form-hint">Actual: envío secuencial</small>
                </div>

                <!-- 9. Estado -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">Estado actual:</label>
                  <div id="status-display" class="badge bg-secondary">Inactivo</div>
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

        <!-- Tarjeta de Progreso -->
        <div class="card shadow mb-4" id="progress-card" style="display:none;">
          <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold text-primary">Progreso del Envío</h6>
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
              <div id="progress-bar">0%</div>
            </div>
            <div class="mb-3">
              <span class="me-1">Finalización estimada:</span>
              <span id="estimated-time-value" class="fw-bold">--/--/---- --:--:--</span>
            </div>
            <div id="console-output"><em>El log en vivo se mostrará aquí (contenido del iframe)…</em></div>
          </div>
        </div>

        <iframe name="iframe_oculto" id="iframe_oculto" style="display:none;"></iframe>
      </div>
    </div>
  </div>

  <!-- Tema -->
  <button class="theme-toggle" onclick="toggleTheme()" title="Cambiar tema"><i class="fas fa-moon"></i></button>
  <div class="toast-container position-fixed top-0 end-0 p-3"></div>

  <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Tema
    function toggleTheme(){
      const html=document.documentElement, icon=document.querySelector('.theme-toggle i');
      if(html.getAttribute('data-bs-theme')==='dark'){ html.setAttribute('data-bs-theme','light'); icon.classList.replace('fa-moon','fa-sun'); localStorage.setItem('theme','light'); }
      else{ html.setAttribute('data-bs-theme','dark'); icon.classList.replace('fa-sun','fa-moon'); localStorage.setItem('theme','dark'); }
    }
    (function(){ const saved=localStorage.getItem('theme')||'dark'; document.documentElement.setAttribute('data-bs-theme',saved); const icon=document.querySelector('.theme-toggle i'); if(saved==='light'){ icon.classList.replace('fa-moon','fa-sun'); } })();

    // Mostrar/ocultar contraseña
    (function(){
      const btn=document.getElementById('togglePassword'), pwd=document.getElementById('contrasena');
      if(btn && pwd){ btn.addEventListener('click', function(){ const t=pwd.getAttribute('type')==='password'?'text':'password'; pwd.setAttribute('type',t); const i=this.querySelector('i'); if(t==='password'){ i.classList.replace('fa-eye-slash','fa-eye'); } else { i.classList.replace('fa-eye','fa-eye-slash'); } }); }
    })();

    // Endpoint "Otro"
    (function(){
      const sel=document.getElementById('endpoint_select');
      const wrap=document.getElementById('endpoint_custom_wrap');
      const custom=document.getElementById('endpoint_custom');
      function sync(){ if(sel.value==='otro'){ wrap.style.display='block'; custom.setAttribute('required','required'); } else { wrap.style.display='none'; custom.removeAttribute('required'); } }
      if(sel){ sel.addEventListener('change', sync); sync(); }
      document.getElementById('formulario').addEventListener('submit', function(e){
        if(sel.value==='otro'){
          if(!custom.value){ e.preventDefault(); alert('Indique el endpoint personalizado.'); return false; }
          sel.name='endpoint_select_only';
          var h=document.getElementById('endpoint_custom_final');
          if(!h){ h=document.createElement('input'); h.type='hidden'; h.name='endpoint'; h.id='endpoint_custom_final'; this.appendChild(h); }
          h.value=custom.value;
        } else {
          sel.name='endpoint';
          var h2=document.getElementById('endpoint_custom_final'); if(h2){ h2.parentNode.removeChild(h2); }
        }
      });
    })();

    // Toast helper
    function showToast(message, type='info', duration=3000){
      const c=document.querySelector('.toast-container');
      const el=document.createElement('div');
      const bg=(type==='success'?'bg-success':type==='error'?'bg-danger':type==='warning'?'bg-warning text-dark':'bg-primary');
      el.className='toast text-white '+bg; el.setAttribute('role','alert'); el.setAttribute('aria-live','assertive'); el.setAttribute('aria-atomic','true');
      el.innerHTML='<div class="toast-header"><strong class="me-auto">Notificación</strong><small>Ahora</small><button type="button" class="btn-close" data-bs-dismiss="toast"></button></div><div class="toast-body">'+message+'</div>';
      c.appendChild(el); const t=new bootstrap.Toast(el); t.show(); setTimeout(function(){ t.hide(); }, duration); el.addEventListener('hidden.bs.toast', function(){ el.remove(); });
    }

    // Estado/progreso
    let estadoEnvio='inactivo', pollTimer=null, etaTimer=null, totalRegistros=0;

    function actualizarBarraEnvio(pct){
      pct=Math.max(0,Math.min(100,parseInt(pct||0,10)));
      const bar=document.getElementById('progress-bar'); bar.style.width=pct+'%'; bar.textContent=pct+'%';
      document.getElementById('progress-text').textContent=pct+'% completado';
      calcularTiempoFinalizacion();
    }
    function actualizarContadores(proc,total){
      document.getElementById('counters').textContent=(proc||0)+'/'+(total||0)+' registros';
      totalRegistros=total||0; calcularTiempoFinalizacion();
    }
    function calcularTiempoFinalizacion(){
      if(!totalRegistros) return;
      const pct=parseInt(document.getElementById('progress-bar').style.width)||0;
      const enviados=Math.round(totalRegistros*(pct/100));
      const pendientes=Math.max(0,totalRegistros-enviados);
      const delay=parseInt(document.getElementById('delay_select').value,10)||1000;
      const ms=pendientes*delay;
      if(ms>0){ document.getElementById('estimated-time-value').textContent=new Date(Date.now()+ms).toLocaleString('es-ES'); }
    }

    function startPolling(){
      if(pollTimer) clearInterval(pollTimer);
      pollTimer=setInterval(function(){
        fetch('estado.php?_=' + Date.now()).then(r=>r.json()).then(function(d){
          const total=d&&d.total?d.total:0, proc=d&&d.procesados?d.procesados:0;
          const pct= total>0 ? Math.floor(proc*100/total) : (d && d.en_progreso ? 1 : 0);
          actualizarBarraEnvio(pct); actualizarContadores(proc,total);

          // Poner log del iframe en consola
          const ifr=document.getElementById('iframe_oculto'); const box=document.getElementById('console-output');
          try{ const doc=ifr.contentDocument||ifr.contentWindow.document; if(doc&&doc.body){ box.innerHTML=doc.body.innerHTML; box.scrollTop=box.scrollHeight; } }catch(_){}
          if(!d || d.en_progreso===false){ clearInterval(pollTimer); pollTimer=null; estadoEnvio='inactivo'; actualizarEstadoUI(); }
        }).catch(function(){});
      }, 1200);
    }

    // Acciones
    function iniciarEnvio(){
      const f=document.getElementById('formulario');
      if(!f.usuario.value.trim() || !f.password.value.trim()){ showToast('Ingresa usuario y contraseña','error'); return; }
      if(document.getElementById('endpoint_select').value===''){ showToast('Selecciona un endpoint','error'); return; }
      if(!f.archivo.files || f.archivo.files.length===0){ showToast('Selecciona un archivo','error'); return; }

      fetch('control.php?accion=limpiar').then(function(){
        document.getElementById('progress-card').style.display='block';
        document.getElementById('progress-bar').style.width='0%'; document.getElementById('progress-bar').textContent='0%';
        document.getElementById('progress-text').textContent='0% completado';
        document.getElementById('counters').textContent='0/0 registros';
        document.getElementById('console-output').innerHTML='';
        f.submit();
        estadoEnvio='activo'; actualizarEstadoUI(); startPolling();
        if(etaTimer) clearInterval(etaTimer); etaTimer=setInterval(calcularTiempoFinalizacion, 1000);
      });
    }
    function pausarEnvio(){ fetch('control.php?accion=pausar').then(r=>r.text()).then(msg=>{ showToast(msg||'Pausado','warning'); estadoEnvio='pausado'; actualizarEstadoUI(); }); }
    function reanudarEnvio(){ fetch('control.php?accion=reanudar').then(r=>r.text()).then(msg=>{ showToast(msg||'Reanudado','success'); estadoEnvio='activo'; actualizarEstadoUI(); }); }
    function confirmarDetener(){ if(confirm('¿Detener el envío actual?')) detenerEnvio(); }
    function detenerEnvio(){ fetch('control.php?accion=detener').then(r=>r.text()).then(msg=>{ showToast(msg||'Detenido','error'); estadoEnvio='inactivo'; actualizarEstadoUI(); if(pollTimer){clearInterval(pollTimer);} if(etaTimer){clearInterval(etaTimer);} document.getElementById('iframe_oculto').src='about:blank'; }); }

    function actualizarEstadoUI(){
      const status=document.getElementById('status-display');
      const pause=document.getElementById('pause-btn'), resume=document.getElementById('resume-btn'), start=document.getElementById('main-start-btn');
      if(estadoEnvio==='activo'){ status.className='badge bg-primary'; status.textContent='Activo'; pause.style.display='inline-block'; resume.style.display='none'; start.disabled=true; start.innerHTML='<i class="fas fa-sync-alt fa-spin me-2"></i>Enviando...'; }
      else if(estadoEnvio==='pausado'){ status.className='badge bg-warning text-dark'; status.textContent='Pausado'; pause.style.display='none'; resume.style.display='inline-block'; start.disabled=true; start.innerHTML='<i class="fas fa-pause me-2"></i>Pausado'; }
      else { status.className='badge bg-secondary'; status.textContent='Inactivo'; pause.style.display='none'; resume.style.display='none'; start.disabled=false; start.innerHTML='<i class="fas fa-play-circle me-2"></i>Iniciar Envío Masivo'; }
    }

    // Exponer funciones
    window.iniciarEnvio=iniciarEnvio; window.pausarEnvio=pausarEnvio; window.reanudarEnvio=reanudarEnvio; window.confirmarDetener=confirmarDetener;

  </script>
</body>
</html>
