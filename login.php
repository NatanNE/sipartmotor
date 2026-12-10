<?php
require __DIR__ . '/inc/bootstrap.php';
if (is_logged_in()) redirect('dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $st = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([$username]);
    $u = $st->fetch();
    if ($u && $u['aktif'] && password_verify($password, $u['password'])) {
        // Upgrade hash ke algoritma default PHP (bcrypt) bila perlu
        if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $u['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id']];
        redirect('dashboard.php');
    }
    $error = 'Username atau password salah, atau akun tidak aktif.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - <?= e($config['app_name']) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="loginpage">
<div class="loginbox">
    <h1><?= e($config['app_name']) ?></h1>
    <p class="muted">Sistem Informasi Sparepart Motor</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Username</label>
        <input type="text" name="username" required autofocus>
        <label>Password</label>
        <input type="password" name="password" required>
        <button class="btn btn-primary btn-block">Masuk</button>
    </form>
</div>
</body>
</html>
