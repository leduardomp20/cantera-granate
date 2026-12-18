<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\CreditBalanceService;
use PDO;
use RuntimeException;

class Receivable
{
    public static function pendingByRepresentative(int $representanteId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT cxc.id, cxc.representante_id, cxc.alumno_id, cxc.tipo_cargo, cxc.periodo_anio, cxc.periodo_mes, cxc.concepto,
                   cxc.monto_usd, cxc.monto_pagado_usd,
                   ROUND(GREATEST(cxc.monto_usd - cxc.monto_pagado_usd, 0), 2) AS saldo_usd,
                   cxc.estado, cxc.fecha_emision, cxc.fecha_vencimiento,
                   COALESCE((
                       SELECT SUM(pd.monto_aplicado_usd)
                       FROM pago_detalles pd
                       JOIN pagos p ON p.id = pd.pago_id
                       WHERE pd.cuenta_por_cobrar_id = cxc.id AND p.estado = "pendiente"
                   ), 0.00) AS monto_en_revision_usd
            FROM cuentas_por_cobrar cxc
            LEFT JOIN alumnos a ON a.id = cxc.alumno_id
            WHERE cxc.representante_id = :rep_id
              AND (cxc.alumno_id IS NULL OR a.activo = 1)
              AND cxc.estado IN ("pendiente", "parcial")
              AND (cxc.monto_usd - cxc.monto_pagado_usd) > 0.009
            ORDER BY FIELD(cxc.tipo_cargo, "inscripcion_anual", "extra_manual", "mensualidad"),
                     cxc.periodo_anio ASC, cxc.periodo_mes ASC, cxc.id ASC
        ');
        $stmt->execute([':rep_id' => $representanteId]);
        return $stmt->fetchAll();
    }

    public static function pendingTotalUsd(): float
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('
            SELECT COALESCE(SUM(GREATEST(cxc.monto_usd - cxc.monto_pagado_usd, 0)), 0)
            FROM cuentas_por_cobrar cxc
            JOIN representantes r ON r.id = cxc.representante_id
            LEFT JOIN alumnos a ON a.id = cxc.alumno_id
            WHERE r.activo = 1
              AND (cxc.alumno_id IS NULL OR a.activo = 1)
              AND cxc.estado IN ("pendiente", "parcial")
        ');
        return round((float) $stmt->fetchColumn(), 2);
    }

