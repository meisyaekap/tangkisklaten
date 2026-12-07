<?php
require __DIR__ . '/../includes/layout_super.php';
wajib_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$d = ambil($pdo,
    'SELECT d.*, j.judul, p.tahun, w.nama_wilayah, w.jenis, k.nama_wilayah AS kec
     FROM dokumen_unggahan d
     JOIN jenis_dokumen j ON j.id_jenis = d.id_jenis
     JOIN periode p ON p.id_periode = d.id_periode ' . JOIN_WILAYAH . '
     WHERE d.id_dokumen = ? AND d.is_terbaru = 1 AND d.status <> ?', [$id, ST_DRAFT])[0] ?? null;
if (!$d) {
    header('Location: dokumen.php');
    exit;
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$catatan = '';

// Desa/kelurahan tampil beserta kecamatannya, kecamatan cukup namanya sendiri
$wilayah = teks_wilayah($d['nama_wilayah'], $d['jenis']);
$bawahan = in_array($d['jenis'], ['desa', 'kelurahan'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keputusan = (string) ($_POST['keputusan'] ?? '');
    $catatan = trim((string) ($_POST['catatan'] ?? ''));
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $error = 'Sesi tidak valid. Muat ulang halaman.';
    } elseif (!in_array($keputusan, ['terima', 'tolak'], true)) {
        $error = 'Pilih keputusan terlebih dahulu.';
    } elseif ($keputusan === 'tolak' && $catatan === '') {
        $error = 'Catatan revisi wajib diisi.';
    } else {
        $terima = $keputusan === 'terima';
        $s = $pdo->prepare('UPDATE dokumen_unggahan SET status = ?, skor = ?, catatan_revisi = ?, id_verifikator = ?, tgl_verifikasi = ?
                            WHERE id_dokumen = ? AND status = ? AND is_terbaru = 1');
        $s->execute([$terima ? ST_DITERIMA : ST_DITOLAK, $terima ? 1 : 0, $terima ? null : $catatan,
            $_SESSION['id_user'], date('Y-m-d H:i:s'), $id, ST_DIKIRIM]);
        if (!$s->rowCount()) {
            $_SESSION['hasil'] = ['gagal', 'Dokumen ini sudah diperiksa sebelumnya.'];
        } elseif ($terima) {
            $_SESSION['hasil'] = ['sukses', 'Dokumen berhasil disetujui dan status telah diperbarui.'];
        } else {
            $_SESSION['hasil'] = ['gagal', 'Permintaan revisi berhasil dikirim kepada ' . ($d['jenis'] ?: 'wilayah') . '.'];
        }
        header('Location: periksa.php?id=' . $id);
        exit;
    }
}
$hasil = $_SESSION['hasil'] ?? null;
unset($_SESSION['hasil']);

// Catatan yang ditampilkan: milik versi ini jika ditolak, atau penolakan terakhir pada versi sebelumnya
$penjelasan = null;
if ($d['status'] === ST_DITOLAK) {
    $penjelasan = $d['catatan_revisi'];
} elseif ($d['status'] === ST_DIKIRIM) {
    $penjelasan = ambil($pdo,
        'SELECT catatan_revisi FROM dokumen_unggahan
         WHERE id_user = ? AND id_periode = ? AND id_jenis = ? AND versi_ke < ? AND catatan_revisi IS NOT NULL
         ORDER BY versi_ke DESC LIMIT 1',
        [$d['id_user'], $d['id_periode'], $d['id_jenis'], $d['versi_ke']])[0]['catatan_revisi'] ?? null;
}

$ada = is_file(FOLDER_UPLOAD . basename($d['path_file']));
$pdf = strtolower(pathinfo($d['nama_file'], PATHINFO_EXTENSION)) === 'pdf';

$info = [];
if ($bawahan) {
    $info[] = [ucfirst($d['jenis']), $wilayah];
    $info[] = ['Kecamatan', teks_kecamatan($d)];
} else {
    $info[] = [$d['jenis'] === 'kecamatan' ? 'Kecamatan' : 'Wilayah', $wilayah];
}
$info[] = ['Tanggal Unggah', tanggal($d['tgl_unggah'], true)];

kepala_super($pdo, 'Detail Verifikasi', 'dokumen');
?>
        <a class="kembali" href="dokumen.php?periode=<?= (int) $d['id_periode'] ?>"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>Kembali ke Dokumen Masuk</a>
        <p class="label">DETAIL VERIFIKASI</p>
        <h1><?= e($d['judul']) ?></h1>
        <p class="sub"><?= e($wilayah . ($bawahan ? ', ' . teks_kecamatan($d) : '')) ?> &middot; Periode <?= e($d['tahun']) ?></p>

        <?php if ($hasil): ?><p class="spanduk <?= e($hasil[0]) ?>" role="status"><?= e($hasil[1]) ?></p><?php endif; ?>

        <div class="verifikasi">
            <section class="panel pratinjau">
                <div class="judul-panel">
                    <div>
                        <h2>Pratinjau Dokumen</h2>
                        <p><?= e($d['nama_file']) ?></p>
                    </div>
                    <?php if ($ada): ?>
                        <a class="unduh" href="unduh.php?id=<?= $id ?>"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M8 11l4 4 4-4M5 20h14"/></svg>Unduh</a>
                    <?php endif; ?>
                </div>
                <div class="latar">
                    <?php if ($ada && $pdf): ?>
                        <iframe src="unduh.php?id=<?= $id ?>&amp;lihat=1" title="Pratinjau dokumen"></iframe>
                        <a class="buka-pdf" href="unduh.php?id=<?= $id ?>&amp;lihat=1" target="_blank" rel="noopener">Buka pratinjau PDF</a>
                    <?php else: ?>
                        <div class="lembar">
                            <?= ikon('file') ?>
                            <p><?= $ada ? 'File Excel tidak dapat dipratinjau di browser. Unduh untuk memeriksa isinya.' : 'File tidak ditemukan di server.' ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <div class="samping">
                <section class="panel">
                    <h2>Informasi Pengunggah</h2>
                    <dl>
                        <?php foreach ($info as [$label, $isi]): ?>
                            <div><dt><?= e($label) ?></dt><dd><?= e($isi) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                </section>

                <?php if ($penjelasan): ?>
                    <section class="panel">
                        <h2>Penjelasan Revisi</h2>
                        <p class="penjelasan"><?= nl2br(e($penjelasan)) ?></p>
                    </section>
                <?php endif; ?>

                <?php if ($d['status'] === ST_DIKIRIM): $mintaRevisi = $error && ($_POST['keputusan'] ?? '') === 'tolak'; ?>
                    <section class="panel">
                        <h2>Keputusan Verifikasi</h2>
                        <?php if ($error): ?><p class="pesan gagal" role="alert"><?= e($error) ?></p><?php endif; ?>

                        <div id="pilihan" <?= $mintaRevisi ? 'hidden' : '' ?>>
                            <form method="post" onsubmit="return confirm('Setujui dokumen ini? Keputusan tidak bisa diubah.')">
                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                <button class="setujui" name="keputusan" value="terima"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.500l4.500 4.500L19 7"/></svg>Setujui Dokumen</button>
                            </form>
                            <button type="button" class="minta"><?= ikon('info') ?>Minta Revisi</button>
                        </div>

                        <form id="form-revisi" method="post" <?= $mintaRevisi ? '' : 'hidden' ?>>
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                            <label for="catatan">Catatan revisi <span>*</span></label>
                            <textarea id="catatan" name="catatan" rows="5" required placeholder="Jelaskan bagian yang perlu diperbaiki..."><?= e($catatan) ?></textarea>
                            <div class="dua">
                                <button type="button" class="batal">Batal</button>
                                <button class="kirim-revisi" name="keputusan" value="tolak" disabled>Kirim Revisi</button>
                            </div>
                        </form>
                    </section>
                    <script src="<?= aset('js/verifikasi.js') ?>"></script>
                <?php endif; ?>
            </div>
        </div>
<?php
kaki_super();
