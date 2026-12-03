import './bootstrap';
import * as bootstrap from 'bootstrap';
import { csvEscape } from './csv';

window.bootstrap = bootstrap;

// Wijmo se carga solo en las páginas que lo usan: resources/js/wijmo/*.js (auditoría OP-06)

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

function showToast(message, variant = 'info') {
    const contenedorAvisos = document.getElementById('contenedorAvisos');
    if (!contenedorAvisos) return;

    const dataColores = {
        success: 'text-bg-success border-success',
        danger: 'text-bg-danger border-danger',
        warning: 'text-bg-warning border-warning text-dark',
        info: 'toast-info-themed',
    };

    const toastEl = document.createElement('div');
    toastEl.className = `toast align-items-center ${dataColores[variant] ?? dataColores.info} border`;
    toastEl.setAttribute('role', 'status');
    toastEl.setAttribute('aria-live', 'polite');

    const bodyWrapper = document.createElement('div');
    bodyWrapper.className = 'd-flex';

    const body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = message;

    const closeWhite = variant === 'success' || variant === 'danger' ? 'btn-close-white ' : '';
    const btnCerrarAviso = document.createElement('button');
    btnCerrarAviso.type = 'button';
    btnCerrarAviso.className = `btn-close ${closeWhite}me-2 m-auto`;
    btnCerrarAviso.setAttribute('data-bs-dismiss', 'toast');
    btnCerrarAviso.setAttribute('aria-label', 'Cerrar notificación');

    bodyWrapper.append(body, btnCerrarAviso);
    toastEl.appendChild(bodyWrapper);
    contenedorAvisos.appendChild(toastEl);

    const toast = new bootstrap.Toast(toastEl, { delay: 4500 });
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    toast.show();
}

async function apiFetch(url, options = {}) {
    const dataEncabezados = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': getCsrfToken(),
        ...(options.headers || {}),
    };

    if (options.body && !(options.body instanceof FormData) && typeof options.body !== 'string') {
        dataEncabezados['Content-Type'] = 'application/json';
        options.body = JSON.stringify(options.body);
    }

    const response = await fetch(url, {
        ...options,
        headers: dataEncabezados,
    });

    const dataRespuesta = await response.json().catch(() => ({}));

    // 401: sin sesión; 419: token CSRF vencido junto con la sesión (auditoría SE-01)
    if (response.status === 401 || response.status === 419) {
        const loginUrl = document.body.dataset.loginUrl || '/login';
        window.location.assign(`${loginUrl}?expirada=1`);
        const error = new Error('Tu sesión expiró. Vuelve a iniciar sesión.');
        error.status = response.status;
        throw error;
    }

    if (!response.ok) {
        const error = new Error(dataRespuesta.message || `Error HTTP ${response.status}`);
        error.status = response.status;
        error.payload = dataRespuesta;
        throw error;
    }

    return dataRespuesta;
}

function initDialogFallbacks() {
    // Fallback para navegadores sin closedby="any" en <dialog>
    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e, dialog) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };

        document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (e) => {
                pressedOutside = outside(e, dialog);
            });
            dialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && outside(e, dialog)) {
                    dialog.close();
                }
            });
        });
    }

    // Limpiar returnValue en cierre para evitar fuga de valores previos
    document.querySelectorAll('dialog').forEach((dialog) => {
        dialog.addEventListener('close', () => {
            dialog.returnValue = '';
        });
    });
}

