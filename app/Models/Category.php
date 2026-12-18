<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Category
{
    public static function allActive(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM categorias WHERE activo = 1 ORDER BY orden ASC, nombre ASC');
        return $stmt->fetchAll();
    }

    public static function all(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM categorias ORDER BY orden ASC, nombre ASC');
        return $stmt->fetchAll();
    }

    public static function allWithUsage(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('
            SELECT c.id, c.nombre, c.descripcion, c.orden, c.activo, c.created_at,
                   COUNT(a.id) AS total_alumnos
            FROM categorias c
            LEFT JOIN alumnos a ON a.categoria_id = c.id AND a.activo = 1
            GROUP BY c.id, c.nombre, c.descripcion, c.orden, c.activo, c.created_at
            ORDER BY c.activo DESC, c.orden ASC, c.nombre ASC
        ');
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM categorias WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByName(string $nombre): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM categorias WHERE nombre = :nombre LIMIT 1');
        $stmt->execute([':nombre' => trim($nombre)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(string $nombre, string $descripcion, int $orden, int $activo = 1): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO categorias (nombre, descripcion, orden, activo)
            VALUES (:nombre, :descripcion, :orden, :activo)
        ');
        $stmt->execute([
            ':nombre' => trim($nombre),
            ':descripcion' => trim($descripcion) !== '' ? trim($descripcion) : null,
            ':orden' => max(0, $orden),
            ':activo' => $activo ? 1 : 0,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, string $nombre, string $descripcion, int $orden, int $activo): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            UPDATE categorias
            SET nombre = :nombre, descripcion = :descripcion, orden = :orden, activo = :activo
            WHERE id = :id
        ');
        $stmt->execute([
            ':id' => $id,
            ':nombre' => trim($nombre),
            ':descripcion' => trim($descripcion) !== '' ? trim($descripcion) : null,
            ':orden' => max(0, $orden),
            ':activo' => $activo ? 1 : 0,
        ]);
    }

    public static function setActive(int $id, int $activo): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE categorias SET activo = :activo WHERE id = :id');
        $stmt->execute([':id' => $id, ':activo' => $activo ? 1 : 0]);
    }

    public static function countReferences(int $id): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM alumnos WHERE categoria_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM categorias WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
