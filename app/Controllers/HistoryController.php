<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Payment;
use App\Models\RegistrationConfig;
use App\Services\BillingService;
use App\Services\CsvExportService;

class HistoryController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['master', 'admin']);

        $filters = [
            'search' => isset($_GET['q']) ? trim((string) $_GET['q']) : '',
            'categoria_id' => isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null,
            'fecha_desde' => Validator::dateYmd($_GET['fecha_desde'] ?? '') ?? '',
            'fecha_hasta' => Validator::dateYmd($_GET['fecha_hasta'] ?? '') ?? '',
        ];

        $payments = Payment::approvedHistory($filters);

        $totalUsd = 0.0;
        $totalBs = 0.0;
        $totalCreditUsd = 0.0;
        foreach ($payments as $p) {
            $totalUsd += (float) $p['monto_usd'];
            $totalBs += (float) $p['monto_bs'];
            $totalCreditUsd += (float) ($p['saldo_favor_aplicado_usd'] ?? 0);
        }

        $this->render('admin/history', [
            'title' => 'Historial de Pagos Aprobados — Cantera Granate Carabobo FC',
            'activeMenu' => 'history',
            'payments' => $payments,
            'categories' => Category::allActive(),
            'filters' => $filters,
            'summaryUsd' => round($totalUsd, 2),
            'summaryBs' => round($totalBs, 2),
            'summaryCreditUsd' => round($totalCreditUsd, 2),
            'summaryNetCashUsd' => round(max(0.0, $totalUsd - $totalCreditUsd), 2),
        ], 'admin');
    }

    public function exportCsv(): void
    {
        Auth::requireRole(['master', 'admin']);

        $filters = [
            'search' => isset($_GET['q']) ? trim((string) $_GET['q']) : '',
            'categoria_id' => isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null,
            'fecha_desde' => Validator::dateYmd($_GET['fecha_desde'] ?? '') ?? '',
            'fecha_hasta' => Validator::dateYmd($_GET['fecha_hasta'] ?? '') ?? '',
        ];

        $rows = Payment::approvedHistory($filters);
        $filename = 'pagos_aprobados_cantera_granate_carabobofc_' . date('Ymd_His') . '.csv';
        CsvExportService::downloadApprovedPayments($rows, $filename);
    }

    public function billingIndex(): void
    {
        Auth::requireRole(['master', 'admin']);

        $this->render('admin/billing', [
            'title' => 'Facturación Mensual & Inscripción Anual — Cantera Granate Carabobo FC',
            'activeMenu' => 'billing',
            'logs' => BillingService::recentLogs(20),
            'regConfig' => RegistrationConfig::get(),
            'currentYear' => (int) date('Y'),
            'currentMonth' => (int) date('n'),
            'cronPath' => dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'cron' . DIRECTORY_SEPARATOR . 'facturacion_mensual.php',
        ], 'admin');
    }

    public function runAnnualRegistration(): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $year = (int) ($_POST['anio'] ?? date('Y'));
        $overrideAmount = Validator::nonNegativeDecimal($_POST['tarifa_inscripcion_usd'] ?? null, 99999.99);
        $exemptScholarship = isset($_POST['exonerar_becados']);

        if ($year < 2024 || $year > 2100 || $overrideAmount === null) {
            Session::flash('error', 'Año o tarifa de inscripción anual inválida.');
            $this->redirect('/admin/facturacion');
        }

        $res = BillingService::generateAnnualRegistrationCharges($year, 'panel_manual', $overrideAmount, $exemptScholarship);
        Session::flash(
            'success',
            sprintf(
                'Renovación de Inscripción Anual %d ejecutada ($%s USD): %d cargos generados, %d becados exonerados, %d alumnos que ya poseían inscripción del año omitidos.',
                $res['year'],
                number_format($res['tarifa_usd'], 2),
                $res['generados'],
                $res['exonerados'],
                $res['omitidos']
            )
        );
        $this->redirect('/admin/facturacion');
    }

    public function runBilling(): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $year = (int) ($_POST['anio'] ?? date('Y'));
        $month = (int) ($_POST['mes'] ?? date('n'));

        if ($year < 2024 || $year > 2100 || $month < 1 || $month > 12) {
            Session::flash('error', 'Período inválido para facturación.');
            $this->redirect('/admin/facturacion');
        }

        $res = BillingService::generateMonthlyCharges($year, $month, 'panel_manual');
        Session::flash(
            'success',
            sprintf(
                'Facturación %s %d ejecutada: %d cuotas generadas, %d exoneradas y %d ya existentes omitidas.',
                $res['month_name'],
                $res['year'],
                $res['generados'],
                $res['exonerados'],
                $res['omitidos']
            )
        );
        $this->redirect('/admin/facturacion');
    }
}
