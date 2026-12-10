<?php
// Konfigurasi koneksi database
// Otomatis menggunakan Environment Variables di Vercel (Supabase),
// dan fallback ke localhost (XAMPP) saat dijalankan di komputer lokal.
$hasEnvDb = !empty(getenv('DB_HOST'));

return [
    'db_driver' => $hasEnvDb ? (getenv('DB_DRIVER') ?: 'pgsql') : 'mysql',
    'db_host'   => getenv('DB_HOST') ?: 'localhost',
    'db_port'   => getenv('DB_PORT') ?: ($hasEnvDb ? '5432' : '3306'),
    'db_name'   => getenv('DB_NAME') ?: ($hasEnvDb ? 'postgres' : 'sparepart_db'),
    'db_user'   => getenv('DB_USER') ?: 'root',
    'db_pass'   => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'app_name'  => 'SIPARTMOTOR',
];