<?php
// Dipanggil di awal setiap halaman.
if (session_status() === PHP_SESSION_NONE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
}

// Dashboard untuk tiap role di database
const HALAMAN_ROLE = [
    'admin'    => 'superadmin/dashboard.php', // tab SUPER ADMIN
    'operator' => 'admin/dashboard.php',      // tab ADMIN
];

// Batasi halaman hanya untuk role tertentu. Panggil dari dalam folder admin/ atau superadmin/.
function wajib_role(string $role): void
{
    if (!isset($_SESSION['id_user'])) {
        header('Location: ../login.php');
        exit;
    }
    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        exit('Akses ditolak: Anda tidak berwenang membuka halaman ini.');
    }
    header('Cache-Control: no-store');
}
