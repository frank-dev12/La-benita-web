<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/db_functions.php';

$paginaActiva = 'inicio';
$mensajeReserva = null;
$tipoMensaje = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'reservar') {
    $nombre   = trim((string) ($_POST['nombre'] ?? 'Invitado'));
    $telefono = trim((string) ($_POST['telefono'] ?? ''));
    $fecha    = (string) ($_POST['fecha'] ?? '');
    $hora     = (string) ($_POST['hora'] ?? '');
    $personas = (int) ($_POST['personas'] ?? 0);

    if ($fecha === '' || $hora === '' || $personas < 1) {
        $mensajeReserva = 'Complete fecha, hora y número de personas para reservar.';
        $tipoMensaje = 'danger';
    } else {
        $ok = crearReserva($pdo, [
            'nombre'   => $nombre !== '' ? $nombre : 'Reserva web',
            'telefono' => $telefono !== '' ? $telefono : null,
            'email'    => null,
            'fecha'    => $fecha,
            'hora'     => $hora,
            'personas' => $personas,
            'mensaje'  => 'Reserva desde el sitio público',
        ]);
        $mensajeReserva = $ok
            ? '¡Reserva enviada! Te contactaremos para confirmar tu mesa.'
            : 'No se pudo guardar la reserva. Inténtalo de nuevo.';
        $tipoMensaje = $ok ? 'success' : 'danger';
    }
}

$platos = obtenerPlatosDestacados($pdo, 4);
if (count($platos) < 4) {
    $platos = obtenerPlatos($pdo, 4);
}

require __DIR__ . '/includes/header.php';
?>

