<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET', 'POST']);
$user = api_require_login();
api_require_permission('pacientes.view', $user);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!user_can_manage_pacientes($user)) {
        api_error('Seu perfil nao tem permissao para cadastrar pacientes.', 403);
    }

    try {
        $paciente = sanitize_paciente_input(api_input());
        $id = create_paciente($paciente);
        $created = find_paciente_by_id($id);

        api_response([
            'ok' => true,
            'message' => 'Paciente cadastrado com sucesso.',
            'data' => $created ? api_public_paciente($created) : null,
        ], 201);
    } catch (InvalidArgumentException $exception) {
        api_error($exception->getMessage(), 422);
    } catch (PDOException $exception) {
        api_error('CPF ou CNS ja cadastrado.', 409);
    }
}

$filters = [
    'q' => trim((string)($_GET['q'] ?? '')),
    'status' => strtoupper(trim((string)($_GET['status'] ?? ''))),
];
$pacientes = load_pacientes($filters);
$sort = strtolower(trim((string)($_GET['sort'] ?? 'nome')));
$order = strtolower(trim((string)($_GET['order'] ?? 'asc'))) === 'desc' ? 'desc' : 'asc';
$sorters = [
    'nome' => static fn(array $item) => mb_strtolower((string)$item['nome']),
    'nascimento' => static fn(array $item) => (string)$item['data_nascimento'],
    'cadastro' => static fn(array $item) => (string)$item['created_at'],
    'atualizado' => static fn(array $item) => (string)$item['updated_at'],
];

if (!isset($sorters[$sort])) {
    $sort = 'nome';
}

usort($pacientes, static function (array $left, array $right) use ($sorters, $sort, $order): int {
    $comparison = $sorters[$sort]($left) <=> $sorters[$sort]($right);

    return $order === 'desc' ? -$comparison : $comparison;
});

$total = count($pacientes);
$limit = api_int_param('limit', min(50, max(1, $total)), 1, 100);
$offset = max(0, (int)($_GET['offset'] ?? 0));
$page = array_slice($pacientes, $offset, $limit);

api_response([
    'ok' => true,
    'count' => count($page),
    'total' => $total,
    'filters' => $filters + ['sort' => $sort, 'order' => $order],
    'pagination' => api_pagination_meta($total, $limit, $offset),
    'data' => array_map('api_public_paciente', $page),
]);
