<?php
require __DIR__ . '/inc/bootstrap.php';
require_perm('supplier.view');

$action = $_GET['action'] ?? 'list';
$errors = [];
$row = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'save') {
        $id     = (int)($_POST['id'] ?? 0);
        $nama   = trim($_POST['nama_supplier'] ?? '');
        $telp   = trim($_POST['telepon'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        require_perm($id ? 'supplier.update' : 'supplier.create');
        if ($nama === '') $errors[] = 'Nama supplier wajib diisi.';
        if ($telp !== '' && !preg_match('/^[0-9+\-\s]{6,20}$/', $telp)) $errors[] = 'Format nomor telepon tidak valid.';
        if (!$errors) {
            if ($id) {
                $pdo->prepare('UPDATE supplier SET nama_supplier=?, telepon=?, alamat=? WHERE id=?')->execute([$nama, $telp, $alamat, $id]);
                flash('Supplier berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO supplier (nama_supplier, telepon, alamat) VALUES (?,?,?)')->execute([$nama, $telp, $alamat]);
                flash('Supplier berhasil ditambahkan.');
            }
            redirect('supplier.php');
        }
        $row = $_POST;
        $action = $id ? 'edit' : 'add';
    } elseif ($do === 'delete') {
        require_perm('supplier.delete');
        $pdo->prepare('DELETE FROM supplier WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('Supplier berhasil dihapus.');
        redirect('supplier.php');
    }
}

if ($action === 'add') require_perm('supplier.create');
if ($action === 'edit') {
    require_perm('supplier.update');
    if ($row === null) {
        $st = $pdo->prepare('SELECT * FROM supplier WHERE id=?');
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $row = $st->fetch();
        if (!$row) { flash('Data tidak ditemukan.', 'danger'); redirect('supplier.php'); }
    }
}

$title = 'Supplier';
include __DIR__ . '/inc/header.php';

if ($action === 'list'):
    $q = trim($_GET['q'] ?? '');
    $st = $pdo->prepare('SELECT * FROM supplier WHERE nama_supplier LIKE ? ORDER BY nama_supplier');
    $st->execute(["%$q%"]);
    $rows = $st->fetchAll();
?>
<div class="toolbar">
    <form method="get"><input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari supplier..." style="width:220px"> <button class="btn">Cari</button></form>
    <?php if (can('supplier.create')): ?><a class="btn btn-primary right" href="supplier.php?action=add">+ Tambah Supplier</a><?php endif; ?>
</div>
<table class="data">
    <tr><th style="width:50px">No</th><th>Nama Supplier</th><th>Telepon</th><th>Alamat</th><th style="width:140px">Aksi</th></tr>
    <?php foreach ($rows as $i => $r): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($r['nama_supplier']) ?></td>
        <td><?= e($r['telepon']) ?></td>
        <td><?= e($r['alamat']) ?></td>
        <td>
            <?php if (can('supplier.update')): ?><a class="btn btn-sm" href="supplier.php?action=edit&id=<?= (int)$r['id'] ?>">Edit</a><?php endif; ?>
            <?php if (can('supplier.delete')) echo delete_form('supplier.php', $r['id']); ?>
        </td>
    </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="center muted">Belum ada data.</td></tr><?php endif; ?>
</table>
<?php else: ?>
<div class="panel formbox">
    <h3><?= $action === 'edit' ? 'Edit' : 'Tambah' ?> Supplier</h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="save">
        <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
        <label>Nama Supplier</label>
        <input type="text" name="nama_supplier" value="<?= e($row['nama_supplier'] ?? '') ?>" required>
        <label>Telepon</label>
        <input type="text" name="telepon" value="<?= e($row['telepon'] ?? '') ?>">
        <label>Alamat</label>
        <textarea name="alamat" rows="3"><?= e($row['alamat'] ?? '') ?></textarea>
        <div class="formactions"><button class="btn btn-primary">Simpan</button> <a class="btn" href="supplier.php">Batal</a></div>
    </form>
</div>
<?php endif; include __DIR__ . '/inc/footer.php'; ?>
