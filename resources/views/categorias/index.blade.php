@extends('layouts.app')

@section('title', 'Categorías')
@section('page_header', 'Categorías de Inventario')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="text-muted" style="font-size: 12px;">
        Organización de familias de insumos y productos del restaurante
    </div>
    <button type="button" class="btn btn-primary" data-requires-role="Administrador,Encargado de inventario" onclick="CategoriasPage.openCreateModal()">
        <i class="bi bi-plus-lg me-1"></i> Nueva Categoría
    </button>
</div>

<div id="categoriasGrid" class="row g-3">
    @forelse($categorias as $cat)
    <div class="col-md-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center mb-3">
                    <div class="specimen-stamp-box p-3 me-3 text-white" style="width: 48px; height: 48px; background-color: {{ $cat->color }};">
                        <i class="bi {{ $cat->icono }} fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0" style="font-family: var(--font-display); font-size: 17px; text-transform: uppercase;">{{ $cat->nombre }}</h6>
                        <small class="text-muted" style="font-size: 11px; font-weight: 600;">{{ $cat->productos_count ?? 0 }} PRODUCTOS</small>
                    </div>
                </div>
                <p class="text-muted mb-0" style="font-size: 12px; line-height: 1.4;">{{ $cat->descripcion }}</p>
            </div>
            <div class="card-footer py-2 d-flex justify-content-between align-items-center">
                <div class="btn-group btn-action-group">
                    <button type="button" class="btn btn-outline-primary" data-requires-role="Administrador,Encargado de inventario" onclick="CategoriasPage.openEditModal({{ $cat->id_categoria }})" title="Editar">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button" class="btn btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="CategoriasPage.confirmDelete({{ $cat->id_categoria }}, '{{ addslashes($cat->nombre) }}')" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                <a href="{{ route('inventario.index', ['categoria' => $cat->id_categoria]) }}" class="btn btn-sm btn-outline-danger">
                    Ver productos <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12 text-center py-5 text-muted">
        <i class="bi bi-tag fs-2 d-block mb-2"></i>
        No hay categorías registradas aún.
    </div>
    @endforelse
</div>

