<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/PenyewaanController.php';
require_once __DIR__ . '/../services/StokService.php';
require_once __DIR__ . '/../models/Penyewa.php';
require_once __DIR__ . '/../includes/layout.php';
AuthMiddleware::requireWeb();

$pdo = db();
$ambil = (string) ($_GET['tanggal_ambil'] ?? $_POST['tanggal_ambil'] ?? '');
$kembali = (string) ($_GET['tanggal_kembali'] ?? $_POST['tanggal_kembali'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi form tidak valid.');
    } else {
        try {
            $id = (new PenyewaanController($pdo))->create($_POST);
            flash('success', 'Transaksi berhasil disimpan.');
            redirect('pages/detail_penyewaan.php?id=' . $id);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('error', $e instanceof InvalidArgumentException ? $e->getMessage() : 'Transaksi gagal disimpan.');
        }
    }
    redirect('pages/penyewaan.php');
}

$penyewa = (new Penyewa($pdo))->all();
$service = new StokService($pdo);
$inventory = ($ambil && $kembali && $ambil <= $kembali)
    ? $service->availabilityForRange($ambil, $kembali)
    : $pdo->query('SELECT id,nama_alat,jenis,stok,kapasitas,stok AS tersedia FROM alat ORDER BY nama_alat')->fetchAll();
