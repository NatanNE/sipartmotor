<?php
require __DIR__ . '/inc/bootstrap.php';
require_perm('transaksi.view');

$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';

    if ($do === 'save') {
        require_perm('transaksi.create');
        $pelanggan = trim($_POST['nama_pelanggan'] ?? '') ?: 'Umum';
        $ids  = $_POST['item_id'] ?? [];
        $qtys = $_POST['qty'] ?? [];
        $items = [];
        foreach ($ids as $i => $sid) {
            $sid = (int)$sid; $q = (int)($qtys[$i] ?? 0);
            if ($sid > 0 && $q > 0) $items[$sid] = ($items[$sid] ?? 0) + $q; // gabungkan item ganda
        }
        if (!$items) {
            flash('Tambahkan minimal satu item dengan jumlah lebih dari 0.', 'danger');
            redirect('transaksi.php?action=add');
        }
        try {
            $pdo->beginTransaction();
            $nota = 'TRX' . date('ymdHis') . random_int(10, 99);
            $pdo->prepare('INSERT INTO transaksi (no_nota, tanggal, nama_pelanggan, total, user_id) VALUES (?, NOW(), ?, 0, ?)')
                ->execute([$nota, $pelanggan, $_SESSION['user']['id']]);
            $tid = (int)$pdo->lastInsertId();
            $total = 0;
            $sel = $pdo->prepare('SELECT id, nama, harga_jual, stok FROM sparepart WHERE id = ? FOR UPDATE');
            $det = $pdo->prepare('INSERT INTO transaksi_detail (transaksi_id, sparepart_id, qty, harga, subtotal) VALUES (?,?,?,?,?)');
            $upd = $pdo->prepare('UPDATE sparepart SET stok = stok - ? WHERE id = ?');
            foreach ($items as $sid => $q) {
                $sel->execute([$sid]);
                $sp = $sel->fetch();
                if (!$sp) throw new RuntimeException('Sparepart tidak ditemukan.');
                if ($sp['stok'] < $q) throw new RuntimeException('Stok "' . $sp['nama'] . '" tidak mencukupi (tersisa ' . $sp['stok'] . ').');
                $sub = $sp['harga_jual'] * $q;
                $det->execute([$tid, $sid, $q, $sp['harga_jual'], $sub]);
                $upd->execute([$q, $sid]);
                $total += $sub;
            }
            $pdo->prepare('UPDATE transaksi SET total = ? WHERE id = ?')->execute([$total, $tid]);
            $pdo->commit();
            flash('Transaksi ' . $nota . ' berhasil disimpan. Total ' . rupiah($total) . '.');
            redirect('transaksi.php?action=view&id=' . $tid);
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash($ex instanceof RuntimeException ? $ex->getMessage() : 'Transaksi gagal disimpan.', 'danger');
            redirect('transaksi.php?action=add');
        }
    }

    if ($do === 'delete') { // pembatalan transaksi -> stok dikembalikan
        require_perm('transaksi.delete');
        $tid = (int)($_POST['id'] ?? 0);
        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE sparepart s JOIN transaksi_detail d ON d.sparepart_id = s.id SET s.stok = s.stok + d.qty WHERE d.transaksi_id = ?')->execute([$tid]);
            $pdo->prepare('DELETE FROM transaksi WHERE id = ?')->execute([$tid]);
            $pdo->commit();
            flash('Transaksi dibatalkan dan stok sparepart dikembalikan.');
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('Transaksi gagal dibatalkan.', 'danger');
        }
        redirect('transaksi.php');
    }
}

if ($action === 'add') require_perm('transaksi.create');

$title = 'Penjualan';
include __DIR__ . '/inc/header.php';

if ($action === 'list'):
    $dari = $_GET['dari'] ?? '';
    $sampai = $_GET['sampai'] ?? '';
    $sql = 'SELECT t.*, u.nama AS kasir FROM transaksi t JOIN users u ON u.id = t.user_id WHERE 1=1';
    $par = [];
    if ($dari !== '')   { $sql .= ' AND DATE(t.tanggal) >= ?'; $par[] = $dari; }
    if ($sampai !== '') { $sql .= ' AND DATE(t.tanggal) <= ?'; $par[] = $sampai; }
    $st = $pdo->prepare($sql . ' ORDER BY t.id DESC LIMIT 200');
    $st->execute($par);
    $rows = $st->fetchAll();
    $sum = array_sum(array_column($rows, 'total'));
?>
<div class="toolbar">
    <form method="get">
        Dari <input type="date" name="dari" value="<?= e($dari) ?>" style="width:150px">
        s/d <input type="date" name="sampai" value="<?= e($sampai) ?>" style="width:150px">
        <button class="btn">Filter</button>
    </form>
    <?php if (can('transaksi.create')): ?><a class="btn btn-primary right" href="transaksi.php?action=add">+ Transaksi Baru</a><?php endif; ?>
</div>
<table class="data">
    <tr><th>No. Nota</th><th>Tanggal</th><th>Pelanggan</th><th>Kasir</th><th class="num">Total</th><th style="width:150px">Aksi</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td><code><?= e($r['no_nota']) ?></code></td>
        <td><?= e(date('d/m/Y H:i', strtotime($r['tanggal']))) ?></td>
        <td><?= e($r['nama_pelanggan']) ?></td>
        <td><?= e($r['kasir']) ?></td>
        <td class="num"><?= rupiah($r['total']) ?></td>
        <td>
            <a class="btn btn-sm" href="transaksi.php?action=view&id=<?= (int)$r['id'] ?>">Detail</a>
            <?php if (can('transaksi.delete')) echo delete_form('transaksi.php', $r['id']); ?>
        </td>
    </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="center muted">Belum ada transaksi.</td></tr><?php endif; ?>
    <?php if ($rows): ?><tr><th colspan="4" class="num">Total Penjualan</th><th class="num"><?= rupiah($sum) ?></th><th></th></tr><?php endif; ?>
