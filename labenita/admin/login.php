<?php

declare(strict_types=1);


require_once __DIR__ . '/../includes/db_functions.php';
iniciarSesion();

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = null;
$aviso = null;
if (isset($_GET['expirada'])) {
    $aviso = 'Tu sesión se cerró por inactividad. Ingresa de nuevo.';
} elseif (isset($_GET['salida'])) {
    $aviso = 'Cerraste sesión correctamente.';
}

$bloqueo = segundosBloqueoLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($bloqueo > 0) {
        $error = 'Demasiados intentos fallidos. Espera ' . (int) ceil($bloqueo / 60) . ' min e inténtalo de nuevo.';
    } elseif (!csrfValido($_POST['csrf'] ?? null)) {
        $error = 'La sesión expiró. Vuelve a intentarlo.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $usuario = autenticarUsuario($pdo, $email, $password);

        if ($usuario) {
            limpiarLoginFallidos();
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $usuario['id'];
            $_SESSION['admin_nombre'] = $usuario['nombre'];
            $_SESSION['admin_email'] = $usuario['email'];
            $_SESSION['admin_rol'] = $usuario['rol'];
            $_SESSION['admin_ultimo_acceso'] = time();
            header('Location: dashboard.php');
            exit;
        }

        registrarLoginFallido();
        $bloqueo = segundosBloqueoLogin();
        $error = $bloqueo > 0
            ? 'Demasiados intentos fallidos. Espera ' . (int) ceil($bloqueo / 60) . ' min e inténtalo de nuevo.'
            : 'Correo o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Acceso · La Benita</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-page">
    <form class="login-card" method="post">
        <div class="brand-logo">
            <span class="brand-emblem"><i class="bi bi-star-fill"></i></span>
            <span class="brand-text">LA BENITA<br><small>RESTAURANTE</small></span>
        </div>
        <?= campoCsrf() ?>
        <h1>Panel de administración</h1>
        <p class="sub">Ingresa con tu cuenta de staff</p>
        <?php if ($aviso && !$error): ?>
            <div class="alert alert-info py-2"><?= h($aviso) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= h($error) ?></div>
        <?php endif; ?>
        <div class="mb-3">
            <label class="form-label" for="email">Correo</label>
            <input class="form-control" type="email" id="email" name="email" required autocomplete="username" value="<?= h($_POST['email'] ?? '') ?>">
        </div>
        <div class="mb-4">
            <label class="form-label" for="password">Contraseña</label>
            <div class="input-group">
                <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
                <button class="btn btn-outline-secondary" type="button" id="verPassword" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button>
            </div>
        </div>
        <button class="btn btn-gold w-100" type="submit" <?= $bloqueo > 0 ? 'disabled' : '' ?>>Entrar</button>
        <p class="text-center text-muted mt-3 mb-0" style="font-size:0.82rem">
            <a href="../index.php" class="text-decoration-none" style="color:#c59d5f">← Volver al sitio</a>
        </p>
    </form>
    <script>
    document.getElementById('verPassword').addEventListener('click', function () {
        const i = document.getElementById('password');
        const ver = i.type === 'password';
        i.type = ver ? 'text' : 'password';
        this.innerHTML = ver ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        this.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
    </script>
</body>
</html>
