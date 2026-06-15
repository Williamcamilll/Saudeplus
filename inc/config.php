<?php

date_default_timezone_set('America/Sao_Paulo');

function initial_account_password(string $environmentName, string $account): string
{
    $environmentValue = trim((string)getenv($environmentName));

    if ($environmentValue !== '') {
        return $environmentValue;
    }

    $credentialsPath = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR
        . 'apache' . DIRECTORY_SEPARATOR
        . 'logs' . DIRECTORY_SEPARATOR
        . 'saudeplus-initial-credentials.json';
    $credentials = [];

    if (is_file($credentialsPath)) {
        $decoded = json_decode((string)file_get_contents($credentialsPath), true);
        $credentials = is_array($decoded) ? $decoded : [];
    }

    if (!empty($credentials[$account]) && is_string($credentials[$account])) {
        return $credentials[$account];
    }

    $credentials[$account] = 'S+' . bin2hex(random_bytes(12)) . '!';
    file_put_contents(
        $credentialsPath,
        json_encode($credentials, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );

    return $credentials[$account];
}

define('APP_NAME', 'Saúde+ Farmácia');
define('APP_MARK', 'S+');
define('APP_VERSION', '2.3.0');
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'saude_plus');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
define('ASSETS_URL', 'assets');
define('DEFAULT_ADMIN_PASSWORD', initial_account_password('SAUDE_ADMIN_PASSWORD', 'admin'));
define('DEFAULT_FARMACIA_PASSWORD', initial_account_password('SAUDE_FARMACIA_PASSWORD', 'farmacia'));
