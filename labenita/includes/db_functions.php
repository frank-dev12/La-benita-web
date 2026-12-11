<?php

declare(strict_types=1);

require_once __DIR__ . '/../conexion.php';

function h(?string $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function iniciarSesion(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
        ]);
    }
}

/** Token anti-CSRF por sesión. */
function tokenCsrf(): string
{
    iniciarSesion();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . h(tokenCsrf()) . '">';
}

function csrfValido(?string $token): bool
{
    iniciarSesion();

    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/**
 * Valida los datos de una reserva. Devuelve lista de errores (vacía si es válida).
 * Horario de atención: 12:00 – 23:00 (última reserva 22:00).
 */
function validarReserva(array $d): array
{
    $errores = [];

    if (mb_strlen($d['nombre']) < 2) {
        $errores[] = 'Indica tu nombre.';
    }
    if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $d['telefono'])) {
        $errores[] = 'Indica un teléfono válido para confirmar la reserva.';
    }

    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $d['fecha']);
    if (!$fecha || $fecha->format('Y-m-d') !== $d['fecha']) {
        $errores[] = 'La fecha no es válida.';
    } elseif ($fecha < new DateTimeImmutable('today')) {
        $errores[] = 'La fecha no puede ser anterior a hoy.';
    } elseif ($fecha > new DateTimeImmutable('today +90 days')) {
        $errores[] = 'Solo aceptamos reservas con hasta 90 días de anticipación.';
    }

    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $d['hora'])) {
        $errores[] = 'La hora no es válida.';
    } elseif ($d['hora'] < '12:00' || $d['hora'] > '22:00') {
        $errores[] = 'Reservamos entre las 12:00 y las 22:00.';
    } elseif ($fecha && $fecha->format('Y-m-d') === date('Y-m-d') && $d['hora'] <= date('H:i')) {
        $errores[] = 'Esa hora ya pasó; elige una hora posterior.';
    }

    if ($d['personas'] < 1 || $d['personas'] > 12) {
        $errores[] = 'Aceptamos reservas de 1 a 12 personas. Para grupos más grandes escríbenos por WhatsApp.';
    }

    return $errores;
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

function obtenerPlatos(PDO $pdo, ?int $limite = null, bool $soloActivos = false): array
{
    $sql = 'SELECT p.*, c.nombre AS categoria
            FROM platos p
            INNER JOIN categorias c ON c.id = p.categoria_id'
            . ($soloActivos ? ' WHERE p.activo = 1' : '') . '
            ORDER BY p.destacado DESC, p.id DESC';
    if ($limite !== null) {
        $sql .= ' LIMIT ' . (int) $limite;
    }

    return $pdo->query($sql)->fetchAll();
}

/** Carta pública: platos activos agrupados por categoría activa. */
function obtenerCartaPorCategoria(PDO $pdo): array
{
    $sql = 'SELECT p.id, p.nombre, p.descripcion_corta, p.precio, p.imagen, p.destacado,
                   c.id AS categoria_id, c.nombre AS categoria, c.icono
            FROM platos p
            INNER JOIN categorias c ON c.id = p.categoria_id
            WHERE p.activo = 1 AND c.activa = 1
            ORDER BY c.orden ASC, c.nombre ASC, p.destacado DESC, p.nombre ASC';
    $carta = [];
    foreach ($pdo->query($sql)->fetchAll() as $fila) {
        $cid = (int) $fila['categoria_id'];
        $carta[$cid] ??= ['nombre' => $fila['categoria'], 'icono' => $fila['icono'], 'platos' => []];
        $carta[$cid]['platos'][] = $fila;
    }

    return $carta;
}

function obtenerPlatoPorId(PDO $pdo, int $id, bool $soloActivos = false): ?array
{
    $sql = 'SELECT p.*, c.nombre AS categoria
            FROM platos p
            INNER JOIN categorias c ON c.id = p.categoria_id
            WHERE p.id = :id' . ($soloActivos ? ' AND p.activo = 1 AND c.activa = 1' : '') . '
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

const ADMIN_INACTIVIDAD_SEG = 1800; // 30 minutos

function requerirSesionAdmin(): void
{
    iniciarSesion();

    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }

    // Cierre automático por inactividad.
    $ultimo = (int) ($_SESSION['admin_ultimo_acceso'] ?? time());
    if (time() - $ultimo > ADMIN_INACTIVIDAD_SEG) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: login.php?expirada=1');
        exit;
    }
    $_SESSION['admin_ultimo_acceso'] = time();
}

/* ---------- Mensajes flash (Post/Redirect/Get) ---------- */

function flash(string $tipo, string $mensaje): void
{
    iniciarSesion();
    $_SESSION['flash'][] = [$tipo, $mensaje];
}

function tomarFlashes(): array
{
    iniciarSesion();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $f;
}

