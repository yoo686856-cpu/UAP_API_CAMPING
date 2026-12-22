<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/Penyewaan.php';
require_once __DIR__ . '/../includes/layout.php';
AuthMiddleware::requireWeb();

$pdo = db();
$model = new Penyewaan($pdo);
$rows = $model->active();
page_header('Alat Belum Kembali', 'belum_kembali');
?>
<div class="mb-4"><h1 class="h3 page-title">Alat Belum Kembali</h1><p class="text-muted mb-0">Transaksi berstatus Dipesan atau Diambil, dengan keterlambatan di bagian atas.</p></div>
<div class="card table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Kode</th><th>Penyewa</th><th>Alat</th><th>Pengambilan</th><th>Pengembalian</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
  <?php $detail = $model->find((int) $row['id']); $alat = array_map(fn($d) => $d['nama_alat'] . ' × ' . $d['jumlah'], $detail['detail']); ?>
  <tr class="<?= (int) $row['terlambat'] ? 'overdue-row' : '' ?>"><td><?= e($row['kode_transaksi']) ?></td><td><?= e($row['nama_penyewa']) ?><div class="small text-muted"><?= e($row['nomor_hp']) ?></div></td><td><?= e(implode(', ', $alat)) ?></td><td><?= e($row['tanggal_ambil']) ?></td><td><?= e($row['tanggal_kembali']) ?><?php if ($row['terlambat']): ?><span class="badge bg-danger ms-2">Terlambat</span><?php endif; ?></td><td><span class="badge bg-secondary"><?= e($row['status']) ?></span></td><td><a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('pages/detail_penyewaan.php?id=' . $row['id'])) ?>">Detail</a></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty-state">Tidak ada alat yang belum kembali.</td></tr><?php endif; ?>
</tbody></table></div>
<?php page_footer(); ?>
