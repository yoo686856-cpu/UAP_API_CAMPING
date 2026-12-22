<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
start_session();
redirect(AuthMiddleware::isAuthenticated() ? 'pages/dashboard.php' : 'login.php');
