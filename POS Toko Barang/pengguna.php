<?php
require 'config.php';
require_login(['admin']);
$judul = 'Kelola Pengguna'; $aktif = 'pengguna';
$saya = (int)user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id_user'] ?? 0);
    try {
        $lama = null;
        if ($id) {
            $s = $pdo->prepare('SELECT * FROM `user` WHERE id_user = ?'); $s->execute([$id]);
            $lama = $s->fetch();
            if (!$lama) throw new Exception('Akun tidak ditemukan.');
        }
        $jmlAdmin = (int)$pdo->query("SELECT COUNT(*) FROM `user` WHERE role = 'admin'")->fetchColumn();

        if ($aksi === 'hapus') {
            if (!$lama) throw new Exception('Akun tidak ditemukan.');
            if ($lama['role'] === 'pemilik') throw new Exception('Akun pemilik tidak boleh dihapus.');
            if ($id === $saya) throw new Exception('Anda tidak bisa menghapus akun yang sedang dipakai.');
            if ($lama['role'] === 'admin' && $jmlAdmin <= 1) throw new Exception('Admin terakhir tidak boleh dihapus.');
            try {
                $pdo->prepare('DELETE FROM `user` WHERE id_user = ?')->execute([$id]);
                flash('Akun ' . $lama['username'] . ' dihapus.');
            } catch (PDOException $ex) {
                throw new Exception('Akun ini sudah punya riwayat transaksi sehingga tidak bisa dihapus. Ubah kata sandinya jika ingin menutup akses.');
            }
        } elseif ($aksi === 'simpan') {
            $uname = trim($_POST['username'] ?? '');
            $nama  = trim($_POST['nm_lengkap'] ?? '');
            $pass  = $_POST['password'] ?? '';
            $role  = $_POST['role'] ?? '';
            if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $uname)) throw new Exception('Username 3-50 karakter: huruf, angka, titik, atau garis bawah.');
            if ($nama === '') throw new Exception('Nama lengkap wajib diisi.');
            if (($id === 0 || $pass !== '') && strlen($pass) < 6) throw new Exception('Kata sandi minimal 6 karakter.');

            if ($lama && $lama['role'] === 'pemilik') {
                $role = 'pemilik';                                   // peran pemilik tidak bisa diubah
            } else {
                if (!in_array($role, ['admin', 'kasir'], true)) throw new Exception('Pilih peran admin atau kasir.');
                if ($lama && $id === $saya && $role !== $lama['role']) throw new Exception('Anda tidak bisa mengubah peran akun sendiri.');
                if ($lama && $lama['role'] === 'admin' && $role !== 'admin' && $jmlAdmin <= 1) throw new Exception('Admin terakhir tidak boleh diubah menjadi kasir.');
            }
            try {
                if ($id) {
                    if ($pass !== '') $pdo->prepare('UPDATE `user` SET username=?, nm_lengkap=?, role=?, password=? WHERE id_user=?')->execute([$uname, $nama, $role, password_hash($pass, PASSWORD_DEFAULT), $id]);
                    else $pdo->prepare('UPDATE `user` SET username=?, nm_lengkap=?, role=? WHERE id_user=?')->execute([$uname, $nama, $role, $id]);
                    if ($id === $saya) { $_SESSION['user']['nama'] = $nama; $_SESSION['user']['username'] = $uname; }
                    flash('Akun diperbarui.');
                } else {
                    $pdo->prepare('INSERT INTO `user` (username, password, role, nm_lengkap) VALUES (?,?,?,?)')->execute([$uname, password_hash($pass, PASSWORD_DEFAULT), $role, $nama]);
                    flash('Akun ' . $uname . ' ditambahkan.');
                }
            } catch (PDOException $ex) {
                throw new Exception('Username sudah dipakai akun lain.');
            }
        }
    } catch (Exception $ex) {
        flash($ex->getMessage(), 'err');
    }
    redirect('pengguna.php');
}

