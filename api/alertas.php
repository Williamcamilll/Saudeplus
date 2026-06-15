<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_permission('alertas.view');

$medicamentos = load_medicamentos();
sync_alertas($medicamentos);
sync_system_notifications($medicamentos);

$limit = api_int_param('limit', 50, 1, 100);
$offset = max(0, (int)($_GET['offset'] ?? 0));
$tipo = strtoupper(trim((string)($_GET['tipo'] ?? '')));
$resolvido = api_bool_param('resolvido', false) ? 1 : 0;
$allAlertas = load_alertas($tipo, (bool)$resolvido, 300);
$total = count($allAlertas);
$alertas = array_slice($allAlertas, $offset, $limit);

api_response([
    'ok' => true,
    'count' => count($alertas),
    'total' => $total,
    'filters' => [
        'tipo' => $tipo,
        'resolvido' => (bool)$resolvido,
    ],
    'pagination' => api_pagination_meta($total, $limit, $offset),
    'data' => $alertas,
    'system_notifications' => load_system_notifications((bool)$resolvido, $limit),
]);
