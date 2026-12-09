<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/pola_kode_guru.php';

$bulan = isset($_GET['bulan']) && preg_match('/^\d{4}-\d{2}$/', (string) $_GET['bulan'])
    ? (string) $_GET['bulan']
    : date('Y-m');

$barisRekap = [];
$errorRekap = '';

if ($pdo instanceof PDO && $db_error === '') {
    try {
        $stmt = $pdo->prepare(
            "SELECT g.id, g.nip_nuptk, g.nama_lengkap, g.kode_tugas, g.kelas_ampu, g.jam_wajib_mingguan,
                    SUM(CASE WHEN a.kode_status = 'HDR' THEN 1 ELSE 0 END) AS total_hdr,
                    SUM(CASE WHEN a.kode_status = 'IZN' THEN 1 ELSE 0 END) AS total_izn,
                    SUM(CASE WHEN a.kode_status = 'SKT' THEN 1 ELSE 0 END) AS total_skt,
                    SUM(CASE WHEN a.kode_status = 'DL' THEN 1 ELSE 0 END) AS total_dl,
                    COALESCE(SUM(a.jam_tatap_muka), 0) AS total_jam_tatap_muka
             FROM guru_staf g
             LEFT JOIN absensi_harian a
               ON a.guru_id = g.id AND DATE_FORMAT(a.tanggal, '%Y-%m') = :bulan
             WHERE g.aktif = 1
             GROUP BY g.id, g.nip_nuptk, g.nama_lengkap, g.kode_tugas, g.kelas_ampu, g.jam_wajib_mingguan
             ORDER BY g.kode_tugas ASC, g.nama_lengkap ASC"
        );
        $stmt->execute([':bulan' => $bulan]);
        $barisRekap = $stmt->fetchAll();
    } catch (PDOException $ex) {
        $errorRekap = 'Gagal menyusun rekap bulanan dari database.';
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Rekap Bulanan Kepala Sekolah | Sistem Informasi Absensi Guru SD</title>
    <link rel="stylesheet" href="assets/css/absensi.css" />
  </head>
  <body>
    <a href="#konten-utama" class="skip-link">Lewati ke konten utama</a>

    <header class="site-header">
      <div class="container header-inner">
        <div>
          <h1>Rekap Absensi &amp; Jam Tatap Muka Bulanan</h1>
          <p class="header-sub">
            Ringkasan kehadiran per guru siap cetak untuk laporan kepala sekolah dan Dinas Pendidikan.
          </p>
        </div>
        <nav aria-label="Menu utama absensi" class="main-nav">
          <a href="index.php" class="nav-link">Absensi Harian</a>
          <a href="catat_absen.php" class="nav-link">Catat Kehadiran</a>
          <a href="tambah_guru.php" class="nav-link">Data Guru &amp; Staf</a>
          <a href="rekap_bulanan.php" class="nav-link is-active" aria-current="page">Rekap Bulanan</a>
        </nav>
      </div>
    </header>

    <main id="konten-utama" tabindex="-1" class="container main-content">
      <?php if ($db_error !== '' || $errorRekap !== ''): ?>
        <section class="alert-box alert-err" role="alert">
          <h2>Gagal Memuat Rekap Bulanan</h2>
          <p><?= e($db_error !== '' ? $db_error : $errorRekap) ?></p>
        </section>
      <?php endif; ?>

      <section class="card" aria-labelledby="judul-kontrol-rekap">
        <div class="card-head">
          <div>
            <h2 id="judul-kontrol-rekap">Periode Laporan: <?= e($bulan) ?></h2>
            <p class="muted">Pilih bulan laporan lalu cetak lembar rekap resmi sekolah.</p>
          </div>
          <button type="button" id="btn-cetak-rekap" class="btn-primary">Cetak Laporan Rekap</button>
        </div>

        <form method="get" action="rekap_bulanan.php" class="filter-inline">
          <div class="field-group">
            <label for="bulan">Bulan Laporan</label>
            <input id="bulan" name="bulan" type="month" value="<?= e($bulan) ?>" />
          </div>
          <button type="submit" class="btn-secondary">Tampilkan Bulan</button>
        </form>
      </section>

      <section id="area-cetak-rekap" class="card" aria-labelledby="judul-tabel-rekap">
        <div class="print-header">
          <h2 id="judul-tabel-rekap">Laporan Rekapitulasi Kehadiran Guru Sekolah Dasar</h2>
          <p class="muted">Periode Bulan: <span class="mono"><?= e($bulan) ?></span></p>
        </div>

        <?php if (count($barisRekap) === 0 && $db_error === '' && $errorRekap === ''): ?>
          <div class="empty-box">
            <p class="empty-title">Belum ada data guru untuk direkap</p>
            <p class="muted">Tambahkan data guru dan catat absensi harian agar rekap bulanan tampil.</p>
            <a href="tambah_guru.php" class="btn-primary">Kelola Data Guru</a>
          </div>
        <?php elseif (count($barisRekap) > 0): ?>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>NIP / NUPTK</th>
                  <th>Nama &amp; Kategori</th>
                  <th>Hadir</th>
                  <th>Izin</th>
                  <th>Sakit</th>
                  <th>Dinas Luar</th>
                  <th>Total Jam Tatap Muka</th>
                  <th>Keterangan Laporan</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($barisRekap as $baris): ?>
                  <?php $ringkas = ringkas_laporan_tatap_muka($baris); ?>
                  <tr>
                    <td class="mono"><?= e((string) $baris['nip_nuptk']) ?></td>
                    <td>
                      <strong><?= e((string) $baris['nama_lengkap']) ?></strong>
                      <div class="table-sub">
                        <?= e($ringkas['jabatan']) ?> (<?= e((string) $baris['kelas_ampu']) ?>)
                      </div>
                    </td>
                    <td class="mono"><?= $ringkas['hadir'] ?></td>
                    <td class="mono"><?= $ringkas['izin'] ?></td>
                    <td class="mono"><?= $ringkas['sakit'] ?></td>
                    <td class="mono"><?= $ringkas['dinas_luar'] ?></td>
                    <td class="mono"><strong><?= $ringkas['jam_tercatat'] ?> JP</strong></td>
                    <td><?= e($ringkas['status_laporan']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </main>

    <footer class="site-footer">
      <div class="container footer-inner">
        <p>Sistem Informasi Absensi Guru SD: laporan bulanan siap cetak untuk kepala sekolah.</p>
        <p>Dinas Luar (DL) tetap diakui dalam perhitungan jam tatap muka.</p>
      </div>
    </footer>

    <script src="assets/js/absensi.js" defer></script>
  </body>
</html>
