<?php
if (!isset($paginaActiva)) {
    $paginaActiva = 'inicio';
}
if (!isset($mensajeReserva)) {
    $mensajeReserva = null;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>La Benita Restaurante — Pasión por la buena comida</title>
    <meta name="description" content="La Benita Restaurante en Miraflores. Cocina peruana contemporánea, reservas y menú de autor.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header" id="inicio">
    <nav class="navbar navbar-expand-lg navbar-dark site-nav">
        <div class="container">
            <a class="navbar-brand brand-logo" href="#inicio" id="logo-labenita" title="La Benita Restaurante">
                <span class="brand-emblem" aria-hidden="true">
                    <i class="bi bi-star"></i>
                </span>
                <span class="brand-text">LA BENITA<br><small>RESTAURANTE</small></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menuPrincipal">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 main-links">
                    <li class="nav-item"><a class="nav-link <?= $paginaActiva === 'inicio' ? 'active' : '' ?>" href="#inicio">INICIO</a></li>
                    <li class="nav-item"><a class="nav-link" href="#nosotros">NOSOTROS</a></li>
                    <li class="nav-item"><a class="nav-link" href="#menu">MENÚ</a></li>
                    <li class="nav-item"><a class="nav-link" href="#reservas">RESERVAS</a></li>
                    <li class="nav-item"><a class="nav-link" href="#galeria">GALERÍA</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contacto">CONTACTO</a></li>
                </ul>
                <a href="#reservas" class="btn btn-gold btn-reservar">
                    <i class="bi bi-calendar3 me-2"></i>RESERVAR MESA
                </a>
            </div>
        </div>
    </nav>
</header>
