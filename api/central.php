<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_permission('central.view');

api_response([
    'ok' => true,
    'status' => 'central_database_operational',
    'app' => [
        'name' => APP_NAME,
        'version' => defined('APP_VERSION') ? APP_VERSION : API_VERSION,
    ],
    'database' => api_database_status(),
    'data' => central_database_summary(),
]);
