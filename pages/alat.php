<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/AlatController.php';
require_once __DIR__ . '/../includes/layout.php';
AuthMiddleware::requireWeb();

$pdo = db();
$controller = new AlatController($pdo);
$model = new Alat($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi form tidak valid.');
    } else {
        try {
            $action = (string) ($_POST['action'] ?? '');
            if ($action === 'delete') {
                $ok = $controller->delete((int) $_POST['id']);
                if (!$ok) {
                    throw new RuntimeException('Alat memiliki riwayat transaksi dan tidak dapat dihapus.');
                }
                flash('success', 'Alat berhasil dihapus.');
            } elseif ($action === 'update') {
                $controller->update((int) $_POST['id'], $_POST);
                flash('success', 'Alat berhasil diperbarui.');
            } else {
                $controller->create($_POST);
                flash('success', 'Alat berhasil ditambahkan.');
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('error', $e instanceof InvalidArgumentException ? $e->getMessage() : 'Data alat gagal disimpan.');
        }
    }
    redirect('pages/alat.php');
}
$search = trim((string) ($_GET['q'] ?? ''));
$jenisFilter = trim((string) ($_GET['jenis'] ?? ''));
$rows = $model->all($search, $jenisFilter);
$jenis = $model->jenis();
page_header('Data Alat', 'alat');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 page-title">Data Alat</h1><p class="text-muted mb-0">Kelola inventaris dan stok alat camping.</p></div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#alatModal" onclick="resetAlatModal()"><i class="bi bi-plus-lg"></i> Tambah Alat</button>
</div>
<form class="card card-body mb-3" method="get">
  <div class="row g-2">
    <div class="col-md-7"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari nama alat..."></div>
    <div class="col-md-3"><select class="form-select" name="jenis"><option value="">Semua jenis</option><?php foreach ($jenis as $j): ?><option value="<?= e($j) ?>" <?= $jenisFilter === $j ? 'selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div>
  </div>
</form>
<div class="card table-responsive">
  <table class="table table-hover align-middle mb-0">
    <thead><tr><th>Nama</th><th>Jenis</th><th>Stok</th><th>Kapasitas</th><th>Keterangan</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <tr><td class="fw-semibold"><?= e($row['nama_alat']) ?></td><td><?= e($row['jenis']) ?></td><td><span class="badge bg-success"><?= (int) $row['stok'] ?></span></td><td><?= e($row['kapasitas'] ?: '-') ?></td><td><?= e($row['keterangan'] ?: '-') ?></td><td class="text-end">
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#alatModal" onclick='fillAlatModal(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
        <form class="d-inline" method="post" onsubmit="return confirm('Hapus alat ini?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
      </td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty-state">Tidak ada data alat.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<div class="modal fade" id="alatModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" id="alatAction" value="create"><input type="hidden" name="id" id="alatId">
  <div class="modal-header"><h2 class="modal-title h5">Form Alat</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <label class="form-label">Nama Alat</label><input class="form-control mb-3" name="nama_alat" id="alatNama" required>
    <label class="form-label">Jenis</label><input class="form-control mb-3" name="jenis" id="alatJenis" required>
    <label class="form-label">Stok</label><input class="form-control mb-3" name="stok" id="alatStok" type="number" min="0" required>
    <label class="form-label">Kapasitas</label><input class="form-control mb-3" name="kapasitas" id="alatKapasitas">
    <label class="form-label">Keterangan</label><textarea class="form-control" name="keterangan" id="alatKeterangan"></textarea>
  </div>
  <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
</form></div></div>
<?php page_footer(); ?>
