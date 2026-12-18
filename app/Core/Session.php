<?php

declare(strict_types=1);

namespace App\Core;

class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::enforceInactivityTimeout();
            return;
        }

        $sessionName = (string) Helpers::config('security.session_name', 'CARABOBO_ACAD_SESS');
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_name($sessionName);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => Helpers::basePath() ?: '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
        self::enforceInactivityTimeout();
    }

    private static function enforceInactivityTimeout(): void
    {
        $maxLifetime = (int) Helpers::config('security.session_lifetime_seconds', 1800);
        $now = time();

        if (isset($_SESSION['_last_activity']) && ($now - (int) $_SESSION['_last_activity']) > $maxLifetime) {
            $wasLoggedIn = isset($_SESSION['auth_user']);
            $_SESSION = [];
            session_regenerate_id(true);
            if ($wasLoggedIn) {
                $_SESSION['_flash']['warning'] = 'Su sesión expiró por inactividad. Por favor inicie sesión nuevamente.';
            }
        }

        $_SESSION['_last_activity'] = $now;

        if (!isset($_SESSION['_last_regen'])) {
            $_SESSION['_last_regen'] = $now;
        } elseif (($now - (int) $_SESSION['_last_regen']) > 900) {
            session_regenerate_id(true);
            $_SESSION['_last_regen'] = $now;
        }
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION['_last_regen'] = time();
        $_SESSION['_last_activity'] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function flash(string $type, string $message): void
    {
        self::start();
        $_SESSION['_flash'][$type] = $message;
    }

    public static function consumeFlashes(): array
    {
        self::start();
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($flashes) ? $flashes : [];
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
        session_destroy();
    }
}
