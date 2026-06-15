<?php
require_once __DIR__ . '/bootstrap.php';

$user = api_require_login();
api_require_method(['GET', 'POST']);
api_require_permission('movimentacoes.view', $user);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $medicamentoId = isset($_GET['medicamento_id']) && (int)$_GET['medicamento_id'] > 0
        ? (int)$_GET['medicamento_id']
        : null;
    $limit = api_int_param('limit', 50, 1, 100);
    $offset = max(0, (int)($_GET['offset'] ?? 0));
    $tipo = strtoupper(trim((string)($_GET['tipo'] ?? '')));
    $movimentacoes = load_movimentacoes($medicamentoId, 300);

    if ($tipo !== '') {
        $movimentacoes = array_values(array_filter(
            $movimentacoes,
            static fn(array $movimentacao): bool => $movimentacao['tipo'] === $tipo
        ));
    }

    $total = count($movimentacoes);
    $page = array_slice($movimentacoes, $offset, $limit);

    api_response([
        'ok' => true,
        'count' => count($page),
        'total' => $total,
        'filters' => [
            'medicamento_id' => $medicamentoId,
            'tipo' => $tipo,
        ],
        'pagination' => api_pagination_meta($total, $limit, $offset),
        'data' => $page,
    ]);
}

$input = api_input();

try {
    if (!user_can_register_movement_type((string)($input['tipo'] ?? ''), $user)) {
        api_error('Seu perfil nao tem permissao para este tipo de movimentacao.', 403);
    }
    register_movimentacao($input, (int)$user['id']);

    $medicamentoId = (int)($input['medicamento_id'] ?? 0);
    $medicamento = $medicamentoId > 0
        ? find_medicamento_by_id(load_medicamentos(), $medicamentoId)
        : null;

    api_response([
        'ok' => true,
        'message' => 'Movimentacao registrada e estoque atualizado.',
        'medicamento' => $medicamento ? api_public_medicamento($medicamento) : null,
    ], 201);
} catch (Throwable $exception) {
    api_error($exception->getMessage(), 422);
}
