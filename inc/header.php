<?php
$menu = [
    ['Utama',      'Dashboard',    'dashboard.php',  'dashboard.view'],
    ['Master Data','Sparepart',    'sparepart.php',  'sparepart.view'],
    ['Master Data','Kategori',     'kategori.php',   'kategori.view'],
    ['Master Data','Supplier',     'supplier.php',   'supplier.view'],
    ['Transaksi',  'Penjualan',    'transaksi.php',  'transaksi.view'],
    ['Transaksi',  'Barang Masuk', 'stok_masuk.php', 'stokmasuk.view'],
    ['Administrasi','Pengguna',    'users.php',      'user.view'],
    ['Administrasi','Role & RBAC', 'roles.php',      'role.manage'],
];
$cur = basename($_SERVER['PHP_SELF']);
$lastGroup = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Halaman') ?> - <?= e($config['app_name']) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="sidebar">
    <div class="brand"><?= e($config['app_name']) ?><small>Sistem Informasi Sparepart Motor</small></div>
    <?php foreach ($menu as $m): if (!can($m[3])) continue; ?>
        <?php if ($m[0] !== $lastGroup): $lastGroup = $m[0]; ?><div class="group"><?= e($m[0]) ?></div><?php endif; ?>
        <a href="<?= e($m[2]) ?>" class="<?= $cur === $m[2] ? 'active' : '' ?>"><?= e($m[1]) ?></a>
    <?php endforeach; ?>
</div>
<div class="main">
    <div class="topbar">
        <span class="pagetitle"><?= e($title ?? '') ?></span>
        <span class="userbox">
            <?= e($_SESSION['user']['nama']) ?> <span class="badge badge-role"><?= e($_SESSION['user']['nama_role']) ?></span>
            <a class="btn btn-sm" href="logout.php">Keluar</a>
        </span>
    </div>
    <div class="content">
    <?php if ($f = flash()): ?>
        <div class="alert alert-<?= e($f[1]) ?>"><?= e($f[0]) ?></div>
    <?php endif; ?>