<!-- Modal Crear / Editar Categoría -->
<div class="modal fade" id="categoriaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="categoriaForm" novalidate>
                <div class="modal-header">
                    <h5 id="categoriaModalTitle" class="modal-title">Nueva Categoría</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>
                    <input type="hidden" id="catId">

                    <div class="mb-3">
                        <label class="form-label">Nombre de Categoría *</label>
                        <input type="text" name="nombre" id="catNombre" class="form-control" required maxlength="80" placeholder="Ej: Lácteos y Derivados">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea name="descripcion" id="catDescripcion" class="form-control" rows="2" maxlength="255" placeholder="Descripción breve del tipo de insumos"></textarea>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Ícono</label>
                            <select name="icono" id="catIcono" class="form-select">
                                <option value="bi-tag">Etiqueta (bi-tag)</option>
                                <option value="bi-fire">Carnes / Fuego (bi-fire)</option>
                                <option value="bi-egg-fried">Panes / Cocina (bi-egg-fried)</option>
                                <option value="bi-tree">Verduras (bi-tree)</option>
                                <option value="bi-droplet-half">Salsas / Líquidos (bi-droplet-half)</option>
                                <option value="bi-cup-straw">Bebidas (bi-cup-straw)</option>
                                <option value="bi-snow">Congelados (bi-snow)</option>
                                <option value="bi-box-seam">Empaques (bi-box-seam)</option>
                                <option value="bi-basket">Otros insumos (bi-basket)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Color Corporativo</label>
                            <select name="color" id="catColor" class="form-select">
                                <option value="#E63946">Rojo GAMA (#E63946)</option>
                                <option value="#1D3557">Azul Oscuro (#1D3557)</option>
                                <option value="#FF6B35">Naranja (#FF6B35)</option>
                                <option value="#16A34A">Verde (#16A34A)</option>
                                <option value="#FFBE0B">Amarillo (#FFBE0B)</option>
                                <option value="#2563EB">Azul (#2563EB)</option>
                                <option value="#0891B2">Cian (#0891B2)</option>
                                <option value="#7C3AED">Violeta (#7C3AED)</option>
                                <option value="#D97706">Ámbar (#D97706)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnGuardarCategoria" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Guardar Categoría
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const CategoriasPage = {
    async loadCategorias() {
        if (!GamaAuth.isAuthenticated()) return;
        try {
            const res = await GamaApi.request('/categorias');
            const lista = res.datos || [];
            const grid = document.getElementById('categoriasGrid');
            if (!lista.length) {
                grid.innerHTML = '<div class="col-12 text-center py-5 text-muted"><i class="bi bi-tag fs-2 d-block mb-2"></i>No hay categorías registradas aún.</div>';
                return;
            }
            grid.innerHTML = lista.map(c => `
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center mb-3">
                                <div class="specimen-stamp-box p-3 me-3 text-white" style="width: 48px; height: 48px; background-color: ${GamaUI.escapeHtml(c.color || '#1D3557')};">
                                    <i class="bi ${GamaUI.escapeHtml(c.icono || 'bi-tag')} fs-4"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0" style="font-family: var(--font-display); font-size: 17px; text-transform: uppercase;">${GamaUI.escapeHtml(c.nombre)}</h6>
                                    <small class="text-muted" style="font-size: 11px; font-weight: 600;">${c.productos_count ?? 0} PRODUCTOS</small>
                                </div>
                            </div>
                            <p class="text-muted mb-0" style="font-size: 12px; line-height: 1.4;">${GamaUI.escapeHtml(c.descripcion || '')}</p>
                        </div>
                        <div class="card-footer py-2 d-flex justify-content-between align-items-center">
                            <div class="btn-group btn-action-group">
                                <button type="button" class="btn btn-outline-primary" data-requires-role="Administrador,Encargado de inventario" onclick="CategoriasPage.openEditModal(${c.id_categoria})" title="Editar"><i class="bi bi-pencil"></i></button>
                                <button type="button" class="btn btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="CategoriasPage.confirmDelete(${c.id_categoria}, '${GamaUI.escapeHtml(c.nombre).replace(/'/g, "\\'")}')" title="Eliminar"><i class="bi bi-trash"></i></button>
                            </div>
                            <a href="/inventario?categoria=${c.id_categoria}" class="btn btn-sm btn-outline-danger">Ver productos <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            `).join('');
            GamaAuth.applyRoleVisibility();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    openCreateModal() {
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        const form = document.getElementById('categoriaForm');
        form.reset();
        document.getElementById('catId').value = '';
        document.getElementById('categoriaModalTitle').textContent = 'Nueva Categoría';
        GamaValidation.clearErrors(form);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('categoriaModal')).show();
    },

    async openEditModal(id) {
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        const form = document.getElementById('categoriaForm');
        GamaValidation.clearErrors(form);
        try {
            const res = await GamaApi.request(`/categorias/${id}`);
            const c = res.datos;
            document.getElementById('catId').value = c.id_categoria;
            document.getElementById('catNombre').value = c.nombre || '';
            document.getElementById('catDescripcion').value = c.descripcion || '';
            document.getElementById('catIcono').value = c.icono || 'bi-tag';
            document.getElementById('catColor').value = c.color || '#1D3557';
            document.getElementById('categoriaModalTitle').textContent = `Editar: ${c.nombre}`;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('categoriaModal')).show();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    confirmDelete(id, nombre) {
        if (!GamaAuth.requireAuth(['Administrador'])) return;
        GamaUI.confirmAction({
            title: 'Eliminar Categoría',
            message: `¿Está seguro de eliminar la categoría "${nombre}"? Solo puede eliminarse si no tiene productos asignados.`,
            confirmText: 'Eliminar Categoría',
            onConfirm: async () => {
                try {
                    const res = await GamaApi.request(`/categorias/${id}`, { method: 'DELETE' });
                    GamaUI.toast(res.mensaje, 'success');
                    await this.loadCategorias();
                } catch (err) {
                    GamaUI.toast(err.message, 'danger');
                }
            }
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('categoriaForm');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!GamaValidation.validateForm(form)) return;
        const id = document.getElementById('catId').value;
        const payload = {
            nombre: document.getElementById('catNombre').value.trim(),
            descripcion: document.getElementById('catDescripcion').value.trim() || null,
            icono: document.getElementById('catIcono').value,
            color: document.getElementById('catColor').value
        };
        try {
            const res = await GamaApi.request(id ? `/categorias/${id}` : '/categorias', {
                method: id ? 'PUT' : 'POST',
                body: payload,
                button: document.getElementById('btnGuardarCategoria'),
                form
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('categoriaModal')).hide();
            GamaUI.toast(res.mensaje, 'success');
            await CategoriasPage.loadCategorias();
        } catch (err) {
            if (err.status !== 422) GamaUI.toast(err.message, 'danger');
        }
    });
});
</script>
@endsection
