<?php
require __DIR__ . '/../includes/layout_super.php';
wajib_role('admin');

$p = cari_periode($pdo, (int) ($_GET['id'] ?? 0));
// Arsip hanya untuk periode yang sudah dimulai dan tidak sedang aktif
if (!$p || periode_aktif($p) || $p['tgl_buka'] > date('Y-m-d')) {
    header('Location: periode.php');
    exit;
}
$id = (int) $p['id_periode'];
$jenis = ambil($pdo, 'SELECT id_jenis, judul FROM jenis_dokumen ORDER BY urutan');
$total = count($jenis);

// Wilayah yang punya akun operator, ditambah wilayah yang punya dokumen pada periode ini
$wilayah = ambil($pdo,
    "SELECT w.id_wilayah, w.nama_wilayah, w.jenis, k.nama_wilayah AS kec
     FROM wilayah w LEFT JOIN wilayah k ON k.id_wilayah = w.id_kecamatan
     WHERE w.id_wilayah IN (SELECT id_wilayah FROM users WHERE role = 'operator' AND id_wilayah IS NOT NULL)
        OR w.id_wilayah IN (SELECT u.id_wilayah FROM dokumen_unggahan d JOIN users u ON u.id_user = d.id_user
                            WHERE d.id_periode = ? AND d.is_terbaru = 1 AND d.status <> ? AND u.id_wilayah IS NOT NULL)
     ORDER BY COALESCE(k.nama_wilayah, w.nama_wilayah), CASE WHEN w.jenis = 'kecamatan' THEN 0 ELSE 1 END, w.nama_wilayah",
    [$id, ST_DRAFT]);

$dokumen = []; // [id_wilayah][id_jenis] => dokumen terbaru
foreach (ambil($pdo,
    'SELECT d.id_dokumen, d.id_jenis, d.nama_file, d.path_file, d.tgl_unggah, d.status, u.id_wilayah
     FROM dokumen_unggahan d JOIN users u ON u.id_user = d.id_user
     WHERE d.id_periode = ? AND d.is_terbaru = 1 AND d.status <> ? ORDER BY d.tgl_unggah, d.id_dokumen',
    [$id, ST_DRAFT]) as $d) {
    if ($d['id_wilayah']) {
        $dokumen[$d['id_wilayah']][$d['id_jenis']] = $d;
    }
}

$terkumpul = 0;
$lengkap = 0;
foreach ($wilayah as &$w) {
    $milik = $dokumen[$w['id_wilayah']] ?? [];
    $w['jumlah'] = count($milik);
    $w['terakhir'] = $milik ? max(array_column($milik, 'tgl_unggah')) : null;
    $w['lengkap'] = $total > 0 && $w['jumlah'] >= $total;
    $terkumpul += $w['jumlah'];
    $lengkap += $w['lengkap'] ? 1 : 0;
}
unset($w);

