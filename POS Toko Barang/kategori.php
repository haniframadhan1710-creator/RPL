<?php
require 'config.php';
require_login(['admin']);
$judul = 'Kategori Produk'; $aktif = 'kategori';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'hapus') {
            $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ?')->execute([(int)$_POST['id_kategori']]);
            flash('Kategori dihapus.');
        } elseif ($aksi === 'simpan') {
            $id = (int)($_POST['id_kategori'] ?? 0);
            $nm = trim($_POST['nm_kategori'] ?? '');
            if ($nm === '') throw new Exception('Nama kategori wajib diisi.');
            if ($id) { $pdo->prepare('UPDATE kategori SET nm_kategori=? WHERE id_kategori=?')->execute([$nm, $id]); flash('Kategori diperbarui.'); }
            else { $pdo->prepare('INSERT INTO kategori (nm_kategori) VALUES (?)')->execute([$nm]); flash('Kategori ditambahkan.'); }
        }
    } catch (PDOException $ex) {
        flash($aksi === 'hapus' ? 'Kategori masih dipakai oleh barang, pindahkan barangnya dulu.' : 'Nama kategori sudah ada.', 'err');
    } catch (Exception $ex) {
        flash($ex->getMessage(), 'err');
    }
    redirect('kategori.php');
}
$kat = $pdo->query('SELECT k.*, COUNT(b.id_barang) jml FROM kategori k LEFT JOIN barang b USING(id_kategori) GROUP BY k.id_kategori ORDER BY k.nm_kategori')->fetchAll();
include 'includes/header.php';
?>
<div class="tools"><span class="grow muted">Kelompokkan barang agar mudah dicari dan dilaporkan.</span>
    <button class="btn" data-modal="m-kat" data-title="Tambah kategori"><?= icon('plus') ?>Tambah kategori</button></div>
<div class="cards">
<?php foreach ($kat as $k): ?>
    <div class="card item">
        <span class="ico"><?= e(strtoupper(substr($k['nm_kategori'], 0, 1))) ?></span>
        <div class="t"><b><?= e($k['nm_kategori']) ?></b><small><?= $k['jml'] ?> barang</small></div>
        <div class="btns">
            <button class="btn sm ghost" aria-label="Ubah" data-modal="m-kat" data-title="Ubah kategori" data-fill="<?= e(json_encode(['id_kategori' => $k['id_kategori'], 'nm_kategori' => $k['nm_kategori']])) ?>"><?= icon('edit') ?></button>
            <form method="post" data-confirm="Hapus kategori <?= e($k['nm_kategori']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_kategori" value="<?= $k['id_kategori'] ?>"><button class="btn sm danger" aria-label="Hapus"><?= icon('trash') ?></button></form>
        </div>
    </div>
<?php endforeach; if (!$kat): ?><p class="muted">Belum ada kategori.</p><?php endif; ?>
</div>
<div class="modal" id="m-kat"><div class="box small">
    <h3 class="m-title">Tambah kategori</h3>
    <form method="post" class="fill">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_kategori">
        <label>Nama kategori<input type="text" name="nm_kategori" required maxlength="50"></label>
        <div class="row-btn"><button type="button" class="btn ghost" data-close>Batal</button><button class="btn">Simpan</button></div>
    </form>
</div></div>
<?php include 'includes/footer.php'; ?>
