<?php
require __DIR__ . '/inc/bootstrap.php';
require_perm('user.view');

$me = (int)$_SESSION['user']['id'];
$action = $_GET['action'] ?? 'list';
$errors = [];
$row = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'save') {
        $id       = (int)($_POST['id'] ?? 0);
        $nama     = trim($_POST['nama'] ?? '');
        $username = strtolower(trim($_POST['username'] ?? ''));
        $password = $_POST['password'] ?? '';
        $role     = (int)($_POST['role_id'] ?? 0);
        $aktif    = isset($_POST['aktif']) ? 1 : 0;
        require_perm($id ? 'user.update' : 'user.create');

        if ($id === $me) { // cegah admin mengunci diri sendiri
            $aktif = 1;
            $role = (int)$_SESSION['user']['role_id'];
        }
        if ($nama === '') $errors[] = 'Nama wajib diisi.';
        if (!preg_match('/^[a-z0-9_.]{3,30}$/', $username)) $errors[] = 'Username 3-30 karakter (huruf kecil, angka, titik, garis bawah).';
        if ($role <= 0) $errors[] = 'Role wajib dipilih.';
        if (!$id && strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
        if ($id && $password !== '' && strlen($password) < 6) $errors[] = 'Password baru minimal 6 karakter.';

        if (!$errors) {
            try {
                if ($id) {
                    $pdo->prepare('UPDATE users SET nama=?, username=?, role_id=?, aktif=? WHERE id=?')->execute([$nama, $username, $role, $aktif, $id]);
                    if ($password !== '') {
                        $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                    }
                    flash('Pengguna berhasil diperbarui.');
                } else {
                    $pdo->prepare('INSERT INTO users (nama, username, password, role_id, aktif) VALUES (?,?,?,?,?)')
                        ->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), $role, $aktif]);
                    flash('Pengguna berhasil ditambahkan.');
                }
                redirect('users.php');
            } catch (PDOException $e) {
                $errors[] = ($e->getCode() == 23000) ? 'Username sudah digunakan.' : 'Terjadi kesalahan database.';
            }
        }
        $row = $_POST;
        $action = $id ? 'edit' : 'add';
    } elseif ($do === 'delete') {
        require_perm('user.delete');
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $me) {
            flash('Anda tidak dapat menghapus akun yang sedang digunakan.', 'danger');
        } else {
            try {
                $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
                flash('Pengguna berhasil dihapus.');
            } catch (PDOException $e) {
                flash('Pengguna tidak dapat dihapus karena sudah memiliki riwayat transaksi. Nonaktifkan saja akunnya.', 'danger');
            }
        }
        redirect('users.php');
    }
}

if ($action === 'add') require_perm('user.create');
if ($action === 'edit') {
    require_perm('user.update');
    if ($row === null) {
        $st = $pdo->prepare('SELECT * FROM users WHERE id=?');
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $row = $st->fetch();
        if (!$row) { flash('Data tidak ditemukan.', 'danger'); redirect('users.php'); }
    }
}

$title = 'Manajemen Pengguna';
include __DIR__ . '/inc/header.php';

if ($action === 'list'):
    $rows = $pdo->query('SELECT u.*, r.nama_role FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.id')->fetchAll();
?>
<div class="toolbar">
    <?php if (can('user.create')): ?><a class="btn btn-primary right" href="users.php?action=add">+ Tambah Pengguna</a><?php endif; ?>
</div>
<table class="data">
    <tr><th style="width:50px">No</th><th>Nama</th><th>Username</th><th>Role</th><th class="center">Status</th><th style="width:140px">Aksi</th></tr>
    <?php foreach ($rows as $i => $r): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($r['nama']) ?></td>
        <td><code><?= e($r['username']) ?></code></td>
        <td><span class="badge badge-role"><?= e($r['nama_role']) ?></span></td>
        <td class="center"><span class="badge <?= $r['aktif'] ? 'badge-ok' : 'badge-low' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
        <td>
            <?php if (can('user.update')): ?><a class="btn btn-sm" href="users.php?action=edit&id=<?= (int)$r['id'] ?>">Edit</a><?php endif; ?>
            <?php if (can('user.delete') && (int)$r['id'] !== $me) echo delete_form('users.php', $r['id']); ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php else:
    $roles = $pdo->query('SELECT id, nama_role FROM roles ORDER BY id')->fetchAll();
    $isSelf = (int)($row['id'] ?? 0) === $me;
?>
<div class="panel formbox">
    <h3><?= $action === 'edit' ? 'Edit' : 'Tambah' ?> Pengguna</h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="save">
        <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
        <label>Nama Lengkap</label>
        <input type="text" name="nama" value="<?= e($row['nama'] ?? '') ?>" required>
        <div class="formrow">
            <div class="col"><label>Username</label><input type="text" name="username" value="<?= e($row['username'] ?? '') ?>" required></div>
            <div class="col"><label>Password <?= $action === 'edit' ? '(kosongkan jika tidak diubah)' : '' ?></label><input type="password" name="password" <?= $action === 'add' ? 'required' : '' ?>></div>
        </div>
        <label>Role</label>
        <select name="role_id" required <?= $isSelf ? 'disabled' : '' ?>>
            <?php foreach ($roles as $r): ?><option value="<?= (int)$r['id'] ?>" <?= ($row['role_id'] ?? 0) == $r['id'] ? 'selected' : '' ?>><?= e($r['nama_role']) ?></option><?php endforeach; ?>
        </select>
        <label><input type="checkbox" name="aktif" value="1" <?= (!isset($row) || !empty($row['aktif'])) ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>> Akun aktif</label>
        <?php if ($isSelf): ?><p class="muted">Role dan status akun Anda sendiri tidak dapat diubah.</p><?php endif; ?>
        <div class="formactions"><button class="btn btn-primary">Simpan</button> <a class="btn" href="users.php">Batal</a></div>
    </form>
</div>
<?php endif; include __DIR__ . '/inc/footer.php'; ?>
