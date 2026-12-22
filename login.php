<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/controllers/AuthController.php';
start_session();
if (AuthMiddleware::isAuthenticated()) {
    redirect('pages/dashboard.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi form tidak valid. Silakan coba lagi.';
    } else {
        try {
            $controller = new AuthController(db());
            if ($controller->login(trim((string) ($_POST['username'] ?? '')), (string) ($_POST['password'] ?? ''))) {
                redirect('pages/dashboard.php');
            }
            $error = 'Username atau password salah.';
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Database tidak dapat diakses.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login · Camping Rental</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="login-page">
  <div class="login-card">
    <div class="login-logo"><i class="bi bi-tree-fill"></i></div>
    <h1 class="h4 text-center fw-bold mt-3">Sistem Penyewaan Alat Camping</h1>
    <p class="text-muted text-center">Masuk untuk mengelola penyewaan</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label class="form-label">Username</label>
      <input class="form-control mb-3" name="username" autocomplete="username" required autofocus>
      <label class="form-label">Password</label>
      <input class="form-control mb-4" name="password" type="password" autocomplete="current-password" required>
      <button class="btn btn-primary w-100">Masuk</button>
    </form>
  </div>
</body>
</html>
