<?php
use App\Core\Csrf;
?>
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-[#111111]">Tasa de Cambio del Día (Bs / USD)</h1>
    <p class="text-sm text-gray-600">Actualice la tasa oficial. Los pagos históricos conservan congelada la tasa de su fecha de registro.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm border-t-4 border-t-[#7A1C24]">
        <div class="text-xs uppercase font-bold tracking-wider text-gray-500">Tasa Activa Actual</div>
        <div class="text-3xl font-black text-[#7A1C24] my-2">
            <?= number_format((float) $currentRate['tasa_bs_usd'], 4, ',', '.') ?> <span class="text-base font-bold text-gray-600">Bs/USD</span>
        </div>
        <div class="text-xs text-gray-500 mb-6">
            Fuente: <?= e($currentRate['fuente'] ?? 'BCV') ?> · Actualizada: <?= e(format_date($currentRate['created_at'] ?? null, 'd/m/Y H:i')) ?>
        </div>

        <form action="<?= e(base_url('/admin/tasas')) ?>" method="POST" class="space-y-4">
            <?= Csrf::field() ?>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Nueva Tasa (Bs por 1 USD)</label>
                <input type="number" name="tasa_bs_usd" step="0.0001" min="0.01" required
                       value="<?= e((string) round((float) $currentRate['tasa_bs_usd'], 4)) ?>"
                       class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24]">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Fuente / Referencia</label>
                <input type="text" name="fuente" value="BCV / Oficial" required maxlength="80"
                       class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24]">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold transition">
                Guardar Nueva Tasa Oficial
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100">
            <h2 class="text-lg font-bold">Historial de Variaciones</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3">Fecha y Hora</th>
                        <th class="px-4 py-3">Tasa (Bs/USD)</th>
                        <th class="px-4 py-3">Fuente</th>
                        <th class="px-4 py-3">Registrado por</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($history as $item): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-600"><?= e(format_date($item['created_at'], 'd/m/Y H:i')) ?></td>
                            <td class="px-4 py-3 font-bold text-[#7A1C24]"><?= number_format((float) $item['tasa_bs_usd'], 4, ',', '.') ?> Bs</td>
                            <td class="px-4 py-3"><?= e($item['fuente']) ?></td>
                            <td class="px-4 py-3 text-gray-600"><?= e($item['usuario_nombre']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
