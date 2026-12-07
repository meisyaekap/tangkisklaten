// Tahapan unggah: belum ada file -> file siap dikirim -> kirim
document.querySelectorAll('form.unggah').forEach(function (form) {
    const cari = (s) => form.querySelector(s);
    const input = cari('input[type=file]');
    const area = cari('.area-seret');
    const siap = cari('.siap');
    const salah = cari('.salah');
    const kirim = cari('.kirim');
    const pratinjau = cari('.pratinjau');
    const maks = Number(form.dataset.maks);
    let alamat = null;

    function kosongkan(pesan) {
        input.value = '';
        if (alamat) { URL.revokeObjectURL(alamat); alamat = null; }
        area.hidden = false;
        siap.hidden = true;
        kirim.disabled = true;
        salah.textContent = pesan || '';
        salah.hidden = !pesan;
    }

    function tampilkan() {
        const file = input.files[0];
        if (!file) return kosongkan();
        const ext = file.name.split('.').pop().toLowerCase();
        if (!['pdf', 'xls', 'xlsx'].includes(ext)) return kosongkan('File harus berformat PDF, XLS, atau XLSX.');
        if (file.size > maks) return kosongkan('Ukuran file melebihi ' + (maks / 1048576) + ' MB.');

        const mb = (file.size / 1048576).toFixed(2) + ' MB';
        cari('.nama-file').textContent = file.name;
        cari('.info-file').textContent = mb + ' · Siap dikirim';
        cari('.judul-siap').textContent = 'File ' + (ext === 'pdf' ? 'PDF' : 'Excel') + ' siap dikirim';
        cari('.rinci-siap').textContent = file.name + ' · ' + mb;

        if (alamat) URL.revokeObjectURL(alamat);
        alamat = ext === 'pdf' ? URL.createObjectURL(file) : null;
        pratinjau.hidden = !alamat;
        if (alamat) pratinjau.href = alamat;

        area.hidden = true;
        siap.hidden = false;
        salah.hidden = true;
        kirim.disabled = false;
    }

    cari('.pilih').addEventListener('click', () => input.click());
    input.addEventListener('change', tampilkan);
    cari('.batal').addEventListener('click', () => kosongkan());

    ['dragenter', 'dragover'].forEach((n) => area.addEventListener(n, (ev) => {
        ev.preventDefault();
        area.classList.add('diatas');
    }));
    area.addEventListener('dragleave', () => area.classList.remove('diatas'));
    area.addEventListener('drop', (ev) => {
        ev.preventDefault();
        area.classList.remove('diatas');
        if (ev.dataTransfer.files.length !== 1) return kosongkan('Letakkan satu file saja.');
        input.files = ev.dataTransfer.files;
        tampilkan();
    });

    form.addEventListener('submit', (ev) => {
        if (form.dataset.ok === '1') {
            kirim.disabled = true;
            return;
        }
        ev.preventDefault();
        const file = input.files[0];
        if (!file) return;
        const dialog = document.getElementById('modal-kirim');
        if (!dialog || typeof dialog.showModal !== 'function') {
            // peramban lama: pakai konfirmasi bawaan
            if (confirm('Kirim dokumen ini? Setelah dikirim tidak bisa diubah atau dihapus.')) { form.dataset.ok = '1'; form.submit(); }
            return;
        }
        const judul = form.closest('details') && form.closest('details').querySelector('.nama b');
        dialog.querySelector('[data-isi=jenis]').textContent = judul ? judul.textContent : 'Dokumen';
        dialog.querySelector('[data-isi=file]').textContent = file.name + ' · ' + (file.size / 1048576).toFixed(2) + ' MB';
        dialog.querySelector('[data-isi=revisi]').hidden = !form.dataset.revisi;
        dialog.dataset.form = '';
        dialog.formAktif = form;
        dialog.showModal();
    });
});

// File yang terlepas di luar area seret jangan sampai membuka halaman lain
['dragover', 'drop'].forEach((n) => window.addEventListener(n, (ev) => ev.preventDefault()));

// "Unggah Ulang Dokumen": sembunyikan catatan, tampilkan area unggah
document.querySelectorAll('button.ulang').forEach((tombol) => {
    tombol.addEventListener('click', () => {
        const isi = tombol.closest('.isi');
        isi.querySelector('.hasil').hidden = true;
        isi.querySelector('form.unggah').hidden = false;
    });
});

// Dialog konfirmasi kirim
(function () {
    const dialog = document.getElementById('modal-kirim');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    dialog.querySelectorAll('[data-tutup]').forEach((t) => t.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', (ev) => { if (ev.target === dialog) dialog.close(); });
    dialog.querySelector('[data-ya]').addEventListener('click', () => {
        const form = dialog.formAktif;
        if (!form) return;
        form.dataset.ok = '1';
        dialog.close();
        form.requestSubmit();
    });
})();
