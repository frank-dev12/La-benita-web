<?php

declare(strict_types=1);

require_once __DIR__ . '/../conexion.php';

function h(?string $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatearPrecio(float|string $precio): string
{
    return 'S/ ' . number_format((float) $precio, 2, '.', ',');
}

function obtenerCategorias(PDO $pdo, bool $soloActivas = true): array
{
    $sql = 'SELECT c.*,
                   (SELECT COUNT(*) FROM platos p WHERE p.categoria_id = c.id AND p.activo = 1) AS total_platos
            FROM categorias c';
    if ($soloActivas) {
        $sql .= ' WHERE c.activa = 1';
    }
    $sql .= ' ORDER BY c.orden ASC, c.nombre ASC';

    return $pdo->query($sql)->fetchAll();
}

function obtenerPlatosDestacados(PDO $pdo, int $limite = 4): array
{
    $sql = 'SELECT p.*, c.nombre AS categoria
            FROM platos p
            INNER JOIN categorias c ON c.id = p.categoria_id
            WHERE p.activo = 1 AND p.destacado = 1
            ORDER BY p.id ASC
            LIMIT :limite';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function obtenerPlatos(PDO $pdo, ?int $limite = null): array
{
    $sql = 'SELECT p.*, c.nombre AS categoria
            FROM platos p
            INNER JOIN categorias c ON c.id = p.categoria_id
            ORDER BY p.destacado DESC, p.id DESC';
    if ($limite !== null) {
        $sql .= ' LIMIT ' . (int) $limite;
    }

    return $pdo->query($sql)->fetchAll();
}

function obtenerPlatoPorId(PDO $pdo, int $id): ?array
{
    $sql = 'SELECT p.*, c.nombre AS categoria
            FROM platos p
            INNER JOIN categorias c ON c.id = p.categoria_id
            WHERE p.id = :id
            LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $plato = $stmt->fetch();

    return $plato ?: null;
}

function crearReserva(PDO $pdo, array $datos): bool
{
    $sql = 'INSERT INTO reservas (nombre, telefono, email, fecha, hora, personas, estado, mensaje)
            VALUES (:nombre, :telefono, :email, :fecha, :hora, :personas, :estado, :mensaje)';
    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        ':nombre'   => $datos['nombre'],
        ':telefono' => $datos['telefono'] ?? null,
        ':email'    => $datos['email'] ?? null,
        ':fecha'    => $datos['fecha'],
        ':hora'     => $datos['hora'],
        ':personas' => (int) $datos['personas'],
        ':estado'   => 'pendiente',
        ':mensaje'  => $datos['mensaje'] ?? null,
    ]);
}

function autenticarUsuario(PDO $pdo, string $email, string $password): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($password, $usuario['password'])) {
        return null;
    }

    unset($usuario['password']);

    return $usuario;
}

