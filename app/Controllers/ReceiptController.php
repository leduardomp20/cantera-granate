<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\PaymentDetail;
use App\Models\Receipt;
use App\Services\PdfReceiptGenerator;
use App\Services\ReceiptService;

class ReceiptController extends Controller
{
    public function downloadPdf(string $id): void
    {
        Auth::requireRole(['master', 'admin']);

        $receipt = Receipt::findById((int) $id);
        if (!$receipt) {
            http_response_code(404);
            exit('Recibo no encontrado.');
        }

        $pdfPath = ReceiptService::resolvePdfPath((string) $receipt['pdf_path']);
        if (!is_file($pdfPath)) {
            $details = PaymentDetail::byPaymentId((int) $receipt['pago_id']);
            $generator = new PdfReceiptGenerator();
            $generator->generate($receipt, $details, $pdfPath);
        }

        header('Content-Type: application/pdf');
        header('Content-Length: ' . (string) filesize($pdfPath));
        header('Content-Disposition: inline; filename="' . $receipt['codigo_recibo'] . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        readfile($pdfPath);
        exit;
    }

    public function resendEmail(string $id): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $result = ReceiptService::finalizeAndSend((int) $id);
        if ($result['enviado_email']) {
            Session::flash('success', "Recibo {$result['codigo_recibo']} reenviado a {$result['email_dest']}.");
        } else {
            Session::flash('warning', "No se pudo enviar el correo: " . ($result['error_email'] ?: 'verifique correo del representante y SMTP.'));
        }
        $this->redirect('/admin/historial');
    }
}
