<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class BankConfig
{
    public static function get(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM configuracion_bancaria WHERE id = 1 LIMIT 1');
        $row = $stmt->fetch();
        if (!$row) {
            return [
                'id' => 1,
                'pm_banco' => 'Banesco',
                'pm_codigo_banco' => '0134',
                'pm_rif' => 'J-30123456-7',
                'pm_telefono' => '0414-0000000',
                'tr_banco' => 'Banesco',
                'tr_tipo_cuenta' => 'Corriente',
                'tr_numero_cuenta' => '0134-0000-00-0000000000',
                'tr_titular' => 'Cantera Granate Carabobo FC',
                'tr_rif' => 'J-30123456-7',
                'updated_at' => date('Y-m-d H:i:s'),
            ];
        }
        return $row;
    }

    public static function save(array $data, int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO configuracion_bancaria (
                id, pm_banco, pm_codigo_banco, pm_rif, pm_telefono,
                tr_banco, tr_tipo_cuenta, tr_numero_cuenta, tr_titular, tr_rif, usuario_id
            ) VALUES (
                1, :pm_banco, :pm_codigo, :pm_rif, :pm_tel,
                :tr_banco, :tr_tipo, :tr_cuenta, :tr_titular, :tr_rif, :uid
            )
            ON DUPLICATE KEY UPDATE
                pm_banco = VALUES(pm_banco),
                pm_codigo_banco = VALUES(pm_codigo_banco),
                pm_rif = VALUES(pm_rif),
                pm_telefono = VALUES(pm_telefono),
                tr_banco = VALUES(tr_banco),
                tr_tipo_cuenta = VALUES(tr_tipo_cuenta),
                tr_numero_cuenta = VALUES(tr_numero_cuenta),
                tr_titular = VALUES(tr_titular),
                tr_rif = VALUES(tr_rif),
                usuario_id = VALUES(usuario_id)
        ');
        $stmt->execute([
            ':pm_banco' => trim((string) $data['pm_banco']),
            ':pm_codigo' => trim((string) $data['pm_codigo_banco']),
            ':pm_rif' => strtoupper(trim((string) $data['pm_rif'])),
            ':pm_tel' => trim((string) $data['pm_telefono']),
            ':tr_banco' => trim((string) $data['tr_banco']),
            ':tr_tipo' => trim((string) $data['tr_tipo_cuenta']),
            ':tr_cuenta' => trim((string) $data['tr_numero_cuenta']),
            ':tr_titular' => trim((string) $data['tr_titular']),
            ':tr_rif' => strtoupper(trim((string) $data['tr_rif'])),
            ':uid' => $userId,
        ]);
    }
}
