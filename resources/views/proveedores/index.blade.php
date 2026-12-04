@extends('layouts.app')

@section('title', 'Proveedores')
@section('page_header', 'Directorio de Proveedores')

@section('content')
<div class="card mb-4">
    <div class="card-body p-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="provBuscar" class="form-control" placeholder="Buscar proveedor por nombre o NIT...">
                </div>
            </div>
            <div class="col-md-3">
                <select id="provEstadoFilter" class="form-select">
                    <option value="">Todos los estados</option>
                    <option value="Activo">Activo</option>
                    <option value="Inactivo">Inactivo</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2 justify-content-md-end">
                <button type="button" class="btn btn-outline-primary" onclick="ProveedoresPage.loadProveedores(this)">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <button type="button" class="btn btn-primary" data-requires-role="Administrador,Encargado de inventario" onclick="ProveedoresPage.openCreateModal()">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Proveedor
                </button>
            </div>
        </div>
    </div>
</div>

<div id="proveedoresGrid" class="row g-3">
    @forelse($proveedores as $prov)
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="fw-bold mb-0" style="font-family: var(--font-display); font-size: 18px; text-transform: uppercase;">{{ $prov->nombre }}</h6>
                    <span class="badge {{ $prov->estado == 'Activo' ? 'bg-success' : 'bg-secondary' }}">
                        {{ $prov->estado }}
                    </span>
                </div>
                <div class="text-muted small mb-3">NIT: <code style="background-color: var(--gama-bg-canvas); padding: 1px 5px; border-radius: var(--radius-badges); border: 1px solid var(--gama-border-hairline);">{{ $prov->nit }}</code></div>
                
                <div class="small mb-1" style="font-size: 12px;"><i class="bi bi-telephone me-2 text-danger"></i>{{ $prov->telefono ?? 'Sin teléfono' }}</div>
                <div class="small mb-1" style="font-size: 12px;"><i class="bi bi-envelope me-2 text-danger"></i>{{ $prov->correo ?? 'Sin correo' }}</div>
                <div class="small mb-3" style="font-size: 12px;"><i class="bi bi-geo-alt me-2 text-danger"></i>{{ $prov->direccion ?? 'Sin dirección' }}</div>

                <div class="border-top pt-2" style="border-color: var(--gama-border-hairline) !important;">
                    <small class="text-muted d-block mb-1 fw-bold text-uppercase" style="font-size: 10px; letter-spacing: 0.05em;">Suministros frecuentes:</small>
                    @if(is_array($prov->productos_suministrados))
                        @foreach($prov->productos_suministrados as $prod)
                            <span class="badge bg-light text-secondary border me-1 mb-1" style="font-size: 10px !important;">{{ $prod }}</span>
                        @endforeach
                    @else
                        <small class="text-muted" style="font-size: 11px;">Insumos varios de restaurante</small>
                    @endif
                </div>
            </div>
            <div class="card-footer py-2 d-flex justify-content-between align-items-center">
                <div class="btn-group btn-action-group">
                    <button type="button" class="btn btn-outline-primary" data-requires-role="Administrador,Encargado de inventario" onclick="ProveedoresPage.openEditModal({{ $prov->id_proveedor }})" title="Editar">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button" class="btn btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="ProveedoresPage.confirmDelete({{ $prov->id_proveedor }}, '{{ addslashes($prov->nombre) }}')" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                <small class="text-muted fw-semibold" style="font-size: 11px;">{{ $prov->productos_count ?? 0 }} PRODUCTOS</small>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12 text-center py-5 text-muted">
        <i class="bi bi-truck fs-2 d-block mb-2"></i>
        No hay proveedores registrados en la base de datos.
    </div>
    @endforelse
</div>

