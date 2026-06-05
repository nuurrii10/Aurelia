<?php
class Auth
{
    public static function user(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, firstname, lastname, email, username, role, is_active FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user || (int)$user['is_active'] !== 1) {
            self::logout();
            return null;
        }
        return $user;
    }

    public static function requireLogin(): array
    {
        $user = self::user();
        if (!$user) {
            Response::error('Bitte zuerst einloggen.', 401);
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireLogin();
        if ($user['role'] !== 'admin') {
            Response::error('Keine Administratorrechte.', 403);
        }
        return $user;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        setcookie('aurelia_remember', '', time() - 3600, '/');
    }

    public static function createRememberToken(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expires = date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30);
        $db = Database::getConnection();
        $stmt = $db->prepare('INSERT INTO remember_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $hash, $expires]);
        setcookie('aurelia_remember', $token, time() + 60 * 60 * 24 * 30, '/', '', false, true);
    }

    public static function autoLoginFromCookie(): void
    {
        if (isset($_SESSION['user_id']) || empty($_COOKIE['aurelia_remember'])) {
            return;
        }
        $hash = hash('sha256', $_COOKIE['aurelia_remember']);
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT user_id FROM remember_tokens WHERE token_hash = ? AND expires_at > NOW() LIMIT 1');
        $stmt->execute([$hash]);
        $token = $stmt->fetch();
        if ($token) {
            $_SESSION['user_id'] = (int)$token['user_id'];
        }
    }
}
