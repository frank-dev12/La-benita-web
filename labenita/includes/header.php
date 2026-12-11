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
    <meta name="theme-color" content="#111111">
    <meta property="og:type" content="restaurant">
    <meta property="og:title" content="La Benita Restaurante — Pasión por la buena comida">
    <meta property="og:description" content="Cocina peruana contemporánea en Miraflores. Reserva tu mesa online.">
    <meta property="og:image" content="https://images.unsplash.com/photo-1546833999-b9f581a1996d?auto=format&amp;fit=crop&amp;w=1200&amp;q=80">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='48' fill='%23111'/><text x='50' y='68' font-size='52' text-anchor='middle' fill='%23c59d5f' font-family='Georgia'>B</text></svg>">
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "Restaurant",
      "name": "La Benita Restaurante",
      "servesCuisine": "Peruana",
      "priceRange": "S/ 10 – S/ 90",
      "telephone": "+51 987 654 321",
      "email": "hola@labenita.com",
      "address": { "@type": "PostalAddress", "streetAddress": "Av. La Mar 1234", "addressLocality": "Miraflores, Lima", "addressCountry": "PE" },
      "openingHours": "Mo-Su 12:00-23:00",
      "acceptsReservations": true
    }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<a class="skip-link" href="#menu">Saltar al menú</a>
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
                    <li class="nav-item"><a class="nav-link" href="#hero">INICIO</a></li>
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
