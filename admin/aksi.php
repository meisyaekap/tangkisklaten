<?php
require __DIR__ . '/../includes/dokumen.php';
wajib_role('operator');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

function selesai(string $jenisPesan, string $isi, int $idPeriode = 0, int $idJenis = 0): never
{
    $_SESSION['pesan'] = [$jenisPesan, $isi];
    header('Location: ' . ($idPeriode ? "periode.php?id=$idPeriode&buka=$idJenis#jenis-$idJenis" : 'dashboard.php'));
    exit;
}

// Jika file melebihi post_max_size, PHP mengosongkan $_POST
if (!$_POST) {
    exit('File terlalu besar (maks. 2 MB). Kembali ke halaman sebelumnya.');
}
if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
    http_response_code(400);
    exit('Sesi tidak valid. Muat ulang halaman.');
}

$idUser    = (int) $_SESSION['id_user'];
$idPeriode = (int) ($_POST['id_periode'] ?? 0);
$idJenis   = (int) ($_POST['id_jenis'] ?? 0);

$periode = cari_periode($pdo, $idPeriode);
if (!$periode || !periode_aktif($periode)) {
    selesai('gagal', 'Periode sudah ditutup.');
}
if (!ambil($pdo, 'SELECT id_jenis FROM jenis_dokumen WHERE id_jenis = ?', [$idJenis])) {
    selesai('gagal', 'Jenis dokumen tidak ditemukan.', $idPeriode);
}

$lama = ambil($pdo,
    'SELECT * FROM dokumen_unggahan WHERE id_user = ? AND id_periode = ? AND id_jenis = ? ORDER BY versi_ke DESC LIMIT 1',
    [$idUser, $idPeriode, $idJenis])[0] ?? null;

if ($lama && !in_array($lama['status'], [ST_DRAFT, ST_DITOLAK], true)) {
    selesai('gagal', 'Dokumen sudah dikirim dan tidak dapat diubah.', $idPeriode, $idJenis);
}

// Unggah sekaligus kirim
$f = $_FILES['berkas'] ?? null;
if (!$f || !is_int($f['error']) || $f['error'] !== UPLOAD_ERR_OK) {
    selesai('gagal', 'Upload gagal. Pastikan file dipilih dan tidak lebih dari 2 MB.', $idPeriode, $idJenis);
}
if ($f['size'] > MAKS_UKURAN) {
    selesai('gagal', 'Ukuran file melebihi 2 MB.', $idPeriode, $idJenis);
}

// Cek ekstensi sekaligus isi awal file
$tanda = ['pdf' => '%PDF', 'xlsx' => "PK\x03\x04", 'xls' => "\xD0\xCF\x11\xE0"];
$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
if (!isset($tanda[$ext]) || file_get_contents($f['tmp_name'], false, null, 0, 4) !== $tanda[$ext]) {
    selesai('gagal', 'File harus berupa PDF, XLS, atau XLSX yang valid.', $idPeriode, $idJenis);
}

$namaSimpan = bin2hex(random_bytes(16)) . '.' . $ext;
if (!move_uploaded_file($f['tmp_name'], FOLDER_UPLOAD . $namaSimpan)) {
    selesai('gagal', 'File tidak dapat disimpan di server.', $idPeriode, $idJenis);
}
$namaAsli = mb_substr(basename($f['name']), -200);
$sekarang = date('Y-m-d H:i:s');

try {
    $pdo->beginTransaction();
    if ($lama && $lama['status'] === ST_DRAFT) {
        ambil($pdo, 'UPDATE dokumen_unggahan SET nama_file = ?, path_file = ?, tgl_unggah = ?, status = ?, is_terbaru = 1 WHERE id_dokumen = ?',
            [$namaAsli, $namaSimpan, $sekarang, ST_DIKIRIM, $lama['id_dokumen']]);
    } else {
        // Revisi menjadi baris versi baru; baris lama (beserta catatannya) tidak lagi "terbaru"
        if ($lama) {
            ambil($pdo, 'UPDATE dokumen_unggahan SET is_terbaru = 0 WHERE id_user = ? AND id_periode = ? AND id_jenis = ?',
                [$idUser, $idPeriode, $idJenis]);
        }
        ambil($pdo, 'INSERT INTO dokumen_unggahan (id_user, id_periode, id_jenis, versi_ke, is_terbaru, nama_file, path_file, tgl_unggah, status)
                     VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?)',
            [$idUser, $idPeriode, $idJenis, $lama ? $lama['versi_ke'] + 1 : 1, $namaAsli, $namaSimpan, $sekarang, ST_DIKIRIM]);
    }
    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    unlink(FOLDER_UPLOAD . $namaSimpan);
    error_log($ex->getMessage());
    selesai('gagal', 'Gagal menyimpan ke database. Silakan coba lagi.', $idPeriode, $idJenis);
}

// File versi sebelumnya dihapus; riwayat datanya tetap ada di database
if ($lama && is_file(FOLDER_UPLOAD . basename($lama['path_file']))) {
    unlink(FOLDER_UPLOAD . basename($lama['path_file']));
}
selesai('sukses', 'Dokumen berhasil dikirim.', $idPeriode, $idJenis);
