@extends('layouts.app')

@section('title', 'Recetas y Menú')
@section('page_header', 'Escandallo y Recetas del Menú')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="text-muted" style="font-size: 12px;">
        Escandallo de platos, costeo en tiempo real y descuento atómico de ingredientes
    </div>
    <button type="button" class="btn btn-primary" data-requires-role="Administrador,Encargado de inventario" onclick="RecetasPage.openCreateModal()">
        <i class="bi bi-plus-lg me-1"></i> Nueva Receta
    </button>
</div>

<div id="recetasGrid" class="row g-3">
    @forelse($recetas as $rec)
    @php
        $costoTotal = $rec->ingredientes->sum(fn($i) => ($i->cantidad ?? 0) * ($i->producto?->precio_compra ?? 0));
        $margen = $rec->precio_venta - $costoTotal;
    @endphp
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <span class="badge bg-danger">{{ $rec->categoria_menu }}</span>
                <small class="text-muted fw-semibold" style="font-size: 11px;"><i class="bi bi-clock me-1"></i>{{ $rec->tiempo_preparacion_min }} MIN</small>
            </div>
            <div class="card-body p-3">
                <h5 class="fw-bold mb-1" style="font-family: var(--font-display); font-size: 20px; text-transform: uppercase;">{{ $rec->nombre }}</h5>
                <div class="d-flex justify-content-between align-items-baseline mb-3">
                    <span class="text-success fw-bold" style="font-family: var(--font-display); font-size: 18px;">${{ number_format($rec->precio_venta, 0, ',', '.') }} COP</span>
                    <small class="text-muted" style="font-size: 11px;">Costo: ${{ number_format($costoTotal, 0, ',', '.') }} | Margen: <strong>${{ number_format($margen, 0, ',', '.') }}</strong></small>
                </div>

                <h6 class="small fw-bold text-uppercase text-muted border-bottom pb-1" style="font-size: 10px; letter-spacing: 0.05em; border-color: var(--gama-border-hairline) !important;">Ingredientes requeridos:</h6>
                <ul class="list-unstyled mb-0" style="font-size: 12px;">
                    @forelse($rec->ingredientes as $ing)
                    <li class="d-flex justify-content-between py-1 border-bottom" style="border-color: var(--gama-border-hairline) !important;">
                        <span>{{ $ing->producto?->nombre }}</span>
                        <span class="badge bg-light text-dark border" style="font-size: 10px !important;">{{ $ing->cantidad }} {{ $ing->producto?->unidad_medida }}</span>
                    </li>
                    @empty
                    <li class="text-muted py-1">Sin ingredientes configurados</li>
                    @endforelse
                </ul>
            </div>
            <div class="card-footer py-2 d-flex flex-column gap-2">
                <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="RecetasPage.openPrepararModal({{ $rec->id_receta }})">
                    <i class="bi bi-fire me-1"></i> Preparar y Descontar del Inventario
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1" data-requires-role="Administrador,Encargado de inventario" onclick="RecetasPage.openEditModal({{ $rec->id_receta }})">
                        <i class="bi bi-pencil me-1"></i> Editar
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="RecetasPage.confirmDelete({{ $rec->id_receta }}, '{{ addslashes($rec->nombre) }}')" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12 text-center py-5 text-muted">
        <i class="bi bi-journal-x fs-2 d-block mb-2"></i>
        No hay recetas configuradas.
    </div>
    @endforelse
</div>

<!-- Modal Crear / Editar Receta -->
<div class="modal fade" id="recetaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="recetaForm" novalidate>
                <div class="modal-header">
                    <h5 id="recetaModalTitle" class="modal-title">Nueva Receta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>
                    <input type="hidden" id="recetaId">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Nombre del Plato / Receta *</label>
                            <input type="text" name="nombre" id="recetaNombre" class="form-control" required maxlength="120" placeholder="Ej: Hamburguesa Especial BBQ">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Categoría de Menú *</label>
                            <input type="text" name="categoria_menu" id="recetaCategoria" class="form-control" required maxlength="80" placeholder="Ej: Hamburguesas">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Precio de Venta (COP) *</label>
                            <input type="number" min="0" step="100" name="precio_venta" id="recetaPrecio" class="form-control" required value="18000">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tiempo de Preparación (min) *</label>
                            <input type="number" min="1" max="480" name="tiempo_preparacion_min" id="recetaTiempo" class="form-control" required value="10">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="stat-metric-label">Ingredientes de la Receta *</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="RecetasPage.addIngredienteRow()">
                            <i class="bi bi-plus-circle me-1"></i> Agregar Ingrediente
                        </button>
                    </div>
                    <div class="table-responsive border" style="border-color: var(--gama-border-hairline) !important;">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 65%;">Insumo / Producto</th>
                                    <th style="width: 25%;">Cantidad</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="recetaIngredientesRows"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnGuardarReceta" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Guardar Receta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Preparar Receta (Descuento Atómico) -->
