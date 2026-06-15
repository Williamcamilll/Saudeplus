<?php
require_once __DIR__ . '/inc/functions.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

session_destroy();
$reason = ($_GET['reason'] ?? '') === 'expired' ? '?expired=1' : '';
redirect('login.php' . $reason);
