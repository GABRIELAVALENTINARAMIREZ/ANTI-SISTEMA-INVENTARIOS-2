<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistema de Inventarios') - GAMA FastStock</title>
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- GAMA Design System & Template Stylesheet -->
    <link rel="stylesheet" href="/css/gama-template.css">
    @yield('styles')
</head>
<body>
<div class="container-fluid p-0">
    <div class="row g-0">
        <!-- Sidebar Navigation -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse" id="sidebarMenu">
            <div class="position-sticky pt-2">
                <div class="brand-masthead mb-3">
                    <div class="d-flex align-items-center">
                        <span class="badge bg-danger p-2 me-2 fs-6" style="border-radius: var(--radius-stamps) !important;"><i class="bi bi-box-seam-fill"></i></span>
                        <div>
                            <div class="brand-wordmark">GAMA FASTSTOCK</div>
                            <div class="brand-tagline">Control de Inventarios</div>
                        </div>
                    </div>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2"></i> Inicio / Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('inventario.*') ? 'active' : '' }}" href="{{ route('inventario.index') }}">
                            <i class="bi bi-boxes"></i> Inventario
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('categorias.*') ? 'active' : '' }}" href="{{ route('categorias.index') }}">
                            <i class="bi bi-tags"></i> Categorías
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('proveedores.*') ? 'active' : '' }}" href="{{ route('proveedores.index') }}">
                            <i class="bi bi-truck"></i> Proveedores
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('movimientos.*') ? 'active' : '' }}" href="{{ route('movimientos.index') }}">
                            <i class="bi bi-arrow-left-right"></i> Movimientos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('recetas.*') ? 'active' : '' }}" href="{{ route('recetas.index') }}">
                            <i class="bi bi-journal-text"></i> Recetas y Menú
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('lotes.*') ? 'active' : '' }}" href="{{ route('lotes.index') }}">
                            <i class="bi bi-calendar-check"></i> Lotes y Vencimientos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('reportes.*') ? 'active' : '' }}" href="{{ route('reportes.index') }}">
                            <i class="bi bi-bar-chart-line"></i> Reportes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('usuarios.*') ? 'active' : '' }}" href="{{ route('usuarios.index') }}">
                            <i class="bi bi-people"></i> Usuarios
                        </a>
                    </li>
                </ul>

                <hr class="mx-3" style="border-color: rgba(255,255,255,0.12);">
                <div class="px-3 text-white-50 small pb-3">
                    <div style="font-size: 11px;"><i class="bi bi-database me-1 text-success"></i> MySQL: <code>127.0.0.1:3306</code></div>
                    <div style="font-size: 11px;"><i class="bi bi-hdd-network me-1 text-info"></i> API REST v1 Activa</div>
                    <div class="mt-2 d-flex gap-1 flex-wrap">
                        <span class="badge bg-secondary" style="font-size: 10px !important;">Rama: dev</span>
                        <a href="{{ route('login') }}" class="badge bg-danger text-decoration-none" style="font-size: 10px !important;">Acceso API</a>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Main Content Area -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <!-- Top Navbar (Masthead / Header) -->
            <header class="top-navbar mb-4 mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-outline-secondary d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-label="Abrir menú de navegación">
                        <i class="bi bi-list"></i>
                    </button>
                    <h1 class="page-headline">@yield('page_header', 'Panel Principal')</h1>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 d-none d-lg-inline-block">
                        <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> XAMPP MySQL Listo
                    </span>

                    <!-- Campana de Notificaciones (visible al autenticarse) -->
                    <div class="dropdown d-none" data-requires-auth>
                        <button class="btn btn-outline-secondary btn-sm position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Alertas del inventario">
                            <i class="bi bi-bell"></i>
                            <span id="gamaNotifBadge" class="position-absolute top-0 start-100 translate-middle badge bg-danger d-none" style="font-size: 9px !important; padding: 2px 5px !important;">0</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end p-0" style="width: 320px; border-radius: 0; border-color: var(--gama-border-strong);">
                            <div class="p-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                                <span class="fw-bold" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em;">Alertas Activas</span>
                                <a href="{{ route('reportes.index') }}" class="text-decoration-none" style="font-size: 11px;">Ver reportes</a>
                            </div>
                            <div id="gamaNotifMenuList" style="max-height: 280px; overflow-y: auto;">
                                <div class="p-3 text-center text-muted small">Cargando alertas...</div>
                            </div>
                        </div>
                    </div>

                    <!-- Usuario Autenticado -->
                    <div id="gamaHeaderUserBlock" class="d-none align-items-center gap-2">
                        <div id="gamaHeaderAvatar" class="user-avatar-stamp">--</div>
                        <div class="d-none d-sm-block text-start">
                            <div id="gamaHeaderUserName" class="fw-bold" style="font-size: 13px;">Usuario</div>
                            <div id="gamaHeaderUserRole" class="text-muted" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em;">Rol</div>
                        </div>
                        <button id="gamaLogoutBtn" type="button" class="btn btn-outline-danger btn-sm ms-1" onclick="GamaAuth.logout()" title="Cerrar sesión">
                            <i class="bi bi-box-arrow-right"></i> <span class="d-none d-md-inline">Salir</span>
                        </button>
                    </div>

                    <!-- Invitado (Sin sesión API iniciada) -->
                    <div id="gamaHeaderGuestBlock" class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-primary btn-sm" onclick="GamaAuth.openLoginModal()">
                            <i class="bi bi-shield-lock me-1"></i> Iniciar Sesión
                        </button>
                    </div>
                </div>
            </header>

            <!-- Alerts & Notifications -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0" role="alert" style="border-radius: var(--radius-cards); border-left: 4px solid var(--gama-success) !important;">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Page Body -->
            @yield('content')

            <!-- Footer -->
            <footer class="py-4 mt-5 text-center text-muted small border-top" style="border-color: var(--gama-border-hairline) !important; font-size: 12px;">
                Sistema de Inventarios GAMA &copy; 2026 &bull; Desarrollado en <strong>Laravel + MySQL + Bootstrap</strong> &bull; API REST v1
            </footer>
        </main>
    </div>
