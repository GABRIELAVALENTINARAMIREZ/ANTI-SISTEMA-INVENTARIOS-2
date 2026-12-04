@extends('layouts.app')

@section('title', 'Reportes')
@section('page_header', 'Métricas de Existencias y Valoración')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="text-muted" style="font-size: 12px;">
        Valoración financiera, alertas críticas de reposición y trazabilidad de auditoría
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="ReportesPage.refresh(this)">
            <i class="bi bi-arrow-clockwise me-1"></i> Sincronizar API
        </button>
        <button type="button" class="btn btn-sm btn-outline-dark" onclick="ReportesPage.exportarCSV()">
            <i class="bi bi-download me-1"></i> Exportar Stock Crítico (CSV)
        </button>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card p-3 bg-primary text-white" style="border: 1px solid var(--gama-info) !important;">
            <span class="text-white-50 text-uppercase" style="font-size: 11px; font-weight: 700; letter-spacing: 0.06em;">Valor Total del Inventario</span>
            <h2 id="repValorTotal" class="fw-bold mt-1 mb-0" style="font-family: var(--font-display); font-size: 32px;">${{ number_format($valorInventario, 0, ',', '.') }} COP</h2>
            <small class="text-white-50 mt-1" style="font-size: 11px;">Costo ponderado de insumos en bodega</small>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-3 bg-dark text-white" style="border: 1px solid #334155 !important;">
            <span class="text-white-50 text-uppercase" style="font-size: 11px; font-weight: 700; letter-spacing: 0.06em;">Total de Unidades / Insumos</span>
            <h2 id="repTotalItems" class="fw-bold mt-1 mb-0" style="font-family: var(--font-display); font-size: 32px;">{{ number_format($totalItems, 0, ',', '.') }}</h2>
            <small class="text-white-50 mt-1" style="font-size: 11px;">Suma global de existencias registradas</small>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-exclamation-octagon me-2 text-warning"></i>Insumos Críticos Bajo Stock Mínimo</h6>
        <span id="repBajoStockBadge" class="badge bg-danger">{{ $productosBajoStock->count() }} críticos</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table id="repBajoStockTable" class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Stock Actual</th>
                        <th>Stock Mínimo</th>
                        <th>Déficit</th>
                        <th class="text-end">Acción Sugerida</th>
                    </tr>
                </thead>
                <tbody id="repBajoStockBody">
                    @forelse($productosBajoStock as $p)
                    <tr>
                        <td><strong style="font-size: 14px;">{{ $p->nombre }}</strong></td>
                        <td class="text-danger fw-bold" style="font-family: var(--font-display); font-size: 15px;">{{ $p->cantidad }} {{ $p->unidad_medida }}</td>
                        <td class="text-muted" style="font-size: 13px;">{{ $p->stock_minimo }} {{ $p->unidad_medida }}</td>
                        <td><span class="badge bg-danger">{{ max(0, $p->stock_minimo - $p->cantidad) }} faltantes</span></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-success" style="color: var(--gama-success) !important; border-color: var(--gama-success) !important;" onclick="ReportesPage.openReabastecerModal({{ $p->id_producto }}, '{{ addslashes($p->nombre) }}', {{ max(1, $p->stock_minimo - $p->cantidad + 10) }}, {{ $p->precio_compra }}, {{ $p->id_proveedor ?? 'null' }})">
                                <i class="bi bi-cart-plus me-1"></i> Reabastecer Ahora
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            <i class="bi bi-shield-check text-success fs-3 d-block mb-1"></i>
                            No hay productos en estado crítico de stock.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bitácora de Auditoría -->
