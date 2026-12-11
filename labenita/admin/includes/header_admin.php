<?php
$adminActivo = $adminActivo ?? 'dashboard';
$adminTitulo = $adminTitulo ?? 'Dashboard';
$adminNombre = $_SESSION['admin_nombre'] ?? 'Administrador';
$adminEmail  = $_SESSION['admin_email'] ?? '';
$inicial = mb_strtoupper(mb_substr($adminNombre, 0, 1));

$pendientesTotal = contarReservasPendientes($pdo);
$pendientesLista = obtenerReservasPendientes($pdo, 5);
$flashes = tomarFlashes();

$enlaces = [
    ['dashboard', 'dashboard.php', 'bi-grid-1x2', 'Dashboard', null],
    '__GESTIÓN DEL RESTAURANTE',
    ['platos', 'platos.php', 'bi-egg-fried', 'Platos', null],
    ['categorias', 'platos.php#categorias', 'bi-tags', 'Categorías', null],
    '__PEDIDOS Y RESERVAS',
    ['reservas', 'reservas.php', 'bi-calendar-check', 'Reservas', $pendientesTotal ?: null],
    ['pedidos', 'dashboard.php#pedidos', 'bi-bag', 'Pedidos', null],
    ['ventas', 'dashboard.php#ventas', 'bi-graph-up', 'Ventas', null],
    '__CUENTA',
    ['sitio', '../index.php', 'bi-box-arrow-up-right', 'Ver sitio web', null],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= h(tokenCsrf()) ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?= h($adminTitulo) ?> · Panel La Benita</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <span class="brand-emblem mx-auto"><i class="bi bi-star-fill"></i></span>
            <span class="brand-text">LA BENITA<br><small>RESTAURANTE</small></span>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($enlaces as $e): ?>
                <?php if (is_string($e)): ?>
                    <div class="nav-section"><?= h(substr($e, 2)) ?></div>
                <?php else: [$clave, $url, $icono, $texto, $badge] = $e; ?>
                    <a class="sidebar-link <?= $adminActivo === $clave ? 'active' : '' ?>" href="<?= h($url) ?>"
                       <?= $clave === 'sitio' ? 'target="_blank" rel="noopener"' : '' ?>
                       <?= $adminActivo === $clave ? 'aria-current="page"' : '' ?>>
                        <i class="bi <?= h($icono) ?>"></i> <?= h($texto) ?>
                        <?php if ($badge): ?><span class="sidebar-badge"><?= (int) $badge ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
            <form method="post" action="logout.php" class="m-0">
                <?= campoCsrf() ?>
                <button type="submit" class="sidebar-link w-100 border-0 bg-transparent text-start">
                    <i class="bi bi-box-arrow-right"></i> Cerrar sesión
                </button>
            </form>
        </nav>
        <div class="sidebar-user">
            <div class="avatar"><?= h($inicial) ?></div>
            <div>
                <strong><?= h($adminNombre) ?></strong>
                <small><?= h($adminEmail) ?></small>
            </div>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none" type="button" id="btnSidebar" aria-label="Abrir menú" aria-controls="adminSidebar">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1><?= h($adminTitulo) ?></h1>
                    <small class="text-muted"><?= h(ucfirst(fechaAmigable(date('Y-m-d')))) ?>, <?= date('d/m/Y') ?> · Hola, <?= h($adminNombre) ?></small>
                </div>
            </div>
            <div class="topbar-right">
                <div class="dropdown">
                    <button class="bell btn p-0 border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                            aria-label="<?= $pendientesTotal ?> reservas pendientes">
                        <i class="bi bi-bell"></i>
                        <?php if ($pendientesTotal > 0): ?><span class="dot"><?= $pendientesTotal > 9 ? '9+' : $pendientesTotal ?></span><?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notif-menu">
                        <div class="notif-head">Reservas por confirmar</div>
                        <?php if (!$pendientesLista): ?>
                            <div class="notif-empty"><i class="bi bi-check2-circle"></i> Todo al día</div>
                        <?php endif; ?>
                        <?php foreach ($pendientesLista as $r): ?>
                            <a class="notif-item" href="reservas.php?f=pendientes#reserva-<?= (int) $r['id'] ?>">
                                <strong><?= h($r['nombre']) ?></strong>
                                <span><?= h(fechaAmigable($r['fecha'])) ?> · <?= substr((string) $r['hora'], 0, 5) ?> · <?= (int) $r['personas'] ?> pers.</span>
                            </a>
                        <?php endforeach; ?>
                        <a class="notif-all" href="reservas.php?f=pendientes">Ver todas las pendientes</a>
                    </div>
                </div>
                <div class="avatar"><?= h($inicial) ?></div>
            </div>
        </header>
        <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastZona">
            <?php foreach ($flashes as [$tipo, $msg]): ?>
                <div class="toast admin-toast toast-<?= h($tipo) ?>" role="status" aria-live="polite" data-bs-delay="4500">
                    <div class="d-flex align-items-center">
                        <i class="bi <?= $tipo === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> ms-3"></i>
                        <div class="toast-body"><?= h($msg) ?></div>
                        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="admin-content">
