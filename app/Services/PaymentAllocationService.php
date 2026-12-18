<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Helpers;
use App\Core\Validator;
use App\Models\ExchangeRate;
use App\Models\Payment;
use App\Models\Representative;
use PDO;
use PDOException;
use RuntimeException;

class PaymentAllocationService
{
    public const ELECTRONIC_METHODS = ['pago_movil', 'transferencia'];
    public const PORTAL_METHODS = ['pago_movil', 'transferencia', 'efectivo_usd'];
    public const CASHIER_METHODS = ['efectivo_usd', 'efectivo_bs', 'pago_movil', 'transferencia', 'saldo_favor'];

    public static function submitPortalPayment(array $input, array $file): array
    {
        $repId = (int) ($input['representante_id'] ?? 0);
        $rep = Representative::findById($repId);
        if (!$rep || (int) $rep['activo'] !== 1) {
            throw new RuntimeException('Representante no válido o inactivo.');
        }

        $metodo = (string) ($input['metodo_pago'] ?? '');
        if (!in_array($metodo, self::PORTAL_METHODS, true)) {
            throw new RuntimeException('Seleccione un método de pago válido.');
        }

        $isElectronic = in_array($metodo, self::ELECTRONIC_METHODS, true);
        $bancoEmisor = Validator::requiredString($input['banco_emisor'] ?? '', 2, 100);
        $referencia = null;
        $referenciaActiva = null;

        if ($isElectronic) {
            $referencia = Validator::referenceSixDigits($input['referencia'] ?? '');
            if (!$referencia) {
                throw new RuntimeException('Debe ingresar exactamente los últimos 6 dígitos numéricos de la referencia.');
            }
            if (Payment::referenceExists($referencia)) {
                throw new RuntimeException("La referencia {$referencia} ya se encuentra registrada en otro pago.");
            }
            $referenciaActiva = $referencia;

            if (!$bancoEmisor) {
                throw new RuntimeException('Indique el banco emisor de la operación.');
            }
        } else {
            $bancoEmisor = $bancoEmisor ?: 'Taquilla / Efectivo';
        }

        $email = Validator::email($input['email_notificacion'] ?? ($rep['email'] ?? ''));
        if (!$email) {
            throw new RuntimeException('Ingrese un correo electrónico válido para recibir su recibo.');
        }

        $fechaPago = Validator::dateYmd($input['fecha_pago'] ?? date('Y-m-d')) ?? date('Y-m-d');
        $moneda = ($metodo === 'efectivo_usd') ? 'USD' : 'BS';
        $tasa = ExchangeRate::currentValue();

        $items = self::parseAllocationItems($input['items'] ?? []);
        if (empty($items)) {
            throw new RuntimeException('Debe seleccionar al menos un hijo/cuota con un monto mayor a cero.');
        }

        $totalAplicadoUsd = round(array_sum(array_column($items, 'monto_usd')), 2);

        if ($moneda === 'BS') {
            $montoBs = Validator::positiveDecimal($input['monto_pagado'] ?? null, 0.01);
            if ($montoBs === null) {
                throw new RuntimeException('Ingrese el monto total pagado en Bolívares.');
            }
            $montoBs = round($montoBs, 2);
            $montoUsd = round($montoBs / $tasa, 2);
        } else {
            $montoUsd = Validator::positiveDecimal($input['monto_pagado'] ?? null, 0.01);
            if ($montoUsd === null) {
                throw new RuntimeException('Ingrese el monto total pagado en Dólares (USD).');
            }
            $montoUsd = round($montoUsd, 2);
            $montoBs = round($montoUsd * $tasa, 2);
        }

        if ($montoUsd < ($totalAplicadoUsd - 0.15)) {
            throw new RuntimeException(sprintf(
                'El monto pagado (%s) es menor al total seleccionado entre las cuotas (%s). Ajuste los montos o distribuya como abono.',
                Helpers::formatUsd($montoUsd),
                Helpers::formatUsd($totalAplicadoUsd)
            ));
        }

        $excedenteFavorUsd = ($montoUsd > ($totalAplicadoUsd + 0.04))
            ? round($montoUsd - $totalAplicadoUsd, 2)
            : 0.00;

        // Guardar archivo validado antes de la transaccion; si falla BD se elimina
        $storedFile = FileUploadService::storeProof($file);

        try {
            $pagoId = Database::transaction(function (PDO $pdo) use (
                $repId, $metodo, $bancoEmisor, $referencia, $referenciaActiva,
                $moneda, $tasa, $montoBs, $montoUsd, $excedenteFavorUsd, $email, $storedFile,
                $fechaPago, $items, $input
            ): int {
                $validatedDetails = self::validateItemsAgainstReceivables($pdo, $repId, $items, $tasa);

                $stmt = $pdo->prepare('
                    INSERT INTO pagos (
                        representante_id, origen, metodo_pago, banco_emisor, referencia, referencia_activa,
                        moneda_pago, tasa_aplicada, monto_bs, monto_usd, excedente_favor_usd, email_notificacion,
                        comprobante_path, comprobante_mime, observaciones, estado, fecha_pago
                    ) VALUES (
                        :rep_id, "portal", :metodo, :banco, :ref, :ref_act,
                        :moneda, :tasa, :monto_bs, :monto_usd, :excedente, :email,
                        :path, :mime, :obs, "pendiente", :fecha_pago
                    )
                ');
                $stmt->execute([
                    ':rep_id' => $repId,
                    ':metodo' => $metodo,
                    ':banco' => $bancoEmisor,
                    ':ref' => $referencia,
                    ':ref_act' => $referenciaActiva,
                    ':moneda' => $moneda,
                    ':tasa' => $tasa,
                    ':monto_bs' => $montoBs,
                    ':monto_usd' => $montoUsd,
                    ':excedente' => $excedenteFavorUsd,
                    ':email' => $email,
                    ':path' => $storedFile['filename'],
                    ':mime' => $storedFile['mime'],
                    ':obs' => Validator::requiredString($input['observaciones'] ?? '', 1, 500),
                    ':fecha_pago' => $fechaPago,
                ]);
                $newPagoId = (int) $pdo->lastInsertId();

                self::insertPaymentDetails($pdo, $newPagoId, $validatedDetails);

                // Actualizar correo del representante si no tenia uno registrado
                $pdo->prepare('UPDATE representantes SET email = COALESCE(email, :email) WHERE id = :id')
                    ->execute([':email' => $email, ':id' => $repId]);

                return $newPagoId;
            });
        } catch (PDOException $e) {
            self::removeUploadedFileQuietly($storedFile['filename']);
            if ($e->getCode() === '23000') {
                throw new RuntimeException('La referencia bancaria ingresada ya fue reportada en otro pago.');
            }
            throw $e;
        } catch (\Throwable $e) {
            self::removeUploadedFileQuietly($storedFile['filename']);
            throw $e;
        }

        return [
            'pago_id' => $pagoId,
            'monto_usd' => $montoUsd,
            'monto_bs' => $montoBs,
            'tasa' => $tasa,
            'excedente_favor_usd' => $excedenteFavorUsd,
        ];
    }

    public static function approvePayment(int $pagoId, int $adminUserId): array
    {
        $reciboId = Database::transaction(function (PDO $pdo) use ($pagoId, $adminUserId): int {
            $stmt = $pdo->prepare('SELECT * FROM pagos WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $pagoId]);
            $pago = $stmt->fetch();

            if (!$pago) {
                throw new RuntimeException('Pago no encontrado.');
            }
            if ($pago['estado'] !== 'pendiente') {
                throw new RuntimeException('Este pago ya fue procesado anteriormente (' . $pago['estado'] . ').');
            }

            $detStmt = $pdo->prepare('SELECT * FROM pago_detalles WHERE pago_id = :pago_id ORDER BY id ASC');
            $detStmt->execute([':pago_id' => $pagoId]);
            $detalles = $detStmt->fetchAll();

            if (empty($detalles)) {
                throw new RuntimeException('El pago no posee cuotas detalladas.');
            }

            $totalAplicadoPagoUsd = 0.0;
            foreach ($detalles as $det) {
                $cxcId = (int) $det['cuenta_por_cobrar_id'];
                $aplicadoUsd = round((float) $det['monto_aplicado_usd'], 2);
                $totalAplicadoPagoUsd += $aplicadoUsd;

                $cxcStmt = $pdo->prepare('SELECT * FROM cuentas_por_cobrar WHERE id = :id FOR UPDATE');
                $cxcStmt->execute([':id' => $cxcId]);
                $cxc = $cxcStmt->fetch();

                if (!$cxc) {
                    throw new RuntimeException("Cuenta por cobrar #{$cxcId} no existe.");
                }
                if (!in_array($cxc['estado'], ['pendiente', 'parcial'], true)) {
                    throw new RuntimeException("La cuota \"{$cxc['concepto']}\" ya se encuentra en estado {$cxc['estado']}.");
                }

                $saldoActual = round((float) $cxc['monto_usd'] - (float) $cxc['monto_pagado_usd'], 2);
                if ($aplicadoUsd > ($saldoActual + 0.02)) {
                    throw new RuntimeException(sprintf(
                        'El monto aplicado (%s) supera el saldo pendiente actual (%s) de la cuota "%s".',
                        Helpers::formatUsd($aplicadoUsd),
                        Helpers::formatUsd($saldoActual),
                        $cxc['concepto']
                    ));
                }

                $nuevoPagado = min((float) $cxc['monto_usd'], round((float) $cxc['monto_pagado_usd'] + $aplicadoUsd, 2));
                $restante = round((float) $cxc['monto_usd'] - $nuevoPagado, 2);
                $nuevoEstado = $restante <= 0.009 ? 'pagado' : 'parcial';

                $pdo->prepare('
                    UPDATE cuentas_por_cobrar
                    SET monto_pagado_usd = :pagado, estado = :estado
                    WHERE id = :id
                ')->execute([
                    ':pagado' => $nuevoPagado,
                    ':estado' => $nuevoEstado,
                    ':id' => $cxcId,
                ]);
            }

            $excedenteUsd = round((float) ($pago['excedente_favor_usd'] ?? 0), 2);
            if ($excedenteUsd < 0.01 && (float) $pago['monto_usd'] > ($totalAplicadoPagoUsd + 0.04)) {
                $excedenteUsd = round((float) $pago['monto_usd'] - $totalAplicadoPagoUsd, 2);
            }

            $pdo->prepare('
                UPDATE pagos
                SET estado = "aprobado",
                    excedente_favor_usd = :excedente,
                    usuario_verifico_id = :admin_id,
                    fecha_verificacion = NOW()
                WHERE id = :id
            ')->execute([
                ':excedente' => $excedenteUsd,
                ':admin_id' => $adminUserId,
                ':id' => $pagoId,
            ]);

            if ($excedenteUsd >= 0.01) {
                CreditBalanceService::creditFromPaymentInTransaction(
                    $pdo,
                    (int) $pago['representante_id'],
                    $pagoId,
                    $excedenteUsd,
                    sprintf('Excedente acreditado en aprobación del pago #%d', $pagoId)
                );
            }

            return ReceiptService::createReceiptRecordInTransaction($pdo, $pagoId);
        });

        return ReceiptService::finalizeAndSend($reciboId);
    }

