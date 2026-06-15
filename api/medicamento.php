<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET', 'PUT', 'DELETE']);
$user = api_require_login();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    api_error('Informe o id do medicamento.', 422);
}

$medicamento = find_medicamento_by_id(load_medicamentos(), $id);

if (!$medicamento) {
    api_error('Medicamento nao encontrado.', 404);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'PUT') {
    api_require_medicamento_manager($user);

    $input = api_input();
    $merged = array_merge($medicamento, $input);
    $updated = sanitize_medicamento_input($merged, $id, $medicamento);
    api_validate_medicamento($updated);
    save_medicamento($updated);

    $fresh = find_medicamento_by_id(load_medicamentos(), $id);

    api_response([
        'ok' => true,
        'message' => 'Medicamento atualizado com sucesso.',
        'data' => api_public_medicamento($fresh ?? $updated),
    ]);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'DELETE') {
    api_require_medicamento_manager($user);

    if (api_bool_param('hard', false)) {
        $deleted = delete_medicamento_by_id($id);

        api_response([
            'ok' => $deleted,
            'message' => $deleted ? 'Medicamento excluido definitivamente.' : 'Nao foi possivel excluir o medicamento.',
            'id' => $id,
        ], $deleted ? 200 : 404);
    }

    $updated = sanitize_medicamento_input(array_merge($medicamento, ['status' => 'INATIVO']), $id, $medicamento);
    save_medicamento($updated);
    $fresh = find_medicamento_by_id(load_medicamentos(), $id);

    api_response([
        'ok' => true,
        'message' => 'Medicamento inativado com sucesso.',
        'data' => api_public_medicamento($fresh ?? $updated),
    ]);
}

api_response([
    'ok' => true,
    'data' => api_public_medicamento($medicamento),
    'movimentacoes' => load_movimentacoes($id, 20),
]);
