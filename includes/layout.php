<?php
function kepala(PDO $pdo, string $judulTab): void
{
    $w = ambil($pdo, 'SELECT w.nama_wilayah, w.jenis, k.nama_wilayah AS kec FROM wilayah w
        LEFT JOIN wilayah k ON k.id_wilayah = w.id_kecamatan WHERE w.id_wilayah = ?', [$_SESSION['id_wilayah']])[0] ?? null;
    $wilayah = $_SESSION['nama'];
    if ($w) {
        $wilayah = teks_wilayah($w['nama_wilayah'], $w['jenis']);
        // nama desa bisa sama, jadi sertakan kecamatannya
        if ($w['jenis'] !== 'kecamatan') {
            $wilayah .= ', ' . teks_kecamatan($w);
        }
    }
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judulTab) ?> - TangkisKlaten</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="<?= aset('css/dashboard.css') ?>" rel="stylesheet">
</head>
<body>
<header>
    <img src="../assets/img/logo_header.png" alt="Logo Kabupaten Klaten">
    <div>
        <strong>SISTEM INFORMASI TANGANI KEMISKINAN</strong>
        <span><?= e(mb_strtoupper($wilayah)) ?></span>
        <small><?= e($_SESSION['nama']) ?></small>
    </div>
    <a class="keluar" href="../logout.php" aria-label="Keluar" data-keluar>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 3H4v18h6M9 12h11M16 7l5 5-5 5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>KELUAR</span>
    </a>
</header>
<main>
<?php
}

function kaki(): void
{
    ?>
    <p class="info">&#9432;&ensp;Pastikan dokumen yang dikirim sudah benar dan dapat dibaca. Dokumen yang telah dikirim tidak dapat diubah selama proses verifikasi.</p>
</main>
<footer>
    <span>&copy; <?= date('Y') ?> TANGKIS &middot; BAPPERIDA KABUPATEN KLATEN</span>
    <span>Sistem Tangani Kemiskinan</span>
</footer>
<dialog id="modal-keluar" class="modal" aria-labelledby="judul-keluar">
    <div class="modal-kepala"><h2 id="judul-keluar">Keluar dari akun?</h2><button type="button" class="modal-x" data-tutup aria-label="Tutup">&times;</button></div>
    <div class="modal-isi">
        <p>Anda akan keluar dari akun. Dokumen yang sudah dikirim tetap tersimpan. Untuk masuk kembali, Anda perlu memasukkan username, password, dan captcha lagi.</p>
        <div class="modal-aksi"><button type="button" class="m-batal" data-tutup autofocus>Batal</button><a class="m-ya" href="../logout.php">Ya, Keluar</a></div>
    </div>
</dialog>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
</body>
</html>
<?php
}
