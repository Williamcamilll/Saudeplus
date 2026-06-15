<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_permission('integracoes.view');

$query = trim((string)($_GET['q'] ?? ''));
$limit = api_int_param('limit', 15, 1, 50);

if (mb_strlen($query) < 2) {
    api_error('Informe ao menos 2 caracteres para consultar a DCB.', 422);
}

$data = search_dcb_references($query, $limit);

api_response([
    'ok' => true,
    'query' => $query,
    'count' => count($data),
    'reference' => dcb_reference_summary(),
    'data' => $data,
    'official_source' => 'https://www.gov.br/anvisa/pt-br/assuntos/farmacopeia/dcb',
]);
