<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/Penyewaan.php';
require_once __DIR__ . '/../includes/layout.php';
AuthMiddleware::requireWeb();

$pdo = db();
$stats = [
    'jenis_alat' => (int) $pdo->query('SELECT COUNT(*) FROM alat')->fetchColumn(),
    'total_stok' => (int) $pdo->query('SELECT COALESCE(SUM(stok),0) FROM alat')->fetchColumn(),
    'transaksi' => (int) $pdo->query('SELECT COUNT(*) FROM penyewaan')->fetchColumn(),
    'aktif' => (int) $pdo->query("SELECT COUNT(*) FROM penyewaan WHERE status IN ('Dipesan','Diambil')")->fetchColumn(),
    'terlambat' => (int) $pdo->query("SELECT COUNT(*) FROM penyewaan WHERE status IN ('Dipesan','Diambil') AND tanggal_kembali < '" . today_jakarta() . "'")->fetchColumn(),
];
$recent = (new Penyewaan($pdo))->all();
$recent = array_slice($recent, 0, 8);
page_header('Dashboard', 'dashboard');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 page-title">Dashboard</h1><p class="text-muted mb-0">Ringkasan operasional penyewaan alat camping.</p></div>
  <a class="btn btn-primary" href="<?= e(base_url('pages/penyewaan.php')) ?>"><i class="bi bi-plus-lg"></i> Transaksi Baru</a>
</div>
<div class="row g-3 mb-4">
  <?php
  $cards = [
      ['jenis_alat','bi-box-seam','Jenis Alat'], ['total_stok','bi-stack','Total Stok'],
      ['transaksi','bi-receipt','Total Transaksi'], ['aktif','bi-arrow-repeat','Transaksi Aktif'],
      ['terlambat','bi-exclamation-triangle','Terlambat'],
  ];
  foreach ($cards as [$key,$icon,$label]): ?>
    <div class="col-sm-6 col-xl">
      <div class="stat-card h-100"><div class="d-flex justify-content-between"><div><div class="text-muted small"><?= e($label) ?></div><div class="number"><?= $stats[$key] ?></div></div><div class="icon"><i class="bi <?= e($icon) ?>"></i></div></div></div>
    </div>
  <?php endforeach; ?>
</div>
<div class="card">
  <div class="card-header bg-white border-0 pt-3"><h2 class="h5 mb-0">Transaksi Terbaru</h2></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Kode</th><th>Penyewa</th><th>Tanggal</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $row): ?>
        <tr><td><a href="<?= e(base_url('pages/detail_penyewaan.php?id=' . $row['id'])) ?>"><?= e($row['kode_transaksi']) ?></a></td><td><?= e($row['nama_penyewa']) ?></td><td><?= e($row['tanggal_ambil']) ?> – <?= e($row['tanggal_kembali']) ?></td><td><span class="badge bg-secondary badge-status"><?= e($row['status']) ?></span></td></tr>
      <?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="4" class="empty-state">Belum ada transaksi.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php page_footer(); ?>
