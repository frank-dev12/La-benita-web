<?php
/**
 * Acciones AJAX del panel (requieren sesión de admin y token CSRF).
 * Responde siempre JSON: {ok: bool, mensaje?: string}
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db_functions.php';

header('Content-Type: application/json; charset=utf-8');
iniciarSesion();

$responder = static function (int $codigo, array $datos): never {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
};

if (empty($_SESSION['admin_id'])) {
    $responder(401, ['ok' => false, 'mensaje' => 'Tu sesión expiró. Recarga la página.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $responder(405, ['ok' => false, 'mensaje' => 'Método no permitido']);
}
if (!csrfValido($_POST['csrf'] ?? null)) {
    $responder(403, ['ok' => false, 'mensaje' => 'Token CSRF inválido. Recarga la página.']);
}
$_SESSION['admin_ultimo_acceso'] = time();

$accion = (string) ($_POST['accion'] ?? '');
$id = (int) ($_POST['id'] ?? 0);
$valor = (int) ($_POST['valor'] ?? 0) ? 1 : 0;

if ($id <= 0) {
    $responder(400, ['ok' => false, 'mensaje' => 'ID no válido']);
}

$ok = match ($accion) {
    'toggle_plato'     => cambiarEstadoPlato($pdo, $id, $valor),
    'toggle_destacado' => cambiarDestacadoPlato($pdo, $id, $valor),
    'toggle_categoria' => cambiarEstadoCategoria($pdo, $id, $valor),
    'estado_pedido'    => cambiarEstadoPedido($pdo, $id, (string) ($_POST['estado'] ?? '')),
    default            => null,
};

if ($ok === null) {
    $responder(400, ['ok' => false, 'mensaje' => 'Acción desconocida']);
}

$responder($ok ? 200 : 422, ['ok' => $ok, 'mensaje' => $ok ? 'Cambios guardados' : 'No se pudo guardar']);
