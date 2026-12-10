<?php
// Bootstrap: koneksi PDO, session handler, helper, autentikasi & RBAC
$config = require __DIR__ . '/../config.php';

class AppPDO extends PDO {
    public function lastInsertId(?string $name = null): string|false {
        if ($name === null && $this->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql') {
            try {
                $val = $this->query('SELECT LASTVAL()')->fetchColumn();
                return $val !== false ? (string)$val : false;
            } catch (Throwable $e) {
                return false;
            }
        }
        return parent::lastInsertId($name);
    }
}

class DbSessionHandler implements SessionHandlerInterface {
    private PDO $pdo;
    private int $ttl = 86400;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false {
        $st = $this->pdo->prepare('SELECT data FROM php_sessions WHERE id = ? AND expires_at >= ?');
        $st->execute([$id, time()]);
        $row = $st->fetch();
        if (!$row) return '';
        $decoded = base64_decode($row['data'], true);
        return $decoded !== false ? $decoded : '';
    }

    public function write(string $id, string $data): bool {
        $st = $this->pdo->prepare(
            'INSERT INTO php_sessions (id, data, expires_at) VALUES (?, ?, ?)
             ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, expires_at = EXCLUDED.expires_at'
        );
        $st->execute([$id, base64_encode($data), time() + $this->ttl]);
        return true;
    }

    public function destroy(string $id): bool {
        $st = $this->pdo->prepare('DELETE FROM php_sessions WHERE id = ?');
        $st->execute([$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false {
        $st = $this->pdo->prepare('DELETE FROM php_sessions WHERE expires_at < ?');
        $st->execute([time()]);
        return $st->rowCount();
    }
}

try {
    if (($config['db_driver'] ?? 'mysql') === 'pgsql') {
        $dsn = "pgsql:host={$config['db_host']};port={$config['db_port']};dbname={$config['db_name']};sslmode=require";
    } else {
        $port = $config['db_port'] ?? '3306';
        $dsn = "mysql:host={$config['db_host']};port={$port};dbname={$config['db_name']};charset=utf8mb4";
    }

    $pdo = new AppPDO(
        $dsn,
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal. Periksa pengaturan database.');
}

if (($config['db_driver'] ?? 'mysql') === 'pgsql') {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_set_save_handler(new DbSessionHandler($pdo), true);
}

session_start();
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

/* ---------- Helper umum ---------- */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function redirect($url) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('Location: ' . $url);
    exit;
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function flash($msg = null, $type = 'success') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

function delete_form($url, $id) {
    return '<form method="post" action="' . e($url) . '" class="inline" onsubmit="return confirm(\'Yakin ingin menghapus data ini?\');">'
        . csrf_field()
        . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . (int)$id . '">'
        . '<button class="btn btn-sm btn-danger">Hapus</button></form>';
}

/* ---------- Autentikasi & RBAC ---------- */
if (!empty($_SESSION['user']['id'])) {
    $st = $pdo->prepare('SELECT u.id, u.nama, u.username, u.aktif, u.role_id, r.nama_role
                         FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
    $st->execute([$_SESSION['user']['id']]);
    $u = $st->fetch();
    if (!$u || !$u['aktif']) {
        $_SESSION = [];
    } else {
        $_SESSION['user'] = $u;
        $st = $pdo->prepare('SELECT p.kode FROM role_permissions rp
                             JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?');
        $st->execute([$u['role_id']]);
        $_SESSION['perms'] = $st->fetchAll(PDO::FETCH_COLUMN);
    }
}

function is_logged_in() { return !empty($_SESSION['user']); }
function require_login() { if (!is_logged_in()) redirect('login.php'); }
function can($perm) { return in_array($perm, $_SESSION['perms'] ?? [], true); }

function require_perm($perm) {
    require_login();
    if (!can($perm)) {
        global $config, $title;
        http_response_code(403);
        $title = 'Akses Ditolak';
        include __DIR__ . '/header.php';
        echo '<div class="alert alert-danger"><strong>403 - Akses Ditolak.</strong> '
           . 'Role Anda (' . e($_SESSION['user']['nama_role']) . ') tidak memiliki izin <code>' . e($perm) . '</code> untuk membuka halaman/aksi ini.</div>'
           . '<a class="btn" href="dashboard.php">Kembali ke Dashboard</a>';
        include __DIR__ . '/footer.php';
        exit;
    }
}
