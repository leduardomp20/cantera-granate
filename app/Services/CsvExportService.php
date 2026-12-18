<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Helpers;

class CsvExportService
{
    public static function downloadApprovedPayments(array $rows, string $filename = 'historial_pagos_cantera_granate_carabobofc.csv'): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            exit;
        }

        // BOM UTF-8 para compatibilidad directa con Microsoft Excel
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, ['CANTERA GRANATE CARABOBO FC — HISTORIAL DE PAGOS APROBADOS', 'Emitido: ' . date('d/m/Y H:i')], ';');

        fputcsv($out, [
            'Recibo',
            'Fecha Pago',
            'Origen',
            'Cédula Representante',
            'Representante',
            'Alumno(s)',
            'Categoría(s)',
            'Condición(es)',
            'Método de Pago',
            'Banco',
            'Referencia',
            'Tasa Aplicada (Bs/USD)',
            'Monto Bs',
            'Saldo a Favor Aplicado USD',
            'Equivalente USD Total',
        ], ';');

        foreach ($rows as $row) {
            $sfAp = round((float) ($row['saldo_favor_aplicado_usd'] ?? 0), 2);
            $methodText = Helpers::paymentMethodLabel((string) ($row['metodo_pago'] ?? ''));
            if ($sfAp >= 0.01 && ($row['metodo_pago'] ?? '') !== 'saldo_favor') {
                $methodText .= ' + Saldo a Favor';
            }
            fputcsv($out, [
                $row['codigo_recibo'] ?? '—',
                $row['fecha_pago'] ?? '',
                strtoupper((string) ($row['origen'] ?? '')),
                $row['rep_cedula'] ?? '',
                $row['rep_nombre'] ?? '',
                $row['alumnos_nombres'] ?? '',
                $row['categorias_nombres'] ?? '',
                $row['condiciones_nombres'] ?? '',
                $methodText,
                $row['banco_emisor'] ?? '',
                $row['referencia'] ? ('"' . $row['referencia'] . '"') : 'N/A',
                number_format((float) ($row['tasa_aplicada'] ?? 0), 4, ',', '.'),
                number_format((float) ($row['monto_bs'] ?? 0), 2, ',', '.'),
                number_format($sfAp, 2, ',', '.'),
                number_format((float) ($row['monto_usd'] ?? 0), 2, ',', '.'),
            ], ';');
        }

        fclose($out);
        exit;
    }
}
