<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-[#111111]">Bandeja de Verificación de Pagos</h1>
        <p class="text-sm text-gray-600">Revise el comprobante, el desglose por alumno y apruebe para emitir el recibo PDF oficial.</p>
    </div>
    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#C5A059]/20 text-[#5E1219] border border-[#C5A059]">
        <?= count($pendingPayments) ?> pago(s) por verificar
    </span>
</div>

<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3">Fecha Reporte</th>
                    <th class="px-4 py-3">Representante</th>
                    <th class="px-4 py-3">Hijos Incluidos</th>
                    <th class="px-4 py-3">Método / Ref.</th>
                    <th class="px-4 py-3 text-right">Monto Bs</th>
                    <th class="px-4 py-3 text-right">Equiv. USD</th>
                    <th class="px-4 py-3 text-center">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100" id="pendingPaymentsBody">
                <?php if (empty($pendingPayments)): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-gray-500">
                            No hay pagos pendientes por verificar en este momento.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pendingPayments as $p): ?>
                        <tr class="hover:bg-gray-50" data-payment-row="<?= (int) $p['id'] ?>">
                            <td class="px-4 py-3 text-xs text-gray-600">
                                <div class="font-semibold text-[#111111]"><?= e(format_date($p['fecha_pago'])) ?></div>
                                <div>Envío: <?= e(format_date($p['created_at'], 'd/m H:i')) ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#111111]"><?= e($p['rep_nombre']) ?></div>
                                <div class="text-xs text-gray-500"><?= e($p['rep_cedula']) ?> · <?= e($p['rep_telefono']) ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs font-semibold text-[#7A1C24]"><?= e($p['alumnos_resumen'] ?: 'Sin detalle') ?></div>
                                <div class="text-[11px] text-gray-500"><?= (int) $p['total_items'] ?> cuota(s)</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold"><?= e(payment_method_label((string) $p['metodo_pago'])) ?></div>
                                <div class="text-xs text-gray-500">
                                    <?= e($p['banco_emisor'] ?? '—') ?> · Ref: <strong><?= e($p['referencia'] ?? 'N/A') ?></strong>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold"><?= e(format_bs($p['monto_bs'])) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-[#7A1C24]"><?= e(format_usd($p['monto_usd'])) ?></td>
                            <td class="px-4 py-3 text-center">
                                <button type="button"
                                        class="btn-inspect-payment px-3.5 py-2 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white text-xs font-bold transition"
                                        data-payment-id="<?= (int) $p['id'] ?>">
                                    Revisar Comprobante
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal de Inspeccion y Aprobacion/Rechazo -->
<div id="verifyPaymentModal" class="fixed inset-0 bg-black/70 z-40 hidden items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-5xl w-full shadow-2xl overflow-hidden border border-[#C5A059]/40 my-6">
        <div class="bg-gradient-to-r from-[#5E1219] to-[#7A1C24] text-white px-6 py-4 flex items-center justify-between border-b-2 border-[#C5A059]">
            <div>
                <h3 class="text-lg font-bold" id="modalPayTitle">Verificación de Pago</h3>
                <p class="text-xs text-white/80" id="modalPaySubtitle"></p>
            </div>
            <button type="button" id="closeVerifyModal" class="text-white/80 hover:text-white text-2xl leading-none">&times;</button>
        </div>

        <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-6 max-h-[80vh] overflow-y-auto">
            <!-- Visor del Comprobante -->
            <div>
                <h4 class="text-xs uppercase font-bold tracking-wider text-gray-500 mb-2">Comprobante Adjunto</h4>
                <div id="modalProofViewer" class="bg-gray-100 rounded-xl border border-gray-200 min-h-[320px] flex items-center justify-center overflow-hidden p-2">
                    <span class="text-sm text-gray-500">Cargando comprobante...</span>
                </div>
                <div class="mt-2 text-right">
                    <a id="modalProofExternal" href="#" target="_blank" class="text-xs font-semibold text-[#7A1C24] hover:underline hidden">
                        Abrir comprobante en nueva pestaña ↗
                    </a>
                </div>
            </div>

            <!-- Desglose y Acciones -->
            <div class="flex flex-col justify-between space-y-4">
                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-200 grid grid-cols-2 gap-3 text-xs" id="modalPayMeta"></div>

                    <div>
                        <h4 class="text-xs uppercase font-bold tracking-wider text-gray-500 mb-2">Desglose por Niño y Cuota</h4>
                        <div class="border border-gray-200 rounded-xl overflow-hidden">
                            <table class="w-full text-xs">
                                <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Alumno</th>
                                        <th class="px-3 py-2 text-left">Concepto</th>
                                        <th class="px-3 py-2 text-right">Aplicado</th>
                                    </tr>
                                </thead>
                                <tbody id="modalPayDetails" class="divide-y divide-gray-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <div id="rejectReasonBox" class="hidden bg-red-50 border border-red-200 rounded-xl p-3">
                        <label for="rejectReasonInput" class="block text-xs font-bold text-red-900 mb-1">Motivo del Rechazo (obligatorio)</label>
                        <textarea id="rejectReasonInput" rows="2" placeholder="Ej. Referencia no localizada en estado de cuenta / Monto insuficiente"
                                  class="w-full px-3 py-2 text-xs rounded-lg border border-red-300 focus:outline-none focus:ring-2 focus:ring-red-600"></textarea>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-200 flex flex-wrap items-center justify-end gap-3">
                    <button type="button" id="btnShowReject" class="px-4 py-2.5 rounded-xl border border-red-300 text-red-700 hover:bg-red-50 text-xs font-bold transition">
                        Rechazar Pago
                    </button>
                    <button type="button" id="btnConfirmReject" class="hidden px-4 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white text-xs font-bold transition">
                        Confirmar Rechazo
                    </button>
                    <button type="button" id="btnApprovePayment" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow transition">
                        ✓ Aprobar y Emitir Recibo PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
