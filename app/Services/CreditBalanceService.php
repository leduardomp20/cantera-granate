<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

class CreditBalanceService
{
    public static function creditFromPaymentInTransaction(
        PDO $pdo,
        int $representanteId,
        int $pagoId,
        float $excessUsd,
        string $description
    ): float {
        $amount = round(max(0.0, $excessUsd), 2);
        if ($amount < 0.01) {
            return 0.0;
        }

        $repStmt = $pdo->prepare('SELECT id, saldo_favor_usd FROM representantes WHERE id = :id FOR UPDATE');
        $repStmt->execute([':id' => $representanteId]);
        $rep = $repStmt->fetch();
        if (!$rep) {
            return 0.0;
        }

        $nuevoSaldo = round((float) $rep['saldo_favor_usd'] + $amount, 2);
        $pdo->prepare('UPDATE representantes SET saldo_favor_usd = :saldo WHERE id = :id')
            ->execute([':saldo' => $nuevoSaldo, ':id' => $representanteId]);

        $pdo->prepare('
            INSERT INTO movimientos_saldo_favor (representante_id, tipo, monto_usd, pago_id, cargo_id, descripcion)
            VALUES (:rep_id, "credito", :monto, :pago_id, NULL, :desc)
        ')->execute([
            ':rep_id' => $representanteId,
            ':monto' => $amount,
            ':pago_id' => $pagoId,
            ':desc' => mb_substr($description, 0, 250),
        ]);