$inventoryJson = json_encode($inventory, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

page_header('Transaksi Penyewaan', 'penyewaan');
?>
<div class="mb-4">
  <h1 class="h3 page-title">Transaksi Penyewaan</h1>
  <p class="text-muted mb-0">Buat transaksi manual atau minta rekomendasi alat dari Asisten AI.</p>
</div>

<form method="post" id="transactionForm">
<?= csrf_field() ?>
<div class="row g-4 transaction-layout">
  <div class="col-xl-7">
    <section class="card card-body transaction-card h-100">
      <div class="section-heading">
        <span class="section-icon"><i class="bi bi-receipt"></i></span>
        <div><h2 class="h5 mb-1">Data Transaksi</h2><p class="text-muted small mb-0">Lengkapi penyewa dan daftar alat yang akan disewa.</p></div>
      </div>

      <label class="form-label">Nama Penyewa</label>
      <select class="form-select mb-3" name="penyewa_id" required>
        <option value="">Pilih penyewa</option>
        <?php foreach ($penyewa as $p): ?>
          <option value="<?= (int) $p['id'] ?>"><?= e($p['nama']) ?> · <?= e($p['nomor_hp']) ?></option>
        <?php endforeach; ?>
      </select>

      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label">Tanggal Mulai Penyewaan</label>
          <input class="form-control" type="date" name="tanggal_ambil" value="<?= e($ambil) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Tanggal Kembali</label>
          <input class="form-control" type="date" name="tanggal_kembali" value="<?= e($kembali) ?>" required>
        </div>
      </div>

      <div class="d-flex justify-content-between align-items-center mb-2">
        <div><h3 class="h6 mb-1">Daftar Alat</h3><p class="text-muted small mb-0">Jumlah tidak boleh melebihi stok pada rentang tanggal.</p></div>
        <button class="btn btn-outline-primary btn-sm" type="button" id="addManualItem"><i class="bi bi-plus-lg"></i> Tambah Alat</button>
      </div>
      <div id="transactionItems" class="transaction-items"></div>
      <div class="d-flex justify-content-end mt-4">
        <button class="btn btn-primary px-4" type="submit"><i class="bi bi-check2-circle"></i> Simpan Penyewaan</button>
      </div>
    </section>
  </div>

  <div class="col-xl-5">
    <section class="card card-body ai-panel h-100">
      <div class="section-heading">
        <span class="section-icon ai-icon"><i class="bi bi-stars"></i></span>
        <div><div class="ai-label">Asisten AI</div><h2 class="h5 mb-1">Rekomendasi dari Kebutuhan</h2></div>
      </div>
      <p class="text-muted small">AI hanya merekomendasikan alat yang tersedia pada tanggal mulai dan tanggal kembali penyewaan.</p>
      <label class="form-label">Cerita kebutuhan camping</label>
      <textarea class="form-control" id="aiNeed" rows="5" placeholder="Contoh: Saya mau camping 2 hari untuk 4 orang, membutuhkan perlengkapan selain tenda."></textarea>
      <button class="btn btn-ai w-100 mt-3" type="button" id="requestRecommendation">
        <i class="bi bi-stars"></i> Minta Rekomendasi
      </button>
      <div id="aiStatus" class="small mt-3" aria-live="polite"></div>
      <div id="aiResults" class="ai-results mt-3"></div>
    </section>
  </div>
</div>
</form>

<script>
window.transactionInventory = <?= $inventoryJson ?: '[]' ?>;
</script>
<script>
(() => {
  const form = document.getElementById('transactionForm');
  const items = document.getElementById('transactionItems');
  const inventory = window.transactionInventory || [];
  const apiUrl = <?= json_encode(base_url('api/ai/rekomendasi')) ?>;
  let recommendationData = [];

  function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
  }

  function itemCount() {
    return items.querySelectorAll('.transaction-item').length;
  }

  function addItem(alatId = '', jumlah = 1) {
    const index = itemCount();
    const row = document.createElement('div');
    row.className = 'transaction-item';
    row.innerHTML =
      '<div class="row g-2 align-items-end">' +
      '<div class="col-md-7"><label class="form-label">Alat</label><select class="form-select item-select" name="items[' + index + '][alat_id]" required></select></div>' +
      '<div class="col-md-3"><label class="form-label">Jumlah</label><input class="form-control item-count-input" type="number" min="1" name="items[' + index + '][jumlah]" value="' + jumlah + '" required></div>' +
      '<div class="col-md-2"><button class="btn btn-outline-danger w-100 remove-item" type="button" aria-label="Hapus alat"><i class="bi bi-trash"></i></button></div>' +
      '</div><div class="item-stock small text-muted mt-1"></div>';
    items.appendChild(row);
    const select = row.querySelector('.item-select');
    select.innerHTML = '<option value="">Pilih alat</option>' + inventory.map(item =>
      '<option value="' + item.id + '" data-name="' + escapeHtml(item.nama_alat) + '" data-stock="' + item.tersedia + '">' +
      escapeHtml(item.nama_alat) + ' · ' + escapeHtml(item.jenis) + ' · tersedia ' + item.tersedia + '</option>'
    ).join('');
    if (alatId) select.value = String(alatId);
    updateItem(row);
    select.addEventListener('change', () => updateItem(row));
    row.querySelector('.remove-item').addEventListener('click', () => {
      row.remove();
      reindexItems();
    });
  }

  function updateItem(row) {
    const select = row.querySelector('.item-select');
    const count = row.querySelector('.item-count-input');
    const selected = select.options[select.selectedIndex];
    const stock = selected && selected.value ? Number(selected.dataset.stock || 0) : 0;
    count.max = stock || 1;
    row.querySelector('.item-stock').textContent = selected && selected.value
      ? 'Ketersediaan pada rentang tanggal: ' + stock + ' alat'
      : 'Pilih alat untuk melihat ketersediaan.';
  }

  function reindexItems() {
    items.querySelectorAll('.transaction-item').forEach((row, index) => {
      row.querySelector('.item-select').name = 'items[' + index + '][alat_id]';
      row.querySelector('.item-count-input').name = 'items[' + index + '][jumlah]';
    });
  }

  function mergeRecommendation(recommendation) {
    const existing = [...items.querySelectorAll('.transaction-item')].find(row =>
      row.querySelector('.item-select').value === String(recommendation.alat_id)
    );
    if (existing) {
      const count = existing.querySelector('.item-count-input');
      const max = Number(count.max || 0);
      count.value = Math.min(max, Number(count.value || 0) + Number(recommendation.jumlah));
      updateItem(existing);
      return;
    }
    addItem(recommendation.alat_id, recommendation.jumlah);
  }

  function renderRecommendations(data) {
    recommendationData = data.rekomendasi || [];
    const results = document.getElementById('aiResults');
    results.innerHTML =
      '<div class="ai-summary">' + escapeHtml(data.ringkasan || '') + '</div>' +
      '<div class="ai-note">' + escapeHtml(data.catatan || '') + '</div>' +
      recommendationData.map(item =>
        '<article class="recommendation-card">' +
        '<div class="d-flex justify-content-between gap-2"><div><strong>' + escapeHtml(item.nama_alat) + '</strong><div class="small text-muted">' + escapeHtml(item.kategori) + '</div></div><span class="recommendation-count">' + item.jumlah + ' alat</span></div>' +
        '<div class="small mt-2">' + escapeHtml(item.alasan) + '</div>' +
        '<div class="small text-success mt-2"><i class="bi bi-check-circle"></i> Tersedia ' + item.tersedia + ' pada rentang tanggal</div>' +
        '</article>'
      ).join('') +
      '<button class="btn btn-success w-100 mt-3" type="button" id="useRecommendation"><i class="bi bi-arrow-left-circle"></i> Gunakan Rekomendasi</button>';
    document.getElementById('useRecommendation').addEventListener('click', () => {
      recommendationData.forEach(mergeRecommendation);
      document.getElementById('aiStatus').className = 'small mt-3 text-success';
      document.getElementById('aiStatus').textContent = 'Rekomendasi dimasukkan ke daftar alat. Periksa dan ubah jumlah sebelum menyimpan.';
    });
  }

  document.getElementById('addManualItem').addEventListener('click', () => addItem());
  document.getElementById('requestRecommendation').addEventListener('click', async () => {
    const ambil = form.elements['tanggal_ambil'].value;
    const kembali = form.elements['tanggal_kembali'].value;
    const kebutuhan = document.getElementById('aiNeed').value.trim();
    const status = document.getElementById('aiStatus');
    const results = document.getElementById('aiResults');
    if (!ambil || !kembali || ambil > kembali) {
      status.className = 'small mt-3 text-danger';
      status.textContent = 'Isi tanggal mulai dan tanggal kembali yang valid terlebih dahulu.';
      return;
    }
    if (!kebutuhan) {
      status.className = 'small mt-3 text-danger';
      status.textContent = 'Tuliskan kebutuhan camping terlebih dahulu.';
      return;
    }
    status.className = 'small mt-3 text-muted';
    status.textContent = 'Asisten AI sedang menyusun rekomendasi...';
    results.innerHTML = '';
    try {
      const response = await fetch(apiUrl, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        credentials: 'same-origin',
        body: JSON.stringify({
          kebutuhan,
          tanggal_ambil: ambil,
          tanggal_kembali: kembali
        })
      });
      const payload = await response.json();
      if (!response.ok || !payload.success) throw new Error(payload.message || 'AI tidak tersedia.');
      renderRecommendations(payload.data);
      status.className = 'small mt-3 text-success';
      status.textContent = 'Rekomendasi berhasil dibuat. Periksa sebelum dimasukkan.';
    } catch (error) {
      status.className = 'small mt-3 text-danger';
      status.textContent = 'Asisten AI sedang tidak tersedia. Silakan masukkan perlengkapan camping secara manual.';
    }
  });

  form.elements['tanggal_ambil'].addEventListener('change', checkDates);
  form.elements['tanggal_kembali'].addEventListener('change', checkDates);
  function checkDates() {
    const ambil = form.elements['tanggal_ambil'].value;
    const kembali = form.elements['tanggal_kembali'].value;
    if (ambil && kembali && ambil <= kembali) {
      window.location.href = <?= json_encode(base_url('pages/penyewaan.php')) ?> +
        '?tanggal_ambil=' + encodeURIComponent(ambil) + '&tanggal_kembali=' + encodeURIComponent(kembali);
    }
  }

  addItem();
})();
</script>
<?php page_footer(); ?>