function requerirSesionAdmin(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function obtenerMetricasDashboard(PDO $pdo): array
{
    $ventasHoy = (float) $pdo->query(
        "SELECT COALESCE(SUM(total), 0) FROM pedidos WHERE DATE(created_at) = CURDATE() AND estado <> 'cancelado'"
    )->fetchColumn();

    $pedidosHoy = (int) $pdo->query(
        'SELECT COUNT(*) FROM pedidos WHERE DATE(created_at) = CURDATE()'
    )->fetchColumn();

    $reservasHoy = (int) $pdo->query(
        'SELECT COUNT(*) FROM reservas WHERE fecha = CURDATE()'
    )->fetchColumn();

    $platosActivos = (int) $pdo->query(
        'SELECT COUNT(*) FROM platos WHERE activo = 1'
    )->fetchColumn();

    $ventasAyer = (float) $pdo->query(
        "SELECT COALESCE(SUM(total), 0) FROM pedidos WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND estado <> 'cancelado'"
    )->fetchColumn();

    $pedidosAyer = (int) $pdo->query(
        'SELECT COUNT(*) FROM pedidos WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)'
    )->fetchColumn();

    $reservasAyer = (int) $pdo->query(
        'SELECT COUNT(*) FROM reservas WHERE fecha = DATE_SUB(CURDATE(), INTERVAL 1 DAY)'
    )->fetchColumn();

    return [
        'ventas_hoy'     => $ventasHoy,
        'pedidos_hoy'    => $pedidosHoy,
        'reservas_hoy'   => $reservasHoy,
        'platos_activos' => $platosActivos,
        'ventas_var'     => porcentajeCambio($ventasHoy, $ventasAyer),
        'pedidos_var'    => porcentajeCambio($pedidosHoy, $pedidosAyer),
        'reservas_var'   => porcentajeCambio($reservasHoy, $reservasAyer),
    ];
}

function porcentajeCambio(float|int $hoy, float|int $ayer): int
{
    if ((float) $ayer === 0.0) {
        return $hoy > 0 ? 100 : 0;
    }

    return (int) round((($hoy - $ayer) / $ayer) * 100);
}

function obtenerVentas7Dias(PDO $pdo): array
{
    $sql = "SELECT DATE(created_at) AS dia, COALESCE(SUM(total), 0) AS total
            FROM pedidos
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
              AND estado <> 'cancelado'
            GROUP BY DATE(created_at)
            ORDER BY dia ASC";
    $filas = $pdo->query($sql)->fetchAll();
    $mapa = [];
    foreach ($filas as $fila) {
        $mapa[$fila['dia']] = (float) $fila['total'];
    }

    $etiquetas = [];
    $valores = [];
    for ($i = 6; $i >= 0; $i--) {
        $fecha = (new DateTimeImmutable())->modify("-{$i} day")->format('Y-m-d');
        $etiquetas[] = (new DateTimeImmutable($fecha))->format('d M');
        $valores[] = $mapa[$fecha] ?? 0;
    }

    return ['etiquetas' => $etiquetas, 'valores' => $valores];
}

function obtenerPedidosRecientes(PDO $pdo, int $limite = 5): array
{
    $stmt = $pdo->prepare(
        'SELECT * FROM pedidos ORDER BY created_at DESC, id DESC LIMIT :limite'
    );
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function obtenerReservas(PDO $pdo, int $limite = 10): array
{
    $stmt = $pdo->prepare('SELECT * FROM reservas ORDER BY fecha DESC, hora DESC LIMIT :limite');
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function cambiarEstadoPlato(PDO $pdo, int $id, int $activo): bool
{
    $stmt = $pdo->prepare('UPDATE platos SET activo = :activo WHERE id = :id');

    return $stmt->execute([':activo' => $activo, ':id' => $id]);
}

function crearPlato(PDO $pdo, array $datos): bool
{
    $sql = 'INSERT INTO platos
            (categoria_id, nombre, descripcion, descripcion_corta, ingredientes, tiempo_preparacion, precio, imagen, destacado, activo)
            VALUES
            (:categoria_id, :nombre, :descripcion, :descripcion_corta, :ingredientes, :tiempo_preparacion, :precio, :imagen, :destacado, :activo)';
    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        ':categoria_id'         => (int) $datos['categoria_id'],
        ':nombre'               => $datos['nombre'],
        ':descripcion'          => $datos['descripcion'],
        ':descripcion_corta'    => $datos['descripcion_corta'],
        ':ingredientes'         => $datos['ingredientes'],
        ':tiempo_preparacion'   => $datos['tiempo_preparacion'],
        ':precio'               => $datos['precio'],
        ':imagen'               => $datos['imagen'],
        ':destacado'            => !empty($datos['destacado']) ? 1 : 0,
        ':activo'               => 1,
    ]);
}

function etiquetaEstadoPedido(string $estado): array
{
    return match ($estado) {
        'completado'      => ['Completado', 'badge-ok'],
        'en_preparacion'  => ['En preparación', 'badge-warn'],
        'pendiente'       => ['Pendiente', 'badge-muted'],
        'cancelado'       => ['Cancelado', 'badge-off'],
        default           => [ucfirst($estado), 'badge-muted'],
    };
}
