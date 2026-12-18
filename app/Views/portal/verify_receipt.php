<div class="max-w-2xl mx-auto bg-white rounded-3xl p-6 sm:p-8 border border-gray-200 shadow-sm space-y-6">
    <div class="border-b border-gray-100 pb-4">
        <span class="text-[11px] uppercase tracking-widest font-bold text-[#7A1C24]">Autenticidad Digital</span>
        <h2 class="text-2xl font-black text-[#111111]">Verificar Recibo Oficial</h2>
        <p class="text-xs text-gray-600 mt-1">Ingrese el número correlativo (ej. REC-0001) y el código de verificación impreso en el PDF.</p>
    </div>

    <form method="GET" action="<?= e(base_url('/verificar-recibo')) ?>" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">N° Recibo</label>
            <input type="text" name="codigo" value="<?= e($codigo) ?>" required placeholder="REC-0001"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm font-bold uppercase">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Código Verificación</label>
            <input type="text" name="verificacion" value="<?= e($verificacion) ?>" required placeholder="CFC-XXXX..."
                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm font-bold uppercase">
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold text-sm">
                Verificar
            </button>
        </div>
    </form>

    <?php if ($searched): ?>
        <?php if ($receipt): ?>
            <div class="rounded-2xl border-2 border-emerald-500 bg-emerald-50/50 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="px-3 py-1 rounded-full bg-emerald-600 text-white text-xs font-bold">✓ RECIBO AUTÉNTICO</span>
                    <span class="font-black text-[#7A1C24]"><?= e($receipt['codigo_recibo']) ?></span>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div><strong>Representante:</strong> <?= e($receipt['rep_nombre']) ?></div>
                    <div><strong>Cédula:</strong> <?= e($receipt['rep_cedula']) ?></div>
                    <div><strong>Fecha Pago:</strong> <?= e(format_date($receipt['fecha_pago'])) ?></div>
                    <div><strong>Método:</strong> <?= e(payment_method_label((string) $receipt['metodo_pago'])) ?></div>
                    <div><strong>Monto Bs:</strong> <?= e(format_bs($receipt['monto_bs'])) ?></div>
                    <div><strong>Equivalente USD:</strong> <?= e(format_usd($receipt['monto_usd'])) ?></div>
                </div>
                <div class="pt-2 border-t border-emerald-200">
                    <div class="text-xs font-bold mb-1">Alumnos incluidos:</div>
                    <ul class="text-xs space-y-1">
                        <?php foreach ($details as $d): ?>
                            <li>• <strong><?= e($d['alumno_nombre']) ?></strong> (<?= e($d['categoria_nombre']) ?>) — <?= e($d['concepto']) ?>: <strong><?= e(format_usd($d['monto_aplicado_usd'])) ?></strong></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php else: ?>
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-xs font-semibold text-red-800">
                No se encontró ningún recibo aprobado que coincida con esa combinación de número y código de verificación.
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
