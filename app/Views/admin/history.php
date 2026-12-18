<?php
use App\Core\Csrf;

$exportQuery = http_build_query([
    'q' => $filters['search'],
    'categoria_id' => $filters['categoria_id'] ?? '',
    'fecha_desde' => $filters['fecha_desde'],
    'fecha_hasta' => $filters['fecha_hasta'],
]);
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-[#111111]">Historial de Pagos Aprobados</h1>
        <p class="text-sm text-gray-600">Auditoría completa de ingresos aprobados, tasa congelada, recibos correlativos y exportación Excel/CSV.</p>
    </div>
    <a href="<?= e(base_url('/admin/historial/exportar?' . $exportQuery)) ?>"
       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow transition">
        ⬇ Exportar CSV / Excel
    </a>
</div>

<div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm mb-6">
    <form method="GET" action="<?= e(base_url('/admin/historial')) ?>" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
        <div class="md:col-span-2">
            <label class="block text-xs font-bold text-gray-600 mb-1">Buscar (Representante, Niño, Referencia, Recibo)</label>
            <input type="text" name="q" value="<?= e($filters['search']) ?>" placeholder="Ej. REC-0001 o Mendoza"
                   class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1">Categoría</label>
            <select name="categoria_id" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                <option value="">Todas</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (int) ($filters['categoria_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-600 mb-1">Desde</label>
            <input type="date" name="fecha_desde" value="<?= e($filters['fecha_desde']) ?>" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
        </div>
        <div class="flex gap-2">
            <div class="flex-1">
                <label class="block text-xs font-bold text-gray-600 mb-1">Hasta</label>
                <input type="date" name="fecha_hasta" value="<?= e($filters['fecha_hasta']) ?>" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white text-sm font-bold self-end">
                Filtrar
            </button>
        </div>
    </form>

    <div class="mt-4 pt-3 border-t border-gray-100 flex flex-wrap gap-6 text-xs">
        <div>Registros mostrados: <strong><?= count($payments) ?></strong></div>
        <div>Total Aplicado USD: <strong class="text-[#7A1C24]"><?= e(format_usd($summaryUsd)) ?></strong></div>
        <?php if (($summaryCreditUsd ?? 0) >= 0.01): ?>
            <div>Compensado con Saldo a Favor: <strong class="text-amber-800"><?= e(format_usd($summaryCreditUsd)) ?></strong></div>
            <div>Ingreso Nuevo Real USD: <strong class="text-emerald-700"><?= e(format_usd($summaryNetCashUsd ?? $summaryUsd)) ?></strong></div>
        <?php endif; ?>
        <div>Total Bs filtrado (tasas históricas): <strong><?= e(format_bs($summaryBs)) ?></strong></div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-gray-50 uppercase text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-3.5 py-3">Recibo</th>
                    <th class="px-3.5 py-3">Fecha</th>
                    <th class="px-3.5 py-3">Representante</th>
                    <th class="px-3.5 py-3">Niño(s) / Categoría</th>
                    <th class="px-3.5 py-3">Condición</th>
                    <th class="px-3.5 py-3">Método / Ref.</th>
                    <th class="px-3.5 py-3 text-right">Monto Bs</th>
                    <th class="px-3.5 py-3 text-right">Equiv. USD</th>
                    <th class="px-3.5 py-3 text-center">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($payments)): ?>
                    <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">No hay pagos aprobados con los filtros actuales.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-3.5 py-3 font-black text-[#7A1C24]">
                                <?= e($p['codigo_recibo'] ?? '—') ?>
                                <div class="text-[10px] font-normal text-gray-500 uppercase"><?= e($p['origen']) ?></div>
                            </td>
                            <td class="px-3.5 py-3"><?= e(format_date($p['fecha_pago'])) ?></td>
                            <td class="px-3.5 py-3">
                                <div class="font-bold text-[#111111]"><?= e($p['rep_nombre']) ?></div>
                                <div class="text-gray-500"><?= e($p['rep_cedula']) ?></div>
                            </td>
                            <td class="px-3.5 py-3">
                                <div class="font-semibold"><?= e($p['alumnos_nombres']) ?></div>
                                <div class="text-gray-500"><?= e($p['categorias_nombres']) ?></div>
                            </td>
                            <td class="px-3.5 py-3"><?= e($p['condiciones_nombres']) ?></td>
                            <td class="px-3.5 py-3">
                                <?php $sfAp = round((float) ($p['saldo_favor_aplicado_usd'] ?? 0), 2); ?>
                                <div>
                                    <?= e(payment_method_label((string) $p['metodo_pago'])) ?>
                                    <?php if ($sfAp >= 0.01 && (string) $p['metodo_pago'] !== 'saldo_favor'): ?>
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-bold">+ Saldo a Favor (<?= e(format_usd($sfAp)) ?>)</span>
                                    <?php elseif ($sfAp >= 0.01): ?>
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-bold">Crédito</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-gray-500">Ref: <?= e($p['referencia'] ?: 'N/A') ?> · Tasa: <?= number_format((float) $p['tasa_aplicada'], 2, ',', '.') ?></div>
                            </td>
                            <td class="px-3.5 py-3 text-right font-semibold"><?= e(format_bs($p['monto_bs'])) ?></td>
                            <td class="px-3.5 py-3 text-right font-bold text-emerald-700"><?= e(format_usd($p['monto_usd'])) ?></td>
                            <td class="px-3.5 py-3 text-center space-y-1">
                                <?php if (!empty($p['recibo_id'])): ?>
                                    <a href="<?= e(base_url('/admin/recibos/' . $p['recibo_id'] . '/pdf')) ?>" target="_blank"
                                       class="inline-block px-2.5 py-1 rounded-lg bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold">
                                        PDF
                                    </a>
                                    <form action="<?= e(base_url('/admin/recibos/' . $p['recibo_id'] . '/reenviar')) ?>" method="POST" class="inline">
                                        <?= Csrf::field() ?>
                                        <button type="submit" title="Reenviar por correo" class="px-2 py-1 rounded-lg border border-gray-300 hover:bg-gray-100 font-semibold">
                                            ✉
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
