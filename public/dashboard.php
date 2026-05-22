<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['mc_logged'])) {
    header('Location: ' . dirname($_SERVER['PHP_SELF']) . '/index.php');
    exit;
}
require_once __DIR__ . '/../app/config.php';

$opensslVer  = trim((string)shell_exec(OPENSSL_BIN . ' version 2>/dev/null'));
$uploadsOk   = is_writable(UPLOAD_DIR);
$user        = htmlspecialchars($_SESSION['mc_user'] ?? 'admin');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Magus Converter</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

  :root {
    --cyan:    #00E5FF;
    --cyan-dk: #00B8D4;
    --cyan-lt: rgba(0,229,255,.1);
    --cyan-gl: rgba(0,229,255,.06);
    --black:   #0a0a0f;
    --dark:    #111118;
    --card:    #16161f;
    --card2:   #1c1c28;
    --border:  rgba(0,229,255,.2);
    --text:    #e8f8ff;
    --muted:   rgba(232,248,255,.45);
    --success: #00E676;
    --error:   #FF5252;
    --warn:    #FFD740;
  }

  * { box-sizing:border-box; margin:0; padding:0; }
  body {
    font-family:'Inter',sans-serif;
    background:var(--black); color:var(--text);
    min-height:100vh;
  }

  /* Grid bg */
  body::before {
    content:''; position:fixed; inset:0;
    background-image:
      linear-gradient(rgba(0,229,255,.03) 1px, transparent 1px),
      linear-gradient(90deg, rgba(0,229,255,.03) 1px, transparent 1px);
    background-size:50px 50px;
    pointer-events:none; z-index:0;
  }

  /* ── NAVBAR ── */
  .navbar {
    position:sticky; top:0; z-index:100;
    background:rgba(10,10,15,.9);
    backdrop-filter:blur(12px);
    border-bottom:1px solid var(--border);
    padding:0 24px;
    height:60px;
    display:flex; align-items:center; justify-content:space-between;
  }
  .navbar-brand { display:flex; align-items:center; gap:14px; }
  .navbar-brand img { height:36px; filter:drop-shadow(0 0 8px rgba(0,229,255,.5)); }
  .navbar-brand .app-name {
    font-size:13px; font-weight:600; color:var(--cyan);
    letter-spacing:.08em; text-transform:uppercase;
  }
  .navbar-right { display:flex; align-items:center; gap:14px; }
  .user-badge {
    font-size:12px; color:var(--muted);
    background:var(--cyan-gl); border:1px solid var(--border);
    border-radius:20px; padding:4px 12px;
  }
  .user-badge span { color:var(--cyan); font-weight:600; }
  .btn-logout {
    font-size:12px; font-weight:600; color:var(--black);
    background:var(--cyan); border:none; border-radius:6px;
    padding:6px 14px; cursor:pointer;
    transition:background .15s, transform .1s;
    text-decoration:none;
  }
  .btn-logout:hover { background:var(--cyan-dk); }

  /* ── STATUS BAR ── */
  .status-bar {
    display:flex; gap:10px; flex-wrap:wrap;
    padding:10px 24px;
    border-bottom:1px solid rgba(0,229,255,.08);
    background:rgba(0,0,0,.2);
    position:relative; z-index:1;
  }
  .status-pill {
    font-size:11px; font-weight:600;
    padding:3px 10px; border-radius:20px;
    display:flex; align-items:center; gap:5px;
  }
  .status-pill.ok  { background:rgba(0,230,118,.1);  color:var(--success); border:1px solid rgba(0,230,118,.25); }
  .status-pill.err { background:rgba(255,82,82,.1);   color:var(--error);   border:1px solid rgba(255,82,82,.25); }
  .status-pill.info{ background:var(--cyan-gl);        color:var(--cyan);    border:1px solid var(--border); }

  /* ── MAIN ── */
  .main {
    position:relative; z-index:1;
    max-width:860px; margin:0 auto;
    padding:32px 24px 60px;
  }

  /* Page title */
  .page-header { margin-bottom:28px; }
  .page-title {
    font-size:26px; font-weight:800;
    background:linear-gradient(135deg, #fff 40%, var(--cyan));
    -webkit-background-clip:text; -webkit-text-fill-color:transparent;
    background-clip:text;
  }
  .page-sub { font-size:13px; color:var(--muted); margin-top:4px; }

  /* ── CARDS ── */
  .card {
    background:var(--card);
    border:1px solid var(--border);
    border-radius:14px;
    position:relative; overflow:hidden;
    box-shadow: 0 8px 32px rgba(0,0,0,.4);
  }
  .card::before {
    content:''; position:absolute;
    top:0; left:0; right:0; height:2px;
    background:linear-gradient(90deg, transparent, var(--cyan), transparent);
  }
  .card-header {
    padding:16px 24px;
    border-bottom:1px solid rgba(0,229,255,.1);
    display:flex; align-items:center; gap:10px;
  }
  .card-header-icon {
    width:32px; height:32px; border-radius:8px;
    background:var(--cyan-lt); border:1px solid var(--border);
    display:flex; align-items:center; justify-content:center;
    font-size:16px;
  }
  .card-header-title { font-size:14px; font-weight:700; color:var(--text); }
  .card-header-sub   { font-size:11px; color:var(--muted); }
  .card-body { padding:24px; }

  /* ── DROP ZONE ── */
  .drop-zone {
    border:2px dashed var(--border);
    border-radius:12px;
    padding:36px 24px;
    text-align:center;
    cursor:pointer;
    transition:border-color .2s, background .2s;
    background:var(--cyan-gl);
    position:relative;
  }
  .drop-zone:hover, .drop-zone.dragover {
    border-color:var(--cyan);
    background:rgba(0,229,255,.1);
  }
  .drop-icon { font-size:42px; margin-bottom:12px; line-height:1; }
  .drop-title { font-size:15px; font-weight:600; color:var(--text); }
  .drop-sub   { font-size:12px; color:var(--muted); margin-top:6px; }
  .file-selected-badge {
    display:inline-flex; align-items:center; gap:8px;
    background:rgba(0,230,118,.12); border:1px solid rgba(0,230,118,.3);
    border-radius:8px; padding:8px 16px;
    font-size:13px; font-weight:600; color:var(--success);
  }

  /* ── FORM ELEMENTS ── */
  .form-row   { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px; }
  .form-group { margin-bottom:18px; }
  .form-label {
    display:block; font-size:11px; font-weight:700;
    color:var(--muted); text-transform:uppercase;
    letter-spacing:.07em; margin-bottom:8px;
  }
  .form-control {
    width:100%;
    background:rgba(0,229,255,.04);
    border:1px solid var(--border);
    border-radius:8px; padding:11px 14px;
    font-size:13px; color:var(--text);
    font-family:'Inter',sans-serif;
    outline:none; transition:border-color .2s, box-shadow .2s;
  }
  .form-control::placeholder { color:var(--muted); }
  .form-control:focus {
    border-color:var(--cyan);
    box-shadow:0 0 0 3px rgba(0,229,255,.1);
  }
  .pass-wrap { position:relative; }
  .pass-wrap .form-control { padding-right:42px; }
  .btn-eye {
    position:absolute; right:10px; top:50%; transform:translateY(-50%);
    background:none; border:none; cursor:pointer;
    color:var(--muted); font-size:15px; padding:4px;
  }
  .btn-eye:hover { color:var(--cyan); }
  .form-hint { font-size:11px; color:var(--muted); margin-top:5px; }

  /* Tipo de salida */
  .output-options { display:flex; gap:8px; flex-wrap:wrap; }
  .opt-btn { display:none; }
  .opt-label {
    padding:8px 14px; border-radius:8px;
    border:1px solid var(--border); cursor:pointer;
    font-size:12px; font-weight:600; color:var(--muted);
    transition:all .15s; white-space:nowrap;
    background:var(--cyan-gl);
  }
  .opt-btn:checked + .opt-label {
    background:var(--cyan-lt);
    border-color:var(--cyan); color:var(--cyan);
    box-shadow:0 0 0 2px rgba(0,229,255,.15);
  }
  .opt-label:hover { border-color:var(--cyan); color:var(--text); }

  /* ── SUBMIT BUTTON ── */
  .btn-convert {
    width:100%; padding:15px;
    background:linear-gradient(135deg, var(--cyan), var(--cyan-dk));
    border:none; border-radius:10px;
    font-size:15px; font-weight:800;
    color:var(--black); cursor:pointer;
    transition:transform .15s, box-shadow .2s;
    box-shadow:0 4px 24px rgba(0,229,255,.3);
    letter-spacing:.02em;
    display:flex; align-items:center; justify-content:center; gap:10px;
    margin-top:4px;
  }
  .btn-convert:hover {
    transform:translateY(-2px);
    box-shadow:0 8px 32px rgba(0,229,255,.45);
  }
  .btn-convert:active { transform:scale(.98); }
  .btn-convert:disabled { opacity:.5; cursor:not-allowed; transform:none; }

  /* ── RESULTADO ── */
  .result-card { margin-top:24px; }

  .result-header {
    display:flex; align-items:center; justify-content:space-between;
    flex-wrap:wrap; gap:10px; margin-bottom:16px;
  }
  .result-title {
    font-size:15px; font-weight:700;
    display:flex; align-items:center; gap:8px;
  }
  .result-actions { display:flex; gap:8px; }

  .btn-action {
    padding:7px 14px; border-radius:7px;
    font-size:12px; font-weight:600; cursor:pointer;
    border:1px solid var(--border); transition:.15s;
    text-decoration:none; display:inline-flex; align-items:center; gap:5px;
  }
  .btn-action.outline {
    background:var(--cyan-gl); color:var(--cyan);
    border-color:var(--border);
  }
  .btn-action.outline:hover { border-color:var(--cyan); }
  .btn-action.solid {
    background:var(--cyan); color:var(--black);
    border-color:var(--cyan);
  }
  .btn-action.solid:hover { background:var(--cyan-dk); }

  .cert-info {
    background:rgba(0,229,255,.06); border:1px solid var(--border);
    border-radius:8px; padding:10px 14px;
    font-size:11.5px; font-family:monospace; color:var(--cyan);
    margin-bottom:12px; line-height:1.7;
  }
  .legacy-notice {
    background:rgba(255,215,64,.08); border:1px solid rgba(255,215,64,.25);
    border-radius:8px; padding:9px 14px;
    font-size:12px; color:var(--warn);
    margin-bottom:12px;
  }

  .pem-output {
    background:#0d0d14; border:1px solid var(--border);
    border-radius:10px; padding:16px;
    font-family:'Courier New',monospace; font-size:11.5px;
    color:#4dffd2; line-height:1.6;
    max-height:300px; overflow-y:auto;
    white-space:pre-wrap; word-break:break-all;
  }
  .pem-output::-webkit-scrollbar { width:5px; }
  .pem-output::-webkit-scrollbar-thumb {
    background:var(--border); border-radius:3px;
  }

  .error-box {
    background:rgba(255,82,82,.08); border:1px solid rgba(255,82,82,.25);
    border-radius:10px; padding:14px 16px;
  }
  .error-title { font-size:14px; font-weight:700; color:var(--error); margin-bottom:4px; }
  .error-msg   { font-size:13px; color:rgba(255,130,130,.8); }
  .error-advice{ font-size:12px; color:var(--muted); margin-top:8px; padding-top:8px;
                 border-top:1px solid rgba(255,82,82,.15); }

  /* ── SPINNER OVERLAY ── */
  .spinner-overlay {
    display:none; position:fixed; inset:0;
    background:rgba(10,10,15,.85); backdrop-filter:blur(4px);
    z-index:999; flex-direction:column;
    align-items:center; justify-content:center; gap:16px;
  }
  .spinner-overlay.active { display:flex; }
  .spinner {
    width:48px; height:48px; border-radius:50%;
    border:3px solid var(--border);
    border-top-color:var(--cyan);
    animation:spin .8s linear infinite;
  }
  @keyframes spin { to { transform:rotate(360deg); } }
  .spinner-text { font-size:14px; font-weight:600; color:var(--cyan); }
  .spinner-sub  { font-size:12px; color:var(--muted); }

  /* Responsive */
  @media(max-width:600px) {
    .form-row { grid-template-columns:1fr; }
    .main { padding:20px 16px 50px; }
    .navbar { padding:0 16px; }
    .card-body { padding:18px; }
  }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="navbar-brand">
    <img src="../assets/logo_magus.png" alt="Magus"/>
    <div class="app-name">Converter</div>
  </div>
  <div class="navbar-right">
    <div class="user-badge">Sesión: <span><?= $user ?></span></div>
    <a href="logout.php" class="btn-logout">Salir</a>
  </div>
</nav>

<!-- STATUS BAR -->
<div class="status-bar">
  <div class="status-pill info">⚡ <?= htmlspecialchars($opensslVer) ?></div>
  <div class="status-pill <?= $uploadsOk?'ok':'err' ?>">
    <?= $uploadsOk ? '✓ Directorio OK' : '✗ Sin permisos en uploads/' ?>
  </div>
  <div class="status-pill info">🛡 Sesión activa</div>
</div>

<?php if(!$uploadsOk): ?>
<div style="background:rgba(255,82,82,.1);border-bottom:1px solid rgba(255,82,82,.2);padding:10px 24px;font-size:13px;color:#ff8080;position:relative;z-index:1">
  ⚠️ <strong>uploads/temp/</strong> no tiene permisos de escritura. Ejecuta: <code>chmod 750 uploads/temp/ && chown apache:apache uploads/temp/</code>
</div>
<?php endif; ?>

<!-- MAIN CONTENT -->
<div class="main">

  <div class="page-header">
    <div class="page-title">Convertir Certificado P12 → PEM</div>
    <div class="page-sub">Soporta archivos legacy (RC2/3DES) con detección automática de modo compatible</div>
  </div>

  <!-- Card principal -->
  <div class="card">
    <div class="card-header">
      <div class="card-header-icon">🔐</div>
      <div>
        <div class="card-header-title">Archivo de certificado</div>
        <div class="card-header-sub">Formatos soportados: .p12 · .pfx — máx. 10 MB</div>
      </div>
    </div>
    <div class="card-body">
      <form id="form-convert" enctype="multipart/form-data">

        <!-- Drop zone -->
        <div class="drop-zone mb20" id="drop-zone" onclick="document.getElementById('p12_file').click()">
          <div id="drop-text">
            <div class="drop-icon">📄</div>
            <div class="drop-title">Arrastra tu archivo .p12 / .pfx aquí</div>
            <div class="drop-sub">o haz clic para seleccionar</div>
          </div>
          <div id="file-badge" style="display:none" class="file-selected-badge">
            <span>✓</span><span id="file-name-txt"></span>
          </div>
          <input type="file" id="p12_file" name="p12_file" accept=".p12,.pfx" style="display:none" required/>
        </div>

        <div style="height:20px"></div>

        <!-- Contraseñas -->
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Contraseña del P12</label>
            <div class="pass-wrap">
              <input type="password" id="p12_password" name="p12_password"
                     class="form-control" placeholder="Dejar vacío si no tiene"/>
              <button type="button" class="btn-eye" onclick="toggle('p12_password')">👁</button>
            </div>
            <div class="form-hint">Contraseña con la que fue exportado</div>
          </div>
          <div class="form-group">
            <label class="form-label">Contraseña de salida <span style="color:var(--cyan);font-size:10px">(opcional)</span></label>
            <div class="pass-wrap">
              <input type="password" id="output_password" name="output_password"
                     class="form-control" placeholder="Proteger el PEM resultante"/>
              <button type="button" class="btn-eye" onclick="toggle('output_password')">👁</button>
            </div>
            <div class="form-hint">Vacío = PEM sin contraseña (-nodes)</div>
          </div>
        </div>

        <!-- Tipo de salida -->
        <div class="form-group">
          <label class="form-label">¿Qué extraer?</label>
          <div class="output-options">
            <?php foreach([
              'full'  => ['🗂','PEM completo','Cert + key + cadena'],
              'cert'  => ['📜','Solo certificado','Solo el .crt público'],
              'key'   => ['🔑','Solo clave privada','Solo el .key'],
              'all'   => ['📦','Todo separado','3 archivos individuales'],
            ] as $val => [$ico,$lbl,$desc]): ?>
            <input type="radio" class="opt-btn" name="output_type"
                   id="ot_<?= $val ?>" value="<?= $val ?>"
                   <?= $val==='full'?'checked':'' ?>>
            <label class="opt-label" for="ot_<?= $val ?>"
                   title="<?= $desc ?>"><?= $ico ?> <?= $lbl ?></label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn-convert" id="btn-convert">
          <span>⚡</span><span>Convertir a PEM</span>
        </button>

      </form>
    </div>
  </div>

  <!-- Resultado -->
  <div id="resultado" style="display:none" class="result-card">

    <!-- Éxito -->
    <div id="resultado-ok" style="display:none" class="card">
      <div class="card-body">
        <div class="result-header">
          <div class="result-title">
            <span style="color:var(--success);font-size:18px">✓</span>
            Conversión exitosa
          </div>
          <div class="result-actions">
            <button class="btn-action outline" onclick="copiarPEM()">📋 Copiar</button>
            <a id="btn-download" href="#" class="btn-action solid" download>⬇ Descargar</a>
          </div>
        </div>
        <div id="cert-info"    class="cert-info"    style="display:none"></div>
        <div id="legacy-notice" class="legacy-notice" style="display:none">
          ⚠ Modo <strong>-legacy</strong> activado automáticamente — el P12 usa cifrado RC2/3DES (formato antiguo). Compatible con AlmaLinux/RHEL 9 + OpenSSL 3.x
        </div>
        <pre class="pem-output" id="pem-content"></pre>
      </div>
    </div>

    <!-- Error -->
    <div id="resultado-error" style="display:none" class="card">
      <div class="card-body">
        <div class="error-box">
          <div class="error-title">✗ Error en la conversión</div>
          <div class="error-msg" id="error-msg"></div>
          <div class="error-advice" id="error-advice" style="display:none"></div>
        </div>
      </div>
    </div>

  </div>

</div><!-- /main -->

<!-- Spinner -->
<div class="spinner-overlay" id="spinner">
  <div class="spinner"></div>
  <div class="spinner-text">Convirtiendo certificado...</div>
  <div class="spinner-sub">OpenSSL procesando el archivo</div>
</div>

<script>
// ── Drop zone ────────────────────────────────────────────
const dropZone = document.getElementById('drop-zone');
const fileInput = document.getElementById('p12_file');

dropZone.addEventListener('dragover',  e => { e.preventDefault(); dropZone.classList.add('dragover'); });
dropZone.addEventListener('dragleave', ()  => dropZone.classList.remove('dragover'));
dropZone.addEventListener('drop', e => {
  e.preventDefault(); dropZone.classList.remove('dragover');
  if (e.dataTransfer.files[0]) setFile(e.dataTransfer.files[0]);
});
fileInput.addEventListener('change', () => { if (fileInput.files[0]) setFile(fileInput.files[0]); });

function setFile(f) {
  const ext = f.name.split('.').pop().toLowerCase();
  if (!['p12','pfx'].includes(ext)) { alert('Solo .p12 o .pfx'); return; }
  document.getElementById('drop-text').style.display = 'none';
  const badge = document.getElementById('file-badge');
  document.getElementById('file-name-txt').textContent = f.name + '  (' + (f.size/1024).toFixed(1) + ' KB)';
  badge.style.display = 'inline-flex';
}

// ── Toggle password ──────────────────────────────────────
function toggle(id) {
  const el = document.getElementById(id);
  el.type = el.type === 'password' ? 'text' : 'password';
}

// ── Submit ───────────────────────────────────────────────
document.getElementById('form-convert').addEventListener('submit', async function(e) {
  e.preventDefault();
  if (!fileInput.files[0]) { alert('Selecciona un archivo primero.'); return; }

  const spinner    = document.getElementById('spinner');
  const resultado  = document.getElementById('resultado');
  const resOk      = document.getElementById('resultado-ok');
  const resErr     = document.getElementById('resultado-error');

  spinner.classList.add('active');
  resultado.style.display = 'none';
  resOk.style.display  = 'none';
  resErr.style.display = 'none';
  document.getElementById('btn-convert').disabled = true;

  try {
    const fd   = new FormData(this);
    const resp = await fetch('../app/convert.php', { method:'POST', body:fd });
    const data = await resp.json().catch(() => ({
      error: 'Respuesta inválida del servidor (HTTP ' + resp.status + ')'
    }));

    spinner.classList.remove('active');
    document.getElementById('btn-convert').disabled = false;
    resultado.style.display = '';

    if (data.success) {
      resOk.style.display = '';
      const pem = data.pem || data.cert || data.key || '';
      document.getElementById('pem-content').textContent = pem;

      const fname = (data.file || data.cert_file || data.key_file || 'output.pem')
                    .replace(/^[a-f0-9]+_/, '');
      const blob = new Blob([pem], { type:'text/plain' });
      const dl   = document.getElementById('btn-download');
      dl.href     = URL.createObjectURL(blob);
      dl.download = fname;

      if (data.cert_info) {
        document.getElementById('cert-info').textContent = data.cert_info;
        document.getElementById('cert-info').style.display = '';
      }
      if (data.legacy_used) {
        document.getElementById('legacy-notice').style.display = '';
      }
      resultado.scrollIntoView({ behavior:'smooth', block:'start' });

    } else {
      resErr.style.display = '';
      document.getElementById('error-msg').textContent = data.error || 'Error desconocido';
      if (data.advice) {
        document.getElementById('error-advice').textContent = '💡 ' + data.advice;
        document.getElementById('error-advice').style.display = '';
      }
    }

  } catch(err) {
    spinner.classList.remove('active');
    document.getElementById('btn-convert').disabled = false;
    resultado.style.display = '';
    resErr.style.display = '';
    document.getElementById('error-msg').textContent = 'Error de red: ' + err.message;
  }
});

// ── Copiar PEM ───────────────────────────────────────────
function copiarPEM() {
  const txt = document.getElementById('pem-content').textContent;
  navigator.clipboard.writeText(txt)
    .then(() => alert('✅ Copiado al portapapeles'))
    .catch(() => {
      const ta = document.createElement('textarea');
      ta.value = txt; document.body.appendChild(ta);
      ta.select(); document.execCommand('copy');
      document.body.removeChild(ta);
      alert('✅ Copiado');
    });
}
</script>
</body>
</html>
