document.addEventListener('DOMContentLoaded', () => {
    const qa = s => document.querySelectorAll(s);

    // Buka modal; jika ada data-fill, isi form (mode ubah)
    qa('[data-modal]').forEach(b => b.addEventListener('click', () => {
        const m = document.getElementById(b.dataset.modal);
        const f = m.querySelector('form.fill');
        if (f) {
            f.reset();
            // Kosongkan HANYA kolom id (id_barang, id_user, dst). Jangan sentuh csrf dan aksi.
            f.querySelectorAll('input[type=hidden][name^="id_"]').forEach(i => i.value = '');
            if (b.dataset.fill) {
                const d = JSON.parse(b.dataset.fill);
                for (const k in d) if (f.elements[k]) f.elements[k].value = d[k];
            }
            f.dispatchEvent(new Event('filled'));
            const t = m.querySelector('.m-title');
            if (t && b.dataset.title) t.textContent = b.dataset.title;
        }
        m.classList.add('show');
        const first = m.querySelector('input[type=text],input[type=number]');
        if (first) first.focus();
    }));
    qa('.modal').forEach(m => m.addEventListener('click', e => {
        if (e.target === m || e.target.closest('[data-close]')) m.classList.remove('show');
    }));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') qa('.modal.show').forEach(m => m.classList.remove('show'));
    });

    qa('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
        if (!confirm(f.dataset.confirm)) e.preventDefault();
    }));

    // Pencarian cepat pada tabel / daftar
    qa('.js-filter').forEach(i => i.addEventListener('input', () => {
        const v = i.value.toLowerCase();
        qa(i.dataset.target).forEach(r => r.style.display = r.textContent.toLowerCase().includes(v) ? '' : 'none');
    }));

    qa('.flash').forEach(f => setTimeout(() => f.remove(), 5000));
    const mb = document.getElementById('menuBtn');
    if (mb) mb.addEventListener('click', () => document.body.classList.toggle('nav-open'));
});