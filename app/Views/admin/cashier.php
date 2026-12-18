<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-[#111111]">Registro de Pago Manual / Caja</h1>
        <p class="text-sm text-gray-600">Registre pagos directos en taquilla (Efectivo USD/Bs, Punto, Pago Móvil) con aprobación y recibo inmediato.</p>
    </div>
    <div class="px-4 py-2 rounded-xl bg-white border border-[#C5A059]/60 text-xs font-bold">
        Tasa Vigente: <span class="text-[#7A1C24]" id="cashierRateLabel"><?= number_format((float) $currentRate['tasa_bs_usd'], 4, ',', '.') ?></span> Bs/USD
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6" id="cashierApp"
     data-rate="<?= e((string) $currentRate['tasa_bs_usd']) ?>"
     data-auto-apply-credit="<?= !empty($autoApplyCredit) ? '1' : '0' ?>">
    <div class="lg:col-span-2 space-y-6">
        <!-- Paso 1: Busqueda por Cedula -->
        <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm">
            <h2 class="text-sm font-bold uppercase tracking-wider text-[#7A1C24] mb-3">1. Buscar Representante por Cédula</h2>
            <form id="cashierLookupForm" class="flex flex-col sm:flex-row gap-3">
                <input type="text" id="cashierCedulaInput" placeholder="Ej. V-16450890" value="<?= e($prefillCedula ?? '') ?>" required
                       class="flex-1 px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24]">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold text-sm transition">
                    Buscar Grupo Familiar
                </button>
            </form>
        </div>

        <!-- Paso 2: Seleccion Multi-Hijo -->
        <div id="cashierFamilyPanel" class="hidden bg-white rounded-2xl p-5 border border-gray-200 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100">
                <div>
                    <h2 class="text-lg font-bold text-[#111111]" id="cashierRepName"></h2>
                    <p class="text-xs text-gray-500" id="cashierRepMeta"></p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span id="cashierCreditBadge" class="hidden px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300"></span>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#7A1C24]/10 text-[#7A1C24]" id="cashierChildrenCount"></span>
                </div>
            </div>

            <div id="cashierChildrenList" class="space-y-4"></div>
        </div>
    </div>

    <!-- Paso 3: Datos de Pago en Taquilla -->
    <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm h-fit sticky top-4">
        <h2 class="text-sm font-bold uppercase tracking-wider text-[#7A1C24] mb-4">2. Detalles de Cobro en Caja</h2>

        <div class="bg-[#111111] text-white rounded-xl p-4 mb-4">
            <div class="text-xs text-gray-300">Total Seleccionado</div>
            <div class="text-2xl font-black text-[#C5A059]" id="cashierTotalUsd">$0.00</div>
            <div class="text-xs text-gray-300 mt-0.5" id="cashierTotalBs">Bs. 0,00</div>
        </div>

        <form id="cashierSubmitForm" class="space-y-3.5">
            <input type="hidden" id="cashierRepId" value="">

            <div id="cashierCreditApplyBox" class="hidden rounded-xl bg-amber-50 border border-amber-300 p-3.5 space-y-2.5">
                <label class="flex items-center gap-2 text-xs font-bold text-amber-950 cursor-pointer">
                    <input type="checkbox" id="cashierUseCredit" class="w-4 h-4 accent-[#7A1C24] rounded">
                    <span>Usar Saldo a Favor disponible (<span id="cashierAvailableCreditLabel">$0.00</span>)</span>
                </label>
                <div id="cashierCreditAmountWrap" class="hidden space-y-1.5">
                    <label class="block text-[11px] font-bold text-amber-900">Monto de Saldo a Favor a aplicar (USD)</label>
                    <input type="number" step="0.01" min="0.00" id="cashierCreditAmount"
                           class="w-full px-3 py-1.5 rounded-lg border border-amber-300 bg-white text-sm font-bold text-right">
                </div>
                <div class="text-[11px] text-amber-900 font-semibold leading-snug" id="cashierCreditSummary"></div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Método de Pago</label>
                <select id="cashierMethod" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                    <option value="efectivo_usd">Efectivo Divisas (USD)</option>
                    <option value="efectivo_bs">Efectivo Bolívares (Bs)</option>
                    <option value="pago_movil">Pago Móvil</option>
                    <option value="transferencia">Transferencia Bancaria</option>
                    <option value="saldo_favor" id="cashierMethodSaldoOpt" hidden>Aplicación de Saldo a Favor (100%)</option>
                </select>
            </div>

            <div id="cashierElectronicFields" class="hidden space-y-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Banco Emisor</label>
                    <input type="text" id="cashierBanco" placeholder="Ej. Banesco / Mercantil"
                           class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Últimos 6 Dígitos de Referencia</label>
                    <input type="text" id="cashierReferencia" maxlength="6" pattern="\d{6}" placeholder="123456"
                           class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1" id="cashierAmountLabel">Monto Recibido (USD)</label>
                <input type="number" step="0.01" min="0.01" id="cashierAmountPaid" required
                       class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm font-bold">
                <div class="text-[11px] text-gray-500 mt-1" id="cashierConversionHint">Equivalente: Bs. 0,00</div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Correo para Recibo (Opcional)</label>
                <input type="email" id="cashierEmail" placeholder="correo@ejemplo.com"
                       class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Observaciones</label>
                <input type="text" id="cashierObs" placeholder="Ej. Pagado en taquilla"
                       class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
            </div>

            <button type="submit" id="cashierSubmitBtn" disabled
                    class="w-full py-3 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] disabled:opacity-40 text-white font-bold text-sm transition">
                Registrar, Aprobar y Emitir Recibo
            </button>
        </form>

        <div id="cashierSuccessBox" class="hidden mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs space-y-2">
            <div class="font-bold text-emerald-900" id="cashierSuccessMsg"></div>
            <a id="cashierDownloadLink" href="#" target="_blank"
               class="inline-block px-3 py-2 rounded-lg bg-emerald-700 text-white font-bold">
                Descargar Recibo PDF ↗
            </a>
        </div>
    </div>
</div>
