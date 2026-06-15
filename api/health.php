<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
$user = api_require_login();

$database = api_database_status();
$checks = [
    'session' => [
        'ok' => true,
        'user_id' => (int)$user['id'],
        'role' => $user['role'],
    ],
    'database' => [
        'ok' => (bool)$database['connected'],
        'name' => $database['name'],
        'version' => $database['version'] ?? null,
    ],
];

$counts = [];
$schemaTables = [];

if ($database['connected'] && user_can('central.view', $user)) {
    $counts = database_table_counts();
    $schemaTables = central_schema_tables();
}

api_response([
    'ok' => $database['connected'],
    'status' => $database['connected'] ? 'operational' : 'degraded',
    'checks' => $checks,
    'schema' => [
        'version' => defined('APP_VERSION') ? APP_VERSION : API_VERSION,
        'tables' => $schemaTables,
    ],
    'capabilities' => [
        'responsive_web' => true,
        'pwa' => true,
        'mobile_summary' => api_base_url() . '/mobile.php',
        'global_search' => api_base_url() . '/search.php',
        'pagination' => true,
    ],
    'counts' => $counts,
]);
