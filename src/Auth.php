<?php
declare(strict_types=1);

final class Auth
{
    public static function user(): ?array
    {
        static $cached = null;
        static $loaded = false;
        if ($loaded) return $cached;
        $loaded = true;
        $id = $_SESSION['admin_user_id'] ?? null;
        if (!$id) return $cached = null;
        $stmt = Database::pdo()->prepare('SELECT id, name, email, role, active FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$id]);
        $row = $stmt->fetch();
        if (!$row || !(int)$row['active']) {
            unset($_SESSION['admin_user_id']);
            return $cached = null;
        }
        return $cached = $row;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function role(): ?string
    {
        $u = self::user();
        return $u['role'] ?? null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '/admin';
            redirect('/admin/login');
        }
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        $role = self::role();
        if (!$role || !in_array($role, $roles, true)) {
            http_response_code(403);
            echo View::render('admin/forbidden.php', ['pageTitle' => 'Access denied', '_layout' => '']);
            exit;
        }
    }

    public static function attempt(string $email, string $password): bool
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $user = $stmt->fetch();
        if (!$user || !(int)$user['active']) return false;
        if (!password_verify($password, $user['password_hash'])) return false;
        session_regenerate_id(true);
        $_SESSION['admin_user_id'] = (int)$user['id'];
        $upd = Database::pdo()->prepare("UPDATE users SET last_login_at = datetime('now') WHERE id = ?");
        $upd->execute([(int)$user['id']]);
        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_user_id']);
        session_regenerate_id(true);
    }
}
