<?php
require __DIR__ . '/../includes/layout_super.php';
wajib_role('admin');

const MAKS_TEMPLATE = 5 * 1024 * 1024; // 5 MB
const FOLDER_TEMPLATE = FOLDER_UPLOAD . 'template/';
// ekstensi => isi awal file, untuk memastikan file sesuai ekstensinya
const TIPE_TEMPLATE = [
    'pdf'  => '%PDF',
    'docx' => "PK\x03\x04",
    'xlsx' => "PK\x03\x04",
    'doc'  => "\xD0\xCF\x11\xE0",
    'xls'  => "\xD0\xCF\x11\xE0",
];

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$isian = ['id_jenis' => 0, 'judul' => '', 'penjelasan' => '', 'file' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Jika file melebihi post_max_size, PHP mengosongkan $_POST
    if (!$_POST) {
        $_SESSION['pesan'] = ['gagal', 'File terlalu besar. Ukuran template maksimal 5 MB.'];
        header('Location: jenis.php');
        exit;
    }
    $kirim = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';

    if ($kirim('aksi') === 'hapus') {
        $id = (int) $kirim('id_jenis');
        $j = ambil($pdo, 'SELECT * FROM jenis_dokumen WHERE id_jenis = ?', [$id])[0] ?? null;
        if (!hash_equals($_SESSION['csrf'], $kirim('csrf'))) {
            $_SESSION['pesan'] = ['gagal', 'Sesi tidak valid. Silakan ulangi.'];
        } elseif (!$j) {
            $_SESSION['pesan'] = ['gagal', 'Jenis dokumen tidak ditemukan.'];
        } elseif (ambil($pdo, 'SELECT COUNT(*) AS n FROM dokumen_unggahan WHERE id_jenis = ?', [$id])[0]['n'] > 0) {
            // dokumen yang sudah diunggah wilayah tidak boleh ikut hilang
            $_SESSION['pesan'] = ['gagal', 'Tidak bisa dihapus: sudah ada dokumen yang diunggah untuk "' . $j['judul'] . '".'];
        } else {
            try {
                ambil($pdo, 'DELETE FROM jenis_dokumen WHERE id_jenis = ?', [$id]);
                if (!empty($j['file_template']) && is_file(FOLDER_TEMPLATE . basename($j['file_template']))) {
                    unlink(FOLDER_TEMPLATE . basename($j['file_template']));
                }
                $_SESSION['pesan'] = ['sukses', 'Jenis dokumen "' . $j['judul'] . '" berhasil dihapus.'];
            } catch (PDOException $ex) {
                error_log($ex->getMessage());
                $_SESSION['pesan'] = ['gagal', 'Gagal menghapus. Silakan coba lagi.'];
            }
        }
        header('Location: jenis.php');
        exit;
    }

    $id = (int) $kirim('id_jenis');
    $lama = $id ? (ambil($pdo, 'SELECT * FROM jenis_dokumen WHERE id_jenis = ?', [$id])[0] ?? null) : null;
    $isian = ['id_jenis' => $id, 'judul' => $kirim('judul'), 'penjelasan' => $kirim('penjelasan'),
              'file' => nama_template($lama['file_template'] ?? '')];

    $f = $_FILES['template'] ?? null;
    $adaFile = $f && is_int($f['error']) && $f['error'] !== UPLOAD_ERR_NO_FILE;
    $ext = '';

    if (!hash_equals($_SESSION['csrf'], $kirim('csrf'))) {
        $error = 'Sesi tidak valid. Muat ulang halaman.';
    } elseif ($id && !$lama) {
        $error = 'Jenis dokumen tidak ditemukan.';
    } elseif ($isian['judul'] === '') {
        $error = 'Judul dokumen wajib diisi.';
    } elseif (mb_strlen($isian['judul']) > 150) {
        $error = 'Judul dokumen maksimal 150 karakter.';
    } elseif ($isian['penjelasan'] === '') {
        $error = 'Penjelasan wajib diisi.';
    } elseif (mb_strlen($isian['penjelasan']) > 1000) {
        $error = 'Penjelasan maksimal 1000 karakter.';
    } elseif (ambil($pdo, 'SELECT id_jenis FROM jenis_dokumen WHERE judul = ? AND id_jenis <> ?', [$isian['judul'], $id])) {
        $error = 'Judul dokumen tersebut sudah ada.';
    } elseif ($adaFile) {
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAKS_TEMPLATE) {
            $error = 'Upload template gagal. Ukuran maksimal 5 MB.';
        } elseif (!isset(TIPE_TEMPLATE[$ext]) || file_get_contents($f['tmp_name'], false, null, 0, 4) !== TIPE_TEMPLATE[$ext]) {
            $error = 'Template harus berupa file PDF, DOC, DOCX, XLS, atau XLSX yang valid.';
        }
    }

    $baru = null;
    if (!$error && $adaFile) {
        $dasar = preg_replace('/[^A-Za-z0-9 ._()\-]+/', '_', pathinfo($f['name'], PATHINFO_FILENAME));
        $baru = bin2hex(random_bytes(4)) . '__' . (substr($dasar, 0, 100) ?: 'Template') . '.' . $ext;
        if ((!is_dir(FOLDER_TEMPLATE) && !mkdir(FOLDER_TEMPLATE, 0775, true)) || !move_uploaded_file($f['tmp_name'], FOLDER_TEMPLATE . $baru)) {
            $error = 'File tidak dapat disimpan. Periksa folder uploads/template.';
            $baru = null;
        }
    }

    if (!$error) {
        try {
            if ($lama) {
                ambil($pdo, 'UPDATE jenis_dokumen SET judul = ?, penjelasan = ?, file_template = ? WHERE id_jenis = ?',
                    [$isian['judul'], $isian['penjelasan'], $baru ?? $lama['file_template'], $id]);
            } else {
                $urutan = (int) ambil($pdo, 'SELECT COALESCE(MAX(urutan), 0) + 1 AS n FROM jenis_dokumen')[0]['n'];
                ambil($pdo, 'INSERT INTO jenis_dokumen (urutan, judul, penjelasan, file_template) VALUES (?, ?, ?, ?)',
                    [$urutan, $isian['judul'], $isian['penjelasan'], $baru]);
            }
            // template lama dihapus setelah yang baru tercatat
            if ($baru && !empty($lama['file_template']) && is_file(FOLDER_TEMPLATE . basename($lama['file_template']))) {
                unlink(FOLDER_TEMPLATE . basename($lama['file_template']));
            }
            $_SESSION['pesan'] = ['sukses', $lama ? 'Jenis dokumen berhasil diubah.' : 'Jenis dokumen berhasil ditambahkan.'];
            header('Location: jenis.php');
            exit;
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            if ($baru) {
                unlink(FOLDER_TEMPLATE . $baru);
            }
            $error = 'Gagal menyimpan ke database. Silakan coba lagi.';
        }
    }
}

