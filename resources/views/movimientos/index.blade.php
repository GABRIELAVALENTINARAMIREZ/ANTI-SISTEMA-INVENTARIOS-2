@extends('layouts.app')

@section('title', 'Kardex de Movimientos')
@section('page_header', 'Historial de Entradas, Salidas y Mermas')

@section('content')
<div class="card mb-4">
    <div class="card-body p-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-3">
                <select id="movTipoFilter" class="form-select">
                    <option value="">Todos los tipos</option>
                    <option value="entrada">Entradas</option>
                    <option value="salida">Salidas / Mermas</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="date" id="movFechaDesde" class="form-control" title="Fecha desde">
            </div>
            <div class="col-md-3">
                <input type="date" id="movFechaHasta" class="form-control" title="Fecha hasta">
            </div>
            <div class="col-md-3 d-flex gap-2 justify-content-md-end">
                <button type="button" class="btn btn-outline-primary" onclick="MovimientosPage.loadMovimientos(this)">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <button type="button" class="btn btn-primary" onclick="MovimientosPage.openCreateModal()">
                    <i class="bi bi-plus-lg me-1"></i> Registrar Movimiento
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-arrow-left-right me-2 text-danger"></i>Registro de Kardex</h6>
        <span id="movimientosCountBadge" class="badge bg-secondary">{{ $movimientos->count() }} operaciones</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Motivo / Subtipo</th>
                    <th>Tercero / Proveedor</th>
                    <th>Responsable</th>
                    <th>Observaciones</th>
                    <th class="text-end">Total (COP)</th>
                    <th class="text-end">Detalle</th>
                </tr>
            </thead>
            <tbody id="movimientosTableBody">
                @forelse($movimientos as $m)
                <tr>
                    <td><code style="font-size: 12px; background-color: var(--gama-bg-canvas); padding: 2px 6px; border-radius: var(--radius-badges); border: 1px solid var(--gama-border-hairline);">#{{ $m->id_movimiento }}</code></td>
                    <td class="text-muted" style="font-size: 12px;">{{ $m->fecha ? $m->fecha->format('d/m/Y H:i') : '' }}</td>
                    <td>
                        @if($m->tipo == 'entrada')
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Entrada</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Salida</span>
                        @endif
                    </td>
                    <td><strong style="font-size: 13px;">{{ $m->subtipo }}</strong></td>
                    <td class="text-muted" style="font-size: 12px;">{{ $m->proveedor?->nombre ?? 'Uso Interno' }}</td>
                    <td class="text-muted" style="font-size: 12px;">{{ $m->usuario?->nombre }}</td>
                    <td class="text-muted" style="font-size: 12px;">{{ $m->observacion }}</td>
                    <td class="text-end fw-bold" style="font-family: var(--font-display); font-size: 15px;">${{ number_format($m->total_cop, 0, ',', '.') }}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="MovimientosPage.verDetalle({{ $m->id_movimiento }})">
                            <i class="bi bi-eye"></i>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        No hay movimientos de inventario registrados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Registrar Movimiento Atómico -->
