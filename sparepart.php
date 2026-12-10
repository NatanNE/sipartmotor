<?php
require __DIR__ . '/inc/bootstrap.php';
require_perm('sparepart.view');

$action = $_GET['action'] ?? 'list';
$errors = [];
$row = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'save') {
        $id    = (int)($_POST['id'] ?? 0);
        $kode  = strtoupper(trim($_POST['kode'] ?? ''));
        $nama  = trim($_POST['nama'] ?? '');
        $kat   = (int)($_POST['kategori_id'] ?? 0);
        $sup   = (int)($_POST['supplier_id'] ?? 0);
        $merek = trim($_POST['merek'] ?? '');
        $hb    = (float)($_POST['harga_beli'] ?? 0);
        $hj    = (float)($_POST['harga_jual'] ?? 0);
        $stok  = (int)($_POST['stok'] ?? 0);
        $min   = (int)($_POST['stok_minimum'] ?? 0);
        $rak   = trim($_POST['lokasi_rak'] ?? '');
        require_perm($id ? 'sparepart.update' : 'sparepart.create');

        if ($kode === '') $errors[] = 'Kode sparepart wajib diisi.';
        if ($nama === '') $errors[] = 'Nama sparepart wajib diisi.';
        if ($kat <= 0)    $errors[] = 'Kategori wajib dipilih.';
        if ($hb < 0 || $hj <= 0) $errors[] = 'Harga beli/jual tidak valid.';
        if ($hj < $hb)    $errors[] = 'Harga jual tidak boleh lebih kecil dari harga beli.';
        if ($stok < 0 || $min < 0) $errors[] = 'Stok tidak boleh negatif.';

        if (!$errors) {
            try {
                if ($id) {
                    // Stok tidak diubah di sini; perubahan stok melalui Barang Masuk / Penjualan
                    $pdo->prepare('UPDATE sparepart SET kode=?, nama=?, kategori_id=?, supplier_id=?, merek=?, harga_beli=?, harga_jual=?, stok_minimum=?, lokasi_rak=? WHERE id=?')
                        ->execute([$kode, $nama, $kat, $sup ?: null, $merek, $hb, $hj, $min, $rak, $id]);
                    flash('Sparepart berhasil diperbarui.');
                } else {
                    $pdo->prepare('INSERT INTO sparepart (kode, nama, kategori_id, supplier_id, merek, harga_beli, harga_jual, stok, stok_minimum, lokasi_rak) VALUES (?,?,?,?,?,?,?,?,?,?)')
                        ->execute([$kode, $nama, $kat, $sup ?: null, $merek, $hb, $hj, $stok, $min, $rak]);
                    flash('Sparepart berhasil ditambahkan.');
                }
                redirect('sparepart.php');
            } catch (PDOException $e) {
                $errors[] = ($e->getCode() == 23000) ? 'Kode sparepart sudah digunakan.' : 'Terjadi kesalahan database.';
            }
        }
        $row = $_POST;
        $action = $id ? 'edit' : 'add';
    } elseif ($do === 'delete') {
        require_perm('sparepart.delete');
        try {
            $pdo->prepare('DELETE FROM sparepart WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
            flash('Sparepart berhasil dihapus.');
        } catch (PDOException $e) {
            flash('Sparepart tidak dapat dihapus karena sudah memiliki riwayat transaksi / barang masuk.', 'danger');
        }
        redirect('sparepart.php');
    }
}

if ($action === 'add') require_perm('sparepart.create');
if ($action === 'edit') {
    require_perm('sparepart.update');
    if ($row === null) {
        $st = $pdo->prepare('SELECT * FROM sparepart WHERE id=?');
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $row = $st->fetch();
        if (!$row) { flash('Data tidak ditemukan.', 'danger'); redirect('sparepart.php'); }
    }
}

$title = 'Data Sparepart';
include __DIR__ . '/inc/header.php';

