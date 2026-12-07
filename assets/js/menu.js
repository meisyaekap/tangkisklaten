// Menu geser Super Admin (tablet dan HP)
(function () {
    const buka = document.querySelector('.tombol-menu');
    const tutup = document.querySelector('.tutup-menu');
    function atur(terbuka) {
        document.body.classList.toggle('menu-buka', terbuka);
        buka.setAttribute('aria-expanded', terbuka);
    }
    buka.addEventListener('click', () => { atur(true); setTimeout(() => tutup.focus(), 60); });
    tutup.addEventListener('click', () => { atur(false); buka.focus(); });
    document.querySelector('.tirai').addEventListener('click', () => atur(false));
    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape' && document.body.classList.contains('menu-buka')) { atur(false); buka.focus(); }
    });
    // kembali ke layar lebar: menu geser ditutup
    window.matchMedia('(min-width: 901px)').addEventListener('change', (m) => { if (m.matches) atur(false); });
})();

// Judul kolom disalin ke tiap sel, dipakai saat tabel berubah menjadi kartu di HP
document.querySelectorAll('table').forEach((tabel) => {
    const judul = Array.from(tabel.querySelectorAll('thead th'), (th) => th.textContent.trim());
    tabel.querySelectorAll('tbody tr').forEach((tr) => {
        Array.from(tr.children).forEach((td, i) => { if (!td.colSpan || td.colSpan === 1) td.dataset.label = judul[i] || ''; });
    });
});
