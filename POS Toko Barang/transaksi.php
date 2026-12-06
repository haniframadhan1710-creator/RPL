<?php
require 'config.php';
require_login(['kasir']);
$judul = 'Transaksi'; $aktif = 'transaksi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $cart   = json_decode($_POST['cart'] ?? '[]', true) ?: [];
    $metode = ($_POST['metode'] ?? '') === 'qris' ? 'qris' : 'tunai';
    $idp    = (int)($_POST['id_pelanggan'] ?? 0) ?: null;
    $bayar  = (float)($_POST['bayar'] ?? 0);
    $statusQ = ($_POST['status_qris'] ?? '') === 'gagal' ? 'gagal' : 'sukses';
    try {
        // Gabungkan baris ganda agar pengecekan stok akurat
        $qtyPerId = [];
        foreach ($cart as $c) {
            $id = (int)($c['id'] ?? 0); $q = (int)($c['qty'] ?? 0);
            if ($id < 1 || $q < 1) throw new Exception('Data keranjang tidak valid.');
            $qtyPerId[$id] = ($qtyPerId[$id] ?? 0) + $q;
        }
        if (!$qtyPerId) throw new Exception('Keranjang masih kosong.');

        $pdo->beginTransaction();
        $sel = $pdo->prepare('SELECT * FROM barang WHERE id_barang = ? FOR UPDATE');
        $total = 0; $items = [];
        foreach ($qtyPerId as $id => $q) {
            $sel->execute([$id]); $b = $sel->fetch();
            if (!$b) throw new Exception('Barang tidak ditemukan.');
            if ($b['stok'] < $q) throw new Exception('Stok ' . $b['nm_barang'] . ' tidak cukup (sisa ' . $b['stok'] . ').');
            $sub = $b['harga_jual'] * $q; $total += $sub; $items[] = [$b, $q, $sub];
        }
        if ($metode === 'tunai') {
            if ($bayar < $total) throw new Exception('Uang yang diterima kurang dari total belanja.');
            $kembali = $bayar - $total; $status = 'sukses';
        } else {
            $bayar = $total; $kembali = 0; $status = $statusQ;
        }
        $no = 'TB' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $pdo->prepare('INSERT INTO transaksi (no_transaksi, id_user, id_pelanggan, total_belanja, metode_pembayaran, jumlah_bayar, kembalian, status_pembayaran) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$no, user()['id'], $idp, $total, $metode, $bayar, $kembali, $status]);
        $idt = (int)$pdo->lastInsertId();
        if ($status === 'sukses') {
            $ins = $pdo->prepare('INSERT INTO detail_transaksi (id_transaksi, id_barang, qty, harga_beli, harga_jual, subtotal) VALUES (?,?,?,?,?,?)');
            $upd = $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang = ?');
            foreach ($items as [$b, $q, $sub]) {
                $ins->execute([$idt, $b['id_barang'], $q, $b['harga_beli'], $b['harga_jual'], $sub]);
                $upd->execute([$q, $b['id_barang']]);
            }
        }
        $pdo->commit();
        if ($status === 'sukses') redirect('struk.php?id=' . $idt . '&print=1');
        flash('Pembayaran QRIS dicatat gagal. Stok tidak berubah.', 'err');
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($ex instanceof PDOException ? 'Terjadi kesalahan database.' : $ex->getMessage(), 'err');
    }
    redirect('transaksi.php');
}

