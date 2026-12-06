<?php
$u = user();
$menu = [
    'index'     => ['Dashboard', 'home', ['admin', 'kasir', 'pemilik']],
    'transaksi' => ['Transaksi', 'cart', ['kasir']],
    'barang'    => ['Data Barang', 'box', ['admin']],
    'kategori'  => ['Kategori Produk', 'tag', ['admin']],
    'pelanggan' => ['Pelanggan', 'users', ['admin']],
    'pengguna'  => ['Kelola Pengguna', 'shield', ['admin']],
    'laporan'   => ['Laporan', 'chart', ['admin', 'pemilik']],
];
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Dashboard') ?> - TOKO HANIF</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<aside class="side">
    <a class="brand" href="index.php"><span class="logo">HF</span><span>TOKO HANIF</span></a>
    <nav>
        <?php foreach ($menu as $k => [$lbl, $ic, $roles]): if (!in_array($u['role'], $roles, true)) continue; ?>
            <a href="<?= $k ?>.php" class="<?= ($aktif ?? '') === $k ? 'on' : '' ?>"><?= icon($ic) ?><?= $lbl ?></a>
        <?php endforeach; ?>
    </nav>
    <button type="button" class="logout" data-modal="m-logout"><?= icon('logout') ?>Keluar</button>
</aside>
<div class="main">
    <header class="top">
        <button type="button" id="menuBtn" class="burger" aria-label="Menu"><?= icon('menu') ?></button>
        <h1><?= e($judul ?? 'Dashboard') ?></h1>
        <div class="who">
            <span class="tgl"><?= HARI[(int)date('N')] . ', ' . date('d/m/Y') ?></span>
            <span class="av"><?= e(strtoupper(substr($u['nama'], 0, 1))) ?></span>
            <span><b><?= e($u['nama']) ?></b><small><?= e(ucfirst($u['role'])) ?></small></span>
        </div>
    </header>
    <main class="content">
    <?php if ($flash): ?><div class="flash <?= $flash[0] ?>"><?= e($flash[1]) ?></div><?php endif; ?>