<div class="modal fade" id="prepararRecetaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="prepararRecetaForm" novalidate>
                <div class="modal-header">
                    <h5 id="prepararRecetaTitle" class="modal-title"><i class="bi bi-fire me-2 text-danger"></i>Preparar Receta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>
                    <input type="hidden" id="prepararRecetaId">

                    <div class="mb-3">
                        <label class="form-label">Cantidad de Porciones a Preparar *</label>
                        <input type="number" name="porciones" id="prepararPorciones" class="form-control" required min="1" max="1000" value="1" oninput="RecetasPage.updatePrepararPreview()">
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Observación Operativa</label>
                        <input type="text" name="observacion" id="prepararObservacion" class="form-control" maxlength="300" placeholder="Ej: Pedido mesa 4 / Turno almuerzo">
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="stat-metric-label mb-2">Consumo Calculado de Inventario:</div>
                    <table class="table table-sm border mb-0">
                        <thead>
                            <tr><th>Ingrediente</th><th class="text-end">Requerido</th><th class="text-end">Disponible</th></tr>
                        </thead>
                        <tbody id="prepararPreviewBody"></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnPrepararReceta" class="btn btn-primary">
                        <i class="bi bi-fire me-1"></i> Confirmar y Descontar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const RecetasPage = {
    productosCatalogo: @json($productos),
    recetasCache: @json($recetas),
    recetaActualPreparar: null,

    async loadRecetas() {
        if (!GamaAuth.isAuthenticated()) return;
        try {
            const [resRecetas, resProds] = await Promise.all([
                GamaApi.request('/recetas'),
                GamaApi.request('/productos?por_pagina=200')
            ]);
            this.recetasCache = resRecetas.datos || [];
            this.productosCatalogo = resProds.datos?.data || this.productosCatalogo;
            this.renderGrid();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    renderGrid() {
        const grid = document.getElementById('recetasGrid');
        if (!this.recetasCache.length) {
            grid.innerHTML = '<div class="col-12 text-center py-5 text-muted"><i class="bi bi-journal-x fs-2 d-block mb-2"></i>No hay recetas configuradas.</div>';
            return;
        }
        grid.innerHTML = this.recetasCache.map(r => {
            const ings = r.ingredientes || [];
            const costo = ings.reduce((acc, i) => acc + (Number(i.cantidad || 0) * Number(i.producto?.precio_compra || 0)), 0);
            const margen = Number(r.precio_venta || 0) - costo;
            const ingsHtml = ings.length
                ? ings.map(i => `
                    <li class="d-flex justify-content-between py-1 border-bottom" style="border-color: var(--gama-border-hairline) !important;">
                        <span>${GamaUI.escapeHtml(i.producto?.nombre || 'Insumo')}</span>
                        <span class="badge bg-light text-dark border" style="font-size: 10px !important;">${i.cantidad} ${GamaUI.escapeHtml(i.producto?.unidad_medida || '')}</span>
                    </li>
                `).join('')
                : '<li class="text-muted py-1">Sin ingredientes configurados</li>';

            return `
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <span class="badge bg-danger">${GamaUI.escapeHtml(r.categoria_menu)}</span>
                            <small class="text-muted fw-semibold" style="font-size: 11px;"><i class="bi bi-clock me-1"></i>${r.tiempo_preparacion_min} MIN</small>
                        </div>
                        <div class="card-body p-3">
                            <h5 class="fw-bold mb-1" style="font-family: var(--font-display); font-size: 20px; text-transform: uppercase;">${GamaUI.escapeHtml(r.nombre)}</h5>
                            <div class="d-flex justify-content-between align-items-baseline mb-3">
                                <span class="text-success fw-bold" style="font-family: var(--font-display); font-size: 18px;">${GamaUI.formatCOP(r.precio_venta)}</span>
                                <small class="text-muted" style="font-size: 11px;">Costo: $${Math.round(costo).toLocaleString('es-CO')} | Margen: <strong>$${Math.round(margen).toLocaleString('es-CO')}</strong></small>
                            </div>
                            <h6 class="small fw-bold text-uppercase text-muted border-bottom pb-1" style="font-size: 10px; letter-spacing: 0.05em; border-color: var(--gama-border-hairline) !important;">Ingredientes requeridos:</h6>
                            <ul class="list-unstyled mb-0" style="font-size: 12px;">${ingsHtml}</ul>
                        </div>
                        <div class="card-footer py-2 d-flex flex-column gap-2">
                            <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="RecetasPage.openPrepararModal(${r.id_receta})">
                                <i class="bi bi-fire me-1"></i> Preparar y Descontar del Inventario
                            </button>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1" data-requires-role="Administrador,Encargado de inventario" onclick="RecetasPage.openEditModal(${r.id_receta})">
                                    <i class="bi bi-pencil me-1"></i> Editar
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="RecetasPage.confirmDelete(${r.id_receta}, '${GamaUI.escapeHtml(r.nombre).replace(/'/g, "\\'")}')" title="Eliminar">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
        GamaAuth.applyRoleVisibility();
    },

    addIngredienteRow(selectedProdId = '', cantidad = 1) {
        const tbody = document.getElementById('recetaIngredientesRows');
        const options = this.productosCatalogo.map(p =>
            `<option value="${p.id_producto}" ${Number(selectedProdId) === Number(p.id_producto) ? 'selected' : ''}>${GamaUI.escapeHtml(p.nombre)} (${GamaUI.escapeHtml(p.unidad_medida)})</option>`
        ).join('');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <select class="form-select form-select-sm receta-ing-prod" required>
                    <option value="">Seleccione insumo...</option>
                    ${options}
                </select>
            </td>
            <td><input type="number" step="0.01" min="0.01" value="${cantidad}" class="form-control form-control-sm receta-ing-cant" required></td>
            <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="this.closest('tr').remove()"><i class="bi bi-x"></i></button></td>
        `;
        tbody.appendChild(tr);
    },

    openCreateModal() {
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        const form = document.getElementById('recetaForm');
        form.reset();
        document.getElementById('recetaId').value = '';
        document.getElementById('recetaModalTitle').textContent = 'Nueva Receta';
        document.getElementById('recetaIngredientesRows').innerHTML = '';
        this.addIngredienteRow();
        GamaValidation.clearErrors(form);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('recetaModal')).show();
    },

    async openEditModal(id) {
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        const form = document.getElementById('recetaForm');
        GamaValidation.clearErrors(form);
        try {
            const res = await GamaApi.request(`/recetas/${id}`);
            const r = res.datos;
            document.getElementById('recetaId').value = r.id_receta;
            document.getElementById('recetaNombre').value = r.nombre || '';
            document.getElementById('recetaCategoria').value = r.categoria_menu || '';
            document.getElementById('recetaPrecio').value = r.precio_venta ?? 0;
            document.getElementById('recetaTiempo').value = r.tiempo_preparacion_min ?? 10;
            document.getElementById('recetaModalTitle').textContent = `Editar: ${r.nombre}`;

            const tbody = document.getElementById('recetaIngredientesRows');
            tbody.innerHTML = '';
            (r.ingredientes || []).forEach(i => this.addIngredienteRow(i.id_producto, i.cantidad));
            if (!r.ingredientes?.length) this.addIngredienteRow();

            bootstrap.Modal.getOrCreateInstance(document.getElementById('recetaModal')).show();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    async openPrepararModal(id) {
        if (!GamaAuth.requireAuth()) return;
        const form = document.getElementById('prepararRecetaForm');
        form.reset();
        GamaValidation.clearErrors(form);
        try {
            const res = await GamaApi.request(`/recetas/${id}`);
            this.recetaActualPreparar = res.datos;
            document.getElementById('prepararRecetaId').value = id;
            document.getElementById('prepararPorciones').value = 1;
            document.getElementById('prepararRecetaTitle').innerHTML = `<i class="bi bi-fire me-2 text-danger"></i>Preparar: ${GamaUI.escapeHtml(res.datos.nombre)}`;
            this.updatePrepararPreview();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('prepararRecetaModal')).show();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    updatePrepararPreview() {
        if (!this.recetaActualPreparar) return;
        const porciones = Math.max(1, Number(document.getElementById('prepararPorciones').value || 1));
        const tbody = document.getElementById('prepararPreviewBody');
        const ings = this.recetaActualPreparar.ingredientes || [];
        if (!ings.length) {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-2">Sin ingredientes configurados.</td></tr>';
            return;
        }
        tbody.innerHTML = ings.map(i => {
            const req = Number((Number(i.cantidad || 0) * porciones).toFixed(2));
            const disp = Number(i.producto?.cantidad || 0);
            const ok = disp >= req;
            return `
                <tr class="${ok ? '' : 'table-danger'}">
                    <td>${GamaUI.escapeHtml(i.producto?.nombre || '')}</td>
                    <td class="text-end fw-bold">${req} ${GamaUI.escapeHtml(i.producto?.unidad_medida || '')}</td>
                    <td class="text-end ${ok ? 'text-success' : 'text-danger fw-bold'}">${disp}</td>
                </tr>
            `;
        }).join('');
    },

    confirmDelete(id, nombre) {
        if (!GamaAuth.requireAuth(['Administrador'])) return;
        GamaUI.confirmAction({
            title: 'Eliminar Receta',
            message: `¿Está seguro de eliminar la receta "${nombre}"?`,
            confirmText: 'Eliminar Receta',
            onConfirm: async () => {
                try {
                    const res = await GamaApi.request(`/recetas/${id}`, { method: 'DELETE' });
                    GamaUI.toast(res.mensaje, 'success');
                    await this.loadRecetas();
                } catch (err) {
                    GamaUI.toast(err.message, 'danger');
                }
            }
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const recetaForm = document.getElementById('recetaForm');
    recetaForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const rows = Array.from(document.querySelectorAll('#recetaIngredientesRows tr'));
        const valid = GamaValidation.validateForm(recetaForm, () => {
            if (!rows.length) return { _general: 'Debe incluir al menos un ingrediente en la receta.' };
            const seen = new Set();
            for (const tr of rows) {
                const prod = tr.querySelector('.receta-ing-prod').value;
                const cant = Number(tr.querySelector('.receta-ing-cant').value || 0);
                if (!prod || cant <= 0) return { _general: 'Todos los ingredientes deben tener producto y cantidad mayor a cero.' };
                if (seen.has(prod)) return { _general: 'No repita el mismo ingrediente en la receta; ajuste su cantidad en una sola fila.' };
                seen.add(prod);
            }
            return null;
        });
        if (!valid) return;

        const id = document.getElementById('recetaId').value;
        const payload = {
            nombre: document.getElementById('recetaNombre').value.trim(),
            categoria_menu: document.getElementById('recetaCategoria').value.trim(),
            precio_venta: Number(document.getElementById('recetaPrecio').value),
            tiempo_preparacion_min: Number(document.getElementById('recetaTiempo').value),
            ingredientes: rows.map(tr => ({
                id_producto: Number(tr.querySelector('.receta-ing-prod').value),
                cantidad: Number(tr.querySelector('.receta-ing-cant').value)
            }))
        };

        try {
            const res = await GamaApi.request(id ? `/recetas/${id}` : '/recetas', {
                method: id ? 'PUT' : 'POST',
                body: payload,
                button: document.getElementById('btnGuardarReceta'),
                form: recetaForm
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('recetaModal')).hide();
            GamaUI.toast(res.mensaje, 'success');
            await RecetasPage.loadRecetas();
        } catch (err) {
            if (err.status !== 422) GamaUI.toast(err.message, 'danger');
        }
    });

    const prepararForm = document.getElementById('prepararRecetaForm');
    prepararForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!GamaValidation.validateForm(prepararForm)) return;

        const id = document.getElementById('prepararRecetaId').value;
        const porciones = Number(document.getElementById('prepararPorciones').value);
        const observacion = document.getElementById('prepararObservacion').value.trim() || null;

        try {
            const res = await GamaApi.request(`/recetas/${id}/preparar`, {
                method: 'POST',
                body: { porciones, observacion },
                button: document.getElementById('btnPrepararReceta'),
                form: prepararForm
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('prepararRecetaModal')).hide();
            GamaUI.toast(res.mensaje, 'success');
            await RecetasPage.loadRecetas();
            GamaAuth.loadNotificationsBadge();
        } catch (err) {
            if (err.status === 422) {
                GamaValidation.showAlert(prepararForm, err.message);
            } else {
                GamaUI.toast(err.message, 'danger');
            }
        }
    });
});
</script>
@endsection
