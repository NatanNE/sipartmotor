<?php
$env = function ($key, $default = '') {
    $v = getenv($key);
    if ($v !== false && $v !== '') return $v;
    if (!empty($_ENV[$key])) return $_ENV[$key];
    if (!empty($_SERVER[$key])) return $_SERVER[$key];
    return $default;
};

$dbHost = $env('DB_HOST');
$hasEnvDb = $dbHost !== '';

return [
    'db_driver' => $hasEnvDb ? $env('DB_DRIVER', 'pgsql') : 'mysql',
    'db_host'   => $hasEnvDb ? $dbHost : 'localhost',
    'db_port'   => $env('DB_PORT', $hasEnvDb ? '5432' : '3306'),
    'db_name'   => $env('DB_NAME', $hasEnvDb ? 'postgres' : 'sparepart_db'),
    'db_user'   => $env('DB_USER', 'root'),
    'db_pass'   => $env('DB_PASS', ''),
    'app_name'  => 'SIPARTMOTOR',
];
