<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
AuthMiddleware::requireWeb();
redirect('pages/penyewaan.php');
