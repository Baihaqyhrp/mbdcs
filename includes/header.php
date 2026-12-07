<?php
/**
 * includes/header.php
 * Pakai di setiap halaman setelah require_login():
 *   $judul = 'Dashboard'; $halaman = 'dashboard'; include 'includes/header.php';
 */
$user    = current_user();
$halaman = $halaman ?? '';
$judul   = $judul ?? 'Index Performance';
$flash   = get_flash();
$menu = [
    'dashboard'    => ['dashboard.php', 'Dashboard', '▦'],
    'produk'       => ['produk.php', 'Data Produk', '☰'],
    'perbandingan' => ['perbandingan.php', 'Uji INDEX', '⚡'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> · Index Performance</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <div class="brand"><span class="brand-logo">⚡</span> Index<span>Performance</span></div>
        <nav>
            <?php foreach ($menu as $kode => [$url, $label, $ikon]): ?>
                <a href="<?= $url ?>" class="<?= $halaman === $kode ? 'active' : '' ?>">
                    <span class="ikon"><?= $ikon ?></span> <?= $label ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <div class="user-chip">
                <div class="avatar"><?= e(strtoupper(substr($user['nama'] ?? 'U', 0, 1))) ?></div>
                <div>
                    <strong><?= e($user['nama'] ?? '') ?></strong>
                    <small class="role role-<?= e($user['role']) ?>"><?= e($user['role']) ?></small>
                </div>
            </div>
            <a href="logout.php" class="btn btn-ghost btn-block">Keluar</a>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" aria-label="Menu">☰</button>
            <h1><?= e($judul) ?></h1>
        </header>
        <main class="content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['tipe']) ?>"><?= e($flash['pesan']) ?></div>
            <?php endif; ?>
