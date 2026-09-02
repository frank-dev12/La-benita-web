<?php
/**
 * Conexión PDO a MySQL (labenita_db) con UTF-8 y manejo de errores.
 */

declare(strict_types=1);

$dbHost = getenv('LABENITA_DB_HOST') ?: 'localhost';
$dbName = getenv('LABENITA_DB_NAME') ?: 'labenita_db';
$dbUser = getenv('LABENITA_DB_USER') ?: 'root';
$dbPass = getenv('LABENITA_DB_PASS') !== false ? getenv('LABENITA_DB_PASS') : '';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $opciones);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (PDOException $e) {
    error_log('La Benita DB: ' . $e->getMessage());

    $esAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && strpos((string) $_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

    if ($esAjax) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'      => false,
            'mensaje' => 'No se pudo conectar a la base de datos. Verifique conexion.php e importe schema.sql.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Error de conexión</title></head><body>';
    echo '<h1>Error de conexión</h1>';
    echo '<p>No se pudo conectar a MySQL. Importe <code>schema.sql</code> y revise usuario/contraseña en <code>conexion.php</code>.</p>';
    echo '</body></html>';
    exit;
}
