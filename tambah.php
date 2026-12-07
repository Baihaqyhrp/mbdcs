<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/produk_helper.php';
require_admin();
$db = db();

$data = ['sku' => '', 'nama_produk' => '', 'barcode' => '', 'kategori' => '', 'tahun_rilis' => date('Y'), 'rating' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = ambil_input_produk();
    $errors = validasi_produk($data);
    if (!$errors) {
        try {
            $stmt = $db->prepare('INSERT INTO produk (sku, nama_produk, barcode, kategori, tahun_rilis, rating) VALUES (?,?,?,?,?,?)');
            $thn = (int)$data['tahun_rilis']; $rt = (float)$data['rating'];
            $stmt->bind_param('ssssid', $data['sku'], $data['nama_produk'], $data['barcode'], $data['kategori'], $thn, $rt);
            $stmt->execute();
            flash('success', 'Produk berhasil ditambahkan (ID ' . $db->insert_id . ').');
            header('Location: produk.php');
            exit;
        } catch (mysqli_sql_exception $ex) {
            $errors[] = pesan_error_db($ex);
        }
    }
}
$kategoriList = daftar_kategori($db);
$tombol = 'Simpan Produk';
$judul = 'Tambah Produk'; $halaman = 'produk';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/form_produk.php';
include __DIR__ . '/includes/footer.php';
