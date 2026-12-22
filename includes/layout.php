<?php
declare(strict_types=1);

function page_header(string $title, string $active = ''): void
{
    $flash = consume_flash();
    ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Camping Rental</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <a class="brand" href="<?= e(base_url('pages/dashboard.php')) ?>">
      <i class="bi bi-tree-fill"></i><span>Camping Rental</span>
    </a>
    <nav class="nav flex-column">
      <?php
      $links = [
          'dashboard' => ['dashboard.php', 'bi-grid', 'Dashboard'],
          'alat' => ['alat.php', 'bi-box-seam', 'Data Alat'],
          'penyewa' => ['penyewa.php', 'bi-people', 'Data Penyewa'],
          'penyewaan' => ['penyewaan.php', 'bi-cart-check', 'Transaksi'],
          'belum_kembali' => ['belum_kembali.php', 'bi-clock-history', 'Belum Kembali'],
          'riwayat' => ['riwayat.php', 'bi-search', 'Riwayat Penyewa'],
      ];
      foreach ($links as $key => [$file, $icon, $label]) {
          $cls = $active === $key ? 'active' : '';
          echo '<a class="nav-link ' . $cls . '" href="' . e(base_url('pages/' . $file)) . '"><i class="bi ' . e($icon) . '"></i>' . e($label) . '</a>';
      }
      ?>
    </nav>
    <a class="nav-link logout-link" href="<?= e(base_url('logout.php')) ?>"><i class="bi bi-box-arrow-right"></i>Logout</a>
  </aside>
  <main class="main-panel">
    <header class="topbar">
      <button class="btn btn-outline-secondary d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <div>
        <div class="text-muted small">Petugas aktif</div>
        <strong><?= e($_SESSION['username'] ?? 'Petugas') ?></strong>
      </div>
    </header>
    <div class="page-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : 'success') ?> alert-dismissible fade show">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
    <?php
}

function page_footer(): void
{
    ?>
    </div>
  </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
}
