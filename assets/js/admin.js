/**
 * Panel Administrativo — Cantera Granate Carabobo FC
 */
(function () {
    'use strict';

    // 1. Toggle Sidebar Movil
    var mobileToggle = document.getElementById('mobileSidebarToggle');
    var sidebar = document.getElementById('adminSidebar');
    if (mobileToggle && sidebar) {
        mobileToggle.addEventListener('click', function () {
            sidebar.classList.toggle('hidden');
        });
    }

    // 2. Widget Rapido de Tasa en Dashboard
    var quickRateForm = document.getElementById('quickRateForm');
    if (quickRateForm) {
        quickRateForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            var rateVal = document.getElementById('quickRateInput').value;
            try {
                var res = await CFC.apiFetch('/admin/tasas', {
                    method: 'POST',
                    body: { tasa_bs_usd: rateVal, fuente: 'Actualización Rápida Dashboard' }
                });
                var disp = document.getElementById('dashboardRateDisplay');
                if (disp) {
                    disp.textContent = Number(res.tasa_bs_usd).toLocaleString('es-VE', {
                        minimumFractionDigits: 4,
                        maximumFractionDigits: 4
                    }) + ' Bs/USD';
                }
                CFC.toast(res.message, 'success');
            } catch (err) {
                CFC.toast(err.message, 'error');
            }
        });
    }

    // 3. Verificacion de Pagos Pendientes (Modal)
    var verifyModal = document.getElementById('verifyPaymentModal');
    var activePaymentId = null;

    function closeVerifyModal() {
        if (!verifyModal) return;
        verifyModal.classList.add('hidden');
        verifyModal.classList.remove('flex');
        activePaymentId = null;
    }

    if (verifyModal) {
        document.getElementById('closeVerifyModal').addEventListener('click', closeVerifyModal);

        document.querySelectorAll('.btn-inspect-payment').forEach(function (btn) {
            btn.addEventListener('click', async function () {
                activePaymentId = btn.dataset.paymentId;
                document.getElementById('rejectReasonBox').classList.add('hidden');
                document.getElementById('btnConfirmReject').classList.add('hidden');
                document.getElementById('rejectReasonInput').value = '';

                verifyModal.classList.remove('hidden');
                verifyModal.classList.add('flex');

                try {
                    var res = await CFC.apiFetch('/admin/pagos/' + activePaymentId + '/detalle');
                    var p = res.pago;
                    document.getElementById('modalPayTitle').textContent = 'Pago #' + p.id + ' — ' + p.rep_nombre;
                    document.getElementById('modalPaySubtitle').textContent = p.rep_cedula + ' · Tel: ' + p.rep_telefono + ' · Reportado: ' + p.created_at;

                    document.getElementById('modalPayMeta').innerHTML =
                        '<div><span class="text-gray-500">Método:</span><br><strong>' + CFC.escapeHtml(p.metodo_label) + '</strong></div>' +
                        '<div><span class="text-gray-500">Banco / Ref:</span><br><strong>' + CFC.escapeHtml(p.banco_emisor) + ' · ' + CFC.escapeHtml(p.referencia) + '</strong></div>' +
                        '<div><span class="text-gray-500">Monto Reportado:</span><br><strong class="text-[#7A1C24]">' + CFC.formatBs(p.monto_bs) + ' (' + CFC.formatUsd(p.monto_usd) + ')</strong></div>' +
                        '<div><span class="text-gray-500">Tasa Congelada:</span><br><strong>' + Number(p.tasa_aplicada).toFixed(4) + ' Bs/USD</strong></div>' +
                        '<div class="col-span-2"><span class="text-gray-500">Correo:</span> <strong>' + CFC.escapeHtml(p.email_notificacion || 'Sin correo') + '</strong>' +
                        (p.observaciones ? '<br><span class="text-gray-500">Obs:</span> ' + CFC.escapeHtml(p.observaciones) : '') + '</div>';

                    var detHtml = '';
                    res.detalles.forEach(function (d) {
                        var badge = d.es_abono ? ' <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Abono</span>' : '';
                        detHtml += '<tr>' +
                            '<td class="px-3 py-2"><div class="font-bold">' + CFC.escapeHtml(d.alumno_nombre) + '</div><div class="text-[10px] text-gray-500">' + CFC.escapeHtml(d.categoria_nombre) + ' · ' + CFC.escapeHtml(d.condicion_nombre) + '</div></td>' +
                            '<td class="px-3 py-2">' + CFC.escapeHtml(d.concepto) + badge + '</td>' +
                            '<td class="px-3 py-2 text-right font-bold">' + CFC.formatUsd(d.monto_aplicado_usd) + '<div class="text-[10px] text-gray-500 font-normal">' + CFC.formatBs(d.monto_aplicado_bs) + '</div></td>' +
                            '</tr>';
                    });
                    document.getElementById('modalPayDetails').innerHTML = detHtml;

                    var viewer = document.getElementById('modalProofViewer');
                    var extLink = document.getElementById('modalProofExternal');
                    if (p.comprobante_url) {
                        extLink.href = p.comprobante_url;
                        extLink.classList.remove('hidden');
                        if (p.comprobante_mime === 'application/pdf') {
                            viewer.innerHTML = '<iframe src="' + CFC.escapeHtml(p.comprobante_url) + '" class="w-full h-80 rounded-lg border-0"></iframe>';
                        } else {
                            viewer.innerHTML = '<img src="' + CFC.escapeHtml(p.comprobante_url) + '" alt="Comprobante" class="max-h-96 mx-auto rounded-lg object-contain">';
                        }
                    } else {
                        extLink.classList.add('hidden');
                        viewer.innerHTML = '<span class="text-xs text-gray-500">Sin comprobante adjunto.</span>';
                    }
                } catch (err) {
                    CFC.toast(err.message, 'error');
                    closeVerifyModal();
                }
            });
        });

        document.getElementById('btnShowReject').addEventListener('click', function () {
            document.getElementById('rejectReasonBox').classList.remove('hidden');
            document.getElementById('btnConfirmReject').classList.remove('hidden');
            document.getElementById('rejectReasonInput').focus();
        });

        document.getElementById('btnConfirmReject').addEventListener('click', async function () {
            if (!activePaymentId) return;
            var reason = document.getElementById('rejectReasonInput').value.trim();
            if (reason.length < 3) {
                CFC.toast('Indique el motivo del rechazo (mínimo 3 caracteres).', 'warning');
                return;
            }
            try {
                var res = await CFC.apiFetch('/admin/pagos/' + activePaymentId + '/rechazar', {
                    method: 'POST',
                    body: { motivo_rechazo: reason }
                });
                CFC.toast(res.message, 'success');
                var row = document.querySelector('[data-payment-row="' + activePaymentId + '"]');
                if (row) row.remove();
                closeVerifyModal();
            } catch (err) {
                CFC.toast(err.message, 'error');
            }
        });

        document.getElementById('btnApprovePayment').addEventListener('click', async function () {
            if (!activePaymentId) return;
            var btn = this;
            btn.disabled = true;
            var oldText = btn.textContent;
            btn.textContent = 'Generando Recibo...';

            try {
                var res = await CFC.apiFetch('/admin/pagos/' + activePaymentId + '/aprobar', {
                    method: 'POST',
                    body: {}
                });
                CFC.toast(res.message, 'success');
                var row = document.querySelector('[data-payment-row="' + activePaymentId + '"]');
                if (row) row.remove();
                closeVerifyModal();
                if (res.download_url) {
                    window.open(res.download_url, '_blank');
                }
            } catch (err) {
                CFC.toast(err.message, 'error');
            } finally {
                btn.disabled = false;
                btn.textContent = oldText;
            }
        });
    }

    // 4. Registro de Pago Manual / Caja
    var cashierApp = document.getElementById('cashierApp');
    if (cashierApp) {
        var cState = {
            tasa: Number(cashierApp.dataset.rate) || 50,
            rep: null,
            selected: {},
            creditTouched: false,
            autoApplyOnLoad: cashierApp.dataset.autoApplyCredit === '1'
        };
        var cLookupForm = document.getElementById('cashierLookupForm');
        var cMethod = document.getElementById('cashierMethod');
        var cMethodSaldoOpt = document.getElementById('cashierMethodSaldoOpt');
        var cElectronic = document.getElementById('cashierElectronicFields');
        var cAmountLabel = document.getElementById('cashierAmountLabel');
        var cAmountPaid = document.getElementById('cashierAmountPaid');
        var cConvHint = document.getElementById('cashierConversionHint');
        var cSubmitBtn = document.getElementById('cashierSubmitBtn');
        var cCreditApplyBox = document.getElementById('cashierCreditApplyBox');
        var cUseCredit = document.getElementById('cashierUseCredit');
        var cCreditAmountWrap = document.getElementById('cashierCreditAmountWrap');
        var cCreditAmount = document.getElementById('cashierCreditAmount');
        var cCreditSummary = document.getElementById('cashierCreditSummary');
        var cAvailableCreditLabel = document.getElementById('cashierAvailableCreditLabel');

        function cashierIsUsd() {
            return cMethod.value === 'efectivo_usd' || cMethod.value === 'saldo_favor';
        }

        function getCashierTotalUsd() {
            var totalUsd = Object.values(cState.selected).reduce(function (a, b) {
                return a + (Number(b.monto_usd) || 0);
            }, 0);
            return Number(totalUsd.toFixed(2));
        }

        function getCashierCreditInfo(totalUsd) {
            var saldoFavor = cState.rep ? (Number(cState.rep.saldo_favor_usd) || 0) : 0;
            var usingCredit = (saldoFavor >= 0.01) && (cUseCredit.checked || cMethod.value === 'saldo_favor');
            var applied = 0;
            if (usingCredit && totalUsd > 0) {
                if (!cState.creditTouched) {
                    applied = Math.min(saldoFavor, totalUsd);
                    cCreditAmount.value = applied.toFixed(2);
                } else {
                    var raw = Number(cCreditAmount.value) || 0;
                    applied = Math.min(saldoFavor, totalUsd, Math.max(0, raw));
                }
            } else if (!usingCredit) {
                cCreditAmount.value = totalUsd > 0 ? Math.min(saldoFavor, totalUsd).toFixed(2) : '0.00';
            }
            applied = Number(applied.toFixed(2));
            var remainingDueUsd = Math.max(0, Number((totalUsd - applied).toFixed(2)));
            var remainingCreditUsd = Math.max(0, Number((saldoFavor - applied).toFixed(2)));
            return {
                saldoFavor: saldoFavor,
                usingCredit: usingCredit,
                appliedUsd: applied,
                remainingDueUsd: remainingDueUsd,
                remainingCreditUsd: remainingCreditUsd
            };
        }

        function refreshCashierTotals() {
            var totalUsd = getCashierTotalUsd();
            var totalBs = Number((totalUsd * cState.tasa).toFixed(2));
            document.getElementById('cashierTotalUsd').textContent = CFC.formatUsd(totalUsd);
            document.getElementById('cashierTotalBs').textContent = CFC.formatBs(totalBs);

            var credit = getCashierCreditInfo(totalUsd);
            if (cCreditAmountWrap) {
                cCreditAmountWrap.classList.toggle('hidden', !credit.usingCredit);
            }

            var fullyCovered = totalUsd > 0 && credit.usingCredit && credit.remainingDueUsd <= 0.009;
            if (!fullyCovered && cMethod.value === 'saldo_favor' && totalUsd > 0) {
                cMethod.value = 'efectivo_usd';
            }

            var isElec = !fullyCovered && (cMethod.value === 'pago_movil' || cMethod.value === 'transferencia');
            cElectronic.classList.toggle('hidden', !isElec);
            cAmountLabel.textContent = cashierIsUsd()
                ? (credit.usingCredit && credit.appliedUsd >= 0.01 ? 'Monto Adicional en Caja (USD)' : 'Monto Recibido (USD)')
                : (credit.usingCredit && credit.appliedUsd >= 0.01 ? 'Monto Adicional en Caja (Bs)' : 'Monto Recibido (Bs)');

            if (credit.saldoFavor >= 0.01) {
                cCreditSummary.textContent = credit.usingCredit
                    ? ('Saldo a favor restante: ' + CFC.formatUsd(credit.remainingCreditUsd) + ' · Pendiente por cobrar: ' + CFC.formatUsd(credit.remainingDueUsd))
                    : ('Disponible: ' + CFC.formatUsd(credit.saldoFavor) + ' (' + CFC.formatBs(credit.saldoFavor * cState.tasa) + ')');
            } else {
                cCreditSummary.textContent = '';
            }

            if (totalUsd > 0) {
                if (fullyCovered) {
                    cAmountPaid.min = '0';
                    cAmountPaid.value = '0.00';
                    cAmountPaid.readOnly = true;
                    cAmountPaid.classList.add('bg-gray-100', 'text-gray-500');
                } else {
                    cAmountPaid.min = '0.01';
                    cAmountPaid.readOnly = false;
                    cAmountPaid.classList.remove('bg-gray-100', 'text-gray-500');
                    cAmountPaid.value = cashierIsUsd()
                        ? credit.remainingDueUsd.toFixed(2)
                        : (credit.remainingDueUsd * cState.tasa).toFixed(2);
                }
            } else {
                cAmountPaid.min = '0.01';
                cAmountPaid.readOnly = false;
                cAmountPaid.classList.remove('bg-gray-100', 'text-gray-500');
                cAmountPaid.value = '';
            }
            updateCashierHint();
            cSubmitBtn.disabled = !(cState.rep && totalUsd > 0);
        }

        function updateCashierHint() {
            var totalUsd = getCashierTotalUsd();
            var credit = getCashierCreditInfo(totalUsd);
            if (totalUsd > 0 && credit.usingCredit && credit.remainingDueUsd <= 0.009) {
                cConvHint.textContent = 'Cubierto 100% con Saldo a Favor (' + CFC.formatUsd(credit.appliedUsd) + '). No requiere efectivo ni referencia.';
                return;
            }
            var val = Number(cAmountPaid.value) || 0;
            var enteredUsd = cashierIsUsd() ? val : (val / cState.tasa);
            var excedente = Number((enteredUsd - credit.remainingDueUsd).toFixed(2));
            var baseHint = cashierIsUsd()
                ? ('Equivalente: ' + CFC.formatBs(val * cState.tasa))
                : ('Equivalente: ' + CFC.formatUsd(val / cState.tasa));
            if (credit.usingCredit && credit.appliedUsd >= 0.01) {
                baseHint += ' · Crédito usado: ' + CFC.formatUsd(credit.appliedUsd);
            }
            if (totalUsd > 0 && excedente >= 0.05) {
                baseHint += ' · Nuevo abono a favor: ' + CFC.formatUsd(excedente);
            }
            cConvHint.textContent = baseHint;
        }

        cMethod.addEventListener('change', function () {
            if (cMethod.value === 'saldo_favor') {
                var totalUsd = getCashierTotalUsd();
                var sf = cState.rep ? (Number(cState.rep.saldo_favor_usd) || 0) : 0;
                if (totalUsd > 0 && (sf + 0.009) < totalUsd) {
                    CFC.toast('El saldo a favor (' + CFC.formatUsd(sf) + ') no cubre el 100% del total. Se activará pago mixto.', 'warning');
                    cMethod.value = 'efectivo_usd';
                    cUseCredit.checked = true;
                    cState.creditTouched = false;
                } else {
                    cUseCredit.checked = true;
                    cState.creditTouched = false;
                }
            }
            refreshCashierTotals();
        });
        cUseCredit.addEventListener('change', function () {
            cState.creditTouched = false;
            if (!cUseCredit.checked && cMethod.value === 'saldo_favor') {
                cMethod.value = 'efectivo_usd';
            }
            refreshCashierTotals();
        });
        cCreditAmount.addEventListener('input', function () {
            cState.creditTouched = true;
            refreshCashierTotals();
        });
        cAmountPaid.addEventListener('input', updateCashierHint);

        cLookupForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            var cedula = document.getElementById('cashierCedulaInput').value.trim();
            try {
                var data = await CFC.apiFetch('/admin/caja/buscar?cedula=' + encodeURIComponent(cedula));
                cState.tasa = Number(data.tasa) || cState.tasa;
                cState.rep = data.representante;
                cState.selected = {};
                cState.creditTouched = false;

                document.getElementById('cashierRepId').value = cState.rep.id;
                document.getElementById('cashierRepName').textContent = cState.rep.nombre_completo;
                document.getElementById('cashierRepMeta').textContent = cState.rep.cedula + ' · ' + cState.rep.telefono;
                document.getElementById('cashierChildrenCount').textContent = data.hijos.length + ' hijo(s)';
                var creditBadge = document.getElementById('cashierCreditBadge');
                var sf = Number(cState.rep.saldo_favor_usd) || 0;
                if (creditBadge) {
                    if (sf >= 0.01) {
                        creditBadge.textContent = 'Saldo a favor: ' + CFC.formatUsd(sf);
                        creditBadge.classList.remove('hidden');
                    } else {
                        creditBadge.classList.add('hidden');
                    }
                }
                if (cCreditApplyBox && cAvailableCreditLabel && cMethodSaldoOpt) {
                    cUseCredit.checked = false;
                    if (sf >= 0.01) {
                        cAvailableCreditLabel.textContent = CFC.formatUsd(sf);
                        cCreditApplyBox.classList.remove('hidden');
                        cMethodSaldoOpt.hidden = false;
                        cCreditAmount.max = sf.toFixed(2);
                    } else {
                        cCreditApplyBox.classList.add('hidden');
                        cMethodSaldoOpt.hidden = true;
                        if (cMethod.value === 'saldo_favor') {
                            cMethod.value = 'efectivo_usd';
                        }
                    }
                }
                document.getElementById('cashierEmail').value = cState.rep.email || '';
                document.getElementById('cashierFamilyPanel').classList.remove('hidden');
                document.getElementById('cashierSuccessBox').classList.add('hidden');

                function renderCashierCharge(c) {
                    var tipoTag = '';
                    if (c.tipo_cargo === 'inscripcion_anual') {
                        tipoTag = ' <span class="px-1.5 py-0.5 rounded bg-[#C5A059]/30 text-[#5E1219] text-[10px] font-bold">Inscripción Anual</span>';
                    } else if (c.tipo_cargo === 'extra_manual') {
                        tipoTag = ' <span class="px-1.5 py-0.5 rounded bg-[#7A1C24]/15 text-[#7A1C24] text-[10px] font-bold">Cargo Extra</span>';
                    }
                    return '<div class="flex items-center justify-between gap-2 bg-white p-2.5 rounded-lg border border-gray-200 mt-1.5">' +
                        '<label class="flex items-center gap-2 text-xs cursor-pointer">' +
                        '<input type="checkbox" class="cashier-cuota-chk w-4 h-4 accent-[#7A1C24]" data-cxc-id="' + c.id + '" data-saldo="' + c.saldo_usd + '">' +
                        '<span><strong>' + CFC.escapeHtml(c.concepto) + '</strong>' + tipoTag + ' (Saldo: ' + CFC.formatUsd(c.saldo_usd) + ')</span>' +
                        '</label>' +
                        '<input type="number" step="0.01" min="0.01" max="' + c.saldo_usd + '" value="' + Number(c.saldo_usd).toFixed(2) + '" disabled class="cashier-cuota-amt w-24 px-2 py-1 rounded border border-gray-300 text-xs font-bold text-right" data-cxc-id="' + c.id + '">' +
                        '</div>';
                }

                var listHtml = '';
                data.hijos.forEach(function (h) {
                    listHtml += '<div class="rounded-xl border border-gray-200 p-4 bg-gray-50/70">';
                    listHtml += '<div class="flex justify-between items-center mb-2"><div class="font-bold text-sm">' + CFC.escapeHtml(h.nombre_completo) +
                        ' <span class="text-xs text-[#7A1C24]">(' + CFC.escapeHtml(h.categoria_nombre) + ' · ' + CFC.escapeHtml(h.condicion_nombre) + ')</span></div>' +
                        '<div class="text-xs font-bold">' + CFC.formatUsd(h.deuda_usd) + '</div></div>';
                    if (!h.cuotas.length) {
                        listHtml += '<div class="text-xs text-emerald-700 font-semibold">Solvente — Sin cuotas pendientes</div>';
                    } else {
                        h.cuotas.forEach(function (c) {
                            listHtml += renderCashierCharge(c);
                        });
                    }
                    listHtml += '</div>';
                });

                if (data.cargos_generales && data.cargos_generales.length) {
                    listHtml += '<div class="rounded-xl border border-[#C5A059]/60 p-4 bg-amber-50/40">';
                    listHtml += '<div class="font-bold text-sm text-[#7A1C24] mb-2">Cargos Generales del Representante</div>';
                    data.cargos_generales.forEach(function (c) {
                        listHtml += renderCashierCharge(c);
                    });
                    listHtml += '</div>';
                }

                var listEl = document.getElementById('cashierChildrenList');
                listEl.innerHTML = listHtml;

                listEl.querySelectorAll('.cashier-cuota-chk').forEach(function (chk) {
                    chk.addEventListener('change', function () {
                        var id = chk.dataset.cxcId;
                        var inp = listEl.querySelector('.cashier-cuota-amt[data-cxc-id="' + id + '"]');
                        inp.disabled = !chk.checked;
                        if (chk.checked) {
                            cState.selected[id] = {
                                cuenta_por_cobrar_id: Number(id),
                                max: Number(chk.dataset.saldo),
                                monto_usd: Number(inp.value) || Number(chk.dataset.saldo)
                            };
                        } else {
                            delete cState.selected[id];
                        }
                        refreshCashierTotals();
                    });
                });

                listEl.querySelectorAll('.cashier-cuota-amt').forEach(function (inp) {
                    inp.addEventListener('input', function () {
                        var id = inp.dataset.cxcId;
                        if (!cState.selected[id]) return;
                        var val = Math.min(cState.selected[id].max, Math.max(0, Number(inp.value) || 0));
                        cState.selected[id].monto_usd = Number(val.toFixed(2));
                        refreshCashierTotals();
                    });
                });

                if (cState.autoApplyOnLoad && sf >= 0.01) {
                    listEl.querySelectorAll('.cashier-cuota-chk').forEach(function (chk) {
                        chk.checked = true;
                        var id = chk.dataset.cxcId;
                        var inp = listEl.querySelector('.cashier-cuota-amt[data-cxc-id="' + id + '"]');
                        inp.disabled = false;
                        cState.selected[id] = {
                            cuenta_por_cobrar_id: Number(id),
                            max: Number(chk.dataset.saldo),
                            monto_usd: Number(inp.value) || Number(chk.dataset.saldo)
                        };
                    });
                    cUseCredit.checked = true;
                    cState.creditTouched = false;
                    var totalAuto = getCashierTotalUsd();
                    if (totalAuto > 0 && (sf + 0.009) >= totalAuto) {
                        cMethod.value = 'saldo_favor';
                    }
                    cState.autoApplyOnLoad = false;
                }

                refreshCashierTotals();
            } catch (err) {
                CFC.toast(err.message, 'error');
            }
        });

        document.getElementById('cashierSubmitForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            var items = Object.values(cState.selected).filter(function (i) { return i.monto_usd > 0; });
            if (!items.length) {
                CFC.toast('Seleccione al menos una cuota.', 'warning');
                return;
            }
            var totalUsd = getCashierTotalUsd();
            var credit = getCashierCreditInfo(totalUsd);
            var metodoEnviar = (credit.usingCredit && credit.remainingDueUsd <= 0.009) ? 'saldo_favor' : cMethod.value;

            cSubmitBtn.disabled = true;
            try {
                var res = await CFC.apiFetch('/admin/caja', {
                    method: 'POST',
                    body: {
                        representante_id: cState.rep.id,
                        metodo_pago: metodoEnviar,
                        usar_saldo_favor: credit.usingCredit,
                        monto_saldo_favor_usd: credit.usingCredit ? credit.appliedUsd : 0,
                        banco_emisor: document.getElementById('cashierBanco').value.trim(),
                        referencia: document.getElementById('cashierReferencia').value.trim(),
                        monto_pagado: cAmountPaid.value,
                        email_notificacion: document.getElementById('cashierEmail').value.trim(),
                        observaciones: document.getElementById('cashierObs').value.trim(),
                        items: items
                    }
                });
                CFC.toast(res.message, 'success');
                document.getElementById('cashierSuccessMsg').textContent = res.message;
                document.getElementById('cashierDownloadLink').href = res.download_url;
                document.getElementById('cashierSuccessBox').classList.remove('hidden');
                cLookupForm.dispatchEvent(new Event('submit'));
            } catch (err) {
                CFC.toast(err.message, 'error');
            } finally {
                cSubmitBtn.disabled = false;
            }
        });

        if (document.getElementById('cashierCedulaInput').value.trim() !== '') {
            cLookupForm.dispatchEvent(new Event('submit'));
        }
    }

    // 5. Nuevos Ingresos (Busqueda Inteligente + Multiples Hijos + Edicion)
    var btnEnrollLookup = document.getElementById('btnEnrollLookup');
    if (btnEnrollLookup) {
        btnEnrollLookup.addEventListener('click', async function () {
            var cedula = document.getElementById('enrollLookupCedula').value.trim();
            if (!cedula) {
                CFC.toast('Ingrese la cédula del representante.', 'warning');
                return;
            }
            try {
                var res = await CFC.apiFetch('/admin/ingresos/buscar-representante?cedula=' + encodeURIComponent(cedula));
                var banner = document.getElementById('enrollStatusBanner');
                var existingBox = document.getElementById('existingChildrenBox');
                var existingList = document.getElementById('existingChildrenList');

                if (res.exists) {
                    var r = res.representante;
                    document.getElementById('enrollRepCedula').value = r.cedula;
                    document.getElementById('enrollRepNombre').value = r.nombre_completo;
                    document.getElementById('enrollRepTelefono').value = r.telefono;
                    document.getElementById('enrollRepEmail').value = r.email || '';
                    document.getElementById('enrollRepDireccion').value = r.direccion || '';

                    banner.className = 'mt-4 p-4 rounded-xl text-sm bg-emerald-50 border border-emerald-200 text-emerald-900 font-semibold';
                    banner.textContent = '✓ Representante localizado (' + r.nombre_completo + '). Datos cargados automáticamente para añadir un nuevo hijo.';
                    banner.classList.remove('hidden');

                    if (res.hijos && res.hijos.length) {
                        existingList.innerHTML = res.hijos.map(function (h) {
                            return '<li><strong>' + CFC.escapeHtml(h.nombre_completo) + '</strong> — ' + CFC.escapeHtml(h.categoria_nombre) + ' · ' + CFC.escapeHtml(h.condicion_nombre) + ' (' + CFC.escapeHtml(h.cedula_escolar) + ')</li>';
                        }).join('');
                        existingBox.classList.remove('hidden');
                    } else {
                        existingBox.classList.add('hidden');
                    }
                } else {
                    document.getElementById('enrollRepCedula').value = res.cedula;
                    document.getElementById('enrollRepNombre').value = '';
                    document.getElementById('enrollRepTelefono').value = '';
                    document.getElementById('enrollRepEmail').value = '';
                    document.getElementById('enrollRepDireccion').value = '';
                    existingBox.classList.add('hidden');

                    banner.className = 'mt-4 p-4 rounded-xl text-sm bg-blue-50 border border-blue-200 text-blue-900 font-semibold';
                    banner.textContent = 'Representante nuevo (' + res.cedula + '). Complete sus datos y asocie a su(s) niño(s).';
                    banner.classList.remove('hidden');
                }
            } catch (err) {
                CFC.toast(err.message, 'error');
            }
        });

        var container = document.getElementById('studentRowsContainer');
        document.getElementById('btnAddStudentRow').addEventListener('click', function () {
            var firstRow = container.querySelector('.student-row');
            var clone = firstRow.cloneNode(true);
            clone.querySelectorAll('input').forEach(function (inp) {
                inp.value = inp.dataset.defaultToday ? inp.dataset.defaultToday : '';
            });
            var actionsSlot = clone.querySelector('.student-row-actions');
            if (actionsSlot) {
                actionsSlot.innerHTML = '';
                var removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'px-3 py-1 rounded-lg bg-red-100 text-red-700 text-xs font-bold hover:bg-red-200';
                removeBtn.textContent = 'Quitar ✕';
                removeBtn.addEventListener('click', function () { clone.remove(); });
                actionsSlot.appendChild(removeBtn);
            }
            container.appendChild(clone);
        });
    }

    // Modal Editar Alumno
    var editStModal = document.getElementById('editStudentModal');
    if (editStModal) {
        document.getElementById('closeEditStudentModal').addEventListener('click', function () {
            editStModal.classList.add('hidden');
            editStModal.classList.remove('flex');
        });
        document.querySelectorAll('.btn-edit-student').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var st = JSON.parse(btn.dataset.student);
                document.getElementById('editStudentForm').action = CFC.baseUrl('/admin/alumnos/' + st.id + '/editar');
                document.getElementById('editStNombre').value = st.nombre_completo;
                document.getElementById('editStCedula').value = st.cedula_escolar;
                document.getElementById('editStCat').value = st.categoria_id;
                document.getElementById('editStCond').value = st.condicion_id;
                document.getElementById('editStFnac').value = st.fecha_nacimiento || '';
                var finscEl = document.getElementById('editStFinsc');
                if (finscEl) {
                    finscEl.value = st.fecha_inscripcion || '';
                }
                document.getElementById('editStActivo').checked = st.activo === 1;
                editStModal.classList.remove('hidden');
                editStModal.classList.add('flex');
            });
        });
    }

    // 6. Modal Editar Categoria
    var editCatModal = document.getElementById('editCategoryModal');
    if (editCatModal) {
        document.getElementById('closeEditCategoryModal').addEventListener('click', function () {
            editCatModal.classList.add('hidden');
            editCatModal.classList.remove('flex');
        });
        document.querySelectorAll('.btn-edit-category').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var cat = JSON.parse(btn.dataset.category);
                document.getElementById('editCategoryForm').action = CFC.baseUrl('/admin/categorias/' + cat.id);
                document.getElementById('editCatNombre').value = cat.nombre;
                document.getElementById('editCatOrden').value = cat.orden;
                document.getElementById('editCatDesc').value = cat.descripcion || '';
                document.getElementById('editCatActivo').checked = cat.activo === 1;
                editCatModal.classList.remove('hidden');
                editCatModal.classList.add('flex');
            });
        });
    }

    // 7. Modal Editar Condicion
    var editCondModal = document.getElementById('editConditionModal');
    if (editCondModal) {
        document.getElementById('closeEditConditionModal').addEventListener('click', function () {
            editCondModal.classList.add('hidden');
            editCondModal.classList.remove('flex');
        });
        document.querySelectorAll('.btn-edit-condition').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var c = JSON.parse(btn.dataset.condition);
                document.getElementById('editConditionForm').action = CFC.baseUrl('/admin/condiciones/' + c.id);
                document.getElementById('editCondNombre').value = c.nombre;
                document.getElementById('editCondTarifa').value = Number(c.tarifa_usd).toFixed(2);
                document.getElementById('editCondDesc').value = c.descripcion || '';
                document.getElementById('editCondActivo').checked = c.activo === 1;
                editCondModal.classList.remove('hidden');
                editCondModal.classList.add('flex');
            });
        });
    }

    // 7. Modales Usuarios Master
    var editUserModal = document.getElementById('editUserModal');
    var resetPassModal = document.getElementById('resetPassModal');
    if (editUserModal) {
        document.getElementById('closeEditUserModal').addEventListener('click', function () {
            editUserModal.classList.add('hidden');
            editUserModal.classList.remove('flex');
        });
        document.querySelectorAll('.btn-edit-user').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var u = JSON.parse(btn.dataset.user);
                document.getElementById('editUserForm').action = CFC.baseUrl('/admin/usuarios/' + u.id);
                document.getElementById('editUserNombre').value = u.nombre;
                document.getElementById('editUserEmail').value = u.email;
                document.getElementById('editUserRol').value = u.rol;
                editUserModal.classList.remove('hidden');
                editUserModal.classList.add('flex');
            });
        });
    }
    if (resetPassModal) {
        document.getElementById('closeResetPassModal').addEventListener('click', function () {
            resetPassModal.classList.add('hidden');
            resetPassModal.classList.remove('flex');
        });
        document.querySelectorAll('.btn-reset-pass').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('resetPassForm').action = CFC.baseUrl('/admin/usuarios/' + btn.dataset.userId + '/password');
                document.getElementById('resetPassTargetName').textContent = btn.dataset.userName;
                resetPassModal.classList.remove('hidden');
                resetPassModal.classList.add('flex');
            });
        });
    }
    // 8. Modal Anexar Cargo Manual (Dashboard)
    var mcModal = document.getElementById('manualChargeModal');
    if (mcModal) {
        var mcRate = Number(mcModal.dataset.rate) || 50;
        var openMc = function () {
            mcModal.classList.remove('hidden');
            mcModal.classList.add('flex');
        };
        var closeMc = function () {
            mcModal.classList.add('hidden');
            mcModal.classList.remove('flex');
        };
        var btnOpen1 = document.getElementById('btnOpenManualChargeModal');
        var btnOpen2 = document.getElementById('btnOpenManualChargeModal2');
        if (btnOpen1) btnOpen1.addEventListener('click', openMc);
        if (btnOpen2) btnOpen2.addEventListener('click', openMc);
        document.getElementById('closeManualChargeModal').addEventListener('click', closeMc);

        var mcRepSearch = document.getElementById('mcRepSearch');
        var mcRepSelect = document.getElementById('mcRepSelect');
        var mcAlumnoSelect = document.getElementById('mcAlumnoSelect');
        var mcCreditHint = document.getElementById('mcRepCreditHint');
        var mcMontoUsd = document.getElementById('mcMontoUsd');
        var mcMontoBsHint = document.getElementById('mcMontoBsHint');

        if (mcRepSearch && mcRepSelect) {
            mcRepSearch.addEventListener('input', function () {
                var term = mcRepSearch.value.trim().toLowerCase();
                Array.from(mcRepSelect.options).forEach(function (opt) {
                    if (!opt.value) return;
                    var hay = opt.dataset.search || opt.textContent.toLowerCase();
                    opt.hidden = term !== '' && hay.indexOf(term) === -1;
                });
            });
        }

        if (mcRepSelect) {
            mcRepSelect.addEventListener('change', async function () {
                mcAlumnoSelect.innerHTML = '<option value="">General / Representante (aplica a la familia)</option>';
                mcCreditHint.classList.add('hidden');
                if (!mcRepSelect.value) return;
                try {
                    var res = await CFC.apiFetch('/admin/cargos-manuales/hijos?representante_id=' + encodeURIComponent(mcRepSelect.value));
                    (res.hijos || []).forEach(function (h) {
                        var opt = document.createElement('option');
                        opt.value = String(h.id);
                        opt.textContent = h.nombre_completo + ' (' + h.categoria_nombre + ')';
                        mcAlumnoSelect.appendChild(opt);
                    });
                    if (Number(res.saldo_favor_usd) >= 0.01) {
                        mcCreditHint.textContent = 'Saldo a favor disponible: ' + CFC.formatUsd(res.saldo_favor_usd);
                        mcCreditHint.classList.remove('hidden');
                    }
                } catch (err) {
                    CFC.toast(err.message, 'error');
                }
            });
        }

        if (mcMontoUsd && mcMontoBsHint) {
            mcMontoUsd.addEventListener('input', function () {
                var val = Number(mcMontoUsd.value) || 0;
                mcMontoBsHint.textContent = 'Equiv: ' + CFC.formatBs(val * mcRate);
            });
        }
    }
})();
