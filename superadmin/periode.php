<?php
require __DIR__ . '/../includes/layout_super.php';
wajib_role('admin');

const PERIODE_TUTUP = 'tutup';

$hariIni = date('Y-m-d');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function tanggal_sah(string $t): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

// Periode lain (berstatus buka) yang jadwalnya bertabrakan, agar hanya ada satu periode aktif
function bentrok(PDO $pdo, string $mulai, string $akhir, int $kecuali = 0): ?array
{
    return ambil($pdo,
        'SELECT * FROM periode WHERE status = ? AND id_periode <> ? AND tgl_buka <= ?
         AND (tgl_tutup IS NULL OR tgl_tutup >= ?) ORDER BY tahun LIMIT 1',
        [PERIODE_BUKA, $kecuali, $akhir, $mulai])[0] ?? null;
}

function kembali(string $jenis, string $pesan): never
{
    $_SESSION['pesan'] = [$jenis, $pesan];
    header('Location: periode.php');
    exit;
}

$error = '';
$isian = ['tahun' => '', 'tgl_buka' => '', 'tgl_tutup' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kirim = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    if (!hash_equals($_SESSION['csrf'], $kirim('csrf'))) {
        kembali('gagal', 'Sesi tidak valid. Silakan ulangi.');
    }
    $aksi = $kirim('aksi');

    if ($aksi === 'buat') {
        foreach ($isian as $k => $v) {
            $isian[$k] = $kirim($k);
        }
        ['tahun' => $tahun, 'tgl_buka' => $mulai, 'tgl_tutup' => $akhir] = $isian;
        if (!preg_match('/^20\d{2}$/', $tahun)) {
            $error = 'Tahun periode harus 4 angka, contoh 2028.';
        } elseif (!tanggal_sah($mulai) || !tanggal_sah($akhir)) {
            $error = 'Tanggal buka dan tanggal tutup wajib diisi.';
        } elseif ($akhir < $mulai) {
            $error = 'Tanggal tutup tidak boleh sebelum tanggal buka.';
        } elseif ($akhir < $hariIni) {
            $error = 'Tanggal tutup sudah lewat.';
        } elseif (ambil($pdo, 'SELECT id_periode FROM periode WHERE tahun = ?', [$tahun])) {
            $error = "Periode $tahun sudah ada.";
        } elseif ($lain = bentrok($pdo, $mulai, $akhir)) {
            $error = 'Jadwal bertabrakan dengan Periode ' . $lain['tahun'] . '. Tutup periode itu dulu atau ubah tanggal.';
        } else {
            ambil($pdo, 'INSERT INTO periode (tahun, status, tgl_buka, tgl_tutup) VALUES (?, ?, ?, ?)',
                [$tahun, PERIODE_BUKA, $mulai, $akhir]);
            kembali('sukses', $mulai > $hariIni
                ? "Periode $tahun dijadwalkan dan otomatis dibuka pada " . tanggal($mulai) . '.'
                : "Periode $tahun berhasil dibuat dan sudah dibuka.");
        }
    } else {
        $p = cari_periode($pdo, (int) $kirim('id_periode'));
        if (!$p) {
            kembali('gagal', 'Periode tidak ditemukan.');
        }
        $id = (int) $p['id_periode'];

        if ($aksi === 'tutup' && $p['status'] === PERIODE_BUKA) {
            // Periode yang sudah berjalan: tanggal tutup menjadi hari ini
            $akhir = $p['tgl_buka'] <= $hariIni ? $hariIni : $p['tgl_tutup'];
            ambil($pdo, 'UPDATE periode SET status = ?, tgl_tutup = ? WHERE id_periode = ?', [PERIODE_TUTUP, $akhir, $id]);
            kembali('sukses', 'Periode ' . $p['tahun'] . ' sudah ditutup.');
        }
        if ($aksi === 'buka') {
            $akhir = $kirim('tgl_tutup');
            if (!tanggal_sah($akhir) || $akhir < $hariIni) {
                kembali('gagal', 'Tanggal tutup harus hari ini atau sesudahnya.');
            }
            if ($lain = bentrok($pdo, $hariIni, $akhir, $id)) {
                kembali('gagal', 'Tidak bisa dibuka: jadwalnya bertabrakan dengan Periode ' . $lain['tahun'] . '. Tutup periode itu dulu.');
            }
            ambil($pdo, 'UPDATE periode SET status = ?, tgl_buka = ?, tgl_tutup = ? WHERE id_periode = ?',
                [PERIODE_BUKA, min($p['tgl_buka'], $hariIni), $akhir, $id]);
            kembali('sukses', 'Periode ' . $p['tahun'] . ' sudah dibuka sampai ' . tanggal($akhir) . '.');
        }
        kembali('gagal', 'Aksi tidak dapat dilakukan.');
    }
}

