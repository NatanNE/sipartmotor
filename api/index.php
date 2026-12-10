<?php
$rootDir = dirname(__DIR__);
chdir($rootDir);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uriPath = '/' . ltrim($uriPath, '/');

if (str_starts_with($uriPath, '/assets/')) {
    $assetFile = realpath($rootDir . $uriPath);
    $assetsBase = realpath($rootDir . '/assets');
    if ($assetFile && $assetsBase && str_starts_with($assetFile, $assetsBase) && is_file($assetFile)) {
        $ext = strtolower(pathinfo($assetFile, PATHINFO_EXTENSION));
        $mimeTypes = [
            'css'  => 'text/css; charset=UTF-8',
            'js'   => 'application/javascript; charset=UTF-8',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif'  => 'image/gif',
            'svg'  => 'image/svg+xml',
            'ico'  => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2'=> 'font/woff2',
        ];
        header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
        header('Cache-Control: public, max-age=86400');
        readfile($assetFile);
        exit;
    }
    http_response_code(404);
    exit('Asset not found');
}

$allowedPages = [
    'index.php',
    'login.php',
    'logout.php',
    'dashboard.php',
    'kategori.php',
    'roles.php',
    'sparepart.php',
    'stok_masuk.php',
    'supplier.php',
    'transaksi.php',
    'users.php',
];

$page = ltrim($uriPath, '/');
if ($page === '') {
    $page = 'index.php';
} elseif (!str_ends_with($page, '.php') && in_array($page . '.php', $allowedPages, true)) {
    $page .= '.php';
}

if (!in_array($page, $allowedPages, true) || !is_file($rootDir . '/' . $page)) {
    http_response_code(404);
    exit('404 - Halaman tidak ditemukan');
}

$_SERVER['SCRIPT_NAME'] = '/' . $page;
$_SERVER['PHP_SELF']    = '/' . $page;

require $rootDir . '/' . $page;
