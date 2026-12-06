<?php
require 'config.php';
require_login();
$judul = 'Dashboard'; $aktif = 'index';

$hari = $pdo->query("SELECT COALESCE(SUM(total_belanja),0) tot, COUNT(*) n FROM transaksi WHERE status_pembayaran='sukses' AND DATE(tanggal_waktu)=CURDATE()")->fetch();
$jmlBarang = (int)$pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn();
$menipis = $pdo->prepare('SELECT b.*, k.nm_kategori FROM barang b JOIN kategori k USING(id_kategori) WHERE b.stok <= ? ORDER BY b.stok, b.nm_barang');
$menipis->execute([STOK_MIN]);
$menipis = $menipis->fetchAll();
$jmlPelanggan = (int)$pdo->query('SELECT COUNT(*) FROM pelanggan')->fetchColumn();

// Penjualan 7 hari terakhir (hari tanpa transaksi = 0)
$rows = $pdo->query("SELECT DATE(tanggal_waktu) tgl, SUM(total_belanja) tot FROM transaksi WHERE status_pembayaran='sukses' AND tanggal_waktu >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(tanggal_waktu)")->fetchAll(PDO::FETCH_KEY_PAIR);
$mingguan = [];
for ($i = 6; $i >= 0; $i--) {
    $t = strtotime("-$i day");
    $mingguan[] = [HARI[(int)date('N', $t)], (float)($rows[date('Y-m-d', $t)] ?? 0)];
}
$totMinggu = array_sum(array_column($mingguan, 1));

$terlaris = $pdo->query("SELECT b.nm_barang, k.nm_kategori, SUM(d.qty) qty, SUM(d.subtotal) tot FROM detail_transaksi d JOIN transaksi t USING(id_transaksi) JOIN barang b USING(id_barang) JOIN kategori k USING(id_kategori) WHERE t.status_pembayaran='sukses' AND t.tanggal_waktu >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY b.id_barang ORDER BY qty DESC LIMIT 5")->fetchAll();
$terbaru = $pdo->query("SELECT t.*, p.nm_pelanggan FROM transaksi t LEFT JOIN pelanggan p USING(id_pelanggan) ORDER BY t.tanggal_waktu DESC, t.id_transaksi DESC LIMIT 5")->fetchAll();

include 'includes/header.php';
?>
<div class="grid g4">
    <div class="card stat"><span class="ico"><?= icon('cart') ?></span><div><b><?= rp($hari['tot']) ?></b><span>Pendapatan hari ini</span></div></div>
    <div class="card stat"><span class="ico"><?= icon('chart') ?></span><div><b><?= $hari['n'] ?></b><span>Transaksi hari ini</span></div></div>
    <div class="card stat"><span class="ico"><?= icon('box') ?></span><div><b><?= $jmlBarang ?></b><span>Jenis barang</span></div></div>
    <div class="card stat"><span class="ico w"><?= icon('alert') ?></span><div><b><?= count($menipis) ?></b><span>Stok menipis</span></div></div>
</div>

<div class="grid g2 mt">
    <section class="card">
        <div class="card-head"><h2>Penjualan 7 hari terakhir</h2><span class="badge"><?= rp($totMinggu) ?></span></div>
        <?= grafik_garis($mingguan) ?>
    </section>
    <section class="card">
        <div class="card-head"><h2>Stok menipis</h2><?php if (user()['role'] === 'admin'): ?><a href="barang.php" class="small">Kelola</a><?php endif; ?></div>
        <?php if (!$menipis): ?><p class="muted">Semua stok masih aman.</p><?php endif; ?>
        <ul class="list">
        <?php foreach (array_slice($menipis, 0, 5) as $b): ?>
            <li><span class="warn <?= $b['stok'] <= 5 ? '' : 'k' ?>"><?= icon('alert') ?></span>
                <div class="t"><b><?= e($b['nm_barang']) ?></b><small><?= e($b['nm_kategori']) ?></small></div>
                <span class="badge <?= $b['stok'] <= 5 ? 'red' : 'amber' ?>">Sisa <?= $b['stok'] ?></span></li>
        <?php endforeach; ?>
        </ul>
    </section>
</div>

<div class="grid g2b mt">
    <section class="card">
        <h2>Barang terlaris (30 hari)</h2>
        <?php if (!$terlaris): ?><p class="muted">Belum ada penjualan.</p><?php endif; ?>
        <ul class="list">
        <?php foreach ($terlaris as $i => $b): ?>
            <li><span class="rank"><?= $i + 1 ?></span>
                <div class="t"><b><?= e($b['nm_barang']) ?></b><small><?= e($b['nm_kategori']) ?> &middot; terjual <?= $b['qty'] ?></small></div>
                <b><?= rp($b['tot']) ?></b></li>
        <?php endforeach; ?>
        </ul>
    </section>
    <section class="card">
        <h2>Transaksi terbaru</h2>
        <div class="tw"><table>
            <thead><tr><th>No. transaksi</th><th>Pelanggan</th><th>Waktu</th><th>Metode</th><th class="num">Total</th></tr></thead>
            <tbody>
            <?php foreach ($terbaru as $t): ?>
                <tr><td><?= e($t['no_transaksi']) ?></td><td><?= e($t['nm_pelanggan'] ?? 'Umum') ?></td>
                    <td><?= date('d/m H:i', strtotime($t['tanggal_waktu'])) ?></td>
                    <td><span class="badge <?= $t['status_pembayaran'] === 'gagal' ? 'red' : '' ?>"><?= $t['status_pembayaran'] === 'gagal' ? 'Gagal' : strtoupper($t['metode_pembayaran']) ?></span></td>
                    <td class="num"><?= rp($t['total_belanja']) ?></td></tr>
            <?php endforeach; if (!$terbaru): ?><tr><td colspan="5" class="empty">Belum ada transaksi.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
</div>
<?php include 'includes/footer.php'; ?>