function redirigir(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

/* ---------- Límite de intentos de login (por IP) ---------- */

const LOGIN_MAX_INTENTOS = 5;
const LOGIN_BLOQUEO_SEG = 300;

function archivoIntentos(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');

    return sys_get_temp_dir() . '/labenita_login_' . hash('sha256', $ip) . '.json';
}

/** Segundos que quedan de bloqueo (0 si puede intentar). */
function segundosBloqueoLogin(): int
{
    $f = archivoIntentos();
    if (!is_file($f)) {
        return 0;
    }
    $d = json_decode((string) file_get_contents($f), true) ?: [];
    if (($d['intentos'] ?? 0) < LOGIN_MAX_INTENTOS) {
        return 0;
    }
    $resta = (int) ($d['desde'] ?? 0) + LOGIN_BLOQUEO_SEG - time();
    if ($resta <= 0) {
        @unlink($f);

        return 0;
    }

    return $resta;
}

function registrarLoginFallido(): void
{
    $f = archivoIntentos();
    $d = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
    $d['intentos'] = (int) ($d['intentos'] ?? 0) + 1;
    $d['desde'] = time();
    file_put_contents($f, json_encode($d), LOCK_EX);
}

function limpiarLoginFallidos(): void
{
    @unlink(archivoIntentos());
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

/** Indicador de tendencia con flecha y color según el signo. */
function tendenciaHtml(int $variacion): string
{
    if ($variacion > 0) {
        return '<div class="trend">↑ ' . $variacion . '% vs ayer</div>';
    }
    if ($variacion < 0) {
        return '<div class="trend trend-down">↓ ' . abs($variacion) . '% vs ayer</div>';
    }

    return '<div class="trend trend-flat">= igual que ayer</div>';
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

const ESTADOS_RESERVA = ['pendiente', 'confirmada', 'cancelada', 'atendida'];
const ESTADOS_PEDIDO = ['pendiente', 'en_preparacion', 'completado', 'cancelado'];

/**
 * Reservas filtradas: hoy | proximas | pendientes | pasadas | todas.
 */
function obtenerReservasFiltradas(PDO $pdo, string $filtro, string $buscar = ''): array
{
    $where = match ($filtro) {
        'hoy'        => 'fecha = CURDATE()',
        'proximas'   => "fecha >= CURDATE() AND estado IN ('pendiente','confirmada')",
        'pendientes' => "estado = 'pendiente' AND fecha >= CURDATE()",
        'pasadas'    => 'fecha < CURDATE()',
        default      => '1 = 1',
    };
    $orden = in_array($filtro, ['pasadas', 'todas'], true) ? 'fecha DESC, hora DESC' : 'fecha ASC, hora ASC';
    $params = [];
    if ($buscar !== '') {
        // PDO con prepares nativos no admite repetir un mismo marcador: uno por columna.
        $where .= ' AND (nombre LIKE :q1 OR telefono LIKE :q2 OR email LIKE :q3)';
        $like = '%' . addcslashes($buscar, '%_\\') . '%';
        $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
    }
    $stmt = $pdo->prepare("SELECT * FROM reservas WHERE {$where} ORDER BY {$orden} LIMIT 300");
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function contarReservasPorFiltro(PDO $pdo): array
{
    $fila = $pdo->query("SELECT
            SUM(fecha = CURDATE()) AS hoy,
            SUM(fecha >= CURDATE() AND estado IN ('pendiente','confirmada')) AS proximas,
            SUM(estado = 'pendiente' AND fecha >= CURDATE()) AS pendientes,
            SUM(fecha < CURDATE()) AS pasadas,
            COUNT(*) AS todas
        FROM reservas")->fetch();

    return array_map('intval', $fila ?: []);
}

function cambiarEstadoReserva(PDO $pdo, int $id, string $estado): bool
{
    if (!in_array($estado, ESTADOS_RESERVA, true)) {
        return false;
    }
    $stmt = $pdo->prepare('UPDATE reservas SET estado = :e WHERE id = :id');
    $stmt->execute([':e' => $estado, ':id' => $id]);

    return $stmt->rowCount() > 0;
}

function cambiarEstadoPedido(PDO $pdo, int $id, string $estado): bool
{
    if (!in_array($estado, ESTADOS_PEDIDO, true)) {
        return false;
    }
    $stmt = $pdo->prepare('UPDATE pedidos SET estado = :e WHERE id = :id');

    return $stmt->execute([':e' => $estado, ':id' => $id]);
}

/** Reservas pendientes de hoy en adelante (para la campana de avisos). */
function obtenerReservasPendientes(PDO $pdo, int $limite = 5): array
{
    $stmt = $pdo->prepare("SELECT * FROM reservas WHERE estado = 'pendiente' AND fecha >= CURDATE()
                           ORDER BY fecha ASC, hora ASC LIMIT :l");
    $stmt->bindValue(':l', $limite, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function contarReservasPendientes(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente' AND fecha >= CURDATE()")->fetchColumn();
}

function etiquetaEstadoReserva(string $estado): array
{
    return match ($estado) {
        'confirmada' => ['Confirmada', 'badge-ok'],
        'pendiente'  => ['Pendiente', 'badge-warn'],
        'cancelada'  => ['Cancelada', 'badge-off'],
        'atendida'   => ['Atendida', 'badge-muted'],
        default      => [ucfirst($estado), 'badge-muted'],
    };
}

/** Fecha legible: "Hoy", "Mañana" o "vie 12 dic". */
function fechaAmigable(string $fecha): string
{
    $d = new DateTimeImmutable($fecha);
    $hoy = new DateTimeImmutable('today');
    $diff = (int) $hoy->diff($d)->format('%r%a');
    if ($diff === 0) {
        return 'Hoy';
    }
    if ($diff === 1) {
        return 'Mañana';
    }
    if ($diff === -1) {
        return 'Ayer';
    }
    $dias = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    return $dias[(int) $d->format('w')] . ' ' . $d->format('j') . ' ' . $meses[(int) $d->format('n') - 1];
}

/** Enlace de WhatsApp para un teléfono peruano (agrega 51 si falta). */
function enlaceWhatsapp(?string $telefono, string $texto = ''): ?string
{
    $num = preg_replace('/\D+/', '', (string) $telefono);
    if ($num === '' || strlen($num) < 7) {
        return null;
    }
    if (strlen($num) === 9) {
        $num = '51' . $num;
    }

    return 'https://wa.me/' . $num . ($texto !== '' ? '?text=' . rawurlencode($texto) : '');
}

/**
 * Valida y normaliza los datos del formulario de plato.
 * Devuelve [datos, errores].
 */
function validarPlato(PDO $pdo, array $in): array
{
    $d = [
        'categoria_id'       => (int) ($in['categoria_id'] ?? 0),
        'nombre'             => trim((string) ($in['nombre'] ?? '')),
        'descripcion'        => trim((string) ($in['descripcion'] ?? '')),
        'descripcion_corta'  => trim((string) ($in['descripcion_corta'] ?? '')),
        'ingredientes'       => trim((string) ($in['ingredientes'] ?? '')),
        'tiempo_preparacion' => trim((string) ($in['tiempo_preparacion'] ?? '')) ?: '20 minutos',
        'precio'             => str_replace(',', '.', trim((string) ($in['precio'] ?? ''))),
        'imagen'             => trim((string) ($in['imagen'] ?? '')),
        'destacado'          => !empty($in['destacado']),
        'activo'             => !array_key_exists('activo', $in) || !empty($in['activo']),
    ];
    $e = [];

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM categorias WHERE id = :id');
    $stmt->execute([':id' => $d['categoria_id']]);
    if (!(int) $stmt->fetchColumn()) {
        $e[] = 'Elige una categoría válida.';
    }
    if (mb_strlen($d['nombre']) < 3 || mb_strlen($d['nombre']) > 160) {
        $e[] = 'El nombre debe tener entre 3 y 160 caracteres.';
    }
    if ($d['descripcion_corta'] === '' || mb_strlen($d['descripcion_corta']) > 255) {
        $e[] = 'La descripción corta es obligatoria (máx. 255 caracteres).';
    }
    if ($d['descripcion'] === '') {
        $e[] = 'La descripción es obligatoria.';
    }
    if (!is_numeric($d['precio']) || (float) $d['precio'] <= 0 || (float) $d['precio'] > 9999) {
        $e[] = 'El precio debe ser un número mayor que 0.';
    }
    if ($d['imagen'] === '') {
        $d['imagen'] = 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80';
    } elseif (!filter_var($d['imagen'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $d['imagen'])) {
        $e[] = 'La imagen debe ser una URL que empiece por http:// o https://.';
    }
    $d['precio'] = number_format((float) $d['precio'], 2, '.', '');

    return [$d, $e];
}

function actualizarPlato(PDO $pdo, int $id, array $d): bool
{
    $sql = 'UPDATE platos SET categoria_id = :categoria_id, nombre = :nombre, descripcion = :descripcion,
                descripcion_corta = :descripcion_corta, ingredientes = :ingredientes,
                tiempo_preparacion = :tiempo_preparacion, precio = :precio, imagen = :imagen,
                destacado = :destacado, activo = :activo
            WHERE id = :id';

    return $pdo->prepare($sql)->execute([
        ':categoria_id'       => $d['categoria_id'],
        ':nombre'             => $d['nombre'],
        ':descripcion'        => $d['descripcion'],
        ':descripcion_corta'  => $d['descripcion_corta'],
        ':ingredientes'       => $d['ingredientes'],
        ':tiempo_preparacion' => $d['tiempo_preparacion'],
        ':precio'             => $d['precio'],
        ':imagen'             => $d['imagen'],
        ':destacado'          => $d['destacado'] ? 1 : 0,
        ':activo'             => $d['activo'] ? 1 : 0,
        ':id'                 => $id,
    ]);
}

function cambiarDestacadoPlato(PDO $pdo, int $id, int $destacado): bool
{
    $stmt = $pdo->prepare('UPDATE platos SET destacado = :d WHERE id = :id');

    return $stmt->execute([':d' => $destacado, ':id' => $id]);
}

function cambiarEstadoCategoria(PDO $pdo, int $id, int $activa): bool
{
    $stmt = $pdo->prepare('UPDATE categorias SET activa = :a WHERE id = :id');

    return $stmt->execute([':a' => $activa, ':id' => $id]);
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
        ':activo'               => array_key_exists('activo', $datos) ? (!empty($datos['activo']) ? 1 : 0) : 1,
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