    public static function rejectPayment(int $pagoId, int $adminUserId, string $reason): void
    {
        $cleanReason = Validator::requiredString($reason, 3, 255);
        if (!$cleanReason) {
            throw new RuntimeException('Debe indicar un motivo de rechazo claro (mínimo 3 caracteres).');
        }

        $pagoData = Database::transaction(function (PDO $pdo) use ($pagoId, $adminUserId, $cleanReason): array {
            $stmt = $pdo->prepare('
                SELECT p.*, r.nombre_completo AS rep_nombre, r.email AS rep_email
                FROM pagos p
                JOIN representantes r ON r.id = p.representante_id
                WHERE p.id = :id
                FOR UPDATE
            ');
            $stmt->execute([':id' => $pagoId]);
            $pago = $stmt->fetch();

            if (!$pago) {
                throw new RuntimeException('Pago no encontrado.');
            }
            if ($pago['estado'] !== 'pendiente') {
                throw new RuntimeException('Solo se pueden rechazar pagos en estado pendiente.');
            }

            $pdo->prepare('
                UPDATE pagos
                SET estado = "rechazado",
                    referencia_activa = NULL,
                    motivo_rechazo = :motivo,
                    usuario_verifico_id = :admin_id,
                    fecha_verificacion = NOW()
                WHERE id = :id
            ')->execute([
                ':motivo' => $cleanReason,
                ':admin_id' => $adminUserId,
                ':id' => $pagoId,
            ]);

            return $pago;
        });

        $recipientEmail = $pagoData['email_notificacion'] ?: $pagoData['rep_email'];
        if ($recipientEmail) {
            ReceiptService::sendRejectionEmail($pagoData, $cleanReason, (string) $recipientEmail);
        }
    }

