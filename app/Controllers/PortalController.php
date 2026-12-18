<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Models\BankConfig;
use App\Models\ExchangeRate;
use App\Models\PaymentDetail;
use App\Models\Receipt;
use App\Models\Receivable;
use App\Models\Representative;
use App\Models\Student;
use App\Services\PaymentAllocationService;

class PortalController extends Controller
{
    public function index(): void
    {
        $currentRate = ExchangeRate::current();
        $bankConfig = BankConfig::get();

        $this->render('portal/index', [
            'title' => 'Portal de Pagos — Cantera Granate Carabobo FC',
            'currentRate' => $currentRate,
            'bankConfig' => $bankConfig,
        ], 'public');
    }

    public function lookupCedula(): void
    {
        $cedula = Validator::cedula($_GET['cedula'] ?? '');
        if (!$cedula) {
            $this->json([
                'ok' => false,
                'message' => 'Ingrese un número de cédula válido (ej. V-16450890).',
            ], 422);
        }

        $rep = Representative::findByCedula($cedula);
        if (!$rep || (int) $rep['activo'] !== 1) {
            $this->json([
                'ok' => false,
                'message' => "La cédula {$cedula} no se encuentra registrada en Cantera Granate Carabobo FC. Contacte a la administración para formalizar su inscripción.",
            ], 404);
        }

        $students = Student::byRepresentative((int) $rep['id'], true);
        if (empty($students)) {
            $this->json([
                'ok' => false,
                'message' => 'El representante no posee alumnos activos inscritos actualmente.',
            ], 404);
        }

        $pending = Receivable::pendingByRepresentative((int) $rep['id']);
        $pendingByStudent = [];
        $generalCharges = [];
        foreach ($pending as $row) {
            $item = [
                'id' => (int) $row['id'],
                'tipo_cargo' => $row['tipo_cargo'] ?? 'mensualidad',
                'concepto' => $row['concepto'],
                'periodo_anio' => (int) $row['periodo_anio'],
                'periodo_mes' => (int) $row['periodo_mes'],
                'monto_usd' => (float) $row['monto_usd'],
                'monto_pagado_usd' => (float) $row['monto_pagado_usd'],
                'saldo_usd' => (float) $row['saldo_usd'],
                'monto_en_revision_usd' => (float) $row['monto_en_revision_usd'],
                'estado' => $row['estado'],
            ];
            if ($row['alumno_id'] === null) {
                $generalCharges[] = $item;
            } else {
                $pendingByStudent[(int) $row['alumno_id']][] = $item;
            }
        }

        $rate = ExchangeRate::currentValue();
        $children = array_map(static function (array $s) use ($pendingByStudent, $rate): array {
            $cuotas = $pendingByStudent[(int) $s['id']] ?? [];
            $deudaUsd = round(array_sum(array_column($cuotas, 'saldo_usd')), 2);
            return [
                'id' => (int) $s['id'],
                'nombre_completo' => $s['nombre_completo'],
                'cedula_escolar' => $s['cedula_escolar'],
                'categoria_nombre' => $s['categoria_nombre'],
                'condicion_nombre' => $s['condicion_nombre'],
                'tarifa_usd' => (float) $s['tarifa_usd'],
                'deuda_usd' => $deudaUsd,
                'deuda_bs' => round($deudaUsd * $rate, 2),
                'cuotas' => $cuotas,
            ];
        }, $students);

        $deudaBrutaUsd = round(
            array_sum(array_column($children, 'deuda_usd')) + array_sum(array_column($generalCharges, 'saldo_usd')),
            2
        );
        $saldoFavorUsd = round((float) ($rep['saldo_favor_usd'] ?? 0), 2);
        $saldoNetoUsd = round(max(0.0, $deudaBrutaUsd - $saldoFavorUsd), 2);

        $this->json([
            'ok' => true,
            'tasa' => $rate,
            'representante' => [
                'id' => (int) $rep['id'],
                'cedula' => $rep['cedula'],
                'nombre_completo' => $rep['nombre_completo'],
                'telefono' => $rep['telefono'],
                'email' => $rep['email'] ?? '',
                'saldo_favor_usd' => $saldoFavorUsd,
                'saldo_favor_bs' => round($saldoFavorUsd * $rate, 2),
                'deuda_bruta_usd' => $deudaBrutaUsd,
                'saldo_neto_usd' => $saldoNetoUsd,
                'saldo_neto_bs' => round($saldoNetoUsd * $rate, 2),
            ],
            'hijos' => $children,
            'cargos_generales' => $generalCharges,
        ]);
    }

    public function submitPayment(): void
    {
        $this->requireCsrf(true);

        if (!isset($_FILES['comprobante'])) {
            $this->json([
                'ok' => false,
                'message' => 'Debe adjuntar el comprobante de pago (JPG, PNG o PDF).',
            ], 422);
        }

        try {
            $result = PaymentAllocationService::submitPortalPayment($_POST, $_FILES['comprobante']);
            $this->json([
                'ok' => true,
                'message' => 'Pago reportado correctamente y en espera de verificación administrativa.',
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            $this->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function verifyReceipt(): void
    {
        $codigo = strtoupper(trim((string) ($_GET['codigo'] ?? '')));
        $verif = strtoupper(trim((string) ($_GET['verificacion'] ?? '')));

        $receipt = null;
        $details = [];
        $searched = ($codigo !== '' || $verif !== '');

        if ($codigo !== '' && $verif !== '') {
            $receipt = Receipt::findByCodeAndVerification($codigo, $verif);
            if ($receipt) {
                $details = PaymentDetail::byPaymentId((int) $receipt['pago_id']);
            }
        }

        $this->render('portal/verify_receipt', [
            'title' => 'Verificar Recibo Oficial — Cantera Granate Carabobo FC',
            'codigo' => $codigo,
            'verificacion' => $verif,
            'receipt' => $receipt,
            'details' => $details,
            'searched' => $searched,
        ], 'public');
    }
}
