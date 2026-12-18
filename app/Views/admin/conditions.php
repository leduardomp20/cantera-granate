<?php
use App\Core\Csrf;
?>
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-[#111111]">Definición de Condiciones, Tarifas e Inscripción Anual</h1>
    <p class="text-sm text-gray-600">Configure los planes de mensualidad en USD y la tarifa de inscripción única anual con su mes de renovación automática.</p>
</div>

<!-- Configuracion de Inscripcion Anual (Pago Unico) -->
<div class="bg-white rounded-2xl p-6 border border-[#C5A059]/60 shadow-sm border-t-4 border-t-[#C5A059] mb-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-gray-100">
        <div>
            <h2 class="text-base font-bold text-[#111111]">Inscripción Anual (Pago Único y Renovación Automática)</h2>
            <p class="text-xs text-gray-500">Tarifa por defecto al marcar "Inscripción Anual" en nuevos ingresos y monto aplicado en la renovación anual del Cron Job.</p>
        </div>
        <span class="px-3 py-1 rounded-full text-[11px] font-bold <?= (int) ($regConfig['activo'] ?? 1) === 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' ?>">
            <?= (int) ($regConfig['activo'] ?? 1) === 1 ? 'Renovación Activa' : 'Renovación Pausada' ?>
        </span>
    </div>

    <form action="<?= e(base_url('/admin/condiciones/inscripcion-anual')) ?>" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
        <?= Csrf::field() ?>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Tarifa Inscripción Única (USD) *</label>
            <input type="number" name="tarifa_inscripcion_usd" step="0.01" min="0" required
                   value="<?= e(number_format((float) ($regConfig['tarifa_inscripcion_usd'] ?? 25), 2, '.', '')) ?>"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm font-bold">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Mes de Renovación Anual *</label>
            <select name="mes_renovacion" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm bg-white">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= (int) ($regConfig['mes_renovacion'] ?? 1) === $m ? 'selected' : '' ?>>
                        <?= e(month_name_es($m)) ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="flex items-center h-10">
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 cursor-pointer">
                <input type="checkbox" name="activo" value="1" <?= (int) ($regConfig['activo'] ?? 1) === 1 ? 'checked' : '' ?> class="w-4 h-4 accent-[#7A1C24]">
                <span>Renovar deuda automáticamente cada año en el Cron</span>
            </label>
        </div>
        <div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#111111] hover:bg-[#7A1C24] text-white font-bold text-sm transition">
                Guardar Config. Inscripción
            </button>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Nueva Condicion -->
    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm border-t-4 border-t-[#7A1C24] h-fit">
        <h2 class="text-lg font-bold mb-4">Crear Nueva Condición</h2>
        <form action="<?= e(base_url('/admin/condiciones')) ?>" method="POST" class="space-y-4">
            <?= Csrf::field() ?>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nombre de la Condición *</label>
                <input type="text" name="nombre" required maxlength="80" placeholder="Ej. Convenio Colegios"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Tarifa Mensual (USD) *</label>
                <input type="number" name="tarifa_usd" step="0.01" min="0" required placeholder="25.00"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm font-bold">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Descripción</label>
                <textarea name="descripcion" rows="2" maxlength="220" placeholder="Detalle del beneficio o criterio"
                          class="w-full px-3.5 py-2 rounded-xl border border-gray-300 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold text-sm transition">
                + Guardar Condición
            </button>
        </form>
    </div>

    <!-- Listado de Condiciones -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100">
            <h2 class="text-lg font-bold">Condiciones Configuradas</h2>
        </div>
        <div class="divide-y divide-gray-100">
            <?php foreach ($conditions as $c): ?>
                <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-base text-[#111111]"><?= e($c['nombre']) ?></span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= (int) $c['activo'] === 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600' ?>">
                                <?= (int) $c['activo'] === 1 ? 'Activa' : 'Inactiva' ?>
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                <?= (int) $c['total_alumnos'] ?> alumno(s)
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1"><?= e($c['descripcion'] ?: 'Sin descripción') ?></p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <div class="text-right">
                            <div class="text-xl font-black text-[#7A1C24]"><?= e(format_usd($c['tarifa_usd'])) ?></div>
                            <div class="text-[11px] text-gray-500">mensuales</div>
                        </div>

                        <button type="button"
                                class="btn-edit-condition px-3 py-2 rounded-xl border border-gray-300 hover:bg-gray-100 text-xs font-bold"
                                data-condition='<?= e(json_encode([
                                    'id' => (int) $c['id'],
                                    'nombre' => $c['nombre'],
                                    'descripcion' => $c['descripcion'] ?? '',
                                    'tarifa_usd' => (float) $c['tarifa_usd'],
                                    'activo' => (int) $c['activo'],
                                ])) ?>'>
                            Editar
                        </button>

                        <form action="<?= e(base_url('/admin/condiciones/' . $c['id'] . '/eliminar')) ?>" method="POST"
                              onsubmit="return confirm('¿Seguro que desea eliminar o desactivar esta condición?');">
                            <?= Csrf::field() ?>
                            <button type="submit" class="px-3 py-2 rounded-xl border border-red-200 text-red-700 hover:bg-red-50 text-xs font-bold">
                                Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal Editar Condicion -->
<div id="editConditionModal" class="fixed inset-0 bg-black/60 z-40 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold">Editar Condición</h3>
            <button type="button" id="closeEditConditionModal" class="text-2xl text-gray-500">&times;</button>
        </div>
        <form id="editConditionForm" method="POST" action="" class="space-y-4">
            <?= Csrf::field() ?>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nombre</label>
                <input type="text" name="nombre" id="editCondNombre" required class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Tarifa Mensual (USD)</label>
                <input type="number" name="tarifa_usd" id="editCondTarifa" step="0.01" min="0" required class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm font-bold">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Descripción</label>
                <textarea name="descripcion" id="editCondDesc" rows="2" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                <input type="checkbox" name="activo" id="editCondActivo" value="1" class="w-4 h-4 accent-[#7A1C24]">
                <span>Condición Activa</span>
            </label>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white text-sm font-bold">
                    Actualizar Condición
                </button>
            </div>
        </form>
    </div>
</div>
