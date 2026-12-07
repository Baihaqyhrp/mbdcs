<?php
require_once __DIR__ . '/config/auth.php';
require_login();
$db = db();

// ---------- Filter pencarian ----------
$sku      = trim($_GET['sku'] ?? '');
$barcode  = trim($_GET['barcode'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$rating   = trim($_GET['rating'] ?? '');
$nama     = trim($_GET['nama'] ?? '');

$where = []; $params = []; $types = '';
$like = fn($s) => addcslashes($s, '%_\\');
if ($sku !== '')      { $where[] = 'sku LIKE ?';         $params[] = $like($sku) . '%';     $types .= 's'; }
if ($barcode !== '')  { $where[] = 'barcode LIKE ?';     $params[] = $like($barcode) . '%'; $types .= 's'; }
if ($kategori !== '') { $where[] = 'kategori = ?';       $params[] = $kategori;             $types .= 's'; }
if ($rating !== '' && is_numeric($rating)) { $where[] = 'rating >= ?'; $params[] = (float)$rating; $types .= 'd'; }
if ($nama !== '')     { $where[] = 'nama_produk LIKE ?'; $params[] = '%' . $like($nama) . '%'; $types .= 's'; }
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// ---------- Pagination ----------
$perDipilih = (int)($_GET['per'] ?? 20);
$perHalaman = in_array($perDipilih, [10, 20, 50, 100], true) ? $perDipilih : 20;
if ($perHalaman <= 0) {
    $perHalaman = 20;
}
$halamanKini = max(1, (int)($_GET['page'] ?? 1));

$mulai = microtime(true);
$stmt = $db->prepare('SELECT COUNT(*) FROM produk' . $sqlWhere);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_row()[0];
$totalHal = max(1, (int)ceil($total / $perHalaman));
$halamanKini = min($halamanKini, $totalHal);
$offset = ($halamanKini - 1) * $perHalaman;

$stmt = $db->prepare('SELECT id, sku, nama_produk, barcode, kategori, tahun_rilis, rating FROM produk'
    . $sqlWhere . ' ORDER BY id DESC LIMIT ? OFFSET ?');
$p2 = array_merge($params, [$perHalaman, $offset]);
$stmt->bind_param($types . 'ii', ...$p2);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$waktuMs = round((microtime(true) - $mulai) * 1000, 2);

$daftarKategori = array_column($db->query('SELECT DISTINCT kategori FROM produk ORDER BY kategori LIMIT 300')->fetch_all(MYSQLI_ASSOC), 'kategori');

$filter = array_filter(['sku' => $sku, 'barcode' => $barcode, 'kategori' => $kategori, 'rating' => $rating, 'nama' => $nama, 'per' => $perHalaman], fn($v) => $v !== '');
$url = fn($hal) => 'produk.php?' . http_build_query($filter + ['page' => $hal]);

$judul = 'Data Produk'; $halaman = 'produk';
include __DIR__ . '/includes/header.php';
?>
<div class="card produk-filter-card">
    <form method="get" class="filter-form produk-filter">
        <div class="grow"><label>Nama produk</label><input type="text" name="nama" value="<?= e($nama) ?>" placeholder="Cari nama produk..."></div>
        <div><label>SKU (awalan)</label><input type="text" name="sku" value="<?= e($sku) ?>" placeholder="SKU-0001"></div>
        <div><label>Barcode (awalan)</label><input type="text" name="barcode" value="<?= e($barcode) ?>" placeholder="Barcode"></div>
        <div><label>Kategori</label>
            <select name="kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($daftarKategori as $k): ?>
                    <option value="<?= e($k) ?>" <?= $k === $kategori ? 'selected' : '' ?>><?= e($k) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div><label>Rating minimal</label><input type="number" min="0" step="0.1" name="rating" value="<?= e($rating) ?>" placeholder="0.0"></div>
        <div><label>Per halaman</label>
            <select name="per"><?php foreach ([10, 20, 50, 100] as $n): ?>
                <option value="<?= $n ?>" <?= $n === $perHalaman ? 'selected' : '' ?>><?= $n ?> baris</option><?php endforeach; ?></select></div>
        <div class="filter-actions">
            <button class="btn btn-primary" type="submit">Cari</button>
            <a class="btn btn-ghost" href="produk.php">Reset</a>
            <?php if (is_admin()): ?><a class="btn btn-success" href="tambah.php">+ Tambah</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card produk-table-card">
    <div class="card-head produk-result-head">
        <div>
            <h3>Data Produk</h3>
            <span class="muted small"><?= number_format($total) ?> produk ditemukan</span>
        </div>
        <span class="muted small">Halaman <?= $halamanKini ?> dari <?= number_format($totalHal) ?> · <?= $waktuMs ?> ms</span>
    </div>
    <div class="table-wrap produk-table-wrap">
        <table class="table table-hover produk-table">
            <thead><tr><th>ID</th><th>SKU</th><th>Nama Produk</th><th>Barcode</th><th>Kategori</th><th>Tahun</th><th>Rating</th><?php if (is_admin()): ?><th>Aksi</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="8" class="center muted">Tidak ada data yang cocok.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['id']) ?></td>
                    <td><code><?= e($r['sku']) ?></code></td>
                    <td><?= e($r['nama_produk']) ?></td>
                    <td><?= e($r['barcode']) ?></td>
                    <td><span class="badge badge-blue"><?= e($r['kategori']) ?></span></td>
                    <td><?= e($r['tahun_rilis']) ?></td>
                    <td>★ <?= e($r['rating']) ?></td>
                    <?php if (is_admin()): ?>
                    <td class="aksi">
                        <a class="btn btn-sm btn-ghost" href="edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
                        <form method="post" action="hapus.php" data-confirm="Hapus produk <?= e($r['sku']) ?>?">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalHal > 1):
        $awal = max(1, $halamanKini - 2); $akhir = min($totalHal, $halamanKini + 2); ?>
    <nav class="pagination">
        <?php if ($halamanKini > 1): ?><a href="<?= $url(1) ?>">« Awal</a><a href="<?= $url($halamanKini - 1) ?>">‹ Sebelumnya</a><?php endif; ?>
        <?php for ($i = $awal; $i <= $akhir; $i++): ?>
            <a href="<?= $url($i) ?>" class="<?= $i === $halamanKini ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($halamanKini < $totalHal): ?><a href="<?= $url($halamanKini + 1) ?>">Berikutnya ›</a><a href="<?= $url($totalHal) ?>">Akhir »</a><?php endif; ?>
    </nav>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
