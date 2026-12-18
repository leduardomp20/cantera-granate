<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Helpers;
use App\Models\Payment;
use App\Models\PaymentDetail;
use App\Services\FileUploadService;
use App\Services\PaymentAllocationService;

class PaymentVerificationController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['master', 'admin']);

        $this->render('admin/pending_payments', [
            'title' => 'Verificación de Pagos Pendientes — Cantera Granate Carabobo FC',
            'activeMenu' => 'pending',
            'pendingPayments' => Payment::pendingList(),
        ], 'admin');
    }

    public function showJson(string $id): void
    {
        Auth::requireRole(['master', 'admin'], true);

        $pago = Payment::findById((int) $id);
        if (!$pago) {
            $this->json(['ok' => false, 'message' => 'Pago no encontrado.'], 404);
        }

        $details = PaymentDetail::byPaymentId((int) $id);

        $this->json([
            'ok' => true,
            'pago' => [
                'id' => (int) $pago['id'],
                'estado' => $pago['estado'],
                'origen' => $pago['origen'],
                'metodo_pago' => $pago['metodo_pago'],
                'metodo_label' => Helpers::paymentMethodLabel((string) $pago['metodo_pago']),
                'banco_emisor' => $pago['banco_emisor'] ?? '—',
                'referencia' => $pago['referencia'] ?? 'N/A',
                'moneda_pago' => $pago['moneda_pago'],
                'tasa_aplicada' => (float) $pago['tasa_aplicada'],
                'monto_bs' => (float) $pago['monto_bs'],
                'monto_usd' => (float) $pago['monto_usd'],
                'fecha_pago' => Helpers::formatDate((string) $pago['fecha_pago']),
                'created_at' => Helpers::formatDate((string) $pago['created_at'], 'd/m/Y H:i'),
                'email_notificacion' => $pago['email_notificacion'] ?? $pago['rep_email'] ?? '',
                'observaciones' => $pago['observaciones'] ?? '',
                'comprobante_mime' => $pago['comprobante_mime'] ?? '',
                'comprobante_url' => $pago['comprobante_path'] ? Helpers::baseUrl('/admin/pagos/' . $pago['id'] . '/comprobante') : null,
                'rep_nombre' => $pago['rep_nombre'],
                'rep_cedula' => $pago['rep_cedula'],
                'rep_telefono' => $pago['rep_telefono'],
            ],
            'detalles' => array_map(static fn (array $d): array => [
                'id' => (int) $d['id'],
                'alumno_nombre' => $d['alumno_nombre'],
                'cedula_escolar' => $d['cedula_escolar'],
                'categoria_nombre' => $d['categoria_nombre'],
                'condicion_nombre' => $d['condicion_nombre'],
                'concepto' => $d['concepto'],
                'monto_aplicado_usd' => (float) $d['monto_aplicado_usd'],
                'monto_aplicado_bs' => (float) $d['monto_aplicado_bs'],
                'es_abono' => (int) $d['es_abono'] === 1,
            ], $details),
        ]);
    }

    public function proof(string $id): void
    {
        Auth::requireRole(['master', 'admin']);

        $pago = Payment::findById((int) $id);
        if (!$pago || empty($pago['comprobante_path'])) {
            http_response_code(404);
            exit('Comprobante no disponible.');
        }

        FileUploadService::streamProof((string) $pago['comprobante_path'], $pago['comprobante_mime'] ?? null);
    }

    public function approve(string $id): void
    {
        $user = Auth::requireRole(['master', 'admin'], true);
        $this->requireCsrf(true);

        try {
            $receipt = PaymentAllocationService::approvePayment((int) $id, $user['id']);
            $msg = "Pago aprobado y recibo {$receipt['codigo_recibo']} emitido correctamente.";
            if (!$receipt['enviado_email'] && !empty($receipt['email_dest'])) {
                $msg .= ' (Nota: el PDF quedó listo, pero el envío SMTP falló: ' . ($receipt['error_email'] ?? 'revise config SMTP') . ')';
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

    public function reject(string $id): void
    {
        $user = Auth::requireRole(['master', 'admin'], true);
        $this->requireCsrf(true);

        $input = $this->jsonInput();
        $reason = (string) ($input['motivo_rechazo'] ?? ($_POST['motivo_rechazo'] ?? ''));

        try {
            PaymentAllocationService::rejectPayment((int) $id, $user['id'], $reason);
            $this->json([
                'ok' => true,
                'message' => 'Pago rechazado correctamente. La referencia fue liberada para reintento.',
            ]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