</div>

<!-- Toast Container -->
<div id="gamaToastContainer" class="gama-toast-container"></div>

<!-- Modal Compartido de Autenticación API -->
<div class="modal fade" id="gamaLoginModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="gamaModalLoginForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-shield-lock me-2 text-danger"></i>Iniciar Sesión Segura</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>

                    <div class="mb-3">
                        <label class="form-label">Usuario o Correo Electrónico *</label>
                        <input type="text" name="identificador" class="form-control" required placeholder="Ej: cmendoza o camila.mendoza@gama.com.co">
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0">Contraseña *</label>
                            <a href="{{ route('login', ['tab' => 'recover']) }}" class="text-decoration-none fw-semibold" style="font-size: 11px; color: var(--gama-dark);">
                                ¿Olvidaste tu contraseña?
                            </a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input type="password" name="password" class="form-control" required minlength="4" placeholder="••••••••">
                            <button type="button" class="btn btn-outline-secondary" data-toggle-password aria-label="Mostrar contraseña" style="border-color: var(--gama-border-subtle); border-left: none;">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3" style="font-size: 12px;">
                        <span class="text-muted">¿Aún no tienes cuenta operativa?</span>
                        <a href="{{ route('login', ['tab' => 'register']) }}" class="fw-bold text-decoration-none" style="color: var(--gama-primary);">
                            <i class="bi bi-person-plus me-1"></i>Crear cuenta nueva
                        </a>
                    </div>

                    <div class="border-top pt-3 mt-3" style="border-color: var(--gama-border-hairline) !important;">
                        <div class="text-muted mb-2" style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">
                            Acceso rápido de prueba por rol:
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
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Ingresar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Compartido de Confirmación -->
<div class="modal fade" id="gamaConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="gamaConfirmTitle" class="modal-title">Confirmar acción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-3">
                <p id="gamaConfirmMessage" class="mb-0" style="font-size: 13px;"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button id="gamaConfirmBtn" type="button" class="btn btn-danger btn-sm">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- GAMA Frontend API Client -->
<script src="/js/gama-api.js"></script>
@yield('scripts')
</body>
</html>
