<?php
/** Validasi input produk (dipakai tambah.php & edit.php). */
function ambil_input_produk(): array
{
    return [
        'sku'         => trim($_POST['sku'] ?? ''),
        'nama_produk' => trim($_POST['nama_produk'] ?? ''),
        'barcode'     => trim($_POST['barcode'] ?? ''),
        'kategori'    => trim($_POST['kategori'] ?? ''),
        'tahun_rilis' => trim($_POST['tahun_rilis'] ?? ''),
        'rating'      => trim($_POST['rating'] ?? ''),
    ];
}

function validasi_produk(array $d): array
{
    $err = [];
    foreach (['sku' => 'SKU', 'nama_produk' => 'Nama produk', 'barcode' => 'Barcode', 'kategori' => 'Kategori'] as $k => $label) {
        if ($d[$k] === '') $err[] = "$label wajib diisi.";
    }
    if (!ctype_digit($d['tahun_rilis']) || (int)$d['tahun_rilis'] < 1900 || (int)$d['tahun_rilis'] > 2100) {
        $err[] = 'Tahun rilis harus angka 1900–2100.';
    }
    if (!is_numeric($d['rating']) || (float)$d['rating'] < 0) {
        $err[] = 'Rating harus berupa angka (≥ 0).';
    }
    return $err;
}

function daftar_kategori(mysqli $db): array
{
    return array_column($db->query('SELECT DISTINCT kategori FROM produk ORDER BY kategori LIMIT 300')->fetch_all(MYSQLI_ASSOC), 'kategori');
}

function pesan_error_db(mysqli_sql_exception $ex): string
{
    if ((int)$ex->getCode() === 1062) {
        return 'SKU atau Barcode sudah dipakai produk lain (UNIQUE INDEX menolak duplikat).';
    }
    return 'Kesalahan database: ' . $ex->getMessage();
}
