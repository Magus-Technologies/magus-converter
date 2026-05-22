<?php

ob_start();
/**
 * convert.php — Convierte archivos .p12/.pfx a PEM
 *
 * CORRECCIONES APLICADAS:
 * 1. Flag -legacy para OpenSSL 3.x en AlmaLinux/RHEL 9+ (bug principal)
 * 2. Detección automática de si el archivo necesita -legacy
 * 3. Sanitización correcta de contraseñas con caracteres especiales
 * 4. Manejo de errores detallado con logs
 * 5. Headers CORS y Content-Type correctos
 * 6. Limpieza segura de archivos temporales
 */

require_once __DIR__ . '/config.php';
// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'Método no permitido']));
}

// Verificar login
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['mc_logged'])) {
    http_response_code(401);
    exit(json_encode(['error' => 'No autorizado']));
}

// Headers de respuesta
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Limpiar archivos viejos
cleanupOldFiles();

// ── Validar archivo subido ────────────────────────────────
if (empty($_FILES['p12_file']) || $_FILES['p12_file']['error'] !== UPLOAD_ERR_OK) {
    $errCodes = [
        UPLOAD_ERR_INI_SIZE   => 'El archivo supera upload_max_filesize en php.ini',
        UPLOAD_ERR_FORM_SIZE  => 'El archivo supera MAX_FILE_SIZE del formulario',
        UPLOAD_ERR_PARTIAL    => 'El archivo fue subido parcialmente',
        UPLOAD_ERR_NO_FILE    => 'No se subió ningún archivo',
        UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal del servidor',
        UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en disco',
        UPLOAD_ERR_EXTENSION  => 'Extensión PHP bloqueó la subida',
    ];
    $code = $_FILES['p12_file']['error'] ?? UPLOAD_ERR_NO_FILE;
    $msg  = $errCodes[$code] ?? "Error de subida (código $code)";
    logMsg('ERROR', "Upload error: $msg");
    http_response_code(400);
    exit(json_encode(['error' => $msg]));
}

// Validar tamaño
if ($_FILES['p12_file']['size'] > MAX_FILE_SIZE) {
    http_response_code(400);
    exit(json_encode(['error' => 'El archivo supera el límite de ' . (MAX_FILE_SIZE / 1024 / 1024) . ' MB']));
}

// Validar extensión
$origName = $_FILES['p12_file']['name'];
$ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
if (!in_array($ext, ALLOWED_EXTS)) {
    http_response_code(400);
    exit(json_encode(['error' => 'Solo se permiten archivos .p12 y .pfx']));
}

// ── Preparar archivos temporales ─────────────────────────
$uid        = bin2hex(random_bytes(8));
$p12Path    = UPLOAD_DIR . $uid . '_input.' . $ext;
$pemPath    = UPLOAD_DIR . $uid . '_output.pem';
$certPath   = UPLOAD_DIR . $uid . '_cert.pem';
$keyPath    = UPLOAD_DIR . $uid . '_key.pem';
$chainPath  = UPLOAD_DIR . $uid . '_chain.pem';

// Verificar que el directorio de uploads existe y es escribible
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0750, true);
}
if (!is_writable(UPLOAD_DIR)) {
    logMsg('ERROR', 'Directorio uploads no escribible: ' . UPLOAD_DIR);
    http_response_code(500);
    exit(json_encode(['error' => 'Error de configuración del servidor: directorio sin permisos de escritura']));
}

// Mover archivo subido
if (!move_uploaded_file($_FILES['p12_file']['tmp_name'], $p12Path)) {
    logMsg('ERROR', "No se pudo mover archivo temporal a $p12Path");
    http_response_code(500);
    exit(json_encode(['error' => 'Error al procesar el archivo subido']));
}

// ── Contraseña del p12 ────────────────────────────────────
$password       = $_POST['p12_password']      ?? '';
$outputPassword = $_POST['output_password']   ?? '';  // contraseña para el PEM de salida (opcional)
$outputType     = $_POST['output_type']        ?? 'full'; // full | cert | key | chain

// ── Detectar si necesita flag -legacy ────────────────────
// ESTE ES EL BUG PRINCIPAL EN ALMALINUX CON OPENSSL 3.x
$needsLegacy = opensslNeedsLegacy($p12Path, $password);
$legacyFlag  = $needsLegacy ? ' -legacy' : '';

logMsg('INFO', sprintf(
    'Convirtiendo %s | tipo=%s | legacy=%s | user=%s',
    basename($origName), $outputType, $needsLegacy?'SI':'NO', $_SESSION['mc_user']
));

// ── Función para ejecutar openssl de forma segura ─────────
function runOpenSSL(string $cmd): array {
    // Redirigir stderr a stdout para capturar errores
    $fullCmd  = $cmd . ' 2>&1';
    $output   = [];
    $retCode  = 0;
    exec($fullCmd, $output, $retCode);
    return [
        'ok'     => ($retCode === 0),
        'output' => implode("\n", $output),
        'code'   => $retCode,
    ];
}

// ── Ejecutar conversión según tipo solicitado ─────────────
$results = [];
$errors  = [];

