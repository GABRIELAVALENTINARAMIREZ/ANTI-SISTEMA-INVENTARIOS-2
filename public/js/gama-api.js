/**
 * GAMA FastStock - Capa de Integración Frontend <-> API REST v1
 * Maneja autenticación Bearer, peticiones fetch, estados de carga,
 * control de visibilidad RBAC y validaciones cliente/servidor.
 */
(function (window) {
    'use strict';

    const STORAGE_TOKEN_KEY = 'gama_api_token';
    const STORAGE_USER_KEY = 'gama_api_user';
    const API_BASE = '/api/v1';

    const GamaUI = {
        escapeHtml(value) {
            if (value === null || value === undefined) return '';
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },

        formatCOP(amount) {
            const num = Number(amount || 0);
            return '$' + Math.round(num).toLocaleString('es-CO') + ' COP';
        },

        formatDate(dateStr, includeTime = false) {
            if (!dateStr) return 'N/A';
            const d = new Date(dateStr);
            if (Number.isNaN(d.getTime())) return String(dateStr);
            const dd = String(d.getDate()).padStart(2, '0');
            const mm = String(d.getMonth() + 1).padStart(2, '0');
            const yyyy = d.getFullYear();
            if (!includeTime) return `${dd}/${mm}/${yyyy}`;
            const hh = String(d.getHours()).padStart(2, '0');
            const min = String(d.getMinutes()).padStart(2, '0');
            return `${dd}/${mm}/${yyyy} ${hh}:${min}`;
        },

        toast(message, type = 'success') {
            const container = document.getElementById('gamaToastContainer');
            if (!container) return;

            const borderColors = {
                success: 'var(--gama-success)',
                danger: 'var(--gama-primary)',
                warning: 'var(--gama-warning)',
                info: 'var(--gama-info)'
            };
            const icons = {
                success: 'bi-check-circle-fill text-success',
                danger: 'bi-exclamation-octagon-fill text-danger',
                warning: 'bi-exclamation-triangle-fill text-warning',
                info: 'bi-info-circle-fill text-primary'
            };

            const el = document.createElement('div');
            el.className = 'gama-toast p-3 d-flex align-items-start gap-2';
            el.style.borderLeftColor = borderColors[type] || borderColors.info;
            el.setAttribute('role', 'alert');
            el.innerHTML = `
                <i class="bi ${icons[type] || icons.info} mt-1"></i>
                <div class="flex-grow-1">
                    <div class="fw-bold" style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em;">
                        ${type === 'danger' ? 'Error' : type === 'warning' ? 'Atención' : type === 'info' ? 'Información' : 'Operación exitosa'}
                    </div>
                    <div style="font-size: 13px; color: var(--gama-text-main);">${this.escapeHtml(message)}</div>
                </div>
                <button type="button" class="btn-close btn-sm" aria-label="Cerrar"></button>
            `;

            const closeBtn = el.querySelector('.btn-close');
            closeBtn.addEventListener('click', () => el.remove());

            container.appendChild(el);
            setTimeout(() => {
                if (el.parentNode) el.remove();
            }, 5000);
        },

        setLoading(button, isLoading, loadingText = 'Procesando...') {
            if (!button) return;
            if (isLoading) {
                if (!button.dataset.originalHtml) {
                    button.dataset.originalHtml = button.innerHTML;
                }
                button.disabled = true;
                button.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>${this.escapeHtml(loadingText)}`;
            } else {
                button.disabled = false;
                if (button.dataset.originalHtml) {
                    button.innerHTML = button.dataset.originalHtml;
                    delete button.dataset.originalHtml;
                }
            }
        },

        confirmAction({ title = 'Confirmar acción', message, confirmText = 'Confirmar', confirmClass = 'btn-danger', onConfirm }) {
            const modalEl = document.getElementById('gamaConfirmModal');
            if (!modalEl) {
                if (window.confirm(message)) onConfirm();
                return;
            }
            modalEl.querySelector('#gamaConfirmTitle').textContent = title;
            modalEl.querySelector('#gamaConfirmMessage').textContent = message;

            const btn = modalEl.querySelector('#gamaConfirmBtn');
            btn.className = `btn ${confirmClass}`;
            btn.textContent = confirmText;

            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            const newBtn = btn.cloneNode(true);
            btn.parentNode.replaceChild(newBtn, btn);

            newBtn.addEventListener('click', async () => {
                this.setLoading(newBtn, true, 'Procesando...');
                try {
                    await onConfirm();
                    modal.hide();
                } finally {
                    this.setLoading(newBtn, false);
                }
            });

            modal.show();
        }
    };

    const GamaValidation = {
        clearErrors(form) {
            if (!form) return;
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            form.querySelectorAll('.invalid-feedback').forEach(el => {
                el.textContent = '';
                el.style.display = '';
            });
            const alertBox = form.querySelector('[data-form-alert]');
            if (alertBox) {
                alertBox.classList.add('d-none');
                alertBox.textContent = '';
            }
        },

        setFieldError(form, fieldName, message) {
            if (!form) return;
            const input = form.querySelector(`[name="${fieldName}"]`);
            if (input) {
                input.classList.add('is-invalid');
                let feedback = input.parentElement.querySelector('.invalid-feedback');
                if (!feedback && input.closest('.input-group')) {
                    feedback = input.closest('.input-group').parentElement.querySelector('.invalid-feedback');
                }
                if (feedback) {
                    feedback.textContent = message;
                    feedback.style.display = 'block';
                }
            }
        },

        showAlert(form, message) {
            if (!form) return;
            const alertBox = form.querySelector('[data-form-alert]');
            if (alertBox) {
                alertBox.textContent = message;
                alertBox.classList.remove('d-none');
            }
        },

        validateForm(form, customCheck = null) {
            if (!form) return true;
            this.clearErrors(form);
            let valid = true;

            const fields = form.querySelectorAll('input, select, textarea');
            fields.forEach(field => {
                if (field.disabled || field.type === 'hidden') return;
                if (!field.checkValidity()) {
                    valid = false;
                    let msg = field.validationMessage;
                    if (field.validity.valueMissing) {
                        msg = 'Este campo es obligatorio.';
                    } else if (field.validity.typeMismatch && field.type === 'email') {
                        msg = 'Ingrese un correo electrónico válido.';
                    } else if (field.validity.rangeUnderflow) {
                        msg = `El valor mínimo permitido es ${field.min}.`;
                    } else if (field.validity.tooShort) {
                        msg = `Debe ingresar al menos ${field.minLength} caracteres.`;
                    } else if (field.validity.patternMismatch) {
                        msg = field.dataset.patternMsg || 'El formato ingresado no es válido.';
                    }
                    this.setFieldError(form, field.name, msg);
                }
            });

            if (typeof customCheck === 'function') {
                const customErrors = customCheck(form);
                if (customErrors && typeof customErrors === 'object') {
                    Object.entries(customErrors).forEach(([field, msg]) => {
                        valid = false;
                        if (field === '_general') {
                            this.showAlert(form, msg);
                        } else {
                            this.setFieldError(form, field, msg);
                        }
                    });
                }
            }

            if (!valid) {
                const alertBox = form.querySelector('[data-form-alert]');
                if (alertBox && alertBox.classList.contains('d-none')) {
                    this.showAlert(form, 'Revise los campos marcados en rojo antes de continuar.');
                }
            }

            return valid;
        },

        applyServerErrors(form, errores, summaryMessage) {
            if (!form) return;
            this.clearErrors(form);
            if (summaryMessage) {
                this.showAlert(form, summaryMessage);
            }
            if (errores && typeof errores === 'object') {
                Object.entries(errores).forEach(([key, msgs]) => {
                    const text = Array.isArray(msgs) ? msgs[0] : String(msgs);
                    this.setFieldError(form, key, text);
                });
            }
        }
    };

    const GamaAuth = {
        getToken() {
            return window.localStorage.getItem(STORAGE_TOKEN_KEY) || '';
        },

        getUser() {
            try {
                const raw = window.localStorage.getItem(STORAGE_USER_KEY);
                return raw ? JSON.parse(raw) : null;
            } catch (e) {
                return null;
            }
        },

        setSession(token, user) {
            window.localStorage.setItem(STORAGE_TOKEN_KEY, token);
            window.localStorage.setItem(STORAGE_USER_KEY, JSON.stringify(user));
            this.renderHeaderState();
            this.applyRoleVisibility();
        },

        clearSession() {
            window.localStorage.removeItem(STORAGE_TOKEN_KEY);
            window.localStorage.removeItem(STORAGE_USER_KEY);
            this.renderHeaderState();
            this.applyRoleVisibility();
        },

        isAuthenticated() {
            return Boolean(this.getToken() && this.getUser());
        },

        hasRole(...roles) {
            const user = this.getUser();
            if (!user || !user.rol) return false;
            return roles.includes(user.rol);
        },

        requireAuth(allowedRoles = null) {
            if (!this.isAuthenticated()) {
                this.openLoginModal('Inicie sesión con su usuario para ejecutar esta operación en el sistema.');
                return false;
            }
            if (Array.isArray(allowedRoles) && allowedRoles.length > 0 && !this.hasRole(...allowedRoles)) {
                const user = this.getUser();
                GamaUI.toast(
                    `Acceso restringido: su rol (${user?.rol || 'Sin rol'}) no tiene permisos para esta acción.`,
                    'warning'
                );
                return false;
            }
            return true;
        },

        openLoginModal(noticeMessage = '') {
            const modalEl = document.getElementById('gamaLoginModal');
            if (!modalEl) {
                window.location.href = '/login';
                return;
            }
            const form = modalEl.querySelector('#gamaModalLoginForm');
            GamaValidation.clearErrors(form);
            if (noticeMessage) {
                GamaValidation.showAlert(form, noticeMessage);
            }
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        },

        renderHeaderState() {
            const user = this.getUser();
            const isAuth = this.isAuthenticated();

            const userBlock = document.getElementById('gamaHeaderUserBlock');
            const guestBlock = document.getElementById('gamaHeaderGuestBlock');
            const avatarEl = document.getElementById('gamaHeaderAvatar');
            const nameEl = document.getElementById('gamaHeaderUserName');
            const roleEl = document.getElementById('gamaHeaderUserRole');

            if (userBlock && guestBlock) {
                if (isAuth && user) {
                    userBlock.classList.remove('d-none');
                    userBlock.classList.add('d-flex');
                    guestBlock.classList.add('d-none');

                    const initials = (user.nombre || user.usuario || 'US')
                        .split(' ')
                        .map(p => p[0])
                        .join('')
                        .substring(0, 2)
                        .toUpperCase();
                    if (avatarEl) avatarEl.textContent = initials;
                    if (nameEl) nameEl.textContent = user.nombre || user.usuario;
                    if (roleEl) roleEl.textContent = user.rol || 'Operador';
                } else {
                    userBlock.classList.add('d-none');
                    userBlock.classList.remove('d-flex');
                    guestBlock.classList.remove('d-none');
                }
            }
        },

        applyRoleVisibility() {
            const isAuth = this.isAuthenticated();
            document.querySelectorAll('[data-requires-auth]').forEach(el => {
                el.classList.toggle('d-none', !isAuth);
            });

            document.querySelectorAll('[data-requires-role]').forEach(el => {
                const roles = (el.dataset.requiresRole || '')
                    .split(',')
                    .map(r => r.trim())
                    .filter(Boolean);
                if (!isAuth) {
                    // Mostramos acciones principales para guiar al login, excepto destructivas
                    const isDelete = el.dataset.actionType === 'delete';
                    el.classList.toggle('d-none', isDelete);
                } else {
                    el.classList.toggle('d-none', !this.hasRole(...roles));
                }
            });
        },

        async syncSession() {
            this.renderHeaderState();
            this.applyRoleVisibility();
            if (!this.getToken()) return;

            try {
                const res = await GamaApi.request('/auth/perfil', { silentAuthModal: true });
                if (res && res.datos) {
                    window.localStorage.setItem(STORAGE_USER_KEY, JSON.stringify(res.datos));
                    this.renderHeaderState();
                    this.applyRoleVisibility();
                    this.loadNotificationsBadge();
                }
            } catch (e) {
                // Token expirado o inválido manejado silenciosamente al cargar
                if (e.status === 401) {
                    this.clearSession();
                }
            }
        },

        async loadNotificationsBadge() {
            const badge = document.getElementById('gamaNotifBadge');
            const listEl = document.getElementById('gamaNotifMenuList');
            if (!badge || !this.isAuthenticated()) return;

            try {
                const res = await GamaApi.request('/notificaciones', { silentAuthModal: true });
                const noLeidas = res?.datos?.no_leidas || 0;
                const lista = res?.datos?.lista || [];

                badge.textContent = noLeidas;
                badge.classList.toggle('d-none', noLeidas === 0);

                if (listEl) {
                    if (lista.length === 0) {
                        listEl.innerHTML = '<div class="p-3 text-center text-muted small">Sin notificaciones recientes.</div>';
                    } else {
                        listEl.innerHTML = lista.slice(0, 5).map(n => `
                            <div class="p-2 border-bottom ${n.leida ? 'opacity-50' : ''}" style="border-color: var(--gama-border-hairline) !important;">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-bold" style="font-size: 12px;">${GamaUI.escapeHtml(n.titulo)}</div>
                                        <div class="text-muted" style="font-size: 11px;">${GamaUI.escapeHtml(n.mensaje)}</div>
                                    </div>
                                    ${!n.leida ? `<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" onclick="GamaAuth.markNotificationRead(${n.id_notificacion}, this)" title="Marcar leída"><i class="bi bi-check2"></i></button>` : ''}
                                </div>
                            </div>
                        `).join('');
                    }
                }
            } catch (e) {
                // Ignorar errores de red al cargar campana
            }
        },

        async markNotificationRead(id, btn = null) {
            try {
                if (btn) GamaUI.setLoading(btn, true, '');
                await GamaApi.request(`/notificaciones/${id}/leer`, { method: 'PATCH' });
                await this.loadNotificationsBadge();
                document.dispatchEvent(new CustomEvent('gama:notifications-updated'));
            } catch (err) {
                GamaUI.toast(err.message || 'No se pudo marcar la notificación.', 'danger');
            }
        },

        async logout() {
            const btn = document.getElementById('gamaLogoutBtn');
            try {
                if (btn) GamaUI.setLoading(btn, true, 'Saliendo...');
                if (this.getToken()) {
                    await GamaApi.request('/auth/logout', { method: 'POST', silentAuthModal: true });
                }
            } catch (e) {
                // Limpiar sesión local aunque el token ya hubiese expirado
            } finally {
                if (btn) GamaUI.setLoading(btn, false);
                this.clearSession();
                GamaUI.toast('Sesión cerrada correctamente.', 'info');
                document.dispatchEvent(new CustomEvent('gama:auth-changed', { detail: { authenticated: false } }));
            }
        }
    };

    const GamaApi = {
        async request(endpoint, options = {}) {
            const {
                method = 'GET',
                body = null,
                button = null,
                form = null,
                silentAuthModal = false
            } = options;

            const url = endpoint.startsWith('http')
                ? endpoint
                : `${API_BASE}${endpoint.startsWith('/') ? endpoint : '/' + endpoint}`;

            const headers = {
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            };

            const token = GamaAuth.getToken();
            if (token) {
                headers['Authorization'] = `Bearer ${token}`;
            }

            if (button) GamaUI.setLoading(button, true);

            try {
                const fetchOpts = { method, headers };
                if (body !== null && method !== 'GET' && method !== 'HEAD') {
                    fetchOpts.body = typeof body === 'string' ? body : JSON.stringify(body);
                }

                const response = await window.fetch(url, fetchOpts);
                let payload = null;
                const contentType = response.headers.get('content-type') || '';
                if (contentType.includes('application/json')) {
                    payload = await response.json();
                } else {
                    const text = await response.text();
                    payload = { exito: false, mensaje: text || 'Respuesta inesperada del servidor.' };
                }

                if (!response.ok || (payload && payload.exito === false)) {
                    const err = new Error(payload?.mensaje || `Error HTTP ${response.status}`);
                    err.status = response.status;
                    err.payload = payload;

                    if (response.status === 401 && !silentAuthModal && endpoint !== '/auth/login') {
                        GamaAuth.clearSession();
                        GamaAuth.openLoginModal('Su sesión expiró o requiere autenticación para continuar.');
                    } else if (response.status === 422 && form) {
                        GamaValidation.applyServerErrors(form, payload?.errores, payload?.mensaje);
                    }
                    throw err;
                }

                return payload;
            } catch (error) {
                if (!error.status) {
                    const netErr = new Error('No fue posible conectar con el servidor de la API.');
                    netErr.status = 0;
                    throw netErr;
                }
                throw error;
            } finally {
                if (button) GamaUI.setLoading(button, false);
            }
        }
    };

    // Inicialización global del modal de login, toggle de contraseñas y estado de sesión
    document.addEventListener('DOMContentLoaded', () => {
        GamaAuth.syncSession();

        document.addEventListener('click', (e) => {
            const toggleBtn = e.target.closest('[data-toggle-password]');
            if (!toggleBtn) return;
            const group = toggleBtn.closest('.input-group');
            const input = group ? group.querySelector('input') : null;
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            const icon = toggleBtn.querySelector('i');
            if (icon) {
                icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
            toggleBtn.setAttribute('aria-label', isHidden ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });

        const modalForm = document.getElementById('gamaModalLoginForm');
        if (modalForm) {
            modalForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!GamaValidation.validateForm(modalForm)) return;

                const submitBtn = modalForm.querySelector('button[type="submit"]');
                const identificador = modalForm.querySelector('[name="identificador"]').value.trim();
                const password = modalForm.querySelector('[name="password"]').value;

                try {
                    const res = await GamaApi.request('/auth/login', {
                        method: 'POST',
                        body: { identificador, password, dispositivo: 'Web App GAMA' },
                        button: submitBtn,
                        form: modalForm
                    });

                    GamaAuth.setSession(res.datos.token_acceso, res.datos.usuario);
                    const modalEl = document.getElementById('gamaLoginModal');
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    modalForm.reset();
                    GamaUI.toast(`Bienvenido(a), ${res.datos.usuario.nombre} (${res.datos.usuario.rol}).`, 'success');
                    GamaAuth.loadNotificationsBadge();
                    document.dispatchEvent(new CustomEvent('gama:auth-changed', { detail: { authenticated: true, user: res.datos.usuario } }));
                } catch (err) {
                    if (err.status !== 422) {
                        GamaValidation.showAlert(modalForm, err.message);
                    }
                }
            });

            modalForm.querySelectorAll('[data-demo-user]').forEach(btn => {
                btn.addEventListener('click', () => {
                    modalForm.querySelector('[name="identificador"]').value = btn.dataset.demoUser;
                    modalForm.querySelector('[name="password"]').value = btn.dataset.demoPass;
                    GamaValidation.clearErrors(modalForm);
                });
            });
        }
    });

    window.GamaUI = GamaUI;
    window.GamaValidation = GamaValidation;
    window.GamaAuth = GamaAuth;
    window.GamaApi = GamaApi;
})(window);