function initMobileDrawer() {
    const mdMenuMovil = document.getElementById('mdMenuMovil');
    const btnAbrirMenu = document.getElementById('btnAbrirMenu');
    const btnCerrarMenu = document.getElementById('btnCerrarMenu');
    if (!mdMenuMovil || !btnAbrirMenu || !btnCerrarMenu) return;

    const scroller = mdMenuMovil.querySelector('.mobile-drawer-scroller');
    const sheet = mdMenuMovil.querySelector('.mobile-drawer-sheet');
    if (!scroller || !sheet) return;

    async function abrirMenu() {
        mdMenuMovil.showModal();
        if (!CSS.supports('scroll-initial-target', 'nearest')) {
            scroller.scrollTo({ left: scroller.offsetWidth, behavior: 'instant' });
            await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
        }
        scroller.scrollTo({ left: 0, behavior: 'auto' });
    }

    function cerrarMenu() {
        scroller.scrollTo({ left: scroller.offsetWidth, behavior: 'auto' });
    }

    if (!CSS.supports('animation-timeline: scroll()')) {
        scroller.addEventListener('scroll', () => {
            const width = sheet.offsetWidth || 1;
            const ratio = Math.max(0, Math.min(1, 1 - scroller.scrollLeft / width));
            mdMenuMovil.style.setProperty('--drawer-backdrop', String(ratio));
        });
    }

    const visibleThreshold = 1 / Math.max(1, window.innerWidth);
    const observer = new IntersectionObserver(
        (lstEntradas) => {
            const entry = lstEntradas.at(-1);
            if (!entry) return;
            if (entry.intersectionRatio < visibleThreshold && mdMenuMovil.open) {
                mdMenuMovil.close();
                btnAbrirMenu.setAttribute('aria-expanded', 'false');
            }
            if (entry.intersectionRatio === 1) {
                btnAbrirMenu.setAttribute('aria-expanded', 'true');
            }
        },
        { root: mdMenuMovil, threshold: [visibleThreshold, 1] }
    );
    observer.observe(sheet);

    btnAbrirMenu.addEventListener('click', abrirMenu);
    btnCerrarMenu.addEventListener('click', cerrarMenu);
    mdMenuMovil.addEventListener('click', (event) => {
        if (!sheet.contains(event.target)) {
            cerrarMenu();
        }
    });
    mdMenuMovil.addEventListener('cancel', (event) => {
        if (event.cancelable) {
            event.preventDefault();
            cerrarMenu();
        }
    });
}

function updateDeviceStatusBadges(dataEstado) {
    document.querySelectorAll('[data-device-status-widget]').forEach((widget) => {
        const dot = widget.querySelector('[data-device-dot]');
        const label = widget.querySelector('[data-device-label]');
        const meta = widget.querySelector('[data-device-meta]');

        if (dot) {
            dot.classList.remove('online', 'offline', 'checking');
            dot.classList.add(dataEstado.online ? 'online' : 'offline');
        }
        if (label) {
            label.textContent = dataEstado.online ? 'Online' : 'Offline';
            label.classList.toggle('text-success', Boolean(dataEstado.online));
            label.classList.toggle('text-danger', !dataEstado.online);
            label.classList.remove('text-warning');
        }
        if (meta) {
            meta.textContent = dataEstado.online
                ? `${dataEstado.model || 'DS-K1T804AEF'} · ${dataEstado.device_ip}`
                : dataEstado.message || `Sin conexión (${dataEstado.device_ip || '192.168.0.69'})`;
        }
    });
}

function initDeviceControls() {
    const statusUrl = document.body.dataset.deviceStatusUrl;
    const syncUrl = document.body.dataset.deviceSyncUrl;

    // fresh = true vuelve a consultar la terminal; si no, el servidor responde de su caché de 30 s (OP-05)
    async function refreshStatus(fresh = false) {
        if (!statusUrl) return;
        try {
            const url = fresh ? `${statusUrl}?fresh=1` : statusUrl;
            const dataEstado = await apiFetch(url, { method: 'GET' });
            updateDeviceStatusBadges(dataEstado);
        } catch {
            updateDeviceStatusBadges({
                online: false,
                device_ip: '192.168.0.69',
                message: 'Error consultando estado del reloj',
            });
        }
    }

    refreshStatus();
    setInterval(() => refreshStatus(), 30000);

    document.querySelectorAll('[data-refresh-device-status]').forEach((btn) => {
        btn.addEventListener('click', () => refreshStatus(true));
    });

    document.querySelectorAll('[data-sync-now-btn]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!syncUrl) return;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Sincronizando...';

            try {
                const dataRespuesta = await apiFetch(syncUrl, { method: 'POST' });
                showToast(dataRespuesta.message || 'Sincronización completada.', 'success');
                window.dispatchEvent(new CustomEvent('hikvision:synced', { detail: dataRespuesta }));
                refreshStatus(true);
            } catch (err) {
                // 409: ya hay una sincronización en curso (SE-13)
                showToast(err.message || 'No se pudo sincronizar con la terminal Hikvision.', err.status === 409 ? 'warning' : 'danger');
                refreshStatus(true);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        });
    });
}