if ($action === 'list'):
    $q = trim($_GET['q'] ?? '');
    $kf = (int)($_GET['kategori'] ?? 0);
    $sql = 'SELECT s.*, k.nama_kategori FROM sparepart s JOIN kategori k ON k.id = s.kategori_id
            WHERE (s.kode LIKE ? OR s.nama LIKE ? OR s.merek LIKE ?)';
    $par = ["%$q%", "%$q%", "%$q%"];
    if ($kf) { $sql .= ' AND s.kategori_id = ?'; $par[] = $kf; }
    $st = $pdo->prepare($sql . ' ORDER BY s.nama');
    $st->execute($par);
    $rows = $st->fetchAll();
    $kats = $pdo->query('SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();
?>
<div class="toolbar">
    <form method="get">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari kode / nama / merek..." style="width:230px">
        <select name="kategori" style="width:170px">
            <option value="0">Semua kategori</option>
            <?php foreach ($kats as $k): ?><option value="<?= (int)$k['id'] ?>" <?= $kf == $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn">Filter</button>
    </form>
    <?php if (can('sparepart.create')): ?><a class="btn btn-primary right" href="sparepart.php?action=add">+ Tambah Sparepart</a><?php endif; ?>
</div>
<table class="data">
    <tr><th>Kode</th><th>Nama Sparepart</th><th>Kategori</th><th>Merek</th><th class="num">Harga Jual</th><th class="center">Stok</th><th>Rak</th><th style="width:130px">Aksi</th></tr>
    <?php foreach ($rows as $r): $low = $r['stok'] <= $r['stok_minimum']; ?>
    <tr>
        <td><code><?= e($r['kode']) ?></code></td>
        <td><?= e($r['nama']) ?></td>
        <td><?= e($r['nama_kategori']) ?></td>
        <td><?= e($r['merek']) ?></td>
        <td class="num"><?= rupiah($r['harga_jual']) ?></td>
        <td class="center"><span class="badge <?= $low ? 'badge-low' : 'badge-ok' ?>"><?= (int)$r['stok'] ?></span></td>
        <td><?= e($r['lokasi_rak']) ?></td>
        <td>
            <?php if (can('sparepart.update')): ?><a class="btn btn-sm" href="sparepart.php?action=edit&id=<?= (int)$r['id'] ?>">Edit</a><?php endif; ?>
            <?php if (can('sparepart.delete')) echo delete_form('sparepart.php', $r['id']); ?>
        </td>
    </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="center muted">Data tidak ditemukan.</td></tr><?php endif; ?>
</table>
<?php else:
    $kats = $pdo->query('SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();
    $sups = $pdo->query('SELECT id, nama_supplier FROM supplier ORDER BY nama_supplier')->fetchAll();
?>
<div class="panel formbox">
    <h3><?= $action === 'edit' ? 'Edit' : 'Tambah' ?> Sparepart</h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="save">
        <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
        <div class="formrow">
            <div class="col"><label>Kode</label><input type="text" name="kode" value="<?= e($row['kode'] ?? '') ?>" required></div>
            <div class="col"><label>Merek</label><input type="text" name="merek" value="<?= e($row['merek'] ?? '') ?>"></div>
        </div>
        <label>Nama Sparepart</label>
        <input type="text" name="nama" value="<?= e($row['nama'] ?? '') ?>" required>
        <div class="formrow">
            <div class="col"><label>Kategori</label>
                <select name="kategori_id" required>
                    <option value="">-- pilih --</option>
                    <?php foreach ($kats as $k): ?><option value="<?= (int)$k['id'] ?>" <?= ($row['kategori_id'] ?? 0) == $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col"><label>Supplier</label>
                <select name="supplier_id">
                    <option value="0">-- tanpa supplier --</option>
                    <?php foreach ($sups as $s): ?><option value="<?= (int)$s['id'] ?>" <?= ($row['supplier_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>><?= e($s['nama_supplier']) ?></option><?php endforeach; ?>
                </select></div>
        </div>
        <div class="formrow">
            <div class="col"><label>Harga Beli (Rp)</label><input type="number" name="harga_beli" min="0" value="<?= e($row['harga_beli'] ?? 0) ?>" required></div>
            <div class="col"><label>Harga Jual (Rp)</label><input type="number" name="harga_jual" min="0" value="<?= e($row['harga_jual'] ?? 0) ?>" required></div>
        </div>
        <div class="formrow">
            <div class="col"><label>Stok <?= $action === 'edit' ? '(ubah via Barang Masuk / Penjualan)' : 'Awal' ?></label>
                <input type="number" name="stok" min="0" value="<?= e($row['stok'] ?? 0) ?>" <?= $action === 'edit' ? 'readonly' : '' ?>></div>
            <div class="col"><label>Stok Minimum</label><input type="number" name="stok_minimum" min="0" value="<?= e($row['stok_minimum'] ?? 5) ?>"></div>
        </div>
        <label>Lokasi Rak</label>
        <input type="text" name="lokasi_rak" value="<?= e($row['lokasi_rak'] ?? '') ?>" placeholder="contoh: A-01">
        <div class="formactions"><button class="btn btn-primary">Simpan</button> <a class="btn" href="sparepart.php">Batal</a></div>
    </form>
</div>
<?php endif; include __DIR__ . '/inc/footer.php'; ?>
