<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

class Auth
{
    public static function user(): ?array
    {
        Session::start();
        $sessionUser = Session::get('auth_user');
        if (!is_array($sessionUser) || empty($sessionUser['id'])) {
            return null;
        }

        // Revalidar estado activo y rol desde BD para evitar sesiones obsoletas
        $dbUser = User::findById((int) $sessionUser['id']);
        if (!$dbUser || (int) $dbUser['activo'] !== 1) {
            self::logout();
            return null;
        }

        $safeUser = [
            'id' => (int) $dbUser['id'],
            'nombre' => (string) $dbUser['nombre'],
            'email' => (string) $dbUser['email'],
            'rol' => (string) $dbUser['rol'],
        ];
        Session::set('auth_user', $safeUser);
        return $safeUser;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function hasRole(array|string $roles): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        $allowed = is_array($roles) ? $roles : [$roles];
        return in_array($user['rol'], $allowed, true);
    }

    public static function requireAuth(bool $expectJson = false): array
    {
        $user = self::user();
        if (!$user) {
            if ($expectJson) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => 'Sesión no iniciada o expirada.']);
                exit;
            }
            Session::flash('warning', 'Debe iniciar sesión para acceder al panel.');
            header('Location: ' . Helpers::baseUrl('/login'));
            exit;
        }
        return $user;
    }

    public static function homePathForRole(string $rol): string
    {
        return $rol === 'ingresos' ? '/admin/ingresos' : '/admin';
    }

    public static function requireRole(array|string $roles, bool $expectJson = false): array
    {
        $user = self::requireAuth($expectJson);
        $allowed = is_array($roles) ? $roles : [$roles];
        if (!in_array($user['rol'], $allowed, true)) {
            if ($expectJson) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'message' => 'No posee permisos para realizar esta acción.']);
                exit;
            }
            http_response_code(403);
            Session::flash('error', 'Acceso denegado: permisos insuficientes para ese módulo.');
            header('Location: ' . Helpers::baseUrl(self::homePathForRole((string) $user['rol'])));
            exit;
        }
        return $user;
    }

    public static function attempt(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $rateKey = 'login_attempts_' . md5($email . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        $attemptData = Session::get($rateKey, ['count' => 0, 'until' => 0]);

        $maxAttempts = (int) Helpers::config('security.login_max_attempts', 5);
        $lockoutSeconds = (int) Helpers::config('security.login_lockout_seconds', 600);

        if (is_array($attemptData) && ($attemptData['until'] ?? 0) > time()) {
            $minutes = (int) ceil(($attemptData['until'] - time()) / 60);
            return ['ok' => false, 'message' => "Demasiados intentos fallidos. Intente de nuevo en {$minutes} minuto(s)."];
        }

        $user = User::findByEmail($email);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            $count = (int) ($attemptData['count'] ?? 0) + 1;
            $until = $count >= $maxAttempts ? (time() + $lockoutSeconds) : 0;
            Session::set($rateKey, ['count' => $count, 'until' => $until]);
            return ['ok' => false, 'message' => 'Correo o contraseña incorrectos.'];
        }

        if ((int) $user['activo'] !== 1) {
            return ['ok' => false, 'message' => 'Su cuenta está desactivada. Contacte al usuario Master.'];
        }

        // Actualizar hash si el algoritmo recomendado cambio
        $algo = self::preferredHashAlgo();
        if (password_needs_rehash((string) $user['password_hash'], $algo)) {
            User::updatePasswordHash((int) $user['id'], self::hashPassword($password));
        }

        Session::remove($rateKey);
        Session::regenerate();
        Session::set('auth_user', [
            'id' => (int) $user['id'],
            'nombre' => (string) $user['nombre'],
            'email' => (string) $user['email'],
            'rol' => (string) $user['rol'],
        ]);
        User::touchLastLogin((int) $user['id']);

        return ['ok' => true, 'user' => Session::get('auth_user')];
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    public static function preferredHashAlgo(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }

    public static function hashPassword(string $plain): string
    {
        $algo = self::preferredHashAlgo();
        $options = $algo === PASSWORD_BCRYPT ? ['cost' => 12] : [];
        return password_hash($plain, $algo, $options);
    }

    public static function needsInitialSetup(): bool
    {
        return User::countActiveMasters() === 0;
    }
}