$produk = $pdo->query('SELECT b.id_barang id, b.kode_barcode kode, b.nm_barang nama, b.harga_jual harga, b.stok, k.nm_kategori kategori FROM barang b JOIN kategori k USING(id_kategori) ORDER BY b.nm_barang')->fetchAll();
foreach ($produk as &$p) { $p['id'] = (int)$p['id']; $p['harga'] = (int)$p['harga']; $p['stok'] = (int)$p['stok']; } unset($p);
$pelanggan = $pdo->query('SELECT id_pelanggan, nm_pelanggan FROM pelanggan ORDER BY nm_pelanggan')->fetchAll();
include 'includes/header.php';
?>
<form method="post" id="fTrx" class="pos">
    <?= csrf_field() ?>
    <input type="hidden" name="cart" id="cartInput"><input type="hidden" name="status_qris" id="statusQris" value="sukses">
    <section class="card">
        <div class="search">
            <?= icon('search') ?>
            <input type="text" id="cari" placeholder="Scan barcode (Enter) atau cari barang" autocomplete="off" autofocus>
        </div>
        <div class="chips" id="chips"></div>
        <div class="prods" id="grid"></div>
    </section>
    <section class="card kanan">
        <h2>Keranjang</h2>
        <div class="tw cart"><table>
            <thead><tr><th>Barang</th><th>Jumlah</th><th class="num">Subtotal</th><th></th></tr></thead>
            <tbody id="keranjang"></tbody>
        </table></div>
        <div class="total-box mt"><small>Total belanja</small><b id="total">Rp 0</b></div>
        <label>Pelanggan
            <select name="id_pelanggan"><option value="">Umum (tanpa data pelanggan)</option>
                <?php foreach ($pelanggan as $p): ?><option value="<?= $p['id_pelanggan'] ?>"><?= e($p['nm_pelanggan']) ?></option><?php endforeach; ?></select></label>
        <div class="metode">
            <label><input type="radio" name="metode" value="tunai" checked><span>Tunai</span></label>
            <label><input type="radio" name="metode" value="qris"><span>QRIS</span></label>
        </div>
        <div id="pTunai">
            <label>Uang diterima (Rp)<input type="number" name="bayar" id="bayar" min="0" step="500" inputmode="numeric"></label>
            <button type="button" class="btn sm ghost" id="uangPas">Uang pas</button>
            <div class="kembali mt"><span>Kembalian</span><span id="kembali">Rp 0</span></div>
            <button class="btn ok block" id="btnTunai">Bayar dan cetak struk</button>
        </div>
        <div id="pQris" hidden>
            <div id="qrbox"><span class="muted">Tambahkan barang untuk menampilkan kode QR.</span></div>
            <div class="row-btn">
                <button class="btn ok" data-q="sukses">Pembayaran berhasil</button>
                <button class="btn danger" data-q="gagal">Pembayaran gagal</button>
            </div>
            <p class="muted small mt">Kode QR ini simulasi. Untuk QRIS sungguhan, hubungkan ke penyedia pembayaran.</p>
        </div>
        <button type="button" class="btn ghost block mt" id="kosong">Kosongkan keranjang</button>
    </section>
