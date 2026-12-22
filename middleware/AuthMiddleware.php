<?php
declare(strict_types=1);

final class AuthMiddleware
{
    public static function requireWeb(): void
    {
        start_session();
        if (empty($_SESSION['user_id'])) {
            redirect('login.php');
        }
    }

    public static function requireApi(): void
    {
        start_session();
        if (empty($_SESSION['user_id'])) {
            json_response([
                'success' => false,
                'message' => 'Autentikasi diperlukan.',
                'data' => null,
            ], 401);
        }
    }

    public static function isAuthenticated(): bool
    {
        start_session();
        return !empty($_SESSION['user_id']);
    }
}
