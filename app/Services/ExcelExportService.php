<?php

declare(strict_types=1);

namespace App\Services;

class ExcelExportService
{
    public static function downloadGeneralReceivablesReport(array $solvencyRows, array $detailRows, float $rate): void
    {
        $issuedAt = date('d/m/Y H:i');
        $summaryRows = [
            ['CANTERA GRANATE CARABOBO FC — REPORTE GENERAL DE CUENTAS POR COBRAR'],
            ['Emitido: ' . $issuedAt, 'Tasa Oficial BCV: ' . number_format($rate, 4, ',', '.') . ' Bs/USD'],
            [
                'Representante',
                'Cédula',
                'Teléfono',
                'Alumno',
                'Cédula/ID Escolar',
                'Categoría',
                'Condición',
                'Tarifa Mensual (USD)',
                'Mensualidades Pend. (USD)',
                'Inscripción Anual Pend. (USD)',
                'Total Deuda (USD)',
                'Total Deuda (Bs)',
                'Cuotas Pendientes',
                'Estado Solvencia',
            ],
        ];

        $sumMensualidad = 0.0;
        $sumInscripcion = 0.0;
        $sumTotalUsd = 0.0;
        $sumTotalBs = 0.0;
        $sumCuotas = 0;

        foreach ($solvencyRows as $row) {
            $mensUsd = round((float) ($row['deuda_mensualidad_usd'] ?? 0), 2);
            $inscUsd = round((float) ($row['deuda_inscripcion_usd'] ?? 0), 2);
            $deudaUsd = round((float) ($row['deuda_usd'] ?? 0), 2);
            $deudaBs = round($deudaUsd * $rate, 2);
            $cuotas = (int) ($row['cuotas_pendientes'] ?? 0);

            $sumMensualidad += $mensUsd;
            $sumInscripcion += $inscUsd;
            $sumTotalUsd += $deudaUsd;
            $sumTotalBs += $deudaBs;
            $sumCuotas += $cuotas;

            $summaryRows[] = [
                (string) $row['rep_nombre'],
                (string) $row['rep_cedula'],
                (string) $row['rep_telefono'],
                (string) $row['alumno_nombre'],
                (string) $row['cedula_escolar'],
                (string) $row['categoria_nombre'],
                (string) $row['condicion_nombre'],
                round((float) $row['tarifa_usd'], 2),
                $mensUsd,
                $inscUsd,
                $deudaUsd,
                $deudaBs,
                $cuotas,
                $deudaUsd <= 0.009 ? 'SOLVENTE' : 'MOROSO',
            ];
        }

        $summaryTotalIdx = count($summaryRows);
        $summaryRows[] = [
            'TOTALES GENERALES',
            count($solvencyRows) . ' alumno(s)',
            '',
            '',
            '',
            '',
            'Tasa BCV: ' . number_format($rate, 4, ',', '.'),
            '',
            round($sumMensualidad, 2),
            round($sumInscripcion, 2),
            round($sumTotalUsd, 2),
            round($sumTotalBs, 2),
            $sumCuotas,
            '',
        ];

        $itemizedRows = [
            ['CANTERA GRANATE CARABOBO FC — DETALLE DE CUOTAS PENDIENTES'],
            ['Emitido: ' . $issuedAt, 'Tasa Oficial BCV: ' . number_format($rate, 4, ',', '.') . ' Bs/USD'],
            [
                'Representante',
                'Cédula',
                'Alumno',
                'Categoría',
                'Condición',
                'Tipo de Cargo',
                'Concepto',
                'Período',
                'Emisión',
                'Vencimiento',
                'Monto Cargo (USD)',
                'Pagado (USD)',
                'Saldo Pendiente (USD)',
                'Saldo Pendiente (Bs)',
                'Estado',
            ],
        ];

        $detCargo = 0.0;
        $detPagado = 0.0;
        $detSaldoUsd = 0.0;
        $detSaldoBs = 0.0;

        foreach ($detailRows as $d) {
            $monto = round((float) $d['monto_usd'], 2);
            $pagado = round((float) $d['monto_pagado_usd'], 2);
            $saldo = round((float) $d['saldo_usd'], 2);
            $saldoBs = round($saldo * $rate, 2);

            $detCargo += $monto;
            $detPagado += $pagado;
            $detSaldoUsd += $saldo;
            $detSaldoBs += $saldoBs;

            $tipoLabel = match ($d['tipo_cargo'] ?? 'mensualidad') {
                'inscripcion_anual' => 'Inscripción Anual',
                'extra_manual' => 'Cargo Extra Manual',
                default => 'Mensualidad',
            };
            $periodo = ((int) $d['periodo_mes'] > 0)
                ? sprintf('%02d/%04d', (int) $d['periodo_mes'], (int) $d['periodo_anio'])
                : 'Año ' . (int) $d['periodo_anio'];

            $itemizedRows[] = [
                (string) $d['rep_nombre'],
                (string) $d['rep_cedula'],
                (string) $d['alumno_nombre'],
                (string) $d['categoria_nombre'],
                (string) $d['condicion_nombre'],
                $tipoLabel,
                (string) $d['concepto'],
                $periodo,
                (string) $d['fecha_emision'],
                (string) $d['fecha_vencimiento'],
                $monto,
                $pagado,
                $saldo,
                $saldoBs,
                strtoupper((string) $d['estado']),
            ];
        }

        $detailTotalIdx = count($itemizedRows);
        $itemizedRows[] = [
            'TOTAL PENDIENTE',
            count($detailRows) . ' cuota(s)',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            round($detCargo, 2),
            round($detPagado, 2),
            round($detSaldoUsd, 2),
            round($detSaldoBs, 2),
            '',
        ];

        $binary = SimpleXlsx::buildWorkbook([
            [
                'name' => 'Resumen CxC General',
                'rows' => $summaryRows,
                'headerRows' => [0, 2],
                'totalRows' => [$summaryTotalIdx],
                'numericCols' => [7, 8, 9, 10, 11],
            ],
            [
                'name' => 'Detalle Cuotas Pendientes',
                'rows' => $itemizedRows,
                'headerRows' => [0, 2],
                'totalRows' => [$detailTotalIdx],
                'numericCols' => [10, 11, 12, 13],
            ],
        ]);

        $filename = 'cuentas_por_cobrar_cantera_granate_carabobofc_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) strlen($binary));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $binary;
        exit;
    }

