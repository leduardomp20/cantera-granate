<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Helpers;
use App\Models\PaymentDetail;
use App\Models\Receipt;
use PDO;
use RuntimeException;

class ReceiptService
{
    public static function createReceiptRecordInTransaction(PDO $pdo, int $pagoId): int
    {
        $existing = $pdo->prepare('SELECT id FROM recibos WHERE pago_id = :pago_id LIMIT 1');
        $existing->execute([':pago_id' => $pagoId]);
        $existingId = $existing->fetchColumn();
        if ($existingId) {
            return (int) $existingId;
        }

        $nextStmt = $pdo->query('SELECT COALESCE(MAX(numero_correlativo), 0) + 1 FROM recibos FOR UPDATE');
        $correlativo = (int) $nextStmt->fetchColumn();
        $codigoRecibo = sprintf('REC-%04d', $correlativo);
        $codigoVerificacion = 'CFC-' . strtoupper(bin2hex(random_bytes(5)));
        $pdfFilename = $codigoRecibo . '_' . date('Ymd') . '.pdf';

        $stmt = $pdo->prepare('
            INSERT INTO recibos (pago_id, numero_correlativo, codigo_recibo, codigo_verificacion, pdf_path)
            VALUES (:pago_id, :corr, :codigo, :verif, :pdf_path)
        ');
        $stmt->execute([
            ':pago_id' => $pagoId,
            ':corr' => $correlativo,
            ':codigo' => $codigoRecibo,
            ':verif' => $codigoVerificacion,
            ':pdf_path' => $pdfFilename,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function finalizeAndSend(int $reciboId): array
    {
        $receipt = Receipt::findById($reciboId);
        if (!$receipt) {
            throw new RuntimeException('Recibo no encontrado.');
        }

        $details = PaymentDetail::byPaymentId((int) $receipt['pago_id']);
        $pdfFullPath = self::resolvePdfPath((string) $receipt['pdf_path']);

        if (!is_file($pdfFullPath)) {
            $generator = new PdfReceiptGenerator();
            $generator->generate($receipt, $details, $pdfFullPath);
        }

        $emailDest = (string) ($receipt['email_notificacion'] ?: ($receipt['rep_email'] ?? ''));
        $sent = false;
        $errorMsg = null;

        if ($emailDest !== '') {
            $html = self::renderEmailTemplate('receipt_approved', [
                'receipt' => $receipt,
                'details' => $details,
            ]);
            try {
                SmtpMailer::send(
                    $emailDest,
                    (string) $receipt['rep_nombre'],
                    "Recibo Oficial {$receipt['codigo_recibo']} — Cantera Granate Carabobo FC",
                    $html,
                    $pdfFullPath,
                    $receipt['codigo_recibo'] . '.pdf'
                );
                Receipt::markEmailSent($reciboId);
                $sent = true;
            } catch (\Throwable $e) {
                $errorMsg = $e->getMessage();
                Receipt::markEmailError($reciboId, $errorMsg);
                Helpers::logMessage('smtp', "Recibo {$receipt['codigo_recibo']} no enviado a {$emailDest}: {$errorMsg}");
            }
        }

        return [
            'recibo_id' => $reciboId,
            'codigo_recibo' => $receipt['codigo_recibo'],
            'codigo_verificacion' => $receipt['codigo_verificacion'],
            'pdf_path' => $pdfFullPath,
            'enviado_email' => $sent,
            'email_dest' => $emailDest,
            'error_email' => $errorMsg,
        ];
    }

    public static function sendRejectionEmail(array $pago, string $reason, string $emailDest): void
    {
        try {
            $html = self::renderEmailTemplate('payment_rejected', [
                'pago' => $pago,
                'reason' => $reason,
            ]);
            SmtpMailer::send(
                $emailDest,
                (string) ($pago['rep_nombre'] ?? 'Representante'),
                "Actualización sobre reporte de pago #{$pago['id']} — Cantera Granate Carabobo FC",
                $html
            );
        } catch (\Throwable $e) {
            Helpers::logMessage('smtp', "Error enviando rechazo pago #{$pago['id']}: " . $e->getMessage());
        }
    }

    public static function resolvePdfPath(string $filename): string
    {
        $dir = rtrim((string) Helpers::config('paths.recibos_pdf', dirname(__DIR__, 2) . '/storage/recibos'), '/\\');
        return $dir . DIRECTORY_SEPARATOR . basename($filename);
    }

    private static function renderEmailTemplate(string $template, array $data): string
    {
        $path = dirname(__DIR__) . '/Views/emails/' . $template . '.php';
        if (!is_file($path)) {
            return '';
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $path;
        return (string) ob_get_clean();
    }
}