</form>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const PRODUK = <?= json_encode($produk, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const $ = id => document.getElementById(id);
const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let cart = [], kat = '';
const metode = () => document.querySelector('input[name=metode]:checked').value;
const total = () => cart.reduce((s, i) => s + i.harga * i.qty, 0);
const dikeranjang = id => (cart.find(i => i.id === id) || {qty: 0}).qty;
const warna = k => { let h = 0; for (const c of k) h = (h * 31 + c.charCodeAt(0)) % 360; return h; };

function tambah(p) {
    if (dikeranjang(p.id) >= p.stok) { alert(p.stok < 1 ? p.nama + ' stok habis.' : 'Stok ' + p.nama + ' hanya ' + p.stok + '.'); return; }
    const f = cart.find(i => i.id === p.id);
    if (f) f.qty++; else cart.push({id: p.id, nama: p.nama, harga: p.harga, qty: 1, stok: p.stok});
    render();
    const el = document.querySelector('.prod[data-id="' + p.id + '"]');   // animasi "pop" saat ditambah
    if (el) el.classList.add('pop');
}
function ubah(id, d) {
    const i = cart.find(x => x.id === id); if (!i) return;
    i.qty += d;
    if (i.qty > i.stok) { i.qty = i.stok; alert('Stok hanya ' + i.stok + '.'); }
    if (i.qty < 1) cart = cart.filter(x => x.id !== id);
    render();
}
function daftar() {
    const q = $('cari').value.trim().toLowerCase();
    return PRODUK.filter(p => (!kat || p.kategori === kat) && (!q || p.nama.toLowerCase().includes(q) || p.kode.includes(q)));
}
function gambarChips() {
    const ks = [...new Set(PRODUK.map(p => p.kategori))];
    $('chips').innerHTML = ['', ...ks].map(k => `<button type="button" class="chip ${k === kat ? 'on' : ''}" data-k="${esc(k)}">${k ? esc(k) : 'Semua'}</button>`).join('');
}
function gambarGrid() {
    const l = daftar();
    $('grid').innerHTML = l.length ? l.map(p => {
        const q = dikeranjang(p.id), sisa = p.stok - q;
        return `<button type="button" class="prod ${q ? 'in' : ''}" style="--h:${warna(p.kategori)}" data-id="${p.id}" ${sisa < 1 ? 'disabled' : ''} title="${esc(p.kode)}">
            ${q ? `<em class="pq">${q}</em>` : ''}
            <span class="pi">${esc(p.nama.charAt(0).toUpperCase())}</span>
            <span class="pn">${esc(p.nama)}</span>
            <span class="ph">${rp(p.harga)}</span>
            <span class="ps ${sisa <= 10 ? 'low' : ''}">${sisa < 1 ? 'Stok habis' : 'Stok ' + sisa}</span>
        </button>`;
    }).join('') : '<p class="muted">Barang tidak ditemukan.</p>';
}
function render() {
    $('keranjang').innerHTML = cart.length ? cart.map(i =>
        `<tr><td><b>${esc(i.nama)}</b><br><small class="muted">${rp(i.harga)}</small></td>
         <td><span class="qty"><button type="button" onclick="ubah(${i.id},-1)" aria-label="Kurangi">-</button><b>${i.qty}</b><button type="button" onclick="ubah(${i.id},1)" aria-label="Tambah">+</button></span></td>
         <td class="num">${rp(i.harga * i.qty)}</td>
         <td class="act"><button type="button" class="btn sm danger" onclick="ubah(${i.id},-999)" aria-label="Hapus">x</button></td></tr>`).join('')
        : '<tr><td colspan="4" class="empty">Klik barang di kiri untuk menambah.</td></tr>';
    $('total').textContent = rp(total());
    $('cartInput').value = JSON.stringify(cart.map(i => ({id: i.id, qty: i.qty})));
    gambarGrid(); hitung(); buatQR();
}
function hitung() {
    const k = (parseFloat($('bayar').value) || 0) - total();
    $('kembali').textContent = k >= 0 ? rp(k) : 'Kurang ' + rp(-k);
    $('kembali').style.color = k >= 0 ? '' : 'var(--merah)';
}
function buatQR() {
    const box = $('qrbox');
    if (metode() !== 'qris' || !cart.length) { box.innerHTML = '<span class="muted">Tambahkan barang untuk menampilkan kode QR.</span>'; return; }
    box.innerHTML = '';
    const teks = 'QRIS|TOKOBARANG|' + total() + '|' + Date.now();
    if (window.QRCode) new QRCode(box, {text: teks, width: 170, height: 170});
    else box.textContent = teks;
}

$('grid').addEventListener('click', e => {
    const b = e.target.closest('.prod'); if (!b) return;
    tambah(PRODUK.find(p => p.id === +b.dataset.id));
});
$('chips').addEventListener('click', e => {
    const b = e.target.closest('.chip'); if (!b) return;
    kat = b.dataset.k; gambarChips(); gambarGrid();
});
$('cari').addEventListener('input', gambarGrid);
$('cari').addEventListener('keydown', e => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const v = $('cari').value.trim();
    const p = PRODUK.find(x => x.kode === v) || (daftar().length === 1 ? daftar()[0] : null);
    if (p) { tambah(p); $('cari').value = ''; gambarGrid(); }
    else if (v) alert('Barang tidak ditemukan. Persempit pencarian atau pilih barang dari daftar.');
});

document.querySelectorAll('input[name=metode]').forEach(r => r.addEventListener('change', () => {
    $('pTunai').hidden = metode() !== 'tunai'; $('pQris').hidden = metode() !== 'qris'; buatQR();
}));
$('bayar').addEventListener('input', hitung);
$('uangPas').addEventListener('click', () => { $('bayar').value = total(); hitung(); });
$('kosong').addEventListener('click', () => { if (!cart.length || confirm('Kosongkan keranjang?')) { cart = []; render(); } });
document.querySelectorAll('[data-q]').forEach(b => b.addEventListener('click', () => $('statusQris').value = b.dataset.q));
$('fTrx').addEventListener('submit', e => {
    if (!cart.length) { e.preventDefault(); alert('Keranjang masih kosong.'); return; }
    if (metode() === 'tunai' && (parseFloat($('bayar').value) || 0) < total()) { e.preventDefault(); alert('Uang yang diterima kurang dari total belanja.'); }
});
gambarChips(); render();
</script>
<?php include 'includes/footer.php'; ?>