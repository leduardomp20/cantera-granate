<?php
use App\Core\Csrf;
?>
<div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-[#111111]">Dashboard y Cuentas por Cobrar</h1>
        <p class="text-sm text-gray-600">Resumen financiero, cargos manuales, saldos a favor y solvencia — Período: <strong><?= e($currentPeriodLabel) ?></strong></p>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="button" id="btnOpenManualChargeModal"
                class="px-4 py-3 rounded-2xl bg-[#111111] hover:bg-[#7A1C24] text-white text-xs font-bold shadow-sm border border-[#C5A059]/60 transition">
            + Anexar Cargo Manual
        </button>

        <!-- Widget rapido de Tasa de Cambio del Dia -->
        <div class="bg-white border border-[#C5A059]/50 rounded-2xl p-3.5 shadow-sm flex flex-wrap items-center gap-3">
        <div>
            <div class="text-[11px] uppercase tracking-wider font-bold text-gray-500">Tasa Oficial Vigente</div>
            <div class="text-lg font-black text-[#7A1C24]" id="dashboardRateDisplay">
                <?= number_format((float) $currentRate['tasa_bs_usd'], 4, ',', '.') ?> Bs/USD
            </div>
        </div>
        <form id="quickRateForm" class="flex items-center gap-2">
            <?= Csrf::field() ?>
            <input type="number" step="0.0001" min="0.01" name="tasa_bs_usd" id="quickRateInput"
                   value="<?= e((string) round((float) $currentRate['tasa_bs_usd'], 2)) ?>"
                   class="w-28 px-3 py-1.5 text-sm rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24]">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white text-xs font-bold transition">
                Actualizar Tasa
            </button>
        </form>
    </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-7">
    <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm border-t-4 border-t-[#7A1C24]">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-500">Recaudado en el Mes</div>
        <div class="text-2xl font-black text-[#111111] mt-1"><?= e(format_usd($monthlyTotals['total_usd'] ?? 0)) ?></div>
        <div class="text-xs font-semibold text-[#7A1C24] mt-1"><?= e(format_bs($monthlyTotals['total_bs'] ?? 0)) ?> (<?= (int) ($monthlyTotals['cantidad'] ?? 0) ?> pagos)</div>
        <?php if ((float) ($monthlyTotals['credito_aplicado_usd'] ?? 0) >= 0.01): ?>
            <div class="text-[11px] font-semibold text-amber-800 mt-1">Compensado con saldo a favor: <?= e(format_usd($monthlyTotals['credito_aplicado_usd'])) ?> (no duplicado)</div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm border-t-4 border-t-[#C5A059]">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-500">Total Pendiente por Cobrar</div>
        <div class="text-2xl font-black text-[#111111] mt-1"><?= e(format_usd($pendingTotalUsd)) ?></div>
        <div class="text-xs font-semibold text-gray-600 mt-1">Equivalente: <?= e(format_bs($pendingTotalBs)) ?></div>
        <?php if (($totalCreditBalanceUsd ?? 0) >= 0.01): ?>
            <div class="text-[11px] font-bold text-amber-800 mt-1">Saldos a favor acumulados: <?= e(format_usd($totalCreditBalanceUsd)) ?></div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm border-t-4 border-t-emerald-600">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-500">Estado de Solvencia</div>
        <div class="flex items-baseline gap-3 mt-1">
            <span class="text-2xl font-black text-emerald-700"><?= (int) $solventesCount ?> <span class="text-xs font-bold">Solventes</span></span>
            <span class="text-gray-300">|</span>
            <span class="text-2xl font-black text-red-700"><?= (int) $morososCount ?> <span class="text-xs font-bold">Morosos</span></span>
        </div>
        <div class="text-xs text-gray-500 mt-1">Alumnos activos al <?= date('d/m/Y') ?></div>
    </div>

    <a href="<?= e(base_url('/admin/pagos-pendientes')) ?>" class="bg-gradient-to-br from-[#5E1219] to-[#7A1C24] text-white rounded-2xl p-5 shadow-md hover:shadow-lg transition border border-[#C5A059]/40">
        <div class="text-xs font-bold uppercase tracking-wider text-[#C5A059]">Bandeja de Verificación</div>
        <div class="text-3xl font-black mt-1"><?= (int) $pendingPaymentsCount ?></div>
        <div class="text-xs text-white/85 mt-1">Pagos pendientes por aprobar →</div>
    </a>
</div>

<!-- Tabla de Solventes vs Morosos -->
<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-[#111111]">Listado de Alumnos Solventes vs. Morosos</h2>
            <p class="text-xs text-gray-500">Filtre por categoría deportiva, nombre/cédula del representante o estado de cuenta.</p>
        </div>

        <form method="GET" action="<?= e(base_url('/admin')) ?>" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Buscar alumno o representante..."
                   class="px-3 py-2 text-sm rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24]">

            <select name="categoria_id" class="px-3 py-2 text-sm rounded-xl border border-gray-300 bg-white">
                <option value="">Todas las categorías</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (int) ($filters['categoria_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="estado" class="px-3 py-2 text-sm rounded-xl border border-gray-300 bg-white">
                <option value="">Todos los estados</option>
                <option value="moroso" <?= ($filters['estado'] ?? '') === 'moroso' ? 'selected' : '' ?>>Solo Morosos</option>
                <option value="solvente" <?= ($filters['estado'] ?? '') === 'solvente' ? 'selected' : '' ?>>Solo Solventes</option>
            </select>

            <button type="submit" class="px-4 py-2 rounded-xl bg-[#111111] hover:bg-[#7A1C24] text-white text-sm font-semibold transition">
                Filtrar
            </button>
            <?php
            $exportCxcQuery = http_build_query([
                'q' => $filters['q'] ?? '',
                'categoria_id' => $filters['categoria_id'] ?? '',
                'estado' => $filters['estado'] ?? '',
            ]);
            ?>
            <a href="<?= e(base_url('/admin/cuentas-por-cobrar/exportar?' . $exportCxcQuery)) ?>"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold shadow-sm transition">
                ⬇ Exportar CxC a Excel (.xlsx)
            </a>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3">Alumno</th>
                    <th class="px-4 py-3">Categoría</th>
                    <th class="px-4 py-3">Condición</th>
                    <th class="px-4 py-3">Representante</th>
                    <th class="px-4 py-3 text-right">Deuda USD</th>
                    <th class="px-4 py-3 text-right">Deuda Bs</th>
                    <th class="px-4 py-3 text-center">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($solvencyList)): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">No hay alumnos registrados con los criterios seleccionados.</td>
                    </tr>
                <?php else: ?>
                    <?php $tasaVal = max(0.0001, (float) $currentRate['tasa_bs_usd']); ?>
                    <?php foreach ($solvencyList as $row): ?>
                        <?php
                        $deuda = (float) $row['deuda_usd'];
                        $isSolvente = $deuda <= 0.009;
                        ?>
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#111111]"><?= e($row['alumno_nombre']) ?></div>
                                <div class="text-xs text-gray-500">ID: <?= e($row['cedula_escolar']) ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#7A1C24]/10 text-[#7A1C24]">
                                    <?= e($row['categoria_nombre']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-gray-700">
                                <?= e($row['condicion_nombre']) ?> (<?= e(format_usd($row['tarifa_usd'])) ?>)
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium"><?= e($row['rep_nombre']) ?></div>
                                <div class="text-xs text-gray-500"><?= e($row['rep_cedula']) ?> · <?= e($row['rep_telefono']) ?></div>
                                <?php if ((float) ($row['saldo_favor_usd'] ?? 0) >= 0.01): ?>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                            Saldo a favor: <?= e(format_usd($row['saldo_favor_usd'])) ?> (<?= e(format_bs((float) $row['saldo_favor_usd'] * $tasaVal)) ?>)
                                        </span>
                                        <?php if (!$isSolvente): ?>
                                            <a href="<?= e(base_url('/admin/caja?cedula=' . urlencode($row['rep_cedula']) . '&aplicar_saldo=1')) ?>"
                                               class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#7A1C24] hover:bg-[#5E1219] text-white transition">
                                                ⚡ Aplicar Saldo a Favor
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right font-bold <?= $isSolvente ? 'text-emerald-700' : 'text-red-700' ?>">
                                <?= e(format_usd($deuda)) ?>
                                <?php if ((float) ($row['deuda_inscripcion_usd'] ?? 0) > 0.009): ?>
                                    <div class="text-[10px] font-semibold text-amber-800">
                                        Incl. Insc. Anual: <?= e(format_usd($row['deuda_inscripcion_usd'])) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ((float) ($row['deuda_extra_usd'] ?? 0) > 0.009): ?>
                                    <div class="text-[10px] font-semibold text-[#7A1C24]">
                                        Incl. Cargos Extra: <?= e(format_usd($row['deuda_extra_usd'])) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right text-gray-700">
                                <?= e(format_bs($deuda * $tasaVal)) ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <?php if ($isSolvente): ?>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                        Solvente
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800">
                                        Moroso (<?= (int) $row['cuotas_pendientes'] ?>)
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Tabla de Cargos Manuales Extras -->
<div class="mt-8 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-[#111111]">Cargos y Deudas Manuales Extras</h2>
            <p class="text-xs text-gray-500">Uniformes extras, torneos, carnets u otros conceptos fuera de la facturación mensual automática.</p>
        </div>
        <button type="button" id="btnOpenManualChargeModal2"
                class="px-4 py-2 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white text-xs font-bold transition">
            + Anexar Cargo Manual
        </button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-gray-50 uppercase text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3">Emisión / Vence</th>
                    <th class="px-4 py-3">Representante</th>
                    <th class="px-4 py-3">Alumno / Destino</th>
                    <th class="px-4 py-3">Concepto</th>
                    <th class="px-4 py-3 text-right">Monto USD</th>
                    <th class="px-4 py-3 text-right">Saldo Pend.</th>
                    <th class="px-4 py-3 text-center">Estado</th>
                    <th class="px-4 py-3 text-center">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($manualCharges)): ?>
                    <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">No hay cargos manuales extras registrados todavía.</td></tr>
                <?php else: ?>
                    <?php foreach ($manualCharges as $mc): ?>
                        <?php
                        $mcEstado = (string) $mc['estado'];
                        $canCancel = ($mcEstado === 'pendiente' && (float) $mc['monto_pagado_usd'] <= 0.009 && (int) $mc['pagos_vinculados'] === 0);
                        $badgeCls = match ($mcEstado) {
                            'pagado' => 'bg-emerald-100 text-emerald-800',
                            'parcial' => 'bg-amber-100 text-amber-800',
                            'anulado' => 'bg-gray-200 text-gray-600 line-through',
                            default => 'bg-red-100 text-red-800',
                        };
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-600">
                                <div class="font-semibold text-[#111111]"><?= e(format_date($mc['fecha_emision'])) ?></div>
                                <div class="text-[11px]">Vence: <?= e(format_date($mc['fecha_vencimiento'])) ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#111111]"><?= e($mc['rep_nombre']) ?></div>
                                <div class="text-[11px] text-gray-500"><?= e($mc['rep_cedula']) ?></div>
                            </td>
                            <td class="px-4 py-3 font-medium"><?= e($mc['alumno_nombre']) ?></td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#7A1C24]"><?= e($mc['concepto']) ?></div>
                                <div class="text-[10px] text-gray-500">Por: <?= e($mc['creado_por_nombre']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold"><?= e(format_usd($mc['monto_usd'])) ?></td>
                            <td class="px-4 py-3 text-right font-bold"><?= e(format_usd($mc['saldo_usd'])) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase <?= $badgeCls ?>">
                                    <?= e($mcEstado) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <?php if ($canCancel): ?>
                                    <form action="<?= e(base_url('/admin/cargos-manuales/' . $mc['id'] . '/anular')) ?>" method="POST"
                                          onsubmit="return confirm('¿Anular este cargo manual?');">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-red-200 text-red-700 hover:bg-red-50 font-bold">
                                            Anular
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-[11px] text-gray-400">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Anexar Cargo Manual -->
<div id="manualChargeModal" class="fixed inset-0 bg-black/65 z-40 hidden items-center justify-center p-4 overflow-y-auto"
     data-rate="<?= e((string) $currentRate['tasa_bs_usd']) ?>">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden border border-[#C5A059]/40 my-6">
        <div class="bg-gradient-to-r from-[#5E1219] to-[#7A1C24] text-white px-6 py-4 flex items-center justify-between border-b-2 border-[#C5A059]">
            <div>
                <h3 class="text-lg font-bold">Anexar Cargo Manual Extra</h3>
                <p class="text-xs text-white/80">Uniformes, torneos, carnets o conceptos fuera de mensualidad</p>
            </div>
            <button type="button" id="closeManualChargeModal" class="text-white/80 hover:text-white text-2xl leading-none">&times;</button>
        </div>

        <form action="<?= e(base_url('/admin/cargos-manuales')) ?>" method="POST" class="p-6 space-y-4">
            <?= Csrf::field() ?>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Filtrar Representante (Cédula o Nombre)</label>
                <input type="text" id="mcRepSearch" placeholder="Escriba para filtrar lista..."
                       class="w-full h-10 px-3 rounded-xl border border-gray-300 text-sm mb-2">
                <label class="block text-xs font-bold text-gray-700 mb-1">Representante *</label>
                <select name="representante_id" id="mcRepSelect" required
                        class="w-full h-11 px-3 rounded-xl border border-gray-300 text-sm bg-white">
                    <option value="">Seleccione un representante...</option>
                    <?php foreach ($representatives as $rep): ?>
                        <option value="<?= (int) $rep['id'] ?>"
                                data-search="<?= e(strtolower($rep['cedula'] . ' ' . $rep['nombre_completo'])) ?>">
                            <?= e($rep['cedula']) ?> — <?= e($rep['nombre_completo']) ?> (<?= (int) $rep['total_hijos'] ?> hijo(s))
                        </option>
                    <?php endforeach; ?>
                </select>
                <div id="mcRepCreditHint" class="hidden mt-1.5 text-xs font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-1.5"></div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Alumno Asociado</label>
                <select name="alumno_id" id="mcAlumnoSelect"
                        class="w-full h-11 px-3 rounded-xl border border-gray-300 text-sm bg-white">
                    <option value="">General / Representante (aplica a la familia)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Concepto / Motivo *</label>
                <input type="text" name="concepto" required maxlength="160"
                       placeholder="Ej. Uniforme Extra Juego + Medias"
                       class="w-full h-11 px-3 rounded-xl border border-gray-300 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Monto USD *</label>
                    <input type="number" name="monto_usd" id="mcMontoUsd" step="0.01" min="0.01" required placeholder="0.00"
                           class="w-full h-11 px-3 rounded-xl border border-gray-300 text-sm font-bold">
                    <div class="text-[11px] text-gray-500 mt-1" id="mcMontoBsHint">Equiv: Bs. 0,00</div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Fecha Emisión *</label>
                    <input type="date" name="fecha_emision" value="<?= date('Y-m-d') ?>" required
                           class="w-full h-11 px-3 rounded-xl border border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Vencimiento *</label>
                    <input type="date" name="fecha_vencimiento" value="<?= date('Y-m-d', strtotime('+15 days')) ?>" required
                           class="w-full h-11 px-3 rounded-xl border border-gray-300 text-sm">
                </div>
            </div>

            <label class="flex items-start gap-2 text-xs text-gray-700 cursor-pointer bg-gray-50 p-3 rounded-xl border border-gray-200">
                <input type="checkbox" name="aplicar_saldo_favor" value="1" checked class="w-4 h-4 mt-0.5 accent-[#7A1C24]">
                <span>Aplicar saldo a favor automáticamente si el representante dispone de crédito</span>
            </label>

            <div class="pt-2 flex justify-end gap-2">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white text-sm font-bold shadow transition">
                    Guardar Cargo Manual
                </button>
            </div>
        </form>
    </div>
</div>
