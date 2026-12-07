<?php
require __DIR__ . '/../includes/dokumen.php';
require __DIR__ . '/../includes/layout.php';
wajib_role('operator');

$idUser  = (int) $_SESSION['id_user'];
$periode = cari_periode($pdo, (int) ($_GET['id'] ?? 0));
if (!$periode || substr($periode['tgl_buka'], 0, 10) > date('Y-m-d')) {
    header('Location: dashboard.php');
    exit;
}
$idPeriode = (int) $periode['id_periode'];
$aktif     = periode_aktif($periode);

$jenis = ambil($pdo, 'SELECT * FROM jenis_dokumen ORDER BY urutan');
$dokumen = [];
foreach (ambil($pdo, 'SELECT * FROM dokumen_unggahan WHERE id_user = ? AND id_periode = ? AND is_terbaru = 1 ORDER BY versi_ke', [$idUser, $idPeriode]) as $d) {
    $dokumen[$d['id_jenis']] = $d; // yang terbaru menimpa yang lama
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);
$buka = (int) ($_GET['buka'] ?? 0);

kepala($pdo, 'Periode ' . $periode['tahun']);
?>
    <a class="kembali" href="dashboard.php">&larr;&ensp;Kembali Ke Pilih Periode</a>
    <div class="judul-halaman">
        <div>
            <p class="tahun">PERIODE TAHUN <?= e($periode['tahun']) ?></p>
            <h1>PENGUMPULAN DOKUMEN</h1>
            <p class="sub"><?= $aktif ? 'Silakan Unggah Dan Lengkapi Seluruh Dokumen Yang Diperlukan' : 'Arsip dokumen. Periode ini sudah ditutup.' ?></p>
        </div>
        <div class="progress">PROGRESS PENGUMPULAN<b><?= jumlah_terkirim($pdo, $idUser, $idPeriode) ?>/<?= count($jenis) ?></b></div>
    </div>

    <?php if ($pesan): ?>
        <p class="pesan <?= e($pesan[0]) ?>" role="alert"><?= e($pesan[1]) ?></p>
    <?php endif; ?>

    <?php foreach ($jenis as $i => $j):
        $d = $dokumen[$j['id_jenis']] ?? null;
        $status = $d['status'] ?? null;
        [$teks, $warna] = label_status($status);
        $terkirim = $d && $status !== ST_DRAFT;
        $bisaUbah = $aktif && (!$terkirim || $status === ST_DITOLAK);
        $kepalaItem = '<span class="nomor">' . sprintf('%02d', $i + 1) . '</span>'
            . '<span class="nama"><b>' . e($j['judul']) . '</b><span>' . e($j['penjelasan']) . '</span></span>'
            . '<span class="status ' . $warna . '">&#9679;&ensp;' . $teks . '</span>';
    ?>
        <?php if (!$aktif && !$terkirim): ?>
            <div class="item arsip polos"><?= $kepalaItem ?></div>
        <?php elseif (!$aktif):
            // Arsip: dokumen bisa dibuka (dropdown) untuk dilihat dulu sebelum diunduh
            $path   = FOLDER_UPLOAD . basename($d['path_file']);
            $ada    = is_file($path);
            $pdf    = strtolower(pathinfo($d['nama_file'], PATHINFO_EXTENSION)) === 'pdf';
            $lihat  = 'unduh.php?id=' . (int) $d['id_dokumen'] . '&lihat=1';
        ?>
            <details class="item arsip" name="dokumen" id="jenis-<?= (int) $j['id_jenis'] ?>" <?= $buka === (int) $j['id_jenis'] ? 'open' : '' ?>>
                <summary><?= $kepalaItem ?><span class="panah" aria-hidden="true"></span></summary>
                <div class="isi">
                    <?php if (!empty($j['penjelasan'])): ?><p><?= nl2br(e($j['penjelasan'])) ?></p><?php endif; ?>

                    <?php if ($status === ST_DIKIRIM): ?>
                        <p class="kabar tunggu"><?= ikon('jam') ?> Dokumen masih menunggu verifikasi saat periode ditutup.</p>
                    <?php elseif ($status === ST_DITERIMA): ?>
                        <p class="kabar terima"><?= ikon('valid') ?> Dokumen telah diperiksa dan dinyatakan valid.</p>
                    <?php else: ?>
                        <div class="catatan">
                            <b>CATATAN REVISI ADMIN</b>
                            <p><?= nl2br(e($d['catatan_revisi'] ?: 'Tidak ada catatan.')) ?></p>
                            <small>Periode sudah ditutup sehingga dokumen tidak dapat diunggah ulang.</small>
                        </div>
                    <?php endif; ?>

                    <div class="kartu-file">
                        <span class="jenis-file <?= $pdf ? 'pdf' : 'excel' ?>"><?= ikon('file') ?></span>
                        <span class="rincian">
                            <b><?= e($d['nama_file']) ?></b>
                            <small><?= $pdf ? 'Dokumen PDF' : 'Microsoft Excel' ?><?= $ada ? ' &middot; ' . ukuran(filesize($path)) : '' ?> &middot; Diunggah <?= e(tanggal($d['tgl_unggah'], true)) ?></small>
                        </span>
                        <?php if ($ada): ?>
                            <span class="aksi-file">
                                <?php if ($pdf): ?><a class="tombol-unduh" href="<?= e($lihat) ?>" target="_blank" rel="noopener"><?= ikon('mata') ?> Buka</a><?php endif; ?>
                                <a class="tombol-unduh" href="unduh.php?id=<?= (int) $d['id_dokumen'] ?>"><?= ikon('turun') ?> Unduh</a>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($ada && $pdf): ?>
                        <div class="pratinjau-arsip">
                            <iframe data-src="<?= e($lihat) ?>" title="Pratinjau <?= e($j['judul']) ?>"></iframe>
                            <a class="buka-pdf" href="<?= e($lihat) ?>" target="_blank" rel="noopener">Buka pratinjau PDF</a>
                        </div>
                    <?php elseif ($ada): ?>
                        <p class="tanpa-pratinjau"><?= ikon('info') ?> File Excel tidak dapat dipratinjau di browser. Unduh untuk membuka isinya.</p>
                    <?php else: ?>
                        <p class="tanpa-pratinjau galat"><?= ikon('info') ?> File tidak ditemukan di server.</p>
                    <?php endif; ?>
                </div>
            </details>
        <?php else: ?>
            <details class="item" name="dokumen" id="jenis-<?= (int) $j['id_jenis'] ?>" <?= $buka === (int) $j['id_jenis'] ? 'open' : '' ?>>
                <summary><?= $kepalaItem ?><span class="panah" aria-hidden="true"></span></summary>
                <div class="isi">
                    <?php if (!empty($j['penjelasan'])): ?><p><?= nl2br(e($j['penjelasan'])) ?></p><?php endif; ?>
                    <div class="syarat">
                        <span><?= ikon('file') ?> PDF / XLS / XLSX</span>
                        <span><?= ikon('info') ?> Maksimal <?= ukuran(MAKS_UKURAN) ?></span>
                    </div>

                    <?php if (!empty($j['file_template'])): ?>
                        <div class="contoh">
                            <?= ikon('file') ?>
                            <span class="rincian"><small>Contoh dokumen</small><b><?= e(nama_template($j['file_template'])) ?></b></span>
                            <a class="tombol-unduh" href="unduh.php?template=<?= (int) $j['id_jenis'] ?>"><?= ikon('turun') ?> Unduh Contoh</a>
                        </div>
                    <?php endif; ?>

                    <?php if ($terkirim): ?>
                        <div class="hasil">
                            <?php if ($status === ST_DIKIRIM): ?>
                                <p class="kabar tunggu"><?= ikon('jam') ?> Dokumen berhasil dikirim dan sedang menunggu verifikasi.</p>
                            <?php elseif ($status === ST_DITERIMA): ?>
                                <p class="kabar terima"><?= ikon('valid') ?> Dokumen telah diperiksa dan dinyatakan valid.</p>
                            <?php else: ?>
                                <div class="catatan">
                                    <b>CATATAN REVISI ADMIN</b>
                                    <p><?= nl2br(e($d['catatan_revisi'] ?: 'Tidak ada catatan.')) ?></p>
                                    <button type="button" class="ulang"><?= ikon('ulang') ?> Unggah Ulang Dokumen</button>
                                </div>
                            <?php endif; ?>

                            <?php
                            $path = FOLDER_UPLOAD . basename($d['path_file']);
                            $pdf  = strtolower(pathinfo($d['nama_file'], PATHINFO_EXTENSION)) === 'pdf';
                            ?>
                            <div class="kartu-file">
                                <span class="jenis-file <?= $pdf ? 'pdf' : 'excel' ?>"><?= ikon('file') ?></span>
                                <span class="rincian">
                                    <b><?= e($d['nama_file']) ?></b>
                                    <small><?= $pdf ? 'Dokumen PDF' : 'Microsoft Excel' ?><?= is_file($path) ? ' &middot; ' . ukuran(filesize($path)) : '' ?></small>
                                </span>
                                <a class="tombol-unduh" href="unduh.php?id=<?= (int) $d['id_dokumen'] ?>"><?= ikon('turun') ?> Unduh</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($bisaUbah): $revisi = $status === ST_DITOLAK; ?>
                        <form class="unggah" method="post" action="aksi.php" enctype="multipart/form-data" data-maks="<?= MAKS_UKURAN ?>"<?= $revisi ? ' data-revisi="1"' : '' ?> <?= $revisi ? 'hidden' : '' ?>>
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                            <input type="hidden" name="id_periode" value="<?= $idPeriode ?>">
                            <input type="hidden" name="id_jenis" value="<?= (int) $j['id_jenis'] ?>">
                            <input type="file" name="berkas" accept=".pdf,.xls,.xlsx" hidden>

                            <div class="area-seret">
                                <span class="bulat"><?= ikon('naik') ?></span>
                                <b>Tarik dan letakkan dokumen di sini</b>
                                <small>atau pilih dokumen dari perangkat Anda</small>
                                <button type="button" class="pilih"><?= ikon('naik') ?> Pilih File</button>
                            </div>

                            <div class="siap" hidden>
                                <div class="baris-siap">
                                    <span class="jenis-file"><?= ikon('file') ?></span>
                                    <span class="rincian"><b class="nama-file"></b><small class="info-file"></small></span>
                                    <button type="button" class="batal" aria-label="Hapus file">&times;</button>
                                </div>
                                <div class="kotak-siap">
                                    <?= ikon('file') ?>
                                    <b class="judul-siap"></b>
                                    <small class="rinci-siap"></small>
                                    <a class="pratinjau" target="_blank" rel="noopener">Pratinjau PDF</a>
                                </div>
                            </div>

                            <p class="salah" role="alert" hidden></p>
                            <?php if ($revisi): ?>
                                <p class="peringatan">**File revisi akan disimpan sebagai versi terbaru dan file sebelumnya akan otomatis terhapus</p>
                            <?php endif; ?>
                            <button class="kirim" disabled><?= ikon('kirim') ?> <?= $revisi ? 'Kirim Ulang Dokumen' : 'Kirim Dokumen' ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </details>
        <?php endif; ?>
    <?php endforeach; ?>
    <dialog id="modal-kirim" class="modal" aria-labelledby="judul-kirim">
        <div class="modal-kepala"><h2 id="judul-kirim">Kirim dokumen ini?</h2><button type="button" class="modal-x" data-tutup aria-label="Tutup">&times;</button></div>
        <div class="modal-isi">
            <div class="modal-ringkas"><b data-isi="jenis"></b><span data-isi="file"></span></div>
            <div class="modal-warning" role="alert">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 20h20zM12 10v4M12 17h.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <div><strong>Perhatian</strong>
                    <ul>
                        <li>Dokumen yang sudah dikirim <b>tidak dapat diubah atau dihapus</b>.</li>
                        <li>Pastikan file benar dan dapat dibaca sebelum dikirim.</li>
                        <li data-isi="revisi" hidden>File sebelumnya akan diganti dan otomatis terhapus.</li>
                    </ul>
                </div>
            </div>
            <div class="modal-aksi"><button type="button" class="m-batal" data-tutup autofocus>Periksa Lagi</button><button type="button" class="m-ya" data-ya>Ya, Kirim Dokumen</button></div>
        </div>
    </dialog>
    <script src="<?= aset('js/unggah.js') ?>"></script>
    <?php if (!$aktif): ?><script src="<?= aset('js/arsip-admin.js') ?>"></script><?php endif; ?>
<?php
kaki();
