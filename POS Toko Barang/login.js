// Jam digital
const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const p2 = n => String(n).padStart(2, '0');
function tick() {
    const d = new Date();
    document.getElementById('jam').textContent = p2(d.getHours()) + ':' + p2(d.getMinutes()) + ':' + p2(d.getSeconds());
    document.getElementById('tanggal').textContent = hari[d.getDay()] + ', ' + d.getDate() + ' ' + bulan[d.getMonth()] + ' ' + d.getFullYear();
}
tick();
setInterval(tick, 1000);

// Tampilkan / sembunyikan kata sandi
const pw = document.getElementById('pw'), btn = document.getElementById('tglPw');
btn.addEventListener('click', () => {
    const lihat = pw.type === 'password';
    pw.type = lihat ? 'text' : 'password';
    btn.textContent = lihat ? 'Sembunyi' : 'Lihat';
    btn.setAttribute('aria-label', lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
});
