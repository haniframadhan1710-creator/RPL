<?php
require 'config.php';
if (user()) redirect('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_SESSION['lock'] ?? 0) > time()) {
        $err = 'Terlalu banyak percobaan. Coba lagi dalam ' . ($_SESSION['lock'] - time()) . ' detik.';
    } else {
        $st = $pdo->prepare('SELECT * FROM `user` WHERE username = ?');
        $st->execute([trim($_POST['username'] ?? '')]);
        $row = $st->fetch();
        if ($row && password_verify($_POST['password'] ?? '', $row['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['gagal'], $_SESSION['lock']);
            $_SESSION['user'] = ['id' => $row['id_user'], 'nama' => $row['nm_lengkap'], 'role' => $row['role'], 'username' => $row['username']];
            redirect('index.php');
        }
        $_SESSION['gagal'] = ($_SESSION['gagal'] ?? 0) + 1;
        if ($_SESSION['gagal'] >= 5) { $_SESSION['lock'] = time() + 30; $_SESSION['gagal'] = 0; }
        $err = 'Nama pengguna atau kata sandi salah.';
    }
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - TOKO HANIF</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-body">
<div class="login-wrap">
    <section class="login-brand">
        <span class="logo big">HF</span>
        <h2>TOKO HANIF</h2>
        <p>Sistem kasir dan stok untuk toko Anda.</p>
        <div class="clock"><div id="jam">00:00:00</div><div id="tanggal">&nbsp;</div></div>
    </section>
    <section class="login-form">
        <form method="post" autocomplete="off">
            <h1>Masuk</h1>
            <?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
            <?= csrf_field() ?>
            <label>Nama pengguna
                <input type="text" name="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
            </label>
            <label>Kata sandi
                <span class="pw">
                    <input type="password" name="password" id="pw" required>
                    <button type="button" id="tglPw" aria-label="Tampilkan kata sandi">Lihat</button>
                </span>
            </label>
            <button class="btn block">Masuk</button>
            <p class="muted small">JL. Indraprasta 2 &middot; Kalisapu, Kec Slawi, Kab Tegal, Jawa Tengah</p>
        </form>
    </section>
</div>
<script src="assets/login.js"></script>
</body>
</html>
