<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
$user = api_require_login();
api_require_user_manager($user);

$limit = api_int_param('limit', 50, 1, 200);
$rows = load_api_auditoria($limit);

api_response([
    'ok' => true,
    'count' => count($rows),
    'limit' => $limit,
    'data' => $rows,
]);
