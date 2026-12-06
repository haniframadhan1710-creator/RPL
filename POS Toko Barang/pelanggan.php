<?php
require 'config.php';
require_login(['admin']);
$judul = 'Pelanggan'; $aktif = 'pelanggan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'hapus') {
            $pdo->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?')->execute([(int)$_POST['id_pelanggan']]);
            flash('Data pelanggan dihapus.');
        } elseif ($aksi === 'simpan') {
            $id = (int)($_POST['id_pelanggan'] ?? 0);
            $nm = trim($_POST['nm_pelanggan'] ?? '');
            $hp = trim($_POST['no_telepon'] ?? '');
            $al = trim($_POST['alamat'] ?? '');
            if ($nm === '' || $hp === '' || $al === '') throw new Exception('Nama, nomor telepon, dan alamat wajib diisi.');
            if (!preg_match('/^\+?[0-9]{8,15}$/', $hp)) throw new Exception('Nomor telepon harus 8-15 digit angka.');
            if ($id) { $pdo->prepare('UPDATE pelanggan SET nm_pelanggan=?, no_telepon=?, alamat=? WHERE id_pelanggan=?')->execute([$nm, $hp, $al, $id]); flash('Data pelanggan diperbarui.'); }
            else { $pdo->prepare('INSERT INTO pelanggan (nm_pelanggan, no_telepon, alamat) VALUES (?,?,?)')->execute([$nm, $hp, $al]); flash('Pelanggan ditambahkan.'); }
        }
    } catch (Exception $ex) {
        flash($ex instanceof PDOException ? 'Terjadi kesalahan database.' : $ex->getMessage(), 'err');
    }
    redirect('pelanggan.php');
}
$pel = $pdo->query('SELECT p.*, COUNT(t.id_transaksi) jml FROM pelanggan p LEFT JOIN transaksi t USING(id_pelanggan) GROUP BY p.id_pelanggan ORDER BY p.nm_pelanggan')->fetchAll();
include 'includes/header.php';
?>
<div class="tools">
    <div class="search grow"><?= icon('search') ?><input type="text" class="js-filter" data-target=".cards .card" placeholder="Cari nama, telepon, atau alamat"></div>
    <button class="btn" data-modal="m-pel" data-title="Tambah pelanggan"><?= icon('plus') ?>Tambah pelanggan</button>
</div>
<div class="cards">
<?php foreach ($pel as $p): ?>
    <div class="card item">
        <span class="ico"><?= e(strtoupper(substr($p['nm_pelanggan'], 0, 1))) ?></span>
        <div class="t"><b><?= e($p['nm_pelanggan']) ?></b><small><?= e($p['no_telepon']) ?></small><small><?= e($p['alamat']) ?></small><small><?= $p['jml'] ?> transaksi</small></div>
        <div class="btns">
            <button class="btn sm ghost" aria-label="Ubah" data-modal="m-pel" data-title="Ubah pelanggan" data-fill="<?= e(json_encode(['id_pelanggan' => $p['id_pelanggan'], 'nm_pelanggan' => $p['nm_pelanggan'], 'no_telepon' => $p['no_telepon'], 'alamat' => $p['alamat']])) ?>"><?= icon('edit') ?></button>
            <form method="post" data-confirm="Hapus pelanggan <?= e($p['nm_pelanggan']) ?>? Riwayat transaksinya tetap tersimpan."><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_pelanggan" value="<?= $p['id_pelanggan'] ?>"><button class="btn sm danger" aria-label="Hapus"><?= icon('trash') ?></button></form>
        </div>
    </div>
<?php endforeach; if (!$pel): ?><p class="muted">Belum ada pelanggan.</p><?php endif; ?>
</div>
<div class="modal" id="m-pel"><div class="box">
    <h3 class="m-title">Tambah pelanggan</h3>
    <form method="post" class="fill">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_pelanggan">
        <label>Nama pelanggan<input type="text" name="nm_pelanggan" required maxlength="100"></label>
        <label>Nomor telepon<input type="text" name="no_telepon" required maxlength="15" inputmode="tel"></label>
        <label>Alamat<input type="text" name="alamat" required maxlength="200"></label>
        <div class="row-btn"><button type="button" class="btn ghost" data-close>Batal</button><button class="btn">Simpan</button></div>
    </form>
</div></div>
<?php include 'includes/footer.php'; ?>