$users = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM transaksi t WHERE t.id_user = u.id_user) jml FROM `user` u ORDER BY FIELD(role,'pemilik','admin','kasir'), nm_lengkap")->fetchAll();
include 'includes/header.php';
?>
<div class="card">
    <div class="tools">
        <div class="search grow"><?= icon('search') ?><input type="text" class="js-filter" data-target="#tb tr" placeholder="Cari nama atau username"></div>
        <button class="btn" data-modal="m-user" data-title="Tambah pengguna"><?= icon('plus') ?>Tambah pengguna</button>
    </div>
    <div class="tw"><table>
        <thead><tr><th>Nama lengkap</th><th>Username</th><th>Peran</th><th class="num">Transaksi</th><th></th></tr></thead>
        <tbody id="tb">
        <?php foreach ($users as $x): $uid = (int)$x['id_user']; ?>
            <tr><td><b><?= e($x['nm_lengkap']) ?></b><?= $uid === $saya ? ' <span class="badge green">Anda</span>' : '' ?></td>
                <td><?= e($x['username']) ?></td>
                <td><span class="badge <?= $x['role'] === 'admin' ? '' : ($x['role'] === 'pemilik' ? 'amber' : 'green') ?>"><?= e(ucfirst($x['role'])) ?></span></td>
                <td class="num"><?= $x['jml'] ?></td>
                <td class="act">
                    <button class="btn sm ghost" data-modal="m-user" data-title="Ubah pengguna" data-fill="<?= e(json_encode(['id_user' => $uid, 'username' => $x['username'], 'nm_lengkap' => $x['nm_lengkap'], 'role' => $x['role']])) ?>"><?= icon('edit') ?>Ubah</button>
                    <?php if ($x['role'] !== 'pemilik' && $uid !== $saya): ?>
                    <form method="post" data-confirm="Hapus akun <?= e($x['username']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_user" value="<?= $uid ?>"><button class="btn sm danger"><?= icon('trash') ?>Hapus</button></form>
                    <?php endif; ?>
                </td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="muted small" style="margin:12px 0 0">Akun pemilik hanya bisa diubah. Akun yang sudah punya transaksi tidak bisa dihapus.</p>
</div>

<div class="modal" id="m-user"><div class="box">
    <h3 class="m-title">Tambah pengguna</h3>
    <form method="post" class="fill" id="fUser" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_user">
        <label>Nama lengkap<input type="text" name="nm_lengkap" required maxlength="100"></label>
        <div class="two">
            <label>Username<input type="text" name="username" required maxlength="50"></label>
            <label>Peran<select name="role" id="role">
                <option value="kasir">Kasir</option><option value="admin">Admin</option><option value="pemilik" disabled hidden>Pemilik</option></select></label>
        </div>
        <label>Kata sandi<input type="password" name="password" id="pwUser" minlength="6" autocomplete="new-password"></label>
        <p class="muted small" id="pwInfo" style="margin:-4px 0 12px"></p>
        <div class="row-btn"><button type="button" class="btn ghost" data-close>Batal</button><button class="btn">Simpan pengguna</button></div>
    </form>
</div></div>
<script>
// Menyesuaikan form saat dibuka (tambah / ubah)
document.getElementById('fUser').addEventListener('filled', function () {
    const baru = !this.elements.id_user.value, role = document.getElementById('role');
    const pem = role.value === 'pemilik';
    role.querySelector('option[value=pemilik]').disabled = !pem;
    role.querySelector('option[value=pemilik]').hidden = !pem;
    role.disabled = pem;
    document.getElementById('pwUser').required = baru;
    document.getElementById('pwInfo').textContent = baru ? 'Minimal 6 karakter.' : 'Kosongkan jika kata sandi tidak ingin diubah.' + (pem ? ' Peran pemilik tidak dapat diubah.' : '');
});
</script>
<?php include 'includes/footer.php'; ?>
