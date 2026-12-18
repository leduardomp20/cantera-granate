<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Helpers;
use App\Core\Validator;
use App\Models\ExchangeRate;
use App\Models\Receivable;
use App\Models\Representative;
use App\Models\Student;
use App\Services\PaymentAllocationService;

class CashierController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['master', 'admin']);

        $prefillCedula = Validator::cedula($_GET['cedula'] ?? '') ?? '';
        $autoApplyCredit = (($_GET['aplicar_saldo'] ?? '') === '1');

        $this->render('admin/cashier', [
            'title' => 'Registro de Pago Manual / Caja — Cantera Granate Carabobo FC',
            'activeMenu' => 'cashier',
            'currentRate' => ExchangeRate::current(),
            'prefillCedula' => $prefillCedula,
            'autoApplyCredit' => $autoApplyCredit,
        ], 'admin');
    }

    public function lookupByCedula(): void
    {
        Auth::requireRole(['master', 'admin'], true);

        $cedula = Validator::cedula($_GET['cedula'] ?? '');
        if (!$cedula) {
            $this->json(['ok' => false, 'message' => 'Ingrese una cédula válida (ej. V-16450890).'], 422);
        }

        $rep = Representative::findByCedula($cedula);
        if (!$rep) {
            $this->json(['ok' => false, 'message' => "No existe representante con cédula {$cedula}."], 404);
        }

        $students = Student::byRepresentative((int) $rep['id'], true);
        if (empty($students)) {
            $this->json(['ok' => false, 'message' => 'El representante no tiene alumnos activos inscritos.'], 404);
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

        $saldoFavorUsd = round((float) ($rep['saldo_favor_usd'] ?? 0), 2);
        $deudaBrutaUsd = round(
            array_sum(array_column($children, 'deuda_usd')) + array_sum(array_column($generalCharges, 'saldo_usd')),
            2
        );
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
                'saldo_neto_usd' => $saldoNetoUsd,
            ],
            'hijos' => $children,
            'cargos_generales' => $generalCharges,
        ]);
    }

    public function store(): void
    {
        $user = Auth::requireRole(['master', 'admin'], true);
        $this->requireCsrf(true);

        $input = $this->jsonInput();
        if (empty($input)) {
            $input = $_POST;
        }

        try {
            $receipt = PaymentAllocationService::registerCashierPayment($input, $user['id']);
            $msg = "Pago en caja registrado y aprobado. Recibo {$receipt['codigo_recibo']} generado.";
            if ((float) ($receipt['saldo_favor_aplicado_usd'] ?? 0) >= 0.01) {
                $msg .= sprintf(
                    ' Saldo a favor aplicado: %s · Remanente: %s.',
                    Helpers::formatUsd($receipt['saldo_favor_aplicado_usd']),
                    Helpers::formatUsd($receipt['saldo_favor_restante_usd'] ?? 0)
                );
            }
            $this->json([
                'ok' => true,
                'message' => $msg,
                'recibo' => $receipt,
                'download_url' => Helpers::baseUrl('/admin/recibos/' . $receipt['recibo_id'] . '/pdf'),
            ]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
