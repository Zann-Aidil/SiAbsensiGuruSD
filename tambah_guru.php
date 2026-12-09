<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/pola_kode_guru.php';

$pesanSukses = '';
$pesanError = '';
$editGuru = null;

if ($pdo instanceof PDO && $db_error === '') {
    if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
        $stmtEdit = $pdo->prepare('SELECT * FROM guru_staf WHERE id = :id LIMIT 1');
        $stmtEdit->execute([':id' => (int) $_GET['edit']]);
        $editGuru = $stmtEdit->fetch() ?: null;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = (string) ($_POST['aksi'] ?? 'simpan');

        if ($aksi === 'hapus') {
            $idHapus = (int) ($_POST['id'] ?? 0);
            if ($idHapus > 0) {
                $stmtHapus = $pdo->prepare('DELETE FROM guru_staf WHERE id = :id');
                $stmtHapus->execute([':id' => $idHapus]);
                $pesanSukses = 'Data guru beserta riwayat absensinya berhasil dihapus.';
            }
        } else {
            $idEdit = (int) ($_POST['id'] ?? 0);
            $nip = preg_replace('/\s+/', '', trim((string) ($_POST['nip_nuptk'] ?? '')));
            $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
            $kodeTugas = strtoupper(trim((string) ($_POST['kode_tugas'] ?? '')));
            $kelasAmpu = trim((string) ($_POST['kelas_ampu'] ?? '-'));
            $jamWajib = (int) ($_POST['jam_wajib_mingguan'] ?? 24);

            if (!validasi_nip_nuptk((string) $nip)) {
                $pesanError = 'NIP atau NUPTK wajib berupa 16 sampai 18 digit angka tanpa huruf.';
            } elseif (mb_strlen($nama) < 3) {
                $pesanError = 'Nama lengkap guru atau staf minimal 3 karakter.';
            } elseif (!array_key_exists($kodeTugas, PETA_TUGAS_GURU)) {
                $pesanError = 'Kode tugas tidak valid. Pilih salah satu dari daftar tugas.';
            } elseif ($jamWajib < 0 || $jamWajib > 48) {
                $pesanError = 'Jam wajib mingguan harus bernilai antara 0 sampai 48 JP.';
            } else {
                try {
                    if ($idEdit > 0) {
                        $stmtUpd = $pdo->prepare(
                            'UPDATE guru_staf
                             SET nip_nuptk = :nip, nama_lengkap = :nama, kode_tugas = :tugas, kelas_ampu = :kelas, jam_wajib_mingguan = :jam
                             WHERE id = :id'
                        );
                        $stmtUpd->execute([
                            ':nip' => $nip,
                            ':nama' => $nama,
                            ':tugas' => $kodeTugas,
                            ':kelas' => $kelasAmpu !== '' ? $kelasAmpu : '-',
                            ':jam' => $jamWajib,
                            ':id' => $idEdit,
                        ]);
                        $pesanSukses = 'Perubahan data guru ' . $nama . ' berhasil disimpan.';
                        $editGuru = null;
                    } else {
                        $stmtIns = $pdo->prepare(
                            'INSERT INTO guru_staf (nip_nuptk, nama_lengkap, kode_tugas, kelas_ampu, jam_wajib_mingguan)
                             VALUES (:nip, :nama, :tugas, :kelas, :jam)'
                        );
                        $stmtIns->execute([
                            ':nip' => $nip,
                            ':nama' => $nama,
                            ':tugas' => $kodeTugas,
                            ':kelas' => $kelasAmpu !== '' ? $kelasAmpu : '-',
                            ':jam' => $jamWajib,
                        ]);
                        $pesanSukses = 'Data guru baru ' . $nama . ' berhasil ditambahkan.';
                    }
                } catch (PDOException $ex) {
                    if ($ex->getCode() === '23000') {
                        $pesanError = 'NIP atau NUPTK ' . $nip . ' sudah terdaftar. Gunakan nomor yang berbeda atau ubah data lama.';
                    } else {
                        $pesanError = 'Gagal menyimpan data ke database. Periksa kembali isian formulir.';
                    }
                }
            }
        }
    }

    $daftarGuru = $pdo->query('SELECT * FROM guru_staf ORDER BY kode_tugas ASC, nama_lengkap ASC')->fetchAll();
} else {
    $daftarGuru = [];
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kelola Data Guru &amp; Staf | Sistem Informasi Absensi Guru SD</title>
    <link rel="stylesheet" href="assets/css/absensi.css" />
  </head>
  <body>
    <a href="#konten-utama" class="skip-link">Lewati ke konten utama</a>

    <header class="site-header">
      <div class="container header-inner">
        <div>
          <h1>Data Guru dan Staf Sekolah</h1>
          <p class="header-sub">
            Pendaftaran NIP/NUPTK, kode tugas mengajar, dan target jam tatap muka mingguan.
          </p>
        </div>
        <nav aria-label="Menu utama absensi" class="main-nav">
          <a href="index.php" class="nav-link">Absensi Harian</a>
          <a href="catat_absen.php" class="nav-link">Catat Kehadiran</a>
          <a href="tambah_guru.php" class="nav-link is-active" aria-current="page">Data Guru &amp; Staf</a>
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
        <section class="card" aria-labelledby="judul-form-guru">
          <h2 id="judul-form-guru"><?= $editGuru ? 'Ubah Data Guru / Staf' : 'Tambah Guru / Staf Baru' ?></h2>
          <p class="muted">Isi nomor NIP atau NUPTK 16 sampai 18 digit dan pilih kode tugas resmi.</p>

          <?php if ($pesanError !== ''): ?>
            <div class="alert-box alert-err" role="alert"><?= e($pesanError) ?></div>
          <?php endif; ?>
          <?php if ($pesanSukses !== ''): ?>
            <div class="alert-box alert-ok" role="status"><?= e($pesanSukses) ?></div>
          <?php endif; ?>

          <form method="post" action="tambah_guru.php" class="form-stack" data-loading-form>
            <input type="hidden" name="aksi" value="simpan" />
            <input type="hidden" name="id" value="<?= $editGuru ? (int) $editGuru['id'] : 0 ?>" />

            <div class="field-group">
              <label for="nip_nuptk">NIP / NUPTK (16-18 digit angka)</label>
              <input
                id="nip_nuptk"
                name="nip_nuptk"
                type="text"
                inputmode="numeric"
                required
                value="<?= e((string) ($editGuru['nip_nuptk'] ?? '')) ?>"
                placeholder="Contoh: 198405122010012004"
              />
            </div>

            <div class="field-group">
              <label for="nama_lengkap">Nama Lengkap dan Gelar</label>
              <input
                id="nama_lengkap"
                name="nama_lengkap"
                type="text"
                required
                value="<?= e((string) ($editGuru['nama_lengkap'] ?? '')) ?>"
                placeholder="Contoh: Siti Rahmawati, S.Pd."
              />
            </div>

            <div class="field-group">
              <label for="kode_tugas">Kode Tugas Sekolah</label>
              <select id="kode_tugas" name="kode_tugas" required>
                <?php
                  $tugasTerpilih = (string) ($editGuru['kode_tugas'] ?? 'G-KLS');
                  foreach (PETA_TUGAS_GURU as $kode => $detail):
                ?>
                  <option value="<?= e($kode) ?>" <?= $tugasTerpilih === $kode ? 'selected' : '' ?>>
                    <?= e($kode) ?> | <?= e($detail['jabatan']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <p id="pratinjau-tugas" class="helper-text"></p>
            </div>

            <div class="two-cols">
              <div class="field-group">
                <label for="kelas_ampu">Kelas / Unit Ampu</label>
                <input
                  id="kelas_ampu"
                  name="kelas_ampu"
                  type="text"
                  value="<?= e((string) ($editGuru['kelas_ampu'] ?? 'Kelas 1A')) ?>"
                  placeholder="Kelas 1A / Tata Usaha"
                />
              </div>
              <div class="field-group">
                <label for="jam_wajib_mingguan">Target Jam / Minggu (JP)</label>
                <input
                  id="jam_wajib_mingguan"
                  name="jam_wajib_mingguan"
                  type="number"
                  min="0"
                  max="48"
                  value="<?= $editGuru ? (int) $editGuru['jam_wajib_mingguan'] : 24 ?>"
                  required
                />
              </div>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn-primary">
                <?= $editGuru ? 'Simpan Perubahan' : 'Simpan Guru Baru' ?>
              </button>
              <?php if ($editGuru): ?>
                <a href="tambah_guru.php" class="btn-secondary">Batal Ubah</a>
              <?php endif; ?>
            </div>
          </form>
        </section>

        <section class="card" aria-labelledby="judul-daftar-guru">
          <h2 id="judul-daftar-guru">Daftar Guru &amp; Staf Tersimpan (<?= count($daftarGuru) ?>)</h2>
          <p class="muted">Klik Ubah untuk memperbarui penugasan atau Hapus untuk mengeluarkan dari daftar.</p>

          <?php if (count($daftarGuru) === 0): ?>
            <div class="empty-box">
              <p class="empty-title">Belum ada data guru terdaftar</p>
              <p class="muted">Isi formulir di sebelah kiri untuk menambahkan guru atau staf pertama.</p>
            </div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>NIP / NUPTK</th>
                    <th>Nama &amp; Jabatan</th>
                    <th>Kelas</th>
                    <th>Wajib JP</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($daftarGuru as $g): ?>
                    <?php $infoTugas = terjemahkan_kode_tugas((string) $g['kode_tugas']); ?>
                    <tr>
                      <td class="mono"><?= e((string) $g['nip_nuptk']) ?></td>
                      <td>
                        <strong><?= e((string) $g['nama_lengkap']) ?></strong>
                        <div class="table-sub">
                          <span class="mono"><?= e($infoTugas['kode']) ?></span> | <?= e($infoTugas['jabatan']) ?>
                        </div>
                      </td>
                      <td><?= e((string) $g['kelas_ampu']) ?></td>
                      <td class="mono"><?= (int) $g['jam_wajib_mingguan'] ?> JP</td>
                      <td>
                        <div class="row-actions">
                          <a href="tambah_guru.php?edit=<?= (int) $g['id'] ?>" class="btn-secondary btn-small">Ubah</a>
                          <form method="post" action="tambah_guru.php" class="inline-form">
                            <input type="hidden" name="aksi" value="hapus" />
                            <input type="hidden" name="id" value="<?= (int) $g['id'] ?>" />
                            <button type="submit" class="btn-danger btn-small" data-confirm-hapus="<?= e((string) $g['nama_lengkap']) ?>">
                              Hapus
                            </button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </main>

    <footer class="site-footer">
      <div class="container footer-inner">
        <p>Sistem Informasi Absensi Guru SD: pengelolaan data pendidik dan tenaga kependidikan.</p>
        <p>Validasi NIP/NUPTK 16-18 digit angka aktif pada sisi server.</p>
      </div>
    </footer>

    <script src="assets/js/absensi.js" defer></script>
  </body>
</html>
