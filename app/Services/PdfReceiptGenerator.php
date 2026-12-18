<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Helpers;
use RuntimeException;

/**
 * Generador nativo de Recibos PDF 1.4 (sin dependencias externas, compatible con HostingSSI).
 * Soporta identidad visual del Carabobo FC, tabla desglosada multi-hijo y acentos en español (WinAnsiEncoding).
 */
class PdfReceiptGenerator
{
    private string $stream = '';
    private float $pageWidth = 595.28;  // A4
    private float $pageHeight = 841.89; // A4

    public function generate(array $receiptData, array $details, string $outputPath): void
    {
        $dir = dirname($outputPath);
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
            throw new RuntimeException('No se pudo crear el directorio de recibos PDF.');
        }

        $this->stream = '';
        $clubName = (string) Helpers::config('app.name', 'Cantera Granate Carabobo FC');
        $clubRif = (string) Helpers::config('app.club_rif', 'J-30123456-7');
        $clubAddress = (string) Helpers::config('app.club_address', 'Complejo Deportivo Misael Delgado, Valencia');
        $clubPhone = (string) Helpers::config('app.club_phone', '');

        $logoImage = $this->loadLogoJpeg();

        // 1. Cabecera institucional Granate (#7A1C24 -> 0.478 0.110 0.141) y franja dorada (#C5A059 -> 0.773 0.627 0.349)
        $this->drawRect(0, $this->pageHeight - 105, $this->pageWidth, 105, [0.478, 0.110, 0.141]);
        $this->drawRect(0, $this->pageHeight - 110, $this->pageWidth, 5, [0.773, 0.627, 0.349]);

        $textX = 40.0;
        if ($logoImage !== null) {
            $this->drawRect(36, $this->pageHeight - 89, 60, 60, [0.773, 0.627, 0.349]);
            $this->stream .= sprintf("q 56.00 0 0 56.00 38.00 %.2F cm /Im1 Do Q\n", $this->pageHeight - 87);
            $textX = 108.0;
        }

        $this->drawText($textX, $this->pageHeight - 42, $clubName, 16.5, true, [1, 1, 1]);
        $this->drawText($textX, $this->pageHeight - 60, 'RIF: ' . $clubRif . ' | ' . $this->truncate($clubAddress, 48), 8, false, [0.95, 0.90, 0.90]);
        $subLine = ($clubPhone !== '' ? 'Tel: ' . $clubPhone . ' | ' : '') . 'Recibo Oficial — Cantera Granate Carabobo FC';
        $this->drawText($textX, $this->pageHeight - 74, $subLine, 8, false, [0.773, 0.627, 0.349]);

        // Recuadro derecho del numero de recibo
        $this->drawRect(410, $this->pageHeight - 88, 145, 58, [0.067, 0.067, 0.067]);
        $this->drawText(422, $this->pageHeight - 45, 'RECIBO OFICIAL', 8, true, [0.773, 0.627, 0.349]);
        $this->drawText(422, $this->pageHeight - 64, (string) $receiptData['codigo_recibo'], 15, true, [1, 1, 1]);
        $this->drawText(422, $this->pageHeight - 79, 'Fecha: ' . Helpers::formatDate((string) $receiptData['fecha_pago']), 8, false, [0.85, 0.85, 0.85]);

        $y = $this->pageHeight - 140;

        // 2. Datos del Representante y Transaccion
        $this->drawRect(40, $y - 84, $this->pageWidth - 80, 92, [0.97, 0.965, 0.96], [0.85, 0.82, 0.82]);
        $this->drawText(52, $y - 10, 'DATOS DEL REPRESENTANTE Y OPERACION', 9.5, true, [0.478, 0.110, 0.141]);

        $this->drawText(52, $y - 28, 'Representante:', 9, true);
        $this->drawText(135, $y - 28, $this->truncate((string) $receiptData['rep_nombre'], 42), 9);
        $this->drawText(355, $y - 28, 'Cedula:', 9, true);
        $this->drawText(410, $y - 28, (string) $receiptData['rep_cedula'], 9);

