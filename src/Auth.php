<?php
namespace App;

final class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Render terminates TLS at its proxy, so HTTPS may be indicated by
        // X-Forwarded-Proto rather than PHP's HTTPS server variable.
        $forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || $forwardedProto === 'https';

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');

        session_name('CLOUDDDTCGSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!session_start()) {
            throw new \RuntimeException('Unable to start the login session.');
        }

        // Prevent browsers or intermediary caches from reusing an old login form.
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
    }

    public static function requireAdmin(): void
    {
        self::start();
        if (empty($_SESSION['admin_id'])) {
            header('Location: /admin/login');
            exit;
        }
    }

    public static function csrf(): string
    {
        self::start();
        if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(): void
    {
        self::start();
        $sessionToken = $_SESSION['csrf'] ?? '';
        $submittedToken = $_POST['csrf'] ?? '';

        if (!is_string($sessionToken) || !is_string($submittedToken)
            || $sessionToken === '' || $submittedToken === ''
            || !hash_equals($sessionToken, $submittedToken)) {
            http_response_code(419);
            exit('Your login session expired. Please refresh the page and try again.');
        }
    }
}