<div class="card">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-shield-check me-2 text-primary"></i>Bitácora de Auditoría Reciente</h6>
        <span class="badge bg-secondary">Últimos eventos</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Módulo</th>
                        <th>Acción</th>
                        <th>Usuario</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody id="repAuditoriaBody">
                    @forelse($auditorias ?? [] as $a)
                    <tr>
                        <td class="text-muted" style="font-size: 12px;">{{ $a->fecha ? $a->fecha->format('d/m/Y H:i') : '' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $a->modulo }}</span></td>
                        <td><code style="font-size: 11px;">{{ $a->accion }}</code></td>
                        <td style="font-size: 12px;">{{ $a->usuario?->nombre ?? 'Sistema' }}</td>
                        <td class="text-muted" style="font-size: 12px;">{{ $a->detalle }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">No hay registros de auditoría disponibles.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Reabastecer Rápido -->
<div class="modal fade" id="reabastecerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="reabastecerForm" novalidate>
                <div class="modal-header">
                    <h5 id="reabastecerTitle" class="modal-title"><i class="bi bi-cart-plus me-2 text-success"></i>Orden de Compra / Reabastecimiento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>
                    <input type="hidden" id="reabProdId">
                    <input type="hidden" id="reabProvId">

                    <div class="mb-3">
                        <label class="form-label">Producto</label>
                        <input type="text" id="reabProdNombre" class="form-control" readonly>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Cantidad a Ingresar *</label>
                            <input type="number" step="0.01" min="0.01" name="cantidad" id="reabCantidad" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Costo Unitario (COP) *</label>
                            <input type="number" step="1" min="0" name="costo_unitario" id="reabCosto" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Observación / Nº Factura</label>
                        <input type="text" name="observacion" id="reabObs" class="form-control" maxlength="300" placeholder="Reposición desde reporte crítico">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnGuardarReabastecer" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Registrar Entrada
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const ReportesPage = {
    bajoStockCache: @json($productosBajoStock),

    async refresh(btn = null) {
        if (!GamaAuth.requireAuth()) return;
        try {
            const res = await GamaApi.request('/dashboard/resumen', { button: btn });
            const d = res.datos;
            document.getElementById('repValorTotal').textContent = GamaUI.formatCOP(d.kpis.valor_inventario_cop);
            document.getElementById('repTotalItems').textContent = Math.round(Number(d.kpis.total_unidades || 0)).toLocaleString('es-CO');
            this.bajoStockCache = d.productos_bajo_stock || [];
            this.renderBajoStock();

            if (GamaAuth.hasRole('Administrador', 'Encargado de inventario')) {
                const aud = await GamaApi.request('/auditoria');
                this.renderAuditoria(aud.datos?.data || []);
            }
            if (btn) GamaUI.toast('Reportes actualizados correctamente.', 'success');
        } catch (err) {
            if (btn) GamaUI.toast(err.message, 'danger');
        }
    },

    renderBajoStock() {
        const tbody = document.getElementById('repBajoStockBody');
        document.getElementById('repBajoStockBadge').textContent = `${this.bajoStockCache.length} críticos`;
        if (!this.bajoStockCache.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted"><i class="bi bi-shield-check text-success fs-3 d-block mb-1"></i>No hay productos en estado crítico de stock.</td></tr>';
            return;
        }
        tbody.innerHTML = this.bajoStockCache.map(p => {
            const deficit = Math.max(0, Number(p.stock_minimo) - Number(p.cantidad));
            const sugerido = Math.max(1, deficit + 10);
            return `
                <tr>
                    <td><strong style="font-size: 14px;">${GamaUI.escapeHtml(p.nombre)}</strong></td>
                    <td class="text-danger fw-bold" style="font-family: var(--font-display); font-size: 15px;">${p.cantidad} ${GamaUI.escapeHtml(p.unidad_medida)}</td>
                    <td class="text-muted" style="font-size: 13px;">${p.stock_minimo} ${GamaUI.escapeHtml(p.unidad_medida)}</td>
                    <td><span class="badge bg-danger">${deficit} faltantes</span></td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-success" style="color: var(--gama-success) !important; border-color: var(--gama-success) !important;" onclick="ReportesPage.openReabastecerModal(${p.id_producto}, '${GamaUI.escapeHtml(p.nombre).replace(/'/g, "\\'")}', ${sugerido}, ${p.precio_compra}, ${p.id_proveedor || 'null'})">
                            <i class="bi bi-cart-plus me-1"></i> Reabastecer Ahora
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    },

    renderAuditoria(lista) {
        const tbody = document.getElementById('repAuditoriaBody');
        if (!lista.length) return;
        tbody.innerHTML = lista.slice(0, 15).map(a => `
            <tr>
                <td class="text-muted" style="font-size: 12px;">${GamaUI.formatDate(a.fecha, true)}</td>
                <td><span class="badge bg-light text-dark border">${GamaUI.escapeHtml(a.modulo)}</span></td>
                <td><code style="font-size: 11px;">${GamaUI.escapeHtml(a.accion)}</code></td>
                <td style="font-size: 12px;">${GamaUI.escapeHtml(a.usuario?.nombre || 'Sistema')}</td>
                <td class="text-muted" style="font-size: 12px;">${GamaUI.escapeHtml(a.detalle || '')}</td>
            </tr>
        `).join('');
    },

    openReabastecerModal(idProducto, nombre, cantidadSugerida, costo, idProveedor) {
        if (!GamaAuth.requireAuth()) return;
        const form = document.getElementById('reabastecerForm');
        GamaValidation.clearErrors(form);
        document.getElementById('reabProdId').value = idProducto;
        document.getElementById('reabProvId').value = idProveedor || '';
        document.getElementById('reabProdNombre').value = nombre;
        document.getElementById('reabCantidad').value = cantidadSugerida;
        document.getElementById('reabCosto').value = Math.round(Number(costo || 0));
        document.getElementById('reabObs').value = `Reposición rápida de ${nombre}`;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('reabastecerModal')).show();
    },

    exportarCSV() {
        const filas = [['Codigo', 'Producto', 'Stock Actual', 'Stock Minimo', 'Unidad']];
        this.bajoStockCache.forEach(p => {
            filas.push([p.codigo || '', p.nombre || '', p.cantidad, p.stock_minimo, p.unidad_medida || '']);
        });
        const csv = filas.map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n');
        const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `gama_stock_critico_${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
        GamaUI.toast('Archivo CSV exportado correctamente.', 'success');
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('reabastecerForm');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!GamaValidation.validateForm(form)) return;
        const payload = {
            tipo: 'entrada',
            subtipo: 'Compra a proveedor',
            id_proveedor: document.getElementById('reabProvId').value ? Number(document.getElementById('reabProvId').value) : null,
            observacion: document.getElementById('reabObs').value.trim() || 'Reposición desde reportes',
            detalles: [{
                id_producto: Number(document.getElementById('reabProdId').value),
                cantidad: Number(document.getElementById('reabCantidad').value),
                costo_unitario: Number(document.getElementById('reabCosto').value)
            }]
        };
        try {
            const res = await GamaApi.request('/movimientos', {
                method: 'POST',
                body: payload,
                button: document.getElementById('btnGuardarReabastecer'),
                form
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('reabastecerModal')).hide();
            GamaUI.toast(res.mensaje, 'success');
            await ReportesPage.refresh();
            GamaAuth.loadNotificationsBadge();
        } catch (err) {
            if (err.status !== 422) GamaUI.toast(err.message, 'danger');
        }
    });
});
</script>
@endsection