    public static function solvencyReport(?int $categoryId = null, ?string $search = null, ?string $status = null): array
    {
        $pdo = Database::getConnection();
        $sql = '
            SELECT a.id AS alumno_id, a.nombre_completo AS alumno_nombre, a.cedula_escolar,
                   c.id AS categoria_id, c.nombre AS categoria_nombre,
                   co.nombre AS condicion_nombre, co.tarifa_usd,
                   r.id AS representante_id, r.cedula AS rep_cedula, r.nombre_completo AS rep_nombre,
                   r.telefono AS rep_telefono, r.saldo_favor_usd,
                   COALESCE(SUM(CASE WHEN cxc.estado IN ("pendiente", "parcial") AND cxc.tipo_cargo = "mensualidad" THEN GREATEST(cxc.monto_usd - cxc.monto_pagado_usd, 0) ELSE 0 END), 0) AS deuda_mensualidad_usd,
                   COALESCE(SUM(CASE WHEN cxc.estado IN ("pendiente", "parcial") AND cxc.tipo_cargo = "inscripcion_anual" THEN GREATEST(cxc.monto_usd - cxc.monto_pagado_usd, 0) ELSE 0 END), 0) AS deuda_inscripcion_usd,
                   COALESCE(SUM(CASE WHEN cxc.estado IN ("pendiente", "parcial") AND cxc.tipo_cargo = "extra_manual" THEN GREATEST(cxc.monto_usd - cxc.monto_pagado_usd, 0) ELSE 0 END), 0) AS deuda_extra_usd,
                   COALESCE(SUM(CASE WHEN cxc.estado IN ("pendiente", "parcial") THEN GREATEST(cxc.monto_usd - cxc.monto_pagado_usd, 0) ELSE 0 END), 0) AS deuda_usd,
                   SUM(CASE WHEN cxc.estado IN ("pendiente", "parcial") AND (cxc.monto_usd - cxc.monto_pagado_usd) > 0.009 THEN 1 ELSE 0 END) AS cuotas_pendientes
            FROM alumnos a
            JOIN categorias c ON c.id = a.categoria_id
            JOIN condiciones co ON co.id = a.condicion_id
            JOIN representantes r ON r.id = a.representante_id
            LEFT JOIN cuentas_por_cobrar cxc ON cxc.alumno_id = a.id
            WHERE a.activo = 1
        ';
        $params = [];
        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND a.categoria_id = :cat_id ';
            $params[':cat_id'] = $categoryId;
        }
        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (a.nombre_completo LIKE :q1 OR r.nombre_completo LIKE :q2 OR r.cedula LIKE :q3 OR a.cedula_escolar LIKE :q4) ';
            $term = '%' . trim($search) . '%';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
            $params[':q4'] = $term;
        }
        $sql .= '
            GROUP BY a.id, a.nombre_completo, a.cedula_escolar,
                     c.id, c.nombre, co.nombre, co.tarifa_usd,
                     r.id, r.cedula, r.nombre_completo, r.telefono, r.saldo_favor_usd
        ';

        if ($status === 'solvente') {
            $sql .= ' HAVING deuda_usd <= 0.009 ';
        } elseif ($status === 'moroso') {
            $sql .= ' HAVING deuda_usd > 0.009 ';
        }

        $sql .= ' ORDER BY deuda_usd DESC, c.orden ASC, a.nombre_completo ASC ';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function openReceivablesDetailed(?int $categoryId = null, ?string $search = null): array
    {
        $pdo = Database::getConnection();
        $sql = '
            SELECT cxc.id, cxc.tipo_cargo, cxc.periodo_anio, cxc.periodo_mes, cxc.concepto,
                   cxc.monto_usd, cxc.monto_pagado_usd,
                   ROUND(GREATEST(cxc.monto_usd - cxc.monto_pagado_usd, 0), 2) AS saldo_usd,
                   cxc.estado, cxc.fecha_emision, cxc.fecha_vencimiento,
                   COALESCE(a.nombre_completo, "General / Representante") AS alumno_nombre,
                   COALESCE(a.cedula_escolar, "—") AS cedula_escolar,
                   COALESCE(c.nombre, "Cargo Extra") AS categoria_nombre,
                   COALESCE(co.nombre, "Cargo Manual") AS condicion_nombre,
                   r.cedula AS rep_cedula, r.nombre_completo AS rep_nombre, r.telefono AS rep_telefono
            FROM cuentas_por_cobrar cxc
            JOIN representantes r ON r.id = cxc.representante_id
            LEFT JOIN alumnos a ON a.id = cxc.alumno_id
            LEFT JOIN categorias c ON c.id = a.categoria_id
            LEFT JOIN condiciones co ON co.id = cxc.condicion_id
            WHERE r.activo = 1
              AND (cxc.alumno_id IS NULL OR a.activo = 1)
              AND cxc.estado IN ("pendiente", "parcial")
              AND (cxc.monto_usd - cxc.monto_pagado_usd) > 0.009
        ';
        $params = [];
        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND a.categoria_id = :cat_id ';
            $params[':cat_id'] = $categoryId;
        }
        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (COALESCE(a.nombre_completo, "") LIKE :q1 OR r.nombre_completo LIKE :q2 OR r.cedula LIKE :q3 OR COALESCE(a.cedula_escolar, "") LIKE :q4 OR cxc.concepto LIKE :q5) ';
            $term = '%' . trim($search) . '%';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
            $params[':q4'] = $term;
            $params[':q5'] = $term;
        }
        $sql .= ' ORDER BY r.nombre_completo ASC, alumno_nombre ASC, cxc.periodo_anio ASC, cxc.periodo_mes ASC ';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function createManualCharge(array $data): array
    {
        return Database::transaction(function (PDO $pdo) use ($data): array {
            $repId = (int) $data['representante_id'];
            $alumnoId = !empty($data['alumno_id']) ? (int) $data['alumno_id'] : null;
            $concepto = trim((string) $data['concepto']);
            $montoUsd = round((float) $data['monto_usd'], 2);
            $fechaEmision = (string) $data['fecha_emision'];
            $fechaVencimiento = (string) $data['fecha_vencimiento'];
            $creadoPor = (int) $data['creado_por'];
            $aplicarCredito = !empty($data['aplicar_saldo_favor']);

            $repStmt = $pdo->prepare('SELECT id, nombre_completo, activo FROM representantes WHERE id = :id LIMIT 1');
            $repStmt->execute([':id' => $repId]);
            $rep = $repStmt->fetch();
            if (!$rep || (int) $rep['activo'] !== 1) {
                throw new RuntimeException('Representante seleccionado no existe o está inactivo.');
            }

            $condicionId = null;
            if ($alumnoId !== null) {
                $alStmt = $pdo->prepare('SELECT id, representante_id, condicion_id, activo FROM alumnos WHERE id = :id LIMIT 1');
                $alStmt->execute([':id' => $alumnoId]);
                $al = $alStmt->fetch();
                if (!$al || (int) $al['representante_id'] !== $repId || (int) $al['activo'] !== 1) {
                    throw new RuntimeException('El alumno seleccionado no pertenece a ese representante o está inactivo.');
                }
                $condicionId = (int) $al['condicion_id'];
            }

            $ts = strtotime($fechaEmision) ?: time();
            $anio = (int) date('Y', $ts);
            $mes = (int) date('n', $ts);

            $stmt = $pdo->prepare('
                INSERT INTO cuentas_por_cobrar (
                    representante_id, alumno_id, condicion_id, creado_por,
                    tipo_cargo, clave_unicidad, periodo_anio, periodo_mes, concepto,
                    monto_usd, monto_pagado_usd, estado, fecha_emision, fecha_vencimiento
                ) VALUES (
                    :rep_id, :alumno_id, :cond_id, :creado_por,
                    "extra_manual", NULL, :anio, :mes, :concepto,
                    :monto, 0.00, "pendiente", :emision, :vencimiento
                )
            ');
            $stmt->execute([
                ':rep_id' => $repId,
                ':alumno_id' => $alumnoId,
                ':cond_id' => $condicionId,
                ':creado_por' => $creadoPor,
                ':anio' => $anio,
                ':mes' => $mes,
                ':concepto' => $concepto,
                ':monto' => $montoUsd,
                ':emision' => $fechaEmision,
                ':vencimiento' => $fechaVencimiento,
            ]);
            $cargoId = (int) $pdo->lastInsertId();

            $creditoAplicado = 0.0;
            if ($aplicarCredito) {
                $creditoAplicado = CreditBalanceService::applyAvailableCreditToChargeInTransaction(
                    $pdo,
                    $repId,
                    $cargoId,
                    $concepto
                );
            }

            return [
                'cargo_id' => $cargoId,
                'rep_nombre' => $rep['nombre_completo'],
                'monto_usd' => $montoUsd,
                'credito_aplicado_usd' => $creditoAplicado,
            ];
        });
    }

    public static function manualChargesList(int $limit = 50): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT cxc.*,
                   r.cedula AS rep_cedula, r.nombre_completo AS rep_nombre,
                   COALESCE(a.nombre_completo, "General / Representante") AS alumno_nombre,
                   COALESCE(c.nombre, "General") AS categoria_nombre,
                   COALESCE(u.nombre, "Sistema") AS creado_por_nombre,
                   ROUND(GREATEST(cxc.monto_usd - cxc.monto_pagado_usd, 0), 2) AS saldo_usd,
                   (SELECT COUNT(*) FROM pago_detalles pd JOIN pagos p ON p.id = pd.pago_id WHERE pd.cuenta_por_cobrar_id = cxc.id AND p.estado IN ("pendiente", "aprobado")) AS pagos_vinculados
            FROM cuentas_por_cobrar cxc
            JOIN representantes r ON r.id = cxc.representante_id
            LEFT JOIN alumnos a ON a.id = cxc.alumno_id
            LEFT JOIN categorias c ON c.id = a.categoria_id
            LEFT JOIN usuarios u ON u.id = cxc.creado_por
            WHERE cxc.tipo_cargo = "extra_manual"
            ORDER BY cxc.id DESC
            LIMIT :lim
        ');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function cancelManualCharge(int $cargoId): void
    {
        Database::transaction(function (PDO $pdo) use ($cargoId): void {
            $stmt = $pdo->prepare('SELECT * FROM cuentas_por_cobrar WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $cargoId]);
            $cargo = $stmt->fetch();

            if (!$cargo || $cargo['tipo_cargo'] !== 'extra_manual') {
                throw new RuntimeException('Cargo manual no encontrado.');
            }
            if ($cargo['estado'] === 'anulado') {
                throw new RuntimeException('Este cargo manual ya fue anulado.');
            }

            $chkStmt = $pdo->prepare('
                SELECT COUNT(*)
                FROM pago_detalles pd
                JOIN pagos p ON p.id = pd.pago_id
                WHERE pd.cuenta_por_cobrar_id = :id AND p.estado IN ("pendiente", "aprobado")
            ');
            $chkStmt->execute([':id' => $cargoId]);
            $hasLinkedPayments = (int) $chkStmt->fetchColumn() > 0;

            if ($hasLinkedPayments || (float) $cargo['monto_pagado_usd'] > 0.009) {
                throw new RuntimeException('No se puede anular/eliminar este cargo manual porque ya posee pagos pendientes o aprobados.');
            }

            $pdo->prepare('UPDATE cuentas_por_cobrar SET estado = "anulado" WHERE id = :id')
                ->execute([':id' => $cargoId]);
        });
    }
}
