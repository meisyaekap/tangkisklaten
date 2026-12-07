// Konfirmasi keluar: tanpa JavaScript, link Keluar tetap langsung bekerja
(function () {
    const dialog = document.getElementById('modal-keluar');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    document.querySelectorAll('a[data-keluar]').forEach((a) => {
        a.addEventListener('click', (ev) => {
            ev.preventDefault();
            document.body.classList.remove('menu-buka');
            dialog.showModal();
        });
    });
    dialog.querySelectorAll('[data-tutup]').forEach((t) => t.addEventListener('click', () => dialog.close()));
    // klik di luar kotak menutup dialog
    dialog.addEventListener('click', (ev) => { if (ev.target === dialog) dialog.close(); });
})();
