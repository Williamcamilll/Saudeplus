<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
$user = api_require_login();
api_require_user_manager($user);
$snapshot = database_export_snapshot();
record_backup_completed('JSON');

api_response([
    'ok' => true,
    'message' => 'Exportacao JSON gerada a partir do banco central.',
    'database' => [
        'name' => DB_NAME,
        'generated_at' => date(DATE_ATOM),
    ],
    'counts' => database_table_counts(),
    'data' => $snapshot,
]);
