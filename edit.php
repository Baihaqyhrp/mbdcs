<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/produk_helper.php';
require_admin();
$db = db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare('SELECT sku, nama_produk, barcode, kategori, tahun_rilis, rating FROM produk WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
if (!$data) {
    flash('error', 'Produk tidak ditemukan.');
    header('Location: produk.php');
    exit;
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = ambil_input_produk();
    $errors = validasi_produk($data);
    if (!$errors) {
        try {
            $stmt = $db->prepare('UPDATE produk SET sku=?, nama_produk=?, barcode=?, kategori=?, tahun_rilis=?, rating=? WHERE id=?');
            $thn = (int)$data['tahun_rilis']; $rt = (float)$data['rating'];
            $stmt->bind_param('ssssidi', $data['sku'], $data['nama_produk'], $data['barcode'], $data['kategori'], $thn, $rt, $id);
            $stmt->execute();
            flash('success', 'Produk ID ' . $id . ' berhasil diperbarui.');
            header('Location: produk.php');
            exit;
        } catch (mysqli_sql_exception $ex) {
            $errors[] = pesan_error_db($ex);
        }
    }
}
$kategoriList = daftar_kategori($db);
$tombol = 'Simpan Perubahan';
$judul = 'Edit Produk #' . $id; $halaman = 'produk';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/form_produk.php';
include __DIR__ . '/includes/footer.php';
