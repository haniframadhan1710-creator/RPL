<?php
require 'config.php';
require_login(['kasir', 'admin', 'pemilik']);
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT t.*, u.nm_lengkap kasir, p.nm_pelanggan FROM transaksi t JOIN `user` u USING(id_user) LEFT JOIN pelanggan p USING(id_pelanggan) WHERE t.id_transaksi = ?');
$st->execute([$id]);
$t = $st->fetch();
if (!$t) { flash('Transaksi tidak ditemukan.', 'err'); redirect('index.php'); }
$d = $pdo->prepare('SELECT d.*, b.nm_barang FROM detail_transaksi d JOIN barang b USING(id_barang) WHERE d.id_transaksi = ?');
$d->execute([$id]);
$detail = $d->fetchAll();
$balik = user()['role'] === 'kasir' ? 'transaksi.php' : 'laporan.php';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Struk <?= e($t['no_transaksi']) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="struk-page">
<div class="struk">
    <h2><?= e(NAMA_TOKO) ?></h2>
    <div class="c"><?= e(ALAMAT_TOKO) ?></div>
    <hr>
    <div class="r"><span>No</span><span><?= e($t['no_transaksi']) ?></span></div>
    <div class="r"><span>Tanggal</span><span><?= date('d/m/Y H:i', strtotime($t['tanggal_waktu'])) ?></span></div>
    <div class="r"><span>Kasir</span><span><?= e($t['kasir']) ?></span></div>
    <div class="r"><span>Pelanggan</span><span><?= e($t['nm_pelanggan'] ?? 'Umum') ?></span></div>
    <hr>
    <table>
        <thead><tr><th>Barang</th><th class="right">Qty</th><th class="right">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($detail as $x): ?>
            <tr><td><?= e($x['nm_barang']) ?><br><small><?= rp($x['harga_jual']) ?></small></td><td class="right"><?= $x['qty'] ?></td><td class="right"><?= number_format($x['subtotal'], 0, ',', '.') ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <hr>
    <div class="r"><b>TOTAL</b><b><?= rp($t['total_belanja']) ?></b></div>
    <div class="r"><span>Metode</span><span><?= strtoupper($t['metode_pembayaran']) ?></span></div>
    <div class="r"><span>Bayar</span><span><?= rp($t['jumlah_bayar']) ?></span></div>
    <div class="r"><span>Kembali</span><span><?= rp($t['kembalian']) ?></span></div>
    <?php if ($t['status_pembayaran'] === 'gagal'): ?><div class="c"><b>** PEMBAYARAN GAGAL **</b></div><?php endif; ?>
    <hr>
    <div class="c">Terima kasih sudah berbelanja!</div>
</div>
<div class="struk-aksi">
    <button class="btn" onclick="window.print()"><?= icon('print') ?>Cetak struk</button>
    <a class="btn ghost" href="<?= $balik ?>"><?= $balik === 'transaksi.php' ? 'Transaksi baru' : 'Kembali' ?></a>
</div>
<?php if (isset($_GET['print'])): ?><script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script><?php endif; ?>
</body>
</html>
