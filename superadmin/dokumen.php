<?php
require __DIR__ . '/../includes/layout_super.php';
wajib_role('admin');

$teksGet = fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$daftarPeriode = ambil($pdo, 'SELECT id_periode, tahun FROM periode WHERE tgl_buka <= ? ORDER BY tahun DESC', [date('Y-m-d')]);
$daftarKec = ambil($pdo, "SELECT id_wilayah, nama_wilayah FROM wilayah WHERE jenis = 'kecamatan' ORDER BY nama_wilayah");

$idPeriode = (int) ($teksGet('periode') ?: (periode_utama($pdo)['id_periode'] ?? 0));
$cari      = $teksGet('cari');
$status    = in_array($teksGet('status'), [ST_DIKIRIM, ST_DITOLAK, ST_DITERIMA], true) ? $teksGet('status') : '';
$idKec     = (int) $teksGet('kecamatan');
$idWilayah = (int) $teksGet('wilayah');

$syarat = 'd.id_periode = ? AND d.is_terbaru = 1 AND d.status <> ?';
$nilai = [$idPeriode, ST_DRAFT];
if ($status) {
    $syarat .= ' AND d.status = ?';
    $nilai[] = $status;
}
if ($idKec) { // kecamatan itu sendiri beserta desa/kelurahannya
    $syarat .= ' AND (w.id_wilayah = ? OR w.id_kecamatan = ?)';
    array_push($nilai, $idKec, $idKec);
}
if ($idWilayah) {
    $syarat .= ' AND w.id_wilayah = ?';
    $nilai[] = $idWilayah;
}
if ($cari !== '') {
    $syarat .= ' AND (w.nama_wilayah LIKE ? OR k.nama_wilayah LIKE ? OR j.judul LIKE ?)';
    array_push($nilai, "%$cari%", "%$cari%", "%$cari%");
}
$dari = ' FROM dokumen_unggahan d JOIN jenis_dokumen j ON j.id_jenis = d.id_jenis ' . JOIN_WILAYAH . " WHERE $syarat";

$per = 20;
$banyak = (int) ambil($pdo, "SELECT COUNT(*) AS n $dari", $nilai)[0]['n'];
$hal = max(1, (int) $teksGet('hal'));
$baris = ambil($pdo,
    "SELECT d.id_dokumen, d.tgl_unggah, d.status, d.versi_ke, j.judul, w.nama_wilayah, w.jenis, k.nama_wilayah AS kec
     $dari ORDER BY d.tgl_unggah DESC, d.id_dokumen DESC LIMIT $per OFFSET " . (($hal - 1) * $per), $nilai);

$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);
$pilih = fn($a, $b): string => (string) $a === (string) $b ? 'selected' : '';

kepala_super($pdo, 'Dokumen Masuk', 'dokumen');
?>
        <p class="label">VERIFIKASI</p>
        <h1>Daftar Dokumen Masuk</h1>
        <p class="sub">Periksa dokumen yang dikirim oleh desa, kelurahan, dan kecamatan pada setiap periode.</p>
        <?php if ($pesan): ?><p class="pesan <?= e($pesan[0]) ?>" role="alert"><?= e($pesan[1]) ?></p><?php endif; ?>

        <section class="panel">
            <form class="saring" method="get">
                <input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari desa, kecamatan, atau dokumen..." aria-label="Cari">
                <select name="status" aria-label="Status" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <?php foreach ([ST_DIKIRIM, ST_DITOLAK, ST_DITERIMA] as $s): ?>
                        <option value="<?= $s ?>" <?= $pilih($s, $status) ?>><?= label_status($s)[0] ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="kecamatan" aria-label="Kecamatan" onchange="this.form.submit()">
                    <option value="">Semua Kecamatan</option>
                    <?php foreach ($daftarKec as $k): ?>
                        <option value="<?= (int) $k['id_wilayah'] ?>" <?= $pilih($k['id_wilayah'], $idKec) ?>><?= e($k['nama_wilayah']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="periode" aria-label="Periode" onchange="this.form.submit()">
                    <?php foreach ($daftarPeriode as $p): ?>
                        <option value="<?= (int) $p['id_periode'] ?>" <?= $pilih($p['id_periode'], $idPeriode) ?>><?= e($p['tahun']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <?php if ($idWilayah):
                $w = ambil($pdo, 'SELECT w.nama_wilayah, w.jenis, k.nama_wilayah AS kec FROM wilayah w LEFT JOIN wilayah k ON k.id_wilayah = w.id_kecamatan WHERE w.id_wilayah = ?', [$idWilayah])[0] ?? null;
                if ($w): ?>
                <p class="terpilih">Menampilkan: <b><?= e(teks_wilayah($w['nama_wilayah'], $w['jenis'])) ?></b> (<?= e(teks_kecamatan($w)) ?>) &middot; <a href="dokumen.php?periode=<?= $idPeriode ?>">Tampilkan semua</a></p>
            <?php endif; endif; ?>
            <div class="gulir">
                <table>
                    <thead><tr><th>Wilayah</th><th>Judul Dokumen</th><th>Tanggal Unggah</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($baris as $r): [$teks, $warna] = label_status($r['status']); ?>
                        <tr>
                            <td><b><?= e(teks_wilayah($r['nama_wilayah'], $r['jenis'])) ?></b><small><?= e(teks_kecamatan($r)) ?></small></td>
                            <td><?= e($r['judul']) ?><?php if ($r['versi_ke'] > 1): ?><small>Revisi (versi <?= (int) $r['versi_ke'] ?>)</small><?php endif; ?></td>
                            <td><?= tanggal($r['tgl_unggah'], true) ?></td>
                            <td><span class="lencana titik <?= $warna ?>"><?= $teks ?></span></td>
                            <td class="kanan"><a class="tombol" href="periksa.php?id=<?= (int) $r['id_dokumen'] ?>">Periksa</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$baris): ?><tr><td colspan="5" class="kosong">Tidak ada dokumen yang sesuai.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php halaman($banyak, $per, $hal); ?>
        </section>
<?php
kaki_super();
