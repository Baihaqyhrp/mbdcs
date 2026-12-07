<?php
/**
 * perbandingan.php — Uji performa pencarian TANPA INDEX vs DENGAN INDEX.
 * - Tanpa index : IGNORE INDEX (idx_xxx)  -> optimizer dipaksa full table scan
 * - Dengan index: FORCE INDEX  (idx_xxx)  -> optimizer dipaksa memakai index
 * Tidak ada index yang dihapus/diubah. Kedua query identik, hanya beda hint.
 */
require_once __DIR__ . '/config/auth.php';
require_login();
set_time_limit(180);
$db = db();

$versi = $db->query('SELECT VERSION() v')->fetch_assoc()['v'];
$dukungAnalyze = stripos($versi, 'mariadb') === false
    && version_compare(preg_replace('/[^0-9.].*/', '', $versi), '8.0.18', '>=');

$jenisMap = [
    'sku'      => ['label' => 'SKU (UNIQUE)',      'index' => 'idx_sku'],
    'barcode'  => ['label' => 'Barcode (UNIQUE)',  'index' => 'idx_barcode'],
    'kategori' => ['label' => 'Kategori',          'index' => 'idx_kategori'],
    'rating'   => ['label' => 'Rating',            'index' => 'idx_rating'],
];

// Index yang benar-benar ada di tabel
$indexAda = [];
foreach ($db->query('SHOW INDEX FROM produk') as $r) $indexAda[$r['Key_name']] = true;
$indexHilang = array_filter(array_column($jenisMap, 'index'), fn($i) => empty($indexAda[$i]));

function innodb_rows_read(mysqli $db): ?int
{
    try {
        $r = $db->query("SHOW SESSION STATUS LIKE 'Innodb_rows_read'")->fetch_row();
        return $r ? (int)$r[1] : null;
    } catch (mysqli_sql_exception $e) { return null; }
}

function jalankan_uji(mysqli $db, string $sql, int $ulang, bool $analyze): array
{
    // warm-up (tidak dihitung) supaya kondisi buffer pool adil untuk kedua metode
    $r = $db->query($sql); $r->free();

    $waktu = []; $hasil = null; $dibaca = null;
    for ($i = 0; $i < $ulang; $i++) {
        $sebelum = ($i === 0) ? innodb_rows_read($db) : null;
        $t = hrtime(true);
        $r = $db->query($sql);
        $hasil = $r->fetch_assoc();
        $r->free();
        $waktu[] = (hrtime(true) - $t) / 1e6;
        if ($i === 0 && $sebelum !== null) {
            $sesudah = innodb_rows_read($db);
            $dibaca = $sesudah !== null ? $sesudah - $sebelum : null;
        }
    }

    $explain = $db->query('EXPLAIN ' . $sql)->fetch_all(MYSQLI_ASSOC);
    $teksAnalyze = null; $analyzeMs = null;
    if ($analyze) {
        try {
            $row = $db->query('EXPLAIN ANALYZE ' . $sql)->fetch_row();
            $teksAnalyze = $row[0] ?? null;
            if ($teksAnalyze && preg_match('/actual time=[\d.]+\.\.([\d.]+)/', $teksAnalyze, $m)) $analyzeMs = (float)$m[1];
        } catch (mysqli_sql_exception $e) { $teksAnalyze = 'EXPLAIN ANALYZE gagal: ' . $e->getMessage(); }
    }

    return [
        'waktu' => $waktu, 'avg' => array_sum($waktu) / count($waktu), 'min' => min($waktu), 'max' => max($waktu),
        'explain' => $explain, 'analyze' => $teksAnalyze, 'analyze_ms' => $analyzeMs,
        'dibaca' => $dibaca, 'hasil' => $hasil,
        'rows_explain' => array_sum(array_map(fn($x) => (int)($x['rows'] ?? 0), $explain)),
    ];
}

