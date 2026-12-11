<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db_functions.php';
iniciarSesion();
requerirSesionAdmin();

$adminActivo = 'dashboard';
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string) ($_POST['accion'] ?? '');

    if (!csrfValido($_POST['csrf'] ?? null)) {
        http_response_code(403);
        if ($accion === 'toggle_plato') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'mensaje' => 'Token CSRF inválido'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exit('Solicitud no válida. Recarga la página.');
    }

    if ($accion === 'toggle_plato') {
        header('Content-Type: application/json; charset=utf-8');
        $id = (int) ($_POST['id'] ?? 0);
        $activo = (int) ($_POST['activo'] ?? 0);
        $ok = $id > 0 && cambiarEstadoPlato($pdo, $id, $activo ? 1 : 0);
        echo json_encode(['ok' => $ok], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($accion === 'crear_plato') {
        $ok = crearPlato($pdo, [
            'categoria_id'       => $_POST['categoria_id'] ?? 1,
            'nombre'             => trim((string) ($_POST['nombre'] ?? '')),
            'descripcion'        => trim((string) ($_POST['descripcion'] ?? '')),
            'descripcion_corta'  => trim((string) ($_POST['descripcion_corta'] ?? '')),
            'ingredientes'       => trim((string) ($_POST['ingredientes'] ?? '')),
            'tiempo_preparacion' => trim((string) ($_POST['tiempo_preparacion'] ?? '20 minutos')),
            'precio'             => $_POST['precio'] ?? 0,
            'imagen'             => trim((string) ($_POST['imagen'] ?? 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80')),
            'destacado'          => !empty($_POST['destacado']),
        ]);
        $flash = $ok ? 'Plato agregado correctamente.' : 'No se pudo agregar el plato.';
    }
}

$metricas   = obtenerMetricasDashboard($pdo);
$ventas7    = obtenerVentas7Dias($pdo);
$pedidos    = obtenerPedidosRecientes($pdo, 5);
$destacados = obtenerPlatosDestacados($pdo, 8);
$categorias = obtenerCategorias($pdo, false);
$reservas   = obtenerReservas($pdo, 8);
$usuarios   = $pdo->query('SELECT id, nombre, email, rol, created_at FROM usuarios ORDER BY id')->fetchAll();

require __DIR__ . '/includes/header_admin.php';
?>

<?php if ($flash): ?>
    <div class="alert alert-success"><?= h($flash) ?></div>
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
                <?= tendenciaHtml((int) $metricas['reservas_var']) ?>
            </div>
            <div class="kpi-icon"><i class="bi bi-people"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card d-flex justify-content-between">
            <div>
                <div class="label">PLATOS ACTIVOS</div>
                <div class="value"><?= (int) $metricas['platos_activos'] ?></div>
                <a href="#platos" class="small" style="color:#c59d5f">Ver menú</a>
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
                        <div><span class="<?= h($clase) ?>"><?= h($etiqueta) ?></span></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8" id="platos">
        <div class="panel-card">
            <div class="panel-head">
                <h2>Platos destacados</h2>
                <button class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoPlato">+ Agregar plato</button>
            </div>
            <div class="row g-3">
                <?php foreach ($destacados as $plato): ?>
                    <div class="col-sm-6 col-xl-3">
                        <article class="feat-dish">
                            <img src="<?= h($plato['imagen']) ?>" alt="<?= h($plato['nombre']) ?>">
                            <div class="pad">
                                <h3><?= h($plato['nombre']) ?></h3>
                                <small class="text-muted"><?= h($plato['categoria']) ?></small>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <strong style="color:#c59d5f"><?= formatearPrecio($plato['precio']) ?></strong>
                                    <label class="switch mb-0" title="Activar / desactivar">
                                        <input type="checkbox" class="js-toggle-plato" data-id="<?= (int) $plato['id'] ?>" <?= (int) $plato['activo'] === 1 ? 'checked' : '' ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                                <small class="js-estado-label" style="color:#2f9e6b"><?= (int) $plato['activo'] === 1 ? 'Activo' : 'Inactivo' ?></small>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4" id="categorias">
        <div class="panel-card">
            <div class="panel-head">
                <h2>Categorías</h2>
                <button class="btn btn-dark btn-sm" type="button" disabled>+ Nueva categoría</button>
            </div>
            <?php foreach ($categorias as $cat): ?>
                <div class="cat-row">
                    <i class="bi <?= h($cat['icono']) ?>"></i>
                    <div class="flex-grow-1">
                        <strong><?= h($cat['nombre']) ?></strong>
                        <div class="text-muted small"><?= (int) $cat['total_platos'] ?> platos</div>
                    </div>
                    <span class="<?= (int) $cat['activa'] ? 'badge-ok' : 'badge-off' ?>">
                        <?= (int) $cat['activa'] ? 'Activa' : 'Inactiva' ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-4" id="reservas">
    <div class="col-lg-8">
        <div class="panel-card">
            <div class="panel-head"><h2>Reservas</h2></div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Personas</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($reservas as $r): ?>
                        <tr>
                            <td><?= h($r['nombre']) ?></td>
                            <td><?= h($r['fecha']) ?></td>
                            <td><?= substr((string) $r['hora'], 0, 5) ?></td>
                            <td><?= (int) $r['personas'] ?></td>
                            <td><span class="badge-muted"><?= h($r['estado']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4" id="usuarios">
        <div class="panel-card">
            <div class="panel-head"><h2>Usuarios</h2></div>
            <?php foreach ($usuarios as $u): ?>
                <div class="cat-row">
                    <div class="avatar"><?= h(strtoupper(substr($u['nombre'], 0, 1))) ?></div>
                    <div>
                        <strong><?= h($u['nombre']) ?></strong>
                        <div class="small text-muted"><?= h($u['email']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-3"><a class="quick-card" data-bs-toggle="modal" data-bs-target="#modalNuevoPlato" href="#"><i class="bi bi-plus-circle d-block mb-1"></i>Agregar plato</a></div>
    <div class="col-md-3"><a class="quick-card" href="#categorias"><i class="bi bi-tag d-block mb-1"></i>Nueva categoría</a></div>
    <div class="col-md-3"><a class="quick-card" href="#platos"><i class="bi bi-percent d-block mb-1"></i>Nueva promoción</a></div>
    <div class="col-md-3"><a class="quick-card" href="#reservas"><i class="bi bi-calendar2-check d-block mb-1"></i>Ver reservas</a></div>
</div>

<div class="modal fade" id="modalNuevoPlato" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            <div class="modal-header">
                <h5 class="modal-title">Agregar plato</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="accion" value="crear_plato">
                <?= campoCsrf() ?>
                <div class="mb-2">
                    <label class="form-label">Nombre</label>
                    <input class="form-control" name="nombre" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Categoría</label>
                    <select class="form-select" name="categoria_id">
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>"><?= h($cat['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Descripción corta</label>
                    <input class="form-control" name="descripcion_corta" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Descripción</label>
                    <textarea class="form-control" name="descripcion" rows="3" required></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label">Ingredientes</label>
                    <input class="form-control" name="ingredientes" required>
                </div>
                <div class="row">
                    <div class="col-6 mb-2">
                        <label class="form-label">Precio (S/)</label>
                        <input class="form-control" type="number" step="0.01" name="precio" required>
                    </div>
                    <div class="col-6 mb-2">
                        <label class="form-label">Tiempo</label>
                        <input class="form-control" name="tiempo_preparacion" value="25 minutos">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">URL de imagen</label>
                    <input class="form-control" name="imagen" placeholder="https://...">
                </div>
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="destacado" value="1" checked>
                    Destacado en la web
                </label>
            </div>
            <div class="modal-footer">
                <button class="btn btn-gold" type="submit">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
window.LABENITA_CHART = <?= json_encode($ventas7, JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php require __DIR__ . '/includes/footer_admin.php'; ?>
