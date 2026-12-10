<?php
require __DIR__ . '/inc/bootstrap.php';
require_perm('role.manage');

$action = $_GET['action'] ?? 'list';
$errors = [];
$row = null;
$checked = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'save') {
        $id    = (int)($_POST['id'] ?? 0);
        $nama  = trim($_POST['nama_role'] ?? '');
        $desk  = trim($_POST['deskripsi'] ?? '');
        $perms = array_map('intval', $_POST['perm'] ?? []);
        if ($nama === '') $errors[] = 'Nama role wajib diisi.';
        if (!$errors) {
            try {
                $pdo->beginTransaction();
                if ($id) {
                    $pdo->prepare('UPDATE roles SET nama_role=?, deskripsi=? WHERE id=?')->execute([$nama, $desk, $id]);
                } else {
                    $pdo->prepare('INSERT INTO roles (nama_role, deskripsi) VALUES (?,?)')->execute([$nama, $desk]);
                    $id = (int)$pdo->lastInsertId();
                }
                if ($id !== 1) { // role Administrator selalu memiliki seluruh izin
                    $pdo->prepare('DELETE FROM role_permissions WHERE role_id=?')->execute([$id]);
                    $ins = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) SELECT ?, id FROM permissions WHERE id = ?');
                    foreach (array_unique($perms) as $pid) $ins->execute([$id, $pid]);
                }
                $pdo->commit();
                flash('Role dan hak akses berhasil disimpan.');
                redirect('roles.php');
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = ($e->getCode() == 23000) ? 'Nama role sudah digunakan.' : 'Terjadi kesalahan database.';
            }
        }
        $row = $_POST;
        $checked = $perms;
        $action = !empty($_POST['id']) ? 'edit' : 'add';
    } elseif ($do === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === 1) {
            flash('Role Administrator tidak dapat dihapus.', 'danger');
        } else {
            try {
                $pdo->prepare('DELETE FROM roles WHERE id=?')->execute([$id]);
                flash('Role berhasil dihapus.');
            } catch (PDOException $e) {
                flash('Role tidak dapat dihapus karena masih digunakan oleh pengguna.', 'danger');
            }
        }
        redirect('roles.php');
    }
}

if ($action === 'edit' && $row === null) {
    $st = $pdo->prepare('SELECT * FROM roles WHERE id=?');
    $st->execute([(int)($_GET['id'] ?? 0)]);
    $row = $st->fetch();
    if (!$row) { flash('Role tidak ditemukan.', 'danger'); redirect('roles.php'); }
    $st = $pdo->prepare('SELECT permission_id FROM role_permissions WHERE role_id=?');
    $st->execute([$row['id']]);
    $checked = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

$title = 'Role & RBAC';
include __DIR__ . '/inc/header.php';

if ($action === 'list'):
    $rows = $pdo->query('SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS jml_user,
                         (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS jml_izin FROM roles r ORDER BY r.id')->fetchAll();
    $perms = $pdo->query('SELECT * FROM permissions ORDER BY id')->fetchAll();
    $map = [];
    foreach ($pdo->query('SELECT role_id, permission_id FROM role_permissions') as $rp) $map[$rp['role_id']][$rp['permission_id']] = true;
?>
<div class="toolbar"><a class="btn btn-primary right" href="roles.php?action=add">+ Tambah Role</a></div>
<table class="data">
    <tr><th style="width:50px">No</th><th>Nama Role</th><th>Deskripsi</th><th class="center">Pengguna</th><th class="center">Jumlah Izin</th><th style="width:140px">Aksi</th></tr>
    <?php foreach ($rows as $i => $r): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><span class="badge badge-role"><?= e($r['nama_role']) ?></span></td>
        <td><?= e($r['deskripsi']) ?></td>
        <td class="center"><?= (int)$r['jml_user'] ?></td>
        <td class="center"><?= (int)$r['jml_izin'] ?> / <?= count($perms) ?></td>
        <td>
            <a class="btn btn-sm" href="roles.php?action=edit&id=<?= (int)$r['id'] ?>">Atur Izin</a>
            <?php if ((int)$r['id'] !== 1) echo delete_form('roles.php', $r['id']); ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<div class="panel" style="margin-top:20px">
    <h3>Matriks Hak Akses (Role x Permission)</h3>
    <table class="data">
        <tr><th>Permission</th><th>Modul</th><?php foreach ($rows as $r): ?><th class="center"><?= e($r['nama_role']) ?></th><?php endforeach; ?></tr>
        <?php foreach ($perms as $p): ?>
        <tr>
            <td><code><?= e($p['kode']) ?></code></td>
            <td><?= e($p['modul']) ?></td>
            <?php foreach ($rows as $r): ?><td class="center"><?= !empty($map[$r['id']][$p['id']]) ? '&#10004;' : '<span class="muted">-</span>' ?></td><?php endforeach; ?>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php else:
    $perms = $pdo->query('SELECT * FROM permissions ORDER BY id')->fetchAll();
    $groups = [];
    foreach ($perms as $p) $groups[$p['modul']][] = $p;
    $isAdminRole = (int)($row['id'] ?? 0) === 1;
?>
<div class="panel">
    <h3><?= $action === 'edit' ? 'Atur Role & Hak Akses' : 'Tambah Role Baru' ?></h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="save">
        <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
        <div class="formbox">
            <label>Nama Role</label>
            <input type="text" name="nama_role" value="<?= e($row['nama_role'] ?? '') ?>" required>
            <label>Deskripsi</label>
            <input type="text" name="deskripsi" value="<?= e($row['deskripsi'] ?? '') ?>">
        </div>
        <label style="margin-top:18px">Hak Akses (Permission)</label>
        <?php if ($isAdminRole): ?><p class="muted">Role Administrator selalu memiliki seluruh izin dan tidak dapat dikurangi.</p><?php endif; ?>
        <?php foreach ($groups as $modul => $list): ?>
        <div class="permgroup">
            <div class="ph"><?= e($modul) ?></div>
            <div class="pb">
                <?php foreach ($list as $p): ?>
                <label title="<?= e($p['deskripsi']) ?>"><input type="checkbox" name="perm[]" value="<?= (int)$p['id'] ?>"
                    <?= ($isAdminRole || in_array((int)$p['id'], $checked, true)) ? 'checked' : '' ?> <?= $isAdminRole ? 'disabled' : '' ?>> <?= e($p['deskripsi']) ?></label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <div class="formactions"><button class="btn btn-primary">Simpan</button> <a class="btn" href="roles.php">Batal</a></div>
    </form>
</div>
<?php endif; include __DIR__ . '/inc/footer.php'; ?>
