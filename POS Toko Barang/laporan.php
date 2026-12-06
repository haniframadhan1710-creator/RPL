<?php
require 'config.php';
require_login(['admin', 'pemilik']);
$judul = 'Laporan Pendapatan'; $aktif = 'laporan';

$valid = fn($s) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $s ?? '') && strtotime($s) ? $s : null;
$dari   = $valid($_GET['dari'] ?? null)   ?? date('Y-m-01');
$sampai = $valid($_GET['sampai'] ?? null) ?? date('Y-m-d');
if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];

$st = $pdo->prepare("SELECT t.*, u.nm_lengkap kasir, p.nm_pelanggan, COALESCE(SUM((d.harga_jual - d.harga_beli) * d.qty), 0) laba
    FROM transaksi t JOIN `user` u USING(id_user) LEFT JOIN pelanggan p USING(id_pelanggan) LEFT JOIN detail_transaksi d USING(id_transaksi)
    WHERE t.status_pembayaran = 'sukses' AND DATE(t.tanggal_waktu) BETWEEN ? AND ?
    GROUP BY t.id_transaksi ORDER BY t.tanggal_waktu DESC");
$st->execute([$dari, $sampai]);
$trx = $st->fetchAll();

$pendapatan = array_sum(array_column($trx, 'total_belanja'));
$laba = array_sum(array_column($trx, 'laba'));
$perHari = [];
foreach (array_reverse($trx) as $t) {
    $k = date('Y-m-d', strtotime($t['tanggal_waktu']));
    $perHari[$k]['n'] = ($perHari[$k]['n'] ?? 0) + 1;
    $perHari[$k]['tot'] = ($perHari[$k]['tot'] ?? 0) + $t['total_belanja'];
    $perHari[$k]['laba'] = ($perHari[$k]['laba'] ?? 0) + $t['laba'];
}

// Unduh CSV (bisa dibuka di Excel)
if (($_GET['unduh'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_' . $dari . '_sd_' . $sampai . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Laporan Pendapatan ' . NAMA_TOKO], ';');
    fputcsv($o, ['Periode', $dari . ' s/d ' . $sampai], ';');
    fputcsv($o, [], ';');
    fputcsv($o, ['No. Transaksi', 'Tanggal', 'Kasir', 'Pelanggan', 'Metode', 'Total', 'Laba'], ';');
    foreach ($trx as $t) fputcsv($o, [$t['no_transaksi'], $t['tanggal_waktu'], $t['kasir'], $t['nm_pelanggan'] ?? 'Umum', strtoupper($t['metode_pembayaran']), (int)$t['total_belanja'], (int)$t['laba']], ';');
    fputcsv($o, [], ';');
    fputcsv($o, ['Total', '', '', '', count($trx) . ' transaksi', (int)$pendapatan, (int)$laba], ';');
    exit;
}

$grafik = [];
foreach ($perHari as $k => $v) $grafik[] = [date('d/m', strtotime($k)), $v['tot']];
$q = fn($a, $b) => 'laporan.php?dari=' . $a . '&sampai=' . $b;
include 'includes/header.php';
?>
<div class="card no-print">
    <form method="get" class="tools" style="margin:0">
        <label style="margin:0">Dari tanggal<input type="date" name="dari" value="<?= e($dari) ?>"></label>
        <label style="margin:0">Sampai tanggal<input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
        <button class="btn" style="margin-top:20px">Tampilkan laporan</button>
        <span class="grow"></span>
        <a class="btn ghost" style="margin-top:20px" href="<?= $q(date('Y-m-d'), date('Y-m-d')) ?>">Hari ini</a>
        <a class="btn ghost" style="margin-top:20px" href="<?= $q(date('Y-m-d', strtotime('-6 day')), date('Y-m-d')) ?>">7 hari</a>
        <a class="btn ghost" style="margin-top:20px" href="<?= $q(date('Y-m-01'), date('Y-m-d')) ?>">Bulan ini</a>
    </form>
</div>

<div class="grid g4 mt">
    <div class="card stat"><span class="ico"><?= icon('cart') ?></span><div><b><?= rp($pendapatan) ?></b><span>Total pendapatan</span></div></div>
    <div class="card stat"><span class="ico"><?= icon('chart') ?></span><div><b><?= rp($laba) ?></b><span>Perkiraan laba kotor</span></div></div>
    <div class="card stat"><span class="ico"><?= icon('box') ?></span><div><b><?= count($trx) ?></b><span>Transaksi sukses</span></div></div>
    <div class="card stat"><span class="ico"><?= icon('users') ?></span><div><b><?= rp($trx ? $pendapatan / count($trx) : 0) ?></b><span>Rata-rata per transaksi</span></div></div>
</div>

<div class="card mt">
    <div class="card-head"><h2>Pendapatan harian, <?= date('d/m/Y', strtotime($dari)) ?> s/d <?= date('d/m/Y', strtotime($sampai)) ?></h2>
        <span class="no-print"><a class="btn sm" href="<?= e($q($dari, $sampai)) ?>&unduh=csv"><?= icon('down') ?>Unduh Excel (CSV)</a>
        <button class="btn sm ghost" onclick="window.print()"><?= icon('print') ?>Cetak</button></span></div>
    <?= grafik_batang($grafik) ?>
</div>

<div class="grid g2b mt">
    <section class="card"><h2>Ringkasan per hari</h2>
        <div class="tw"><table><thead><tr><th>Tanggal</th><th class="num">Transaksi</th><th class="num">Pendapatan</th><th class="num">Laba</th></tr></thead><tbody>
        <?php foreach (array_reverse($perHari, true) as $k => $v): ?>
            <tr><td><?= date('d/m/Y', strtotime($k)) ?></td><td class="num"><?= $v['n'] ?></td><td class="num"><?= rp($v['tot']) ?></td><td class="num"><?= rp($v['laba']) ?></td></tr>
        <?php endforeach; if (!$perHari): ?><tr><td colspan="4" class="empty">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
    <section class="card"><h2>Daftar transaksi</h2>
        <div class="tw"><table><thead><tr><th>No. transaksi</th><th>Waktu</th><th>Kasir</th><th>Metode</th><th class="num">Total</th><th class="no-print"></th></tr></thead><tbody>
        <?php foreach ($trx as $t): ?>
            <tr><td><?= e($t['no_transaksi']) ?></td><td><?= date('d/m H:i', strtotime($t['tanggal_waktu'])) ?></td><td><?= e($t['kasir']) ?></td>
                <td><span class="badge"><?= strtoupper($t['metode_pembayaran']) ?></span></td><td class="num"><?= rp($t['total_belanja']) ?></td>
                <td class="act no-print"><a class="btn sm ghost" href="struk.php?id=<?= $t['id_transaksi'] ?>">Struk</a></td></tr>
        <?php endforeach; if (!$trx): ?><tr><td colspan="6" class="empty">Tidak ada transaksi.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</div>
<?php include 'includes/footer.php'; ?>