        return $amount;
    }

    public static function applyAvailableCreditToChargeInTransaction(
        PDO $pdo,
        int $representanteId,
        int $cargoId,
        string $concepto
    ): float {
        $repStmt = $pdo->prepare('SELECT id, saldo_favor_usd FROM representantes WHERE id = :id FOR UPDATE');
        $repStmt->execute([':id' => $representanteId]);
        $rep = $repStmt->fetch();
        if (!$rep) {
            return 0.0;
        }

        $saldoDisponible = round((float) $rep['saldo_favor_usd'], 2);
        if ($saldoDisponible < 0.01) {
            return 0.0;
        }

        $cxcStmt = $pdo->prepare('SELECT id, monto_usd, monto_pagado_usd, estado FROM cuentas_por_cobrar WHERE id = :id FOR UPDATE');
        $cxcStmt->execute([':id' => $cargoId]);
        $cxc = $cxcStmt->fetch();
        if (!$cxc || !in_array($cxc['estado'], ['pendiente', 'parcial'], true)) {
            return 0.0;
        }

        $pendiente = round((float) $cxc['monto_usd'] - (float) $cxc['monto_pagado_usd'], 2);
        if ($pendiente < 0.01) {
            return 0.0;
        }

        $aplicado = round(min($saldoDisponible, $pendiente), 2);
        if ($aplicado < 0.01) {
            return 0.0;
        }

        $nuevoSaldoRep = round(max(0.0, $saldoDisponible - $aplicado), 2);
        $nuevoPagadoCxc = min((float) $cxc['monto_usd'], round((float) $cxc['monto_pagado_usd'] + $aplicado, 2));
        $restanteCxc = round((float) $cxc['monto_usd'] - $nuevoPagadoCxc, 2);
        $nuevoEstadoCxc = $restanteCxc <= 0.009 ? 'pagado' : 'parcial';

        $pdo->prepare('UPDATE representantes SET saldo_favor_usd = :saldo WHERE id = :id')
            ->execute([':saldo' => $nuevoSaldoRep, ':id' => $representanteId]);

        $pdo->prepare('UPDATE cuentas_por_cobrar SET monto_pagado_usd = :pagado, estado = :estado WHERE id = :id')
            ->execute([
                ':pagado' => $nuevoPagadoCxc,
                ':estado' => $nuevoEstadoCxc,
                ':id' => $cargoId,
            ]);

        $pdo->prepare('
            INSERT INTO movimientos_saldo_favor (representante_id, tipo, monto_usd, pago_id, cargo_id, descripcion)
            VALUES (:rep_id, "debito", :monto, NULL, :cargo_id, :desc)
        ')->execute([
            ':rep_id' => $representanteId,
            ':monto' => $aplicado,
            ':cargo_id' => $cargoId,
            ':desc' => mb_substr('Descuento automático aplicado a: ' . $concepto, 0, 250),
        ]);

        return $aplicado;
    }

    public static function debitForPaymentDetailsInTransaction(
        PDO $pdo,
        int $representanteId,
        int $pagoId,
        float $amountUsd,
        array $validatedDetails
    ): float {
        $amount = round(max(0.0, $amountUsd), 2);
        if ($amount < 0.01) {
            return 0.0;
        }

        $repStmt = $pdo->prepare('SELECT id, saldo_favor_usd FROM representantes WHERE id = :id FOR UPDATE');
        $repStmt->execute([':id' => $representanteId]);
        $rep = $repStmt->fetch();
        if (!$rep) {
            throw new RuntimeException('Representante no encontrado al descontar saldo a favor.');
        }

        $saldoDisponible = round((float) $rep['saldo_favor_usd'], 2);
        if ($amount > ($saldoDisponible + 0.009)) {
            throw new RuntimeException('El monto de saldo a favor supera el crédito disponible del representante.');
        }

        $debitTotal = round(min($amount, $saldoDisponible), 2);
        $nuevoSaldoRep = round(max(0.0, $saldoDisponible - $debitTotal), 2);

        $pdo->prepare('UPDATE representantes SET saldo_favor_usd = :saldo WHERE id = :id')
            ->execute([':saldo' => $nuevoSaldoRep, ':id' => $representanteId]);

        $movStmt = $pdo->prepare('
            INSERT INTO movimientos_saldo_favor (representante_id, tipo, monto_usd, pago_id, cargo_id, descripcion)
            VALUES (:rep_id, "debito", :monto, :pago_id, :cargo_id, :desc)
        ');

        $remainingToLog = $debitTotal;
        $lastCargoId = null;
        foreach ($validatedDetails as $idx => $det) {
            $cargoId = (int) ($det['cuenta_por_cobrar_id'] ?? 0);
            if ($cargoId > 0) {
                $lastCargoId = $cargoId;
            }
            if ($remainingToLog < 0.01) {
                break;
            }
            $detAmt = round((float) ($det['monto_aplicado_usd'] ?? 0), 2);
            $isLast = ($idx === array_key_last($validatedDetails));
            $chunk = $isLast ? $remainingToLog : round(min($remainingToLog, $detAmt), 2);
            if ($chunk < 0.01) {
                continue;
            }
            $concepto = (string) ($det['concepto'] ?? ('Cuota #' . $cargoId));
            $movStmt->execute([
                ':rep_id' => $representanteId,
                ':monto' => $chunk,
                ':pago_id' => $pagoId,
                ':cargo_id' => $cargoId > 0 ? $cargoId : null,
                ':desc' => mb_substr(sprintf('Aplicación de saldo a favor en Caja (pago #%d): %s', $pagoId, $concepto), 0, 250),
            ]);
            $remainingToLog = round(max(0.0, $remainingToLog - $chunk), 2);
        }

        if ($remainingToLog >= 0.01) {
            $movStmt->execute([
                ':rep_id' => $representanteId,
                ':monto' => $remainingToLog,
                ':pago_id' => $pagoId,
                ':cargo_id' => $lastCargoId,
                ':desc' => mb_substr(sprintf('Aplicación de saldo a favor en Caja (pago #%d)', $pagoId), 0, 250),
            ]);
        }

        return $debitTotal;
    }

    public static function totalCreditBalanceUsd(): float
    {
        $pdo = Database::getConnection();
        $val = $pdo->query('SELECT COALESCE(SUM(saldo_favor_usd), 0) FROM representantes WHERE activo = 1')->fetchColumn();
        return round((float) $val, 2);
    }

    public static function recentMovementsByRepresentative(int $representanteId, int $limit = 15): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT m.*, cxc.concepto AS cargo_concepto
            FROM movimientos_saldo_favor m
            LEFT JOIN cuentas_por_cobrar cxc ON cxc.id = m.cargo_id
            WHERE m.representante_id = :rep_id
            ORDER BY m.id DESC
            LIMIT :lim
        ');
        $stmt->bindValue(':rep_id', $representanteId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
