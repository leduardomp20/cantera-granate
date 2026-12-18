<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class RegistrationConfig
{
    public static function get(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM configuracion_inscripcion WHERE id = 1 LIMIT 1');
        $row = $stmt->fetch();
        if (!$row) {
            return [
                'id' => 1,
                'tarifa_inscripcion_usd' => 25.00,
                'mes_renovacion' => 1,
                'activo' => 1,
                'usuario_id' => null,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
        }
        return $row;
    }

    public static function save(float $tarifaUsd, int $mesRenovacion, int $activo, int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO configuracion_inscripcion (id, tarifa_inscripcion_usd, mes_renovacion, activo, usuario_id)
            VALUES (1, :tarifa, :mes, :activo, :uid)
            ON DUPLICATE KEY UPDATE
                tarifa_inscripcion_usd = VALUES(tarifa_inscripcion_usd),
                mes_renovacion = VALUES(mes_renovacion),
                activo = VALUES(activo),
                usuario_id = VALUES(usuario_id)
        ');
        $stmt->execute([
            ':tarifa' => round(max(0.0, $tarifaUsd), 2),
            ':mes' => min(12, max(1, $mesRenovacion)),
            ':activo' => $activo ? 1 : 0,
            ':uid' => $userId,
        ]);
    }
}