    public static function registerCashierPayment(array $input, int $adminUserId): array
    {
        $repId = (int) ($input['representante_id'] ?? 0);
        $rep = Representative::findById($repId);
        if (!$rep || (int) $rep['activo'] !== 1) {
            throw new RuntimeException('Representante no válido o inactivo.');
        }

        $metodo = (string) ($input['metodo_pago'] ?? '');
        if (!in_array($metodo, self::CASHIER_METHODS, true)) {
            throw new RuntimeException('Seleccione un método de pago válido.');
        }

        $items = self::parseAllocationItems($input['items'] ?? []);
        if (empty($items)) {
            throw new RuntimeException('Seleccione al menos una cuota para aplicar el pago en caja.');
        }

        $totalAplicadoUsd = round(array_sum(array_column($items, 'monto_usd')), 2);
        $repSaldoFavor = round((float) ($rep['saldo_favor_usd'] ?? 0), 2);
        $usarSaldoFavor = filter_var($input['usar_saldo_favor'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $creditRequested = Validator::nonNegativeDecimal($input['monto_saldo_favor_usd'] ?? 0, 99999.99) ?? 0.0;

        if ($metodo === 'saldo_favor') {
            if (($repSaldoFavor + 0.009) < $totalAplicadoUsd) {
                throw new RuntimeException('El saldo a favor disponible no cubre el 100% del total seleccionado. Seleccione otro método y active "Usar Saldo a Favor" para un pago mixto.');
            }
            $creditToUseUsd = $totalAplicadoUsd;
        } elseif ($usarSaldoFavor || $creditRequested >= 0.01) {
            if ($creditRequested <= 0.0) {
                $creditRequested = min($repSaldoFavor, $totalAplicadoUsd);
            }
            if ($creditRequested > ($repSaldoFavor + 0.009)) {
                throw new RuntimeException('El monto de saldo a favor ingresado supera el disponible (' . Helpers::formatUsd($repSaldoFavor) . ').');
            }
            $creditToUseUsd = round(min($creditRequested, $totalAplicadoUsd, $repSaldoFavor), 2);
        } else {
            $creditToUseUsd = 0.00;
        }

        $restanteCajaUsd = round(max(0.0, $totalAplicadoUsd - $creditToUseUsd), 2);
        $tasa = ExchangeRate::currentValue();
        $fechaPago = Validator::dateYmd($input['fecha_pago'] ?? date('Y-m-d')) ?? date('Y-m-d');
        $email = Validator::email($input['email_notificacion'] ?? ($rep['email'] ?? ''));

        $referencia = null;
        $referenciaActiva = null;

        if ($creditToUseUsd >= 0.01 && $restanteCajaUsd <= 0.009) {
            $metodo = 'saldo_favor';
            $moneda = 'USD';
            $bancoEmisor = 'Saldo a Favor del Representante';
            $montoUsd = $creditToUseUsd;
            $montoBs = round($creditToUseUsd * $tasa, 2);
            $excedenteFavorUsd = 0.00;
        } else {
            if ($metodo === 'saldo_favor') {
                throw new RuntimeException('Seleccione un método de pago en caja para cubrir el saldo restante.');
            }
            $isElectronic = in_array($metodo, self::ELECTRONIC_METHODS, true);
            $bancoEmisor = Validator::requiredString($input['banco_emisor'] ?? '', 2, 100);

            if ($isElectronic) {
                $referencia = Validator::referenceSixDigits($input['referencia'] ?? '');
                if (!$referencia) {
                    throw new RuntimeException('Los pagos electrónicos requieren los últimos 6 dígitos de referencia.');
                }
                if (Payment::referenceExists($referencia)) {
                    throw new RuntimeException("La referencia {$referencia} ya está registrada en el sistema.");
                }
                $referenciaActiva = $referencia;
                $bancoEmisor = $bancoEmisor ?: 'Banco Nacional';
            } else {
                $bancoEmisor = $bancoEmisor ?: 'Caja / Taquilla Cantera Granate';
            }

            $moneda = ($metodo === 'efectivo_usd') ? 'USD' : 'BS';
            if ($moneda === 'USD') {
                $cashUsd = Validator::positiveDecimal($input['monto_pagado'] ?? $restanteCajaUsd, 0.01);
                if ($cashUsd === null) {
                    throw new RuntimeException('Ingrese el monto recibido en caja mayor a cero.');
                }
                $cashUsd = round((float) $cashUsd, 2);
                $cashBs = round($cashUsd * $tasa, 2);
            } else {
                $cashBs = Validator::positiveDecimal($input['monto_pagado'] ?? ($restanteCajaUsd * $tasa), 0.01);
                if ($cashBs === null) {
                    throw new RuntimeException('Ingrese el monto recibido en bolívares mayor a cero.');
                }
                $cashBs = round((float) $cashBs, 2);
                $cashUsd = round($cashBs / $tasa, 2);
            }

            if ($cashUsd < ($restanteCajaUsd - 0.15)) {
                throw new RuntimeException($creditToUseUsd >= 0.01
                    ? 'El monto recibido en caja es menor al saldo pendiente tras aplicar el saldo a favor.'
                    : 'El monto recibido es menor al total asignado a las cuotas seleccionadas.');
            }

            $excedenteFavorUsd = ($cashUsd > ($restanteCajaUsd + 0.04))
                ? round($cashUsd - $restanteCajaUsd, 2)
                : 0.00;
            $montoUsd = round($creditToUseUsd + $cashUsd, 2);
            $montoBs = ($moneda === 'USD')
                ? round($montoUsd * $tasa, 2)
                : round($cashBs + round($creditToUseUsd * $tasa, 2), 2);
        }

        try {
            $txData = Database::transaction(function (PDO $pdo) use (
                $repId, $adminUserId, $metodo, $bancoEmisor, $referencia, $referenciaActiva,
                $moneda, $tasa, $montoBs, $montoUsd, $creditToUseUsd, $excedenteFavorUsd, $email, $fechaPago, $items, $input
            ): array {
                $validatedDetails = self::validateItemsAgainstReceivables($pdo, $repId, $items, $tasa);

                $stmt = $pdo->prepare('
                    INSERT INTO pagos (
                        representante_id, usuario_registro_id, usuario_verifico_id,
                        origen, metodo_pago, banco_emisor, referencia, referencia_activa,
                        moneda_pago, tasa_aplicada, monto_bs, monto_usd, saldo_favor_aplicado_usd, excedente_favor_usd, email_notificacion,
                        observaciones, estado, fecha_pago, fecha_verificacion
                    ) VALUES (
                        :rep_id, :reg_id, :ver_id,
                        "caja", :metodo, :banco, :ref, :ref_act,
                        :moneda, :tasa, :monto_bs, :monto_usd, :saldo_favor_aplicado, :excedente, :email,
                        :obs, "aprobado", :fecha_pago, NOW()
                    )
                ');
                $stmt->execute([
                    ':rep_id' => $repId,
                    ':reg_id' => $adminUserId,
                    ':ver_id' => $adminUserId,
                    ':metodo' => $metodo,
                    ':banco' => $bancoEmisor,
                    ':ref' => $referencia,
                    ':ref_act' => $referenciaActiva,
                    ':moneda' => $moneda,
                    ':tasa' => $tasa,
                    ':monto_bs' => $montoBs,
                    ':monto_usd' => $montoUsd,
                    ':saldo_favor_aplicado' => $creditToUseUsd,
                    ':excedente' => $excedenteFavorUsd,
                    ':email' => $email,
                    ':obs' => Validator::requiredString($input['observaciones'] ?? '', 1, 500),
                    ':fecha_pago' => $fechaPago,
                ]);
                $pagoId = (int) $pdo->lastInsertId();

                self::insertPaymentDetails($pdo, $pagoId, $validatedDetails);

                // Aplicar directamente sobre cuentas_por_cobrar
                foreach ($validatedDetails as $det) {
                    $cxcId = (int) $det['cuenta_por_cobrar_id'];
                    $nuevoPagado = min((float) $det['cuota_total_usd'], round((float) $det['cuota_pagado_usd'] + (float) $det['monto_aplicado_usd'], 2));
                    $restante = round((float) $det['cuota_total_usd'] - $nuevoPagado, 2);
                    $nuevoEstado = $restante <= 0.009 ? 'pagado' : 'parcial';

                    $pdo->prepare('
                        UPDATE cuentas_por_cobrar
                        SET monto_pagado_usd = :pagado, estado = :estado
                        WHERE id = :id
                    ')->execute([
                        ':pagado' => $nuevoPagado,
                        ':estado' => $nuevoEstado,
                        ':id' => $cxcId,
                    ]);
                }

                if ($creditToUseUsd >= 0.01) {
                    CreditBalanceService::debitForPaymentDetailsInTransaction(
                        $pdo,
                        $repId,
                        $pagoId,
                        $creditToUseUsd,
                        $validatedDetails
                    );
                }

                if ($excedenteFavorUsd >= 0.01) {
                    CreditBalanceService::creditFromPaymentInTransaction(
                        $pdo,
                        $repId,
                        $pagoId,
                        $excedenteFavorUsd,
                        sprintf('Excedente acreditado en Caja Manual (pago #%d)', $pagoId)
                    );
                }

                $reciboId = ReceiptService::createReceiptRecordInTransaction($pdo, $pagoId);
                $remStmt = $pdo->prepare('SELECT saldo_favor_usd FROM representantes WHERE id = :id');
                $remStmt->execute([':id' => $repId]);

                return [
                    'recibo_id' => $reciboId,
                    'saldo_favor_restante_usd' => round((float) $remStmt->fetchColumn(), 2),
                ];
            });
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('La referencia bancaria ingresada ya existe en el sistema.');
            }
            throw $e;
        }

        $result = ReceiptService::finalizeAndSend((int) $txData['recibo_id']);
        $result['saldo_favor_aplicado_usd'] = $creditToUseUsd;
        $result['saldo_favor_restante_usd'] = $txData['saldo_favor_restante_usd'];
        return $result;
    }

    private static function parseAllocationItems(mixed $rawItems): array
    {
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            $rawItems = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($rawItems)) {
            return [];
        }

        $parsed = [];
        foreach ($rawItems as $item) {
            if (!is_array($item)) {
                continue;
            }
            $cxcId = (int) ($item['cuenta_por_cobrar_id'] ?? 0);
            $montoUsd = Validator::positiveDecimal($item['monto_usd'] ?? null, 0.01);
            if ($cxcId > 0 && $montoUsd !== null) {
                $montoUsd = round($montoUsd, 2);
                if (isset($parsed[$cxcId])) {
                    $parsed[$cxcId]['monto_usd'] = round($parsed[$cxcId]['monto_usd'] + $montoUsd, 2);
                } else {
                    $parsed[$cxcId] = [
                        'cuenta_por_cobrar_id' => $cxcId,
                        'monto_usd' => $montoUsd,
                    ];
                }
            }
        }
        return array_values($parsed);
    }