    public static function downloadBulkEnrollmentTemplateXlsx(array $openCategories, array $activeConditions): void
    {
        $catExample1 = $openCategories[1]['nombre'] ?? ($openCategories[0]['nombre'] ?? 'Sub-8');
        $catExample2 = $openCategories[3]['nombre'] ?? ($openCategories[0]['nombre'] ?? 'Sub-12');
        $condExample1 = $activeConditions[0]['nombre'] ?? 'Regular';
        $condExample2 = $activeConditions[1]['nombre'] ?? $condExample1;

        $rows = [
            [
                'rep_cedula',
                'rep_nombre',
                'rep_telefono',
                'rep_email',
                'rep_direccion',
                'alumno_nombre',
                'alumno_cedula_escolar',
                'categoria',
                'condicion',
                'fecha_nacimiento',
            ],
            [
                'V-20111222',
                'Andrés Felipe Rojas',
                '0414-7778899',
                'arojas@ejemplo.com',
                'Naguanagua, Carabobo',
                'Gabriel Andrés Rojas',
                'CE-2026-101',
                $catExample1,
                $condExample1,
                '2018-05-14',
            ],
            [
                'V-20111222',
                'Andrés Felipe Rojas',
                '0414-7778899',
                'arojas@ejemplo.com',
                'Naguanagua, Carabobo',
                'Diego Alejandro Rojas',
                'CE-2026-102',
                $catExample2,
                $condExample2,
                '2014-10-02',
            ],
        ];

        $catalogRows = [
            ['CANTERA GRANATE CARABOBO FC — CATÁLOGOS VÁLIDOS PARA CARGA MASIVA'],
            ['Categorías Abiertas (Temporada)', 'Condiciones Activas', 'Tarifa Mensual (USD)'],
        ];
        $max = max(count($openCategories), count($activeConditions));
        for ($i = 0; $i < $max; $i++) {
            $catalogRows[] = [
                $openCategories[$i]['nombre'] ?? '',
                $activeConditions[$i]['nombre'] ?? '',
                isset($activeConditions[$i]['tarifa_usd']) ? round((float) $activeConditions[$i]['tarifa_usd'], 2) : '',
            ];
        }

        $binary = SimpleXlsx::buildWorkbook([
            [
                'name' => 'Plantilla_Ingresos',
                'rows' => $rows,
                'headerRows' => [0],
            ],
            [
                'name' => 'Catalogos_Validos',
                'rows' => $catalogRows,
                'headerRows' => [0, 1],
                'numericCols' => [2],
            ],
        ]);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="plantilla_carga_masiva_cantera_granate.xlsx"');
        header('Content-Length: ' . (string) strlen($binary));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $binary;
        exit;
    }
}
