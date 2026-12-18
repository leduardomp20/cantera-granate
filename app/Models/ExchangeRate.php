<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class ExchangeRate
{
    public static function current(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('
            SELECT t.id, t.tasa_bs_usd, t.fuente, t.usuario_id, t.created_at, u.nombre AS usuario_nombre
            FROM tasas_cambio t
            LEFT JOIN usuarios u ON u.id = t.usuario_id
            ORDER BY t.id DESC
            LIMIT 1
        ');
        $row = $stmt->fetch();
        if (!$row) {
            return [
                'id' => 0,
                'tasa_bs_usd' => 50.0000,
                'fuente' => 'Valor por defecto',
                'usuario_id' => null,
                'usuario_nombre' => 'Sistema',
                'created_at' => date('Y-m-d H:i:s'),
            ];
        }
        return $row;
    }

    public static function currentValue(): float
    {
        $cur = self::current();
        return max(0.0001, (float) $cur['tasa_bs_usd']);
    }

    public static function history(int $limit = 50): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT t.id, t.tasa_bs_usd, t.fuente, t.created_at, COALESCE(u.nombre, "Sistema") AS usuario_nombre
            FROM tasas_cambio t
            LEFT JOIN usuarios u ON u.id = t.usuario_id
            ORDER BY t.id DESC
            LIMIT :lim
        ');
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function record(float $rate, string $fuente, ?int $userId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO tasas_cambio (tasa_bs_usd, fuente, usuario_id)
            VALUES (:tasa, :fuente, :usuario_id)
        ');
        $stmt->execute([
            ':tasa' => round($rate, 4),
            ':fuente' => trim($fuente) ?: 'BCV / Oficial',
            ':usuario_id' => $userId,
        ]);
        return (int) $pdo->lastInsertId();
    }
}
