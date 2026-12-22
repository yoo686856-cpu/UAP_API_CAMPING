<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/PenyewaController.php';
require_once __DIR__ . '/../includes/layout.php';
AuthMiddleware::requireWeb();

$pdo = db();
$controller = new PenyewaController($pdo);
$model = new Penyewa($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi form tidak valid.');
    } else {
        try {
            if ($_POST['action'] === 'update') {
                $controller->update((int) $_POST['id'], $_POST);
                flash('success', 'Data penyewa diperbarui.');
            } else {
                $controller->create($_POST);
                flash('success', 'Penyewa berhasil ditambahkan.');
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('error', $e instanceof InvalidArgumentException ? $e->getMessage() : 'Nomor HP mungkin sudah terdaftar.');
        }
    }
    redirect('pages/penyewa.php');
}
$search = trim((string) ($_GET['q'] ?? ''));
$rows = $model->all($search);
page_header('Data Penyewa', 'penyewa');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 page-title">Data Penyewa</h1><p class="text-muted mb-0">Kelola identitas penyewa tanpa akun login.</p></div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#penyewaModal" onclick="resetPenyewaModal()"><i class="bi bi-plus-lg"></i> Tambah Penyewa</button>
</div>
<form class="card card-body mb-3" method="get"><div class="row g-2"><div class="col-md-10"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari nama atau nomor HP..."></div><div class="col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div></div></form>
<div class="card table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Nama</th><th>Nomor HP</th><th class="text-end">Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
  <tr><td class="fw-semibold"><?= e($row['nama']) ?></td><td><?= e($row['nomor_hp']) ?></td><td class="text-end">
    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#penyewaModal" onclick='fillPenyewaModal(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
    <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('pages/riwayat.php?nomor_hp=' . urlencode($row['nomor_hp']))) ?>"><i class="bi bi-clock-history"></i> Riwayat</a>
  </td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="3" class="empty-state">Tidak ada penyewa.</td></tr><?php endif; ?>
</tbody></table></div>
<div class="modal fade" id="penyewaModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post">
<?= csrf_field() ?><input type="hidden" name="action" id="penyewaAction" value="create"><input type="hidden" name="id" id="penyewaId">
<div class="modal-header"><h2 class="modal-title h5">Form Penyewa</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body"><label class="form-label">Nama Lengkap</label><input class="form-control mb-3" name="nama" id="penyewaNama" required><label class="form-label">Nomor HP</label><input class="form-control" name="nomor_hp" id="penyewaPhone" pattern="08[0-9]{8,12}" required></div>
<div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
</form></div></div>
<?php page_footer(); ?>
