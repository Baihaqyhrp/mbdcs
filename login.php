<?php
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (config_belum_diisi()) {
        $error = 'Konfigurasi database belum diisi (config/database.php).';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = db()->prepare('SELECT id, username, password_hash, nama, role FROM users WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $u = $stmt->get_result()->fetch_assoc();
            if ($u && password_verify($password, $u['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => $u['id'], 'username' => $u['username'], 'nama' => $u['nama'], 'role' => $u['role']];
                header('Location: dashboard.php');
                exit;
            }
            $error = 'Username atau password salah.';
        } catch (mysqli_sql_exception $ex) {
            $error = ($ex->getCode() === 1146)
                ? 'Tabel users belum ada. Jalankan setup_users.php dulu.'
                : 'Kesalahan database: ' . $ex->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Index Performance</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-card">
    <div class="brand center"><span class="brand-logo">⚡</span> Index<span>Performance</span></div>
    <p class="muted center">Aplikasi uji performa INDEX MySQL — Praktikum Basis Data</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <label>Username</label>
        <input type="text" name="username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
        <label>Password</label>
        <input type="password" name="password" required>
        <button class="btn btn-primary btn-block" type="submit">Masuk</button>
    </form>
    <p class="muted center small">Role: <b>admin</b> (CRUD penuh) · <b>user</b> (hanya lihat &amp; uji)</p>
</div>
</body>
</html>
