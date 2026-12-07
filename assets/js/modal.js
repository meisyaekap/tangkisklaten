// Membuka dan menutup jendela <dialog>
document.querySelectorAll('[data-modal]').forEach((tombol) => {
    tombol.addEventListener('click', () => {
        const modal = document.getElementById(tombol.dataset.modal);
        const id = modal.querySelector('[name=id_periode]');
        if (id) id.value = tombol.dataset.id;
        const tahun = modal.querySelector('.tahun-modal');
        if (tahun) tahun.textContent = tombol.dataset.tahun;
        const tutup = modal.querySelector('input[name=tgl_tutup]');
        if (tutup && tombol.dataset.tutup !== undefined) tutup.value = tombol.dataset.tutup;
        modal.showModal();
    });
});
document.querySelectorAll('dialog').forEach((modal) => {
    modal.querySelectorAll('.tutup-modal').forEach((t) => t.addEventListener('click', () => modal.close()));
    // klik di area gelap juga menutup
    modal.addEventListener('click', (ev) => { if (ev.target === modal) modal.close(); });
    if (modal.hasAttribute('data-langsung')) modal.showModal();
});
// Klik di mana saja pada kolom tanggal langsung membuka kalender
document.querySelectorAll('input[type=date]').forEach((input) => {
    input.addEventListener('click', () => {
        try { input.showPicker(); } catch (e) { /* browser lama: pakai ikon kalender */ }
    });
});
