/*
 * componentes.js: inicializa Lucide Icons, Notyf Toasts, Flatpickr (ES)
 * y el drawer de carga rápida de gastos con soporte seguro si un CDN no responde.
 */
(function () {
    'use strict';

    function cssVar(name, fallback) {
        const v = getComputedStyle(document.body || document.documentElement).getPropertyValue(name).trim();
        return v || fallback;
    }

    // 1. Iconos Lucide
    window.EC_RefreshIcons = function () {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    };

    // 2. Toasts Notyf
    let notyfInstance = null;
    function getNotyf() {
        if (notyfInstance) return notyfInstance;
        if (typeof window.Notyf === 'undefined') return null;

        notyfInstance = new window.Notyf({
            duration: 3800,
            dismissible: true,
            position: { x: 'right', y: 'bottom' },
            types: [
                {
                    type: 'success',
                    background: cssVar('--ok', '#1f7a4c'),
                    icon: false
                },
                {
                    type: 'error',
                    background: cssVar('--alerta', '#b9382c'),
                    icon: false
                },
                {
                    type: 'warning',
                    background: cssVar('--aviso', '#b46b14'),
                    icon: false
                },
                {
                    type: 'info',
                    background: cssVar('--acento', '#7400B8'),
                    icon: false
                }
            ]
        });
        return notyfInstance;
    }

    window.EC_Toast = {
        success(msg) {
            const n = getNotyf();
            if (n) n.success(msg);
        },
        error(msg) {
            const n = getNotyf();
            if (n) n.error(msg);
        },
        warning(msg) {
            const n = getNotyf();
            if (n) n.open({ type: 'warning', message: msg });
        },
        info(msg) {
            const n = getNotyf();
            if (n) n.open({ type: 'info', message: msg });
        }
    };

    // 3. Flatpickr en español
    function initDatepickers() {
        if (typeof window.flatpickr === 'undefined') return;
        const localeEs = (window.flatpickr.l10ns && window.flatpickr.l10ns.es) ? window.flatpickr.l10ns.es : 'default';

        document.querySelectorAll('input[type="date"], input.ec-datepicker').forEach((input) => {
            if (input._flatpickr || input.dataset.ecDateInit === '1') return;
            input.dataset.ecDateInit = '1';

            window.flatpickr(input, {
                locale: localeEs,
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                altInputClass: (input.className ? input.className + ' ' : '') + 'ec-datepicker-alt',
                allowInput: false,
                disableMobile: true,
                onChange() {
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });
    }

    // 4. Slide-over Drawer de carga rápida de gastos
    function initDrawers() {
        const overlay = document.getElementById('drawerOverlay');
        const drawer = document.getElementById('drawerGasto');
        if (!overlay || !drawer) return;

        function abrirDrawer() {
            overlay.classList.add('abierto');
            drawer.classList.add('abierto');
            drawer.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            const firstInput = drawer.querySelector('input.drawer-monto, input:not([type="hidden"])');
            if (firstInput) setTimeout(() => firstInput.focus(), 180);
        }

        function cerrarDrawer() {
            overlay.classList.remove('abierto');
            drawer.classList.remove('abierto');
            drawer.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        document.querySelectorAll('[data-open-drawer="gasto"]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                abrirDrawer();
            });
        });

        overlay.addEventListener('click', cerrarDrawer);
        drawer.querySelectorAll('[data-close-drawer]').forEach((btn) => {
            btn.addEventListener('click', cerrarDrawer);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && drawer.classList.contains('abierto')) {
                cerrarDrawer();
            }
        });

        // Formato visual de miles en el monto del drawer
        const montoInput = drawer.querySelector('#drawer_monto');
        if (montoInput) {
            montoInput.addEventListener('input', function () {
                let val = this.value.replace(/[^0-9.]/g, '');
                const parts = val.split('.');
                parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                this.value = parts.length > 1 ? parts[0] + '.' + parts[1].substring(0, 2) : parts[0];
            });
        }

        // Envío AJAX limpio con toast Notyf
        const form = drawer.querySelector('#formGastoRapido');
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;

                try {
                    const formData = new FormData(form);
                    const rawMonto = String(formData.get('monto') || '').replace(/,/g, '').trim();
                    formData.set('monto', rawMonto);
                    formData.set('ajax', '1');

                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json' },
                        body: formData
                    });
                    const data = await res.json();

                    if (data && data.ok) {
                        if (data.alerta) {
                            window.EC_Toast.warning(data.message || 'Gasto registrado. Alcanzaste tu límite.');
                        } else {
                            window.EC_Toast.success(data.message || 'Gasto registrado correctamente.');
                        }
                        form.reset();
                        const fechaInput = drawer.querySelector('#drawer_fecha');
                        if (fechaInput && fechaInput._flatpickr) {
                            fechaInput._flatpickr.setDate(new Date(), true);
                        }
                        cerrarDrawer();
                        setTimeout(() => window.location.reload(), 950);
                    } else {
                        window.EC_Toast.error((data && data.message) || 'No se pudo registrar el gasto.');
                    }
                } catch (err) {
                    window.EC_Toast.error('Error de conexión al guardar el gasto.');
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        window.EC_RefreshIcons();
        initDatepickers();
        initDrawers();

        // Toasts declarativos desde PHP (ej. data-toast-msg / data-toast-type)
        const body = document.body;
        if (body && body.dataset.toastMsg) {
            const type = body.dataset.toastType || 'success';
            const fn = window.EC_Toast[type] || window.EC_Toast.info;
            setTimeout(() => fn(body.dataset.toastMsg), 120);
        }
    });
})();
