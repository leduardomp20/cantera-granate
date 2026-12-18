<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Helpers;
use App\Models\RegistrationConfig;
use PDO;

class BillingService
{
    public static function generateMonthlyCharges(?int $year = null, ?int $month = null, string $source = 'cron'): array
    {
        $year = $year ?? (int) date('Y');
        $month = $month ?? (int) date('n');

        $monthName = Helpers::monthNameEs($month);
        $emissionDate = sprintf('%04d-%02d-01', $year, $month);
        $dueDate = sprintf('%04d-%02d-05', $year, $month);

        return Database::transaction(function (PDO $pdo) use ($year, $month, $monthName, $emissionDate, $dueDate, $source): array {
            $students = $pdo->query('
                SELECT a.id AS alumno_id, a.representante_id, a.condicion_id, co.nombre AS condicion_nombre, co.tarifa_usd
                FROM alumnos a
                JOIN representantes r ON r.id = a.representante_id
                JOIN condiciones co ON co.id = a.condicion_id
                WHERE a.activo = 1 AND r.activo = 1
                ORDER BY a.id ASC
            ')->fetchAll();

            $checkStmt = $pdo->prepare('
                SELECT id FROM cuentas_por_cobrar
                WHERE clave_unicidad = :clave
                LIMIT 1
            ');

            $insertStmt = $pdo->prepare('
                INSERT INTO cuentas_por_cobrar (
                    representante_id, alumno_id, condicion_id, tipo_cargo, clave_unicidad,
                    periodo_anio, periodo_mes, concepto,
                    monto_usd, monto_pagado_usd, estado, fecha_emision, fecha_vencimiento
                ) VALUES (
                    :rep_id, :alumno_id, :condicion_id, "mensualidad", :clave,
                    :anio, :mes, :concepto,
                    :monto_usd, 0.00, :estado, :emision, :vencimiento
                )
            ');

            $generados = 0;
            $omitidos = 0;
            $exonerados = 0;
            $creditosAplicadosUsd = 0.0;
            $cuotasCubiertasConSaldo = 0;

            foreach ($students as $st) {
                $clave = sprintf('M-%d-%d-%d', (int) $st['alumno_id'], $year, $month);
                $checkStmt->execute([':clave' => $clave]);
                if ($checkStmt->fetchColumn()) {
                    $omitidos++;
                    continue;
                }

                $tarifa = round((float) $st['tarifa_usd'], 2);
                $estado = $tarifa <= 0.009 ? 'exonerado' : 'pendiente';
                $concepto = sprintf('Mensualidad %s %d (%s)', $monthName, $year, $st['condicion_nombre']);

                $insertStmt->execute([
                    ':rep_id' => (int) $st['representante_id'],
                    ':alumno_id' => (int) $st['alumno_id'],
                    ':condicion_id' => (int) $st['condicion_id'],
                    ':clave' => $clave,
                    ':anio' => $year,
                    ':mes' => $month,
                    ':concepto' => $concepto,
                    ':monto_usd' => $tarifa,
                    ':estado' => $estado,
                    ':emision' => $emissionDate,
                    ':vencimiento' => $dueDate,
                ]);
                $cargoId = (int) $pdo->lastInsertId();

                if ($estado === 'exonerado') {
                    $exonerados++;
                } else {
                    $generados++;
                    $aplicado = CreditBalanceService::applyAvailableCreditToChargeInTransaction(
                        $pdo,
                        (int) $st['representante_id'],
                        $cargoId,
                        $concepto
                    );
                    if ($aplicado >= 0.01) {
                        $creditosAplicadosUsd = round($creditosAplicadosUsd + $aplicado, 2);
                        $cuotasCubiertasConSaldo++;
                    }
                }
            }

            $detail = sprintf(
                'Origen: %s | Generados: %d | Exonerados: %d | Omitidos: %d | Saldo a favor descontado: $%s (%d cuota(s))',
                $source,
                $generados,
                $exonerados,
                $omitidos,
                number_format($creditosAplicadosUsd, 2),
                $cuotasCubiertasConSaldo
            );

            $pdo->prepare('
                INSERT INTO cron_logs (tarea, periodo_anio, periodo_mes, generados, omitidos, exonerados, detalle)
                VALUES (:tarea, :anio, :mes, :gen, :omi, :exo, :det)
            ')->execute([
                ':tarea' => 'facturacion_mensual_' . $source,
                ':anio' => $year,
                ':mes' => $month,
                ':gen' => $generados,
                ':omi' => $omitidos,
                ':exo' => $exonerados,
                ':det' => $detail,
            ]);

            return [
                'year' => $year,
                'month' => $month,
                'month_name' => $monthName,
                'generados' => $generados,
                'omitidos' => $omitidos,
                'exonerados' => $exonerados,
                'creditos_aplicados_usd' => $creditosAplicadosUsd,
                'cuotas_con_saldo' => $cuotasCubiertasConSaldo,
                'total_activos' => count($students),
            ];
        });
    }

    public static function generateCurrentMonthForStudent(PDO $pdo, int $alumnoId): void
    {
        $year = (int) date('Y');
        $month = (int) date('n');
        $monthName = Helpers::monthNameEs($month);
        $clave = sprintf('M-%d-%d-%d', $alumnoId, $year, $month);

        $exists = $pdo->prepare('SELECT id FROM cuentas_por_cobrar WHERE clave_unicidad = :clave LIMIT 1');
        $exists->execute([':clave' => $clave]);
        if ($exists->fetchColumn()) {
            return;
        }

        $stStmt = $pdo->prepare('
            SELECT a.id, a.representante_id, a.condicion_id, co.nombre AS condicion_nombre, co.tarifa_usd
            FROM alumnos a
            JOIN condiciones co ON co.id = a.condicion_id
            WHERE a.id = :id
            LIMIT 1
        ');
        $stStmt->execute([':id' => $alumnoId]);
        $student = $stStmt->fetch();
        if (!$student) {
            return;
        }

        $tarifa = round((float) $student['tarifa_usd'], 2);
        $estado = $tarifa <= 0.009 ? 'exonerado' : 'pendiente';
        $concepto = sprintf('Mensualidad %s %d (%s)', $monthName, $year, $student['condicion_nombre']);

        $pdo->prepare('
            INSERT INTO cuentas_por_cobrar (
                representante_id, alumno_id, condicion_id, tipo_cargo, clave_unicidad,
                periodo_anio, periodo_mes, concepto,
                monto_usd, monto_pagado_usd, estado, fecha_emision, fecha_vencimiento
            ) VALUES (
                :rep_id, :alumno_id, :condicion_id, "mensualidad", :clave,
                :anio, :mes, :concepto,
                :monto_usd, 0.00, :estado, :emision, :vencimiento
            )
        ')->execute([
            ':rep_id' => (int) $student['representante_id'],
            ':alumno_id' => $alumnoId,
            ':condicion_id' => (int) $student['condicion_id'],
            ':clave' => $clave,
            ':anio' => $year,
            ':mes' => $month,
            ':concepto' => $concepto,
            ':monto_usd' => $tarifa,
            ':estado' => $estado,
            ':emision' => date('Y-m-d'),
            ':vencimiento' => date('Y-m-t'),
        ]);
        $cargoId = (int) $pdo->lastInsertId();

        if ($estado === 'pendiente') {
            CreditBalanceService::applyAvailableCreditToChargeInTransaction(
                $pdo,
                (int) $student['representante_id'],
                $cargoId,
                $concepto
            );
        }
    }

    public static function generateAnnualRegistrationForStudent(PDO $pdo, int $alumnoId, float $amountUsd, ?int $year = null): bool
    {
        $year = $year ?? (int) date('Y');
        $amount = round(max(0.0, $amountUsd), 2);
        $clave = sprintf('I-%d-%d', $alumnoId, $year);

        $exists = $pdo->prepare('SELECT id FROM cuentas_por_cobrar WHERE clave_unicidad = :clave LIMIT 1');
        $exists->execute([':clave' => $clave]);
        if ($exists->fetchColumn()) {
            return false;
        }

        $stStmt = $pdo->prepare('SELECT id, representante_id, condicion_id FROM alumnos WHERE id = :id LIMIT 1');
        $stStmt->execute([':id' => $alumnoId]);
        $student = $stStmt->fetch();
        if (!$student) {
            return false;
        }

        $estado = $amount <= 0.009 ? 'exonerado' : 'pendiente';
        $concepto = sprintf('Inscripción Anual %d (Pago Único)', $year);

        $pdo->prepare('
            INSERT INTO cuentas_por_cobrar (
                representante_id, alumno_id, condicion_id, tipo_cargo, clave_unicidad,
                periodo_anio, periodo_mes, concepto,
                monto_usd, monto_pagado_usd, estado, fecha_emision, fecha_vencimiento
            ) VALUES (
                :rep_id, :alumno_id, :condicion_id, "inscripcion_anual", :clave,
                :anio, 0, :concepto,
                :monto_usd, 0.00, :estado, :emision, :vencimiento
            )
        ')->execute([
            ':rep_id' => (int) $student['representante_id'],
            ':alumno_id' => $alumnoId,
            ':condicion_id' => (int) $student['condicion_id'],
            ':clave' => $clave,
            ':anio' => $year,
            ':concepto' => $concepto,
            ':monto_usd' => $amount,
            ':estado' => $estado,
            ':emision' => date('Y-m-d'),
            ':vencimiento' => date('Y-m-d', strtotime('+15 days')),
        ]);
        $cargoId = (int) $pdo->lastInsertId();

        if ($estado === 'pendiente') {
            CreditBalanceService::applyAvailableCreditToChargeInTransaction(
                $pdo,
                (int) $student['representante_id'],
                $cargoId,
                $concepto
            );
        }

        return true;
    }

    public static function generateAnnualRegistrationCharges(
        ?int $year = null,
        string $source = 'cron',
        ?float $overrideAmountUsd = null,
        bool $exemptFullScholarship = true
    ): array {
        $year = $year ?? (int) date('Y');
        $regCfg = RegistrationConfig::get();
        $baseAmount = round(max(0.0, $overrideAmountUsd ?? (float) $regCfg['tarifa_inscripcion_usd']), 2);
        $emissionDate = date('Y-m-d');
        $dueDate = date('Y-m-d', strtotime('+15 days'));

        return Database::transaction(function (PDO $pdo) use ($year, $source, $baseAmount, $exemptFullScholarship, $emissionDate, $dueDate): array {
            $students = $pdo->query('
                SELECT a.id AS alumno_id, a.representante_id, a.condicion_id, co.tarifa_usd
                FROM alumnos a
                JOIN representantes r ON r.id = a.representante_id
                JOIN condiciones co ON co.id = a.condicion_id
                WHERE a.activo = 1 AND r.activo = 1
                ORDER BY a.id ASC
            ')->fetchAll();

            $checkStmt = $pdo->prepare('
                SELECT id FROM cuentas_por_cobrar
                WHERE clave_unicidad = :clave
                LIMIT 1
            ');

            $insertStmt = $pdo->prepare('
                INSERT INTO cuentas_por_cobrar (
                    representante_id, alumno_id, condicion_id, tipo_cargo, clave_unicidad,
                    periodo_anio, periodo_mes, concepto,
                    monto_usd, monto_pagado_usd, estado, fecha_emision, fecha_vencimiento
                ) VALUES (
                    :rep_id, :alumno_id, :condicion_id, "inscripcion_anual", :clave,
                    :anio, 0, :concepto,
                    :monto_usd, 0.00, :estado, :emision, :vencimiento
                )
            ');

            $generados = 0;
            $omitidos = 0;
            $exonerados = 0;
            $creditosAplicadosUsd = 0.0;

            foreach ($students as $st) {
                $clave = sprintf('I-%d-%d', (int) $st['alumno_id'], $year);
                $checkStmt->execute([':clave' => $clave]);
                if ($checkStmt->fetchColumn()) {
                    $omitidos++;
                    continue;
                }

                $isScholarship = $exemptFullScholarship && ((float) $st['tarifa_usd'] <= 0.009);
                $cargoUsd = $isScholarship ? 0.00 : $baseAmount;
                $estado = $cargoUsd <= 0.009 ? 'exonerado' : 'pendiente';
                $concepto = sprintf('Inscripción Anual %d (Renovación Anual)', $year);

                $insertStmt->execute([
                    ':rep_id' => (int) $st['representante_id'],
                    ':alumno_id' => (int) $st['alumno_id'],
                    ':condicion_id' => (int) $st['condicion_id'],
                    ':clave' => $clave,
                    ':anio' => $year,
                    ':concepto' => $concepto,
                    ':monto_usd' => $cargoUsd,
                    ':estado' => $estado,
                    ':emision' => $emissionDate,
                    ':vencimiento' => $dueDate,
                ]);
                $cargoId = (int) $pdo->lastInsertId();

                if ($estado === 'exonerado') {
                    $exonerados++;
                } else {
                    $generados++;
                    $aplicado = CreditBalanceService::applyAvailableCreditToChargeInTransaction(
                        $pdo,
                        (int) $st['representante_id'],
                        $cargoId,
                        $concepto
                    );
                    $creditosAplicadosUsd = round($creditosAplicadosUsd + $aplicado, 2);
                }
            }

            $detail = sprintf(
                'Renovación Inscripción Anual %d (%s) | Tarifa: $%s | Generados: %d | Exonerados: %d | Omitidos: %d | Saldo a favor descontado: $%s',
                $year,
                $source,
                number_format($baseAmount, 2),
                $generados,
                $exonerados,
                $omitidos,
                number_format($creditosAplicadosUsd, 2)
            );

            $pdo->prepare('
                INSERT INTO cron_logs (tarea, periodo_anio, periodo_mes, generados, omitidos, exonerados, detalle)
                VALUES (:tarea, :anio, 0, :gen, :omi, :exo, :det)
            ')->execute([
                ':tarea' => 'inscripcion_anual_' . $source,
                ':anio' => $year,
                ':gen' => $generados,
                ':omi' => $omitidos,
                ':exo' => $exonerados,
                ':det' => $detail,
            ]);

            return [
                'year' => $year,
                'tarifa_usd' => $baseAmount,
                'generados' => $generados,
                'omitidos' => $omitidos,
                'exonerados' => $exonerados,
                'creditos_aplicados_usd' => $creditosAplicadosUsd,
                'total_activos' => count($students),
            ];
        });
    }

    public static function recentLogs(int $limit = 15): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM cron_logs ORDER BY id DESC LIMIT :lim');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