try {

    if ($outputType === 'full' || $outputType === 'all') {
        // PEM completo: cert + key + cadena
        $nodesFlag  = empty($outputPassword) ? ' -nodes' : '';
        $passoutArg = !empty($outputPassword)
            ? ' -passout ' . escapeshellarg('pass:' . $outputPassword)
            : '';

        $cmd = sprintf(
            '%s pkcs12 -in %s -out %s -passin %s%s%s%s',
            OPENSSL_BIN,
            escapeshellarg($p12Path),
            escapeshellarg($pemPath),
            escapeshellarg('pass:' . $password),
            $nodesFlag,
            $passoutArg,
            $legacyFlag
        );
        $r = runOpenSSL($cmd);
        if (!$r['ok'] || !file_exists($pemPath)) {
            throw new Exception('Error al generar PEM completo: ' . $r['output']);
        }
        $results['pem'] = file_get_contents($pemPath);
        $results['file'] = $uid . '_output.pem';
    }

    if ($outputType === 'cert' || $outputType === 'all') {
        // Solo certificado (sin clave privada)
        $cmd = sprintf(
            '%s pkcs12 -in %s -nokeys -clcerts -out %s -passin %s%s',
            OPENSSL_BIN,
            escapeshellarg($p12Path),
            escapeshellarg($certPath),
            escapeshellarg('pass:' . $password),
            $legacyFlag
        );
        $r = runOpenSSL($cmd);
        if (!$r['ok'] || !file_exists($certPath)) {
            throw new Exception('Error al extraer certificado: ' . $r['output']);
        }
        $results['cert'] = file_get_contents($certPath);
        $results['cert_file'] = $uid . '_cert.pem';
    }

    if ($outputType === 'key' || $outputType === 'all') {
        // Solo clave privada
        $nodesFlag  = empty($outputPassword) ? ' -nodes' : '';
        $passoutArg = !empty($outputPassword)
            ? ' -passout ' . escapeshellarg('pass:' . $outputPassword)
            : '';

        $cmd = sprintf(
            '%s pkcs12 -in %s -nocerts -out %s -passin %s%s%s%s',
            OPENSSL_BIN,
            escapeshellarg($p12Path),
            escapeshellarg($keyPath),
            escapeshellarg('pass:' . $password),
            $nodesFlag,
            $passoutArg,
            $legacyFlag
        );
        $r = runOpenSSL($cmd);
        if (!$r['ok'] || !file_exists($keyPath)) {
            throw new Exception('Error al extraer clave privada: ' . $r['output']);
        }
        $results['key'] = file_get_contents($keyPath);
        $results['key_file'] = $uid . '_key.pem';
    }

    if ($outputType === 'chain' || $outputType === 'all') {
        // Cadena de certificados (CA intermedias)
        $cmd = sprintf(
            '%s pkcs12 -in %s -nokeys -cacerts -chain -out %s -passin %s%s',
            OPENSSL_BIN,
            escapeshellarg($p12Path),
            escapeshellarg($chainPath),
            escapeshellarg('pass:' . $password),
            $legacyFlag
        );
        $r = runOpenSSL($cmd);
        // La cadena puede estar vacía — no es error crítico
        if (file_exists($chainPath) && filesize($chainPath) > 0) {
            $results['chain'] = file_get_contents($chainPath);
            $results['chain_file'] = $uid . '_chain.pem';
        }
    }

    // ── Verificar el certificado extraído ─────────────────
    $certToVerify = $certPath ?: $pemPath;
    if (file_exists($certToVerify) && filesize($certToVerify) > 0) {
        $infoCmd = sprintf(
            '%s x509 -in %s -noout -subject -issuer -dates 2>&1',
            OPENSSL_BIN,
            escapeshellarg($certToVerify)
        );
        $infoOut = shell_exec($infoCmd);
        if ($infoOut) $results['cert_info'] = trim($infoOut);
    }

    $results['success']      = true;
    $results['legacy_used']  = $needsLegacy;
    $results['openssl_ver']  = trim((string)shell_exec(OPENSSL_BIN . ' version 2>/dev/null'));
    $results['original_name']= htmlspecialchars($origName);

    logMsg('INFO', 'Conversión exitosa: ' . basename($origName) . ($needsLegacy ? ' (legacy mode)' : ''));
    ob_clean();
    echo json_encode($results);

} catch (Exception $e) {
    logMsg('ERROR', 'Conversión fallida: ' . $e->getMessage());
    ob_clean();

    // Proveer diagnóstico útil al usuario
    $errMsg  = $e->getMessage();
    $advice  = '';

    if (str_contains($errMsg, 'RC2') || str_contains($errMsg, '3DES') || str_contains($errMsg, 'unsupported')) {
        $advice = 'El archivo usa cifrado RC2/3DES (formato antiguo). En AlmaLinux con OpenSSL 3.x se requiere el flag -legacy. Si el error persiste, verifica que el paquete openssl-libs esté instalado.';
    } elseif (str_contains($errMsg, 'mac') || str_contains($errMsg, 'MAC')) {
        $advice = 'Contraseña incorrecta o el archivo p12 está corrupto.';
    } elseif (str_contains($errMsg, 'permission') || str_contains($errMsg, 'Permission')) {
        $advice = 'Error de permisos en el servidor. Verifica que uploads/temp/ tenga permisos 750 y sea propiedad del usuario de Apache/PHP-FPM.';
    } elseif (str_contains($errMsg, 'No such file')) {
        $advice = 'Error interno: archivo temporal no encontrado. Verifica el directorio uploads/temp/.';
    }

    http_response_code(500);
    echo json_encode([
        'error'        => 'Error en la conversión: ' . $errMsg,
        'advice'       => $advice,
        'legacy_tried' => $needsLegacy,
        'openssl_ver'  => trim((string)shell_exec(OPENSSL_BIN . ' version 2>/dev/null')),
    ]);

} finally {
    // Limpiar archivos temporales SIEMPRE
    foreach ([$p12Path, $pemPath, $certPath, $keyPath, $chainPath] as $f) {
        if ($f && file_exists($f)) @unlink($f);
    }
}
