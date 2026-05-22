<?php
// debug_login.php — Solo para diagnosticar, ELIMINAR después
echo "<pre>";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "Session status: " . session_status() . "\n"; // 1=disabled, 2=active

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "Session ID: " . session_id() . "\n";
echo "Session data: "; print_r($_SESSION);

echo "\n--- POST data ---\n";
print_r($_POST);

echo "\n--- Test comparación ---\n";
$user = 'admin';
$pass = 'Magus2024!';
echo "user === 'admin': " . ($user === 'admin' ? 'TRUE' : 'FALSE') . "\n";
echo "pass === 'Magus2024!': " . ($pass === 'Magus2024!' ? 'TRUE' : 'FALSE') . "\n";

echo "\n--- Test session write ---\n";
$_SESSION['test'] = 'ok';
echo "Session write: " . ($_SESSION['test'] === 'ok' ? 'OK' : 'FAIL') . "\n";

echo "\n--- Headers ya enviados ---\n";
echo headers_sent() ? "SI — hay output antes de headers (BUG)" : "NO — headers OK";

echo "\n\n--- Permisos session.save_path ---\n";
$sp = session_save_path() ?: '/tmp';
echo "save_path: $sp\n";
echo "writable: " . (is_writable($sp) ? 'SI' : 'NO — ESTE ES EL PROBLEMA') . "\n";
echo "</pre>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['u'] ?? '');
    $p = trim($_POST['p'] ?? '');
    echo "<hr><b>Test POST:</b> u='$u' p='$p'<br>";
    echo "Match: " . (($u==='admin' && $p==='Magus2024!') ? '✅ SÍ' : '❌ NO') . "<br>";
}
?>
<hr>
<form method="POST">
  <input name="u" value="admin" placeholder="user"/>
  <input name="p" value="Magus2024!" placeholder="pass"/>
  <button type="submit">Test</button>
</form>
