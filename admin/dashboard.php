<?php
require __DIR__ . '/../includes/dokumen.php';
require __DIR__ . '/../includes/layout.php';
wajib_role('operator');

$idUser = (int) $_SESSION['id_user'];
$total  = (int) ambil($pdo, 'SELECT COUNT(*) AS n FROM jenis_dokumen')[0]['n'];
// periode yang belum waktunya dibuka tidak ditampilkan
$daftar = ambil($pdo, 'SELECT * FROM periode WHERE tgl_buka <= ? ORDER BY tahun', [date('Y-m-d')]);

kepala($pdo, 'Pilih Periode');
?>
    <h1>PILIH PERIODE</h1>
    <p class="sub">Pilih Periode Aktif Untuk Melengkapi Dokumen</p>

    <?php if (!$daftar): ?>
        <p class="kosong">Belum ada periode yang tersedia.</p>
    <?php endif; ?>

    <?php foreach ($daftar as $p): $aktif = periode_aktif($p); ?>
        <section class="periode">
            <h2>PERIODE <?= e($p['tahun']) ?></h2>
            <div class="baris">
                <span><?= $aktif ? 'Progress Dokumen' : 'Dokumen Terkirim' ?></span>
                <span><?= jumlah_terkirim($pdo, $idUser, (int) $p['id_periode']) ?>/<?= $total ?></span>
            </div>
            <a class="tombol-periode <?= $aktif ? 'aktif' : '' ?>" href="periode.php?id=<?= (int) $p['id_periode'] ?>">
                <?= $aktif ? 'PERIODE ' : 'LIHAT ARSIP PERIODE ' ?><?= e($p['tahun']) ?> &rarr;
            </a>
        </section>
    <?php endforeach; ?>
<?php
kaki();