$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);
$daftar = ambil($pdo, 'SELECT * FROM jenis_dokumen ORDER BY urutan');
// jumlah unggahan tiap jenis, untuk menentukan boleh tidaknya dihapus
$terpakai = array_column(ambil($pdo, 'SELECT id_jenis, COUNT(*) AS n FROM dokumen_unggahan GROUP BY id_jenis'), 'n', 'id_jenis');

kepala_super($pdo, 'Kelola Jenis Dokumen', 'jenis');
?>
        <div class="kepala-halaman">
            <div>
                <p class="label">PENGATURAN</p>
                <h1>Kelola Jenis Dokumen</h1>
                <p class="sub">Kelola dokumen wajib beserta template yang digunakan desa, kelurahan, dan kecamatan.</p>
            </div>
            <button type="button" class="utama buka-jenis">
                <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah Jenis
            </button>
        </div>
        <?php if ($pesan): ?><p class="pesan <?= e($pesan[0]) ?>" role="alert"><?= e($pesan[1]) ?></p><?php endif; ?>

        <div class="daftar-jenis">
            <?php foreach ($daftar as $i => $j): $file = nama_template($j['file_template']); ?>
                <article class="jenis-kartu">
                    <span class="nomor"><?= sprintf('%02d', $i + 1) ?></span>
                    <div class="rincian">
                        <h2><?= e($j['judul']) ?></h2>
                        <p><?= $j['penjelasan'] ? nl2br(e($j['penjelasan'])) : '<i>Belum ada penjelasan.</i>' ?></p>
                        <?php if ($file === ''): ?>
                            <span class="template kosong-template"><?= ikon('file') ?>Belum ada template</span>
                        <?php elseif (is_file(FOLDER_TEMPLATE . basename($j['file_template']))): ?>
                            <a class="template" href="unduh.php?template=<?= (int) $j['id_jenis'] ?>"><?= ikon('file') ?><?= e($file) ?></a>
                        <?php else: ?>
                            <span class="template kosong-template"><?= ikon('file') ?><?= e($file) ?> (file tidak ditemukan, unggah ulang)</span>
                        <?php endif; ?>
                    </div>
                    <div class="aksi-jenis">
                        <button type="button" class="ubah buka-jenis" data-id="<?= (int) $j['id_jenis'] ?>" data-judul="<?= e($j['judul']) ?>"
                        data-penjelasan="<?= e($j['penjelasan']) ?>" data-file="<?= e($file) ?>">Ubah</button>
                        <button type="button" class="hapus buka-hapus" data-id="<?= (int) $j['id_jenis'] ?>" data-judul="<?= e($j['judul']) ?>"
                            data-terpakai="<?= (int) ($terpakai[$j['id_jenis']] ?? 0) ?>">Hapus</button>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$daftar): ?><p class="sub">Belum ada jenis dokumen.</p><?php endif; ?>
        </div>

        <dialog id="modal-jenis" <?= $error ? 'data-langsung' : '' ?>>
            <div class="kepala-modal">
                <h2><?= $isian['id_jenis'] ? 'Ubah' : 'Tambah' ?> Jenis Dokumen</h2>
                <button type="button" class="tutup-modal" aria-label="Tutup">&times;</button>
            </div>
            <form method="post" enctype="multipart/form-data" class="isi-modal" data-maks="<?= MAKS_TEMPLATE ?>">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="id_jenis" value="<?= (int) $isian['id_jenis'] ?>">
                <?php if ($error): ?><p class="pesan gagal" role="alert"><?= e($error) ?></p><?php endif; ?>
                <label>Judul Dokumen<input type="text" name="judul" maxlength="150" placeholder="Masukkan judul" value="<?= e($isian['judul']) ?>" required></label>
                <label>Penjelasan<textarea name="penjelasan" rows="3" maxlength="1000" placeholder="Masukkan penjelasan dokumen" required><?= e($isian['penjelasan']) ?></textarea></label>
                <div>
                    <span class="judul-isian">File Template</span>
                    <label class="area-template">
                        <input type="file" name="template" accept=".pdf,.doc,.docx,.xls,.xlsx">
                        <span class="ajakan"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V4M8 8l4-4 4 4M5 20h14"/></svg><b>Klik untuk unggah template</b></span>
                        <small data-lama="<?= e($isian['file']) ?>"></small>
                    </label>
                    <p class="bantuan">PDF, Word, atau Excel, maksimal 5 MB.</p>
                </div>
                <button class="utama">Simpan Jenis Dokumen</button>
            </form>
        </dialog>
        <dialog id="modal-hapus">
            <div class="kepala-modal"><h2>Hapus Jenis Dokumen?</h2><button type="button" class="tutup-modal" aria-label="Tutup">&times;</button></div>
            <form method="post" class="isi-modal">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="id_jenis">
                <p class="peringatan"></p>
                <div class="dua">
                    <button type="button" class="tutup-modal">Batal</button>
                    <button class="bahaya" name="aksi" value="hapus">Ya, Hapus</button>
                </div>
            </form>
        </dialog>
        <script src="<?= aset('js/modal.js') ?>"></script>
        <script src="<?= aset('js/jenis.js') ?>"></script>
<?php
kaki_super();
