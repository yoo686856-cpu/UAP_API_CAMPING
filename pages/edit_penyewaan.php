<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/PenyewaanController.php';
require_once __DIR__ . '/../models/Penyewaan.php';
require_once __DIR__ . '/../models/Penyewa.php';
require_once __DIR__ . '/../services/StokService.php';
require_once __DIR__ . '/../includes/layout.php';
AuthMiddleware::requireWeb();

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$model = new Penyewaan($pdo);
$row = $model->find($id);
if (!$row || $row['status'] !== 'Dipesan') {
    flash('error', 'Transaksi tidak dapat diubah.');
    redirect('pages/belum_kembali.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi form tidak valid.');
    } else {
        try {
            (new PenyewaanController($pdo))->update($id, $_POST);
            flash('success', 'Transaksi berhasil diperbarui.');
            redirect('pages/detail_penyewaan.php?id=' . $id);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('error', $e instanceof InvalidArgumentException ? $e->getMessage() : 'Transaksi gagal diperbarui.');
        }
    }
    redirect('pages/edit_penyewaan.php?id=' . $id);
}
$penyewa = (new Penyewa($pdo))->all();
$current = [];
foreach ($row['detail'] as $d) {
    $current[(int) $d['alat_id']] = (int) $d['jumlah'];
}
$service = new StokService($pdo);
$inventory = $pdo->query('SELECT id,nama_alat,jenis,stok,kapasitas FROM alat ORDER BY nama_alat')->fetchAll();
foreach ($inventory as &$item) {
    $item['tersedia'] = $service->availabilityExcluding(
        (int) $item['id'],
        $row['tanggal_ambil'],
        $row['tanggal_kembali'],
        $id
    ) + ($current[(int) $item['id']] ?? 0);
}
unset($item);
page_header('Edit Transaksi', 'penyewaan');
?>
<div class="mb-4"><h1 class="h3 page-title">Edit Transaksi <?= e($row['kode_transaksi']) ?></h1><p class="text-muted mb-0">Perubahan hanya diperbolehkan saat status Dipesan.</p></div>
<form method="post" id="editForm"><?= csrf_field() ?><div class="row g-3">
<div class="col-lg-4"><div class="card card-body h-100"><label class="form-label">Penyewa</label><select class="form-select mb-3" name="penyewa_id" required><?php foreach ($penyewa as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) $p['id'] === (int) $row['penyewa_id'] ? 'selected' : '' ?>><?= e($p['nama']) ?> · <?= e($p['nomor_hp']) ?></option><?php endforeach; ?></select><label class="form-label">Tanggal Ambil</label><input class="form-control mb-3" type="date" name="tanggal_ambil" value="<?= e($row['tanggal_ambil']) ?>" required><label class="form-label">Tanggal Kembali</label><input class="form-control" type="date" name="tanggal_kembali" value="<?= e($row['tanggal_kembali']) ?>" required></div></div>
<div class="col-lg-8"><div class="card card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Pilih</th><th>Alat</th><th>Tersedia</th><th>Jumlah</th></tr></thead><tbody>
<?php foreach ($inventory as $i => $item): $checked = isset($current[(int) $item['id']]); ?>
<tr><td><input class="form-check-input item-check" type="checkbox" data-index="<?= $i ?>" <?= $checked ? 'checked' : '' ?>></td><td><strong><?= e($item['nama_alat']) ?></strong><input type="hidden" name="items[<?= $i ?>][alat_id]" value="<?= (int) $item['id'] ?>"></td><td><span class="badge bg-success"><?= (int) $item['tersedia'] ?></span></td><td><input class="form-control item-count" style="max-width:110px" type="number" min="1" max="<?= (int) $item['tersedia'] ?>" name="items[<?= $i ?>][jumlah]" value="<?= $checked ? $current[(int) $item['id']] : 1 ?>" <?= $checked ? '' : 'disabled' ?>></td></tr>
<?php endforeach; ?>
</tbody></table></div><button class="btn btn-primary">Simpan Perubahan</button></div></div>
</div></form>
<script>document.querySelectorAll('.item-check').forEach(c=>c.addEventListener('change',()=>{const i=c.dataset.index;document.querySelectorAll('.item-count')[i].disabled=!c.checked;}));</script>
<?php page_footer(); ?>
