<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\ExchangeRate;
use App\Models\Payment;
use App\Models\Receivable;
use App\Models\Representative;
use App\Models\Student;
use App\Services\CreditBalanceService;
use App\Services\ExcelExportService;

class DashboardController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['master', 'admin']);

        $year = (int) date('Y');
        $month = (int) date('n');

        $categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;
        $status = isset($_GET['estado']) && in_array($_GET['estado'], ['solvente', 'moroso'], true) ? $_GET['estado'] : null;

        $currentRate = ExchangeRate::current();
        $tasa = max(0.0001, (float) $currentRate['tasa_bs_usd']);

        $monthlyTotals = Payment::monthlyCollectedTotals($year, $month);
        $pendingTotalUsd = Receivable::pendingTotalUsd();
        $pendingTotalBs = round($pendingTotalUsd * $tasa, 2);
        $totalCreditBalanceUsd = CreditBalanceService::totalCreditBalanceUsd();

        $allSolvency = Receivable::solvencyReport(null, null, null);
        $solventesCount = 0;
        $morososCount = 0;
        foreach ($allSolvency as $row) {
            if ((float) $row['deuda_usd'] <= 0.009) {
                $solventesCount++;
            } else {
                $morososCount++;
            }
        }

        $filteredSolvency = ($categoriaId || $search || $status)
            ? Receivable::solvencyReport($categoriaId, $search, $status)
            : $allSolvency;

        $this->render('admin/dashboard', [
            'title' => 'Dashboard y Cuentas por Cobrar — Cantera Granate Carabobo FC',
            'activeMenu' => 'dashboard',
            'currentRate' => $currentRate,
            'monthlyTotals' => $monthlyTotals,
            'pendingTotalUsd' => $pendingTotalUsd,
            'pendingTotalBs' => $pendingTotalBs,
            'totalCreditBalanceUsd' => $totalCreditBalanceUsd,
            'solventesCount' => $solventesCount,
            'morososCount' => $morososCount,
            'pendingPaymentsCount' => Payment::countPending(),
            'categories' => Category::all(),
            'solvencyList' => $filteredSolvency,
            'representatives' => Representative::allWithStudentCount(),
            'manualCharges' => Receivable::manualChargesList(50),
            'filters' => [
                'categoria_id' => $categoriaId,
                'q' => $search ?? '',
                'estado' => $status ?? '',
            ],
            'currentPeriodLabel' => month_name_es($month) . ' ' . $year,
        ], 'admin');
    }

    public function representativeChildrenJson(): void
    {
        Auth::requireRole(['master', 'admin'], true);

        $repId = (int) ($_GET['representante_id'] ?? 0);
        $rep = Representative::findById($repId);
        if (!$rep) {
            $this->json(['ok' => false, 'message' => 'Representante no encontrado.'], 404);
        }

        $children = Student::byRepresentative($repId, true);
        $this->json([
            'ok' => true,
            'saldo_favor_usd' => (float) ($rep['saldo_favor_usd'] ?? 0),
            'hijos' => array_map(static fn (array $s): array => [
                'id' => (int) $s['id'],
                'nombre_completo' => $s['nombre_completo'],
                'categoria_nombre' => $s['categoria_nombre'],
            ], $children),
        ]);
    }

    public function storeManualCharge(): void
    {
        $user = Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $repId = (int) ($_POST['representante_id'] ?? 0);
        $alumnoId = isset($_POST['alumno_id']) && $_POST['alumno_id'] !== '' ? (int) $_POST['alumno_id'] : null;
        $concepto = Validator::requiredString($_POST['concepto'] ?? '', 3, 160);
        $montoUsd = Validator::positiveDecimal($_POST['monto_usd'] ?? null, 0.01, 99999.99);
        $fechaEmision = Validator::dateYmd($_POST['fecha_emision'] ?? date('Y-m-d')) ?? date('Y-m-d');
        $fechaVencimiento = Validator::dateYmd($_POST['fecha_vencimiento'] ?? date('Y-m-d', strtotime('+15 days'))) ?? $fechaEmision;
        $aplicarCredito = isset($_POST['aplicar_saldo_favor']);

        if ($repId <= 0 || !$concepto || $montoUsd === null) {
            Session::flash('error', 'Seleccione representante, concepto válido y monto en USD mayor a cero.');
            $this->redirect('/admin');
        }

        try {
            $res = Receivable::createManualCharge([
                'representante_id' => $repId,
                'alumno_id' => $alumnoId,
                'concepto' => $concepto,
                'monto_usd' => $montoUsd,
                'fecha_emision' => $fechaEmision,
                'fecha_vencimiento' => $fechaVencimiento,
                'creado_por' => $user['id'],
                'aplicar_saldo_favor' => $aplicarCredito,
            ]);

            $msg = sprintf(
                'Cargo manual "%s" ($%s USD) anexado a %s.',
                $concepto,
                number_format($res['monto_usd'], 2),
                $res['rep_nombre']
            );
            if ($res['credito_aplicado_usd'] >= 0.01) {
                $msg .= sprintf(' Se descontó $%s USD de su saldo a favor.', number_format($res['credito_aplicado_usd'], 2));
            }
            Session::flash('success', $msg);
        } catch (\Throwable $e) {
            Session::flash('error', 'No se pudo anexar el cargo manual: ' . $e->getMessage());
        }

        $this->redirect('/admin');
    }

    public function cancelManualCharge(string $id): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        try {
            Receivable::cancelManualCharge((int) $id);
            Session::flash('success', 'Cargo manual anulado correctamente.');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        $this->redirect('/admin');
    }

    public function exportExcel(): void
    {
        Auth::requireRole(['master', 'admin']);

        $categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;
        $status = isset($_GET['estado']) && in_array($_GET['estado'], ['solvente', 'moroso'], true) ? $_GET['estado'] : null;

        $rate = ExchangeRate::currentValue();
        $solvencyRows = Receivable::solvencyReport($categoriaId, $search, $status);
        $detailRows = Receivable::openReceivablesDetailed($categoriaId, $search);

        ExcelExportService::downloadGeneralReceivablesReport($solvencyRows, $detailRows, $rate);
    }
}