        $saldoAplicadoUsd = round((float) ($receiptData['saldo_favor_aplicado_usd'] ?? 0), 2);
        $montoCajaUsd = round(max(0.0, (float) $receiptData['monto_usd'] - $saldoAplicadoUsd), 2);
        $methodLabel = Helpers::paymentMethodLabel((string) $receiptData['metodo_pago']);
        if ($saldoAplicadoUsd >= 0.01 && (string) $receiptData['metodo_pago'] !== 'saldo_favor') {
            $methodLabel .= ' + Saldo a Favor';
        }

        $this->drawText(52, $y - 45, 'Telefono:', 9, true);
        $this->drawText(135, $y - 45, (string) ($receiptData['rep_telefono'] ?? '—'), 9);
        $this->drawText(355, $y - 45, 'Metodo:', 9, true);
        $this->drawText(410, $y - 45, $this->truncate($methodLabel, 30), 8.5);

        $this->drawText(52, $y - 62, 'Banco / Ref.:', 9, true);
        $bancoRef = trim((string) ($receiptData['banco_emisor'] ?? 'N/A')) . ' / Ref: ' . ($receiptData['referencia'] ?: 'N/A');
        $this->drawText(135, $y - 62, $this->truncate($bancoRef, 36), 9);
        $this->drawText(355, $y - 62, 'Tasa BCV:', 9, true);
        $this->drawText(410, $y - 62, number_format((float) $receiptData['tasa_aplicada'], 4, ',', '.') . ' Bs/USD', 9);

        $this->drawText(52, $y - 77, 'Origen:', 9, true);
        $this->drawText(135, $y - 77, strtoupper((string) ($receiptData['origen'] ?? 'portal')), 8.5);
        $this->drawText(355, $y - 77, 'Cod. Verif.:', 9, true);
        $this->drawText(410, $y - 77, (string) $receiptData['codigo_verificacion'], 8.5, true, [0.369, 0.071, 0.098]);

        $y -= 115;

        // 3. Tabla desglosada de alumnos incluidos
        $this->drawText(40, $y, 'DESGLOSE DE ALUMNOS Y CONCEPTOS CANCELADOS', 10, true, [0.369, 0.071, 0.098]);
        $y -= 10;

        // Cabecera tabla
        $this->drawRect(40, $y - 22, $this->pageWidth - 80, 22, [0.067, 0.067, 0.067]);
        $this->drawText(48, $y - 15, 'ALUMNO', 8.5, true, [1, 1, 1]);
        $this->drawText(195, $y - 15, 'CATEGORIA', 8.5, true, [1, 1, 1]);
        $this->drawText(265, $y - 15, 'CONCEPTO / CONDICION', 8.5, true, [1, 1, 1]);
        $this->drawText(435, $y - 15, 'MONTO USD', 8.5, true, [1, 1, 1]);
        $this->drawText(500, $y - 15, 'MONTO BS', 8.5, true, [1, 1, 1]);
        $y -= 22;

        $rowIndex = 0;
        foreach ($details as $det) {
            if ($y < 140) {
                break; // Seguridad de margen inferior
            }
            $bg = ($rowIndex % 2 === 0) ? [1, 1, 1] : [0.975, 0.97, 0.965];
            $this->drawRect(40, $y - 26, $this->pageWidth - 80, 26, $bg, [0.88, 0.88, 0.88]);

            $abonoTag = ((int) ($det['es_abono'] ?? 0) === 1) ? ' [ABONO]' : '';
            $alNom = (string) ($det['alumno_nombre'] ?: 'General / Representante');
            $catNom = (string) ($det['categoria_nombre'] ?: 'Cargo Extra');
            $this->drawText(48, $y - 16, $this->truncate($alNom, 25), 8.5, true);
            $this->drawText(195, $y - 16, $this->truncate($catNom, 12), 8.5);
            $this->drawText(265, $y - 16, $this->truncate((string) $det['concepto'] . $abonoTag, 30), 8);
            $this->drawText(435, $y - 16, Helpers::formatUsd($det['monto_aplicado_usd']), 8.5, true);
            $this->drawText(500, $y - 16, number_format((float) $det['monto_aplicado_bs'], 2, ',', '.'), 8.5);

            $y -= 26;
            $rowIndex++;
        }

