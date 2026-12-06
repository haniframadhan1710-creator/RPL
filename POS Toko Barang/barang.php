<?php
require 'config.php';
require_login(['admin']);
$judul = 'Data Barang'; $aktif = 'barang';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'hapus') {
            $pdo->prepare('DELETE FROM barang WHERE id_barang = ?')->execute([(int)$_POST['id_barang']]);
            flash('Barang berhasil dihapus.');
        } elseif ($aksi === 'simpan') {
            $id    = (int)($_POST['id_barang'] ?? 0);
            $kode  = trim($_POST['kode_barcode'] ?? '');
            $nama  = trim($_POST['nm_barang'] ?? '');
            $kat   = (int)($_POST['id_kategori'] ?? 0);
            $beli  = (float)($_POST['harga_beli'] ?? 0);
            $jual  = (float)($_POST['harga_jual'] ?? 0);
            $stok  = (int)($_POST['stok'] ?? 0);
            if ($kode === '' || $nama === '' || !$kat) throw new Exception('Kode, nama, dan kategori wajib diisi.');
            if (!preg_match('/^[A-Za-z0-9\-]{3,30}$/', $kode)) throw new Exception('Kode barcode hanya boleh huruf, angka, dan tanda minus (3-30 karakter).');
            if ($beli < 0 || $jual <= 0 || $stok < 0) throw new Exception('Harga dan stok tidak valid.');
            if ($jual < $beli) throw new Exception('Harga jual lebih rendah dari harga beli.');
            if ($id) {
                $pdo->prepare('UPDATE barang SET kode_barcode=?, nm_barang=?, id_kategori=?, harga_beli=?, harga_jual=?, stok=? WHERE id_barang=?')->execute([$kode, $nama, $kat, $beli, $jual, $stok, $id]);
                flash('Data barang diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO barang (kode_barcode, nm_barang, id_kategori, harga_beli, harga_jual, stok) VALUES (?,?,?,?,?,?)')->execute([$kode, $nama, $kat, $beli, $jual, $stok]);
                flash('Barang baru ditambahkan.');
            }
        }
    } catch (PDOException $ex) {
        flash($ex->getCode() === '23000' && $aksi === 'hapus' ? 'Barang tidak bisa dihapus karena sudah tercatat di transaksi.' : ($ex->getCode() === '23000' ? 'Kode barcode sudah dipakai barang lain.' : 'Terjadi kesalahan database.'), 'err');
    } catch (Exception $ex) {
        flash($ex->getMessage(), 'err');
    }
    redirect('barang.php');
}

$kategori = $pdo->query('SELECT * FROM kategori ORDER BY nm_kategori')->fetchAll();
$barang = $pdo->query('SELECT b.*, k.nm_kategori FROM barang b JOIN kategori k USING(id_kategori) ORDER BY b.nm_barang')->fetchAll();
include 'includes/header.php';
?>
<div class="card">
    <div class="tools">
        <div class="search grow"><?= icon('search') ?><input type="text" class="js-filter" data-target="#tb tr" placeholder="Cari nama, kode, atau kategori"></div>
        <button class="btn" data-modal="m-barang" data-title="Tambah barang"><?= icon('plus') ?>Tambah barang</button>
    </div>
    <div class="tw"><table>
        <thead><tr><th>No.</th><th>Kode barcode</th><th>Nama barang</th><th>Kategori</th><th class="num">Harga beli</th><th class="num">Harga jual</th><th class="num">Stok</th><th></th></tr></thead>
        <tbody id="tb">
        <?php foreach ($barang as $i => $b): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($b['kode_barcode']) ?></td><td><b><?= e($b['nm_barang']) ?></b></td><td><?= e($b['nm_kategori']) ?></td>
                <td class="num"><?= rp($b['harga_beli']) ?></td><td class="num"><?= rp($b['harga_jual']) ?></td>
                <td class="num"><span class="badge <?= $b['stok'] <= 5 ? 'red' : ($b['stok'] <= STOK_MIN ? 'amber' : 'green') ?>"><?= $b['stok'] ?></span></td>
                <td class="act">
                    <button class="btn sm ghost" data-modal="m-barang" data-title="Ubah barang" data-fill="<?= e(json_encode(['id_barang' => $b['id_barang'], 'kode_barcode' => $b['kode_barcode'], 'nm_barang' => $b['nm_barang'], 'id_kategori' => $b['id_kategori'], 'harga_beli' => (int)$b['harga_beli'], 'harga_jual' => (int)$b['harga_jual'], 'stok' => $b['stok']])) ?>"><?= icon('edit') ?>Ubah</button>
                    <form method="post" data-confirm="Hapus barang <?= e($b['nm_barang']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_barang" value="<?= $b['id_barang'] ?>"><button class="btn sm danger"><?= icon('trash') ?>Hapus</button></form>
                </td></tr>
        <?php endforeach; if (!$barang): ?><tr><td colspan="8" class="empty">Belum ada barang. Klik "Tambah barang" untuk memulai.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>

<div class="modal" id="m-barang"><div class="box">
    <h3 class="m-title">Tambah barang</h3>
    <form method="post" class="fill">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_barang">
        <div class="two">
            <label>Kode barcode<input type="text" name="kode_barcode" required maxlength="30"></label>
            <label>Kategori<select name="id_kategori" required><option value="">Pilih kategori</option>
                <?php foreach ($kategori as $k): ?><option value="<?= $k['id_kategori'] ?>"><?= e($k['nm_kategori']) ?></option><?php endforeach; ?></select></label>
        </div>
        <label>Nama barang<input type="text" name="nm_barang" required maxlength="100"></label>
        <div class="two">
            <label>Harga beli (Rp)<input type="number" name="harga_beli" min="0" step="100" required></label>
            <label>Harga jual (Rp)<input type="number" name="harga_jual" min="0" step="100" required></label>
        </div>
        <label>Stok<input type="number" name="stok" min="0" required></label>
        <div class="row-btn"><button type="button" class="btn ghost" data-close>Batal</button><button class="btn">Simpan barang</button></div>
    </form>
</div></div>
<?php include 'includes/footer.php'; ?>
