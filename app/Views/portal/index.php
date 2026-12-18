<div id="portalApp" data-rate="<?= e((string) $currentRate['tasa_bs_usd']) ?>" class="space-y-8">
    <!-- Hero + Validacion de Cedula + Tasa del Dia -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
        <div class="lg:col-span-2 bg-white rounded-3xl p-6 sm:p-8 border border-gray-200 shadow-sm flex flex-col justify-between">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#7A1C24]/10 text-[#7A1C24] mb-3">
                    ⚽ Identificación del Representante
                </span>
                <h2 class="text-2xl sm:text-3xl font-black text-[#111111] tracking-tight">
                    Reporte su Pago
                </h2>
                <p class="text-sm text-gray-600 mt-2">
                    Ingrese su Cédula de Identidad registrada para consultar su deuda.
                </p>
            </div>

            <form id="portalCedulaForm" class="mt-6 flex flex-col sm:flex-row gap-3">
                <div class="flex-1">
                    <label for="portalCedulaInput" class="sr-only">Cédula de Identidad</label>
                    <input type="text" id="portalCedulaInput" required placeholder="Ingrese su Cédula (ej. V-16450890)"
                           class="w-full px-4 py-3.5 rounded-2xl border-2 border-gray-200 focus:border-[#7A1C24] focus:outline-none text-base font-bold tracking-wide">
                </div>
                <button type="submit"
                        class="px-7 py-3.5 rounded-2xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold text-sm shadow-lg shadow-[#7A1C24]/25 transition shrink-0">
                    Consultar Deuda
                </button>
            </form>

            <div id="portalLookupFeedback" class="hidden mt-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold"></div>
        </div>

        <!-- Tarjeta Tasa Oficial y Datos Bancarios -->
        <div class="bg-[#111111] text-white rounded-3xl p-6 sm:p-7 border border-[#C5A059]/40 shadow-lg flex flex-col justify-between">
            <div>
                <div class="text-[11px] uppercase tracking-widest font-bold text-[#C5A059]">Tasa Oficial del Día</div>
                <div class="text-3xl font-black mt-1 text-white">
                    <?= number_format((float) $currentRate['tasa_bs_usd'], 4, ',', '.') ?> <span class="text-sm font-bold text-[#C5A059]">Bs / USD</span>
                </div>
                <div class="text-[11px] text-gray-400 mt-1">
                    <?= e($currentRate['fuente'] ?? 'BCV') ?> · Actualizada <?= e(format_date($currentRate['created_at'] ?? null, 'd/m/Y H:i')) ?>
                </div>
            </div>

            <div class="mt-5 pt-4 border-t border-white/15 space-y-2.5 text-xs text-gray-300">
                <div class="font-bold text-white uppercase tracking-wider text-[11px]">Cuentas Receptoras</div>
                <div>
                    • <strong class="text-white">Pago Móvil:</strong>
                    <?= e($bankConfig['pm_banco'] ?? 'Banesco') ?> (<?= e($bankConfig['pm_codigo_banco'] ?? '0134') ?>)
                    · <?= e($bankConfig['pm_rif'] ?? 'J-30123456-7') ?>
                    · <?= e($bankConfig['pm_telefono'] ?? '0414-0000000') ?>
                </div>
                <div>
                    • <strong class="text-white">Transferencia:</strong>
                    <?= e($bankConfig['tr_banco'] ?? 'Banesco') ?> (<?= e($bankConfig['tr_tipo_cuenta'] ?? 'Corriente') ?>)
                    · <?= e($bankConfig['tr_numero_cuenta'] ?? '') ?>
                    <div class="text-[11px] text-gray-400 pl-3">Titular: <?= e($bankConfig['tr_titular'] ?? 'Cantera Granate Carabobo FC') ?> (<?= e($bankConfig['tr_rif'] ?? '') ?>)</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Seccion Familia + Formulario Consolidado (Visible solo tras validar cedula) -->
    <section id="portalFamilySection" class="hidden space-y-6">
        <!-- Cabecera Representante -->
        <div class="bg-gradient-to-r from-[#5E1219] to-[#7A1C24] text-white rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4 border-b-4 border-[#C5A059] shadow">
            <div>
                <div class="text-[11px] uppercase tracking-widest text-[#C5A059] font-bold">Grupo Familiar Verificado</div>
                <h3 class="text-xl font-black" id="portalRepName"></h3>
                <p class="text-xs text-white/85" id="portalRepMeta"></p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div id="portalCreditCard" class="hidden px-4 py-2.5 rounded-xl bg-[#111111]/80 border border-[#C5A059] text-right">
                    <div class="text-[10px] uppercase tracking-wider text-[#C5A059] font-bold">Saldo a Favor Disponible</div>
                    <div class="text-base font-black text-white" id="portalCreditUsd">$0.00</div>
                    <div class="text-[11px] text-gray-300" id="portalCreditNetHint"></div>
                </div>
                <button type="button" id="btnPortalChangeCedula"
                        class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold transition">
                    Consultar Otra Cédula
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Columna Izquierda: Tarjetas Multi-Hijo -->
            <div class="lg:col-span-7 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-[#111111]">Paso 2 — Seleccione Hijos y Cuotas a Cancelar</h3>
                    <span class="text-xs text-gray-500">Admite pago total o abonos parciales</span>
                </div>
                <div id="portalChildrenGrid" class="space-y-4"></div>
            </div>

            <!-- Columna Derecha: Calculadora y Formulario de Comprobante -->
            <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-gray-200 shadow-md sticky top-4 space-y-5">
                <div class="bg-[#111111] text-white rounded-2xl p-4 flex items-center justify-between">
                    <div>
                        <div class="text-[11px] uppercase tracking-wider text-gray-300 font-bold">Total Seleccionado</div>
                        <div class="text-2xl font-black text-[#C5A059]" id="portalTotalUsd">$0.00</div>
                        <div class="text-xs text-gray-300" id="portalTotalBs">Bs. 0,00</div>
                    </div>
                    <button type="button" id="btnPortalFillExact"
                            class="px-3 py-2 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white text-[11px] font-bold transition">
                        Cargar Total Exacto
                    </button>
                </div>

                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Desglose Seleccionado</div>
                    <div id="portalSummaryBreakdown" class="max-h-40 overflow-y-auto pr-1"></div>
                </div>

                <form id="portalPaymentForm" class="space-y-4" enctype="multipart/form-data">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Método de Pago *</label>
                            <select id="portalMethod" required class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm bg-white">
                                <option value="pago_movil">Pago Móvil (Bs)</option>
                                <option value="transferencia">Transferencia (Bs)</option>
                                <option value="efectivo_usd">Efectivo Divisas (USD)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Fecha de Operación *</label>
                            <input type="date" id="portalFechaPago" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required
                                   class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm">
                        </div>
                    </div>

                    <div id="portalElectronicFields" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Banco Emisor *</label>
                            <input type="text" id="portalBanco" placeholder="Ej. Banesco / Mercantil"
                                   class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Últimos 6 Dígitos Ref. *</label>
                            <input type="text" id="portalReferencia" maxlength="6" pattern="\d{6}" placeholder="Ej. 482910"
                                   class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm font-bold tracking-widest">
                        </div>
                    </div>

                    <!-- Calculadora en tiempo real -->
                    <div class="bg-gray-50 rounded-2xl p-3.5 border border-gray-200">
                        <div class="flex items-center justify-between mb-1">
                            <label for="portalAmountPaid" class="text-xs font-bold text-gray-800" id="portalAmountLabel">Monto Total Pagado en Bolívares (Bs)</label>
                            <button type="button" id="btnPortalAutoDistribute" class="text-[11px] font-bold text-[#7A1C24] hover:underline">
                                Distribuir como abono
                            </button>
                        </div>
                        <input type="number" step="0.01" min="0.01" id="portalAmountPaid" required placeholder="0.00"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-base font-black text-[#111111] bg-white">
                        <div class="text-xs font-semibold text-gray-700 mt-1.5" id="portalCalcEquivalent">Equivalente: $0.00</div>
                        <div class="text-xs mt-0.5" id="portalCalcComparison"></div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Correo Electrónico (Para recibir Recibo PDF) *</label>
                        <input type="email" id="portalEmail" required placeholder="su.correo@ejemplo.com"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Observaciones (Opcional)</label>
                        <input type="text" id="portalObservaciones" maxlength="500" placeholder="Ej. Pago conjunto hermanos Mendoza"
                               class="w-full px-3.5 py-2 rounded-xl border border-gray-300 text-sm">
                    </div>

                    <!-- Dropzone Comprobante Unico -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Comprobante Único (JPG, PNG o PDF, máx. 5MB) *</label>
                        <div id="portalDropzone" class="cfc-dropzone border-2 border-dashed border-gray-300 rounded-2xl p-4 text-center cursor-pointer transition hover:border-[#7A1C24]">
                            <input type="file" id="portalProofFile" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="hidden">
                            <div class="text-xs font-bold text-[#7A1C24]">Haga clic o arrastre aquí el capture/comprobante</div>
                            <div class="text-[11px] text-gray-500 mt-0.5">Formatos permitidos: JPG, PNG, PDF</div>
                        </div>
                        <div id="portalProofPreview" class="mt-2.5"></div>
                    </div>

                    <button type="submit" id="portalSubmitBtn" disabled
                            class="w-full py-3.5 rounded-2xl bg-[#7A1C24] hover:bg-[#5E1219] disabled:opacity-40 text-white font-extrabold text-sm shadow-lg transition">
                        Enviar Reporte de Pago
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Confirmacion tras envio exitoso -->
    <section id="portalSuccessSection" class="hidden bg-white rounded-3xl p-8 border-2 border-emerald-500 shadow-lg max-w-2xl mx-auto text-center space-y-4">
        <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-3xl mx-auto font-black">✓</div>
        <h3 class="text-2xl font-black text-[#111111]">¡Reporte Recibido Exitosamente!</h3>
        <p class="text-sm text-gray-600">
            Su comprobante fue registrado con la tasa oficial congelada. Una vez validado por la administración, recibirá su recibo oficial PDF desglosado en su correo electrónico.
        </p>
        <div id="portalSuccessDetails" class="bg-gray-50 rounded-2xl p-4 text-xs text-left space-y-1.5 border border-gray-200"></div>
        <button type="button" onclick="window.location.reload()"
                class="px-6 py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold text-sm">
            Realizar Otra Consulta
        </button>
    </section>
</div>
