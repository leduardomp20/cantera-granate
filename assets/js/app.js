/**
 * Utilitarios globales del Sistema Cantera Granate Carabobo FC
 */
(function () {
    'use strict';

    window.CFC = {
        baseUrl: function (path) {
            var base = (window.APP_CONFIG && window.APP_CONFIG.baseUrl) ? window.APP_CONFIG.baseUrl : '';
            var clean = String(path || '').replace(/^\/+/, '');
            return base + '/' + clean;
        },

        csrfToken: function () {
            if (window.APP_CONFIG && window.APP_CONFIG.csrfToken) {
                return window.APP_CONFIG.csrfToken;
            }
            var meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        },

        escapeHtml: function (str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },

        formatUsd: function (value) {
            var num = Number(value) || 0;
            return '$' + num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        formatBs: function (value) {
            var num = Number(value) || 0;
            return 'Bs. ' + num.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        toast: function (message, type) {
            var container = document.getElementById('toastContainer');
            if (!container) {
                return;
            }
            var palette = {
                success: 'bg-emerald-900 text-white border-emerald-500',
                error: 'bg-[#5E1219] text-white border-red-400',
                warning: 'bg-amber-900 text-white border-[#C5A059]',
                info: 'bg-[#111111] text-white border-[#C5A059]'
            };
            var cls = palette[type || 'info'] || palette.info;

            var el = document.createElement('div');
            el.className = 'cfc-toast pointer-events-auto rounded-xl px-4 py-3 text-xs font-semibold shadow-xl border-l-4 flex items-start justify-between gap-3 ' + cls;
            el.innerHTML = '<span>' + this.escapeHtml(message) + '</span>' +
                '<button type="button" class="text-white/70 hover:text-white font-bold leading-none">&times;</button>';

            el.querySelector('button').addEventListener('click', function () {
                el.remove();
            });

            container.appendChild(el);
            setTimeout(function () {
                if (el.parentNode) {
                    el.remove();
                }
            }, 5200);
        },

        apiFetch: async function (path, options) {
            var opts = Object.assign({ headers: {} }, options || {});
            opts.headers['X-CSRF-Token'] = this.csrfToken();
            opts.headers['Accept'] = 'application/json';

            if (!(opts.body instanceof FormData) && opts.body && typeof opts.body === 'object') {
                opts.headers['Content-Type'] = 'application/json';
                opts.body = JSON.stringify(opts.body);
            }

            var response = await fetch(this.baseUrl(path), opts);
            var data;
            try {
                data = await response.json();
            } catch (err) {
                throw new Error('Respuesta inesperada del servidor (HTTP ' + response.status + ').');
            }
            if (!response.ok || data.ok === false) {
                throw new Error(data.message || 'No se pudo completar la operación.');
            }
            return data;
        }
    };
})();
