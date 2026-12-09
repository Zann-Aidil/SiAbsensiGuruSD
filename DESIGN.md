# Arah Desain Antarmuka: SiAbsensiGuruSD

Dial: ENERGY 1 / RHYTHM 2 / MOTION 1

## Pembacaan Produk (Design Read)
Reading this as: sistem informasi buku absensi harian guru dan staf Sekolah Dasar, dalam bahasa visual buku induk sekolah yang rapi dan tenang, dial ENERGY 1 / RHYTHM 2 / MOTION 1. Operator sekolah dan kepala sekolah memindai daftar hadir harian, memeriksa NIP/NUPTK, mencatat status izin atau dinas luar, dan mencetak rekap jam tatap muka bulanan.

## Palet Warna dan Kontras WCAG AA
- Latar halaman putih kapur (`#F8F9FA`) dan permukaan kartu putih (`#FFFFFF`) memberi tampilan buku registrasi sekolah yang bersih.
- Tinta utama biru gelap (`#161E2E`) digunakan untuk teks daftar guru dan tabel rekap, sedangkan abu-abu batu (`#4A5568`) digunakan untuk keterangan kelas dan jabatan.
- Warna inti biru dongker sekolah (`#1D3557`) menjadi identitas bilah navigasi, tombol simpan utama, dan kepala halaman.
- Warna aksen merah stempel (`#9B2226`) dipakai terbatas pada garis batas kepala halaman, penanda halaman aktif, tombol aksi input absen harian, dan cincin fokus papan ketik.
- Garis batas input dan tabel memakai abu-abu netral (`#6B7280`) agar batas kolom terlihat jelas di layar proyektor maupun laptop kantor sekolah.

Hasil pemeriksaan rasio kontras (`contrast-check.py`):
- `#161E2E` di atas `#F8F9FA`: 15.82:1 (PASS AA normal & besar)
- `#161E2E` di atas `#FFFFFF`: 16.68:1 (PASS AA normal & besar)
- `#4A5568` di atas `#F8F9FA`: 7.14:1 (PASS AA normal & besar)
- `#4A5568` di atas `#FFFFFF`: 7.53:1 (PASS AA normal & besar)
- `#FFFFFF` di atas `#1D3557`: 12.36:1 (PASS AA normal & besar)
- `#FFFFFF` di atas `#9B2226`: 7.92:1 (PASS AA normal & besar)
- `#9B2226` di atas `#FFFFFF`: 7.92:1 (PASS AA normal & besar)
- `#6B7280` di atas `#FFFFFF`: 4.83:1 (PASS non-teks >= 3.0:1 dan teks normal >= 4.5:1)
- Lencana status kehadiran (`#14532D` di `#DCFCE7` = 8.30:1 untuk `HDR`, `#78350F` di `#FEF3C7` = 8.15:1 untuk `IZN`, `#7F1D1D` di `#FEE2E2` = 8.20:1 untuk `SKT`, `#1E3A5F` di `#DBEAFE` = 9.43:1 untuk `DL`) selalu menyertakan teks status dan kode singkat.

## Alasan Keputusan Tipografi, Tata Letak, dan Gerak
- Tipografi memakai `Segoe UI` / system sans-serif agar daftar nama guru mudah dipindai, dipadukan `ui-monospace` untuk NIP/NUPTK 16-18 digit dan hitungan jam pelajaran (`JP`) supaya setiap angka sejajar.
- Komposisi mengikuti `RHYTHM 2`: halaman buku harian menampilkan pita filter dan ringkasan lima status di atas tabel daftar hadir penuh, sedangkan halaman tambah guru dan catat kehadiran memakai tata letak dua kolom `5:7` antara formulir input dan daftar/panduan.
- Gerak dibatasi pada `MOTION 1` dengan sorot hover standar tanpa animasi berulang serta menghormati `prefers-reduced-motion: reduce`.
- Dialog rincian absensi pada buku harian dapat ditutup dengan tombol Tutup atau tombol `Escape`, dan seluruh tautan navigasi serta tombol memenuhi ukuran minimal 44 px.