// ---------- Proses form ----------
$error = ''; $uji = null;
$_SESSION['riwayat'] = $_SESSION['riwayat'] ?? [];
$form = ['jenis' => 'sku', 'nilai' => '', 'op' => '=', 'ulang' => 5];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['aksi'] ?? '') === 'reset') {
        $_SESSION['riwayat'] = [];
        header('Location: perbandingan.php'); exit;
    }
    $form['jenis'] = $_POST['jenis'] ?? 'sku';
    $form['nilai'] = trim($_POST['nilai'] ?? '');
    $form['op']    = $_POST['op'] ?? '=';
    $form['ulang'] = max(1, min(10, (int)($_POST['ulang'] ?? 5)));

    if (!isset($jenisMap[$form['jenis']])) {
        $error = 'Jenis pencarian tidak valid.';
    } elseif ($form['nilai'] === '') {
        $error = 'Nilai pencarian wajib diisi.';
    } elseif ($indexHilang && in_array($jenisMap[$form['jenis']]['index'], $indexHilang, true)) {
        $error = 'Index ' . $jenisMap[$form['jenis']]['index'] . ' tidak ditemukan di tabel produk.';
    } else {
        $jenis = $form['jenis']; $idx = $jenisMap[$jenis]['index'];
        if ($jenis === 'rating') {
            if (!is_numeric($form['nilai'])) { $error = 'Rating harus berupa angka.'; }
            $op = in_array($form['op'], ['=', '>=', '<=', '>', '<'], true) ? $form['op'] : '=';
            $kondisi = "rating $op " . (0 + $form['nilai']);
        } else {
            $kondisi = "$jenis = '" . $db->real_escape_string($form['nilai']) . "'";
        }

        if (!$error) {
            $buatSql = fn(string $hint) =>
                "SELECT COUNT(*) AS total_baris, SUM(id) AS sum_id, MIN(id) AS min_id, MAX(id) AS max_id\nFROM produk $hint\nWHERE $kondisi";
            $sqlTanpa  = $buatSql("IGNORE INDEX ($idx)");
            $sqlDengan = $buatSql("FORCE INDEX ($idx)");
            try {
                $tanpa  = jalankan_uji($db, $sqlTanpa,  $form['ulang'], $dukungAnalyze);
                $dengan = jalankan_uji($db, $sqlDengan, $form['ulang'], $dukungAnalyze);
                $sama = ($tanpa['hasil'] == $dengan['hasil']);
                $selisih = $tanpa['avg'] - $dengan['avg'];
                $persen  = $tanpa['avg'] > 0 ? ($selisih / $tanpa['avg']) * 100 : 0;
                $kali    = $tanpa['avg'] / max($dengan['avg'], 0.001);
                $preview = $db->query("SELECT id, sku, nama_produk, barcode, kategori, tahun_rilis, rating FROM produk FORCE INDEX ($idx) WHERE $kondisi LIMIT 10")->fetch_all(MYSQLI_ASSOC);
                $uji = compact('sqlTanpa', 'sqlDengan', 'tanpa', 'dengan', 'sama', 'persen', 'kali', 'preview', 'idx');

                $label = $jenisMap[$jenis]['label'] . ' ' . ($jenis === 'rating' ? $op : '=') . ' ' . $form['nilai'];
                $_SESSION['riwayat'][] = [
                    'label' => mb_strimwidth($label, 0, 24, '…'),
                    'avg_no' => round($tanpa['avg'], 3), 'avg_idx' => round($dengan['avg'], 3),
                    'rows_no' => $tanpa['dibaca'] ?? $tanpa['rows_explain'], 'rows_idx' => $dengan['dibaca'] ?? $dengan['rows_explain'],
                ];
                $_SESSION['riwayat'] = array_slice($_SESSION['riwayat'], -8);
            } catch (mysqli_sql_exception $ex) {
                $error = 'Query gagal: ' . $ex->getMessage();
            }
        }
    }
}

// Contoh data (lookup PK -> cepat) untuk mengisi form
$contoh = null;
try {
    $mm = $db->query('SELECT MIN(id) a, MAX(id) b FROM produk')->fetch_assoc();
    $rid = random_int((int)$mm['a'], (int)$mm['b']);
    $stmt = $db->prepare('SELECT sku, barcode, kategori, rating FROM produk WHERE id >= ? ORDER BY id LIMIT 1');
    $stmt->bind_param('i', $rid); $stmt->execute();
    $contoh = $stmt->get_result()->fetch_assoc();
} catch (Throwable $t) {}
$daftarKategori = array_column($db->query('SELECT DISTINCT kategori FROM produk ORDER BY kategori LIMIT 300')->fetch_all(MYSQLI_ASSOC), 'kategori');

// Data grafik dari riwayat
$rw = $_SESSION['riwayat'];
$chartWaktu = ['type' => 'bar', 'labels' => array_column($rw, 'label'), 'datasets' => [
    ['label' => 'Tanpa INDEX (ms)', 'data' => array_column($rw, 'avg_no'),  'backgroundColor' => '#ef4444'],
    ['label' => 'Dengan INDEX (ms)', 'data' => array_column($rw, 'avg_idx'), 'backgroundColor' => '#22c55e']]];
$chartRows = ['type' => 'bar', 'labels' => array_column($rw, 'label'), 'datasets' => [
    ['label' => 'Tanpa INDEX (baris)', 'data' => array_column($rw, 'rows_no'),  'backgroundColor' => '#f97316'],
    ['label' => 'Dengan INDEX (baris)', 'data' => array_column($rw, 'rows_idx'), 'backgroundColor' => '#0ea5e9']]];