        // 4. Totales Consolidados, Aplicacion de Saldo a Favor y Excedentes
        $y -= 18;
        $excedenteUsd = round((float) ($receiptData['excedente_favor_usd'] ?? 0), 2);
        if ($saldoAplicadoUsd >= 0.01) {
            $this->drawRect(40, $y - 52, 258, 58, [0.99, 0.965, 0.89], [0.773, 0.627, 0.349]);
            if ($montoCajaUsd <= 0.009) {
                $this->drawText(52, $y - 14, 'PAGO CUBIERTO CON SALDO A FAVOR', 8, true, [0.478, 0.110, 0.141]);
                $this->drawText(52, $y - 31, 'Aplicacion de Saldo a Favor: ' . Helpers::formatUsd($saldoAplicadoUsd), 9.5, true, [0.067, 0.067, 0.067]);
                $this->drawText(52, $y - 46, 'Adicional recibido en caja/banco: $0.00', 7.5, false, [0.35, 0.35, 0.35]);
            } else {
                $this->drawText(52, $y - 14, 'DESGLOSE PAGO MIXTO (CREDITO + CAJA)', 8, true, [0.478, 0.110, 0.141]);
                $this->drawText(52, $y - 31, 'Saldo a Favor aplicado: ' . Helpers::formatUsd($saldoAplicadoUsd), 9.5, true, [0.067, 0.067, 0.067]);
                $cajaLine = 'Recibido (' . Helpers::paymentMethodLabel((string) $receiptData['metodo_pago']) . '): ' . Helpers::formatUsd($montoCajaUsd);
                if ($excedenteUsd >= 0.01) {
                    $cajaLine .= ' | Favor: +' . Helpers::formatUsd($excedenteUsd);
                }
                $this->drawText(52, $y - 46, $this->truncate($cajaLine, 54), 7.5, false, [0.25, 0.25, 0.25]);
            }
        } elseif ($excedenteUsd >= 0.01) {
            $excedenteBs = round($excedenteUsd * (float) $receiptData['tasa_aplicada'], 2);
            $this->drawRect(40, $y - 52, 258, 58, [0.99, 0.965, 0.89], [0.773, 0.627, 0.349]);
            $this->drawText(52, $y - 14, 'EXCEDENTE ACREDITADO AL REPRESENTANTE', 8, true, [0.478, 0.110, 0.141]);
            $this->drawText(52, $y - 31, 'Abono a saldo a favor: ' . Helpers::formatUsd($excedenteUsd), 10.5, true, [0.067, 0.067, 0.067]);
            $this->drawText(52, $y - 46, 'Equiv. ref.: ' . Helpers::formatBs($excedenteBs) . ' (Descontable en prox. cuota)', 7.5, false, [0.35, 0.35, 0.35]);
        }

        $this->drawRect(310, $y - 52, 245, 58, [0.478, 0.110, 0.141]);
        $this->drawText(324, $y - 14, 'TOTAL PAGADO (TASA CONGELADA)', 8.5, true, [0.773, 0.627, 0.349]);
        $this->drawText(324, $y - 32, 'Total USD: ' . Helpers::formatUsd($receiptData['monto_usd']), 12, true, [1, 1, 1]);
        $this->drawText(324, $y - 47, 'Total Bs:  ' . Helpers::formatBs($receiptData['monto_bs']), 10, true, [0.95, 0.92, 0.92]);