function initFormValidationAria() {
    const lblAnuncio = document.createElement('div');
    lblAnuncio.className = 'visually-hidden';
    lblAnuncio.setAttribute('aria-live', 'polite');
    lblAnuncio.setAttribute('aria-atomic', 'true');
    lblAnuncio.setAttribute('role', 'status');
    document.body.appendChild(lblAnuncio);

    const dataFlags = new WeakSet();
    const dataAnunciados = new WeakSet();
    const dataInteraccion = new WeakMap();
    let temporizadorAnuncio = 0;
    let campoAnunciado = null;

    const linkError = (el, mostrar) => {
        const errorId = el.dataset?.error;
        if (!errorId) return;
        const lstIds = (el.getAttribute('aria-describedby') || '')
            .split(/\s+/)
            .filter((id) => id && id !== errorId);
        if (mostrar) lstIds.push(errorId);
        if (lstIds.length) {
            el.setAttribute('aria-describedby', lstIds.join(' '));
        } else {
            el.removeAttribute('aria-describedby');
        }
    };

    const anunciarError = (el) => {
        const errorId = el.dataset?.error;
        const texto = (errorId ? document.getElementById(errorId)?.textContent : '')?.trim() || el.validationMessage;
        if (!texto) return;

        clearTimeout(temporizadorAnuncio);
        lblAnuncio.textContent = '';
        campoAnunciado = el;
        temporizadorAnuncio = window.setTimeout(() => {
            lblAnuncio.textContent = texto;
        }, 150);
    };

    if (CSS.supports('selector(:user-invalid)')) {
        const syncAria = (el, anunciar = false) => {
            if (!el.matches?.('input, select, textarea')) return;

            const invalido = el.matches(':user-invalid');
            if (invalido) {
                if (anunciar && !dataAnunciados.has(el)) {
                    anunciarError(el);
                    dataAnunciados.add(el);
                }
                el.setAttribute('aria-invalid', 'true');
                linkError(el, true);
                dataFlags.add(el);
            } else if (dataFlags.has(el) || (el.getAttribute('aria-invalid') !== 'true' && !el.classList.contains('is-invalid'))) {
                el.setAttribute('aria-invalid', 'false');
                linkError(el, false);
                dataFlags.delete(el);
                dataAnunciados.delete(el);
                if (campoAnunciado === el) {
                    clearTimeout(temporizadorAnuncio);
                    lblAnuncio.textContent = '';
                }
            }
        };

        document.querySelectorAll('input, select, textarea').forEach((el) => syncAria(el));
        document.addEventListener('blur', (e) => syncAria(e.target, true), true);
        document.addEventListener('input', (e) => {
            if (e.target.hasAttribute('aria-invalid')) syncAria(e.target);
        });
        document.addEventListener('change', (e) => syncAria(e.target, true), true);
        document.addEventListener('invalid', (e) => {
            dataAnunciados.add(e.target);
            syncAria(e.target);
        }, true);
        document.addEventListener('reset', (e) => {
            window.setTimeout(() => [...(e.target.elements || [])].forEach((el) => syncAria(el)));
        }, true);
        return;
    }

    const actualizarFallback = (el, anunciar = false) => {
        if (!el.matches?.('input, select, textarea') || !el.checkValidity) return;
        const esValido = el.validity.valid;
        el.classList.toggle('user-invalid-fallback', !esValido);
        el.classList.toggle('user-valid-fallback', esValido);
        el.setAttribute('aria-invalid', esValido ? 'false' : 'true');
        linkError(el, !esValido);

        if (!esValido && anunciar && !dataAnunciados.has(el)) {
            anunciarError(el);
            dataAnunciados.add(el);
        } else if (esValido) {
            dataAnunciados.delete(el);
            if (campoAnunciado === el) {
                clearTimeout(temporizadorAnuncio);
                lblAnuncio.textContent = '';
            }
        }
    };

    const manejarFallback = (event) => {
        const el = event.target;

        if (event.type === 'reset') {
            const lstControles = el.elements || [];
            for (const control of lstControles) {
                dataInteraccion.delete(control);
                dataAnunciados.delete(control);
                control.classList.remove('user-invalid-fallback', 'user-valid-fallback');
                if (control.matches?.('input, select, textarea')) control.setAttribute('aria-invalid', 'false');
                if (control.dataset?.error) linkError(control, false);
            }
            return;
        }

        if (!el.checkValidity) return;

        if (event.type === 'invalid') {
            dataInteraccion.set(el, { hasInteracted: true, hasBlurred: true });
            dataAnunciados.add(el);
            actualizarFallback(el);
            return;
        }

        const dataEstado = dataInteraccion.get(el) || { hasInteracted: false, hasBlurred: false };
        if (event.type === 'input' || event.type === 'change') {
            dataEstado.hasInteracted = true;
            dataInteraccion.set(el, dataEstado);
            if (dataEstado.hasBlurred) {
                actualizarFallback(el, event.type === 'change');
            }
        } else if (event.type === 'blur') {
            dataEstado.hasBlurred = true;
            dataInteraccion.set(el, dataEstado);
            if (dataEstado.hasInteracted) {
                actualizarFallback(el, true);
            }
        }
    };

    document.querySelectorAll('input, select, textarea').forEach((el) => {
        if (!el.hasAttribute('aria-invalid')) el.setAttribute('aria-invalid', 'false');
    });
    document.addEventListener('blur', manejarFallback, true);
    document.addEventListener('input', manejarFallback);
    document.addEventListener('change', manejarFallback, true);
    document.addEventListener('invalid', manejarFallback, true);
    document.addEventListener('reset', manejarFallback, true);
}

