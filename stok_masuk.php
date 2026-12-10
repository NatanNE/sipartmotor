<?php
require __DIR__ . '/inc/bootstrap.php';
require_perm('stokmasuk.view');

$action = $_GET['action'] ?? 'list';
$errors = [];
$row = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'save') {
        require_perm('stokmasuk.create');
        $sid     = (int)($_POST['sparepart_id'] ?? 0);
        $sup     = (int)($_POST['supplier_id'] ?? 0);
        $jumlah  = (int)($_POST['jumlah'] ?? 0);
        $hb      = (float)($_POST['harga_beli'] ?? 0);
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $cat     = trim($_POST['catatan'] ?? '');
        if ($sid <= 0) $errors[] = 'Sparepart wajib dipilih.';
        if ($jumlah <= 0) $errors[] = 'Jumlah harus lebih dari 0.';
        if ($hb < 0) $errors[] = 'Harga beli tidak valid.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $errors[] = 'Tanggal tidak valid.';
        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO stok_masuk (tanggal, sparepart_id, supplier_id, user_id, jumlah, harga_beli, catatan) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$tanggal, $sid, $sup ?: null, $_SESSION['user']['id'], $jumlah, $hb, $cat]);
                $pdo->prepare('UPDATE sparepart SET stok = stok + ?, harga_beli = ? WHERE id = ?')->execute([$jumlah, $hb, $sid]);
                $pdo->commit();
                flash('Barang masuk berhasil dicatat. Stok sparepart bertambah ' . $jumlah . '.');
                redirect('stok_masuk.php');
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = 'Data gagal disimpan.';
            }
        }
        $row = $_POST;
        $action = 'add';
    } elseif ($do === 'delete') {
        require_perm('stokmasuk.delete');
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT sm.jumlah, sm.sparepart_id, s.stok FROM stok_masuk sm JOIN sparepart s ON s.id = sm.sparepart_id WHERE sm.id = ? FOR UPDATE');
            $st->execute([$id]);
            $d = $st->fetch();
            if (!$d) throw new RuntimeException('Data tidak ditemukan.');
            if ($d['stok'] < $d['jumlah']) throw new RuntimeException('Tidak dapat dihapus: stok saat ini lebih kecil dari jumlah barang masuk ini (sebagian sudah terjual).');
            $pdo->prepare('UPDATE sparepart SET stok = stok - ? WHERE id = ?')->execute([$d['jumlah'], $d['sparepart_id']]);
            $pdo->prepare('DELETE FROM stok_masuk WHERE id = ?')->execute([$id]);
            $pdo->commit();
            flash('Data barang masuk dihapus dan stok dikoreksi.');
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash($ex instanceof RuntimeException ? $ex->getMessage() : 'Data gagal dihapus.', 'danger');
        }
        redirect('stok_masuk.php');
    }
}

if ($action === 'add') require_perm('stokmasuk.create');

$title = 'Barang Masuk';
include __DIR__ . '/inc/header.php';

if ($action === 'list'):
    $rows = $pdo->query('SELECT sm.*, s.kode, s.nama, sp.nama_supplier, u.nama AS petugas
        FROM stok_masuk sm JOIN sparepart s ON s.id = sm.sparepart_id
        LEFT JOIN supplier sp ON sp.id = sm.supplier_id JOIN users u ON u.id = sm.user_id
        ORDER BY sm.tanggal DESC, sm.id DESC LIMIT 200')->fetchAll();
?>
<div class="toolbar">
    <?php if (can('stokmasuk.create')): ?><a class="btn btn-primary right" href="stok_masuk.php?action=add">+ Catat Barang Masuk</a><?php endif; ?>
</div>
<table class="data">
    <tr><th>Tanggal</th><th>Sparepart</th><th>Supplier</th><th class="center">Jumlah</th><th class="num">Harga Beli</th><th>Petugas</th><th style="width:90px">Aksi</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td><?= e(date('d/m/Y', strtotime($r['tanggal']))) ?></td>
        <td><code><?= e($r['kode']) ?></code> <?= e($r['nama']) ?></td>
        <td><?= e($r['nama_supplier'] ?? '-') ?></td>
        <td class="center"><?= (int)$r['jumlah'] ?></td>
        <td class="num"><?= rupiah($r['harga_beli']) ?></td>
        <td><?= e($r['petugas']) ?></td>
        <td><?php if (can('stokmasuk.delete')) echo delete_form('stok_masuk.php', $r['id']); ?></td>
    </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="center muted">Belum ada data barang masuk.</td></tr><?php endif; ?>
</table>
<?php else:
    $sp  = $pdo->query('SELECT id, kode, nama, stok FROM sparepart ORDER BY nama')->fetchAll();
    $sup = $pdo->query('SELECT id, nama_supplier FROM supplier ORDER BY nama_supplier')->fetchAll();
?>
<div class="panel formbox">
    <h3>Catat Barang Masuk</h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="save">
        <label>Sparepart</label>
        <select name="sparepart_id" required>
            <option value="">-- pilih sparepart --</option>
            <?php foreach ($sp as $s): ?><option value="<?= (int)$s['id'] ?>" <?= ($row['sparepart_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>><?= e($s['kode'] . ' - ' . $s['nama'] . ' (stok ' . $s['stok'] . ')') ?></option><?php endforeach; ?>
        </select>
        <label>Supplier</label>
        <select name="supplier_id">
            <option value="0">-- tanpa supplier --</option>
            <?php foreach ($sup as $s): ?><option value="<?= (int)$s['id'] ?>" <?= ($row['supplier_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>><?= e($s['nama_supplier']) ?></option><?php endforeach; ?>
        </select>
        <div class="formrow">
            <div class="col"><label>Jumlah</label><input type="number" name="jumlah" min="1" value="<?= e($row['jumlah'] ?? 1) ?>" required></div>
            <div class="col"><label>Harga Beli per Unit (Rp)</label><input type="number" name="harga_beli" min="0" value="<?= e($row['harga_beli'] ?? 0) ?>" required></div>
        </div>
        <label>Tanggal</label>
        <input type="date" name="tanggal" value="<?= e($row['tanggal'] ?? date('Y-m-d')) ?>" required>
        <label>Catatan</label>
        <textarea name="catatan" rows="2"><?= e($row['catatan'] ?? '') ?></textarea>
        <div class="formactions"><button class="btn btn-primary">Simpan</button> <a class="btn" href="stok_masuk.php">Batal</a></div>
    </form>
</div>
<?php endif; include __DIR__ . '/inc/footer.php'; ?>
