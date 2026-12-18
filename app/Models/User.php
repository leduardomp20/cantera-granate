<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class User
{
    public const VALID_ROLES = ['master', 'admin', 'ingresos'];

    public static function all(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('
            SELECT id, nombre, email, rol, activo, ultimo_acceso, created_at
            FROM usuarios
            ORDER BY FIELD(rol, "master", "admin", "ingresos"), nombre ASC
        ');
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function countActiveMasters(?int $excludeId = null): int
    {
        $pdo = Database::getConnection();
        if ($excludeId !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE rol = "master" AND activo = 1 AND id <> :id');
            $stmt->execute([':id' => $excludeId]);
        } else {
            $stmt = $pdo->query('SELECT COUNT(*) FROM usuarios WHERE rol = "master" AND activo = 1');
        }
        return (int) $stmt->fetchColumn();
    }

    public static function create(string $nombre, string $email, string $passwordHash, string $rol = 'admin', int $activo = 1): int
    {
        $pdo = Database::getConnection();
        $safeRol = in_array($rol, self::VALID_ROLES, true) ? $rol : 'admin';
        $stmt = $pdo->prepare('
            INSERT INTO usuarios (nombre, email, password_hash, rol, activo)
            VALUES (:nombre, :email, :password_hash, :rol, :activo)
        ');
        $stmt->execute([
            ':nombre' => trim($nombre),
            ':email' => strtolower(trim($email)),
            ':password_hash' => $passwordHash,
            ':rol' => $safeRol,
            ':activo' => $activo ? 1 : 0,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, string $nombre, string $email, string $rol): void
    {
        $pdo = Database::getConnection();
        $safeRol = in_array($rol, self::VALID_ROLES, true) ? $rol : 'admin';
        $stmt = $pdo->prepare('
            UPDATE usuarios
            SET nombre = :nombre, email = :email, rol = :rol
            WHERE id = :id
        ');
        $stmt->execute([
            ':id' => $id,
            ':nombre' => trim($nombre),
            ':email' => strtolower(trim($email)),
            ':rol' => $safeRol,
        ]);
    }

    public static function setActive(int $id, int $activo): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE usuarios SET activo = :activo WHERE id = :id');
        $stmt->execute([':id' => $id, ':activo' => $activo ? 1 : 0]);
    }

    public static function updatePasswordHash(int $id, string $passwordHash): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
        $stmt->execute([':id' => $id, ':hash' => $passwordHash]);
    }

    public static function touchLastLogin(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
