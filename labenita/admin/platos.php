<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db_functions.php';
requerirSesionAdmin();

$adminActivo = 'platos';
$adminTitulo = 'Platos y categorías';

$formError = null;   // errores del último envío (se reabre el modal con los datos)
$formDatos = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        flash('danger', 'La sesión expiró. Vuelve a intentarlo.');
        redirigir('platos.php');
    }

    $accion = (string) ($_POST['accion'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($accion === 'guardar_plato') {
        [$datos, $errores] = validarPlato($pdo, $_POST);
        if ($errores) {
            $formError = $errores;
            $formDatos = $datos + ['id' => $id];
        } else {
            $ok = $id > 0 ? actualizarPlato($pdo, $id, $datos) : crearPlato($pdo, $datos);
            flash($ok ? 'success' : 'danger', $ok
                ? ($id > 0 ? "«{$datos['nombre']}» se actualizó." : "«{$datos['nombre']}» se agregó a la carta.")
                : 'No se pudo guardar el plato.');
            redirigir('platos.php');
        }
    }
}

$platos = obtenerPlatos($pdo);
$categorias = obtenerCategorias($pdo, false);
$totales = ['todos' => count($platos), 'activos' => 0, 'inactivos' => 0, 'destacados' => 0];
foreach ($platos as $p) {
    $totales[(int) $p['activo'] ? 'activos' : 'inactivos']++;
    if ((int) $p['destacado']) {
        $totales['destacados']++;
    }
}

require __DIR__ . '/includes/header_admin.php';
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="mini-stat"><span>Total</span><strong><?= $totales['todos'] ?></strong></div></div>
    <div class="col-6 col-xl-3"><div class="mini-stat ok"><span>Activos en la web</span><strong id="statActivos"><?= $totales['activos'] ?></strong></div></div>
    <div class="col-6 col-xl-3"><div class="mini-stat off"><span>Inactivos</span><strong id="statInactivos"><?= $totales['inactivos'] ?></strong></div></div>
    <div class="col-6 col-xl-3"><div class="mini-stat gold"><span>Destacados en portada</span><strong id="statDestacados"><?= $totales['destacados'] ?></strong></div></div>
</div>

<div class="panel-card mb-4">
    <div class="panel-head flex-wrap gap-2">
        <h2>Carta</h2>
        <button class="btn btn-dark btn-sm" type="button" id="btnNuevoPlato">
            <i class="bi bi-plus-lg me-1"></i>Agregar plato
        </button>
    </div>

    <div class="table-tools">
        <label class="tool-search">
            <i class="bi bi-search"></i>
            <input type="search" id="filtroTexto" placeholder="Buscar por nombre…" aria-label="Buscar plato">
        </label>
        <select class="form-select form-select-sm" id="filtroCategoria" aria-label="Filtrar por categoría">
            <option value="">Todas las categorías</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= h($c['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-select form-select-sm" id="filtroEstado" aria-label="Filtrar por estado">
            <option value="">Todos los estados</option>
            <option value="activo">Solo activos</option>
            <option value="inactivo">Solo inactivos</option>
            <option value="destacado">Solo destacados</option>
        </select>
        <span class="text-muted small ms-auto" id="contadorPlatos"><?= count($platos) ?> platos</span>
    </div>

    <div class="table-responsive">
        <table class="table align-middle admin-table" id="tablaPlatos">
            <thead>
                <tr>
                    <th>Plato</th>
                    <th>Categoría</th>
                    <th class="text-end">Precio</th>
                    <th class="text-center">Destacado</th>
                    <th class="text-center">Activo</th>
                    <th class="text-end"><span class="visually-hidden">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($platos as $p):
                $json = [
                    'id' => (int) $p['id'], 'categoria_id' => (int) $p['categoria_id'], 'nombre' => $p['nombre'],
                    'descripcion' => $p['descripcion'], 'descripcion_corta' => $p['descripcion_corta'],
                    'ingredientes' => $p['ingredientes'], 'tiempo_preparacion' => $p['tiempo_preparacion'],
                    'precio' => $p['precio'], 'imagen' => $p['imagen'],
                    'destacado' => (int) $p['destacado'] === 1, 'activo' => (int) $p['activo'] === 1,
                ];
                ?>
                <tr data-nombre="<?= h(mb_strtolower($p['nombre'])) ?>" data-cat="<?= (int) $p['categoria_id'] ?>"
                    data-activo="<?= (int) $p['activo'] ?>" data-destacado="<?= (int) $p['destacado'] ?>"
                    class="<?= (int) $p['activo'] ? '' : 'is-off' ?>">
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img class="thumb" src="<?= h($p['imagen']) ?>" alt="" loading="lazy">
                            <div>
                                <strong><?= h($p['nombre']) ?></strong>
                                <div class="small text-muted text-truncate" style="max-width:320px"><?= h($p['descripcion_corta']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= h($p['categoria']) ?></td>
                    <td class="text-end fw-semibold"><?= formatearPrecio($p['precio']) ?></td>
                    <td class="text-center">
                        <button type="button" class="star-toggle js-toggle" data-accion="toggle_destacado" data-id="<?= (int) $p['id'] ?>"
                                aria-pressed="<?= (int) $p['destacado'] ? 'true' : 'false' ?>" title="Mostrar en la portada">
                            <i class="bi <?= (int) $p['destacado'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                        </button>
                    </td>
                    <td class="text-center">
                        <label class="switch mb-0" title="Visible en la web">
                            <input type="checkbox" class="js-toggle" data-accion="toggle_plato" data-id="<?= (int) $p['id'] ?>" <?= (int) $p['activo'] ? 'checked' : '' ?>>
                            <span class="slider"></span>
                            <span class="visually-hidden">Activo</span>
                        </label>
                    </td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-dark js-editar" data-plato="<?= h(json_encode($json, JSON_UNESCAPED_UNICODE)) ?>">
                            <i class="bi bi-pencil"></i><span class="d-none d-md-inline ms-1">Editar</span>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="text-center text-muted py-4 mb-0" id="sinResultados" hidden>No hay platos con esos filtros.</p>
    </div>
</div>

<div class="panel-card" id="categorias">
    <div class="panel-head"><h2>Categorías</h2></div>
    <p class="small text-muted mt-n2">Desactivar una categoría la oculta de la carta pública junto con todos sus platos.</p>
    <div class="row g-3">
        <?php foreach ($categorias as $cat): ?>
            <div class="col-sm-6 col-xl-4">
                <div class="cat-row cat-card">
                    <i class="bi <?= h($cat['icono']) ?>"></i>
                    <div class="flex-grow-1">
                        <strong><?= h($cat['nombre']) ?></strong>
                        <div class="text-muted small"><?= (int) $cat['total_platos'] ?> platos activos</div>
                    </div>
                    <label class="switch mb-0" title="Categoría visible en la web">
                        <input type="checkbox" class="js-toggle" data-accion="toggle_categoria" data-id="<?= (int) $cat['id'] ?>" <?= (int) $cat['activa'] ? 'checked' : '' ?>>
                        <span class="slider"></span>
                        <span class="visually-hidden">Activa</span>
                    </label>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="modal fade" id="modalPlatoForm" tabindex="-1" aria-hidden="true" aria-labelledby="modalPlatoTitulo">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" method="post" id="formPlato" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="modalPlatoTitulo">Agregar plato</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="accion" value="guardar_plato">
                <input type="hidden" name="id" value="0">
                <?= campoCsrf() ?>
                <?php if ($formError): ?>
                    <div class="alert alert-danger py-2" id="erroresPlato">
                        <ul class="mb-0 ps-3"><?php foreach ($formError as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <div class="row g-3">
                    <div class="col-md-8">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label" for="fNombre">Nombre *</label>
                                <input class="form-control" id="fNombre" name="nombre" required minlength="3" maxlength="160">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label" for="fCategoria">Categoría *</label>
                                <select class="form-select" id="fCategoria" name="categoria_id" required>
                                    <?php foreach ($categorias as $cat): ?>
                                        <option value="<?= (int) $cat['id'] ?>"><?= h($cat['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="fCorta">Descripción corta * <small class="text-muted">(aparece en la carta)</small></label>
                                <input class="form-control" id="fCorta" name="descripcion_corta" required maxlength="255">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="fDesc">Descripción completa *</label>
                                <textarea class="form-control" id="fDesc" name="descripcion" rows="3" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="fIng">Ingredientes principales</label>
                                <input class="form-control" id="fIng" name="ingredientes" placeholder="Separados por comas">
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="fPrecio">Precio (S/) *</label>
                                <input class="form-control" id="fPrecio" type="number" step="0.10" min="0.10" max="9999" name="precio" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="fTiempo">Tiempo de preparación</label>
                                <input class="form-control" id="fTiempo" name="tiempo_preparacion" placeholder="25 minutos">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="fImagen">URL de imagen</label>
                        <input class="form-control" id="fImagen" name="imagen" type="url" placeholder="https://…">
                        <div class="img-preview mt-2" id="imgPreview"><span>Vista previa</span><img alt="" hidden></div>
                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="fDestacado" name="destacado" value="1">
                            <label class="form-check-label" for="fDestacado">Destacado en la portada</label>
                        </div>
                        <div class="form-check form-switch mt-2">
                            <input type="hidden" name="activo" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="fActivo" name="activo" value="1" checked>
                            <label class="form-check-label" for="fActivo">Visible en la web</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-gold" type="submit"><i class="bi bi-check2 me-1"></i>Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
window.LABENITA_PLATO_ERROR = <?= $formDatos ? json_encode($formDatos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) : 'null' ?>;
</script>
<?php require __DIR__ . '/includes/footer_admin.php'; ?>
