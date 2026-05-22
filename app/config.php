<?php
// config.php — Configuración central de Magus Converter

define('APP_NAME',    'Magus Converter');
define('APP_VERSION', '2.0');

// Rutas absolutas
define('BASE_PATH',  dirname(__DIR__) . '/');
define('UPLOAD_DIR', BASE_PATH . 'uploads/temp/');
define('LOG_FILE',   BASE_PATH . 'uploads/convert.log');

// Seguridad de sesión
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Credenciales — cambiar APP_PASSWORD por el hash de tu contraseña real
// Para generar: php -r "echo password_hash('tu_clave', PASSWORD_BCRYPT);"
define('APP_USER',     'admin');
define('APP_PASSWORD', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'); // admin

// Límites de archivo
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10 MB
define('ALLOWED_EXTS',  ['p12', 'pfx']);

// Detectar binario openssl del sistema
define('OPENSSL_BIN', detectOpenSSL());

function detectOpenSSL(): string {
    $paths = ['/usr/bin/openssl', '/usr/local/bin/openssl', '/bin/openssl'];
    foreach ($paths as $p) {
        if (is_executable($p)) return $p;
    }
    $found = trim((string)shell_exec('which openssl 2>/dev/null'));
    return $found ?: 'openssl';
}

/**
 * Detecta si openssl soporta el flag -legacy (OpenSSL 3.x en AlmaLinux/RHEL 9+)
 * Archivos .p12 creados con herramientas antiguas usan RC2/3DES y REQUIEREN este flag.
 */
function opensslNeedsLegacy(string $p12Path, string $password): bool {
    // Intentar sin -legacy primero
    $cmd = sprintf(
        '%s pkcs12 -info -noout -in %s -passin pass:%s 2>&1',
        OPENSSL_BIN,
        escapeshellarg($p12Path),
        escapeshellarg($password)
    );
    $out = (string)shell_exec($cmd);
    // Si menciona RC2 o 3DES o "unsupported", necesita -legacy
    return str_contains($out, 'RC2')
        || str_contains($out, '3DES')
        || str_contains($out, 'unsupported')
        || str_contains($out, 'Algorithm')
        || str_contains($out, 'Error outputting');
}

// Logger
function logMsg(string $level, string $msg): void {
    $line = date('[Y-m-d H:i:s]') . " [{$level}] {$msg}" . PHP_EOL;
    @file_put_contents(LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}

// Limpiar archivos temporales mayores a 30 min
function cleanupOldFiles(): void {
    $files = glob(UPLOAD_DIR . '*') ?: [];
    foreach ($files as $f) {
        if (is_file($f) && (time() - filemtime($f)) > 1800) {
            @unlink($f);
        }
    }
}
