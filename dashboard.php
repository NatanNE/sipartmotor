<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/charts.php';
require_perm('dashboard.view');

$title = 'Dashboard';
$stat = $pdo->query('SELECT COUNT(*) AS jenis, COALESCE(SUM(stok),0) AS total_stok,
                     COALESCE(SUM(CASE WHEN stok <= stok_minimum THEN 1 ELSE 0 END),0) AS menipis FROM sparepart')->fetch();
$menipis = $pdo->query('SELECT kode, nama, stok, stok_minimum FROM sparepart WHERE stok <= stok_minimum ORDER BY stok LIMIT 8')->fetchAll();

// Komposisi stok per kategori (untuk grafik donat) - tersedia untuk semua role
$stokKat = $pdo->query('SELECT k.nama_kategori AS nama, COALESCE(SUM(s.stok),0) AS jml FROM kategori k
                        LEFT JOIN sparepart s ON s.kategori_id = k.id GROUP BY k.id, k.nama_kategori
                        HAVING COALESCE(SUM(s.stok),0) > 0 ORDER BY jml DESC')->fetchAll();

$canTrx = can('transaksi.view');
$hariIni = ['jml' => 0, 'omzet' => 0];
$labels = []; $values = []; $terakhir = []; $top = []; $omzet7 = 0;
if ($canTrx) {
    $today = date('Y-m-d');
    $d6    = date('Y-m-d', strtotime('-6 day')) . ' 00:00:00';
    $d29   = date('Y-m-d', strtotime('-29 day')) . ' 00:00:00';

    $st = $pdo->prepare('SELECT COUNT(*) AS jml, COALESCE(SUM(total),0) AS omzet FROM transaksi WHERE CAST(tanggal AS DATE) = ?');
    $st->execute([$today]);
    $hariIni = $st->fetch();

    $st = $pdo->prepare('SELECT CAST(tanggal AS DATE) AS tgl, SUM(total) AS omzet FROM transaksi WHERE tanggal >= ? GROUP BY CAST(tanggal AS DATE)');
    $st->execute([$d6]);
    $rows = $st->fetchAll(PDO::FETCH_KEY_PAIR);

    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i day"));
        $labels[] = date('d/m', strtotime($d));
        $values[] = (float)($rows[$d] ?? 0);
    }
    $omzet7 = array_sum($values);
    $terakhir = $pdo->query('SELECT no_nota, tanggal, nama_pelanggan, total FROM transaksi ORDER BY id DESC LIMIT 5')->fetchAll();

    $st = $pdo->prepare('SELECT s.nama, SUM(d.qty) AS qty FROM transaksi_detail d JOIN transaksi t ON t.id = d.transaksi_id
                         JOIN sparepart s ON s.id = d.sparepart_id WHERE t.tanggal >= ?
                         GROUP BY s.id, s.nama ORDER BY qty DESC LIMIT 5');
    $st->execute([$d29]);
    $top = $st->fetchAll();
}

include __DIR__ . '/inc/header.php';
?>
<div class="hero">
    <div class="hero-text">
        <h2>Selamat datang, <?= e($_SESSION['user']['nama']) ?></h2>
        <p>Anda masuk sebagai <span class="badge badge-role"><?= e($_SESSION['user']['nama_role']) ?></span> &middot; <?= e(date('d/m/Y')) ?></p>
    </div>
    <?php if ($canTrx): ?>
    <div class="hero-stat"><span>Omzet 7 hari terakhir</span><strong><?= rupiah($omzet7) ?></strong></div>
    <?php endif; ?>
</div>

<div class="cards">
    <div class="card"><div class="in"><div class="lbl">Jenis Sparepart</div><div class="val"><?= (int)$stat['jenis'] ?></div></div></div>
    <div class="card c2"><div class="in"><div class="lbl">Total Unit Stok</div><div class="val"><?= number_format((int)$stat['total_stok'], 0, ',', '.') ?></div></div></div>
    <div class="card c3"><div class="in"><div class="lbl">Stok Menipis</div><div class="val"><?= (int)$stat['menipis'] ?></div></div></div>
    <?php if ($canTrx): ?>
    <div class="card c4"><div class="in"><div class="lbl">Omzet Hari Ini</div><div class="val" style="font-size:19px"><?= rupiah($hariIni['omzet']) ?></div></div></div>
    <?php endif; ?>
</div>

<?php if ($canTrx): ?>
<div class="panel"><h3>Grafik Omzet 7 Hari Terakhir</h3><?= bar_chart($labels, $values) ?></div>
<?php endif; ?>

<div class="cols2">
    <div><div class="panel"><h3>Komposisi Stok per Kategori</h3><?= donut_chart(array_column($stokKat, 'nama'), array_map('floatval', array_column($stokKat, 'jml')), 'unit stok') ?></div></div>
    <div>
    <?php if ($canTrx): ?>
        <div class="panel"><h3>5 Sparepart Terlaris (30 hari)</h3><?= hbar_chart(array_column($top, 'nama'), array_map('floatval', array_column($top, 'qty')), 560, '#60a5fa', '#2563eb', ' unit') ?></div>
    <?php else: ?>
        <div class="panel"><h3>Sparepart dengan Stok Menipis</h3>
            <table class="data"><tr><th>Kode</th><th>Nama</th><th class="center">Stok</th></tr>
            <?php foreach ($menipis as $m): ?><tr><td><code><?= e($m['kode']) ?></code></td><td><?= e($m['nama']) ?></td><td class="center"><span class="badge badge-low"><?= (int)$m['stok'] ?></span></td></tr>
            <?php endforeach; if (!$menipis): ?><tr><td colspan="3" class="center muted">Semua stok aman.</td></tr><?php endif; ?></table>
        </div>
    <?php endif; ?>
    </div>
</div>

<?php if ($canTrx): ?>
<div class="cols2">
    <div><div class="panel"><h3>Sparepart dengan Stok Menipis</h3>
        <table class="data"><tr><th>Kode</th><th>Nama</th><th class="center">Stok</th><th class="center">Min</th></tr>
        <?php foreach ($menipis as $m): ?><tr><td><code><?= e($m['kode']) ?></code></td><td><?= e($m['nama']) ?></td><td class="center"><span class="badge badge-low"><?= (int)$m['stok'] ?></span></td><td class="center"><?= (int)$m['stok_minimum'] ?></td></tr>
        <?php endforeach; if (!$menipis): ?><tr><td colspan="4" class="center muted">Semua stok aman.</td></tr><?php endif; ?></table></div></div>
    <div><div class="panel"><h3>Transaksi Terakhir</h3>
        <table class="data"><tr><th>Nota</th><th>Pelanggan</th><th class="num">Total</th></tr>
        <?php foreach ($terakhir as $t): ?><tr><td><code><?= e($t['no_nota']) ?></code></td><td><?= e($t['nama_pelanggan']) ?></td><td class="num"><?= rupiah($t['total']) ?></td></tr>
        <?php endforeach; if (!$terakhir): ?><tr><td colspan="3" class="center muted">Belum ada transaksi.</td></tr><?php endif; ?></table></div></div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/inc/footer.php'; ?>
