<?php
require_once __DIR__ . '/config/auth.php';
require_login();
$db = db();

$stat = $db->query('SELECT COUNT(*) total, COUNT(DISTINCT kategori) kategori,
                           ROUND(AVG(rating),2) avg_rating, MIN(tahun_rilis) tmin, MAX(tahun_rilis) tmax
                    FROM produk')->fetch_assoc();
$versi = $db->query('SELECT VERSION() v')->fetch_assoc()['v'];
$namaDb = $db->query('SELECT DATABASE() d')->fetch_assoc()['d'];
$ukuran = $db->query("SELECT ROUND(data_length/1024/1024,2) data_mb, ROUND(index_length/1024/1024,2) index_mb
                      FROM information_schema.TABLES
                      WHERE table_schema = DATABASE() AND table_name = 'produk'")->fetch_assoc();

$index = [];
foreach ($db->query('SHOW INDEX FROM produk') as $r) {
    $k = $r['Key_name'];
    $index[$k]['kolom'][]    = $r['Column_name'];
    $index[$k]['unik']       = ((int)$r['Non_unique'] === 0);
    $index[$k]['cardinality'] = $r['Cardinality'];
    $index[$k]['tipe']       = $r['Index_type'];
}

$kat = $db->query('SELECT kategori, COUNT(*) jml FROM produk GROUP BY kategori ORDER BY jml DESC LIMIT 10')->fetch_all(MYSQLI_ASSOC);
$thn = $db->query('SELECT tahun_rilis, COUNT(*) jml FROM produk GROUP BY tahun_rilis ORDER BY tahun_rilis')->fetch_all(MYSQLI_ASSOC);

$chartKat = ['type' => 'bar', 'labels' => array_column($kat, 'kategori'),
    'datasets' => [['label' => 'Jumlah produk', 'data' => array_map('intval', array_column($kat, 'jml')), 'backgroundColor' => '#6366f1']]];
$chartThn = ['type' => 'line', 'labels' => array_column($thn, 'tahun_rilis'),
    'datasets' => [['label' => 'Produk per tahun rilis', 'data' => array_map('intval', array_column($thn, 'jml')), 'borderColor' => '#0ea5e9', 'backgroundColor' => 'rgba(14,165,233,.15)', 'fill' => true, 'tension' => .3]]];

$judul = 'Dashboard'; $halaman = 'dashboard'; $pakai_chart = true;
include __DIR__ . '/includes/header.php';
?>
<div class="cards">
    <div class="card stat"><span class="stat-label">Total Produk</span><span class="stat-value"><?= number_format($stat['total']) ?></span></div>
    <div class="card stat"><span class="stat-label">Jumlah Kategori</span><span class="stat-value"><?= number_format($stat['kategori']) ?></span></div>
    <div class="card stat"><span class="stat-label">Rata-rata Rating</span><span class="stat-value"><?= e($stat['avg_rating']) ?></span></div>
    <div class="card stat"><span class="stat-label">Tahun Rilis</span><span class="stat-value small"><?= e($stat['tmin']) ?> – <?= e($stat['tmax']) ?></span></div>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Informasi Database</h3>
        <table class="table">
            <tr><th>Versi MySQL</th><td><?= e($versi) ?></td></tr>
            <tr><th>Database</th><td><?= e($namaDb) ?></td></tr>
            <tr><th>Host : Port</th><td><?= e(DB_HOST) ?> : <?= e(DB_PORT) ?></td></tr>
            <tr><th>Ukuran data</th><td><?= e($ukuran['data_mb'] ?? '-') ?> MB</td></tr>
            <tr><th>Ukuran index</th><td><?= e($ukuran['index_mb'] ?? '-') ?> MB</td></tr>
            <tr><th>EXPLAIN ANALYZE</th><td><?= (stripos($versi, 'mariadb') === false && version_compare($versi, '8.0.18', '>=')) ? '<span class="badge badge-green">Didukung</span>' : '<span class="badge badge-red">Tidak didukung</span>' ?></td></tr>
        </table>
    </div>
    <div class="card">
        <h3>Daftar Index pada tabel <code>produk</code></h3>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Nama Index</th><th>Kolom</th><th>Jenis</th><th>Cardinality</th></tr></thead>
            <tbody>
            <?php foreach ($index as $nama => $i): ?>
                <tr>
                    <td><b><?= e($nama) ?></b></td>
                    <td><?= e(implode(', ', $i['kolom'])) ?></td>
                    <td><?= $i['unik'] ? '<span class="badge badge-blue">UNIQUE</span>' : '<span class="badge badge-gray">INDEX</span>' ?></td>
                    <td><?= number_format((int)$i['cardinality']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>

<div class="grid-2">
    <div class="card"><h3>10 Kategori Terbanyak</h3><div class="chart-box"><canvas data-chart="<?= e(json_encode($chartKat)) ?>"></canvas></div></div>
    <div class="card"><h3>Distribusi Tahun Rilis</h3><div class="chart-box"><canvas data-chart="<?= e(json_encode($chartThn)) ?>"></canvas></div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
