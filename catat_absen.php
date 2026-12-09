<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/pola_kode_guru.php';

$tanggalTerpilih = isset($_REQUEST['tanggal']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_REQUEST['tanggal'])
    ? (string) $_REQUEST['tanggal']
    : date('Y-m-d');
$guruTerpilih = isset($_REQUEST['guru_id']) ? (int) $_REQUEST['guru_id'] : 0;

$pesanSukses = '';
$pesanError = '';
$daftarGuru = [];

if ($pdo instanceof PDO && $db_error === '') {
    $daftarGuru = $pdo
        ->query('SELECT id, nip_nuptk, nama_lengkap, kode_tugas, kelas_ampu FROM guru_staf WHERE aktif = 1 ORDER BY nama_lengkap ASC')
        ->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $guruId = (int) ($_POST['guru_id'] ?? 0);
        $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
        $kodeStatus = strtoupper(trim((string) ($_POST['kode_status'] ?? '')));
        $jamTatapMuka = (int) ($_POST['jam_tatap_muka'] ?? 0);
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        if ($guruId <= 0) {
            $pesanError = 'Pilih nama guru atau staf terlebih dahulu.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $pesanError = 'Format tanggal tidak valid. Gunakan pemilih tanggal.';
        } elseif (!array_key_exists($kodeStatus, PETA_STATUS_ABSEN)) {
            $pesanError = 'Pilih kode status absensi yang sah (HDR, IZN, SKT, atau DL).';
        } elseif ($jamTatapMuka < 0 || $jamTatapMuka > 12) {
            $pesanError = 'Jam tatap muka harian berada pada rentang 0 sampai 12 JP.';
        } else {
            if (!PETA_STATUS_ABSEN[$kodeStatus]['hitung_tatap_muka']) {
                $jamTatapMuka = 0;
            }

            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO absensi_harian (guru_id, tanggal, kode_status, jam_tatap_muka, keterangan)
                     VALUES (:guru_id, :tanggal, :status, :jam, :ket)
                     ON DUPLICATE KEY UPDATE
                       kode_status = VALUES(kode_status),
                       jam_tatap_muka = VALUES(jam_tatap_muka),
                       keterangan = VALUES(keterangan)'
                );
                $stmt->execute([
                    ':guru_id' => $guruId,
                    ':tanggal' => $tanggal,
                    ':status' => $kodeStatus,
                    ':jam' => $jamTatapMuka,
                    ':ket' => $keterangan !== '' ? $keterangan : null,
                ]);
                $statusInfo = terjemahkan_status_absen($kodeStatus);
                $pesanSukses = 'Kehadiran tanggal ' . $tanggal . ' tersimpan dengan status ' . $statusInfo['label'] . ' (' . $kodeStatus . ').';
                $guruTerpilih = $guruId;
                $tanggalTerpilih = $tanggal;
            } catch (PDOException $ex) {
                $pesanError = 'Gagal menyimpan absensi ke database. Pastikan data guru masih terdaftar.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Catat Kehadiran Harian | Sistem Informasi Absensi Guru SD</title>
    <link rel="stylesheet" href="assets/css/absensi.css" />
  </head>
  <body>
    <a href="#konten-utama" class="skip-link">Lewati ke konten utama</a>

    <header class="site-header">
      <div class="container header-inner">
        <div>
          <h1>Catat Kehadiran Harian Guru</h1>
          <p class="header-sub">
            Input atau pembaruan status Hadir, Izin, Sakit, dan Dinas Luar beserta jam tatap muka.
          </p>
        </div>
        <nav aria-label="Menu utama absensi" class="main-nav">
          <a href="index.php" class="nav-link">Absensi Harian</a>
          <a href="catat_absen.php" class="nav-link is-active" aria-current="page">Catat Kehadiran</a>
          <a href="tambah_guru.php" class="nav-link">Data Guru &amp; Staf</a>
          <a href="rekap_bulanan.php" class="nav-link">Rekap Bulanan</a>
        </nav>
      </div>
    </header>

    <main id="konten-utama" tabindex="-1" class="container main-content">
      <?php if ($db_error !== ''): ?>
        <section class="alert-box alert-err" role="alert">
          <h2>Database Belum Terhubung</h2>
          <p><?= e($db_error) ?></p>
        </section>
      <?php endif; ?>

      <div class="split-layout">
        <section class="card" aria-labelledby="judul-catat">
          <h2 id="judul-catat">Formulir Pencatatan Absensi</h2>
          <p class="muted">Jika guru sudah tercatat pada tanggal yang sama, data akan diperbarui otomatis.</p>

          <?php if ($pesanError !== ''): ?>
            <div class="alert-box alert-err" role="alert"><?= e($pesanError) ?></div>
          <?php endif; ?>
          <?php if ($pesanSukses !== ''): ?>
            <div class="alert-box alert-ok" role="status">
              <?= e($pesanSukses) ?>
              <div style="margin-top:8px;">
                <a href="index.php?tanggal=<?= e($tanggalTerpilih) ?>" class="btn-secondary btn-small">Lihat di Buku Harian</a>
              </div>
            </div>
          <?php endif; ?>

          <?php if (count($daftarGuru) === 0 && $db_error === ''): ?>
            <div class="empty-box">
              <p class="empty-title">Daftar guru masih kosong</p>
              <p class="muted">Tambahkan data guru terlebih dahulu sebelum mencatat absensi.</p>
              <a href="tambah_guru.php" class="btn-primary">Tambah Data Guru</a>
            </div>
          <?php else: ?>
            <form method="post" action="catat_absen.php" class="form-stack" data-loading-form>
              <div class="field-group">
                <label for="guru_id">Pilih Guru atau Staf</label>
                <select id="guru_id" name="guru_id" required>
                  <option value="">Pilih Nama Guru</option>
                  <?php foreach ($daftarGuru as $g): ?>
                    <?php $tugas = terjemahkan_kode_tugas((string) $g['kode_tugas']); ?>
                    <option value="<?= (int) $g['id'] ?>" <?= $guruTerpilih === (int) $g['id'] ? 'selected' : '' ?>>
                      <?= e((string) $g['nama_lengkap']) ?> (<?= e($tugas['jabatan']) ?> - <?= e((string) $g['kelas_ampu']) ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="two-cols">
                <div class="field-group">
                  <label for="tanggal">Tanggal Kehadiran</label>
                  <input id="tanggal" name="tanggal" type="date" value="<?= e($tanggalTerpilih) ?>" required />
                </div>
                <div class="field-group">
                  <label for="jam_tatap_muka">Jam Tatap Muka (JP)</label>
                  <input id="jam_tatap_muka" name="jam_tatap_muka" type="number" min="0" max="12" value="6" required />
                </div>
              </div>

              <fieldset class="radio-fieldset">
                <legend>Status Kehadiran</legend>
                <div class="radio-grid">
                  <?php foreach (PETA_STATUS_ABSEN as $kode => $detail): ?>
                    <label class="radio-card">
                      <input type="radio" name="kode_status" value="<?= e($kode) ?>" <?= $kode === 'HDR' ? 'checked' : '' ?> />
                      <span><?= e($detail['label']) ?> (<?= e($kode) ?>)</span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </fieldset>

              <div class="field-group">
                <label for="keterangan">Keterangan / Nomor Surat Tugas (Opsional)</label>
                <textarea id="keterangan" name="keterangan" rows="3" placeholder="Contoh: Surat tugas dinas luar nomor 421/SDN/2026 atau jadwal kelas pengganti"></textarea>
              </div>

              <button type="submit" class="btn-accent">Simpan Catatan Kehadiran</button>
            </form>
          <?php endif; ?>
        </section>

        <aside class="card" aria-labelledby="judul-panduan-status">
          <h2 id="judul-panduan-status">Panduan Penerjemahan Kode Status</h2>
          <p class="muted">Aturan pengakuan jam tatap muka untuk laporan bulanan kepala sekolah dan Dinas Pendidikan.</p>
          <ul class="rule-list">
            <?php foreach (PETA_STATUS_ABSEN as $kode => $detail): ?>
              <li class="rule-item">
                <span class="status-badge <?= e($detail['kelas']) ?>"><?= e($detail['label']) ?> (<?= e($kode) ?>)</span>
                <p><?= e($detail['keterangan_rekap']) ?>.</p>
              </li>
            <?php endforeach; ?>
          </ul>
        </aside>
      </div>
    </main>

    <footer class="site-footer">
      <div class="container footer-inner">
        <p>Sistem Informasi Absensi Guru SD: input kehadiran harian terhubung ke rekap bulanan.</p>
        <p>Status Izin dan Sakit otomatis mencatat 0 JP tatap muka.</p>
      </div>
    </footer>

    <script src="assets/js/absensi.js" defer></script>
  </body>
</html>
