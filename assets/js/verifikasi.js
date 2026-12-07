// "Minta Revisi" membuka form catatan; "Batal" kembali ke dua tombol pilihan
(function () {
    const pilihan = document.getElementById('pilihan');
    const form = document.getElementById('form-revisi');
    const catatan = document.getElementById('catatan');
    const kirim = form.querySelector('.kirim-revisi');
    const periksa = () => { kirim.disabled = catatan.value.trim() === ''; };

    pilihan.querySelector('.minta').addEventListener('click', () => {
        pilihan.hidden = true;
        form.hidden = false;
        catatan.focus();
    });
    form.querySelector('.batal').addEventListener('click', () => {
        form.reset();
        catatan.value = '';
        periksa();
        form.hidden = true;
        pilihan.hidden = false;
    });
    catatan.addEventListener('input', periksa);
    periksa();
})();