    private static function validateItemsAgainstReceivables(PDO $pdo, int $repId, array $items, float $tasa): array
    {
        $details = [];
        foreach ($items as $item) {
            $cxcId = (int) $item['cuenta_por_cobrar_id'];
            $aplicadoUsd = round((float) $item['monto_usd'], 2);

            $stmt = $pdo->prepare('
                SELECT cxc.*, COALESCE(a.activo, 1) AS alumno_activo,
                       COALESCE(a.nombre_completo, "General / Representante") AS alumno_nombre
                FROM cuentas_por_cobrar cxc
                LEFT JOIN alumnos a ON a.id = cxc.alumno_id
                WHERE cxc.id = :id
                FOR UPDATE
            ');
            $stmt->execute([':id' => $cxcId]);
            $cxc = $stmt->fetch();

            if (!$cxc || (int) $cxc['representante_id'] !== $repId || ($cxc['alumno_id'] !== null && (int) $cxc['alumno_activo'] !== 1)) {
                throw new RuntimeException('Una de las cuotas o cargos seleccionados no pertenece a este representante.');
            }
            if (!in_array($cxc['estado'], ['pendiente', 'parcial'], true)) {
                throw new RuntimeException("El cargo \"{$cxc['concepto']}\" de {$cxc['alumno_nombre']} ya no está pendiente.");
            }

            $saldoUsd = round((float) $cxc['monto_usd'] - (float) $cxc['monto_pagado_usd'], 2);
            if ($aplicadoUsd > ($saldoUsd + 0.02)) {
                throw new RuntimeException(sprintf(
                    'El monto asignado a %s (%s) supera el saldo pendiente (%s).',
                    $cxc['alumno_nombre'],
                    Helpers::formatUsd($aplicadoUsd),
                    Helpers::formatUsd($saldoUsd)
                ));
            }

            $aplicadoFinalUsd = min($saldoUsd, $aplicadoUsd);
            $esAbono = ($saldoUsd - $aplicadoFinalUsd) > 0.009 ? 1 : 0;

            $details[] = [
                'cuenta_por_cobrar_id' => $cxcId,
                'alumno_id' => $cxc['alumno_id'] !== null ? (int) $cxc['alumno_id'] : null,
                'concepto' => (string) $cxc['concepto'],
                'monto_aplicado_usd' => $aplicadoFinalUsd,
                'monto_aplicado_bs' => round($aplicadoFinalUsd * $tasa, 2),
                'es_abono' => $esAbono,
                'cuota_total_usd' => (float) $cxc['monto_usd'],
                'cuota_pagado_usd' => (float) $cxc['monto_pagado_usd'],
            ];
        }
        return $details;
    }

    private static function insertPaymentDetails(PDO $pdo, int $pagoId, array $details): void
    {
        $stmt = $pdo->prepare('
            INSERT INTO pago_detalles (
                pago_id, cuenta_por_cobrar_id, alumno_id, monto_aplicado_usd, monto_aplicado_bs, es_abono
            ) VALUES (
                :pago_id, :cxc_id, :alumno_id, :usd, :bs, :es_abono
            )
        ');

        foreach ($details as $det) {
            $stmt->execute([
                ':pago_id' => $pagoId,
                ':cxc_id' => $det['cuenta_por_cobrar_id'],
                ':alumno_id' => $det['alumno_id'],
                ':usd' => $det['monto_aplicado_usd'],
                ':bs' => $det['monto_aplicado_bs'],
                ':es_abono' => $det['es_abono'],
            ]);
        }
    }

    private static function removeUploadedFileQuietly(?string $filename): void
    {
        if (!$filename) {
            return;
        }
        $uploadDir = rtrim((string) Helpers::config('paths.uploads_comprobantes', dirname(__DIR__, 2) . '/uploads/comprobantes'), '/\\');
        $path = $uploadDir . DIRECTORY_SEPARATOR . basename($filename);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
