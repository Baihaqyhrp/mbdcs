<?php
/** Form dipakai bersama oleh tambah.php dan edit.php. Butuh: $data (array), $errors (array), $kategoriList, $tombol */
?>
<form method="post" class="card form-card">
    <?= csrf_field() ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <div class="form-grid">
        <div><label>SKU *</label><input type="text" name="sku" value="<?= e($data['sku']) ?>" required></div>
        <div><label>Barcode *</label><input type="text" name="barcode" value="<?= e($data['barcode']) ?>" required></div>
        <div class="span-2"><label>Nama Produk *</label><input type="text" name="nama_produk" value="<?= e($data['nama_produk']) ?>" required></div>
        <div><label>Kategori *</label>
            <input type="text" name="kategori" list="listKategori" value="<?= e($data['kategori']) ?>" required>
            <datalist id="listKategori"><?php foreach ($kategoriList as $k): ?><option value="<?= e($k) ?>"><?php endforeach; ?></datalist></div>
        <div><label>Tahun Rilis *</label><input type="number" name="tahun_rilis" min="1900" max="2100" value="<?= e($data['tahun_rilis']) ?>" required></div>
        <div><label>Rating *</label><input type="number" name="rating" step="0.1" min="0" value="<?= e($data['rating']) ?>" required></div>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= e($tombol) ?></button>
        <a class="btn btn-ghost" href="produk.php">Batal</a>
    </div>
</form>
