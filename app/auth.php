<?php
require_once __DIR__ . '/config.php';

function isLoggedIn(): bool {
    return !empty($_SESSION['logged_in']) && !empty($_SESSION['user']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ../public/index.php');
        exit;
    }
}

function login(string $user, string $pass): bool {
    if ($user === APP_USER && password_verify($pass, APP_PASSWORD)) {
        session_regenerate_id(true);
        $_SESSION['logged_in'] = true;
        $_SESSION['user']      = $user;
        $_SESSION['login_at']  = time();
        logMsg('INFO', "Login exitoso: $user desde " . ($_SERVER['REMOTE_ADDR'] ?? ''));
        return true;
    }
    logMsg('WARN', "Login fallido: $user desde " . ($_SERVER['REMOTE_ADDR'] ?? ''));
    return false;
}

function logout(): void {
    session_destroy();
    header('Location: ../public/index.php');
    exit;
}