<div class="modal fade" id="movimientoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="movimientoForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-arrow-left-right me-2 text-danger"></i>Registrar Movimiento en Kardex</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Tipo de Movimiento *</label>
                            <select name="tipo" id="movTipo" class="form-select" required onchange="MovimientosPage.onTipoChange()">
                                <option value="entrada">Entrada (+ Stock)</option>
                                <option value="salida">Salida (- Stock)</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Motivo / Subtipo *</label>
                            <select name="subtipo" id="movSubtipo" class="form-select" required>
                                <option value="Compra a proveedor">Compra a proveedor</option>
                                <option value="Ajuste de inventario">Ajuste de inventario</option>
                                <option value="Devolución">Devolución</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-4" id="movProveedorGroup">
                            <label class="form-label">Proveedor</label>
                            <select name="id_proveedor" id="movProveedor" class="form-select">
                                <option value="">Uso interno / Sin proveedor</option>
                                @foreach($proveedores as $prov)
                                    <option value="{{ $prov->id_proveedor }}">{{ $prov->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Observación</label>
                            <input type="text" name="observacion" id="movObservacion" class="form-control" maxlength="500" placeholder="Ej: Factura #FE-2048 o detalle de merma">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="stat-metric-label">Detalle de Ítems del Movimiento *</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="MovimientosPage.addItemRow()">
                            <i class="bi bi-plus-circle me-1"></i> Agregar Ítem
                        </button>
                    </div>

                    <div class="table-responsive border mb-2" style="border-color: var(--gama-border-hairline) !important;">
                        <table class="table table-sm align-middle mb-0" style="min-width: 560px;">
                            <thead>
                                <tr>
                                    <th style="width: 44%;">Producto</th>
                                    <th style="width: 18%;">Cantidad</th>
                                    <th style="width: 22%;">Costo Unit. (COP)</th>
                                    <th class="text-end" style="width: 16%;">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="movDetallesRows"></tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-end align-items-center gap-2">
                        <span class="stat-metric-label">Total Operación:</span>
                        <span id="movTotalCopDisplay" class="fw-bold text-dark" style="font-family: var(--font-display); font-size: 20px;">$0 COP</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnGuardarMovimiento" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Procesar Movimiento
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detalle Movimiento -->
<div class="modal fade" id="movimientoDetalleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="detalleMovTitle" class="modal-title">Detalle de Movimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div id="detalleMovBody" class="modal-body p-4"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const MovimientosPage = {
    productosCatalogo: @json($productos),

    async loadMovimientos(btn = null) {
        if (!GamaAuth.requireAuth()) return;
        const params = new URLSearchParams();
        const tipo = document.getElementById('movTipoFilter').value;
        const desde = document.getElementById('movFechaDesde').value;
        const hasta = document.getElementById('movFechaHasta').value;
        if (tipo) params.set('tipo', tipo);
        if (desde) params.set('fecha_desde', desde);
        if (hasta) params.set('fecha_hasta', hasta);

        try {
            const res = await GamaApi.request('/movimientos?' + params.toString(), { button: btn });
            const items = res.datos?.data || [];
            document.getElementById('movimientosCountBadge').textContent = `${items.length} operaciones`;
            const tbody = document.getElementById('movimientosTableBody');
            if (!items.length) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-5 text-muted">No se encontraron movimientos con los filtros seleccionados.</td></tr>';
                return;
            }
            tbody.innerHTML = items.map(m => `
                <tr>
                    <td><code style="font-size: 12px; background-color: var(--gama-bg-canvas); padding: 2px 6px; border-radius: var(--radius-badges); border: 1px solid var(--gama-border-hairline);">#${m.id_movimiento}</code></td>
                    <td class="text-muted" style="font-size: 12px;">${GamaUI.formatDate(m.fecha, true)}</td>
                    <td>${m.tipo === 'entrada' ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Entrada</span>' : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Salida</span>'}</td>
                    <td><strong style="font-size: 13px;">${GamaUI.escapeHtml(m.subtipo)}</strong></td>
                    <td class="text-muted" style="font-size: 12px;">${GamaUI.escapeHtml(m.proveedor?.nombre || 'Uso Interno')}</td>
                    <td class="text-muted" style="font-size: 12px;">${GamaUI.escapeHtml(m.usuario?.nombre || '')}</td>
                    <td class="text-muted" style="font-size: 12px;">${GamaUI.escapeHtml(m.observacion || '')}</td>
                    <td class="text-end fw-bold" style="font-family: var(--font-display); font-size: 15px;">$${Math.round(Number(m.total_cop || 0)).toLocaleString('es-CO')}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="MovimientosPage.verDetalle(${m.id_movimiento})"><i class="bi bi-eye"></i></button>
                    </td>
                </tr>
            `).join('');
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    async refreshCatalogoProductos() {
        try {
            const res = await GamaApi.request('/productos?por_pagina=200', { silentAuthModal: true });
            if (res.datos?.data) this.productosCatalogo = res.datos.data;
        } catch (e) {}
    },

    async openCreateModal() {
        if (!GamaAuth.requireAuth()) return;
        await this.refreshCatalogoProductos();
        const form = document.getElementById('movimientoForm');
        form.reset();
        GamaValidation.clearErrors(form);
        document.getElementById('movDetallesRows').innerHTML = '';
        this.onTipoChange();
        this.addItemRow();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('movimientoModal')).show();
    },

    onTipoChange() {
        const tipo = document.getElementById('movTipo').value;
        const subtipo = document.getElementById('movSubtipo');
        const provGroup = document.getElementById('movProveedorGroup');
        if (tipo === 'entrada') {
            subtipo.innerHTML = `
                <option value="Compra a proveedor">Compra a proveedor</option>
                <option value="Ajuste positivo">Ajuste positivo</option>
                <option value="Devolución">Devolución</option>
            `;
            provGroup.classList.remove('opacity-50');
        } else {
            subtipo.innerHTML = `
                <option value="Consumo operativo">Consumo operativo</option>
                <option value="Venta / Receta">Venta / Receta</option>
                <option value="Pérdida / Desperdicio">Pérdida / Desperdicio</option>
            `;
            provGroup.classList.add('opacity-50');
            document.getElementById('movProveedor').value = '';
        }
    },

    addItemRow() {
        const tbody = document.getElementById('movDetallesRows');
        const options = this.productosCatalogo.map(p =>
            `<option value="${p.id_producto}" data-precio="${p.precio_compra}" data-stock="${p.cantidad}" data-unidad="${GamaUI.escapeHtml(p.unidad_medida)}">${GamaUI.escapeHtml(p.codigo)} - ${GamaUI.escapeHtml(p.nombre)} (Disp: ${p.cantidad})</option>`
        ).join('');

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <select class="form-select form-select-sm mov-prod-select" required onchange="MovimientosPage.onProductRowChange(this)">
                    <option value="">Seleccione producto...</option>
                    ${options}
                </select>
            </td>
            <td><input type="number" step="0.01" min="0.01" value="1" class="form-control form-control-sm mov-cant-input" required oninput="MovimientosPage.recalculateTotal()"></td>
            <td><input type="number" step="1" min="0" value="0" class="form-control form-control-sm mov-costo-input" required oninput="MovimientosPage.recalculateTotal()"></td>
            <td class="text-end fw-bold mov-subtotal-cell" style="font-size: 13px;">$0</td>
            <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="this.closest('tr').remove(); MovimientosPage.recalculateTotal();"><i class="bi bi-x"></i></button></td>
        `;
        tbody.appendChild(tr);
        this.recalculateTotal();
    },

    onProductRowChange(selectEl) {
        const opt = selectEl.selectedOptions[0];
        const tr = selectEl.closest('tr');
        const costoInput = tr.querySelector('.mov-costo-input');
        if (opt && opt.dataset.precio) {
            costoInput.value = Math.round(Number(opt.dataset.precio));
        }
        this.recalculateTotal();
    },

    recalculateTotal() {
        let total = 0;
        document.querySelectorAll('#movDetallesRows tr').forEach(tr => {
            const cant = Number(tr.querySelector('.mov-cant-input').value || 0);
            const costo = Number(tr.querySelector('.mov-costo-input').value || 0);
            const sub = cant * costo;
            total += sub;
            tr.querySelector('.mov-subtotal-cell').textContent = '$' + Math.round(sub).toLocaleString('es-CO');
        });
        document.getElementById('movTotalCopDisplay').textContent = GamaUI.formatCOP(total);
    },

    async verDetalle(id) {
        if (!GamaAuth.requireAuth()) return;
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('movimientoDetalleModal'));
        const body = document.getElementById('detalleMovBody');
        body.innerHTML = '<div class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Cargando detalles...</div>';
        modal.show();
        try {
            const res = await GamaApi.request(`/movimientos/${id}`);
            const m = res.datos;
            document.getElementById('detalleMovTitle').textContent = `Movimiento #${m.id_movimiento} (${m.subtipo})`;
            const rows = (m.detalles || []).map(d => `
                <tr>
                    <td><code>${GamaUI.escapeHtml(d.producto?.codigo || '')}</code> ${GamaUI.escapeHtml(d.producto?.nombre || '')}</td>
                    <td>${d.cantidad} ${GamaUI.escapeHtml(d.producto?.unidad_medida || '')}</td>
                    <td>${GamaUI.formatCOP(d.costo_unitario)}</td>
                    <td class="text-end fw-bold">${GamaUI.formatCOP(Number(d.cantidad) * Number(d.costo_unitario))}</td>
                </tr>
            `).join('');

            body.innerHTML = `
                <div class="row g-3 mb-3">
                    <div class="col-md-4"><div class="stat-metric-label">Tipo</div><div class="fw-bold text-uppercase">${GamaUI.escapeHtml(m.tipo)}</div></div>
                    <div class="col-md-4"><div class="stat-metric-label">Responsable</div><div class="fw-bold">${GamaUI.escapeHtml(m.usuario?.nombre || '')}</div></div>
                    <div class="col-md-4"><div class="stat-metric-label">Fecha</div><div class="fw-bold">${GamaUI.formatDate(m.fecha, true)}</div></div>
                </div>
                <p class="small text-muted mb-3"><strong>Observación:</strong> ${GamaUI.escapeHtml(m.observacion || 'Ninguna')}</p>
                <table class="table table-sm border">
                    <thead><tr><th>Producto</th><th>Cantidad</th><th>Costo Unit.</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>${rows}</tbody>
                    <tfoot><tr><th colspan="3" class="text-end">Total:</th><th class="text-end">${GamaUI.formatCOP(m.total_cop)}</th></tr></tfoot>
                </table>
            `;
        } catch (err) {
            body.innerHTML = `<div class="alert alert-danger">${GamaUI.escapeHtml(err.message)}</div>`;
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('movimientoForm');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const tipo = document.getElementById('movTipo').value;
        const rows = Array.from(document.querySelectorAll('#movDetallesRows tr'));

        const valid = GamaValidation.validateForm(form, () => {
            if (!rows.length) return { _general: 'Debe agregar al menos un producto al movimiento.' };
            const acumulados = {};
            for (const tr of rows) {
                const sel = tr.querySelector('.mov-prod-select');
                const cant = Number(tr.querySelector('.mov-cant-input').value || 0);
                if (!sel.value) return { _general: 'Seleccione el producto en todas las filas.' };
                if (cant <= 0) return { _general: 'Todas las cantidades deben ser mayores a cero.' };
                if (tipo === 'salida') {
                    const pid = sel.value;
                    acumulados[pid] = (acumulados[pid] || 0) + cant;
                    const stockDisp = Number(sel.selectedOptions[0]?.dataset?.stock || 0);
                    if (acumulados[pid] > stockDisp) {
                        return { _general: `Stock insuficiente para el producto seleccionado (Disponible: ${stockDisp}, Solicitado acumulado: ${acumulados[pid]}).` };
                    }
                }
            }
            return null;
        });
        if (!valid) return;

        const detalles = rows.map(tr => ({
            id_producto: Number(tr.querySelector('.mov-prod-select').value),
            cantidad: Number(tr.querySelector('.mov-cant-input').value),
            costo_unitario: Number(tr.querySelector('.mov-costo-input').value)
        }));

        const payload = {
            tipo,
            subtipo: document.getElementById('movSubtipo').value,
            id_proveedor: document.getElementById('movProveedor').value ? Number(document.getElementById('movProveedor').value) : null,
            observacion: document.getElementById('movObservacion').value.trim() || null,
            detalles
        };

        try {
            const res = await GamaApi.request('/movimientos', {
                method: 'POST',
                body: payload,
                button: document.getElementById('btnGuardarMovimiento'),
                form
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('movimientoModal')).hide();
            GamaUI.toast(res.mensaje, 'success');
            await MovimientosPage.loadMovimientos();
            GamaAuth.loadNotificationsBadge();
        } catch (err) {
            if (err.status === 422) {
                GamaValidation.showAlert(form, err.message);
            } else {
                GamaUI.toast(err.message, 'danger');
            }
        }
    });
});
</script>
@endsection
