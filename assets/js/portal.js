/**
 * Portal Publico de Representantes — Cantera Granate Carabobo FC
 * Validacion de cedula, seleccion multi-hijo, abonos parciales, calculadora bimoneda y preview de comprobante.
 */
(function () {
    'use strict';

    var root = document.getElementById('portalApp');
    if (!root) {
        return;
    }

    var state = {
        tasa: Number(root.dataset.rate) || 50,
        rep: null,
        hijos: [],
        cargosGenerales: [],
        selectedItems: {} // { cxcId: { montoUsd, maxUsd, alumnoId } }
    };

    var cedulaForm = document.getElementById('portalCedulaForm');
    var cedulaInput = document.getElementById('portalCedulaInput');
    var lookupFeedback = document.getElementById('portalLookupFeedback');
    var familySection = document.getElementById('portalFamilySection');
    var repHeaderName = document.getElementById('portalRepName');
    var repHeaderMeta = document.getElementById('portalRepMeta');
    var portalCreditCard = document.getElementById('portalCreditCard');
    var portalCreditUsd = document.getElementById('portalCreditUsd');
    var portalCreditNetHint = document.getElementById('portalCreditNetHint');
    var childrenContainer = document.getElementById('portalChildrenGrid');
    var summaryList = document.getElementById('portalSummaryBreakdown');
    var totalUsdEl = document.getElementById('portalTotalUsd');
    var totalBsEl = document.getElementById('portalTotalBs');
    var metodoSelect = document.getElementById('portalMethod');
    var electronicBox = document.getElementById('portalElectronicFields');
    var bancoInput = document.getElementById('portalBanco');
    var refInput = document.getElementById('portalReferencia');
    var montoPagadoInput = document.getElementById('portalAmountPaid');
    var montoLabel = document.getElementById('portalAmountLabel');
    var calcEquivalentEl = document.getElementById('portalCalcEquivalent');
    var calcComparisonEl = document.getElementById('portalCalcComparison');
    var emailInput = document.getElementById('portalEmail');
    var fechaPagoInput = document.getElementById('portalFechaPago');
    var obsInput = document.getElementById('portalObservaciones');
    var dropzone = document.getElementById('portalDropzone');
    var fileInput = document.getElementById('portalProofFile');
    var previewBox = document.getElementById('portalProofPreview');
    var paymentForm = document.getElementById('portalPaymentForm');
    var submitBtn = document.getElementById('portalSubmitBtn');
    var successSection = document.getElementById('portalSuccessSection');
    var successDetails = document.getElementById('portalSuccessDetails');
    var btnAutoFillAmount = document.getElementById('btnPortalFillExact');
    var btnDistributePaid = document.getElementById('btnPortalAutoDistribute');
    var btnChangeCedula = document.getElementById('btnPortalChangeCedula');

    function isUsdMethod() {
        return metodoSelect.value === 'efectivo_usd';
    }

    function updateMethodUI() {
        var m = metodoSelect.value;
        var isElectronic = (m === 'pago_movil' || m === 'transferencia');
        electronicBox.classList.toggle('hidden', !isElectronic);
        refInput.required = isElectronic;
        bancoInput.required = isElectronic;

        if (isUsdMethod()) {
            montoLabel.textContent = 'Monto Total Pagado (USD)';
            montoPagadoInput.placeholder = '0.00';
        } else {
            montoLabel.textContent = 'Monto Total Pagado en Bolívares (Bs)';
            montoPagadoInput.placeholder = '0.00';
        }
        recalculateTotals();
    }

    function renderFamily() {
        repHeaderName.textContent = state.rep.nombre_completo;
        repHeaderMeta.textContent = state.rep.cedula + ' · Tel: ' + state.rep.telefono + ' · ' + state.hijos.length + ' alumno(s) activo(s)';
        if (state.rep.email && !emailInput.value) {
            emailInput.value = state.rep.email;
        }
        if (portalCreditCard) {
            var saldoFavor = Number(state.rep.saldo_favor_usd) || 0;
            if (saldoFavor >= 0.01) {
                portalCreditUsd.textContent = CFC.formatUsd(saldoFavor) + ' (' + CFC.formatBs(state.rep.saldo_favor_bs) + ')';
                portalCreditNetHint.textContent = 'Deuda neta estimada: ' + CFC.formatUsd(state.rep.saldo_neto_usd);
                portalCreditCard.classList.remove('hidden');
            } else {
                portalCreditCard.classList.add('hidden');
            }
        }

        state.selectedItems = {};
        var html = '';

        function renderCuotaRow(cuota, alumnoId, alumnoName) {
            var tipoBadge = '';
            if (cuota.tipo_cargo === 'inscripcion_anual') {
                tipoBadge = '<span class="ml-1.5 px-1.5 py-0.5 rounded bg-[#C5A059]/30 text-[#5E1219] text-[10px] font-bold">Inscripción Anual</span>';
            } else if (cuota.tipo_cargo === 'extra_manual') {
                tipoBadge = '<span class="ml-1.5 px-1.5 py-0.5 rounded bg-[#7A1C24]/15 text-[#7A1C24] text-[10px] font-bold">Cargo Extra</span>';
            }
            var enRevisionHtml = cuota.monto_en_revision_usd > 0
                ? '<span class="ml-1.5 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">En revisión: ' + CFC.formatUsd(cuota.monto_en_revision_usd) + '</span>'
                : '';
            var rowHtml = '<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200">';
            rowHtml += '<label class="flex items-start gap-2.5 cursor-pointer flex-1">';
            rowHtml += '<input type="checkbox" class="portal-cuota-check mt-0.5 w-4 h-4 accent-[#7A1C24]" data-cxc-id="' + cuota.id + '" data-alumno-id="' + alumnoId + '" data-alumno-name="' + CFC.escapeHtml(alumnoName) + '" data-concepto="' + CFC.escapeHtml(cuota.concepto) + '" data-saldo="' + cuota.saldo_usd + '">';
            rowHtml += '<div class="text-xs">';
            rowHtml += '<div class="font-bold text-[#111111]">' + CFC.escapeHtml(cuota.concepto) + tipoBadge + enRevisionHtml + '</div>';
            rowHtml += '<div class="text-gray-500">Saldo: <strong>' + CFC.formatUsd(cuota.saldo_usd) + '</strong> (' + CFC.formatBs(cuota.saldo_usd * state.tasa) + ')</div>';
            rowHtml += '</div></label>';
            rowHtml += '<div class="flex items-center gap-1.5 shrink-0">';
            rowHtml += '<span class="text-[11px] font-bold text-gray-500">Abono $:</span>';
            rowHtml += '<input type="number" step="0.01" min="0.01" max="' + cuota.saldo_usd + '" value="' + Number(cuota.saldo_usd).toFixed(2) + '" disabled class="portal-cuota-amount w-24 px-2.5 py-1.5 rounded-lg border border-gray-300 text-xs font-bold text-right bg-white disabled:bg-gray-100" data-cxc-id="' + cuota.id + '">';
            rowHtml += '</div></div>';
            return rowHtml;
        }

        state.hijos.forEach(function (hijo) {
            var hasDebt = hijo.cuotas && hijo.cuotas.length > 0;
            html += '<div class="rounded-2xl border ' + (hasDebt ? 'border-gray-200 bg-white' : 'border-emerald-200 bg-emerald-50/50') + ' p-4 shadow-sm cfc-card-hover">';
            html += '<div class="flex flex-wrap items-start justify-between gap-2 mb-3">';
            html += '<div>';
            html += '<div class="font-extrabold text-base text-[#111111]">' + CFC.escapeHtml(hijo.nombre_completo) + '</div>';
            html += '<div class="flex flex-wrap items-center gap-1.5 mt-1">';
            html += '<span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#7A1C24] text-white">' + CFC.escapeHtml(hijo.categoria_nombre) + '</span>';
            html += '<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#C5A059]/25 text-[#5E1219]">' + CFC.escapeHtml(hijo.condicion_nombre) + ' (' + CFC.formatUsd(hijo.tarifa_usd) + '/mes)</span>';
            html += '</div></div>';
            html += '<div class="text-right">';
            html += '<div class="text-[11px] uppercase font-bold text-gray-500">Deuda Individual</div>';
            html += '<div class="text-base font-black ' + (hasDebt ? 'text-[#7A1C24]' : 'text-emerald-700') + '">' + CFC.formatUsd(hijo.deuda_usd) + '</div>';
            html += '<div class="text-xs text-gray-500">' + CFC.formatBs(hijo.deuda_bs) + '</div>';
            html += '</div></div>';

            if (!hasDebt) {
                html += '<div class="text-xs font-bold text-emerald-700 bg-emerald-100/80 rounded-xl px-3 py-2">✓ Alumno solvente — Sin cuotas pendientes</div>';
            } else {
                html += '<div class="space-y-2 pt-2 border-t border-gray-100">';
                hijo.cuotas.forEach(function (cuota) {
                    html += renderCuotaRow(cuota, hijo.id, hijo.nombre_completo);
                });
                html += '</div>';
            }

            html += '</div>';
        });

        if (state.cargosGenerales && state.cargosGenerales.length > 0) {
            var genTotal = state.cargosGenerales.reduce(function (a, b) { return a + (Number(b.saldo_usd) || 0); }, 0);
            html += '<div class="rounded-2xl border border-[#C5A059]/60 bg-white p-4 shadow-sm">';
            html += '<div class="flex items-center justify-between mb-3">';
            html += '<div><div class="font-extrabold text-base text-[#111111]">Cargos Generales del Representante</div>';
            html += '<div class="text-xs text-gray-500">Uniformes, carnets u otros cargos familiares</div></div>';
            html += '<div class="text-right font-black text-[#7A1C24]">' + CFC.formatUsd(genTotal) + '</div></div>';
            html += '<div class="space-y-2 pt-2 border-t border-gray-100">';
            state.cargosGenerales.forEach(function (cg) {
                html += renderCuotaRow(cg, 0, 'General / Representante');
            });
            html += '</div></div>';
        }

        childrenContainer.innerHTML = html;

        // Enlazar eventos
        childrenContainer.querySelectorAll('.portal-cuota-check').forEach(function (chk) {
            chk.addEventListener('change', function () {
                var cxcId = chk.dataset.cxcId;
                var amountInput = childrenContainer.querySelector('.portal-cuota-amount[data-cxc-id="' + cxcId + '"]');
                amountInput.disabled = !chk.checked;
                if (chk.checked) {
                    var val = Math.min(Number(chk.dataset.saldo), Math.max(0.01, Number(amountInput.value) || Number(chk.dataset.saldo)));
                    amountInput.value = val.toFixed(2);
                    state.selectedItems[cxcId] = {
                        cuenta_por_cobrar_id: Number(cxcId),
                        alumno_id: Number(chk.dataset.alumnoId),
                        alumno_name: chk.dataset.alumnoName,
                        concepto: chk.dataset.concepto,
                        saldo_usd: Number(chk.dataset.saldo),
                        monto_usd: Number(val.toFixed(2))
                    };
                } else {
                    delete state.selectedItems[cxcId];
                }
                recalculateTotals();
            });
        });

        childrenContainer.querySelectorAll('.portal-cuota-amount').forEach(function (inp) {
            inp.addEventListener('input', function () {
                var cxcId = inp.dataset.cxcId;
                if (!state.selectedItems[cxcId]) {
                    return;
                }
                var maxSaldo = state.selectedItems[cxcId].saldo_usd;
                var val = Number(inp.value) || 0;
                if (val > maxSaldo) {
                    val = maxSaldo;
                    inp.value = maxSaldo.toFixed(2);
                }
                state.selectedItems[cxcId].monto_usd = Math.max(0, Number(val.toFixed(2)));
                recalculateTotals();
            });
        });

        recalculateTotals();
    }

    function recalculateTotals() {
        var keys = Object.keys(state.selectedItems);
        var totalUsd = 0;
        var summaryHtml = '';

        keys.forEach(function (k) {
            var item = state.selectedItems[k];
            if (item.monto_usd > 0) {
                totalUsd += item.monto_usd;
                var tag = item.monto_usd < (item.saldo_usd - 0.009)
                    ? '<span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">Abono</span>'
                    : '';
                summaryHtml += '<div class="flex justify-between gap-2 text-xs py-1 border-b border-gray-100">' +
                    '<span><strong>' + CFC.escapeHtml(item.alumno_name) + '</strong> · ' + CFC.escapeHtml(item.concepto) + tag + '</span>' +
                    '<span class="font-bold text-[#111111] shrink-0">' + CFC.formatUsd(item.monto_usd) + '</span>' +
                    '</div>';
            }
        });

        totalUsd = Number(totalUsd.toFixed(2));
        var totalBs = Number((totalUsd * state.tasa).toFixed(2));

        totalUsdEl.textContent = CFC.formatUsd(totalUsd);
        totalBsEl.textContent = CFC.formatBs(totalBs);
        summaryList.innerHTML = summaryHtml || '<p class="text-xs text-gray-400 italic">Seleccione uno o más niños/cuotas en el panel izquierdo.</p>';

        // Calculadora en tiempo real
        var entered = Number(montoPagadoInput.value) || 0;
        var enteredUsd = isUsdMethod() ? entered : (entered / state.tasa);
        var enteredBs = isUsdMethod() ? (entered * state.tasa) : entered;

        if (isUsdMethod()) {
            calcEquivalentEl.textContent = 'Equivalente a tasa oficial: ' + CFC.formatBs(enteredBs);
        } else {
            calcEquivalentEl.textContent = 'Equivalente a tasa oficial (' + state.tasa.toFixed(2) + '): ' + CFC.formatUsd(enteredUsd);
        }

        if (totalUsd <= 0) {
            calcComparisonEl.className = 'text-xs font-semibold mt-1 text-gray-500';
            calcComparisonEl.textContent = 'Marque al menos una cuota para comparar.';
        } else if (entered <= 0) {
            calcComparisonEl.className = 'text-xs font-semibold mt-1 text-gray-500';
            calcComparisonEl.textContent = 'Ingrese el monto transferido o use "Cargar Total Exacto".';
        } else {
            var diff = Number((enteredUsd - totalUsd).toFixed(2));
            if (Math.abs(diff) <= 0.04) {
                calcComparisonEl.className = 'text-xs font-bold mt-1 text-emerald-700';
                calcComparisonEl.textContent = '✓ El monto coincide con el total seleccionado (' + CFC.formatUsd(totalUsd) + ').';
            } else if (diff < 0) {
                calcComparisonEl.className = 'text-xs font-bold mt-1 text-amber-700';
                calcComparisonEl.textContent = '⚠ Faltan ' + CFC.formatUsd(Math.abs(diff)) + ' respecto al total seleccionado (o pulse "Distribuir como abono").';
            } else {
                calcComparisonEl.className = 'text-xs font-bold mt-1 text-[#7A1C24]';
                calcComparisonEl.textContent = '✓ Excedente de ' + CFC.formatUsd(diff) + ' se abonará automáticamente a su Saldo a Favor.';
            }
        }

        submitBtn.disabled = !(state.rep && totalUsd > 0 && keys.length > 0);
    }

    function handleProofFile(file) {
        if (!file) {
            previewBox.innerHTML = '';
            return;
        }
        var allowed = ['image/jpeg', 'image/png', 'application/pdf'];
        if (allowed.indexOf(file.type) === -1) {
            CFC.toast('Solo se permiten comprobantes JPG, PNG o PDF.', 'error');
            fileInput.value = '';
            previewBox.innerHTML = '';
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            CFC.toast('El comprobante supera el límite máximo de 5 MB.', 'error');
            fileInput.value = '';
            previewBox.innerHTML = '';
            return;
        }

        if (file.type === 'application/pdf') {
            previewBox.innerHTML = '<div class="flex items-center gap-3 p-3 rounded-xl bg-gray-100 border border-gray-200 text-xs">' +
                '<span class="px-2 py-1 rounded bg-[#7A1C24] text-white font-bold">PDF</span>' +
                '<div class="min-w-0 flex-1"><div class="font-bold truncate">' + CFC.escapeHtml(file.name) + '</div>' +
                '<div class="text-gray-500">' + (file.size / 1024).toFixed(1) + ' KB</div></div></div>';
        } else {
            var reader = new FileReader();
            reader.onload = function (ev) {
                previewBox.innerHTML = '<div class="rounded-xl overflow-hidden border border-gray-200 bg-gray-50 p-2">' +
                    '<img src="' + ev.target.result + '" alt="Vista previa" class="max-h-48 mx-auto rounded-lg object-contain">' +
                    '<div class="text-[11px] text-center text-gray-500 mt-1.5">' + CFC.escapeHtml(file.name) + ' (' + (file.size / 1024).toFixed(1) + ' KB)</div>' +
                    '</div>';
            };
            reader.readAsDataURL(file);
        }
    }

    cedulaForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        var cedula = cedulaInput.value.trim();
        if (!cedula) {
            return;
        }
        lookupFeedback.classList.add('hidden');
        try {
            var data = await CFC.apiFetch('/api/portal/consultar-cedula?cedula=' + encodeURIComponent(cedula));
            state.tasa = Number(data.tasa) || state.tasa;
            state.rep = data.representante;
            state.hijos = data.hijos || [];
            state.cargosGenerales = data.cargos_generales || [];
            familySection.classList.remove('hidden');
            successSection.classList.add('hidden');
            renderFamily();
            CFC.toast('Grupo familiar cargado: ' + state.rep.nombre_completo, 'success');
        } catch (err) {
            familySection.classList.add('hidden');
            lookupFeedback.textContent = err.message;
            lookupFeedback.classList.remove('hidden');
            CFC.toast(err.message, 'error');
        }
    });

    if (btnChangeCedula) {
        btnChangeCedula.addEventListener('click', function () {
            familySection.classList.add('hidden');
            cedulaInput.focus();
            cedulaInput.select();
        });
    }

    metodoSelect.addEventListener('change', updateMethodUI);
    montoPagadoInput.addEventListener('input', recalculateTotals);

    if (btnAutoFillAmount) {
        btnAutoFillAmount.addEventListener('click', function () {
            var totalUsd = Object.values(state.selectedItems).reduce(function (acc, item) {
                return acc + (Number(item.monto_usd) || 0);
            }, 0);
            if (totalUsd <= 0) {
                CFC.toast('Seleccione al menos una cuota primero.', 'warning');
                return;
            }
            if (isUsdMethod()) {
                montoPagadoInput.value = totalUsd.toFixed(2);
            } else {
                montoPagadoInput.value = (totalUsd * state.tasa).toFixed(2);
            }
            recalculateTotals();
        });
    }

    if (btnDistributePaid) {
        btnDistributePaid.addEventListener('click', function () {
            var entered = Number(montoPagadoInput.value) || 0;
            if (entered <= 0) {
                CFC.toast('Ingrese primero el monto que transfirió.', 'warning');
                return;
            }
            var remainingUsd = isUsdMethod() ? entered : (entered / state.tasa);
            remainingUsd = Number(remainingUsd.toFixed(2));
            var keys = Object.keys(state.selectedItems);
            if (keys.length === 0) {
                CFC.toast('Marque las cuotas de los hijos a los que desea abonar.', 'warning');
                return;
            }
            keys.forEach(function (k) {
                var item = state.selectedItems[k];
                var alloc = Math.min(item.saldo_usd, Math.max(0, remainingUsd));
                alloc = Number(alloc.toFixed(2));
                item.monto_usd = alloc;
                remainingUsd = Number((remainingUsd - alloc).toFixed(2));
                var inp = childrenContainer.querySelector('.portal-cuota-amount[data-cxc-id="' + k + '"]');
                if (inp) {
                    inp.value = alloc.toFixed(2);
                }
            });
            recalculateTotals();
            CFC.toast('Monto distribuido automáticamente entre las cuotas marcadas.', 'info');
        });
    }

    if (dropzone && fileInput) {
        dropzone.addEventListener('click', function () {
            fileInput.click();
        });
        dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
        dropzone.addEventListener('dragleave', function () {
            dropzone.classList.remove('dragover');
        });
        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                fileInput.files = e.dataTransfer.files;
                handleProofFile(e.dataTransfer.files[0]);
            }
        });
        fileInput.addEventListener('change', function () {
            handleProofFile(fileInput.files[0]);
        });
    }

    paymentForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!state.rep) {
            return;
        }
        var items = Object.values(state.selectedItems)
            .filter(function (it) { return it.monto_usd > 0; })
            .map(function (it) {
                return {
                    cuenta_por_cobrar_id: it.cuenta_por_cobrar_id,
                    monto_usd: it.monto_usd
                };
            });

        if (items.length === 0) {
            CFC.toast('Debe seleccionar al menos una cuota.', 'error');
            return;
        }
        if (!fileInput.files || !fileInput.files[0]) {
            CFC.toast('Adjunte la imagen o PDF del comprobante de pago.', 'error');
            return;
        }

        var fd = new FormData();
        fd.append('representante_id', String(state.rep.id));
        fd.append('metodo_pago', metodoSelect.value);
        fd.append('banco_emisor', bancoInput.value.trim());
        fd.append('referencia', refInput.value.trim());
        fd.append('monto_pagado', montoPagadoInput.value);
        fd.append('email_notificacion', emailInput.value.trim());
        fd.append('fecha_pago', fechaPagoInput.value);
        fd.append('observaciones', obsInput.value.trim());
        fd.append('items', JSON.stringify(items));
        fd.append('comprobante', fileInput.files[0]);

        submitBtn.disabled = true;
        var prevText = submitBtn.textContent;
        submitBtn.textContent = 'Enviando Reporte...';

        try {
            var res = await CFC.apiFetch('/api/portal/reportar-pago', {
                method: 'POST',
                body: fd
            });

            familySection.classList.add('hidden');
            successSection.classList.remove('hidden');
            successDetails.innerHTML =
                '<div><strong>Representante:</strong> ' + CFC.escapeHtml(state.rep.nombre_completo) + ' (' + CFC.escapeHtml(state.rep.cedula) + ')</div>' +
                '<div><strong>Monto Reportado:</strong> ' + CFC.formatBs(res.data.monto_bs) + ' / ' + CFC.formatUsd(res.data.monto_usd) + '</div>' +
                '<div><strong>Tasa Congelada:</strong> ' + Number(res.data.tasa).toFixed(4) + ' Bs/USD</div>' +
                '<div><strong>Estado:</strong> <span class="font-bold text-amber-700">Pendiente por verificación administrativa</span></div>';

            paymentForm.reset();
            previewBox.innerHTML = '';
            updateMethodUI();
            CFC.toast('Reporte enviado exitosamente.', 'success');
        } catch (err) {
            CFC.toast(err.message, 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = prevText;
        }
    });

    updateMethodUI();
})();
