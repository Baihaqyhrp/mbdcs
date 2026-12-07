<?php
require_once __DIR__ . '/config/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: produk.php');
    exit;
}
csrf_check();

$id = (int)($_POST['id'] ?? 0);
try {
    $stmt = db()->prepare('DELETE FROM produk WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    flash($stmt->affected_rows > 0 ? 'success' : 'error',
          $stmt->affected_rows > 0 ? "Produk ID $id berhasil dihapus." : 'Produk tidak ditemukan.');
} catch (mysqli_sql_exception $ex) {
    flash('error', 'Gagal menghapus: ' . $ex->getMessage());
}
header('Location: produk.php');
exit;
