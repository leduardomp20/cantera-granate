<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Helpers;

class Representative
{
    public static function findByCedula(string $cedula): ?array
    {
        $normalized = Helpers::normalizeCedula($cedula);
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM representantes WHERE cedula = :cedula LIMIT 1');
        $stmt->execute([':cedula' => $normalized]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM representantes WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO representantes (cedula, nombre_completo, telefono, email, direccion, activo)
            VALUES (:cedula, :nombre_completo, :telefono, :email, :direccion, 1)
        ');
        $stmt->execute([
            ':cedula' => Helpers::normalizeCedula((string) $data['cedula']),
            ':nombre_completo' => trim((string) $data['nombre_completo']),
            ':telefono' => trim((string) $data['telefono']),
            ':email' => !empty($data['email']) ? strtolower(trim((string) $data['email'])) : null,
            ':direccion' => !empty($data['direccion']) ? trim((string) $data['direccion']) : null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            UPDATE representantes
            SET nombre_completo = :nombre_completo,
                telefono = :telefono,
                email = :email,
                direccion = :direccion
            WHERE id = :id
        ');
        $stmt->execute([
            ':id' => $id,
            ':nombre_completo' => trim((string) $data['nombre_completo']),
            ':telefono' => trim((string) $data['telefono']),
            ':email' => !empty($data['email']) ? strtolower(trim((string) $data['email'])) : null,
            ':direccion' => !empty($data['direccion']) ? trim((string) $data['direccion']) : null,
        ]);
    }

    public static function allWithStudentCount(?string $search = null): array
    {
        $pdo = Database::getConnection();
        $sql = '
            SELECT r.id, r.cedula, r.nombre_completo, r.telefono, r.email, r.direccion, r.activo,
                   COUNT(a.id) AS total_hijos
            FROM representantes r
            LEFT JOIN alumnos a ON a.representante_id = r.id AND a.activo = 1
        ';
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $sql .= ' WHERE r.cedula LIKE :q1 OR r.nombre_completo LIKE :q2 ';
            $term = '%' . trim($search) . '%';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
        }
        $sql .= '
            GROUP BY r.id, r.cedula, r.nombre_completo, r.telefono, r.email, r.direccion, r.activo
            ORDER BY r.nombre_completo ASC
        ';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
