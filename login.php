<?php
require __DIR__ . '/includes/auth.php';

// Tab di halaman login => role di database
const ROLE_TAB = ['admin' => 'operator', 'super_admin' => 'admin'];

// Sudah login? langsung ke dashboard sesuai role
if (isset($_SESSION['id_user'], HALAMAN_ROLE[$_SESSION['role']])) {
    header('Location: ' . HALAMAN_ROLE[$_SESSION['role']]);
    exit;
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$tab   = 'admin';
$username = $_COOKIE['ingat_username'] ?? '';
$ingat    = $username !== '';

function input(string $nama): string
{
    return is_string($_POST[$nama] ?? null) ? $_POST[$nama] : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tab      = input('role') === 'super_admin' ? 'super_admin' : 'admin';
    $username = trim(input('username'));
    $password = input('password');
    $ingat    = isset($_POST['ingat']);

    // Captcha hanya berlaku sekali
    $kode = $_SESSION['captcha'] ?? '';
    unset($_SESSION['captcha']);

    if (!hash_equals($_SESSION['csrf'], input('csrf'))) {
        $error = 'Sesi tidak valid. Silakan coba lagi.';
    } elseif ($kode === '' || !hash_equals($kode, strtolower(trim(input('captcha'))))) {
        $error = 'Teks keamanan salah.';
    } else {
        require __DIR__ . '/config/koneksi.php';
        $stmt = $pdo->prepare('SELECT id_user, nama, password, role, id_wilayah FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $akun = $stmt->fetch();

        // Role di database harus cocok dengan tab yang dipilih
        if ($akun && password_verify($password, $akun['password']) && $akun['role'] === ROLE_TAB[$tab]) {
            session_regenerate_id(true);
            unset($_SESSION['csrf']);
            $_SESSION['id_user']    = $akun['id_user'];
            $_SESSION['nama']       = $akun['nama'];
            $_SESSION['role']       = $akun['role'];
            $_SESSION['id_wilayah'] = $akun['id_wilayah'];

            // "Remember me": hanya mengingat username, bukan password
            setcookie('ingat_username', $ingat ? $username : '', [
                'expires'  => $ingat ? time() + 60 * 60 * 24 * 30 : 1,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            header('Location: ' . HALAMAN_ROLE[$akun['role']]);
            exit;
        }
        $error = 'Username, password, atau jenis akun salah.';
    }
}

function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Sistem Informasi Tangani Kemiskinan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link href="assets/css/login.css" rel="stylesheet">
</head>
<body>
<main class="kartu">
    <h1>SISTEM INFORMASI TANGANI KEMISKINAN</h1>
    <img class="logo" src="assets/img/logo.png" alt="Logo Kabupaten Klaten">

    <?php if ($error): ?>
        <p class="error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

        <div class="tab">
            <input type="radio" name="role" id="tab-admin" value="admin" <?= $tab === 'admin' ? 'checked' : '' ?>>
            <label for="tab-admin">ADMIN</label>
            <input type="radio" name="role" id="tab-super" value="super_admin" <?= $tab === 'super_admin' ? 'checked' : '' ?>>
            <label for="tab-super">SUPER ADMIN</label>
        </div>

        <label class="judul" for="username">Username</label>
        <input class="isian" type="text" id="username" name="username" value="<?= e($username) ?>" placeholder="Masukkan username" maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" required>

        <label class="judul" for="password">Password</label>
        <input class="isian" type="password" id="password" name="password" placeholder="Masukkan password" required>

        <label class="judul" for="captcha">Security Text</label>
        <div class="captcha">
            <input class="isian" type="text" id="captcha" name="captcha" placeholder="Tulis teks yang tersedia" autocomplete="off" required>
            <div class="kotak">
                <img id="gambar-captcha" src="captcha.php" alt="Teks keamanan">
                <button type="button" id="muat-ulang" aria-label="Ganti teks keamanan">&#8635;</button>
            </div>
        </div>

        <label class="ingat"><input type="checkbox" name="ingat" <?= $ingat ? 'checked' : '' ?>> Remember me on this computer</label>

        <button class="login" type="submit">LOGIN</button>
    </form>
</main>
<script>
document.getElementById('muat-ulang').addEventListener('click', function () {
    document.getElementById('gambar-captcha').src = 'captcha.php?t=' + Date.now();
});
</script>
</body>
</html>
