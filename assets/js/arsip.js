// Pencarian wilayah dan jendela daftar dokumen pada halaman arsip
(function () {
    const data = JSON.parse(document.getElementById('data-arsip').textContent);
    const modal = document.getElementById('modal-dokumen');
    const wadah = modal.querySelector('.isi-modal');
    const contoh = document.getElementById('contoh-dokumen');

    document.querySelectorAll('button.lihat').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const w = data[tombol.dataset.wilayah];
            modal.querySelector('h2').textContent = 'Arsip ' + w.nama;
            wadah.replaceChildren();
            w.dokumen.forEach((d) => {
                const item = contoh.content.cloneNode(true);
                item.querySelector('b').textContent = d.judul;
                item.querySelector('small').textContent = d.file;
                const link = item.querySelector('a');
                if (d.id) {
                    link.href = 'unduh.php?id=' + d.id;
                } else {
                    link.textContent = 'File tidak ada';
                }
                wadah.append(item);
            });
            if (!w.dokumen.length) {
                const p = document.createElement('p');
                p.className = 'keterangan';
                p.textContent = 'Tidak ada dokumen yang dikirim pada periode ini.';
                wadah.append(p);
            }
            modal.showModal();
        });
    });

    const baris = document.querySelectorAll('.baris-wilayah');
    document.getElementById('cari').addEventListener('input', function () {
        const kata = this.value.trim().toLowerCase();
        let tampil = 0;
        baris.forEach((tr) => {
            tr.hidden = !tr.dataset.cari.includes(kata);
            if (!tr.hidden) tampil++;
        });
        document.getElementById('tak-ada').hidden = tampil > 0;
    });
})();
