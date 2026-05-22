<?php
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/auth.php';
requireLogin();

$file = basename($_GET['f'] ?? '');
if (!$file || !preg_match('/^[a-f0-9]+_(cert|key|output|chain)\.pem$/', $file)) {
    http_response_code(400); exit('Archivo inválido');
}

$path = UPLOAD_DIR . $file;
if (!file_exists($path) || !is_file($path)) {
    http_response_code(404); exit('Archivo no encontrado o expirado');
}

// Nombre de descarga amigable
$name = preg_replace('/^[a-f0-9]+_/', '', $file);

header('Content-Type: application/x-pem-file');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: no-cache, must-revalidate');
readfile($path);
@unlink($path); // borrar después de descargar
