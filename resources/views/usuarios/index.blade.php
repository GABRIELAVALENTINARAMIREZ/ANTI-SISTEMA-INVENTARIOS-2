@extends('layouts.app')

@section('title', 'Usuarios')
@section('page_header', 'Usuarios del Sistema y Permisos')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="text-muted" style="font-size: 12px;">
        Administración de cuentas, roles RBAC y estado de acceso (exclusivo Administrador)
    </div>
    <button type="button" class="btn btn-primary" data-requires-role="Administrador" onclick="UsuariosPage.openCreateModal()">
        <i class="bi bi-person-plus me-1"></i> Nuevo Usuario
    </button>
</div>

<div id="usuariosRbacNotice" class="alert alert-info py-2 small d-none" role="alert" style="border-radius: var(--radius-inputs);">
    <i class="bi bi-shield-lock me-1"></i> Vista de solo lectura: únicamente los usuarios con rol <strong>Administrador</strong> pueden crear, editar o eliminar cuentas.
</div>

<div id="usuariosGrid" class="row g-3">
    @forelse($usuarios as $u)
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center mb-3">
                    <div class="specimen-stamp-box bg-danger text-white text-center fw-bold me-3" style="width: 44px; height: 44px; font-size: 15px; font-family: var(--font-display);">
                        {{ strtoupper(substr($u->nombre, 0, 2)) }}
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0" style="font-family: var(--font-display); font-size: 18px; text-transform: uppercase;">{{ $u->nombre }}</h6>
                        <small class="text-muted" style="font-size: 11px;">@<span>{{ $u->usuario }}</span></small>
                    </div>
                </div>
                <div class="small mb-1" style="font-size: 12px;"><i class="bi bi-envelope me-2 text-danger"></i>{{ $u->correo }}</div>
                <div class="small mb-1" style="font-size: 12px;"><i class="bi bi-shield-check me-2 text-danger"></i><strong>{{ $u->rol?->nombre }}</strong></div>
                <div class="small mb-3 text-muted" style="font-size: 11px;"><i class="bi bi-clock-history me-2"></i>Último acceso: {{ $u->ultimo_acceso ? $u->ultimo_acceso->format('d/m/Y H:i') : 'Nunca' }}</div>
                <div>
                    <span class="badge {{ $u->estado == 'Activo' ? 'bg-success' : 'bg-secondary' }}">{{ $u->estado }}</span>
                </div>
            </div>
            <div class="card-footer py-2 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" data-requires-role="Administrador" onclick="UsuariosPage.openEditModal({{ $u->id_usuario }})">
                    <i class="bi bi-pencil me-1"></i> Editar
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="UsuariosPage.confirmDelete({{ $u->id_usuario }}, '{{ addslashes($u->nombre) }}')">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12 text-center py-5 text-muted">
        No hay usuarios registrados.
    </div>
    @endforelse
</div>

