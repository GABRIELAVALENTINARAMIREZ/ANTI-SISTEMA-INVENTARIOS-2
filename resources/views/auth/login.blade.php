<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - GAMA FastStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/gama-template.css">
</head>
<body class="d-flex align-items-center min-vh-100 py-4">
<div class="container" style="max-width: 960px;">
    <div class="card overflow-hidden">
        <div class="row g-0">
            <div class="col-md-5 d-none d-md-block position-relative">
                <img src="/images/gama_login_hero_1795030584404.jpg" alt="GAMA FastStock Cocina" class="auth-hero-image">
                <div class="position-absolute bottom-0 start-0 end-0 p-4 text-white" style="background: rgba(17, 20, 23, 0.85);">
                    <div class="brand-wordmark" style="font-family: var(--font-display); font-size: 28px; font-weight: 700; line-height: 1.0;">GAMA FASTSTOCK</div>
                    <div class="mt-1" style="font-size: 11px; letter-spacing: 0.08em; text-transform: uppercase; color: rgba(255,255,255,0.75);">
                        Sistema Integral de Inventarios &bull; Restaurante
                    </div>
                </div>
            </div>
            <div class="col-md-7 p-4 p-lg-5 bg-white">
                <div class="mb-4 pb-3 border-bottom" style="border-color: var(--gama-border-hairline) !important;">
                    <span class="badge bg-danger mb-2">Autenticación API REST v1</span>
                    <h1 class="page-headline" style="font-size: 28px;">Control de Acceso</h1>
                    <p class="text-muted mb-0 mt-1" style="font-size: 13px;">
                        Ingrese sus credenciales para obtener un token Bearer seguro según su rol operativo.
                    </p>
                </div>

                <form id="gamaPageLoginForm" novalidate>
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>

                    <div class="mb-3">
                        <label class="form-label">Usuario o Correo Electrónico *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="identificador" class="form-control" required placeholder="Ej: cmendoza">
                        </div>
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Contraseña *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input type="password" name="password" class="form-control" required minlength="4" placeholder="••••••••">
                        </div>
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="d-grid gap-2 mb-4">
                        <button type="submit" class="btn btn-primary py-2">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Iniciar Sesión y Entrar al Panel
                        </button>
                        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary py-2">
                            <i class="bi bi-arrow-left me-1"></i> Volver al Panel en Modo Lectura
                        </a>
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
        </div>
    </div>
</div>

<div id="gamaToastContainer" class="gama-toast-container"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/gama-api.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('gamaPageLoginForm');
    form.querySelectorAll('[data-demo-user]').forEach(btn => {
        btn.addEventListener('click', () => {
            form.querySelector('[name="identificador"]').value = btn.dataset.demoUser;
            form.querySelector('[name="password"]').value = btn.dataset.demoPass;
            GamaValidation.clearErrors(form);
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!GamaValidation.validateForm(form)) return;

        const btn = form.querySelector('button[type="submit"]');
        try {
            const res = await GamaApi.request('/auth/login', {
                method: 'POST',
                body: {
                    identificador: form.querySelector('[name="identificador"]').value.trim(),
                    password: form.querySelector('[name="password"]').value,
                    dispositivo: 'Login Web GAMA'
                },
                button: btn,
                form
            });

            GamaAuth.setSession(res.datos.token_acceso, res.datos.usuario);
            GamaUI.toast('Acceso autorizado. Redirigiendo al dashboard...', 'success');
            setTimeout(() => { window.location.href = '{{ route('dashboard') }}'; }, 500);
        } catch (err) {
            if (err.status !== 422) {
                GamaValidation.showAlert(form, err.message);
            }
        }
    });
});
</script>
</body>
</html>
