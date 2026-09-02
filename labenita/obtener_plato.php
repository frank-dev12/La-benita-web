<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/db_functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Debe indicar un ID de plato válido.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$plato = obtenerPlatoPorId($pdo, $id);

if (!$plato) {
    http_response_code(404);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Plato no encontrado.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'ok'    => true,
    'plato' => [
        'id'                 => (int) $plato['id'],
        'nombre'             => $plato['nombre'],
        'descripcion'        => $plato['descripcion'],
        'descripcion_corta'  => $plato['descripcion_corta'],
        'ingredientes'       => $plato['ingredientes'],
        'tiempo_preparacion' => $plato['tiempo_preparacion'],
        'precio'             => (float) $plato['precio'],
        'precio_formato'     => formatearPrecio($plato['precio']),
        'imagen'             => $plato['imagen'],
        'categoria'          => $plato['categoria'],
        'activo'             => (int) $plato['activo'] === 1,
        'destacado'          => (int) $plato['destacado'] === 1,
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
