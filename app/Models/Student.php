<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Student
{
    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT a.*, c.nombre AS categoria_nombre, co.nombre AS condicion_nombre, co.tarifa_usd,
                   r.cedula AS rep_cedula, r.nombre_completo AS rep_nombre, r.telefono AS rep_telefono, r.email AS rep_email
            FROM alumnos a
            JOIN categorias c ON c.id = a.categoria_id
            JOIN condiciones co ON co.id = a.condicion_id
            JOIN representantes r ON r.id = a.representante_id
            WHERE a.id = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByCedulaEscolar(string $cedulaEscolar): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM alumnos WHERE cedula_escolar = :ce LIMIT 1');
        $stmt->execute([':ce' => strtoupper(trim($cedulaEscolar))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function byRepresentative(int $representanteId, bool $onlyActive = true): array
    {
        $pdo = Database::getConnection();
        $sql = '
            SELECT a.*, c.nombre AS categoria_nombre, co.nombre AS condicion_nombre, co.tarifa_usd
            FROM alumnos a
            JOIN categorias c ON c.id = a.categoria_id
            JOIN condiciones co ON co.id = a.condicion_id
            WHERE a.representante_id = :rep_id
        ';
        if ($onlyActive) {
            $sql .= ' AND a.activo = 1 ';
        }
        $sql .= ' ORDER BY c.orden ASC, a.nombre_completo ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':rep_id' => $representanteId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO alumnos (representante_id, categoria_id, condicion_id, nombre_completo, cedula_escolar, fecha_nacimiento, fecha_inscripcion, activo)
            VALUES (:representante_id, :categoria_id, :condicion_id, :nombre_completo, :cedula_escolar, :fecha_nacimiento, :fecha_inscripcion, 1)
        ');
        $stmt->execute([
            ':representante_id' => (int) $data['representante_id'],
            ':categoria_id' => (int) $data['categoria_id'],
            ':condicion_id' => (int) $data['condicion_id'],
            ':nombre_completo' => trim((string) $data['nombre_completo']),
            ':cedula_escolar' => strtoupper(trim((string) $data['cedula_escolar'])),
            ':fecha_nacimiento' => !empty($data['fecha_nacimiento']) ? $data['fecha_nacimiento'] : null,
            ':fecha_inscripcion' => !empty($data['fecha_inscripcion']) ? $data['fecha_inscripcion'] : date('Y-m-d'),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            UPDATE alumnos
            SET categoria_id = :categoria_id,
                condicion_id = :condicion_id,
                nombre_completo = :nombre_completo,
                cedula_escolar = :cedula_escolar,
                fecha_nacimiento = :fecha_nacimiento,
                fecha_inscripcion = :fecha_inscripcion,
                activo = :activo
            WHERE id = :id
        ');
        $stmt->execute([
            ':id' => $id,
            ':categoria_id' => (int) $data['categoria_id'],
            ':condicion_id' => (int) $data['condicion_id'],
            ':nombre_completo' => trim((string) $data['nombre_completo']),
            ':cedula_escolar' => strtoupper(trim((string) $data['cedula_escolar'])),
            ':fecha_nacimiento' => !empty($data['fecha_nacimiento']) ? $data['fecha_nacimiento'] : null,
            ':fecha_inscripcion' => !empty($data['fecha_inscripcion']) ? $data['fecha_inscripcion'] : date('Y-m-d'),
            ':activo' => (int) ($data['activo'] ?? 1) ? 1 : 0,
        ]);
    }

    public static function directory(?int $categoryId = null, ?string $search = null): array
    {
        $pdo = Database::getConnection();
        $sql = '
            SELECT a.id, a.nombre_completo, a.cedula_escolar, a.fecha_nacimiento, a.fecha_inscripcion, a.activo,
                   a.representante_id, a.categoria_id, a.condicion_id,
                   c.nombre AS categoria_nombre, co.nombre AS condicion_nombre, co.tarifa_usd,
                   r.cedula AS rep_cedula, r.nombre_completo AS rep_nombre, r.telefono AS rep_telefono, r.email AS rep_email,
                   COALESCE(SUM(CASE WHEN cxc.estado IN ("pendiente", "parcial") THEN GREATEST(cxc.monto_usd - cxc.monto_pagado_usd, 0) ELSE 0 END), 0) AS deuda_usd
            FROM alumnos a
            JOIN categorias c ON c.id = a.categoria_id
            JOIN condiciones co ON co.id = a.condicion_id
            JOIN representantes r ON r.id = a.representante_id
            LEFT JOIN cuentas_por_cobrar cxc ON cxc.alumno_id = a.id
            WHERE 1=1
        ';
        $params = [];
        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND a.categoria_id = :cat_id ';
            $params[':cat_id'] = $categoryId;
        }
        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (a.nombre_completo LIKE :q1 OR a.cedula_escolar LIKE :q2 OR r.nombre_completo LIKE :q3 OR r.cedula LIKE :q4) ';
            $term = '%' . trim($search) . '%';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
            $params[':q4'] = $term;
        }
        $sql .= '
            GROUP BY a.id, a.nombre_completo, a.cedula_escolar, a.fecha_nacimiento, a.fecha_inscripcion, a.activo,
                     a.representante_id, a.categoria_id, a.condicion_id,
                     c.nombre, co.nombre, co.tarifa_usd,
                     r.cedula, r.nombre_completo, r.telefono, r.email
            ORDER BY a.activo DESC, r.nombre_completo ASC, a.nombre_completo ASC
        ';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
