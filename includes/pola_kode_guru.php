<?php
declare(strict_types=1);

const PETA_STATUS_ABSEN = [
    'HDR' => [
        'label' => 'Hadir',
        'kelas' => 'badge-hdr',
        'hitung_tatap_muka' => true,
        'keterangan_rekap' => 'Hadir mengajar atau piket sekolah penuh',
    ],
    'IZN' => [
        'label' => 'Izin',
        'kelas' => 'badge-izn',
        'hitung_tatap_muka' => false,
        'keterangan_rekap' => 'Tidak hadir dengan izin tertulis',
    ],
    'SKT' => [
        'label' => 'Sakit',
        'kelas' => 'badge-skt',
        'hitung_tatap_muka' => false,
        'keterangan_rekap' => 'Tidak hadir karena sakit',
    ],
    'DL' => [
        'label' => 'Dinas Luar',
        'kelas' => 'badge-dl',
        'hitung_tatap_muka' => true,
        'keterangan_rekap' => 'Tugas resmi kedinasan di luar sekolah (jam tatap muka diakui)',
    ],
];

const PETA_TUGAS_GURU = [
    'G-KLS' => [
        'jabatan' => 'Guru Kelas',
        'bidang' => 'Pembelajaran Tematik & Wali Kelas',
        'jam_wajib_default' => 24,
        'kategori_laporan' => 'Pendidik Kelas',
    ],
    'G-PJK' => [
        'jabatan' => 'Guru PJOK',
        'bidang' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
        'jam_wajib_default' => 24,
        'kategori_laporan' => 'Pendidik Mata Pelajaran',
    ],
    'G-AGM' => [
        'jabatan' => 'Guru Agama',
        'bidang' => 'Pendidikan Agama dan Budi Pekerti',
        'jam_wajib_default' => 24,
        'kategori_laporan' => 'Pendidik Mata Pelajaran',
    ],
    'G-STF' => [
        'jabatan' => 'Staf Tata Usaha',
        'bidang' => 'Administrasi Sekolah & Operator Dapodik',
        'jam_wajib_default' => 0,
        'kategori_laporan' => 'Tenaga Kependidikan',
    ],
];

function terjemahkan_status_absen(string $kode): array
{
    $kunci = strtoupper(trim($kode));
    if (!isset(PETA_STATUS_ABSEN[$kunci])) {
        return [
            'kode' => 'BLM',
            'label' => 'Belum Dicatat',
            'kelas' => 'badge-empty',
            'hitung_tatap_muka' => false,
            'keterangan_rekap' => 'Belum ada catatan kehadiran pada tanggal terpilih',
        ];
    }

    return array_merge(['kode' => $kunci], PETA_STATUS_ABSEN[$kunci]);
}

function terjemahkan_kode_tugas(string $kode): array
{
    $kunci = strtoupper(trim($kode));
    if (!isset(PETA_TUGAS_GURU[$kunci])) {
        throw new InvalidArgumentException(
            'Kode tugas tidak dikenali. Gunakan G-KLS, G-PJK, G-AGM, atau G-STF.'
        );
    }

    return array_merge(['kode' => $kunci], PETA_TUGAS_GURU[$kunci]);
}

function validasi_nip_nuptk(string $nomor): bool
{
    $bersih = preg_replace('/\s+/', '', trim($nomor));
    return (bool) preg_match('/^\d{16,18}$/', $bersih ?? '');
}

function ringkas_laporan_tatap_muka(array $barisRekap): array
{
    $hadir = (int) ($barisRekap['total_hdr'] ?? 0);
    $izin = (int) ($barisRekap['total_izn'] ?? 0);
    $sakit = (int) ($barisRekap['total_skt'] ?? 0);
    $dinas = (int) ($barisRekap['total_dl'] ?? 0);
    $jamTercatat = (int) ($barisRekap['total_jam_tatap_muka'] ?? 0);
    $jamWajibMingguan = (int) ($barisRekap['jam_wajib_mingguan'] ?? 24);
    $tugas = terjemahkan_kode_tugas((string) ($barisRekap['kode_tugas'] ?? 'G-KLS'));

    if ($tugas['kode'] === 'G-STF') {
        $statusLaporan = 'Tenaga Kependidikan (Non-Tatap Muka)';
    } elseif ($jamTercatat >= $jamWajibMingguan) {
        $statusLaporan = 'Memenuhi Beban Mengajar';
    } else {
        $statusLaporan = 'Perlu Verifikasi Jam Kurang';
    }

    return [
        'jabatan' => $tugas['jabatan'],
        'kategori_laporan' => $tugas['kategori_laporan'],
        'hadir' => $hadir,
        'izin' => $izin,
        'sakit' => $sakit,
        'dinas_luar' => $dinas,
        'jam_tercatat' => $jamTercatat,
        'status_laporan' => $statusLaporan,
    ];
}

function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}
