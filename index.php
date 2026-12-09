<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/pola_kode_guru.php';

$tanggal = isset($_GET['tanggal']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tanggal'])
    ? $_GET['tanggal']
    : date('Y-m-d');
$filterTugas = isset($_GET['tugas']) ? strtoupper(trim((string) $_GET['tugas'])) : 'SEMUA';
$filterKelas = isset($_GET['kelas']) ? trim((string) $_GET['kelas']) : '';

$daftarAbsen = [];
$totalGuruAktif = 0;
$ringkasanHari = ['HDR' => 0, 'IZN' => 0, 'SKT' => 0, 'DL' => 0, 'BLM' => 0];
$daftarKelasTersedia = [];
$errorQuery = '';

if ($pdo instanceof PDO && $db_error === '') {
    try {
        $totalGuruAktif = (int) $pdo->query('SELECT COUNT(*) FROM guru_staf WHERE aktif = 1')->fetchColumn();
        $daftarKelasTersedia = $pdo
            ->query('SELECT DISTINCT kelas_ampu FROM guru_staf WHERE aktif = 1 ORDER BY kelas_ampu ASC')
            ->fetchAll(PDO::FETCH_COLUMN);

        $sql = 'SELECT g.id, g.nip_nuptk, g.nama_lengkap, g.kode_tugas, g.kelas_ampu, g.jam_wajib_mingguan,
                       a.kode_status, a.jam_tatap_muka, a.keterangan
                FROM guru_staf g
                LEFT JOIN absensi_harian a
                  ON a.guru_id = g.id AND a.tanggal = :tanggal
                WHERE g.aktif = 1';
        $params = [':tanggal' => $tanggal];

        if ($filterTugas !== 'SEMUA' && array_key_exists($filterTugas, PETA_TUGAS_GURU)) {
            $sql .= ' AND g.kode_tugas = :kode_tugas';
            $params[':kode_tugas'] = $filterTugas;
        }

        if ($filterKelas !== '') {
            $sql .= ' AND g.kelas_ampu = :kelas_ampu';
            $params[':kelas_ampu'] = $filterKelas;
        }

        $sql .= ' ORDER BY g.kode_tugas ASC, g.nama_lengkap ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $daftarAbsen = $stmt->fetchAll();

        foreach ($daftarAbsen as $baris) {
            $status = terjemahkan_status_absen((string) ($baris['kode_status'] ?? ''));
            $kode = $status['kode'];
            if (isset($ringkasanHari[$kode])) {
                $ringkasanHari[$kode]++;
            }
        }
    } catch (PDOException $ex) {
        $errorQuery = 'Gagal membaca data absensi harian dari tabel. Periksa apakah tabel guru_staf dan absensi_harian sudah dibuat.';
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Buku Absensi Harian | Sistem Informasi Absensi Guru SD</title>
    <link rel="stylesheet" href="assets/css/absensi.css" />
  </head>
  <body>
    <a href="#konten-utama" class="skip-link">Lewati ke konten utama</a>

    <header class="site-header">
      <div class="container header-inner">
        <div>
          <h1>Buku Absensi Guru dan Staf SD</h1>
          <p class="header-sub">
            Pencatatan kehadiran harian, jam tatap muka, dan rekap laporan kepala sekolah.
          </p>
        </div>
        <nav aria-label="Menu utama absensi" class="main-nav">
          <a href="index.php" class="nav-link is-active" aria-current="page">Absensi Harian</a>
          <a href="catat_absen.php" class="nav-link">Catat Kehadiran</a>
          <a href="tambah_guru.php" class="nav-link">Data Guru &amp; Staf</a>
          <a href="rekap_bulanan.php" class="nav-link">Rekap Bulanan</a>
        </nav>
      </div>
    </header>

    <main id="konten-utama" tabindex="-1" class="container main-content">
      <?php if ($db_error !== '' || $errorQuery !== ''): ?>
        <section class="alert-box alert-err" role="alert">
          <h2>Koneksi atau Pembacaan Data Bermasalah</h2>
          <p><?= e($db_error !== '' ? $db_error : $errorQuery) ?></p>
          <p>Langkah berikutnya: impor berkas <code>database/skema_absensi_sd.sql</code> ke MySQL dan muat ulang halaman ini.</p>
        </section>
      <?php endif; ?>

      <section class="card" aria-labelledby="judul-filter">
        <div class="card-head">
          <div>
            <h2 id="judul-filter">Filter Daftar Hadir Tanggal <?= e($tanggal) ?></h2>
            <p class="muted">Pilih tanggal, kelompok tugas, atau kelas ampu untuk memeriksa daftar hadir.</p>
          </div>
          <a href="catat_absen.php?tanggal=<?= e($tanggal) ?>" class="btn-accent">
            Input Absen Tanggal Ini
          </a>
        </div>

        <form method="get" action="index.php" class="filter-grid">
          <div class="field-group">
            <label for="filter-tanggal">Tanggal Kehadiran</label>
            <input id="filter-tanggal" name="tanggal" type="date" value="<?= e($tanggal) ?>" />
          </div>
          <div class="field-group">
            <label for="filter-tugas">Kode Tugas Guru</label>
            <select id="filter-tugas" name="tugas">
              <option value="SEMUA" <?= $filterTugas === 'SEMUA' ? 'selected' : '' ?>>Semua Tugas</option>
              <?php foreach (PETA_TUGAS_GURU as $kode => $detail): ?>
                <option value="<?= e($kode) ?>" <?= $filterTugas === $kode ? 'selected' : '' ?>>
                  <?= e($kode) ?> (<?= e($detail['jabatan']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field-group">
            <label for="filter-kelas">Kelas / Unit Ampu</label>
            <select id="filter-kelas" name="kelas">
              <option value="">Semua Kelas / Unit</option>
              <?php foreach ($daftarKelasTersedia as $kelasItem): ?>
                <option value="<?= e((string) $kelasItem) ?>" <?= $filterKelas === (string) $kelasItem ? 'selected' : '' ?>>
                  <?= e((string) $kelasItem) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="filter-actions">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="index.php" class="btn-secondary">Reset</a>
          </div>
        </form>

        <div class="status-strip" aria-label="Ringkasan jumlah kehadiran harian">
          <div class="strip-item">
            <span>Hadir (HDR)</span>
            <strong class="mono"><?= $ringkasanHari['HDR'] ?></strong>
          </div>
          <div class="strip-item">
            <span>Izin (IZN)</span>
            <strong class="mono"><?= $ringkasanHari['IZN'] ?></strong>
          </div>
          <div class="strip-item">
            <span>Sakit (SKT)</span>
            <strong class="mono"><?= $ringkasanHari['SKT'] ?></strong>
          </div>
          <div class="strip-item">
            <span>Dinas Luar (DL)</span>
            <strong class="mono"><?= $ringkasanHari['DL'] ?></strong>
          </div>
          <div class="strip-item">
            <span>Belum Dicatat</span>
            <strong class="mono"><?= $ringkasanHari['BLM'] ?></strong>
          </div>
        </div>
      </section>

      <section class="card" aria-labelledby="judul-tabel-absen">
        <div class="card-head">
          <div>
            <h2 id="judul-tabel-absen">Daftar Kehadiran Guru dan Staf</h2>
            <p class="muted">Menampilkan <?= count($daftarAbsen) ?> data untuk tanggal <?= e($tanggal) ?>.</p>
          </div>
        </div>

        <?php if ($db_error === '' && $errorQuery === '' && $totalGuruAktif === 0): ?>
          <div class="empty-box">
            <p class="empty-title">Belum ada data guru atau staf terdaftar</p>
            <p class="muted">Tambahkan data guru beserta NIP/NUPTK terlebih dahulu agar buku absensi dapat diisi.</p>
            <a href="tambah_guru.php" class="btn-primary">Tambah Guru Pertama</a>
          </div>
        <?php elseif ($db_error === '' && $errorQuery === '' && count($daftarAbsen) === 0): ?>
          <div class="empty-box">
            <p class="empty-title">Tidak ada data sesuai filter</p>
            <p class="muted">Tidak ada guru atau staf yang cocok dengan kombinasi tugas dan kelas terpilih.</p>
            <a href="index.php?tanggal=<?= e($tanggal) ?>" class="btn-secondary">Reset Filter Pencarian</a>
          </div>
        <?php elseif (count($daftarAbsen) > 0): ?>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>NIP / NUPTK</th>
                  <th>Nama &amp; Tugas</th>
                  <th>Kelas Ampu</th>
                  <th>Status Kehadiran</th>
                  <th>Jam Tatap Muka</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarAbsen as $row): ?>
                  <?php
                    $status = terjemahkan_status_absen((string) ($row['kode_status'] ?? ''));
                    $tugas = terjemahkan_kode_tugas((string) $row['kode_tugas']);
                    $ket = (string) ($row['keterangan'] ?? '');
                  ?>
                  <tr>
                    <td class="mono"><?= e((string) $row['nip_nuptk']) ?></td>
                    <td>
                      <strong><?= e((string) $row['nama_lengkap']) ?></strong>
                      <div class="table-sub">
                        <span class="mono"><?= e($tugas['kode']) ?></span> | <?= e($tugas['jabatan']) ?>
                      </div>
                    </td>
                    <td><?= e((string) $row['kelas_ampu']) ?></td>
                    <td>
                      <span class="status-badge <?= e($status['kelas']) ?>">
                        <?= e($status['label']) ?> (<?= e($status['kode']) ?>)
                      </span>
                      <?php if ($ket !== ''): ?>
                        <div class="table-sub"><?= e($ket) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="mono"><?= (int) ($row['jam_tatap_muka'] ?? 0) ?> JP</td>
                    <td>
                      <div class="row-actions">
                        <a
                          href="catat_absen.php?guru_id=<?= (int) $row['id'] ?>&amp;tanggal=<?= e($tanggal) ?>"
                          class="btn-secondary btn-small"
                        >
                          Ubah Absen
                        </a>
                        <button
                          type="button"
                          class="btn-secondary btn-small btn-detail-absen"
                          data-nama="<?= e((string) $row['nama_lengkap']) ?>"
                          data-status="<?= e($status['label']) ?> (<?= e($status['kode']) ?>)"
                          data-keterangan="<?= e($ket !== '' ? $ket : $status['keterangan_rekap']) ?>"
                          data-jam="<?= (int) ($row['jam_tatap_muka'] ?? 0) ?> JP"
                        >
                          Rincian
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </main>

    <div id="modal-rincian" class="modal-backdrop" hidden>
      <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-rincian" class="modal-card">
        <h2 id="judul-modal-rincian">Rincian Catatan Kehadiran</h2>
        <dl class="detail-list">
          <dt>Nama Guru / Staf</dt>
          <dd id="modal-nama">-</dd>
          <dt>Status Kehadiran</dt>
          <dd id="modal-status">-</dd>
          <dt>Jam Tatap Muka Tercatat</dt>
          <dd id="modal-jam" class="mono">-</dd>
          <dt>Keterangan Laporan</dt>
          <dd id="modal-ket">-</dd>
        </dl>
        <button type="button" id="btn-tutup-modal" class="btn-primary">Tutup (Esc)</button>
      </div>
    </div>

    <footer class="site-footer">
      <div class="container footer-inner">
        <p>Sistem Informasi Absensi Guru SD: pencatatan kehadiran harian dan rekap jam tatap muka.</p>
        <p>Kode status aktif: HDR, IZN, SKT, DL | Kode tugas: G-KLS, G-PJK, G-AGM, G-STF.</p>
      </div>
    </footer>

    <script src="assets/js/absensi.js" defer></script>
  </body>
</html>
