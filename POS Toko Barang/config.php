<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

const DB_HOST = 'localhost';
const DB_NAME = 'pos_toko';
const DB_USER = 'root';
const DB_PASS = '';
const NAMA_TOKO   = 'TOKO BARANG ABADI';
const ALAMAT_TOKO = 'Tegal, Jawa Tengah';
const STOK_MIN    = 10;   // batas "stok menipis"

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    die('Koneksi database gagal. Periksa pengaturan di config.php dan pastikan database.sql sudah di-import.');
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function user() { return $_SESSION['user'] ?? null; }
function flash($msg, $type = 'ok') { $_SESSION['flash'] = [$type, $msg]; }
function redirect($url) { header('Location: ' . $url); exit; }

function require_login(array $roles = []) {
    if (!user()) redirect('login.php');
    if ($roles && !in_array(user()['role'], $roles, true)) {
        flash('Anda tidak memiliki akses ke halaman tersebut.', 'err');
        redirect('index.php');
    }
}

function csrf_token() { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

const HARI = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];

function icon($n) {
    $p = [
        'home'  => '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'box'   => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'tag'   => '<path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M17 4.5a3.5 3.5 0 0 1 0 7M22 21c0-3-1.5-5-4-5.8"/>',
        'cart'  => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l3 12h11l2-8H6"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
        'logout'=> '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'alert' => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/>',
        'plus'  => '<path d="M12 5v14M5 12h14"/>',
        'edit'  => '<path d="M4 20h4L19 9l-4-4L4 16zM14 6l4 4"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'search'=> '<circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/>',
        'print' => '<path d="M6 9V3h12v6M6 18H4v-8h16v8h-2M7 14h10v7H7z"/>',
        'down'  => '<path d="M12 4v11M7 11l5 5 5-5M4 20h16"/>',
        'shield'=> '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'menu'  => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ($p[$n] ?? '') . '</svg>';
}

function skala_maks($max) {
    if ($max <= 0) return 1000;
    $mag = pow(10, floor(log10($max)));
    foreach ([1, 2, 2.5, 5, 10] as $m) if ($m * $mag >= $max) return $m * $mag;
    return 10 * $mag;
}
function singkat($n) { return $n >= 1000000 ? round($n / 1000000, 1) . 'jt' : ($n >= 1000 ? round($n / 1000) . 'rb' : (string)$n); }

/** Grafik garis halus (SVG). $data = [[label, nilai], ...] */
function grafik_garis(array $data) {
    $W = 560; $H = 220; $L = 48; $R = 16; $T = 16; $B = 30;
    $max = skala_maks(max(array_column($data, 1)));
    $n = count($data); $pts = [];
    foreach ($data as $i => [$lbl, $v]) {
        $x = $L + ($n > 1 ? $i * ($W - $L - $R) / ($n - 1) : 0);
        $y = $T + ($H - $T - $B) * (1 - $v / $max);
        $pts[] = [round($x, 1), round($y, 1), $lbl, $v];
    }
    $d = 'M' . $pts[0][0] . ',' . $pts[0][1];
    for ($i = 1; $i < $n; $i++) {
        $cx = ($pts[$i - 1][0] + $pts[$i][0]) / 2;
        $d .= " C$cx," . $pts[$i - 1][1] . " $cx," . $pts[$i][1] . ' ' . $pts[$i][0] . ',' . $pts[$i][1];
    }
    $base = $H - $B;
    $o = '<svg class="chart" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Grafik penjualan mingguan">';
    for ($g = 0; $g <= 4; $g++) {
        $y = $T + ($H - $T - $B) * $g / 4;
        $o .= '<line x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $y . '" y2="' . $y . '" class="gl"/>';
        $o .= '<text x="' . ($L - 8) . '" y="' . ($y + 4) . '" text-anchor="end" class="gt">' . singkat($max * (4 - $g) / 4) . '</text>';
    }
    $o .= '<path d="' . $d . ' L' . end($pts)[0] . ",$base L" . $pts[0][0] . ",$base Z\" class=\"ga\"/>";
    $o .= '<path d="' . $d . '" class="gline"/>';
    foreach ($pts as $p) {
        $o .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="4" class="gdot"><title>' . e($p[2] . ': ' . rp($p[3])) . '</title></circle>';
        $o .= '<text x="' . $p[0] . '" y="' . ($H - 8) . '" text-anchor="middle" class="gt">' . e($p[2]) . '</text>';
    }
    return $o . '</svg>';
}

/** Grafik batang (SVG). $data = [[label, nilai], ...] */
function grafik_batang(array $data) {
    if (!$data) return '<p class="muted">Belum ada data pada periode ini.</p>';
    $W = 700; $H = 240; $L = 48; $R = 10; $T = 14; $B = 30;
    $max = skala_maks(max(array_column($data, 1)));
    $n = count($data); $slot = ($W - $L - $R) / $n; $bw = min(36, $slot * .65);
    $o = '<svg class="chart" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Grafik pendapatan">';
    for ($g = 0; $g <= 4; $g++) {
        $y = $T + ($H - $T - $B) * $g / 4;
        $o .= '<line x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $y . '" y2="' . $y . '" class="gl"/>';
        $o .= '<text x="' . ($L - 8) . '" y="' . ($y + 4) . '" text-anchor="end" class="gt">' . singkat($max * (4 - $g) / 4) . '</text>';
    }
    $step = max(1, (int)ceil($n / 14));
    foreach ($data as $i => [$lbl, $v]) {
        $h = ($H - $T - $B) * $v / $max; $x = $L + $i * $slot + ($slot - $bw) / 2;
        $o .= '<rect x="' . round($x, 1) . '" y="' . round($H - $B - $h, 1) . '" width="' . round($bw, 1) . '" height="' . round($h, 1) . '" rx="3" class="gbar"><title>' . e($lbl . ': ' . rp($v)) . '</title></rect>';
        if ($i % $step === 0) $o .= '<text x="' . round($x + $bw / 2, 1) . '" y="' . ($H - 10) . '" text-anchor="middle" class="gt">' . e($lbl) . '</text>';
    }
    return $o . '</svg>';
}