$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);

$daftar = ambil($pdo, 'SELECT * FROM periode ORDER BY tahun DESC');
foreach ($daftar as &$p) {
    $p['keadaan'] = periode_aktif($p) ? 'aktif'
        : ($p['tgl_buka'] > $hariIni ? ($p['status'] === PERIODE_BUKA ? 'terjadwal' : 'belum') : 'arsip');
}
unset($p);
// aktif di depan, lalu yang akan datang, lalu arsip (terbaru dulu)
$urutan = ['aktif' => 0, 'terjadwal' => 1, 'belum' => 1, 'arsip' => 2];
usort($daftar, fn($a, $b) => [$urutan[$a['keadaan']], $b['tahun']] <=> [$urutan[$b['keadaan']], $a['tahun']]);

if ($isian['tahun'] === '') {
    $isian['tahun'] = (string) max((int) date('Y'), $daftar ? max(array_column($daftar, 'tahun')) + 1 : 0);
}
$lencana = ['aktif' => 'PERIODE AKTIF', 'terjadwal' => 'TERJADWAL', 'belum' => 'BELUM DIBUKA', 'arsip' => 'ARSIP'];
$kalender = '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v14H4zM4 10h16M8 3v5M16 3v5"/></svg>';

kepala_super($pdo, 'Kelola Periode', 'periode');
?>
        <div class="kepala-halaman">
            <div>
                <p class="label">PENGATURAN</p>
                <h1>Kelola Periode</h1>
                <p class="sub">Atur jadwal pembukaan dan penutupan pengumpulan dokumen.</p>
            </div>
            <button type="button" class="utama" data-modal="modal-buat">
                <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Buat Periode Baru
            </button>
        </div>
        <?php if ($pesan): ?><p class="pesan <?= e($pesan[0]) ?>" role="alert"><?= e($pesan[1]) ?></p><?php endif; ?>

        <div class="daftar-periode">
            <?php foreach ($daftar as $p): $k = $p['keadaan']; ?>
                <article class="periode-kartu <?= $k ?>">
                    <div class="atas-kartu">
                        <span class="kotak-ikon <?= $k === 'arsip' ? 'belum' : 'oranye' ?>"><?= $kalender ?></span>
                        <span class="lencana <?= $k === 'arsip' ? 'belum' : 'oranye' ?>"><?= $lencana[$k] ?></span>
                    </div>
                    <h2>Periode <?= e($p['tahun']) ?></h2>
                    <div class="jadwal">
                        <div><small>Tanggal Buka</small><b><?= tanggal($p['tgl_buka']) ?></b></div>
                        <div><small><?= $k === 'arsip' ? 'Ditutup' : 'Tanggal Tutup' ?></small><b><?= tanggal($p['tgl_tutup']) ?></b></div>
                    </div>
                    <div class="tindakan">
                        <?php if ($k === 'arsip'): ?>
                            <a class="lihat-arsip" href="arsip.php?id=<?= (int) $p['id_periode'] ?>">Lihat Arsip</a>
                        <?php endif; ?>
                        <?php if ($k === 'aktif' || $k === 'terjadwal'): ?>
                            <button type="button" class="tutup-periode" data-modal="modal-tutup" data-id="<?= (int) $p['id_periode'] ?>" data-tahun="<?= e($p['tahun']) ?>"><?= $k === 'aktif' ? 'Tutup Periode' : 'Batalkan Jadwal' ?></button>
                        <?php endif; ?>
                        <?php if ($k !== 'aktif'): ?>
                            <button type="button" class="buka-periode" data-modal="modal-buka" data-id="<?= (int) $p['id_periode'] ?>" data-tahun="<?= e($p['tahun']) ?>"
                                data-tutup="<?= e($p['tgl_tutup'] > $hariIni ? $p['tgl_tutup'] : ($p['tahun'] . '-12-31' >= $hariIni && $p['tahun'] . '-12-31' > $p['tgl_buka'] ? $p['tahun'] . '-12-31' : '')) ?>"><?= $k === 'arsip' ? 'Buka Kembali' : 'Buka Sekarang' ?></button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><p class="sub">Belum ada periode.</p><?php endif; ?>
        </div>

        <dialog id="modal-buat" <?= $error ? 'data-langsung' : '' ?>>
            <div class="kepala-modal"><h2>Buat Periode Baru</h2><button type="button" class="tutup-modal" aria-label="Tutup">&times;</button></div>
            <form method="post" class="isi-modal">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <?php if ($error): ?><p class="pesan gagal" role="alert"><?= e($error) ?></p><?php endif; ?>
                <label>Tahun Periode<input type="number" name="tahun" min="2000" max="2099" value="<?= e($isian['tahun']) ?>" required></label>
                <div class="dua">
                    <label>Tanggal Buka<input type="date" name="tgl_buka" value="<?= e($isian['tgl_buka']) ?>" required></label>
                    <label>Tanggal Tutup<input type="date" name="tgl_tutup" min="<?= $hariIni ?>" value="<?= e($isian['tgl_tutup']) ?>" required></label>
                </div>
                <button class="utama" name="aksi" value="buat">Simpan Periode</button>
            </form>
        </dialog>

        <dialog id="modal-tutup">
            <div class="kepala-modal"><h2>Tutup Periode <span class="tahun-modal"></span>?</h2><button type="button" class="tutup-modal" aria-label="Tutup">&times;</button></div>
            <form method="post" class="isi-modal">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="id_periode">
                <p class="peringatan">Setelah ditutup, desa, kelurahan, dan kecamatan tidak dapat lagi mengunggah dokumen dan periode akan dipindahkan ke arsip.</p>
                <div class="dua">
                    <button type="button" class="tutup-modal">Batal</button>
                    <button class="bahaya" name="aksi" value="tutup">Ya, Tutup Periode</button>
                </div>
            </form>
        </dialog>

        <dialog id="modal-buka">
            <div class="kepala-modal"><h2>Buka Periode <span class="tahun-modal"></span></h2><button type="button" class="tutup-modal" aria-label="Tutup">&times;</button></div>
            <form method="post" class="isi-modal">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="id_periode">
                <p class="keterangan">Periode dibuka mulai sekarang sehingga wilayah dapat mengunggah dokumen sampai tanggal tutup. Tanggal tutup di bawah sudah terisi usulan akhir tahun periode; ubah sesuai kebutuhan.</p>
                <label>Tanggal Tutup<input type="date" name="tgl_tutup" min="<?= $hariIni ?>" required></label>
                <div class="dua">
                    <button type="button" class="tutup-modal">Batal</button>
                    <button class="utama" name="aksi" value="buka">Buka Periode</button>
                </div>
            </form>
        </dialog>
        <script src="<?= aset('js/modal.js') ?>"></script>
<?php
kaki_super();