function initThemeToggle() {
    const lstBotones = document.querySelectorAll('[data-theme-toggle]');
    if (!lstBotones.length) return;

    const meta = document.querySelector('meta[name="color-scheme"]');
    const mediaDark = window.matchMedia('(prefers-color-scheme: dark)');

    const readStored = () => {
        try {
            const raw = localStorage.getItem('color-scheme');
            return raw === 'light' || raw === 'dark' ? raw : null;
        } catch {
            return null;
        }
    };

    let storedScheme = readStored();

    const applyScheme = (scheme) => {
        if (meta) meta.content = scheme ?? 'light dark';
        document.documentElement.dataset.bsTheme = scheme ?? (mediaDark.matches ? 'dark' : 'light');
    };

    applyScheme(storedScheme);

    lstBotones.forEach((btnCambiarTema) => {
        btnCambiarTema.addEventListener('click', () => {
            const rendered = storedScheme ?? (mediaDark.matches ? 'dark' : 'light');
            const target = rendered === 'dark' ? 'light' : 'dark';
            const systemPref = mediaDark.matches ? 'dark' : 'light';

            storedScheme = target !== systemPref ? target : null;
            try {
                if (storedScheme) {
                    localStorage.setItem('color-scheme', storedScheme);
                } else {
                    localStorage.removeItem('color-scheme');
                }
            } catch {
                // El tema igual se aplica en memoria durante la sesión actual
            }

            applyScheme(storedScheme);
        });
    });

    // Solo re-sincronizar si no hay override guardado; nunca borrar el guardado cuando el SO coincide
    mediaDark.addEventListener('change', () => {
        if (storedScheme === null) {
            applyScheme(null);
        }
    });

    window.addEventListener('storage', (event) => {
        if (event.key !== 'color-scheme') return;
        storedScheme = event.newValue === 'light' || event.newValue === 'dark' ? event.newValue : null;
        applyScheme(storedScheme);
    });
}

// Se combina con lo que ya hayan registrado los módulos de Wijmo de la página
window.AppUI = Object.assign(window.AppUI || {}, {
    wijmo: window.AppUI?.wijmo || {},
    apiFetch,
    showToast,
    escapeHtml,
    csvEscape,
});

document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initDialogFallbacks();
    initMobileDrawer();
    initDeviceControls();
    initFormValidationAria();
});
