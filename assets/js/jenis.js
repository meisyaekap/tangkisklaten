// Jendela tambah / ubah jenis dokumen
(function () {
    const modal = document.getElementById('modal-jenis');
    const form = modal.querySelector('form');
    const area = form.querySelector('.area-template');
    const input = area.querySelector('input[type=file]');
    const nama = area.querySelector('.ajakan b');
    const lama = area.querySelector('small');

    function tampilkanFile() {
        const file = input.files[0];
        nama.textContent = file ? file.name : 'Klik untuk unggah template';
        lama.textContent = !file && lama.dataset.lama ? 'File saat ini: ' + lama.dataset.lama : '';
        input.setCustomValidity(file && file.size > Number(form.dataset.maks) ? 'Ukuran file maksimal 5 MB.' : '');
        if (!input.checkValidity()) input.reportValidity();
    }

    document.querySelectorAll('.buka-jenis').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const d = tombol.dataset;
            form.elements.id_jenis.value = d.id || 0;
            form.elements.judul.value = d.judul || '';
            form.elements.penjelasan.value = d.penjelasan || '';
            lama.dataset.lama = d.file || '';
            input.value = '';
            modal.querySelector('h2').textContent = (d.id ? 'Ubah' : 'Tambah') + ' Jenis Dokumen';
            const pesan = form.querySelector('.pesan');
            if (pesan) pesan.remove();
            tampilkanFile();
            modal.showModal();
        });
    });

    // konfirmasi hapus; jenis yang sudah punya unggahan tidak bisa dihapus
    const hapus = document.getElementById('modal-hapus');
    document.querySelectorAll('.buka-hapus').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const d = tombol.dataset;
            const jumlah = Number(d.terpakai);
            hapus.querySelector('[name=id_jenis]').value = d.id;
            hapus.querySelector('.peringatan').textContent = jumlah
                ? '"' + d.judul + '" tidak bisa dihapus karena sudah memiliki ' + jumlah + ' data unggahan dari wilayah. Judul dan penjelasannya masih bisa diubah.'
                : '"' + d.judul + '" beserta file templatenya akan dihapus permanen.';
            hapus.querySelector('.bahaya').hidden = jumlah > 0;
            hapus.querySelector('.dua button[type=button]').textContent = jumlah ? 'Mengerti' : 'Batal';
            hapus.showModal();
        });
    });

    input.addEventListener('change', tampilkanFile);
    ['dragenter', 'dragover'].forEach((n) => area.addEventListener(n, (ev) => {
        ev.preventDefault();
        area.classList.add('diatas');
    }));
    area.addEventListener('dragleave', () => area.classList.remove('diatas'));
    area.addEventListener('drop', (ev) => {
        ev.preventDefault();
        area.classList.remove('diatas');
        if (ev.dataTransfer.files.length === 1) {
            input.files = ev.dataTransfer.files;
            tampilkanFile();
        }
    });
    // file yang terlepas di luar kotak jangan membuka halaman lain
    ['dragover', 'drop'].forEach((n) => window.addEventListener(n, (ev) => ev.preventDefault()));
    tampilkanFile();
})();
