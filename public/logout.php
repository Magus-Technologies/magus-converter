<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
session_destroy();
$base = dirname($_SERVER['PHP_SELF']);
header('Location: ' . $base . '/index.php');
exit;
