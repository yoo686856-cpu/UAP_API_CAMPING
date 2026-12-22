document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.querySelector('.sidebar');
  toggle?.addEventListener('click', () => sidebar?.classList.toggle('show'));

  document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
      if (!window.confirm(element.dataset.confirm || 'Lanjutkan tindakan ini?')) {
        event.preventDefault();
      }
    });

    window.resetAlatModal = function () {
      document.getElementById('alatAction').value = 'create';
      document.getElementById('alatId').value = '';
      ['alatNama','alatJenis','alatStok','alatKapasitas','alatKeterangan'].forEach(id => document.getElementById(id).value = '');
    };
    window.fillAlatModal = function (row) {
      document.getElementById('alatAction').value = 'update';
      document.getElementById('alatId').value = row.id;
      document.getElementById('alatNama').value = row.nama_alat;
      document.getElementById('alatJenis').value = row.jenis;
      document.getElementById('alatStok').value = row.stok;
      document.getElementById('alatKapasitas').value = row.kapasitas || '';
      document.getElementById('alatKeterangan').value = row.keterangan || '';
    };
    window.resetPenyewaModal = function () {
      document.getElementById('penyewaAction').value = 'create';
      document.getElementById('penyewaId').value = '';
      document.getElementById('penyewaNama').value = '';
      document.getElementById('penyewaPhone').value = '';
    };
    window.fillPenyewaModal = function (row) {
      document.getElementById('penyewaAction').value = 'update';
      document.getElementById('penyewaId').value = row.id;
      document.getElementById('penyewaNama').value = row.nama;
      document.getElementById('penyewaPhone').value = row.nomor_hp;
    };
  });

  document.querySelectorAll('[data-auto-submit]').forEach((element) => {
    element.addEventListener('change', () => element.form?.submit());
  });
});
