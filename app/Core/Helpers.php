<?php

declare(strict_types=1);

namespace App\Core;

class Helpers
{
    private static ?array $config = null;

    public static function config(?string $key = null, mixed $default = null): mixed
    {
        if (self::$config === null) {
            $configPath = dirname(__DIR__, 2) . '/config/config.php';
            if (!is_file($configPath)) {
                $configPath = dirname(__DIR__, 2) . '/config/config.example.php';
            }
            self::$config = is_file($configPath) ? require $configPath : [];
        }

        if ($key === null) {
            return self::$config;
        }

        $segments = explode('.', $key);
        $value = self::$config;
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function basePath(): string
    {
        $configured = trim((string) self::config('app.base_url', ''));
        if ($configured !== '') {
            if (preg_match('#^https?://#i', $configured)) {
                $parsed = parse_url($configured, PHP_URL_PATH);
                return rtrim((string) $parsed, '/');
            }
            return '/' . trim($configured, '/');
        }

        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $dir = str_replace('\\', '/', dirname($scriptName));
        if ($dir === '/' || $dir === '.' || $dir === '\\') {
            return '';
        }
        return rtrim($dir, '/');
    }

    public static function baseUrl(string $path = ''): string
    {
        $base = self::basePath();
        $cleanPath = ltrim($path, '/');
        if ($cleanPath === '') {
            return $base === '' ? '/' : $base . '/';
        }
        return ($base === '' ? '' : $base) . '/' . $cleanPath;
    }

    public static function assetUrl(string $path): string
    {
        return self::baseUrl('assets/' . ltrim($path, '/'));
    }

    public static function logoPath(): ?string
    {
        $logoDir = dirname(__DIR__, 2) . '/logo';
        if (!is_dir($logoDir)) {
            return null;
        }
        $entries = @scandir($logoDir);
        if (!is_array($entries)) {
            return null;
        }
        $candidates = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $full = $logoDir . '/' . $entry;
            if (!is_file($full)) {
                continue;
            }
            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'], true)) {
                $candidates[] = ['path' => $full, 'mtime' => (int) (@filemtime($full) ?: 0)];
            }
        }
        if (empty($candidates)) {
            return null;
        }
        usort($candidates, static fn (array $a, array $b): int => $b['mtime'] <=> $a['mtime']);
        return $candidates[0]['path'];
    }

    public static function logoUrl(): string
    {
        $logoPath = self::logoPath();
        if ($logoPath !== null) {
            $ver = (int) (@filemtime($logoPath) ?: time());
            return self::baseUrl('logo/' . rawurlencode(basename($logoPath))) . '?v=' . $ver;
        }
        return self::assetUrl('img/escudo-carabobo.svg');
    }

    public static function fullUrl(string $path = ''): string
    {
        $configured = trim((string) self::config('app.base_url', ''));
        if (preg_match('#^https?://#i', $configured)) {
            $cleanPath = ltrim($path, '/');
            return rtrim($configured, '/') . ($cleanPath !== '' ? '/' . $cleanPath : '/');
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . self::baseUrl($path);
    }

    public static function formatUsd(float|string|int $amount): string
    {
        return '$' . number_format((float) $amount, 2, '.', ',');
    }

    public static function formatBs(float|string|int $amount): string
    {
        return 'Bs. ' . number_format((float) $amount, 2, ',', '.');
    }

    public static function formatDate(?string $date, string $format = 'd/m/Y'): string
    {
        if (!$date) {
            return '—';
        }
        $ts = strtotime($date);
        return $ts === false ? '—' : date($format, $ts);
    }

    public static function tenureEs(?string $date): string
    {
        if (!$date) {
            return '—';
        }
        try {
            $start = new \DateTimeImmutable($date);
            $now = new \DateTimeImmutable('today');
            if ($start > $now) {
                return 'Recién inscrito';
            }
            $diff = $start->diff($now);
            $parts = [];
            if ($diff->y > 0) {
                $parts[] = $diff->y === 1 ? '1 año' : ($diff->y . ' años');
            }
            if ($diff->m > 0) {
                $parts[] = $diff->m === 1 ? '1 mes' : ($diff->m . ' meses');
            }
            if (empty($parts)) {
                return $diff->d <= 1 ? 'Recién inscrito' : ($diff->d . ' días');
            }
            return implode(', ', $parts);
        } catch (\Throwable) {
            return '—';
        }
    }

    public static function monthNameEs(int $month): string
    {
        $months = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
        return $months[$month] ?? 'Mes ' . $month;
    }

    public static function paymentMethodLabel(string $method): string
    {
        return match ($method) {
            'pago_movil' => 'Pago Móvil',
            'transferencia' => 'Transferencia Bancaria',
            'efectivo_usd' => 'Efectivo Divisas (USD)',
            'efectivo_bs' => 'Efectivo Bolívares (Bs)',
            'saldo_favor' => 'Aplicación de Saldo a Favor',
            default => ucfirst(str_replace('_', ' ', $method)),
        };
    }

    public static function roleLabel(string $rol): string
    {
        return match ($rol) {
            'master' => 'Usuario Master',
            'admin' => 'Administrativo',
            'ingresos' => 'Operador de Ingresos',
            default => ucfirst($rol),
        };
    }

    public static function normalizeCedula(string $raw): string
    {
        $clean = strtoupper(trim($raw));
        $clean = preg_replace('/[^VEJPG0-9]/', '', $clean) ?? '';
        if ($clean === '') {
            return '';
        }
        if (preg_match('/^([VEJPG])(\d{5,12})$/', $clean, $m)) {
            return $m[1] . '-' . $m[2];
        }
        if (preg_match('/^\d{5,12}$/', $clean)) {
            return 'V-' . $clean;
        }
        return $clean;
    }

    public static function logMessage(string $channel, string $message): void
    {
        $dir = (string) self::config('paths.logs', dirname(__DIR__, 2) . '/storage/logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $safeChannel = preg_replace('/[^a-zA-Z0-9_-]/', '', $channel) ?: 'app';
        $line = sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $message);
        @file_put_contents($dir . '/' . $safeChannel . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