<!-- Modal Crear / Editar Proveedor -->
<div class="modal fade" id="proveedorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="proveedorForm" novalidate>
                <div class="modal-header">
                    <h5 id="proveedorModalTitle" class="modal-title">Nuevo Proveedor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>
                    <input type="hidden" id="provId">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Razón Social / Nombre *</label>
                            <input type="text" name="nombre" id="provNombre" class="form-control" required maxlength="150" placeholder="Ej: Distribuidora Alimentaria del Norte S.A.S.">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NIT / Documento *</label>
                            <input type="text" name="nit" id="provNit" class="form-control" required maxlength="30" placeholder="Ej: 900.123.456-7">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" id="provTelefono" class="form-control" maxlength="30" placeholder="+57 300 000 0000">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Correo Electrónico</label>
                            <input type="email" name="correo" id="provCorreo" class="form-control" maxlength="120" placeholder="contacto@proveedor.com">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Estado *</label>
                            <select name="estado" id="provEstado" class="form-select" required>
                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Dirección Comercial</label>
                            <input type="text" name="direccion" id="provDireccion" class="form-control" maxlength="200" placeholder="Calle / Carrera / Ciudad">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Suministros Frecuentes (separados por coma)</label>
                            <input type="text" name="productos_suministrados" id="provSuministros" class="form-control" placeholder="Ej: Queso cheddar, Salsa BBQ, Papas">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnGuardarProveedor" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Guardar Proveedor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const ProveedoresPage = {
    async loadProveedores(btn = null) {
        if (!GamaAuth.requireAuth()) return;
        const params = new URLSearchParams();
        const buscar = document.getElementById('provBuscar').value.trim();
        const estado = document.getElementById('provEstadoFilter').value;
        if (buscar) params.set('buscar', buscar);
        if (estado) params.set('estado', estado);

        try {
            const res = await GamaApi.request('/proveedores?' + params.toString(), { button: btn });
            const lista = res.datos || [];
            const grid = document.getElementById('proveedoresGrid');
            if (!lista.length) {
                grid.innerHTML = '<div class="col-12 text-center py-5 text-muted"><i class="bi bi-truck fs-2 d-block mb-2"></i>No se encontraron proveedores.</div>';
                return;
            }
            grid.innerHTML = lista.map(p => {
                const tags = Array.isArray(p.productos_suministrados) && p.productos_suministrados.length
                    ? p.productos_suministrados.map(t => `<span class="badge bg-light text-secondary border me-1 mb-1" style="font-size: 10px !important;">${GamaUI.escapeHtml(t)}</span>`).join('')
                    : '<small class="text-muted" style="font-size: 11px;">Insumos varios de restaurante</small>';

                return `
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="fw-bold mb-0" style="font-family: var(--font-display); font-size: 18px; text-transform: uppercase;">${GamaUI.escapeHtml(p.nombre)}</h6>
                                    <span class="badge ${p.estado === 'Activo' ? 'bg-success' : 'bg-secondary'}">${GamaUI.escapeHtml(p.estado)}</span>
                                </div>
                                <div class="text-muted small mb-3">NIT: <code style="background-color: var(--gama-bg-canvas); padding: 1px 5px; border-radius: var(--radius-badges); border: 1px solid var(--gama-border-hairline);">${GamaUI.escapeHtml(p.nit)}</code></div>
                                <div class="small mb-1" style="font-size: 12px;"><i class="bi bi-telephone me-2 text-danger"></i>${GamaUI.escapeHtml(p.telefono || 'Sin teléfono')}</div>
                                <div class="small mb-1" style="font-size: 12px;"><i class="bi bi-envelope me-2 text-danger"></i>${GamaUI.escapeHtml(p.correo || 'Sin correo')}</div>
                                <div class="small mb-3" style="font-size: 12px;"><i class="bi bi-geo-alt me-2 text-danger"></i>${GamaUI.escapeHtml(p.direccion || 'Sin dirección')}</div>
                                <div class="border-top pt-2" style="border-color: var(--gama-border-hairline) !important;">
                                    <small class="text-muted d-block mb-1 fw-bold text-uppercase" style="font-size: 10px; letter-spacing: 0.05em;">Suministros frecuentes:</small>
                                    ${tags}
                                </div>
                            </div>
                            <div class="card-footer py-2 d-flex justify-content-between align-items-center">
                                <div class="btn-group btn-action-group">
                                    <button type="button" class="btn btn-outline-primary" data-requires-role="Administrador,Encargado de inventario" onclick="ProveedoresPage.openEditModal(${p.id_proveedor})" title="Editar"><i class="bi bi-pencil"></i></button>
                                    <button type="button" class="btn btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="ProveedoresPage.confirmDelete(${p.id_proveedor}, '${GamaUI.escapeHtml(p.nombre).replace(/'/g, "\\'")}')" title="Eliminar"><i class="bi bi-trash"></i></button>
                                </div>
                                <small class="text-muted fw-semibold" style="font-size: 11px;">${p.productos_count ?? 0} PRODUCTOS</small>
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
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        const form = document.getElementById('proveedorForm');
        form.reset();
        document.getElementById('provId').value = '';
        document.getElementById('proveedorModalTitle').textContent = 'Nuevo Proveedor';
        GamaValidation.clearErrors(form);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('proveedorModal')).show();
    },

    async openEditModal(id) {
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        const form = document.getElementById('proveedorForm');
        GamaValidation.clearErrors(form);
        try {
            const res = await GamaApi.request(`/proveedores/${id}`);
            const p = res.datos;
            document.getElementById('provId').value = p.id_proveedor;
            document.getElementById('provNombre').value = p.nombre || '';
            document.getElementById('provNit').value = p.nit || '';
            document.getElementById('provTelefono').value = p.telefono || '';
            document.getElementById('provCorreo').value = p.correo || '';
            document.getElementById('provEstado').value = p.estado || 'Activo';
            document.getElementById('provDireccion').value = p.direccion || '';
            document.getElementById('provSuministros').value = Array.isArray(p.productos_suministrados) ? p.productos_suministrados.join(', ') : '';
            document.getElementById('proveedorModalTitle').textContent = `Editar: ${p.nombre}`;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('proveedorModal')).show();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    confirmDelete(id, nombre) {
        if (!GamaAuth.requireAuth(['Administrador'])) return;
        GamaUI.confirmAction({
            title: 'Eliminar Proveedor',
            message: `¿Desea eliminar el proveedor "${nombre}"? Se bloqueará si tiene productos o movimientos históricos asociados.`,
            confirmText: 'Eliminar Proveedor',
            onConfirm: async () => {
                try {
                    const res = await GamaApi.request(`/proveedores/${id}`, { method: 'DELETE' });
                    GamaUI.toast(res.mensaje, 'success');
                    await this.loadProveedores();
                } catch (err) {
                    GamaUI.toast(err.message, 'danger');
                }
            }
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('proveedorForm');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!GamaValidation.validateForm(form)) return;
        const id = document.getElementById('provId').value;
        const rawSum = document.getElementById('provSuministros').value.trim();
        const payload = {
            nombre: document.getElementById('provNombre').value.trim(),
            nit: document.getElementById('provNit').value.trim(),
            telefono: document.getElementById('provTelefono').value.trim() || null,
            correo: document.getElementById('provCorreo').value.trim() || null,
            estado: document.getElementById('provEstado').value,
            direccion: document.getElementById('provDireccion').value.trim() || null,
            productos_suministrados: rawSum ? rawSum.split(',').map(s => s.trim()).filter(Boolean) : []
        };
        try {
            const res = await GamaApi.request(id ? `/proveedores/${id}` : '/proveedores', {
                method: id ? 'PUT' : 'POST',
                body: payload,
                button: document.getElementById('btnGuardarProveedor'),
                form
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('proveedorModal')).hide();
            GamaUI.toast(res.mensaje, 'success');
            await ProveedoresPage.loadProveedores();
        } catch (err) {
            if (err.status !== 422) GamaUI.toast(err.message, 'danger');
        }
    });
});
</script>
@endsection
