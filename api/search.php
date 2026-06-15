<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
$user = api_require_login();

$query = trim((string)($_GET['q'] ?? ''));
$limit = api_int_param('limit', 8, 1, 20);

if (mb_strlen($query) < 2) {
    api_response([
        'ok' => true,
        'query' => $query,
        'count' => 0,
        'groups' => [
            'medicamentos' => [],
            'pacientes' => [],
        ],
        'message' => 'Digite ao menos 2 caracteres.',
    ]);
}

$medicamentos = array_slice(filter_medicamentos(load_medicamentos(), [
    'q' => $query,
    'status' => '',
    'categoria' => '',
    'risco' => '',
]), 0, $limit);

$pacientes = user_can('pacientes.view', $user)
    ? array_slice(load_pacientes([
        'q' => $query,
        'status' => '',
    ]), 0, $limit)
    : [];

$medicamentoResults = array_map(static function (array $item): array {
    $public = api_public_medicamento($item);

    return [
        'type' => 'medicamento',
        'id' => $public['id'],
        'title' => $public['nome'],
        'subtitle' => trim($public['principio_ativo'] . ' | ' . $public['dosagem'], ' |'),
        'meta' => $public['estoque'] . ' un. | ' . $public['status'],
        'priority' => $public['risco']['prioridade'],
        'url' => api_app_url('medicamento.php?id=' . $public['id']),
    ];
}, $medicamentos);

$pacienteResults = array_map(static function (array $item): array {
    return [
        'type' => 'paciente',
        'id' => (int)$item['id'],
        'title' => $item['nome'],
        'subtitle' => $item['cpf'] ?: ($item['cns'] ?: 'Documento nao informado'),
        'meta' => ((bool)$item['ativo'] ? 'Ativo' : 'Inativo')
            . ($item['cidade'] ? ' | ' . $item['cidade'] : ''),
        'priority' => null,
        'url' => api_app_url('paciente.php?id=' . (int)$item['id']),
    ];
}, $pacientes);

api_response([
    'ok' => true,
    'query' => $query,
    'count' => count($medicamentoResults) + count($pacienteResults),
    'groups' => [
        'medicamentos' => $medicamentoResults,
        'pacientes' => $pacienteResults,
    ],
]);
