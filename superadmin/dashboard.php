<?php
require __DIR__ . '/../includes/layout_super.php';
wajib_role('admin');

$p = periode_utama($pdo);
$idPeriode = (int) ($p['id_periode'] ?? 0);
$total = (int) ambil($pdo, 'SELECT COUNT(*) AS n FROM jenis_dokumen')[0]['n'];
$jumlahWilayah = array_column(ambil($pdo, 'SELECT jenis, COUNT(*) AS n FROM wilayah GROUP BY jenis'), 'n', 'jenis');
$jumlahKec = (int) ($jumlahWilayah['kecamatan'] ?? 0);
$jumlahDesa = (int) ($jumlahWilayah['desa'] ?? 0);
$jumlahKel = (int) ($jumlahWilayah['kelurahan'] ?? 0);

$hitung = [ST_DIKIRIM => 0, ST_DITOLAK => 0, ST_DITERIMA => 0];
foreach (ambil($pdo, 'SELECT status, COUNT(*) AS n FROM dokumen_unggahan WHERE id_periode = ? AND is_terbaru = 1 GROUP BY status', [$idPeriode]) as $r) {
    if (isset($hitung[$r['status']])) {
        $hitung[$r['status']] = (int) $r['n'];
    }
}
$terakhir = ambil($pdo, 'SELECT MAX(tgl_unggah) AS a, MAX(tgl_verifikasi) AS b FROM dokumen_unggahan WHERE id_periode = ? AND status <> ?', [$idPeriode, ST_DRAFT])[0];
$terakhir = max((string) $terakhir['a'], (string) $terakhir['b']);

// Progres hanya untuk wilayah yang sudah punya akun operator
$per = 20;
$banyak = (int) ambil($pdo, "SELECT COUNT(*) AS n FROM users WHERE role = 'operator' AND id_wilayah IS NOT NULL")[0]['n'];
$hal = max(1, (int) ($_GET['hal'] ?? 1));
$baris = ambil($pdo,
    "SELECT w.id_wilayah, w.nama_wilayah, w.jenis, k.nama_wilayah AS kec, COUNT(DISTINCT d.id_jenis) AS terkirim
     FROM users u
     JOIN wilayah w ON w.id_wilayah = u.id_wilayah
     LEFT JOIN wilayah k ON k.id_wilayah = w.id_kecamatan
     LEFT JOIN dokumen_unggahan d ON d.id_user = u.id_user AND d.id_periode = ? AND d.is_terbaru = 1 AND d.status <> ?
     WHERE u.role = 'operator'
     GROUP BY u.id_user, w.id_wilayah, w.nama_wilayah, w.jenis, k.nama_wilayah
     ORDER BY COALESCE(k.nama_wilayah, w.nama_wilayah), w.jenis <> 'kecamatan', w.nama_wilayah
     LIMIT $per OFFSET " . (($hal - 1) * $per),
    [$idPeriode, ST_DRAFT]);

$kartu = [
    ['Jumlah Kecamatan', $jumlahKec, "$jumlahDesa desa &middot; $jumlahKel kelurahan", 'oranye', '<path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21c0-4 3-6 7-6s7 2 7 6M16 4a4 4 0 0 1 0 7M18 15c3 .5 4 3 4 6"/>'],
    ['Menunggu Verifikasi', $hitung[ST_DIKIRIM], 'Perlu diperiksa', 'tunggu', '<path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/>'],
    ['Perlu Revisi', $hitung[ST_DITOLAK], 'Dikembalikan', 'revisi', '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.500v.1"/>'],
    ['Terverifikasi', $hitung[ST_DITERIMA], 'Dokumen disetujui', 'terima', '<circle cx="12" cy="12" r="9"/><path d="M8 12.500l3 3 5-6"/>'],
];

kepala_super($pdo, 'Dashboard', 'dashboard');
?>
        <p class="label"><?= $p ? (periode_aktif($p) ? 'PERIODE AKTIF' : 'PERIODE') . ' &middot; ' . e($p['tahun']) : 'BELUM ADA PERIODE' ?></p>
        <h1>Selamat datang, <?= e($_SESSION['nama']) ?></h1>
        <p class="sub">Pantau progres pengumpulan dokumen seluruh wilayah.</p>

        <div class="statistik">
            <?php foreach ($kartu as [$judul, $angka, $ket, $warna, $garis]): ?>
                <div class="kartu">
                    <span class="kotak-ikon <?= $warna ?>"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><?= $garis ?></svg></span>
                    <h3><?= $judul ?></h3>
                    <div><b><?= $angka ?></b><small><?= $ket ?></small></div>
                </div>
            <?php endforeach; ?>
        </div>

        <section class="panel">
            <div class="judul-panel">
                <div>
                    <h2>Progres Tiap Wilayah</h2>
                    <p><?= $terakhir ? 'Pembaruan terakhir ' . (substr($terakhir, 0, 10) === date('Y-m-d') ? 'hari ini, ' . date('H.i', strtotime($terakhir)) : tanggal($terakhir, true)) . ' WIB' : 'Belum ada dokumen pada periode ini' ?></p>
                </div>
                <a href="dokumen.php?periode=<?= $idPeriode ?>">Lihat semua dokumen</a>
            </div>
            <div class="gulir">
                <table>
                    <thead><tr><th>Nama Wilayah</th><th>Progres</th><th>Status Kelengkapan</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($baris as $r): $lengkap = $total > 0 && $r['terkirim'] >= $total; ?>
                        <tr>
                            <td><b><?= e(teks_wilayah($r['nama_wilayah'], $r['jenis'])) ?></b><small><?= e(teks_kecamatan($r)) ?></small></td>
                            <td><div class="progres"><progress class="<?= $lengkap ? 'penuh' : '' ?>" max="<?= max(1, $total) ?>" value="<?= (int) $r['terkirim'] ?>"></progress><?= (int) $r['terkirim'] ?>/<?= $total ?></div></td>
                            <td><span class="lencana <?= $lengkap ? 'terima' : 'tunggu' ?>"><?= $lengkap ? 'Lengkap' : 'Belum Lengkap' ?></span></td>
                            <td class="kanan"><a class="tombol" href="dokumen.php?periode=<?= $idPeriode ?>&amp;wilayah=<?= (int) $r['id_wilayah'] ?>">Lihat</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$baris): ?><tr><td colspan="4" class="kosong">Belum ada akun operator yang terhubung ke wilayah.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php halaman($banyak, $per, $hal); ?>
        </section>
<?php
kaki_super();
