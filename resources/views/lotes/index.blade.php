@extends('layouts.app')

@section('title', 'Control de Lotes')
@section('page_header', 'Trazabilidad y Fechas de Vencimiento de Lotes')

@section('content')
<div class="card mb-4">
    <div class="card-body p-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-4">
                <select id="lotesEstadoFilter" class="form-select">
                    <option value="">Todos los estados</option>
                    <option value="vigente">Vigentes</option>
                    <option value="proximo_vencer">Próximos a Vencer (&lt;= 5 días)</option>
                    <option value="vencido">Vencidos</option>
                    <option value="dado_de_baja">Dados de baja</option>
                </select>
            </div>
            <div class="col-md-8 d-flex gap-2 justify-content-md-end">
                <button type="button" class="btn btn-outline-primary" onclick="LotesPage.loadLotes(this)">
                    <i class="bi bi-funnel me-1"></i> Filtrar Lotes
                </button>
                <button type="button" class="btn btn-primary" data-requires-role="Administrador,Encargado de inventario" onclick="LotesPage.openCreateModal()">
                    <i class="bi bi-plus-lg me-1"></i> Registrar Lote
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-calendar-check me-2 text-danger"></i>Lotes Registrados</h6>
        <span id="lotesCountBadge" class="badge bg-secondary">{{ $lotes->count() }} lotes</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nº Lote</th>
                    <th>Producto</th>
                    <th>Ubicación</th>
                    <th>Cantidad</th>
                    <th>Fecha Ingreso</th>
                    <th>Fecha Vencimiento</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="lotesTableBody">
                @forelse($lotes as $l)
                <tr class="{{ $l->dado_de_baja ? 'opacity-50' : '' }}">
                    <td><code style="font-size: 12px; background-color: var(--gama-bg-canvas); padding: 2px 6px; border-radius: var(--radius-badges); border: 1px solid var(--gama-border-hairline);">{{ $l->numero_lote }}</code></td>
                    <td><strong style="font-size: 14px;">{{ $l->producto?->nombre }}</strong></td>
                    <td class="text-muted" style="font-size: 12px;">{{ $l->ubicacion?->nombre ?? 'N/A' }}</td>
                    <td class="fw-bold" style="font-family: var(--font-display); font-size: 14px;">
                        {{ $l->cantidad }} <span class="fw-normal text-muted" style="font-family: var(--font-ui); font-size: 11px;">{{ $l->producto?->unidad_medida }}</span>
                    </td>
                    <td class="text-muted" style="font-size: 12px;">{{ $l->fecha_ingreso ? $l->fecha_ingreso->format('d/m/Y') : '' }}</td>
                    <td class="text-muted" style="font-size: 12px;">{{ $l->fecha_vencimiento ? $l->fecha_vencimiento->format('d/m/Y') : '' }}</td>
                    <td>
                        @if($l->dado_de_baja)
                            <span class="badge bg-secondary">Dado de Baja</span>
                        @else
                            @php $estado = $l->estado; @endphp
                            @if($estado == 'vencido')
                                <span class="badge bg-danger">Vencido</span>
                            @elseif($estado == 'proximo_vencer')
                                <span class="badge bg-warning text-dark">Próximo a Vencer</span>
                            @else
                                <span class="badge bg-success">Vigente</span>
                            @endif
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-action-group">
                            @if(!$l->dado_de_baja)
                            <button type="button" class="btn btn-outline-warning text-dark" data-requires-role="Administrador,Encargado de inventario" onclick="LotesPage.darDeBaja({{ $l->id_lote }}, '{{ addslashes($l->numero_lote) }}')" title="Dar de baja" aria-label="Dar de baja lote {{ $l->numero_lote }}">
                                <i class="bi bi-archive"></i>
                            </button>
                            @endif
                            <button type="button" class="btn btn-outline-primary" data-requires-role="Administrador,Encargado de inventario" onclick="LotesPage.openEditModal({{ $l->id_lote }})" title="Editar" aria-label="Editar lote {{ $l->numero_lote }}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="LotesPage.confirmDelete({{ $l->id_lote }}, '{{ addslashes($l->numero_lote) }}')" title="Eliminar" aria-label="Eliminar lote {{ $l->numero_lote }}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        No hay lotes registrados actualmente.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear / Editar Lote -->