</table>

<?php elseif ($action === 'view'):
    $st = $pdo->prepare('SELECT t.*, u.nama AS kasir FROM transaksi t JOIN users u ON u.id = t.user_id WHERE t.id = ?');
    $st->execute([(int)($_GET['id'] ?? 0)]);
    $t = $st->fetch();
    if (!$t) { echo '<div class="alert alert-danger">Transaksi tidak ditemukan.</div>'; include __DIR__ . '/inc/footer.php'; exit; }
    $st = $pdo->prepare('SELECT d.*, s.kode, s.nama FROM transaksi_detail d JOIN sparepart s ON s.id = d.sparepart_id WHERE d.transaksi_id = ?');
    $st->execute([$t['id']]);
    $det = $st->fetchAll();
?>
<div class="panel" style="max-width:760px">
    <h3>Nota <?= e($t['no_nota']) ?></h3>
    <p>Tanggal: <?= e(date('d/m/Y H:i', strtotime($t['tanggal']))) ?><br>Pelanggan: <?= e($t['nama_pelanggan']) ?><br>Kasir: <?= e($t['kasir']) ?></p>
    <table class="data">
        <tr><th>Kode</th><th>Sparepart</th><th class="num">Harga</th><th class="center">Qty</th><th class="num">Subtotal</th></tr>
        <?php foreach ($det as $d): ?>
        <tr><td><code><?= e($d['kode']) ?></code></td><td><?= e($d['nama']) ?></td><td class="num"><?= rupiah($d['harga']) ?></td><td class="center"><?= (int)$d['qty'] ?></td><td class="num"><?= rupiah($d['subtotal']) ?></td></tr>
        <?php endforeach; ?>
        <tr><th colspan="4" class="num">TOTAL</th><th class="num"><?= rupiah($t['total']) ?></th></tr>
    </table>
    <div class="formactions noprint"><button class="btn btn-primary" onclick="window.print()">Cetak Nota</button> <a class="btn" href="transaksi.php">Kembali</a></div>
</div>

<?php else:
    $sp = $pdo->query('SELECT id, kode, nama, harga_jual AS harga, stok FROM sparepart WHERE stok > 0 ORDER BY nama')->fetchAll();
    foreach ($sp as &$x) { $x['harga'] = (float)$x['harga']; $x['stok'] = (int)$x['stok']; $x['id'] = (int)$x['id']; }
    unset($x);
?>
<div class="panel">
    <h3>Transaksi Penjualan Baru</h3>
    <form method="post" id="trxForm">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="save">
        <div class="formbox"><label>Nama Pelanggan</label><input type="text" name="nama_pelanggan" placeholder="Umum"></div>
        <label style="margin-top:18px">Item Sparepart</label>
        <table class="data" id="items">
            <thead><tr><th>Sparepart</th><th class="num" style="width:130px">Harga</th><th style="width:90px">Qty</th><th class="num" style="width:140px">Subtotal</th><th style="width:60px"></th></tr></thead>
            <tbody></tbody>
            <tfoot><tr><th colspan="3" class="num">TOTAL</th><th class="num" id="grand">Rp 0</th><th></th></tr></tfoot>
        </table>
        <p><button type="button" class="btn" id="addRow">+ Tambah Item</button></p>
        <div class="formactions"><button class="btn btn-primary">Simpan Transaksi</button> <a class="btn" href="transaksi.php">Batal</a></div>
    </form>
</div>
<script>
var SP = <?= json_encode($sp, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var tbody = document.querySelector('#items tbody');
function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
function recalc() {
    var total = 0;
    Array.prototype.forEach.call(tbody.rows, function (tr) {
        var sp = SP.filter(function (x) { return x.id == tr.querySelector('select').value; })[0];
        var qty = parseInt(tr.querySelector('input').value, 10) || 0;
        var harga = sp ? sp.harga : 0;
        tr.cells[1].textContent = rp(harga);
        tr.cells[3].textContent = rp(harga * qty);
        total += harga * qty;
    });
    document.getElementById('grand').textContent = rp(total);
}
function addRow() {
    var tr = document.createElement('tr');
    var opts = '<option value="">-- pilih sparepart --</option>';
    SP.forEach(function (x) {
        var o = document.createElement('option');
        o.value = x.id; o.textContent = x.kode + ' - ' + x.nama + ' (stok ' + x.stok + ')';
        opts += o.outerHTML;
    });
    tr.innerHTML = '<td><select name="item_id[]" required>' + opts + '</select></td><td class="num">Rp 0</td>' +
        '<td><input type="number" name="qty[]" min="1" value="1" required></td><td class="num">Rp 0</td>' +
        '<td><button type="button" class="btn btn-sm btn-danger">x</button></td>';
    tr.querySelector('select').addEventListener('change', recalc);
    tr.querySelector('input').addEventListener('input', recalc);
    tr.querySelector('button').addEventListener('click', function () { tr.remove(); recalc(); });
    tbody.appendChild(tr);
}
document.getElementById('addRow').addEventListener('click', addRow);
addRow();
</script>
<?php endif; include __DIR__ . '/inc/footer.php'; ?>
