<?php
// Pengaturan & fungsi bersama dashboard Admin wilayah.
require_once __DIR__ . '/auth.php';
require __DIR__ . '/../config/koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// >>> Samakan dengan isi ENUM di database Anda (cek lewat cek_database.php)
const PERIODE_BUKA = 'buka';     // periode.status saat periode dibuka
const ST_DRAFT     = 'draft';     // dokumen_unggahan.status
const ST_DIKIRIM   = 'menunggu_verifikasi';
const ST_DITERIMA  = 'terverifikasi';
const ST_DITOLAK   = 'perlu_revisi';

const MAKS_UKURAN  = 2 * 1024 * 1024; // 2 MB
const FOLDER_UPLOAD = __DIR__ . '/../uploads/';

function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function ambil(PDO $pdo, string $sql, array $nilai = []): array
{
    $s = $pdo->prepare($sql);
    $s->execute($nilai);
    return $s->fetchAll();
}

// Periode bisa diisi jika statusnya dibuka dan hari ini masih dalam rentang tanggal
function periode_aktif(array $p): bool
{
    $hari = date('Y-m-d');
    return $p['status'] === PERIODE_BUKA
        && $hari >= substr($p['tgl_buka'], 0, 10)
        // tgl_tutup kosong (NULL) = belum ada batas waktu
        && (empty($p['tgl_tutup']) || $hari <= substr($p['tgl_tutup'], 0, 10));
}

function cari_periode(PDO $pdo, int $id): ?array
{
    return ambil($pdo, 'SELECT * FROM periode WHERE id_periode = ?', [$id])[0] ?? null;
}

// Jumlah jenis dokumen yang sudah dikirim (draf tidak dihitung)
function jumlah_terkirim(PDO $pdo, int $idUser, int $idPeriode): int
{
    return (int) ambil($pdo,
        'SELECT COUNT(DISTINCT id_jenis) AS n FROM dokumen_unggahan
         WHERE id_user = ? AND id_periode = ? AND is_terbaru = 1 AND status IN (?, ?, ?)',
        [$idUser, $idPeriode, ST_DIKIRIM, ST_DITERIMA, ST_DITOLAK])[0]['n'];
}

function ikon(string $nama): string
{
    $garis = [
        'file'  => '<path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/>',
        'mata'  => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'info'  => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.1"/>',
        'jam'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'valid' => '<path d="M12 3l8 3v6c0 5-3.500 8-8 9-4.500-1-8-4-8-9V6zM8.500 12l2.500 2.500 4.500-5"/>',
        'naik'  => '<path d="M12 15V4M8 8l4-4 4 4M5 14v6h14v-6"/>',
        'turun' => '<path d="M12 4v11M8 11l4 4 4-4M5 20h14"/>',
        'kirim' => '<path d="M21 3L3 10l7 3 3 7zM10 13L21 3"/>',
        'ulang' => '<path d="M20 11a8 8 0 0 0-14-4L4 9M4 4v5h5M4 13a8 8 0 0 0 14 4l2-2M20 20v-5h-5"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">' . $garis[$nama] . '</svg>';
}

function ukuran(int $byte): string
{
    return $byte >= 1048576 ? round($byte / 1048576, 1) . ' MB' : max(1, round($byte / 1024)) . ' KB';
}

// Gabungan dokumen -> akun pengunggah -> wilayah (w) -> kecamatan induknya (k)
const JOIN_WILAYAH = ' JOIN users u ON u.id_user = d.id_user
    LEFT JOIN wilayah w ON w.id_wilayah = u.id_wilayah
    LEFT JOIN wilayah k ON k.id_wilayah = w.id_kecamatan ';

// "Beji" + "desa" -> "Desa Beji"; nama yang sudah berawalan tidak diulang
function teks_wilayah(?string $nama, ?string $jenis): string
{
    if ($nama === null || $nama === '') {
        return 'Wilayah belum diatur';
    }
    return stripos($nama, (string) $jenis) === 0 ? $nama : ucfirst((string) $jenis) . ' ' . $nama;
}

// Keterangan kecamatan untuk baris yang berisi jenis, kec (nama kecamatan induk)
function teks_kecamatan(array $r): string
{
    if (($r['jenis'] ?? '') === 'kecamatan') {
        return 'Tingkat kecamatan';
    }
    return empty($r['kec']) ? 'Kecamatan belum diatur' : teks_wilayah($r['kec'], 'kecamatan');
}

function tanggal(?string $waktu, bool $jam = false): string
{
    if (!$waktu) {
        return '-';
    }
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($waktu);
    $b = $bulan[(int) date('n', $t)];
    return $jam
        ? date('j ', $t) . substr($b === 'Agustus' ? 'Agu' : $b, 0, 3) . date(' Y, H.i', $t)
        : date('j ', $t) . $b . date(' Y', $t);
}

// Alamat file CSS/JS diberi nomor versi agar browser tidak memakai salinan lama
function aset(string $file): string
{
    $path = __DIR__ . '/../assets/' . $file;
    return '../assets/' . $file . (is_file($path) ? '?v=' . filemtime($path) : '');
}

// Template disimpan sebagai "kode__Nama_Asli.docx"; yang ditampilkan hanya nama aslinya
function nama_template(?string $file): string
{
    return preg_replace('/^[0-9a-f]{8}__/', '', basename((string) $file));
}

// [teks label, kelas warna]
function label_status(?string $status): array
{
    return match ($status) {
        ST_DIKIRIM  => ['Menunggu Verifikasi', 'tunggu'],
        ST_DITERIMA => ['Terverifikasi', 'terima'],
        ST_DITOLAK  => ['Perlu Revisi', 'revisi'],
        default     => ['Belum Dikirim', 'belum'],
    };
}
