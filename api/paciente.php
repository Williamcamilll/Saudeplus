<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET', 'PUT', 'DELETE']);
$user = api_require_login();
api_require_permission('pacientes.view', $user);
$id = (int)($_GET['id'] ?? 0);
$paciente = find_paciente_by_id($id);

if (!$paciente) {
    api_error('Paciente nao encontrado.', 404);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    api_response([
        'ok' => true,
        'data' => api_public_paciente($paciente, true),
    ]);
}

if (!user_can_manage_pacientes($user)) {
    api_error('Seu perfil nao tem permissao para alterar pacientes.', 403);
}

if ($method === 'PUT') {
    try {
        $updated = sanitize_paciente_input(api_input(), $paciente);
        update_paciente($updated);

        api_response([
            'ok' => true,
            'message' => 'Paciente atualizado com sucesso.',
            'data' => api_public_paciente(find_paciente_by_id($id) ?? $updated, true),
        ]);
    } catch (InvalidArgumentException $exception) {
        api_error($exception->getMessage(), 422);
    } catch (PDOException $exception) {
        api_error('CPF ou CNS ja cadastrado.', 409);
    }
}

if (!deactivate_paciente($id)) {
    api_error('Paciente ja estava inativo ou nao pode ser alterado.', 409);
}

api_response([
    'ok' => true,
    'message' => 'Paciente desativado com sucesso.',
]);
