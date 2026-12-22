<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';

final class AuthController
{
    public function __construct(private PDO $db) {}

    public function login(string $username, string $password): bool
    {
        $user = (new User($this->db))->findByUsername($username);
        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}
