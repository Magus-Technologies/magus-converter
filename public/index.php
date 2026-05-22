<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_SESSION['user']) && !isset($_SESSION['mc_logged'])) {
    session_destroy(); session_start();
}

if (!empty($_SESSION['mc_logged'])) {
    header('Location: ' . dirname($_SERVER['PHP_SELF']) . '/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = trim($_POST['password'] ?? '');
    if ($user === 'admin' && $pass === 'Magus2024!') {
        session_destroy(); session_start(); session_regenerate_id(true);
        $_SESSION['mc_logged'] = true;
        $_SESSION['mc_user']   = $user;
        header('Location: ' . dirname($_SERVER['PHP_SELF']) . '/dashboard.php');
        exit;
    }
    $error = 'Usuario o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Magus Converter — Login</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

  :root {
    --cyan:    #00E5FF;
    --cyan-dk: #00B8D4;
    --cyan-lt: rgba(0,229,255,.12);
    --black:   #0a0a0f;
    --dark:    #111118;
    --card:    #16161f;
    --border:  rgba(0,229,255,.25);
    --text:    #e8f8ff;
    --muted:   rgba(232,248,255,.5);
  }

  * { box-sizing:border-box; margin:0; padding:0; }

  body {
    font-family:'Inter',sans-serif;
    background: var(--black);
    min-height: 100vh;
    display: flex; align-items: center; justify-content: center;
    overflow: hidden;
    position: relative;
  }

  /* Fondo animado con circuitos */
  body::before {
    content:'';
    position:fixed; inset:0;
    background:
      radial-gradient(ellipse 80% 50% at 50% -10%, rgba(0,229,255,.08) 0%, transparent 70%),
      radial-gradient(ellipse 40% 40% at 90% 90%, rgba(0,229,255,.05) 0%, transparent 60%);
    pointer-events:none;
  }

  /* Grid lines de circuito */
  .grid-bg {
    position:fixed; inset:0;
    background-image:
      linear-gradient(rgba(0,229,255,.04) 1px, transparent 1px),
      linear-gradient(90deg, rgba(0,229,255,.04) 1px, transparent 1px);
    background-size: 50px 50px;
    pointer-events:none;
  }

  .login-wrap {
    position:relative; z-index:1;
    width:100%; max-width:420px;
    padding: 24px;
  }

  /* Logo */
  .logo-area {
    text-align:center;
    margin-bottom: 32px;
  }
  .logo-area img {
    width: 220px;
    filter: drop-shadow(0 0 20px rgba(0,229,255,.4));
  }

  /* Card */
  .card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 36px 32px;
    box-shadow:
      0 0 0 1px rgba(0,229,255,.05),
      0 20px 60px rgba(0,0,0,.6),
      inset 0 1px 0 rgba(255,255,255,.04);
    position:relative;
    overflow:hidden;
  }
  .card::before {
    content:'';
    position:absolute; top:0; left:0; right:0; height:2px;
    background: linear-gradient(90deg, transparent, var(--cyan), transparent);
  }

  .card-title {
    font-size:22px; font-weight:800;
    color: var(--text);
    margin-bottom: 4px;
  }
  .card-sub {
    font-size:13px; color: var(--muted);
    margin-bottom: 28px;
  }
  .card-sub span {
    color: var(--cyan);
    font-weight:600;
  }

  /* Error */
  .error-box {
    background: rgba(255,50,50,.1);
    border: 1px solid rgba(255,50,50,.3);
    border-radius: 8px;
    padding: 10px 14px;
    font-size:13px; color:#ff8080;
    margin-bottom: 20px;
    display:flex; align-items:center; gap:8px;
  }

  /* Form */
  .form-group { margin-bottom:18px; }
  .form-label {
    display:block;
    font-size:12px; font-weight:600;
    color: var(--muted);
    text-transform:uppercase; letter-spacing:.06em;
    margin-bottom: 8px;
  }
  .form-control {
    width:100%;
    background: rgba(0,229,255,.04);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 12px 16px;
    font-size:14px; color: var(--text);
    font-family:'Inter',sans-serif;
    outline:none;
    transition: border-color .2s, box-shadow .2s;
  }
  .form-control::placeholder { color: var(--muted); }
  .form-control:focus {
    border-color: var(--cyan);
    box-shadow: 0 0 0 3px rgba(0,229,255,.12);
    background: rgba(0,229,255,.06);
  }

  /* Password wrapper */
  .pass-wrap { position:relative; }
  .pass-wrap .form-control { padding-right:44px; }
  .btn-eye {
    position:absolute; right:12px; top:50%; transform:translateY(-50%);
    background:none; border:none; cursor:pointer;
    color: var(--muted); font-size:16px; padding:4px;
    transition:color .15s;
  }
  .btn-eye:hover { color:var(--cyan); }

  /* Submit */
  .btn-submit {
    width:100%; padding:14px;
    background: linear-gradient(135deg, var(--cyan), var(--cyan-dk));
    border:none; border-radius:8px;
    font-size:15px; font-weight:700;
    color: var(--black);
    cursor:pointer; margin-top:8px;
    transition: transform .15s, box-shadow .2s;
    box-shadow: 0 4px 20px rgba(0,229,255,.3);
    letter-spacing:.02em;
  }
  .btn-submit:hover {
    transform:translateY(-1px);
    box-shadow: 0 6px 28px rgba(0,229,255,.45);
  }
  .btn-submit:active { transform:scale(.98); }

  /* Decorative dots */
  .dot {
    position:fixed; border-radius:50%;
    background: var(--cyan); opacity:.15;
    filter:blur(60px); pointer-events:none;
  }
  .dot-1 { width:300px;height:300px; top:-100px; right:-80px; }
  .dot-2 { width:200px;height:200px; bottom:-60px; left:-60px; }
</style>
</head>
<body>
<div class="grid-bg"></div>
<div class="dot dot-1"></div>
<div class="dot dot-2"></div>

<div class="login-wrap">
  <div class="logo-area">
    <img src="../assets/logo_magus.png" alt="Magus"/>
  </div>
  <div class="card">
    <div class="card-title">Bienvenido</div>
    <div class="card-sub">Conversor <span>P12 → PEM</span> seguro</div>

    <?php if($error): ?>
    <div class="error-box">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label">Usuario</label>
        <input type="text" name="username" class="form-control"
               placeholder="Ingresa tu usuario" required autofocus
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"/>
      </div>
      <div class="form-group">
        <label class="form-label">Contraseña</label>
        <div class="pass-wrap">
          <input type="password" id="pass" name="password" class="form-control"
                 placeholder="••••••••" required/>
          <button type="button" class="btn-eye" onclick="togglePass()">👁</button>
        </div>
      </div>
      <button type="submit" class="btn-submit">→ Ingresar</button>
    </form>
  </div>
</div>

<script>
function togglePass() {
  const inp = document.getElementById('pass');
  inp.type = inp.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
