<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_login();

$categorias = load_categorias();

api_response([
    'ok' => true,
    'count' => count($categorias),
    'data' => array_map(static fn(array $categoria): array => [
        'id' => (int)$categoria['id'],
        'nome' => $categoria['nome'],
        'descricao' => $categoria['descricao'],
        'controlado' => (bool)$categoria['controlado'],
        'created_at' => $categoria['created_at'],
    ], $categorias),
]);
