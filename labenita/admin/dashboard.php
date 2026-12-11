<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db_functions.php';
requerirSesionAdmin();

$adminActivo = 'dashboard';
$adminTitulo = 'Dashboard';

$metricas    = obtenerMetricasDashboard($pdo);
$ventas7     = obtenerVentas7Dias($pdo);
$pedidos     = obtenerPedidosRecientes($pdo, 6);
$reservasHoy = obtenerReservasFiltradas($pdo, 'hoy');
$pendientes  = contarReservasPendientes($pdo);
$personasHoy = array_sum(array_map(
    static fn ($r) => $r['estado'] === 'cancelada' ? 0 : (int) $r['personas'],
    $reservasHoy
));
$horaActual  = date('H:i');

require __DIR__ . '/includes/header_admin.php';
?>

<?php if ($pendientes > 0): ?>
    <a class="pending-banner" href="reservas.php?f=pendientes">
        <i class="bi bi-hourglass-split"></i>
        <span>Tienes <strong><?= $pendientes ?> <?= $pendientes === 1 ? 'reserva' : 'reservas' ?> por confirmar</strong>. Confírmalas para que el cliente sepa que tiene mesa.</span>
        <span class="ms-auto">Revisar <i class="bi bi-arrow-right"></i></span>
    </a>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card d-flex justify-content-between">
            <div>
                <div class="label">VENTAS HOY</div>
                <div class="value"><?= formatearPrecio($metricas['ventas_hoy']) ?></div>
                <?= tendenciaHtml((int) $metricas['ventas_var']) ?>
            </div>
            <div class="kpi-icon"><i class="bi bi-coin"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card d-flex justify-content-between">
            <div>
                <div class="label">PEDIDOS HOY</div>
                <div class="value"><?= (int) $metricas['pedidos_hoy'] ?></div>
                <?= tendenciaHtml((int) $metricas['pedidos_var']) ?>
            </div>
            <div class="kpi-icon" style="background:#111;color:#fff"><i class="bi bi-bag"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card d-flex justify-content-between">
            <div>
                <div class="label">RESERVAS HOY</div>
                <div class="value"><?= (int) $metricas['reservas_hoy'] ?></div>
                <div class="trend trend-flat"><?= $personasHoy ?> personas esperadas</div>
            </div>
            <div class="kpi-icon"><i class="bi bi-people"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card d-flex justify-content-between">
            <div>
                <div class="label">PLATOS ACTIVOS</div>
                <div class="value"><?= (int) $metricas['platos_activos'] ?></div>
                <a href="platos.php" class="small" style="color:#c59d5f">Gestionar carta</a>
            </div>
            <div class="kpi-icon" style="background:#111;color:#fff"><i class="bi bi-egg-fried"></i></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7" id="ventas">
        <div class="panel-card">
            <div class="panel-head"><h2>Ventas de los últimos 7 días</h2></div>
            <canvas id="chartVentas" height="130"></canvas>
        </div>
    </div>
    <div class="col-lg-5" id="pedidos">
        <div class="panel-card">
            <div class="panel-head"><h2>Pedidos recientes</h2></div>
            <?php foreach ($pedidos as $pedido):
                [$etiqueta, $clase] = etiquetaEstadoPedido($pedido['estado']);
                $detalle = trim(($pedido['mesa'] ? 'Mesa ' . $pedido['mesa'] : $pedido['tipo']) . ' • ' . $pedido['tipo']);
                ?>
                <div class="order-row">
                    <img src="<?= h($pedido['imagen'] ?: 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=200&q=80') ?>" alt="">
                    <div class="meta">
                        <strong>#<?= (int) $pedido['numero'] ?></strong>
                        <span><?= h($detalle) ?></span>
                    </div>
                    <div class="text-end">
                        <strong><?= formatearPrecio($pedido['total']) ?></strong>
                        <div>
                            <select class="estado-select <?= h($clase) ?> js-estado-pedido" data-id="<?= (int) $pedido['id'] ?>" aria-label="Estado del pedido #<?= (int) $pedido['numero'] ?>">
                                <?php foreach (ESTADOS_PEDIDO as $est): [$etq] = etiquetaEstadoPedido($est); ?>
                                    <option value="<?= h($est) ?>" <?= $est === $pedido['estado'] ? 'selected' : '' ?>><?= h($etq) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="panel-card h-100">
            <div class="panel-head">
                <h2>Agenda de hoy <small class="text-muted fw-normal"><?= count($reservasHoy) ?> <?= count($reservasHoy) === 1 ? "reserva" : "reservas" ?> · <?= $personasHoy ?> personas</small></h2>
                <a class="btn btn-sm btn-outline-dark" href="reservas.php?f=hoy">Gestionar</a>
            </div>
            <?php if (!$reservasHoy): ?>
                <div class="empty-state"><i class="bi bi-calendar"></i><p>No hay reservas para hoy.</p></div>
            <?php endif; ?>
            <div class="agenda">
                <?php foreach ($reservasHoy as $r): [$etq, $clase] = etiquetaEstadoReserva($r['estado']);
                    $hora = substr((string) $r['hora'], 0, 5); ?>
                    <a class="agenda-row <?= $hora < $horaActual ? 'is-past' : '' ?> estado-<?= h($r['estado']) ?>" href="reservas.php?f=hoy#reserva-<?= (int) $r['id'] ?>">
                        <span class="agenda-time"><?= h($hora) ?></span>
                        <span class="agenda-name"><?= h($r['nombre']) ?>
                            <?php if ($r['mensaje'] && $r['mensaje'] !== 'Reserva desde el sitio público'): ?><small class="text-muted"> · <?= h($r['mensaje']) ?></small><?php endif; ?>
                        </span>
                        <span class="agenda-pax"><i class="bi bi-people"></i> <?= (int) $r['personas'] ?></span>
                        <span class="<?= h($clase) ?>"><?= h($etq) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="panel-card h-100">
            <div class="panel-head"><h2>Accesos rápidos</h2></div>
            <div class="quick-grid">
                <a class="quick-card" href="platos.php?nuevo=1"><i class="bi bi-plus-circle d-block mb-1"></i>Agregar plato</a>
                <a class="quick-card" href="reservas.php?f=pendientes"><i class="bi bi-hourglass-split d-block mb-1"></i>Por confirmar<?php if ($pendientes): ?> <span class="sidebar-badge"><?= $pendientes ?></span><?php endif; ?></a>
                <a class="quick-card" href="platos.php#categorias"><i class="bi bi-tags d-block mb-1"></i>Categorías</a>
                <a class="quick-card" href="../index.php" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right d-block mb-1"></i>Ver la web</a>
            </div>
        </div>
    </div>
</div>

<script>
window.LABENITA_CHART = <?= json_encode($ventas7, JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php require __DIR__ . '/includes/footer_admin.php'; ?>
