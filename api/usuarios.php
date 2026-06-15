<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_user_manager();

$ativo = trim((string)($_GET['ativo'] ?? ''));
$perfil = trim((string)($_GET['perfil'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));
$limit = api_int_param('limit', 50, 1, 100);
$offset = max(0, (int)($_GET['offset'] ?? 0));

$users = load_all_users();
$users = array_values(array_filter($users, static function (array $user) use ($ativo, $perfil, $q): bool {
    if ($ativo !== '' && (int)$user['ativo'] !== (int)filter_var($ativo, FILTER_VALIDATE_BOOLEAN)) {
        return false;
    }

    if ($perfil !== '' && strcasecmp($user['role'], $perfil) !== 0) {
        return false;
    }

    if ($q !== '') {
        $haystack = implode(' ', [$user['name'], $user['username'], $user['role']]);

        if (stripos($haystack, $q) === false) {
            return false;
        }
    }

    return true;
}));
$total = count($users);
$page = array_slice($users, $offset, $limit);

api_response([
    'ok' => true,
    'count' => count($page),
    'total' => $total,
    'filters' => [
        'ativo' => $ativo,
        'perfil' => $perfil,
        'q' => $q,
    ],
    'pagination' => api_pagination_meta($total, $limit, $offset),
    'data' => array_map('api_public_user', $page),
]);
