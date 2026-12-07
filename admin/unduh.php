<?php
require __DIR__ . '/../includes/dokumen.php';
wajib_role('operator');

if (isset($_GET['template'])) {
    $r = ambil($pdo, 'SELECT file_template FROM jenis_dokumen WHERE id_jenis = ?', [(int) $_GET['template']])[0] ?? null;
    $nama = basename((string) ($r['file_template'] ?? ''));
    $path = FOLDER_UPLOAD . 'template/' . $nama;
    $nama = nama_template($nama);
} else {
    // hanya dokumen milik sendiri
    $r = ambil($pdo, 'SELECT nama_file, path_file FROM dokumen_unggahan WHERE id_dokumen = ? AND id_user = ?',
        [(int) ($_GET['id'] ?? 0), $_SESSION['id_user']])[0] ?? null;
    $nama = $r['nama_file'] ?? '';
    $path = FOLDER_UPLOAD . basename((string) ($r['path_file'] ?? ''));
}

if (!$r || !is_file($path)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$pdf = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf';
$mode = $pdf && isset($_GET['lihat']) ? 'inline' : 'attachment';
header('Content-Type: ' . ($pdf ? 'application/pdf' : 'application/octet-stream'));
header("Content-Disposition: $mode; filename*=UTF-8''" . rawurlencode($nama));
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