<main>
    <section class="hero-slider" id="hero">
        <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="6500">
            <div class="carousel-inner">
                <div class="carousel-item active" style="--hero-img: url('https://images.unsplash.com/photo-1546833999-b9f581a1996d?auto=format&fit=crop&w=1920&q=80');">
                    <div class="hero-overlay">
                        <div class="container hero-copy">
                            <p class="hero-kicker">SABORES QUE CUENTAN HISTORIAS</p>
                            <h1>Pasión por la <em>buena comida</em></h1>
                            <p class="hero-lead">Cocina peruana contemporánea, producto de mercado y un servicio que cuida cada detalle de tu mesa.</p>
                            <div class="hero-actions">
                                <a href="#menu" class="btn btn-gold-outline"><i class="bi bi-book me-2"></i>VER MENÚ</a>
                                <a href="#reservas" class="btn btn-dark-gold"><i class="bi bi-calendar3 me-2"></i>RESERVAR MESA</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="carousel-item" style="--hero-img: url('https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1920&q=80');">
                    <div class="hero-overlay">
                        <div class="container hero-copy">
                            <p class="hero-kicker">UNA MESA EN MIRAFLORES</p>
                            <h1>El ritual de <em>compartir</em></h1>
                            <p class="hero-lead">Ambiente íntimo, carta de autor y una cava pensada para maridar cada plato de la casa.</p>
                            <div class="hero-actions">
                                <a href="#menu" class="btn btn-gold-outline"><i class="bi bi-book me-2"></i>VER MENÚ</a>
                                <a href="#reservas" class="btn btn-dark-gold"><i class="bi bi-calendar3 me-2"></i>RESERVAR MESA</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="carousel-item" style="--hero-img: url('https://images.unsplash.com/photo-1559339352-11d035aa65de?auto=format&fit=crop&w=1920&q=80');">
                    <div class="hero-overlay">
                        <div class="container hero-copy">
                            <p class="hero-kicker">DEL MAR A LA MESA</p>
                            <h1>Frescura que se <em>nota</em></h1>
                            <p class="hero-lead">Ceviches, tiraditos y pescados del día. La costa peruana, con la precisión de nuestra cocina.</p>
                            <div class="hero-actions">
                                <a href="#menu" class="btn btn-gold-outline"><i class="bi bi-book me-2"></i>VER MENÚ</a>
                                <a href="#reservas" class="btn btn-dark-gold"><i class="bi bi-calendar3 me-2"></i>RESERVAR MESA</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
                <span class="hero-arrow"><i class="bi bi-chevron-left"></i></span>
                <span class="visually-hidden">Anterior</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
                <span class="hero-arrow"><i class="bi bi-chevron-right"></i></span>
                <span class="visually-hidden">Siguiente</span>
            </button>
            <div class="hero-counters">
                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active">01</button>
                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1">02</button>
                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2">03</button>
            </div>
        </div>
    </section>

    <section class="features-bar" id="nosotros">
        <div class="container">
            <div class="row g-4 text-center">
                <div class="col-6 col-lg-3">
                    <div class="feature-item">
                        <span class="feature-icon"><i class="bi bi-leaf"></i></span>
                        <h3>Ingredientes Frescos</h3>
                        <p>Mercado de la mañana y pescado del día en cada servicio.</p>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="feature-item">
                        <span class="feature-icon"><i class="bi bi-person-badge"></i></span>
                        <h3>Chefs Expertos</h3>
                        <p>Cocina de autor con raíces peruanas y técnica contemporánea.</p>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="feature-item">
                        <span class="feature-icon"><i class="bi bi-lamp"></i></span>
                        <h3>Ambiente Acogedor</h3>
                        <p>Luz baja, mesa larga y un ritmo pensado para quedarse.</p>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="feature-item">
                        <span class="feature-icon"><i class="bi bi-award"></i></span>
                        <h3>Excelente Servicio</h3>
                        <p>Atención cercana, precisa y sin interrupciones innecesarias.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="menu-section" id="menu">
        <div class="container">
            <div class="section-heading text-center">
                <p class="eyebrow">NUESTRO MENÚ</p>
                <h2>Platos que enamoran</h2>
            </div>
            <div class="row g-4">
                <?php foreach ($platos as $plato): ?>
                    <div class="col-md-6 col-xl-3">
                        <article class="dish-card" role="button" tabindex="0" data-plato-id="<?= (int) $plato['id'] ?>">
                            <div class="dish-card-img">
                                <img src="<?= h($plato['imagen']) ?>" alt="<?= h($plato['nombre']) ?>">
                            </div>
                            <div class="dish-card-body">
                                <h3><?= h($plato['nombre']) ?></h3>
                                <p><?= h($plato['descripcion_corta']) ?></p>
                                <span class="price"><?= formatearPrecio($plato['precio']) ?></span>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-5">
                <a href="#menu" class="btn btn-dark-wide" id="btnVerMenu">
                    VER MENÚ COMPLETO <i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>

    <section class="reserve-section" id="reservas">
        <div class="reserve-overlay">
            <div class="container">
                <div class="section-heading text-center light">
                    <p class="eyebrow">RESERVA TU MESA</p>
                    <h2>Vive una experiencia inolvidable.</h2>
                </div>
                <?php if ($mensajeReserva): ?>
                    <div class="alert alert-<?= h($tipoMensaje) ?> col-lg-8 mx-auto"><?= h($mensajeReserva) ?></div>
                <?php endif; ?>
                <form method="post" class="reserve-form" id="formReserva">
                    <input type="hidden" name="accion" value="reservar">
                    <div class="reserve-bar">
                        <label>
                            <span><i class="bi bi-calendar3"></i> Fecha</span>
                            <input type="date" name="fecha" required min="<?= date('Y-m-d') ?>">
                        </label>
                        <label>
                            <span><i class="bi bi-clock"></i> Hora</span>
                            <input type="time" name="hora" required value="19:30">
                        </label>
                        <label>
                            <span><i class="bi bi-people"></i> Personas</span>
                            <select name="personas" required>
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?= $i ?>" <?= $i === 2 ? 'selected' : '' ?>><?= $i ?> <?= $i === 1 ? 'persona' : 'personas' ?></option>
                                <?php endfor; ?>
                            </select>
                        </label>
                        <label>
                            <span><i class="bi bi-person"></i> Nombre</span>
                            <input type="text" name="nombre" placeholder="Tu nombre" required>
                        </label>
                        <button type="submit" class="btn btn-gold btn-reserve-now">RESERVAR AHORA</button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <section class="gallery-section" id="galeria">
        <div class="container">
            <div class="section-heading text-center">
                <p class="eyebrow">GALERÍA</p>
                <h2>Momentos que inspiran</h2>
            </div>
            <div class="gallery-grid">
                <figure><img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=900&q=80" alt="Interior del restaurante"></figure>
                <figure><img src="https://images.unsplash.com/photo-1514362545857-3bc16c4c7d1b?auto=format&fit=crop&w=900&q=80" alt="Cócteles de la barra"></figure>
                <figure><img src="https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=900&q=80" alt="Plato principal"></figure>
                <figure><img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=900&q=80" alt="Mesa servida"></figure>
                <figure><img src="https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=900&q=80" alt="Postre de chocolate"></figure>
            </div>
            <div class="text-center mt-5">
                <a class="btn btn-dark-wide" href="https://instagram.com" target="_blank" rel="noopener">
                    <i class="bi bi-instagram me-2"></i>VER MÁS EN INSTAGRAM
                </a>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
