@extends('layouts.app')

@section('title', 'Catálogo de Inventario')
@section('page_header', 'Gestión de Inventario de Insumos y Productos')

@section('content')
<!-- Barra de Búsqueda, Filtros y Creación -->
<div class="card mb-4">
    <div class="card-body p-3">
        <form id="inventarioFilterForm" method="GET" action="{{ route('inventario.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-4 col-lg-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="filterBuscar" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Buscar por código o nombre..." aria-label="Buscar producto">
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <select id="filterCategoria" name="categoria" class="form-select" aria-label="Filtrar por categoría">
                    <option value="">Todas las categorías</option>
                    @foreach($categorias as $cat)
                        <option value="{{ $cat->id_categoria }}" {{ request('categoria') == $cat->id_categoria ? 'selected' : '' }}>
                            {{ $cat->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <select id="filterEstado" name="estado" class="form-select" aria-label="Filtrar por estado de stock">
                    <option value="">Todos los estados</option>
                    <option value="disponible" {{ request('estado') == 'disponible' ? 'selected' : '' }}>Disponible</option>
                    <option value="bajo" {{ request('estado') == 'bajo' ? 'selected' : '' }}>Bajo Stock</option>
                    <option value="agotado" {{ request('estado') == 'agotado' ? 'selected' : '' }}>Agotado</option>
                </select>
            </div>
            <div class="col-12 col-lg-4 d-flex gap-2 justify-content-lg-end">
                <button type="submit" class="btn btn-primary flex-grow-1 flex-lg-grow-0"><i class="bi bi-funnel"></i> Filtrar</button>
                <a href="{{ route('inventario.index') }}" id="btnResetFilters" class="btn btn-outline-secondary" title="Limpiar filtros" aria-label="Limpiar filtros"><i class="bi bi-arrow-counterclockwise"></i></a>
                <button type="button" class="btn btn-outline-danger flex-grow-1 flex-lg-grow-0" data-requires-role="Administrador,Encargado de inventario" onclick="InventarioPage.openCreateModal()">
                    <i class="bi bi-plus-lg"></i> Nuevo
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Catálogo de Existencias -->
<div class="card">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-boxes me-2 text-danger"></i>Listado de Existencias</h6>
        <span id="productosCountBadge" class="badge bg-secondary">{{ $productos->count() }} ítems encontrados</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Ubicación</th>
                    <th>Stock Actual</th>
                    <th>Stock Mín.</th>
                    <th>Precio Compra</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="productosTableBody">
                @forelse($productos as $prod)
                <tr>
                    <td><code style="font-size: 12px; background-color: var(--gama-bg-canvas); padding: 2px 6px; border-radius: var(--radius-badges); border: 1px solid var(--gama-border-hairline);">{{ $prod->codigo }}</code></td>
                    <td>
                        <div class="fw-bold" style="font-size: 14px;">{{ $prod->nombre }}</div>
                        <small class="text-muted" style="font-size: 11px;">{{ $prod->proveedor?->nombre }}</small>
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ $prod->categoria?->nombre }}</span></td>
                    <td class="text-muted" style="font-size: 12px;">{{ $prod->ubicacion?->nombre ?? 'N/A' }}</td>
                    <td class="fw-bold" style="font-size: 15px; font-family: var(--font-display);">
                        {{ $prod->cantidad }} <span class="fw-normal text-muted" style="font-family: var(--font-ui); font-size: 11px;">{{ $prod->unidad_medida }}</span>
                    </td>
                    <td class="text-muted" style="font-size: 12px;">{{ $prod->stock_minimo }}</td>
                    <td style="font-family: var(--font-display); font-size: 14px; font-weight: 700;">${{ number_format($prod->precio_compra, 0, ',', '.') }} COP</td>
                    <td>
                        @if($prod->cantidad <= 0)
                            <span class="badge bg-danger">Agotado</span>
                        @elseif($prod->cantidad <= $prod->stock_minimo)
                            <span class="badge bg-warning text-dark">Bajo Stock</span>
                        @else
                            <span class="badge bg-success">Disponible</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-action-group">
                            <button type="button" class="btn btn-outline-secondary" onclick="InventarioPage.verDetalle({{ $prod->id_producto }})" title="Ver detalle">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button type="button" class="btn btn-outline-primary" data-requires-role="Administrador,Encargado de inventario" onclick="InventarioPage.openEditModal({{ $prod->id_producto }})" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="InventarioPage.confirmDelete({{ $prod->id_producto }}, '{{ addslashes($prod->nombre) }}')" title="Eliminar">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="bi bi-search fs-3 d-block mb-2"></i>
                        No se encontraron productos registrados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear / Editar Producto -->
