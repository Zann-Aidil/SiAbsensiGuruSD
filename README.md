# SiAbsensiGuruSD

Sistem informasi pencatatan kehadiran harian guru dan staf Sekolah Dasar (SD) untuk mengelola data guru beserta NIP/NUPTK, mencatat status Hadir, Izin, Sakit, dan Dinas Luar, serta menyusun rekap jam tatap muka bulanan untuk laporan kepala sekolah dan Dinas Pendidikan.

## Penerjemahan Kode Status dan Kode Tugas

Modul `includes/pola_kode_guru.php` menerjemahkan kode singkat di basis data menjadi keterangan laporan:
1. Kode status kehadiran: `HDR` (Hadir, jam tatap muka dihitung), `DL` (Dinas Luar, jam tatap muka diakui sesuai surat tugas), `IZN` (Izin, 0 JP), dan `SKT` (Sakit, 0 JP).
2. Kode tugas sekolah: `G-KLS` (Guru Kelas, target 24 JP/minggu), `G-PJK` (Guru PJOK, target 24 JP/minggu), `G-AGM` (Guru Agama, target 24 JP/minggu), dan `G-STF` (Staf Tata Usaha, kategori Tenaga Kependidikan).

## Menjalankan Aplikasi

1. Impor berkas `database/skema_absensi_sd.sql` ke server MySQL atau MariaDB.
2. Sesuaikan konfigurasi variabel lingkungan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS` (bawaan mengarah ke `127.0.0.1`, database `db_absensi_sd`, user `root`).
3. Jalankan melalui Apache/PHP 8.2 atau gunakan Docker:

```bash
docker build -t si-absensi-guru-sd .
docker run -p 8080:80 -e DB_HOST=host.docker.internal -e DB_USER=root -e DB_PASS=rahasia si-absensi-guru-sd
```

## Lisensi

Proyek ini menggunakan [GNU General Public License v3.0](LICENSE).
