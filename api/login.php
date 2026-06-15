<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['POST']);

$input = api_input();
$username = trim((string)($input['username'] ?? $input['usuario'] ?? ''));
$password = (string)($input['password'] ?? $input['senha'] ?? '');

if ($username === '' || $password === '') {
    api_error('Informe username e password.', 422);
}

$rateLimit = login_rate_limit_status($username);

if ($rateLimit['blocked']) {
    header('Retry-After: ' . $rateLimit['retry_after']);
    api_error('Muitas tentativas de acesso. Aguarde 15 minutos e tente novamente.', 429, [
        'retry_after' => $rateLimit['retry_after'],
    ]);
}

$found = null;

foreach (load_users() as $user) {
    if (($user['username'] ?? '') === $username && password_verify($password, $user['password'] ?? '')) {
        $found = $user;
        break;
    }
}

if (!$found) {
    record_login_attempt($username, false);
    api_error('Usuario ou senha invalidos.', 401);
}

record_login_attempt($username, true);
session_regenerate_id(true);
unset($_SESSION['_csrf_token']);

$_SESSION['user'] = [
    'id' => (int)$found['id'],
    'username' => $found['username'],
    'name' => $found['name'],
    'role' => $found['role'] ?? 'Usuario',
];
$_SESSION['_last_activity'] = time();

if (!empty($input['accept_terms'])) {
    record_legal_acceptance((int)$found['id']);
}

api_response([
    'ok' => true,
    'message' => 'Login realizado com sucesso.',
    'auth' => [
        'type' => 'Sessao PHP',
        'cookie' => session_name(),
    ],
    'user' => [
        'id' => (int)$found['id'],
        'username' => $found['username'],
        'name' => $found['name'],
        'role' => $found['role'],
    ],
    'legal' => [
        'terms' => api_app_url('termos_uso.php'),
        'privacy' => api_app_url('politica_privacidade.php'),
        'accepted' => !empty($input['accept_terms']),
    ],
    'next' => api_app_url('dashboard.php'),
]);
