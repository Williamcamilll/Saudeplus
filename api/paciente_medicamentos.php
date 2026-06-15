<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET', 'POST', 'PUT']);
$user = api_require_login();
api_require_permission('pacientes.view', $user);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $pacienteId = (int)($_GET['paciente_id'] ?? 0);

    if (!find_paciente_by_id($pacienteId)) {
        api_error('Paciente nao encontrado.', 404);
    }

    $rows = load_paciente_medicamentos($pacienteId);

    api_response([
        'ok' => true,
        'count' => count($rows),
        'paciente_id' => $pacienteId,
        'data' => $rows,
    ]);
}

if (!user_can_manage_pacientes($user)) {
    api_error('Seu perfil nao tem permissao para alterar o acompanhamento do paciente.', 403);
}

$input = api_input();

if ($method === 'POST') {
    try {
        $id = create_paciente_medicamento($input, (int)$user['id']);
        $pacienteId = (int)($input['paciente_id'] ?? 0);

        api_response([
            'ok' => true,
            'message' => 'Medicamento dispensado, vinculado ao paciente e baixado do estoque.',
            'id' => $id,
            'data' => load_paciente_medicamentos($pacienteId),
        ], 201);
    } catch (InvalidArgumentException $exception) {
        api_error($exception->getMessage(), 422);
    }
}

$id = (int)($input['id'] ?? $_GET['id'] ?? 0);
$status = (string)($input['status'] ?? '');

if (!update_paciente_medicamento_status($id, $status)) {
    api_error('Vinculo nao encontrado ou status invalido.', 422);
}

api_response([
    'ok' => true,
    'message' => 'Status do medicamento atualizado.',
]);
