<?php
declare(strict_types=1);

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function verify(): bool
    {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $session = $_SESSION['_csrf'] ?? '';
        return is_string($token) && is_string($session) && $session !== '' && hash_equals($session, $token);
    }

    public static function requireValid(): void
    {
        if (!self::verify()) {
            http_response_code(419);
            if (is_hx()) {
                header('Content-Type: text/html; charset=utf-8');
                echo '<div class="form-error">Your session expired. Please refresh the page and try again.</div>';
                exit;
            }
            echo 'Invalid CSRF token. Please go back and try again.';
            exit;
        }
    }
}
