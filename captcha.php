<?php
require __DIR__ . '/includes/auth.php';

if (!extension_loaded('gd')) {
    http_response_code(500);
    exit('Aktifkan extension=gd di php.ini');
}

$huruf = 'abcdefghkmnprstuvwxyz23456789'; // tanpa karakter yang mirip
$kode = '';
for ($i = 0; $i < 5; $i++) {
    $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
}
$_SESSION['captcha'] = $kode;

// Gambar kecil lalu diperbesar agar terbaca tanpa file font
$kecil = imagecreatetruecolor(60, 22);
imagefill($kecil, 0, 0, imagecolorallocate($kecil, 250, 250, 250));
$hitam = imagecolorallocate($kecil, 0, 0, 0);
for ($i = 0; $i < 5; $i++) {
    imagestring($kecil, 5, 4 + $i * 11, random_int(1, 5), $kode[$i], $hitam);
}
$gambar = imagecreatetruecolor(150, 55);
imagecopyresized($gambar, $kecil, 0, 0, 0, 0, 150, 55, 60, 22);
imagesetthickness($gambar, 2);
for ($i = 0; $i < 2; $i++) {
    imageline($gambar, random_int(0, 20), random_int(10, 45), random_int(125, 149), random_int(10, 45), $hitam);
}

header('Content-Type: image/png');
header('Cache-Control: no-store');
imagepng($gambar);