// Unduh Rekap: file CSV yang bisa dibuka di Excel
if (isset($_GET['rekap'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap_periode_' . (int) $p['tahun'] . '.csv"');
    $keluar = fopen('php://output', 'w');
    fwrite($keluar, "\xEF\xBB\xBF");
    $tulis = function (array $baris) use ($keluar) {
        // cegah teks dibaca Excel sebagai rumus
        $baris = array_map(fn($v) => preg_match('/^[=+\-@]/', (string) $v) && $v !== '-' ? "'" . $v : $v, $baris);
        fputcsv($keluar, $baris, ';', '"', '');
    };
    $tulis(array_merge(['No', 'Wilayah', 'Tingkat', 'Kecamatan'], array_column($jenis, 'judul'),
        ['Dokumen Terkumpul', 'Total Dokumen', 'Unggahan Terakhir', 'Kelengkapan']));
    foreach ($wilayah as $i => $w) {
        $status = array_map(function ($j) use ($dokumen, $w) {
            $d = $dokumen[$w['id_wilayah']][$j['id_jenis']] ?? null;
            return $d ? label_status($d['status'])[0] : 'Belum Dikirim';
        }, $jenis);
        $tulis(array_merge(
            [$i + 1, teks_wilayah($w['nama_wilayah'], $w['jenis']), ucfirst($w['jenis']),
             $w['jenis'] === 'kecamatan' ? $w['nama_wilayah'] : (string) $w['kec']],
            $status,
            [$w['jumlah'], $total, $w['terakhir'] ? date('d-m-Y H:i', strtotime($w['terakhir'])) : '-', $w['lengkap'] ? 'Lengkap' : 'Tidak Lengkap']
        ));
    }
    exit;
}

// Data untuk jendela "Lihat Dokumen"
$data = [];
foreach ($wilayah as $w) {
    $isi = [];
    foreach ($jenis as $j) {
        if ($d = $dokumen[$w['id_wilayah']][$j['id_jenis']] ?? null) {
            $isi[] = [
                'judul' => $j['judul'],
                'file'  => $d['nama_file'],
                'id'    => is_file(FOLDER_UPLOAD . basename($d['path_file'])) ? (int) $d['id_dokumen'] : 0,
            ];
        }
    }
    $nama = teks_wilayah($w['nama_wilayah'], $w['jenis']);
    if ($w['jenis'] !== 'kecamatan') {
        $nama .= ', ' . teks_kecamatan($w);
    }
    $data[$w['id_wilayah']] = ['nama' => $nama, 'dokumen' => $isi];
}

$jml = array_column(ambil($pdo, 'SELECT jenis, COUNT(*) AS n FROM wilayah GROUP BY jenis'), 'n', 'jenis');
$bulanPendek = fn(?string $t): string => $t ? preg_replace_callback('/ ([A-Za-z]+) /', fn($m) => ' ' . ($m[1] === 'Agustus' ? 'Agu' : substr($m[1], 0, 3)) . ' ', tanggal($t)) : '-';
$unduh = '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M8 11l4 4 4-4M5 20h14"/></svg>';

kepala_super($pdo, 'Arsip Periode ' . $p['tahun'], 'periode');
?>
        <a class="kembali" href="periode.php"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>Kembali ke Kelola Periode</a>
        <div class="kepala-halaman">
            <div>
                <p class="label">ARSIP PERIODE</p>
                <h1>Periode <?= e($p['tahun']) ?></h1>
                <p class="sub">Dokumen pengumpulan wilayah<?= $p['tgl_tutup'] ? ' yang ditutup pada ' . tanggal($p['tgl_tutup']) : '' ?>.</p>
            </div>
            <a class="rekap" href="arsip.php?id=<?= $id ?>&amp;rekap=1"><?= $unduh ?>Unduh Rekap</a>
        </div>

        <div class="statistik tiga">
            <div class="kartu">
                <span class="kotak-ikon oranye"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21c0-4 3-6 7-6s7 2 7 6M16 4a4 4 0 0 1 0 7M18 15c3 .5 4 3 4 6"/></svg></span>
                <h3>Jumlah Kecamatan</h3>
                <div><b><?= (int) ($jml['kecamatan'] ?? 0) ?></b><small><?= (int) ($jml['desa'] ?? 0) ?> desa &middot; <?= (int) ($jml['kelurahan'] ?? 0) ?> kelurahan</small></div>
            </div>
            <div class="kartu">
                <span class="kotak-ikon terima"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12.500l3 3 5-6"/></svg></span>
                <h3>Dokumen Terkumpul</h3>
                <p><b><?= $terkumpul ?></b> / <?= count($wilayah) * $total ?></p>
            </div>
            <div class="kartu">
                <span class="kotak-ikon tunggu"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/></svg></span>
                <h3>Wilayah Lengkap</h3>
                <p><b><?= $lengkap ?></b> / <?= count($wilayah) ?></p>
            </div>
        </div>

        <section class="panel">
            <div class="judul-panel">
                <div>
                    <h2>Arsip Dokumen Wilayah</h2>
                    <p>Pilih wilayah untuk melihat seluruh dokumen tahun <?= e($p['tahun']) ?>.</p>
                </div>
                <input type="search" id="cari" placeholder="Cari desa atau kecamatan..." aria-label="Cari wilayah">
            </div>
            <div class="gulir">
                <table>
                    <thead><tr><th>Nama Wilayah</th><th>Kelengkapan</th><th>Unggahan Terakhir</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($wilayah as $w): $nama = teks_wilayah($w['nama_wilayah'], $w['jenis']); ?>
                        <tr class="baris-wilayah" data-cari="<?= e(mb_strtolower($nama . ' ' . teks_kecamatan($w))) ?>">
                            <td><b><?= e($nama) ?></b><small><?= e(teks_kecamatan($w)) ?></small></td>
                            <td><div class="progres"><progress class="<?= $w['lengkap'] ? 'penuh' : '' ?>" max="<?= max(1, $total) ?>" value="<?= $w['jumlah'] ?>"></progress><?= $w['jumlah'] ?>/<?= $total ?></div></td>
                            <td><?= $bulanPendek($w['terakhir']) ?></td>
                            <td><span class="lencana <?= $w['lengkap'] ? 'terima' : 'tunggu' ?>"><?= $w['lengkap'] ? 'Lengkap' : 'Tidak Lengkap' ?></span></td>
                            <td class="kanan"><button type="button" class="lihat" data-wilayah="<?= (int) $w['id_wilayah'] ?>">Lihat Dokumen</button></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="tak-ada" <?= $wilayah ? 'hidden' : '' ?>><td colspan="5" class="kosong">Tidak ada wilayah yang sesuai.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <dialog id="modal-dokumen">
            <div class="kepala-modal"><h2></h2><button type="button" class="tutup-modal" aria-label="Tutup">&times;</button></div>
            <div class="isi-modal"></div>
        </dialog>
        <template id="contoh-dokumen">
            <div class="item-dokumen">
                <span class="kotak-ikon belum"><?= ikon('file') ?></span>
                <span class="rincian"><b></b><small></small></span>
                <a class="tombol"><?= $unduh ?>Unduh</a>
            </div>
        </template>
        <script type="application/json" id="data-arsip"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
        <script src="<?= aset('js/modal.js') ?>"></script>
        <script src="<?= aset('js/arsip.js') ?>"></script>
<?php
kaki_super();