<div class="modal fade" id="productoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="productoForm" novalidate>
                <div class="modal-header">
                    <h5 id="productoModalTitle" class="modal-title">Nuevo Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>
                    <input type="hidden" name="id_producto" id="prodId">

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Código SKU *</label>
                            <input type="text" name="codigo" id="prodCodigo" class="form-control" required maxlength="30" placeholder="Ej: CAR-010">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Nombre del Producto *</label>
                            <input type="text" name="nombre" id="prodNombre" class="form-control" required maxlength="150" placeholder="Ej: Pechuga de pollo marinada 180g">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Categoría *</label>
                            <select name="id_categoria" id="prodCategoria" class="form-select" required>
                                <option value="">Seleccione...</option>
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->id_categoria }}">{{ $cat->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Proveedor *</label>
                            <select name="id_proveedor" id="prodProveedor" class="form-select" required>
                                <option value="">Seleccione...</option>
                                @foreach($proveedores as $prov)
                                    <option value="{{ $prov->id_proveedor }}">{{ $prov->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ubicación</label>
                            <select name="id_ubicacion" id="prodUbicacion" class="form-select">
                                <option value="">Sin ubicación específica</option>
                                @foreach($ubicaciones as $ub)
                                    <option value="{{ $ub->id_ubicacion }}">{{ $ub->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Cantidad Actual *</label>
                            <input type="number" step="0.01" min="0" name="cantidad" id="prodCantidad" class="form-control" required value="0">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Unidad Medida *</label>
                            <input type="text" name="unidad_medida" id="prodUnidad" class="form-control" required maxlength="30" placeholder="unidades, kg, litros">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Stock Mínimo *</label>
                            <input type="number" step="0.01" min="0" name="stock_minimo" id="prodStockMin" class="form-control" required value="10">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Precio Compra (COP) *</label>
                            <input type="number" step="1" min="0" name="precio_compra" id="prodPrecio" class="form-control" required value="0">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnGuardarProducto" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Guardar Producto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detalle Producto -->
<div class="modal fade" id="productoDetalleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="detalleProdTitle" class="modal-title">Ficha de Producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div id="detalleProdBody" class="modal-body p-4">
                <div class="text-center py-4 text-muted">Cargando ficha...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const InventarioPage = {
    async loadProductos(btn = null) {
        if (!GamaAuth.isAuthenticated()) return;
        const params = new URLSearchParams();
        const buscar = document.getElementById('filterBuscar').value.trim();
        const cat = document.getElementById('filterCategoria').value;
        const estado = document.getElementById('filterEstado').value;
        if (buscar) params.set('buscar', buscar);
        if (cat) params.set('id_categoria', cat);
        if (estado) params.set('estado', estado);

        try {
            const res = await GamaApi.request('/productos?' + params.toString(), { button: btn });
            const items = res.datos?.data || [];
            this.renderTable(items);
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    renderTable(items) {
        const tbody = document.getElementById('productosTableBody');
        document.getElementById('productosCountBadge').textContent = `${items.length} ítems encontrados`;
        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-5 text-muted"><i class="bi bi-search fs-3 d-block mb-2"></i>No se encontraron productos con los filtros actuales.</td></tr>';
            return;
        }
        tbody.innerHTML = items.map(p => {
            const cant = Number(p.cantidad || 0);
            const min = Number(p.stock_minimo || 0);
            let badge = '<span class="badge bg-success">Disponible</span>';
            if (cant <= 0) badge = '<span class="badge bg-danger">Agotado</span>';
            else if (cant <= min) badge = '<span class="badge bg-warning text-dark">Bajo Stock</span>';

            return `
                <tr>
                    <td><code style="font-size: 12px; background-color: var(--gama-bg-canvas); padding: 2px 6px; border-radius: var(--radius-badges); border: 1px solid var(--gama-border-hairline);">${GamaUI.escapeHtml(p.codigo)}</code></td>
                    <td>
                        <div class="fw-bold" style="font-size: 14px;">${GamaUI.escapeHtml(p.nombre)}</div>
                        <small class="text-muted" style="font-size: 11px;">${GamaUI.escapeHtml(p.proveedor?.nombre || '')}</small>
                    </td>
                    <td><span class="badge bg-light text-dark border">${GamaUI.escapeHtml(p.categoria?.nombre || '')}</span></td>
                    <td class="text-muted" style="font-size: 12px;">${GamaUI.escapeHtml(p.ubicacion?.nombre || 'N/A')}</td>
                    <td class="fw-bold" style="font-size: 15px; font-family: var(--font-display);">${p.cantidad} <span class="fw-normal text-muted" style="font-family: var(--font-ui); font-size: 11px;">${GamaUI.escapeHtml(p.unidad_medida)}</span></td>
                    <td class="text-muted" style="font-size: 12px;">${p.stock_minimo}</td>
                    <td style="font-family: var(--font-display); font-size: 14px; font-weight: 700;">${GamaUI.formatCOP(p.precio_compra)}</td>
                    <td>${badge}</td>
                    <td class="text-end">
                        <div class="btn-group btn-action-group">
                            <button type="button" class="btn btn-outline-secondary" onclick="InventarioPage.verDetalle(${p.id_producto})" title="Ver detalle"><i class="bi bi-eye"></i></button>
                            <button type="button" class="btn btn-outline-primary" data-requires-role="Administrador,Encargado de inventario" onclick="InventarioPage.openEditModal(${p.id_producto})" title="Editar"><i class="bi bi-pencil"></i></button>
                            <button type="button" class="btn btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="InventarioPage.confirmDelete(${p.id_producto}, '${GamaUI.escapeHtml(p.nombre).replace(/'/g, "\\'")}')" title="Eliminar"><i class="bi bi-trash"></i></button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
        GamaAuth.applyRoleVisibility();
    },

    openCreateModal() {
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        const form = document.getElementById('productoForm');
        form.reset();
        document.getElementById('prodId').value = '';
        document.getElementById('productoModalTitle').textContent = 'Nuevo Producto';
        GamaValidation.clearErrors(form);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('productoModal')).show();
    },

    async openEditModal(id) {
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        const form = document.getElementById('productoForm');
        GamaValidation.clearErrors(form);
        try {
            const res = await GamaApi.request(`/productos/${id}`);
            const p = res.datos;
            document.getElementById('prodId').value = p.id_producto;
            document.getElementById('prodCodigo').value = p.codigo || '';
            document.getElementById('prodNombre').value = p.nombre || '';
            document.getElementById('prodCategoria').value = p.id_categoria || '';
            document.getElementById('prodProveedor').value = p.id_proveedor || '';
            document.getElementById('prodUbicacion').value = p.id_ubicacion || '';
            document.getElementById('prodCantidad').value = p.cantidad ?? 0;
            document.getElementById('prodUnidad').value = p.unidad_medida || '';
            document.getElementById('prodStockMin').value = p.stock_minimo ?? 0;
            document.getElementById('prodPrecio').value = p.precio_compra ?? 0;
            document.getElementById('productoModalTitle').textContent = `Editar: ${p.nombre}`;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('productoModal')).show();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    async verDetalle(id) {
        if (!GamaAuth.requireAuth()) return;
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('productoDetalleModal'));
        const body = document.getElementById('detalleProdBody');
        body.innerHTML = '<div class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Cargando ficha técnica...</div>';
        modal.show();
        try {
            const res = await GamaApi.request(`/productos/${id}`);
            const p = res.datos;
            document.getElementById('detalleProdTitle').textContent = `${p.codigo} — ${p.nombre}`;
            const lotesHtml = (p.lotes || []).length
                ? p.lotes.map(l => `
                    <tr>
                        <td><code>${GamaUI.escapeHtml(l.numero_lote)}</code></td>
                        <td>${l.cantidad} ${GamaUI.escapeHtml(p.unidad_medida)}</td>
                        <td>${GamaUI.formatDate(l.fecha_ingreso)}</td>
                        <td>${GamaUI.formatDate(l.fecha_vencimiento)}</td>
                    </tr>
                `).join('')
                : '<tr><td colspan="4" class="text-center text-muted py-2">Sin lotes activos vinculados.</td></tr>';

            body.innerHTML = `
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-3 border" style="border-color: var(--gama-border-hairline) !important;">
                            <div class="stat-metric-label">Categoría / Ubicación</div>
                            <div class="fw-bold mt-1">${GamaUI.escapeHtml(p.categoria?.nombre || 'N/A')}</div>
                            <div class="text-muted small">${GamaUI.escapeHtml(p.ubicacion?.nombre || 'Sin ubicación asignada')}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 border" style="border-color: var(--gama-border-hairline) !important;">
                            <div class="stat-metric-label">Stock / Costo Unitario</div>
                            <div class="fw-bold mt-1">${p.cantidad} ${GamaUI.escapeHtml(p.unidad_medida)} (Mín: ${p.stock_minimo})</div>
                            <div class="text-muted small">${GamaUI.formatCOP(p.precio_compra)}</div>
                        </div>
                    </div>
                </div>
                <div class="mb-2 stat-metric-label">Proveedor Asignado: <span class="text-dark">${GamaUI.escapeHtml(p.proveedor?.nombre || 'N/A')}</span></div>
                <div class="stat-metric-label mt-3 mb-2">Lotes Vigentes Asociados</div>
                <table class="table table-sm border">
                    <thead><tr><th>Lote</th><th>Cantidad</th><th>Ingreso</th><th>Vencimiento</th></tr></thead>
                    <tbody>${lotesHtml}</tbody>
                </table>
            `;
        } catch (err) {
            body.innerHTML = `<div class="alert alert-danger">${GamaUI.escapeHtml(err.message)}</div>`;
        }
    },

    confirmDelete(id, nombre) {
        if (!GamaAuth.requireAuth(['Administrador'])) return;
        GamaUI.confirmAction({
            title: 'Eliminar Producto',
            message: `¿Está seguro de eliminar "${nombre}"? Esta acción no se puede deshacer y será bloqueada si el producto tiene movimientos o recetas vinculadas.`,
            confirmText: 'Eliminar Producto',
            onConfirm: async () => {
                try {
                    const res = await GamaApi.request(`/productos/${id}`, { method: 'DELETE' });
                    GamaUI.toast(res.mensaje, 'success');
                    await this.loadProductos();
                } catch (err) {
                    GamaUI.toast(err.message, 'danger');
                }
            }
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.getElementById('inventarioFilterForm');
    filterForm.addEventListener('submit', (e) => {
        if (GamaAuth.isAuthenticated()) {
            e.preventDefault();
            InventarioPage.loadProductos(filterForm.querySelector('button[type="submit"]'));
        }
    });

    const prodForm = document.getElementById('productoForm');
    prodForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!GamaValidation.validateForm(prodForm)) return;

        const id = document.getElementById('prodId').value;
        const payload = {
            codigo: document.getElementById('prodCodigo').value.trim(),
            nombre: document.getElementById('prodNombre').value.trim(),
            id_categoria: Number(document.getElementById('prodCategoria').value),
            id_proveedor: Number(document.getElementById('prodProveedor').value),
            id_ubicacion: document.getElementById('prodUbicacion').value ? Number(document.getElementById('prodUbicacion').value) : null,
            cantidad: Number(document.getElementById('prodCantidad').value),
            unidad_medida: document.getElementById('prodUnidad').value.trim(),
            stock_minimo: Number(document.getElementById('prodStockMin').value),
            precio_compra: Number(document.getElementById('prodPrecio').value),
        };

        const btn = document.getElementById('btnGuardarProducto');
        try {
            const res = await GamaApi.request(id ? `/productos/${id}` : '/productos', {
                method: id ? 'PUT' : 'POST',
                body: payload,
                button: btn,
                form: prodForm
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('productoModal')).hide();
            GamaUI.toast(res.mensaje, 'success');
            await InventarioPage.loadProductos();
            GamaAuth.loadNotificationsBadge();
        } catch (err) {
            if (err.status !== 422) GamaUI.toast(err.message, 'danger');
        }
    });
});
</script>
@endsection
