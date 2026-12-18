<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $db = Helpers::config('db', []);
        $host = (string) ($db['host'] ?? 'localhost');
        $port = (int) ($db['port'] ?? 3306);
        $name = (string) ($db['name'] ?? 'academia_carabobofc');
        $user = (string) ($db['user'] ?? 'root');
        $pass = (string) ($db['pass'] ?? '');
        $charset = (string) ($db['charset'] ?? 'utf8mb4');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET NAMES {$charset} COLLATE utf8mb4_unicode_ci");
            $pdo->exec("SET time_zone = '-04:00'");
            self::$instance = $pdo;
            return self::$instance;
        } catch (PDOException $e) {
            Helpers::logMessage('db', 'Error de conexion PDO: ' . $e->getMessage());
            throw new RuntimeException('No se pudo conectar con la base de datos. Verifique config/config.php.');
        }
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::getConnection();
        if ($pdo->inTransaction()) {
            return $callback($pdo);
        }

        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