        // 5. Sello / Nota de Verificacion al pie
        $this->drawRect(40, 52, $this->pageWidth - 80, 50, [0.97, 0.96, 0.94], [0.773, 0.627, 0.349]);
        $this->drawText(52, 85, 'DOCUMENTO OFICIAL EMITIDO ELECTRONICAMENTE — CANTERA GRANATE CARABOBO FC', 8.5, true, [0.369, 0.071, 0.098]);
        $this->drawText(52, 71, 'Verifique la autenticidad de este recibo en el portal web usando el numero ' . $receiptData['codigo_recibo'], 8);
        $this->drawText(52, 59, 'y el codigo de verificacion: ' . $receiptData['codigo_verificacion'], 8, true);

        $pdfBinary = $this->compilePdf($logoImage);
        if (file_put_contents($outputPath, $pdfBinary, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo escribir el archivo PDF del recibo.');
        }
        @chmod($outputPath, 0640);
    }

    private function drawRect(float $x, float $y, float $w, float $h, array $fillRgb, ?array $strokeRgb = null): void
    {
        $this->stream .= sprintf("q %.3F %.3F %.3F rg ", $fillRgb[0], $fillRgb[1], $fillRgb[2]);
        if ($strokeRgb !== null) {
            $this->stream .= sprintf("%.3F %.3F %.3F RG 0.6 w %.2F %.2F %.2F %.2F re B Q\n", $strokeRgb[0], $strokeRgb[1], $strokeRgb[2], $x, $y, $w, $h);
        } else {
            $this->stream .= sprintf("%.2F %.2F %.2F %.2F re f Q\n", $x, $y, $w, $h);
        }
    }

    private function drawText(float $x, float $y, string $text, float $size = 10, bool $bold = false, array $rgb = [0.067, 0.067, 0.067]): void
    {
        $font = $bold ? 'F2' : 'F1';
        $encoded = $this->encodePdfText($text);
        $this->stream .= sprintf(
            "BT /%s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $encoded
        );
    }

    private function encodePdfText(string $utf8): string
    {
        $win1252 = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $utf8);
        if ($win1252 === false) {
            $win1252 = preg_replace('/[^\x20-\x7E]/', '?', $utf8) ?? '';
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $win1252);
    }

    private function truncate(string $text, int $max): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if (mb_strlen($clean, 'UTF-8') <= $max) {
            return $clean;
        }
        return mb_substr($clean, 0, $max - 1, 'UTF-8') . '…';
    }

    private function loadLogoJpeg(): ?array
    {
        $path = Helpers::logoPath();
        if ($path === null || !is_file($path)) {
            return null;
        }
        $info = @getimagesize($path);
        if (!$info || ($info[2] ?? 0) !== IMAGETYPE_JPEG) {
            return null;
        }
        $data = @file_get_contents($path);
        if ($data === false || $data === '') {
            return null;
        }
        $channels = (int) ($info['channels'] ?? 3);
        $colorSpace = match ($channels) {
            1 => '/DeviceGray',
            4 => '/DeviceCMYK',
            default => '/DeviceRGB',
        };
        return [
            'width' => (int) $info[0],
            'height' => (int) $info[1],
            'colorSpace' => $colorSpace,
            'data' => $data,
        ];
    }

    private function compilePdf(?array $logoImage = null): string
    {
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";

        $xObjectRes = $logoImage !== null ? ' /XObject << /Im1 7 0 R >>' : '';
        $objects[3] = sprintf(
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 4 0 R /F2 5 0 R >>%s >> /Contents 6 0 R >>",
            $this->pageWidth,
            $this->pageHeight,
            $xObjectRes
        );
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";
        $objects[6] = "<< /Length " . strlen($this->stream) . " >>\nstream\n" . $this->stream . "\nendstream";

        if ($logoImage !== null) {
            $imgData = $logoImage['data'];
            $objects[7] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace %s /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                $logoImage['width'],
                $logoImage['height'],
                $logoImage['colorSpace'],
                strlen($imgData),
                $imgData
            );
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";
        return $pdf;
    }
}
