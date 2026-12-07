<?php
require_once __DIR__ . '/dokumen.php';

// Periode yang sedang aktif; jika tidak ada, periode terakhir yang sudah dimulai
function periode_utama(PDO $pdo): ?array
{
    $daftar = ambil($pdo, 'SELECT * FROM periode WHERE tgl_buka <= ? ORDER BY tahun DESC', [date('Y-m-d')]);
    foreach ($daftar as $p) {
        if (periode_aktif($p)) {
            return $p;
        }
    }
    return $daftar[0] ?? null;
}

function kepala_super(PDO $pdo, string $judulTab, string $menu): void
{
    $p = periode_utama($pdo);
    $item = [
        'dashboard' => ['Dashboard', 'dashboard.php', '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>'],
        'dokumen'   => ['Dokumen Masuk', 'dokumen.php', '<path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/>'],
        'periode'   => ['Kelola Periode', 'periode.php', '<path d="M4 6h16v14H4zM4 10h16M8 3v5M16 3v5"/>'],
        'jenis'     => ['Jenis Dokumen', 'jenis.php', '<path d="M4 7h16M4 12h16M4 17h16"/>'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judulTab) ?> - Admin TangkisKlaten</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= aset('css/superadmin.css') ?>" rel="stylesheet">
</head>
<body>
<header class="atas">
    <button type="button" class="tombol-menu" aria-label="Buka menu" aria-controls="menu" aria-expanded="false">
        <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <img src="../assets/img/logo_header.png" alt="Logo Kabupaten Klaten">
    <div class="judul-situs"><strong>SISTEM INFORMASI TANGANI KEMISKINAN</strong><span>ADMIN</span></div>
</header>
<div class="rangka">
    <div class="tirai"></div>
    <aside id="menu">
        <button type="button" class="tutup-menu" aria-label="Tutup menu">&times;</button>
        <div>
            <h2>MENU ADMIN</h2>
            <p class="redup">Navigasi pengelolaan sistem</p>
            <nav>
                <?php foreach ($item as $kunci => [$teks, $url, $garis]): ?>
                    <<?= $url ? 'a href="' . $url . '"' : 'span title="Belum tersedia"' ?> class="<?= $kunci === $menu ? 'aktif' : '' ?><?= $url ? '' : ' mati' ?>">
                        <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><?= $garis ?></svg><?= $teks ?>
                    </<?= $url ? 'a' : 'span' ?>>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="bawah">
            <?php if ($p && periode_aktif($p)):
                $mulai = strtotime($p['tgl_buka']);
                $akhir = $p['tgl_tutup'] ? strtotime($p['tgl_tutup'] . ' 23:59:59') : null;
                $persen = $akhir ? max(0, min(100, round((time() - $mulai) / max(1, $akhir - $mulai) * 100))) : 0;
            ?>
                <div class="kartu-periode">
                    <b>Periode Aktif <?= e($p['tahun']) ?></b>
                    <span><?= $akhir ? 'Ditutup pada ' . tanggal($p['tgl_tutup']) : 'Belum ada batas waktu' ?></span>
                    <?php if ($akhir): ?><progress max="100" value="<?= $persen ?>" aria-label="Waktu periode terpakai"></progress><?php endif; ?>
                </div>
            <?php else: ?>
                <div class="kartu-periode"><b>Tidak ada periode aktif</b></div>
            <?php endif; ?>
            <a class="keluar" href="../logout.php" data-keluar>
                <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5M9 12h11M16 8l4 4-4 4"/></svg>Keluar
            </a>
        </div>
    </aside>
    <main>
<?php
}

function kaki_super(): void
{
    ?>
    </main>
</div>
<dialog id="modal-keluar" aria-labelledby="judul-keluar">
    <div class="kepala-modal"><h2 id="judul-keluar">Keluar dari akun?</h2><button type="button" class="tutup-modal" data-tutup aria-label="Tutup">&times;</button></div>
    <div class="isi-modal">
        <p>Anda akan keluar dari akun Admin. Untuk masuk kembali, Anda perlu memasukkan username, password, dan captcha lagi.</p>
        <div class="dua"><button type="button" data-tutup autofocus>Batal</button><a class="tombol bahaya-link" href="../logout.php">Ya, Keluar</a></div>
    </div>
</dialog>
<script src="<?= aset('js/menu.js') ?>"></script>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
</body>
</html>
<?php
}

// Tombol halaman, filter yang sedang dipakai tetap terbawa
function halaman(int $total, int $per, int $aktif): void
{
    $jumlah = (int) ceil($total / $per);
    if ($jumlah <= 1) {
        return;
    }
    echo '<div class="halaman"><span>Halaman ' . $aktif . ' dari ' . $jumlah . '</span>';
    if ($aktif > 1) {
        echo '<a class="tombol" href="?' . e(http_build_query(['hal' => $aktif - 1] + $_GET)) . '">Sebelumnya</a>';
    }
    if ($aktif < $jumlah) {
        echo '<a class="tombol" href="?' . e(http_build_query(['hal' => $aktif + 1] + $_GET)) . '">Berikutnya</a>';
    }
    echo '</div>';
}
