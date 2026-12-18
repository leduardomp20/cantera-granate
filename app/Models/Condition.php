<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Condition
{
    public static function allActive(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM condiciones WHERE activo = 1 ORDER BY tarifa_usd DESC, nombre ASC');
        return $stmt->fetchAll();
    }

    public static function allWithUsage(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('
            SELECT c.id, c.nombre, c.descripcion, c.tarifa_usd, c.activo, c.created_at,
                   COUNT(a.id) AS total_alumnos
            FROM condiciones c
            LEFT JOIN alumnos a ON a.condicion_id = c.id AND a.activo = 1
            GROUP BY c.id, c.nombre, c.descripcion, c.tarifa_usd, c.activo, c.created_at
            ORDER BY c.activo DESC, c.tarifa_usd DESC, c.nombre ASC
        ');
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM condiciones WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByName(string $nombre): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM condiciones WHERE nombre = :nombre LIMIT 1');
        $stmt->execute([':nombre' => trim($nombre)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(string $nombre, string $descripcion, float $tarifaUsd): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO condiciones (nombre, descripcion, tarifa_usd, activo)
            VALUES (:nombre, :descripcion, :tarifa_usd, 1)
        ');
        $stmt->execute([
            ':nombre' => trim($nombre),
            ':descripcion' => trim($descripcion) !== '' ? trim($descripcion) : null,
            ':tarifa_usd' => round($tarifaUsd, 2),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, string $nombre, string $descripcion, float $tarifaUsd, int $activo): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            UPDATE condiciones
            SET nombre = :nombre, descripcion = :descripcion, tarifa_usd = :tarifa_usd, activo = :activo
            WHERE id = :id
        ');
        $stmt->execute([
            ':id' => $id,
            ':nombre' => trim($nombre),
            ':descripcion' => trim($descripcion) !== '' ? trim($descripcion) : null,
            ':tarifa_usd' => round($tarifaUsd, 2),
            ':activo' => $activo ? 1 : 0,
        ]);
    }

    public static function countReferences(int $id): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT (SELECT COUNT(*) FROM alumnos WHERE condicion_id = :id1)
                 + (SELECT COUNT(*) FROM cuentas_por_cobrar WHERE condicion_id = :id2)
        ');
        $stmt->execute([':id1' => $id, ':id2' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM condiciones WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
