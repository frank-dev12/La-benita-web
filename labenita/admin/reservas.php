<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db_functions.php';
requerirSesionAdmin();

$adminActivo = 'reservas';
$adminTitulo = 'Reservas';

$filtros = [
    'hoy'        => ['Hoy', 'bi-sun'],
    'proximas'   => ['Próximas', 'bi-calendar-event'],
    'pendientes' => ['Por confirmar', 'bi-hourglass-split'],
    'pasadas'    => ['Pasadas', 'bi-clock-history'],
    'todas'      => ['Todas', 'bi-list-ul'],
];
$filtro = array_key_exists($_GET['f'] ?? '', $filtros) ? $_GET['f'] : 'proximas';
$buscar = trim((string) ($_GET['q'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $volver = 'reservas.php?' . http_build_query(['f' => $filtro, 'q' => $buscar ?: null]);
    if (!csrfValido($_POST['csrf'] ?? null)) {
        flash('danger', 'La sesión expiró. Vuelve a intentarlo.');
        redirigir($volver);
    }
    $id = (int) ($_POST['id'] ?? 0);
    $estado = (string) ($_POST['estado'] ?? '');
    $nombre = (string) ($_POST['nombre'] ?? 'la reserva');
    if ($id > 0 && cambiarEstadoReserva($pdo, $id, $estado)) {
        [$etq] = etiquetaEstadoReserva($estado);
        flash('success', "Reserva de {$nombre}: " . mb_strtolower($etq) . '.');
    } else {
        flash('danger', 'No se pudo actualizar la reserva.');
    }
    redirigir($volver . '#reserva-' . $id);
}

$conteos = contarReservasPorFiltro($pdo);
$reservas = obtenerReservasFiltradas($pdo, $filtro, $buscar);

// Agrupar por fecha para una lectura tipo agenda.
$porDia = [];
$personasPorDia = [];
foreach ($reservas as $r) {
    $porDia[$r['fecha']][] = $r;
    if ($r['estado'] !== 'cancelada') {
        $personasPorDia[$r['fecha']] = ($personasPorDia[$r['fecha']] ?? 0) + (int) $r['personas'];
    }
}

/** Acciones disponibles según el estado actual. */
$accionesPara = static fn (string $estado): array => match ($estado) {
    'pendiente'  => [['confirmada', 'Confirmar', 'btn-success', 'bi-check2'], ['cancelada', 'Cancelar', 'btn-outline-danger', 'bi-x']],
    'confirmada' => [['atendida', 'Atendida', 'btn-dark', 'bi-person-check'], ['cancelada', 'Cancelar', 'btn-outline-danger', 'bi-x']],
    'cancelada'  => [['pendiente', 'Reabrir', 'btn-outline-secondary', 'bi-arrow-counterclockwise']],
    'atendida'   => [],
    default      => [],
};

require __DIR__ . '/includes/header_admin.php';
?>

<div class="panel-card">
    <div class="res-toolbar">
        <nav class="res-tabs" aria-label="Filtrar reservas">
            <?php foreach ($filtros as $clave => [$texto, $icono]): ?>
                <a href="?<?= h(http_build_query(['f' => $clave, 'q' => $buscar ?: null])) ?>"
                   class="res-tab <?= $filtro === $clave ? 'active' : '' ?> <?= $clave === 'pendientes' && ($conteos['pendientes'] ?? 0) > 0 ? 'has-alert' : '' ?>"
                   <?= $filtro === $clave ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= h($icono) ?>"></i> <?= h($texto) ?>
                    <span class="count"><?= (int) ($conteos[$clave] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <form class="tool-search" method="get" role="search">
            <input type="hidden" name="f" value="<?= h($filtro) ?>">
            <i class="bi bi-search"></i>
            <input type="search" name="q" value="<?= h($buscar) ?>" placeholder="Nombre, teléfono o correo" aria-label="Buscar reservas">
        </form>
    </div>

    <?php if (!$reservas): ?>
        <div class="empty-state">
            <i class="bi bi-calendar-x"></i>
            <p>No hay reservas <?= $buscar !== '' ? 'que coincidan con «' . h($buscar) . '»' : 'en esta vista' ?>.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($porDia as $fecha => $lista): ?>
        <section class="res-day">
            <header class="res-day-head">
                <h3><?= h(ucfirst(fechaAmigable($fecha))) ?> <small><?= h((new DateTimeImmutable($fecha))->format('d/m/Y')) ?></small></h3>
                <span class="text-muted small"><?= count($lista) ?> <?= count($lista) === 1 ? "reserva" : "reservas" ?> · <?= (int) ($personasPorDia[$fecha] ?? 0) ?> personas</span>
            </header>
            <?php foreach ($lista as $r):
                [$etq, $clase] = etiquetaEstadoReserva($r['estado']);
                $wa = enlaceWhatsapp($r['telefono'], "Hola {$r['nombre']}, te escribimos de La Benita para confirmar tu reserva del "
                    . (new DateTimeImmutable($r['fecha']))->format('d/m') . ' a las ' . substr((string) $r['hora'], 0, 5)
                    . " para {$r['personas']} personas.");
                ?>
                <article class="res-row estado-<?= h($r['estado']) ?>" id="reserva-<?= (int) $r['id'] ?>">
                    <div class="res-time"><?= substr((string) $r['hora'], 0, 5) ?></div>
                    <div class="res-info">
                        <strong><?= h($r['nombre']) ?></strong>
                        <span class="<?= h($clase) ?> ms-1"><?= h($etq) ?></span>
                        <div class="res-meta">
                            <span><i class="bi bi-people"></i> <?= (int) $r['personas'] ?> pers.</span>
                            <?php if ($r['telefono']): ?>
                                <a href="tel:<?= h(preg_replace('/[^\d+]/', '', $r['telefono'])) ?>"><i class="bi bi-telephone"></i> <?= h($r['telefono']) ?></a>
                            <?php endif; ?>
                            <?php if ($r['email']): ?>
                                <a href="mailto:<?= h($r['email']) ?>"><i class="bi bi-envelope"></i> <?= h($r['email']) ?></a>
                            <?php endif; ?>
                        </div>
                        <?php if ($r['mensaje'] && $r['mensaje'] !== 'Reserva desde el sitio público'): ?>
                            <div class="res-note"><i class="bi bi-chat-left-text"></i> <?= h($r['mensaje']) ?></div>
                        <?php elseif ($r['mensaje']): ?>
                            <div class="res-source"><i class="bi bi-globe"></i> Desde la web</div>
                        <?php endif; ?>
                    </div>
                    <div class="res-actions">
                        <?php if ($wa): ?>
                            <a class="btn btn-sm btn-wa" href="<?= h($wa) ?>" target="_blank" rel="noopener" title="Escribir por WhatsApp">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        <?php endif; ?>
                        <?php foreach ($accionesPara($r['estado']) as [$nuevo, $texto, $btn, $ico]): ?>
                            <form method="post" class="d-inline" <?= $nuevo === 'cancelada' ? 'data-confirmar="¿Cancelar la reserva de ' . h($r['nombre']) . '?"' : '' ?>>
                                <?= campoCsrf() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="estado" value="<?= h($nuevo) ?>">
                                <input type="hidden" name="nombre" value="<?= h($r['nombre']) ?>">
                                <button class="btn btn-sm <?= h($btn) ?>" type="submit"><i class="bi <?= h($ico) ?>"></i> <?= h($texto) ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer_admin.php'; ?>
