<?php
use App\Core\Csrf;
?>
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-[#111111]">Motor de Facturación Mensual e Inscripción Anual (Cron Job)</h1>
    <p class="text-sm text-gray-600">Genera automáticamente el cargo mensual individual y la renovación anual de inscripción en cuentas por cobrar.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm border-t-4 border-t-[#7A1C24]">
        <h2 class="text-base font-bold mb-2">Facturación Mensual Manual</h2>
        <p class="text-xs text-gray-500 mb-4">El proceso es idempotente: si un alumno ya tiene cuota generada para ese mes, se omite automáticamente.</p>
        <form action="<?= e(base_url('/admin/facturacion/ejecutar')) ?>" method="POST" class="space-y-4">
            <?= Csrf::field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Mes</label>
                    <select name="mes" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $m === $currentMonth ? 'selected' : '' ?>><?= e(month_name_es($m)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Año</label>
                    <input type="number" name="anio" value="<?= (int) $currentYear ?>" min="2024" max="2100"
                           class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold text-sm transition">
                Generar Cuotas del Período
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm border-t-4 border-t-[#C5A059]">
        <h2 class="text-base font-bold mb-2">Renovación Anual de Inscripción</h2>
        <p class="text-xs text-gray-500 mb-4">
            Renueva el cargo único de inscripción anual en cuentas por cobrar para alumnos activos (mes automático configurado: <strong><?= e(month_name_es((int) ($regConfig['mes_renovacion'] ?? 1))) ?></strong>).
        </p>
        <form action="<?= e(base_url('/admin/facturacion/renovar-inscripcion')) ?>" method="POST" class="space-y-3.5">
            <?= Csrf::field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Año a Renovar</label>
                    <input type="number" name="anio" value="<?= (int) $currentYear ?>" min="2024" max="2100" required
                           class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Monto USD</label>
                    <input type="number" step="0.01" min="0" name="tarifa_inscripcion_usd"
                           value="<?= e(number_format((float) ($regConfig['tarifa_inscripcion_usd'] ?? 25), 2, '.', '')) ?>" required
                           class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm font-bold">
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                <input type="checkbox" name="exonerar_becados" value="1" checked class="w-4 h-4 accent-[#7A1C24]">
                <span>Exonerar alumnos con Beca 100%</span>
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#111111] hover:bg-[#7A1C24] text-white font-bold text-sm transition">
                Ejecutar Renovación Anual
            </button>
        </form>
    </div>

    <div class="bg-[#111111] text-white rounded-2xl p-6 shadow-sm border border-[#C5A059]/40">
        <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#C5A059] text-[#111111] text-[11px] font-bold uppercase mb-2">
            Configuración cPanel (HostingSSI)
        </span>
        <h2 class="text-base font-bold mb-2">Cron Job Día 1 de cada Mes (00:05 AM)</h2>
        <p class="text-xs text-gray-300 mb-3">En cPanel → <em>Cron Jobs</em> (<code>5 0 1 * *</code>):</p>
        <div class="bg-black/70 border border-white/15 rounded-xl p-3 font-mono text-[11px] text-[#C5A059] break-all">
            /usr/local/bin/php <?= e($cronPath) ?> >> /dev/null 2>&1
        </div>
        <p class="text-[11px] text-gray-400 mt-3">
            Genera las mensualidades del mes y, cuando coincide con el mes de renovación anual activo, renueva automáticamente la inscripción anual sin duplicados.
        </p>
    </div>
</div>

<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-gray-100">
        <h2 class="text-lg font-bold">Bitácora de Ejecuciones</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Tarea</th>
                    <th class="px-4 py-3">Período</th>
                    <th class="px-4 py-3 text-right">Generados</th>
                    <th class="px-4 py-3 text-right">Exonerados</th>
                    <th class="px-4 py-3 text-right">Omitidos</th>
                    <th class="px-4 py-3">Detalle</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($logs)): ?>
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Aún no existen ejecuciones registradas.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="px-4 py-3 text-xs text-gray-600"><?= e(format_date($log['created_at'], 'd/m/Y H:i')) ?></td>
                            <td class="px-4 py-3 font-semibold text-xs"><?= e($log['tarea']) ?></td>
                            <td class="px-4 py-3 text-xs font-bold"><?= (int) $log['periodo_mes'] > 0 ? e(month_name_es((int) $log['periodo_mes']) . ' ' . $log['periodo_anio']) : e('Anual ' . $log['periodo_anio']) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700"><?= (int) $log['generados'] ?></td>
                            <td class="px-4 py-3 text-right font-semibold text-amber-700"><?= (int) $log['exonerados'] ?></td>
                            <td class="px-4 py-3 text-right text-gray-500"><?= (int) $log['omitidos'] ?></td>
                            <td class="px-4 py-3 text-xs text-gray-600"><?= e($log['detalle']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
