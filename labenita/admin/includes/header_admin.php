<?php
$adminActivo = $adminActivo ?? 'dashboard';
$adminNombre = $_SESSION['admin_nombre'] ?? 'Administrador';
$adminEmail  = $_SESSION['admin_email'] ?? 'admin@labenita.com';
$inicial = strtoupper(substr($adminNombre, 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= h(tokenCsrf()) ?>">
    <meta name="robots" content="noindex, nofollow">
    <title>Panel · La Benita Restaurante</title>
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
            <a class="sidebar-link <?= $adminActivo === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>
            <div class="nav-section">GESTIÓN DEL RESTAURANTE</div>
            <a class="sidebar-link" href="#platos"><i class="bi bi-egg-fried"></i> Platos</a>
            <a class="sidebar-link" href="#categorias"><i class="bi bi-tags"></i> Categorías</a>
            <a class="sidebar-link" href="#platos"><i class="bi bi-basket"></i> Ingredientes</a>
            <a class="sidebar-link" href="#platos"><i class="bi bi-percent"></i> Promociones</a>
            <a class="sidebar-link" href="#platos"><i class="bi bi-journal-text"></i> Menú del día</a>
            <div class="nav-section">PEDIDOS Y VENTAS</div>
            <a class="sidebar-link" href="#pedidos"><i class="bi bi-bag"></i> Pedidos</a>
            <a class="sidebar-link" href="#reservas"><i class="bi bi-calendar-check"></i> Reservas</a>
            <a class="sidebar-link" href="#ventas"><i class="bi bi-graph-up"></i> Ventas</a>
            <div class="nav-section">CLIENTES</div>
            <a class="sidebar-link" href="#reservas"><i class="bi bi-people"></i> Clientes</a>
            <a class="sidebar-link" href="#pedidos"><i class="bi bi-chat-square-quote"></i> Opiniones</a>
            <div class="nav-section">CONFIGURACIÓN</div>
            <a class="sidebar-link" href="#usuarios"><i class="bi bi-person-gear"></i> Usuarios</a>
            <a class="sidebar-link" href="logout.php"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a>
        </nav>
        <div class="sidebar-user">
            <div class="avatar"><?= h($inicial) ?></div>
            <div>
                <strong><?= h($adminNombre) ?></strong>
                <small><?= h($adminEmail) ?></small>
            </div>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none" type="button" id="btnSidebar" aria-label="Menú">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1>Dashboard</h1>
                    <small class="text-muted">Bienvenido, <?= h($adminNombre) ?> 👋</small>
                </div>
            </div>
            <div class="topbar-right">
                <span class="bell" title="Notificaciones"><i class="bi bi-bell"></i><span class="dot">3</span></span>
                <div class="avatar"><?= h($inicial) ?></div>
            </div>
        </header>
        <div class="admin-content">
