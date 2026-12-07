<?php
/**
 * config/database.php
 * Koneksi PHP -> MySQL (database yang SUDAH ADA).
 */

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'toko_index';
const DB_USER = 'root';
const DB_PASS = '';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function config_belum_diisi(): bool
{
    return strpos(DB_NAME, 'GANTI_') === 0
        || strpos(DB_USER, 'GANTI_') === 0
        || strpos(DB_PASS, 'GANTI_') === 0;
}

/** Mengembalikan satu koneksi mysqli yang dipakai ulang. */
function db(): mysqli
{
    static $koneksi = null;
    if ($koneksi instanceof mysqli) {
        return $koneksi;
    }
    $koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $koneksi->set_charset('utf8mb4');
    return $koneksi;
}