function tabel_explain(array $rows): void
{
    if (!$rows) return;
    echo '<div class="table-wrap"><table class="table table-sm"><thead><tr>';
    foreach (array_keys($rows[0]) as $k) echo '<th>' . e($k) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $k => $v) {
            $v = $v ?? 'NULL';
            if ($k === 'type') {
                $cls = $v === 'ALL' ? 'badge-red' : (in_array($v, ['index']) ? 'badge-orange' : 'badge-green');
                echo '<td><span class="badge ' . $cls . '">' . e($v) . '</span></td>';
            } else echo '<td>' . e($v) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

$judul = 'Uji Performa INDEX'; $halaman = 'perbandingan'; $pakai_chart = true;
include __DIR__ . '/includes/header.php';
?>
<?php if ($indexHilang): ?>
    <div class="alert alert-error">Index berikut tidak ditemukan di tabel <code>produk</code>: <b><?= e(implode(', ', $indexHilang)) ?></b>. Cek dengan <code>SHOW INDEX FROM produk;</code> di DataGrip.</div>
<?php endif; ?>
<?php if (!$dukungAnalyze): ?>
    <div class="alert alert-warning">Versi server <b><?= e($versi) ?></b> tidak mendukung <code>EXPLAIN ANALYZE</code> (perlu MySQL ≥ 8.0.18). Bagian itu dilewati; EXPLAIN biasa dan waktu eksekusi tetap tampil.</div>
<?php endif; ?>

<div class="card">
    <h3>Pengaturan Pengujian</h3>
    <form method="post" class="filter-form">
        <?= csrf_field() ?>
        <div><label>Cari berdasarkan</label>
            <select name="jenis" id="jenis">
                <?php foreach ($jenisMap as $k => $j): ?>
                    <option value="<?= $k ?>" <?= $form['jenis'] === $k ? 'selected' : '' ?>><?= e($j['label']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div id="opBox"><label>Operator (rating)</label>
            <select name="op"><?php foreach (['=', '>=', '<=', '>', '<'] as $o): ?><option <?= $form['op'] === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></div>
        <div class="grow"><label>Nilai yang dicari</label>
            <input type="text" name="nilai" id="nilai" list="listKategori" value="<?= e($form['nilai']) ?>" placeholder="isi nilai SKU / barcode / kategori / rating" required>
            <datalist id="listKategori"><?php foreach ($daftarKategori as $k): ?><option value="<?= e($k) ?>"><?php endforeach; ?></datalist></div>
        <div><label>Ulangi (kali)</label><input type="number" name="ulang" min="1" max="10" value="<?= (int)$form['ulang'] ?>"></div>
        <div class="filter-actions"><button class="btn btn-primary" type="submit" data-loading="Menjalankan...">⚡ Jalankan Uji</button></div>
    </form>
    <?php if ($contoh): ?>
    <p class="muted small">Contoh data nyata (klik untuk mengisi):
        <button type="button" class="chip" data-fill="sku" data-nilai="<?= e($contoh['sku']) ?>">SKU: <?= e($contoh['sku']) ?></button>
        <button type="button" class="chip" data-fill="barcode" data-nilai="<?= e($contoh['barcode']) ?>">Barcode: <?= e($contoh['barcode']) ?></button>
        <button type="button" class="chip" data-fill="kategori" data-nilai="<?= e($contoh['kategori']) ?>">Kategori: <?= e($contoh['kategori']) ?></button>
        <button type="button" class="chip" data-fill="rating" data-nilai="<?= e($contoh['rating']) ?>">Rating: <?= e($contoh['rating']) ?></button>
    </p>
    <?php endif; ?>
    <p class="muted small">Tanpa INDEX = <code>IGNORE INDEX</code> · Dengan INDEX = <code>FORCE INDEX</code>. Query sama persis, index tidak dihapus/diubah. Waktu = rata-rata dari beberapa kali jalan setelah 1× warm-up.</p>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<?php if ($uji): extract($uji); ?>
    <div class="cards">
        <div class="card stat bad"><span class="stat-label">Tanpa INDEX (rata-rata)</span><span class="stat-value"><?= number_format($tanpa['avg'], 3) ?> ms</span></div>
        <div class="card stat good"><span class="stat-label">Dengan INDEX (rata-rata)</span><span class="stat-value"><?= number_format($dengan['avg'], 3) ?> ms</span></div>
        <div class="card stat"><span class="stat-label">Peningkatan</span><span class="stat-value"><?= number_format($persen, 1) ?>%</span><small>lebih cepat</small></div>
        <div class="card stat"><span class="stat-label">Kelipatan</span><span class="stat-value"><?= number_format($kali, 1) ?>×</span><small>lebih cepat</small></div>
    </div>

    <div class="alert <?= $sama ? 'alert-success' : 'alert-error' ?>">
        <?php if ($sama): ?>✔ Hasil data IDENTIK pada kedua metode: <b><?= number_format((int)$tanpa['hasil']['total_baris']) ?></b> baris cocok (SUM id = <?= e($tanpa['hasil']['sum_id'] ?? '-') ?>, MIN id = <?= e($tanpa['hasil']['min_id'] ?? '-') ?>, MAX id = <?= e($tanpa['hasil']['max_id'] ?? '-') ?>).
        <?php else: ?>✘ Hasil kedua metode BERBEDA. Periksa query.<?php endif; ?>
    </div>

    <div class="grid-2">
        <?php foreach ([['TANPA INDEX', 'IGNORE INDEX', $sqlTanpa, $tanpa, 'bad'], ['DENGAN INDEX', 'FORCE INDEX', $sqlDengan, $dengan, 'good']] as [$judulM, $hint, $sql, $r, $kelas]): ?>
        <div class="card metode <?= $kelas ?>">
            <h3><?= $judulM ?> <small>(<?= $hint ?>)</small></h3>
            <h4>Query SQL</h4><pre class="sql"><?= e($sql) ?></pre>
            <h4>EXPLAIN</h4><?php tabel_explain($r['explain']); ?>
            <h4>Statistik</h4>
            <table class="table table-sm">
                <tr><th>Waktu rata-rata</th><td><?= number_format($r['avg'], 3) ?> ms</td></tr>
                <tr><th>Tercepat / Terlambat</th><td><?= number_format($r['min'], 3) ?> / <?= number_format($r['max'], 3) ?> ms</td></tr>
                <tr><th>Tiap percobaan</th><td><?= e(implode(' · ', array_map(fn($w) => number_format($w, 2), $r['waktu']))) ?> ms</td></tr>
                <tr><th>Baris diperiksa (estimasi EXPLAIN)</th><td><?= number_format($r['rows_explain']) ?></td></tr>
                <tr><th>Baris dibaca InnoDB (aktual)</th><td><?= $r['dibaca'] !== null ? number_format($r['dibaca']) : '-' ?></td></tr>
                <?php if ($r['analyze_ms'] !== null): ?><tr><th>Waktu EXPLAIN ANALYZE</th><td><?= number_format($r['analyze_ms'], 3) ?> ms</td></tr><?php endif; ?>
            </table>
            <?php if ($r['analyze']): ?><h4>EXPLAIN ANALYZE</h4><pre class="sql"><?= e($r['analyze']) ?></pre><?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($preview): ?>
    <div class="card"><h3>Contoh hasil data (maks. 10 baris)</h3>
        <div class="table-wrap"><table class="table table-sm"><thead><tr><?php foreach (array_keys($preview[0]) as $k): ?><th><?= e($k) ?></th><?php endforeach; ?></tr></thead>
        <tbody><?php foreach ($preview as $p): ?><tr><?php foreach ($p as $v): ?><td><?= e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
    </div>
    <?php endif; ?>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <h3>Grafik Perbandingan <small class="muted">(riwayat <?= count($rw) ?> pengujian terakhir)</small></h3>
        <?php if ($rw): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="reset"><button class="btn btn-sm btn-ghost" type="submit">Bersihkan riwayat</button></form>
        <?php endif; ?>
    </div>
    <?php if ($rw): ?>
    <div class="grid-2">
        <div><h4>Waktu eksekusi rata-rata (ms)</h4><div class="chart-box"><canvas data-chart="<?= e(json_encode($chartWaktu)) ?>"></canvas></div></div>
        <div><h4>Jumlah baris diperiksa</h4><div class="chart-box"><canvas data-chart="<?= e(json_encode($chartRows)) ?>"></canvas></div></div>
    </div>
    <div class="table-wrap"><table class="table table-sm">
        <thead><tr><th>Pengujian</th><th>Tanpa INDEX (ms)</th><th>Dengan INDEX (ms)</th><th>Kelipatan</th><th>Baris (tanpa)</th><th>Baris (dengan)</th></tr></thead>
        <tbody><?php foreach ($rw as $x): ?><tr>
            <td><?= e($x['label']) ?></td><td><?= number_format($x['avg_no'], 3) ?></td><td><?= number_format($x['avg_idx'], 3) ?></td>
            <td><b><?= number_format($x['avg_no'] / max($x['avg_idx'], 0.001), 1) ?>×</b></td>
            <td><?= number_format($x['rows_no']) ?></td><td><?= number_format($x['rows_idx']) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
    <?php else: ?>
        <p class="muted">Belum ada pengujian. Jalankan uji di atas; hasilnya akan muncul di sini dalam bentuk tabel dan grafik.</p>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