<div class="modal fade" id="loteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="loteForm" novalidate>
                <div class="modal-header">
                    <h5 id="loteModalTitle" class="modal-title">Registrar Lote</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert class="alert alert-danger d-none py-2 small" style="border-radius: var(--radius-inputs);"></div>
                    <input type="hidden" id="loteId">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Número de Lote *</label>
                            <input type="text" name="numero_lote" id="loteNumero" class="form-control" required maxlength="50" placeholder="Ej: LOT-2026-099">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Cantidad *</label>
                            <input type="number" step="0.01" min="0.01" name="cantidad" id="loteCantidad" class="form-control" required value="10">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Producto *</label>
                            <select name="id_producto" id="loteProducto" class="form-select" required>
                                <option value="">Seleccione un producto...</option>
                                @foreach($productos as $p)
                                    <option value="{{ $p->id_producto }}">{{ $p->codigo }} - {{ $p->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha Ingreso *</label>
                            <input type="date" name="fecha_ingreso" id="loteIngreso" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha Vencimiento *</label>
                            <input type="date" name="fecha_vencimiento" id="loteVencimiento" class="form-control" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Ubicación</label>
                            <select name="id_ubicacion" id="loteUbicacion" class="form-select">
                                <option value="">Sin ubicación específica</option>
                                @foreach($ubicaciones as $ub)
                                    <option value="{{ $ub->id_ubicacion }}">{{ $ub->nombre }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnGuardarLote" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Guardar Lote
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const LotesPage = {
    async loadLotes(btn = null) {
        if (!GamaAuth.requireAuth()) return;
        const estado = document.getElementById('lotesEstadoFilter').value;
        const qs = estado ? `?estado=${encodeURIComponent(estado)}` : '';
        try {
            const res = await GamaApi.request('/lotes' + qs, { button: btn });
            const items = res.datos || [];
            document.getElementById('lotesCountBadge').textContent = `${items.length} lotes`;
            const tbody = document.getElementById('lotesTableBody');
            if (!items.length) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-5 text-muted">No se encontraron lotes con el filtro seleccionado.</td></tr>';
                return;
            }
            tbody.innerHTML = items.map(l => {
                let badge = '<span class="badge bg-success">Vigente</span>';
                if (l.dado_de_baja) badge = '<span class="badge bg-secondary">Dado de Baja</span>';
                else if (l.estado === 'vencido') badge = '<span class="badge bg-danger">Vencido</span>';
                else if (l.estado === 'proximo_vencer') badge = '<span class="badge bg-warning text-dark">Próximo a Vencer</span>';

                return `
                    <tr class="${l.dado_de_baja ? 'opacity-50' : ''}">
                        <td><code style="font-size: 12px; background-color: var(--gama-bg-canvas); padding: 2px 6px; border-radius: var(--radius-badges); border: 1px solid var(--gama-border-hairline);">${GamaUI.escapeHtml(l.numero_lote)}</code></td>
                        <td><strong style="font-size: 14px;">${GamaUI.escapeHtml(l.producto?.nombre || '')}</strong></td>
                        <td class="text-muted" style="font-size: 12px;">${GamaUI.escapeHtml(l.ubicacion?.nombre || 'N/A')}</td>
                        <td class="fw-bold" style="font-family: var(--font-display); font-size: 14px;">${l.cantidad} <span class="fw-normal text-muted" style="font-family: var(--font-ui); font-size: 11px;">${GamaUI.escapeHtml(l.producto?.unidad_medida || '')}</span></td>
                        <td class="text-muted" style="font-size: 12px;">${GamaUI.formatDate(l.fecha_ingreso)}</td>
                        <td class="text-muted" style="font-size: 12px;">${GamaUI.formatDate(l.fecha_vencimiento)}</td>
                        <td>${badge}</td>
                        <td class="text-end">
                            <div class="btn-group btn-action-group">
                                ${!l.dado_de_baja ? `<button type="button" class="btn btn-outline-warning text-dark" data-requires-role="Administrador,Encargado de inventario" onclick="LotesPage.darDeBaja(${l.id_lote}, '${GamaUI.escapeHtml(l.numero_lote).replace(/'/g, "\\'")}')" title="Dar de baja"><i class="bi bi-archive"></i></button>` : ''}
                                <button type="button" class="btn btn-outline-primary" data-requires-role="Administrador,Encargado de inventario" onclick="LotesPage.openEditModal(${l.id_lote})" title="Editar"><i class="bi bi-pencil"></i></button>
                                <button type="button" class="btn btn-outline-danger" data-requires-role="Administrador" data-action-type="delete" onclick="LotesPage.confirmDelete(${l.id_lote}, '${GamaUI.escapeHtml(l.numero_lote).replace(/'/g, "\\'")}')" title="Eliminar"><i class="bi bi-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
            GamaAuth.applyRoleVisibility();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    openCreateModal() {
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        const form = document.getElementById('loteForm');
        form.reset();
        document.getElementById('loteId').value = '';
        document.getElementById('loteIngreso').value = new Date().toISOString().split('T')[0];
        document.getElementById('loteModalTitle').textContent = 'Registrar Lote';
        GamaValidation.clearErrors(form);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('loteModal')).show();
    },

    async openEditModal(id) {
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        const form = document.getElementById('loteForm');
        GamaValidation.clearErrors(form);
        try {
            const res = await GamaApi.request(`/lotes/${id}`);
            const l = res.datos;
            document.getElementById('loteId').value = l.id_lote;
            document.getElementById('loteNumero').value = l.numero_lote || '';
            document.getElementById('loteCantidad').value = l.cantidad ?? 0;
            document.getElementById('loteProducto').value = l.id_producto || '';
            document.getElementById('loteIngreso').value = (l.fecha_ingreso || '').substring(0, 10);
            document.getElementById('loteVencimiento').value = (l.fecha_vencimiento || '').substring(0, 10);
            document.getElementById('loteUbicacion').value = l.id_ubicacion || '';
            document.getElementById('loteModalTitle').textContent = `Editar Lote: ${l.numero_lote}`;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('loteModal')).show();
        } catch (err) {
            GamaUI.toast(err.message, 'danger');
        }
    },

    darDeBaja(id, numero) {
        if (!GamaAuth.requireAuth(['Administrador', 'Encargado de inventario'])) return;
        GamaUI.confirmAction({
            title: 'Dar de Baja Lote',
            message: `¿Confirma dar de baja el lote ${numero} y descontar su saldo como merma en Kardex?`,
            confirmText: 'Dar de Baja',
            confirmClass: 'btn-warning',
            onConfirm: async () => {
                try {
                    const res = await GamaApi.request(`/lotes/${id}/baja`, {
                        method: 'POST',
                        body: { descontar_stock: true }
                    });
                    GamaUI.toast(res.mensaje, 'success');
                    await this.loadLotes();
                    GamaAuth.loadNotificationsBadge();
                } catch (err) {
                    GamaUI.toast(err.message, 'danger');
                }
            }
        });
    },

    confirmDelete(id, numero) {
        if (!GamaAuth.requireAuth(['Administrador'])) return;
        GamaUI.confirmAction({
            title: 'Eliminar Lote',
            message: `¿Está seguro de eliminar el lote ${numero}?`,
            confirmText: 'Eliminar Lote',
            onConfirm: async () => {
                try {
                    const res = await GamaApi.request(`/lotes/${id}`, { method: 'DELETE' });
                    GamaUI.toast(res.mensaje, 'success');
                    await this.loadLotes();
                } catch (err) {
                    GamaUI.toast(err.message, 'danger');
                }
            }
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('loteForm');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const valid = GamaValidation.validateForm(form, () => {
            const ing = document.getElementById('loteIngreso').value;
            const venc = document.getElementById('loteVencimiento').value;
            if (ing && venc && venc < ing) {
                return { fecha_vencimiento: 'La fecha de vencimiento no puede ser anterior a la fecha de ingreso.' };
            }
            return null;
        });
        if (!valid) return;

        const id = document.getElementById('loteId').value;
        const payload = {
            numero_lote: document.getElementById('loteNumero').value.trim(),
            id_producto: Number(document.getElementById('loteProducto').value),
            cantidad: Number(document.getElementById('loteCantidad').value),
            fecha_ingreso: document.getElementById('loteIngreso').value,
            fecha_vencimiento: document.getElementById('loteVencimiento').value,
            id_ubicacion: document.getElementById('loteUbicacion').value ? Number(document.getElementById('loteUbicacion').value) : null
        };

        try {
            const res = await GamaApi.request(id ? `/lotes/${id}` : '/lotes', {
                method: id ? 'PUT' : 'POST',
                body: payload,
                button: document.getElementById('btnGuardarLote'),
                form
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('loteModal')).hide();
            GamaUI.toast(res.mensaje, 'success');
            await LotesPage.loadLotes();
            GamaAuth.loadNotificationsBadge();
        } catch (err) {
            if (err.status !== 422) GamaUI.toast(err.message, 'danger');
        }
    });
});
</script>
@endsection
