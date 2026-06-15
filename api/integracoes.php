<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_permission('integracoes.view');

$fonte = strtolower(trim((string)($_GET['fonte'] ?? '')));
$query = trim((string)($_GET['q'] ?? ''));
$limit = api_int_param('limit', 5, 1, 10);

if (!in_array($fonte, ['openfda', 'rxnorm', 'dcb'], true)) {
    api_error('Informe fonte=openfda, fonte=rxnorm ou fonte=dcb.', 422);
}

if ($query === '') {
    api_error('Informe o parametro q para realizar a busca.', 422);
}

try {
    $data = match ($fonte) {
        'openfda' => search_openfda($query, $limit),
        'dcb' => search_dcb_references($query, $limit),
        default => search_rxnorm($query, $limit),
    };
    $data = array_slice($data, 0, $limit);

    api_response([
        'ok' => true,
        'fonte' => $fonte,
        'query' => $query,
        'count' => count($data),
        'data' => $data,
    ]);
} catch (RuntimeException $exception) {
    api_error($exception->getMessage(), 502);
}
