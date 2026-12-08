<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Corporativo - GAMA FastStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/gama-template.css">
</head>
<body class="d-flex align-items-center min-vh-100 py-4">
<div class="container" style="max-width: 1020px;">
    <div class="card overflow-hidden">
        <div class="row g-0">
            <!-- Columna Visual -->
            <div class="col-md-5 d-none d-md-block position-relative">
                <img src="/images/gama_login_hero_1795030584404.jpg" alt="GAMA FastStock Cocina" class="auth-hero-image">
                <div class="position-absolute bottom-0 start-0 end-0 p-4 text-white" style="background: rgba(17, 20, 23, 0.88);">
                    <div class="brand-wordmark" style="font-family: var(--font-display); font-size: 28px; font-weight: 700; line-height: 1.0;">GAMA FASTSTOCK</div>
                    <div class="mt-1" style="font-size: 11px; letter-spacing: 0.08em; text-transform: uppercase; color: rgba(255,255,255,0.75);">
                        Acceso Corporativo Protegido &bull; API REST v1
                    </div>
                    <div class="mt-3 pt-3 border-top" style="border-color: rgba(255,255,255,0.15) !important; font-size: 12px; color: rgba(255,255,255,0.85);">
                        <div class="fw-bold mb-1"><i class="bi bi-shield-check me-1 text-warning"></i> Política de Contraseña Segura</div>
                        Mínimo 8 caracteres, mayúsculas, minúsculas, números y símbolos especiales validados con Bcrypt y tokens SHA-256.
                    </div>
                </div>
            </div>

            <!-- Columna de Formularios -->
            <div class="col-md-7 p-4 p-lg-5 bg-white">
                <!-- Selector de Pestañas -->
                <div class="auth-tabs-bar mb-4" role="tablist">
                    <button type="button" class="auth-tab-btn active" data-auth-tab="login">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Iniciar Sesión
                    </button>
                    <button type="button" class="auth-tab-btn" data-auth-tab="register">
                        <i class="bi bi-person-plus me-1"></i> Registrarse
                    </button>
                    <button type="button" class="auth-tab-btn" data-auth-tab="recover">
                        <i class="bi bi-key me-1"></i> Recuperar
                    </button>
                </div>

                <!-- ==================== 1. INICIAR SESIÓN ==================== -->
                <div id="panelLogin" class="auth-panel">
                    <div class="mb-3 pb-2 border-bottom" style="border-color: var(--gama-border-hairline) !important;">
                        <span class="badge bg-danger mb-2">Ingreso Autorizado</span>
                        <h1 class="page-headline" style="font-size: 26px;">Control de Acceso</h1>
                        <p class="text-muted mb-0 mt-1" style="font-size: 13px;">
                            Ingrese su usuario o correo electrónico corporativo para acceder al sistema.
                        </p>
                    </div>

                    <form id="gamaPageLoginForm" novalidate>
                        <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>

                        <div class="mb-3">
                            <label class="form-label">Usuario o Correo Electrónico *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" name="identificador" id="loginIdentificador" class="form-control" required placeholder="Ej: cmendoza o correo@gama.com.co">
                            </div>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">Contraseña *</label>
                                <button type="button" class="btn btn-link p-0 text-decoration-none fw-semibold" style="font-size: 11px; color: var(--gama-dark);" onclick="AuthPage.switchTab('recover')">
                                    ¿Olvidaste tu contraseña?
                                </button>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="loginPassword" class="form-control" required minlength="4" placeholder="••••••••">
                                <button type="button" class="btn btn-outline-secondary" data-toggle-password aria-label="Mostrar contraseña" style="border-color: var(--gama-border-subtle); border-left: none;">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="d-grid gap-2 mb-3">
                            <button type="submit" class="btn btn-primary py-2">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Ingresar a GAMA FastStock
                            </button>
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary py-2">
                                <i class="bi bi-arrow-left me-1"></i> Volver al Panel en Modo Lectura
                            </a>
                        </div>

                        <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-3" style="border-color: var(--gama-border-hairline) !important; font-size: 12px;">
                            <span class="text-muted">¿Aún no tienes una cuenta operativa?</span>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="AuthPage.switchTab('register')">
                                <i class="bi bi-person-plus me-1"></i> Crear cuenta nueva
                            </button>
                        </div>

                        <div class="border-top pt-3" style="border-color: var(--gama-border-hairline) !important;">
                            <div class="text-muted mb-2" style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">
                                Credenciales de Prueba (1 clic para autocompletar):
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-outline-danger" data-demo-user="cmendoza" data-demo-pass="Admin123*">
                                    Administrador (cmendoza)
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-demo-user="jvargas" data-demo-pass="Inventario123*">
                                    Encargado (jvargas)
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-demo-user="mrojas" data-demo-pass="Empleado123*">
                                    Empleado (mrojas)
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- ==================== 2. REGISTRARSE ==================== -->
                <div id="panelRegister" class="auth-panel d-none">
                    <div class="mb-3 pb-2 border-bottom" style="border-color: var(--gama-border-hairline) !important;">
                        <span class="badge bg-primary mb-2">Alta de Cuenta Operativa</span>
                        <h2 class="page-headline" style="font-size: 26px;">Crear Cuenta</h2>
                        <p class="text-muted mb-0 mt-1" style="font-size: 13px;">
                            Se asignará el rol inicial <strong>Empleado</strong> bajo el principio de mínimo privilegio.
                        </p>
                    </div>

                    <form id="gamaRegisterForm" novalidate>
                        <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nombre Completo *</label>
                                <input type="text" name="nombre" id="regNombre" class="form-control" required minlength="3" maxlength="120" placeholder="Ej: Gabriela Ramírez">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nombre de Usuario *</label>
                                <input type="text" name="usuario" id="regUsuario" class="form-control" required minlength="3" maxlength="60" pattern="[A-Za-z0-9._-]+" data-pattern-msg="Solo letras, números, punto (.), guion (-) o guion bajo (_)." placeholder="Ej: Gabi_rmz03">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Correo Electrónico *</label>
                                <input type="email" name="correo" id="regCorreo" class="form-control" required maxlength="120" placeholder="usuario@gama.com.co">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contraseña *</label>
                                <div class="input-group">
                                    <input type="password" name="password" id="regPassword" class="form-control" required minlength="8" maxlength="100" placeholder="••••••••" oninput="AuthPage.checkPasswordStrength('reg', this.value)">
                                    <button type="button" class="btn btn-outline-secondary" data-toggle-password aria-label="Mostrar contraseña" style="border-color: var(--gama-border-subtle); border-left: none;">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirmar Contraseña *</label>
                                <div class="input-group">
                                    <input type="password" name="password_confirmation" id="regPasswordConfirm" class="form-control" required minlength="8" maxlength="100" placeholder="••••••••">
                                    <button type="button" class="btn btn-outline-secondary" data-toggle-password aria-label="Mostrar confirmación" style="border-color: var(--gama-border-subtle); border-left: none;">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-2 mb-3 p-2 border bg-light" style="border-color: var(--gama-border-hairline) !important;">
                            <span class="pwd-rule" data-rule="reg-len"><i class="bi bi-circle"></i> 8+ caracteres</span>
                            <span class="pwd-rule" data-rule="reg-upper"><i class="bi bi-circle"></i> Mayúscula</span>
                            <span class="pwd-rule" data-rule="reg-lower"><i class="bi bi-circle"></i> Minúscula</span>
                            <span class="pwd-rule" data-rule="reg-num"><i class="bi bi-circle"></i> Número</span>
                            <span class="pwd-rule" data-rule="reg-sym"><i class="bi bi-circle"></i> Símbolo (.,*,#,!)</span>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" id="btnRegisterSubmit" class="btn btn-primary py-2">
                                <i class="bi bi-person-check me-1"></i> Registrar Cuenta e Ingresar
                            </button>
                            <button type="button" class="btn btn-outline-secondary py-2" onclick="AuthPage.switchTab('login')">
                                Ya tengo cuenta &bull; Volver a Iniciar Sesión
                            </button>
                        </div>
                    </form>
                </div>

                <!-- ==================== 3. RECUPERAR CONTRASEÑA ==================== -->
                <div id="panelRecover" class="auth-panel d-none">
                    <div class="mb-3 pb-2 border-bottom" style="border-color: var(--gama-border-hairline) !important;">
                        <span class="badge bg-warning text-dark mb-2">Restablecimiento Seguro</span>
                        <h2 class="page-headline" style="font-size: 26px;">Recuperar Contraseña</h2>
                        <p class="text-muted mb-0 mt-1" style="font-size: 13px;">
                            Solicita un código de verificación temporal (SHA-256) para asignar una nueva contraseña.
                        </p>
                    </div>

                    <!-- Paso 1: Solicitar Código -->
                    <form id="gamaForgotForm" novalidate class="mb-3">
                        <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>

                        <div class="mb-3">
                            <label class="form-label">Usuario o Correo Electrónico Registrado *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="text" name="identificador" id="recIdentificador" class="form-control" required placeholder="Ej: cmendoza o correo@gama.com.co">
                            </div>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" id="btnForgotSubmit" class="btn btn-outline-primary py-2">
                                <i class="bi bi-send me-1"></i> Generar Código de Recuperación
                            </button>
                        </div>
                    </form>

                    <!-- Aviso con código en entorno local -->
                    <div id="recoverCodeNotice" class="alert alert-info d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>

                    <!-- Paso 2: Confirmar código y nueva clave -->
                    <form id="gamaResetForm" novalidate class="d-none border-top pt-3" style="border-color: var(--gama-border-hairline) !important;">
                        <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>

                        <div class="mb-3">
                            <label class="form-label">Código de Verificación *</label>
                            <input type="text" name="codigo" id="recCodigo" class="form-control text-uppercase" required maxlength="32" placeholder="Ej: A1B2C3D4">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nueva Contraseña *</label>
                                <div class="input-group">
                                    <input type="password" name="password" id="recPassword" class="form-control" required minlength="8" maxlength="100" placeholder="••••••••" oninput="AuthPage.checkPasswordStrength('rec', this.value)">
                                    <button type="button" class="btn btn-outline-secondary" data-toggle-password aria-label="Mostrar contraseña" style="border-color: var(--gama-border-subtle); border-left: none;">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirmar Nueva Contraseña *</label>
                                <div class="input-group">
                                    <input type="password" name="password_confirmation" id="recPasswordConfirm" class="form-control" required minlength="8" maxlength="100" placeholder="••••••••">
                                    <button type="button" class="btn btn-outline-secondary" data-toggle-password aria-label="Mostrar confirmación" style="border-color: var(--gama-border-subtle); border-left: none;">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-2 mb-3 p-2 border bg-light" style="border-color: var(--gama-border-hairline) !important;">
                            <span class="pwd-rule" data-rule="rec-len"><i class="bi bi-circle"></i> 8+ caracteres</span>
                            <span class="pwd-rule" data-rule="rec-upper"><i class="bi bi-circle"></i> Mayúscula</span>
                            <span class="pwd-rule" data-rule="rec-lower"><i class="bi bi-circle"></i> Minúscula</span>
                            <span class="pwd-rule" data-rule="rec-num"><i class="bi bi-circle"></i> Número</span>
                            <span class="pwd-rule" data-rule="rec-sym"><i class="bi bi-circle"></i> Símbolo</span>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" id="btnResetSubmit" class="btn btn-primary py-2">
                                <i class="bi bi-check2-circle me-1"></i> Restablecer Contraseña
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="gamaToastContainer" class="gama-toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/gama-api.js"></script>
<script>
const PASSWORD_POLICY_REGEX = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/;

const AuthPage = {
    switchTab(tab) {
        document.querySelectorAll('.auth-tab-btn').forEach(b => {
            b.classList.toggle('active', b.dataset.authTab === tab);
        });
        document.getElementById('panelLogin').classList.toggle('d-none', tab !== 'login');
        document.getElementById('panelRegister').classList.toggle('d-none', tab !== 'register');
        document.getElementById('panelRecover').classList.toggle('d-none', tab !== 'recover');

        if (tab === 'recover') {
            const loginVal = document.getElementById('loginIdentificador')?.value?.trim();
            const recInput = document.getElementById('recIdentificador');
            if (loginVal && recInput && !recInput.value) {
                recInput.value = loginVal;
            }
        }
    },

    checkPasswordStrength(prefix, value) {
        const checks = {
            len: value.length >= 8,
            upper: /[A-Z]/.test(value),
            lower: /[a-z]/.test(value),
            num: /\d/.test(value),
            sym: /[^A-Za-z\d]/.test(value),
        };
        Object.entries(checks).forEach(([key, ok]) => {
            const el = document.querySelector(`[data-rule="${prefix}-${key}"]`);
            if (!el) return;
            el.classList.toggle('valid', ok);
            const icon = el.querySelector('i');
            if (icon) icon.className = ok ? 'bi bi-check-circle-fill' : 'bi bi-circle';
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.auth-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => AuthPage.switchTab(btn.dataset.authTab));
    });

    const params = new URLSearchParams(window.location.search);
    const initialTab = params.get('tab');
    if (['login', 'register', 'recover'].includes(initialTab)) {
        AuthPage.switchTab(initialTab);
    }

    // 1. Login
    const loginForm = document.getElementById('gamaPageLoginForm');
    loginForm.querySelectorAll('[data-demo-user]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('loginIdentificador').value = btn.dataset.demoUser;
            document.getElementById('loginPassword').value = btn.dataset.demoPass;
            GamaValidation.clearErrors(loginForm);
        });
    });

    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!GamaValidation.validateForm(loginForm)) return;

        const btn = loginForm.querySelector('button[type="submit"]');
        try {
            const res = await GamaApi.request('/auth/login', {
                method: 'POST',
                body: {
                    identificador: document.getElementById('loginIdentificador').value.trim(),
                    password: document.getElementById('loginPassword').value,
                    dispositivo: 'Login Web GAMA'
                },
                button: btn,
                form: loginForm
            });

            GamaAuth.setSession(res.datos.token_acceso, res.datos.usuario);
            GamaUI.toast('Acceso autorizado. Redirigiendo al dashboard...', 'success');
            setTimeout(() => { window.location.href = '{{ route('dashboard') }}'; }, 500);
        } catch (err) {
            if (err.status !== 422) {
                GamaValidation.showAlert(loginForm, err.message);
            }
        }
    });

    // 2. Registro
    const regForm = document.getElementById('gamaRegisterForm');
    regForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const pass = document.getElementById('regPassword').value;
        const confirm = document.getElementById('regPasswordConfirm').value;

        const ok = GamaValidation.validateForm(regForm, () => {
            const errs = {};
            if (!PASSWORD_POLICY_REGEX.test(pass)) {
                errs.password = 'Debe incluir mínimo 8 caracteres, mayúscula, minúscula, número y símbolo.';
            }
            if (pass !== confirm) {
                errs.password_confirmation = 'Las contraseñas no coinciden.';
            }
            return Object.keys(errs).length ? errs : null;
        });
        if (!ok) return;

        try {
            const res = await GamaApi.request('/auth/register', {
                method: 'POST',
                body: {
                    nombre: document.getElementById('regNombre').value.trim(),
                    usuario: document.getElementById('regUsuario').value.trim(),
                    correo: document.getElementById('regCorreo').value.trim(),
                    password: pass,
                    password_confirmation: confirm,
                    dispositivo: 'Registro Web GAMA'
                },
                button: document.getElementById('btnRegisterSubmit'),
                form: regForm
            });

            GamaAuth.setSession(res.datos.token_acceso, res.datos.usuario);
            GamaUI.toast(res.mensaje, 'success');
            setTimeout(() => { window.location.href = '{{ route('dashboard') }}'; }, 600);
        } catch (err) {
            if (err.status !== 422) GamaValidation.showAlert(regForm, err.message);
        }
    });

    // 3. Recuperar contraseña - Paso 1 (Generar código)
    const forgotForm = document.getElementById('gamaForgotForm');
    const resetForm = document.getElementById('gamaResetForm');
    const codeNotice = document.getElementById('recoverCodeNotice');

    forgotForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!GamaValidation.validateForm(forgotForm)) return;

        const identificador = document.getElementById('recIdentificador').value.trim();
        try {
            const res = await GamaApi.request('/auth/forgot-password', {
                method: 'POST',
                body: { identificador },
                button: document.getElementById('btnForgotSubmit'),
                form: forgotForm
            });

            resetForm.classList.remove('d-none');
            GamaValidation.clearErrors(resetForm);
            codeNotice.classList.remove('d-none');

            const codigoDemo = res.datos?.codigo_verificacion;
            if (codigoDemo) {
                codeNotice.innerHTML = `<strong>Código generado (entorno local):</strong> <code class="fs-6">${GamaUI.escapeHtml(codigoDemo)}</code> &mdash; Válido por 60 min.`;
                document.getElementById('recCodigo').value = codigoDemo;
            } else {
                codeNotice.textContent = res.mensaje;
            }
            GamaUI.toast('Código de verificación listo.', 'info');
        } catch (err) {
            if (err.status !== 422) GamaValidation.showAlert(forgotForm, err.message);
        }
    });

    // 4. Recuperar contraseña - Paso 2 (Restablecer)
    resetForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const pass = document.getElementById('recPassword').value;
        const confirm = document.getElementById('recPasswordConfirm').value;

        const ok = GamaValidation.validateForm(resetForm, () => {
            const errs = {};
            if (!PASSWORD_POLICY_REGEX.test(pass)) {
                errs.password = 'Debe incluir mínimo 8 caracteres, mayúscula, minúscula, número y símbolo.';
            }
            if (pass !== confirm) {
                errs.password_confirmation = 'Las contraseñas no coinciden.';
            }
            return Object.keys(errs).length ? errs : null;
        });
        if (!ok) return;

        const identificador = document.getElementById('recIdentificador').value.trim();
        try {
            const res = await GamaApi.request('/auth/reset-password', {
                method: 'POST',
                body: {
                    identificador,
                    codigo: document.getElementById('recCodigo').value.trim(),
                    password: pass,
                    password_confirmation: confirm
                },
                button: document.getElementById('btnResetSubmit'),
                form: resetForm
            });

            GamaUI.toast(res.mensaje, 'success');
            resetForm.reset();
            resetForm.classList.add('d-none');
            codeNotice.classList.add('d-none');
            document.getElementById('loginIdentificador').value = res.datos?.usuario || identificador;
            document.getElementById('loginPassword').value = '';
            AuthPage.switchTab('login');
        } catch (err) {
            if (err.status !== 422) GamaValidation.showAlert(resetForm, err.message);
        }
    });
});
</script>
</body>
</html>
