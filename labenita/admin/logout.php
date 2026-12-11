<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db_functions.php';
iniciarSesion();

// Solo se cierra sesión por POST con token válido (evita cierres forzados por enlaces externos).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValido($_POST['csrf'] ?? null)) {
    header('Location: dashboard.php');
    exit;
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

session_destroy();
header('Location: login.php?salida=1');
exit;
