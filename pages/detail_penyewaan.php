<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/PenyewaanController.php';
require_once __DIR__ . '/../models/Penyewaan.php';
require_once __DIR__ . '/../includes/layout.php';
AuthMiddleware::requireWeb();

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi form tidak valid.');
    } else {
        try {
            (new PenyewaanController($pdo))->changeStatus($id, (string) $_POST['status']);
            flash('success', 'Status transaksi diperbarui.');
        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('error', $e instanceof InvalidArgumentException ? $e->getMessage() : 'Status gagal diperbarui.');
        }
    }
    redirect('pages/detail_penyewaan.php?id=' . $id);
}
$row = (new Penyewaan($pdo))->find($id);
if (!$row) {
    flash('error', 'Transaksi tidak ditemukan.');
    redirect('pages/penyewaan.php');
}
page_header('Detail Transaksi', 'penyewaan');
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 page-title"><?= e($row['kode_transaksi']) ?></h1><p class="text-muted mb-0">Detail dan perubahan status transaksi.</p></div><a class="btn btn-outline-secondary" href="<?= e(base_url('pages/belum_kembali.php')) ?>">Kembali</a></div>
<div class="row g-3">
  <div class="col-lg-7"><div class="card card-body"><h2 class="h5">Informasi Penyewaan</h2><dl class="row mb-0"><dt class="col-4">Penyewa</dt><dd class="col-8"><?= e($row['nama_penyewa']) ?></dd><dt class="col-4">Nomor HP</dt><dd class="col-8"><?= e($row['nomor_hp']) ?></dd><dt class="col-4">Tanggal</dt><dd class="col-8"><?= e($row['tanggal_ambil']) ?> – <?= e($row['tanggal_kembali']) ?></dd><dt class="col-4">Status</dt><dd class="col-8"><span class="badge bg-secondary"><?= e($row['status']) ?></span></dd></dl></div></div>
  <div class="col-lg-5"><div class="card card-body"><h2 class="h5">Ubah Status</h2><?php if ($row['status'] === 'Dipesan'): ?><a class="btn btn-outline-secondary mb-3" href="<?= e(base_url('pages/edit_penyewaan.php?id=' . $row['id'])) ?>"><i class="bi bi-pencil"></i> Edit Transaksi</a><?php endif; ?><form method="post"><?= csrf_field() ?><input type="hidden" name="status" value="Diambil"><button class="btn btn-outline-primary me-2" <?= $row['status'] !== 'Dipesan' ? 'disabled' : '' ?>>Tandai Diambil</button></form><form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="status" value="Kembali"><button class="btn btn-outline-success me-2" <?= $row['status'] !== 'Diambil' ? 'disabled' : '' ?>>Tandai Kembali</button></form><form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="status" value="Batal"><button class="btn btn-outline-danger" <?= !in_array($row['status'], ['Dipesan','Diambil'], true) ? 'disabled' : '' ?>>Batalkan</button></form></div></div>
</div>
<div class="card mt-3 table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Alat</th><th>Jenis</th><th>Jumlah</th></tr></thead><tbody><?php foreach ($row['detail'] as $d): ?><tr><td><?= e($d['nama_alat']) ?></td><td><?= e($d['jenis']) ?></td><td><?= (int) $d['jumlah'] ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php page_footer(); ?>
