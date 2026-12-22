<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/controllers/AuthController.php';
start_session();
if (AuthMiddleware::isAuthenticated()) {
    AuthController::logout();
}
redirect('login.php');
