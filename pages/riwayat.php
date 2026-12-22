<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/RiwayatController.php';
require_once __DIR__ . '/../includes/layout.php';
AuthMiddleware::requireWeb();

$phone = trim((string) ($_GET['nomor_hp'] ?? ''));
$data = $phone ? (new RiwayatController(db()))->get($phone) : null;
page_header('Riwayat Penyewa', 'riwayat');
?>
<div class="mb-4"><h1 class="h3 page-title">Riwayat Penyewa</h1><p class="text-muted mb-0">Cari seluruh transaksi berdasarkan nomor HP.</p></div>
<form class="card card-body mb-3" method="get"><div class="row g-2"><div class="col-md-10"><input class="form-control" name="nomor_hp" value="<?= e($phone) ?>" placeholder="Contoh: 081234567890" required></div><div class="col-md-2"><button class="btn btn-primary w-100">Cari Riwayat</button></div></div></form>
<?php if ($phone && !$data): ?><div class="alert alert-warning">Data penyewa tidak ditemukan.</div><?php endif; ?>
<?php if ($data): ?>
<div class="card card-body mb-3"><h2 class="h5 mb-1"><?= e($data['penyewa']['nama']) ?></h2><div class="text-muted"><?= e($data['penyewa']['nomor_hp']) ?></div></div>
<div class="row g-3 mb-3"><div class="col-md-4"><div class="stat-card"><div class="text-muted">Total Penyewaan</div><div class="number"><?= $data['total_penyewaan'] ?></div></div></div><div class="col-md-4"><div class="stat-card"><div class="text-muted">Pembatalan</div><div class="number"><?= $data['total_batal'] ?></div></div></div><div class="col-md-4"><div class="stat-card"><div class="text-muted">Keterlambatan</div><div class="number"><?= $data['total_terlambat'] ?></div></div></div></div>
<div class="card table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Kode</th><th>Alat</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
<?php foreach ($data['transaksi'] as $t): ?>
<tr><td><a href="<?= e(base_url('pages/detail_penyewaan.php?id=' . $t['id'])) ?>"><?= e($t['kode_transaksi']) ?></a></td><td><?php foreach ($t['alat'] as $a): ?><div><?= e($a['nama_alat']) ?> × <?= (int) $a['jumlah'] ?></div><?php endforeach; ?></td><td><?= e($t['tanggal_ambil']) ?> – <?= e($t['tanggal_kembali']) ?></td><td><span class="badge bg-secondary"><?= e($t['status']) ?></span></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php page_footer(); ?>
