const DESKRIPSI_TUGAS = {
  'G-KLS': 'Guru Kelas: wajib 24 JP/minggu, laporan kategori Pendidik Kelas.',
  'G-PJK': 'Guru PJOK: wajib 24 JP/minggu, laporan kategori Pendidik Mata Pelajaran.',
  'G-AGM': 'Guru Agama: wajib 24 JP/minggu, laporan kategori Pendidik Mata Pelajaran.',
  'G-STF': 'Staf Tata Usaha: 0 JP tatap muka, laporan kategori Tenaga Kependidikan.',
};

const selectTugas = document.getElementById('kode_tugas');
const pratinjauTugas = document.getElementById('pratinjau-tugas');
const inputJamWajib = document.getElementById('jam_wajib_mingguan');

if (selectTugas && pratinjauTugas) {
  const perbaruiTugas = () => {
    const kode = selectTugas.value;
    pratinjauTugas.textContent = DESKRIPSI_TUGAS[kode] || '';
    if (inputJamWajib && kode === 'G-STF') {
      inputJamWajib.value = '0';
    }
  };
  selectTugas.addEventListener('change', perbaruiTugas);
  perbaruiTugas();
}

const inputJamHarian = document.getElementById('jam_tatap_muka');
const radioStatus = document.querySelectorAll('input[name="kode_status"]');
if (inputJamHarian && radioStatus.length > 0) {
  radioStatus.forEach((radio) => {
    radio.addEventListener('change', () => {
      if (radio.value === 'IZN' || radio.value === 'SKT') {
        inputJamHarian.value = '0';
      } else if (Number(inputJamHarian.value) === 0) {
        inputJamHarian.value = '6';
      }
    });
  });
}

const modalRincian = document.getElementById('modal-rincian');
const btnTutupModal = document.getElementById('btn-tutup-modal');
let pemicuTerakhir = null;

if (modalRincian && btnTutupModal) {
  const tutupModal = () => {
    modalRincian.hidden = true;
    if (pemicuTerakhir instanceof HTMLElement) {
      pemicuTerakhir.focus();
    }
  };

  document.querySelectorAll('.btn-detail-absen').forEach((btn) => {
    btn.addEventListener('click', () => {
      pemicuTerakhir = btn;
      document.getElementById('modal-nama').textContent = btn.dataset.nama || '-';
      document.getElementById('modal-status').textContent = btn.dataset.status || '-';
      document.getElementById('modal-jam').textContent = btn.dataset.jam || '0 JP';
      document.getElementById('modal-ket').textContent = btn.dataset.keterangan || '-';
      modalRincian.hidden = false;
      btnTutupModal.focus();
    });
  });

  btnTutupModal.addEventListener('click', tutupModal);
  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !modalRincian.hidden) {
      tutupModal();
    }
  });
}

document.querySelectorAll('[data-confirm-hapus]').forEach((btn) => {
  btn.addEventListener('click', (e) => {
    const nama = btn.getAttribute('data-confirm-hapus') || 'data ini';
    if (!window.confirm(`Hapus data ${nama} beserta riwayat absensinya?`)) {
      e.preventDefault();
    }
  });
});

document.querySelectorAll('form[data-loading-form]').forEach((form) => {
  form.addEventListener('submit', () => {
    const tombolSimpan = form.querySelector('button[type="submit"]');
    if (tombolSimpan) {
      tombolSimpan.textContent = 'Menyimpan data...';
      tombolSimpan.setAttribute('aria-disabled', 'true');
    }
  });
});

const btnCetakRekap = document.getElementById('btn-cetak-rekap');
if (btnCetakRekap) {
  btnCetakRekap.addEventListener('click', () => window.print());
}