<!-- Modal Crear / Editar Usuario -->
<div class="modal fade" id="usuarioModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="usuarioForm" novalidate>
                <div class="modal-header">
                    <h5 id="usuarioModalTitle" class="modal-title">Nuevo Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>
                    <input type="hidden" id="usrId">

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Nombre Completo *</label>
                            <input type="text" name="nombre" id="usrNombre" class="form-control" required maxlength="120" placeholder="Ej: Laura Gómez">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Usuario *</label>
                            <input type="text" name="usuario" id="usrUsuario" class="form-control" required maxlength="60" pattern="[A-Za-z0-9_-]+" data-pattern-msg="Solo letras, números, guion y guion bajo." placeholder="lgomez">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Correo Electrónico *</label>
                            <input type="email" name="correo" id="usrCorreo" class="form-control" required maxlength="120" placeholder="laura@gama.com.co">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Rol del Sistema *</label>
                            <select name="id_rol" id="usrRol" class="form-select" required>
                                <option value="">Seleccione rol...</option>
                                @foreach($roles as $rol)
                                    <option value="{{ $rol->id_rol }}">{{ $rol->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estado *</label>
                            <select name="estado" id="usrEstado" class="form-select" required>
                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Contraseña <span id="usrPassHint" class="text-muted fw-normal">(mínimo 6 caracteres) *</span></label>
                            <input type="password" name="password" id="usrPassword" class="form-control" minlength="6" maxlength="100" placeholder="••••••••">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnGuardarUsuario" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Guardar Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const UsuariosPage = {
    async loadUsuarios() {
        if (!GamaAuth.hasRole('Administrador')) return;
        try {
            const res = await GamaApi.request('/usuarios');
            const lista = res.datos || [];
            const grid = document.getElementById('usuariosGrid');
            if (!lista.length) {
                grid.innerHTML = '<div class="col-12 text-center py-5 text-muted">No hay usuarios registrados.</div>';
                return;
            }
            grid.innerHTML = lista.map(u => {
                const initials = (u.nombre || 'US').substring(0, 2).toUpperCase();
                return `
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="specimen-stamp-box bg-danger text-white text-center fw-bold me-3" style="width: 44px; height: 44px; font-size: 15px; font-family: var(--font-display);">${GamaUI.escapeHtml(initials)}</div>
                                    <div>
                                        <h6 class="fw-bold mb-0" style="font-family: var(--font-display); font-size: 18px; text-transform: uppercase;">${GamaUI.escapeHtml(u.nombre)}</h6>
                                        <small class="text-muted" style="font-size: 11px;">@${GamaUI.escapeHtml(u.usuario)}</small>
                                    </div>
                                </div>
                                <div class="small mb-1" style="font-size: 12px;"><i class="bi bi-envelope me-2 text-danger"></i>${GamaUI.escapeHtml(u.correo)}</div>
                                <div class="small mb-1" style="font-size: 12px;"><i class="bi bi-shield-check me-2 text-danger"></i><strong>${GamaUI.escapeHtml(u.rol?.nombre || '')}</strong></div>
                                <div class="small mb-3 text-muted" style="font-size: 11px;"><i class="bi bi-clock-history me-2"></i>Último acceso: ${u.ultimo_acceso ? GamaUI.formatDate(u.ultimo_acceso, true) : 'Nunca'}</div>
                                <div><span class="badge ${u.estado === 'Activo' ? 'bg-success' : 'bg-secondary'}">${GamaUI.escapeHtml(u.estado)}</span></div>
                            </div>
                            <div class="card-footer py-2 d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-requires-role="Administrador" onclick="UsuariosPage.openEditModal(${u.id_usuario})"><i class="bi bi-pencil me-1"></i> Editar</button>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="UsuariosPage.confirmDelete(${u.id_usuario}, '${GamaUI.escapeHtml(u.nombre).replace(/'/g, "\\'")}')"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
            GamaAuth.applyRoleVisibility();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    openCreateModal() {
        if (!GamaAuth.requireAuth(['Administrador'])) return;
        const form = document.getElementById('usuarioForm');
        form.reset();
        document.getElementById('usrId').value = '';
        document.getElementById('usrPassword').required = true;
        document.getElementById('usrPassHint').textContent = '(mínimo 6 caracteres) *';
        document.getElementById('usuarioModalTitle').textContent = 'Nuevo Usuario';
        GamaValidation.clearErrors(form);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('usuarioModal')).show();
    },

    async openEditModal(id) {
        if (!GamaAuth.requireAuth(['Administrador'])) return;
        const form = document.getElementById('usuarioForm');
        GamaValidation.clearErrors(form);
        try {
            const res = await GamaApi.request(`/usuarios/${id}`);
            const u = res.datos;
            document.getElementById('usrId').value = u.id_usuario;
            document.getElementById('usrNombre').value = u.nombre || '';
            document.getElementById('usrUsuario').value = u.usuario || '';
            document.getElementById('usrCorreo').value = u.correo || '';
            document.getElementById('usrRol').value = u.id_rol || '';
            document.getElementById('usrEstado').value = u.estado || 'Activo';
            document.getElementById('usrPassword').value = '';
            document.getElementById('usrPassword').required = false;
            document.getElementById('usrPassHint').textContent = '(dejar vacío para conservar actual)';
            document.getElementById('usuarioModalTitle').textContent = `Editar: ${u.nombre}`;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('usuarioModal')).show();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    confirmDelete(id, nombre) {
        if (!GamaAuth.requireAuth(['Administrador'])) return;
        GamaUI.confirmAction({
            title: 'Eliminar Usuario',
            message: `¿Está seguro de eliminar a "${nombre}"? Si tiene historial de movimientos o auditoría deberá marcarlo como Inactivo.`,
            confirmText: 'Eliminar Usuario',
            onConfirm: async () => {
                try {
                    const res = await GamaApi.request(`/usuarios/${id}`, { method: 'DELETE' });
                    GamaUI.toast(res.mensaje, 'success');
                    await this.loadUsuarios();
                } catch (err) {
                    GamaUI.toast(err.message, 'danger');
                }
            }
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const syncNotice = () => {
        const notice = document.getElementById('usuariosRbacNotice');
        if (!notice) return;
        const showNotice = GamaAuth.isAuthenticated() && !GamaAuth.hasRole('Administrador');
        notice.classList.toggle('d-none', !showNotice);
    };
    syncNotice();
    document.addEventListener('gama:auth-changed', syncNotice);

    const form = document.getElementById('usuarioForm');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!GamaValidation.validateForm(form)) return;
        const id = document.getElementById('usrId').value;
        const payload = {
            nombre: document.getElementById('usrNombre').value.trim(),
            usuario: document.getElementById('usrUsuario').value.trim(),
            correo: document.getElementById('usrCorreo').value.trim(),
            id_rol: Number(document.getElementById('usrRol').value),
            estado: document.getElementById('usrEstado').value
        };
        const pass = document.getElementById('usrPassword').value;
        if (pass) payload.password = pass;

        try {
            const res = await GamaApi.request(id ? `/usuarios/${id}` : '/usuarios', {
                method: id ? 'PUT' : 'POST',
                body: payload,
                button: document.getElementById('btnGuardarUsuario'),
                form
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('usuarioModal')).hide();
            GamaUI.toast(res.mensaje, 'success');
            await UsuariosPage.loadUsuarios();
        } catch (err) {
            if (err.status !== 422) GamaUI.toast(err.message, 'danger');
        }
    });
});
document.addEventListener('gama:auth-changed', (e) => {
    if (e.detail?.authenticated && GamaAuth.hasRole('Administrador')) {
        UsuariosPage.loadUsuarios();
    }
});
</script>
@endsection
