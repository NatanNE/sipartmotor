<?php
require __DIR__ . '/inc/bootstrap.php';
require_perm('kategori.view');

$action = $_GET['action'] ?? 'list';
$errors = [];
$row = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'save') {
        $id   = (int)($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');
        $ket  = trim($_POST['keterangan'] ?? '');
        require_perm($id ? 'kategori.update' : 'kategori.create');
        if ($nama === '') $errors[] = 'Nama kategori wajib diisi.';
        if (!$errors) {
            try {
                if ($id) {
                    $pdo->prepare('UPDATE kategori SET nama_kategori=?, keterangan=? WHERE id=?')->execute([$nama, $ket, $id]);
                    flash('Kategori berhasil diperbarui.');
                } else {
                    $pdo->prepare('INSERT INTO kategori (nama_kategori, keterangan) VALUES (?,?)')->execute([$nama, $ket]);
                    flash('Kategori berhasil ditambahkan.');
                }
                redirect('kategori.php');
            } catch (PDOException $e) {
                $errors[] = ($e->getCode() == 23000) ? 'Nama kategori sudah digunakan.' : 'Terjadi kesalahan database.';
            }
        }
        $row = $_POST;
        $action = $id ? 'edit' : 'add';
    } elseif ($do === 'delete') {
        require_perm('kategori.delete');
        try {
            $pdo->prepare('DELETE FROM kategori WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
            flash('Kategori berhasil dihapus.');
        } catch (PDOException $e) {
            flash('Kategori tidak dapat dihapus karena masih digunakan oleh data sparepart.', 'danger');
        }
        redirect('kategori.php');
    }
}

if ($action === 'add') require_perm('kategori.create');
if ($action === 'edit') {
    require_perm('kategori.update');
    if ($row === null) {
        $st = $pdo->prepare('SELECT * FROM kategori WHERE id=?');
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $row = $st->fetch();
        if (!$row) { flash('Data tidak ditemukan.', 'danger'); redirect('kategori.php'); }
    }
}

$title = 'Kategori Sparepart';
include __DIR__ . '/inc/header.php';

if ($action === 'list'):
    $q = trim($_GET['q'] ?? '');
    $st = $pdo->prepare('SELECT k.*, (SELECT COUNT(*) FROM sparepart s WHERE s.kategori_id = k.id) AS jml
                         FROM kategori k WHERE k.nama_kategori LIKE ? ORDER BY k.nama_kategori');
    $st->execute(["%$q%"]);
    $rows = $st->fetchAll();
?>
<div class="toolbar">
    <form method="get"><input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari kategori..." style="width:220px"> <button class="btn">Cari</button></form>
    <?php if (can('kategori.create')): ?><a class="btn btn-primary right" href="kategori.php?action=add">+ Tambah Kategori</a><?php endif; ?>
</div>
<table class="data">
    <tr><th style="width:50px">No</th><th>Nama Kategori</th><th>Keterangan</th><th class="center">Jml Sparepart</th><th style="width:140px">Aksi</th></tr>
    <?php foreach ($rows as $i => $r): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($r['nama_kategori']) ?></td>
        <td><?= e($r['keterangan']) ?></td>
        <td class="center"><?= (int)$r['jml'] ?></td>
        <td>
            <?php if (can('kategori.update')): ?><a class="btn btn-sm" href="kategori.php?action=edit&id=<?= (int)$r['id'] ?>">Edit</a><?php endif; ?>
            <?php if (can('kategori.delete')) echo delete_form('kategori.php', $r['id']); ?>
        </td>
    </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="center muted">Belum ada data.</td></tr><?php endif; ?>
</table>
<?php else: ?>
<div class="panel formbox">
    <h3><?= $action === 'edit' ? 'Edit' : 'Tambah' ?> Kategori</h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="save">
        <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
        <label>Nama Kategori</label>
        <input type="text" name="nama_kategori" value="<?= e($row['nama_kategori'] ?? '') ?>" required>
        <label>Keterangan</label>
        <textarea name="keterangan" rows="3"><?= e($row['keterangan'] ?? '') ?></textarea>
        <div class="formactions"><button class="btn btn-primary">Simpan</button> <a class="btn" href="kategori.php">Batal</a></div>
    </form>
</div>
<?php endif; include __DIR__ . '/inc/footer.php'; ?>
