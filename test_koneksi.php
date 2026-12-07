<?php
/**
 * test_koneksi.php — Menguji koneksi PHP ke MySQL (tahap 1 demo).
 * Buka: http://localhost/index_performance/test_koneksi.php
 */
require_once __DIR__ . '/config/database.php';

$ok = false; $error = ''; $info = [];

if (config_belum_diisi()) {
    $error = 'File config/database.php belum diisi. Ganti DB_NAME, DB_USER, DB_PASS.';
} else {
    try {
        $db = db();
        $info['Versi MySQL']   = $db->query('SELECT VERSION() v')->fetch_assoc()['v'];
        $info['Database aktif'] = $db->query('SELECT DATABASE() d')->fetch_assoc()['d'];
        $info['Host / Port']   = DB_HOST . ' : ' . DB_PORT;
        $info['Jumlah baris tabel produk'] = number_format((int)$db->query('SELECT COUNT(*) c FROM produk')->fetch_assoc()['c']);
        $idx = [];
        foreach ($db->query('SHOW INDEX FROM produk') as $r) {
            $idx[$r['Key_name']][] = $r['Column_name'];
        }
        $info['Index pada tabel produk'] = $idx;
        $ok = true;
    } catch (mysqli_sql_exception $ex) {
        $error = '[' . $ex->getCode() . '] ' . $ex->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tes Koneksi</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="auth-body">
<div class="auth-card" style="max-width:620px">
    <h2>Tes Koneksi PHP → MySQL</h2>
    <?php if ($ok): ?>
        <div class="alert alert-success">✔ Koneksi BERHASIL. PHP terhubung ke database yang sudah ada.</div>
        <table class="table">
            <?php foreach ($info as $k => $v): ?>
                <tr><th><?= e2($k) ?></th><td>
                    <?php if (is_array($v)): foreach ($v as $nama => $kolom): ?>
                        <span class="badge badge-blue"><?= e2($nama) ?> (<?= e2(implode(', ', $kolom)) ?>)</span>
                    <?php endforeach; else: echo e2($v); endif; ?>
                </td></tr>
            <?php endforeach; ?>
        </table>
        <p class="muted">Langkah berikutnya: jalankan <a href="setup_users.php">setup_users.php</a> sekali untuk membuat tabel login.</p>
    <?php else: ?>
        <div class="alert alert-error">✘ Koneksi GAGAL.<br><small><?= e2($error) ?></small></div>
        <p class="muted">Periksa nilai di <code>config/database.php</code> dan pastikan MySQL di Laragon sudah Start.</p>
    <?php endif; ?>
</div>
</body></html>
<?php function e2($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } ?>
