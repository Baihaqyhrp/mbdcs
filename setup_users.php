<?php
/**
 * setup_users.php — dijalankan SATU KALI.
 * Membuat tabel BARU `users` (untuk login) di database yang sama.
 * Tabel `produk` dan datanya TIDAK disentuh.
 * Setelah berhasil, HAPUS file ini.
 */
require_once __DIR__ . '/config/auth.php';

$pesan = []; $error = '';
if (config_belum_diisi()) {
    $error = 'config/database.php belum diisi.';
} else {
    try {
        $db = db();
        $db->query("CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            nama VARCHAR(100) NOT NULL,
            role ENUM('admin','user') NOT NULL DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pesan[] = 'Tabel `users` siap.';

        $jumlah = (int)$db->query('SELECT COUNT(*) c FROM users')->fetch_assoc()['c'];
        if ($jumlah === 0) {
            $akun = [
                ['admin', 'admin123', 'Administrator', 'admin'],
                ['user',  'user123',  'User Biasa',    'user'],
            ];
            $stmt = $db->prepare('INSERT INTO users (username, password_hash, nama, role) VALUES (?,?,?,?)');
            foreach ($akun as [$u, $p, $n, $r]) {
                $hash = password_hash($p, PASSWORD_DEFAULT);
                $stmt->bind_param('ssss', $u, $hash, $n, $r);
                $stmt->execute();
            }
            $pesan[] = 'Akun contoh dibuat: admin / admin123 dan user / user123.';
        } else {
            $stmt = $db->prepare('UPDATE users SET password_hash = ?, nama = ?, role = ? WHERE username = ?');
            foreach ([
                ['admin', 'admin123', 'Administrator', 'admin'],
                ['user', 'user123', 'User Biasa', 'user'],
            ] as [$u, $p, $n, $r]) {
                $hash = password_hash($p, PASSWORD_DEFAULT);
                $stmt->bind_param('ssss', $hash, $n, $r, $u);
                $stmt->execute();

                $ada = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
                $ada->bind_param('s', $u);
                $ada->execute();
                if (!$ada->get_result()->fetch_assoc()) {
                    $tambah = $db->prepare('INSERT INTO users (username, password_hash, nama, role) VALUES (?,?,?,?)');
                    $tambah->bind_param('ssss', $u, $hash, $n, $r);
                    $tambah->execute();
                }
            }
            $pesan[] = 'Akun contoh diperbarui: admin / admin123 dan user / user123.';
        }
    } catch (mysqli_sql_exception $ex) {
        $error = $ex->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup Users</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="auth-body">
<div class="auth-card">
    <h2>Setup Tabel Login</h2>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php else: foreach ($pesan as $p): ?>
        <div class="alert alert-success"><?= e($p) ?></div>
    <?php endforeach; ?>
        <p class="muted">Selesai. Hapus file <code>setup_users.php</code> lalu masuk lewat <a href="login.php">halaman login</a>.</p>
    <?php endif; ?>
</div>
</body></html>
