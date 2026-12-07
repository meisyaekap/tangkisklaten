* { box-sizing: border-box; margin: 0; padding: 0; }
/* 1rem = 16px pada desain Figma, diperkecil mengikuti lebar layar */
/* Skala sama dengan superadmin.css: isi 15px, judul halaman 28px */
html { font-size: clamp(14px, 1.05vw, 16px); }
body { font-family: Inter, sans-serif; color: #000; background: #fff; min-height: 100vh; display: flex; flex-direction: column; }
a { color: inherit; }
header { display: flex; align-items: center; gap: 1.5rem; background: #f3ae52; padding: 1rem 2rem; min-height: 6.5rem; }
header img { width: 4rem; }
header div { flex: 1; min-width: 0; }
header strong { display: block; font-size: 1.6875rem; }
header span { font-size: 1.4375rem; }
header small { display: none; }
.keluar { display: flex; align-items: center; text-decoration: none; padding: .6rem; border: 3px solid transparent; border-radius: 1rem; }
.keluar svg { width: 2.25rem; height: 2.25rem; }
.keluar span { max-width: 0; overflow: hidden; font-weight: 700; font-size: 1.1875rem; transition: max-width .2s; }
.keluar:hover, .keluar:focus-visible { background: #fff; color: #7d7a85; border-color: #7d7a85; }
.keluar:hover span, .keluar:focus-visible span { max-width: 10rem; margin-left: 1rem; }
main { flex: 1; margin: 0 auto; padding: 2rem 0 2.5rem; width: calc(100% - 4.6rem); max-width: 70rem; }
h1 { font-size: 1.875rem; }
.sub { font-size: 1.0625rem; color: #57534d; margin-top: .5rem; }
.periode { background: #fff7c6; border-radius: 1.4rem; box-shadow: 3px 4px 10px rgba(0,0,0,.18); padding: 1.5rem 1.75rem; margin-top: 1.5rem; }
.periode h2 { font-size: 1.375rem; }
.baris { display: flex; justify-content: space-between; font-size: 1.125rem; margin: 1.1rem 0 1.25rem; }
.tombol-periode { display: block; width: min(100%, 32rem); margin: 0 auto; text-align: center; text-decoration: none; font-size: 1.0625rem; font-weight: 700; padding: .75rem; background: #fff; border: 1px solid #bbb; border-radius: .75rem; }
.tombol-periode.aktif { background: #f3ae52; border-color: #c98a37; }
.kembali { display: inline-block; text-decoration: none; color: #8d8a8a; font-size: 1rem; font-weight: 600; border: 2px solid #bfbcbc; border-radius: .65rem; padding: .45rem .9rem; }
.judul-halaman { display: flex; justify-content: space-between; align-items: center; gap: 1.5rem; margin-top: 1.25rem; }
.tahun { color: #f3ae52; font-size: 1.125rem; font-weight: 700; }
.progress { border: 1px solid #f3ae52; border-radius: 1.3rem; box-shadow: 0 3px 4px rgba(0,0,0,.15); padding: .8rem 1.5rem; text-align: center; font-weight: 700; font-size: .95rem; }
.progress b { display: block; font-size: 1.4375rem; margin-top: .25rem; }
.item { background: #fff7c6; border-radius: 1.4rem; box-shadow: 3px 4px 10px rgba(0,0,0,.18); margin-top: 1rem; }
.judul-halaman + .item, .pesan + .item { margin-top: 1.75rem; }
summary, .item.arsip { display: flex; align-items: center; gap: 1.1rem; padding: 1.1rem 1.25rem; }
summary { cursor: pointer; list-style: none; }
summary::-webkit-details-marker { display: none; }
.item.arsip { background: #d6d3d1; }
.nomor { flex: none; width: 3rem; height: 3rem; display: grid; place-items: center; background: #fff; border: 1px solid #f3ae52; border-radius: .8rem; box-shadow: 0 4px 3px rgba(0,0,0,.2); color: #f3ae52; font-size: 1.125rem; font-weight: 700; }
.nama { flex: 1; min-width: 0; }
.nama b { display: block; font-size: 1.1875rem; margin-bottom: .25rem; }
.nama span { font-size: 1rem; color: #44403b; }
.status, .unduh { flex: none; background: #fff; border: 1px solid; border-radius: .5rem; font-size: .9375rem; font-weight: 600; padding: .35rem .8rem; }
.status { min-width: 10.3rem; }
.belum { color: #6f6b7d; } .revisi { color: #e0000f; } .tunggu { color: #f3a23a; } .terima { color: #00a344; }
.unduh { color: #8d8a8a; text-decoration: none; min-width: 6rem; }
.panah { flex: none; width: .75rem; height: .75rem; border: solid #000; border-width: 0 2px 2px 0; transform: rotate(45deg); margin: 0 .7rem .5rem; }
details[open] .panah { transform: rotate(225deg); margin-bottom: -.5rem; }
.item[open] { background: #fff; border: 1px solid #fde3c3; }
.item[open] .nomor { background: #f3ae52; color: #000; }
[hidden] { display: none !important; }
.ikon { width: 1.25em; height: 1.25em; flex: none; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; vertical-align: middle; }
.isi { padding: .75rem 5.35rem 1.75rem; font-family: Poppins, sans-serif; font-size: 1.0625rem; color: #475569; }
.syarat { display: flex; flex-wrap: wrap; gap: .6rem; margin: 1rem 0 1.6rem; font-size: 1rem; }
.syarat > * { display: flex; align-items: center; gap: .4rem; background: #f8fafc; border-radius: .5rem; padding: .5rem .85rem; text-decoration: none; }
.kabar { display: flex; align-items: center; gap: .9rem; padding: 1.1rem; border: 1px solid; border-radius: .8rem; }
.kabar.tunggu { background: #fff7ed; border-color: #ffedd5; color: #9a3412; }
.kabar.terima { background: #ecfdf5; border-color: #d1fae5; color: #065f46; }
.catatan { background: #fef2f2; border: 1px solid #ffe2e2; border-radius: .8rem; padding: 1rem; color: #c10007; }
.catatan > b { font-size: .9375rem; letter-spacing: .03em; }
.catatan p { margin: .5rem 0 1rem; overflow-wrap: anywhere; }
.isi button, .tombol-unduh { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; font: 600 1rem Poppins, sans-serif; color: #475569; background: #fff; border: 1px solid #e2e8f0; border-radius: .5rem; padding: .7rem 1rem; cursor: pointer; text-decoration: none; }
.isi button.ulang { background: #e7000b; border-color: #e7000b; color: #fff; }
.kartu-file, .baris-siap { display: flex; align-items: center; gap: 1rem; border: 1px solid #e2e8f0; border-radius: .8rem; padding: 1rem; margin-top: 1rem; }
.jenis-file { display: grid; place-items: center; width: 3rem; height: 3rem; border-radius: .7rem; font-size: 1.15rem; }
.jenis-file.pdf { background: #fef2f2; color: #e7000b; } .jenis-file.excel { background: #ecfdf5; color: #007a55; }
.rincian { flex: 1; min-width: 0; overflow-wrap: anywhere; color: #1e293b; }
.rincian b { display: block; }
.rincian small { color: #64748b; }
.area-seret { display: flex; flex-direction: column; align-items: center; gap: .3rem; text-align: center; background: #fbfcfd; border: 2px dashed #e2e8f0; border-radius: .8rem; padding: 2rem 1rem; }
.area-seret.diatas { border-color: #f3ae52; background: #fff7ed; }
.area-seret b { color: #1e293b; margin-top: .8rem; }
.area-seret small { margin-bottom: .8rem; }
.bulat { display: grid; place-items: center; width: 3rem; height: 3rem; border-radius: 50%; background: #f3ae52; color: #000; font-size: 1.15rem; }
.baris-siap { background: #ecfdf5; border-color: #a4f4cf; margin-top: 0; }
.baris-siap .jenis-file { background: #fff; color: #007a55; }
.kotak-siap { display: flex; flex-direction: column; align-items: center; gap: .5rem; text-align: center; background: #ecfdf5; border: 1px solid #d1fae5; border-radius: .8rem; padding: 1.4rem 1rem; margin-top: 1rem; overflow-wrap: anywhere; }
.kotak-siap > .ikon { width: 2.2rem; height: 2.2rem; color: #007a55; }
.kotak-siap b { color: #1e293b; }
.kotak-siap a { color: #007a55; font-weight: 600; }
.salah { color: #c10007; margin-top: .6rem; }
.peringatan { color: #f87171; font-style: italic; margin-top: .3rem; }
.isi button.kirim { display: flex; margin: 1.5rem 0 0 auto; background: #f3ae52; border-color: #f3ae52; color: #1e293b; padding: .8rem 1.4rem; }
.isi button.kirim:disabled { opacity: .45; cursor: not-allowed; }
.pesan { margin-top: 1.25rem; padding: .8rem 1rem; border-radius: .6rem; font-size: 1rem; }
.pesan.sukses { background: #dcf5e4; color: #0b6b31; } .pesan.gagal { background: #fde2e1; color: #8a1c17; }
.kosong { margin-top: 1.5rem; font-size: 1.0625rem; }
.info { font-family: Poppins, sans-serif; font-size: 1rem; color: #64748b; border: 1px solid #e2e8f0; border-radius: .8rem; padding: 1rem; margin-top: 1.75rem; }
footer { display: flex; justify-content: space-between; gap: 1rem; border-top: 1px solid #e5e7eb; padding: 1.25rem 2.3rem; font: 1rem Poppins, sans-serif; color: #64748b; }
.contoh { display: flex; flex-wrap: wrap; align-items: center; gap: .9rem; background: #fff7ed; border: 1px solid #ffedd4; border-radius: .8rem; padding: .85rem 1rem; margin-bottom: 1.2rem; }
.contoh > .ikon { width: 1.6rem; height: 1.6rem; color: #f54900; }
.contoh .rincian small { display: block; }

/* ===== Keterbacaan, setara dengan superadmin.css ===== */
.sub { font-size: 1.0625rem; line-height: 1.55; }
.nama b { font-size: 1.125rem; }
.nama span { font-size: 1rem; line-height: 1.5; }
.isi { font-size: 1rem; line-height: 1.6; }
.baris { font-size: 1.0625rem; }

/* ===== HP ===== */
@media (max-width: 700px) {
    html { font-size: 16px; }
    header { position: sticky; top: 0; z-index: 20; gap: .75rem; padding: .7rem 16px; min-height: 4.5rem; }
    header img { width: 2.4rem; }
    header strong { font-size: 1rem; line-height: 1.3; }
    header span { display: block; font-size: .875rem; line-height: 1.35; overflow-wrap: anywhere; }
    .keluar { flex: none; padding: .35rem; border-width: 0; }
    .keluar svg { width: 1.9rem; height: 1.9rem; }
    .keluar span { display: none; }
    main { width: calc(100% - 32px); padding-top: 1.25rem; }
    h1 { font-size: 1.5rem; }
    .sub { font-size: 1rem; }
    .periode { padding: 1.25rem 1rem; border-radius: 1rem; }
    .judul-halaman { flex-direction: column; align-items: stretch; gap: 1rem; }
    .progress { display: flex; justify-content: space-between; align-items: center; padding: .8rem 1rem; }
    .progress b { margin: 0; }
    .item { border-radius: 1rem; }
    summary, .item.arsip { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: .5rem .85rem; align-items: start; padding: 1rem; }
    .nomor { grid-row: span 2; width: 2.75rem; height: 2.75rem; }
    .nama { grid-column: 2; }
    .status { grid-column: 2; grid-row: 2; justify-self: start; min-width: 0; }
    .panah { grid-column: 3; grid-row: 1; margin: .5rem .25rem 0; }
    details[open] .panah { margin: .9rem .25rem 0; }
    .unduh { grid-column: 2 / -1; justify-self: stretch; text-align: center; padding: .65rem; }
    .isi { margin: 0; padding: .5rem 1rem 1.25rem; }
    .kartu-file, .contoh { flex-wrap: wrap; }
    .tombol-unduh, .contoh .tombol-unduh { width: 100%; }
    .area-seret { padding: 1.5rem .75rem; }
    .isi button.pilih { width: 100%; }
    .isi button.kirim { width: 100%; margin-top: 1.25rem; padding: .9rem; }
    footer { flex-direction: column; gap: .4rem; padding: 1.25rem 16px; }
}

/* ===== Arsip: dropdown pratinjau dokumen ===== */
details.item.arsip { display: block; padding: 0; background: #d6d3d1; }
details.item.arsip[open] { background: #fff; border: 1px solid #d6d3d1; }
details.item.arsip summary:hover { background: rgba(255,255,255,.35); border-radius: 1.4rem; }
details.item.arsip[open] summary:hover { background: none; }
.item.arsip.polos { opacity: .75; }
.aksi-file { display: flex; flex-wrap: wrap; gap: .5rem; flex: none; }
.tombol-unduh .ikon { width: 1.1em; height: 1.1em; }
.catatan small { display: block; color: #7f1d1d; line-height: 1.5; }
.pratinjau-arsip { margin-top: 1rem; border: 1px solid #e2e8f0; border-radius: .8rem; overflow: hidden; background: #eeebe5; }
.pratinjau-arsip iframe { display: block; width: 100%; height: 34rem; border: 0; background: #fff; }
.pratinjau-arsip .buka-pdf { display: none; }
.tanpa-pratinjau { display: flex; align-items: center; gap: .7rem; margin-top: 1rem; padding: 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: .8rem; color: #475569; font-size: 1rem; line-height: 1.5; }
.tanpa-pratinjau.galat { background: #fef2f2; border-color: #ffe2e2; color: #9f0712; }
.tanpa-pratinjau .ikon { flex: none; width: 1.3rem; height: 1.3rem; }
@media (max-width: 700px) {
    details.item.arsip { display: block; padding: 0; }
    details.item.arsip summary { padding: 1rem; }
    .aksi-file { width: 100%; }
    .aksi-file .tombol-unduh { flex: 1; }
    .pratinjau-arsip iframe { display: none; }
    .pratinjau-arsip { background: #fff7ed; border-color: #ffedd4; }
    .pratinjau-arsip .buka-pdf { display: block; padding: 1.1rem; text-align: center; font-weight: 700; color: #bb4d00; text-decoration: none; }
}

/* ===== Dialog konfirmasi (keluar & kirim dokumen) ===== */
dialog.modal { margin: auto; width: min(30rem, calc(100% - 32px)); max-height: calc(100vh - 2rem); overflow-y: auto; border: 0; border-radius: 1.25rem; padding: 0; color: #000; background: #fff; box-shadow: 0 25px 50px rgba(0,0,0,.25); }
dialog.modal::backdrop { background: rgba(28,25,23,.45); backdrop-filter: blur(3px); }
.modal-kepala { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 1.1rem 1.5rem; border-bottom: 1px solid #f5f5f4; }
.modal-kepala h2 { font-size: 1.25rem; }
.modal-x { border: 0; background: none; font-size: 1.75rem; line-height: 1; color: #79716b; cursor: pointer; padding: 0 .3rem; }
.modal-isi { display: grid; gap: 1.1rem; padding: 1.5rem; font-size: 1rem; line-height: 1.6; color: #44403b; }
.modal-ringkas { background: #fafaf9; border: 1px solid #e7e5e4; border-radius: .8rem; padding: .85rem 1rem; display: grid; gap: .2rem; overflow-wrap: anywhere; }
.modal-ringkas b { font-size: 1.0625rem; color: #000; }
.modal-ringkas span { font-size: .9375rem; color: #57534d; }
.modal-warning { background: #fef2f2; border: 1px solid #fecaca; color: #9f0712; border-radius: .8rem; padding: .85rem 1rem; display: flex; gap: .7rem; align-items: flex-start; }
.modal-warning svg { flex: none; width: 1.4rem; height: 1.4rem; margin-top: .15rem; }
.modal-warning strong { display: block; }
.modal-warning ul { margin: .3rem 0 0 1.1rem; }
.modal-aksi { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
.modal-aksi button, .modal-aksi a { display: flex; align-items: center; justify-content: center; height: 3rem; border-radius: .75rem; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; border: 1px solid #d6d3d1; background: #fff; color: #44403b; }
.modal-aksi button:hover { background: #fafaf9; }
.modal-aksi .m-ya { background: #f3ae52; border-color: #f3ae52; color: #000; }
.modal-aksi .m-ya:hover { background: #e99a35; }
.modal-aksi button:focus-visible, .modal-aksi a:focus-visible, .modal-x:focus-visible { outline: 3px solid #bb4d00; outline-offset: 2px; }
@media (max-width: 420px) { .modal-aksi { grid-template-columns: 1fr; } .modal-aksi .m-ya { order: -1; } }
