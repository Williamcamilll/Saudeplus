<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_user_manager();

$filename = 'backup_' . DB_NAME . '_' . date('Y-m-d_H-i-s') . '.sql';

header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$backup = database_sql_backup();
record_backup_completed('SQL');
echo $backup;
