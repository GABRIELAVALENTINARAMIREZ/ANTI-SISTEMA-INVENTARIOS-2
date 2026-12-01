@extends('layouts.app')

@section('title', 'Kardex de Movimientos')
@section('page_header', 'Historial de Entradas, Salidas y Mermas')

@section('content')
<div class="card mb-4">
    <div class="card-header py-3">
        <h6 class="mb-0"><i class="bi bi-shield-lock me-2 text-danger"></i>Acceso para registrar movimientos</h6>
    </div>
    <div class="card-body">
        <p class="text-muted small">Inicie sesión con su usuario de FastStock. El token Bearer se conserva solo en esta pestaña y se revoca al cerrar sesión.</p>
        <form id="movement-login-form" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="api-identifier" class="form-label">Usuario o correo</label>
                <input id="api-identifier" class="form-control" autocomplete="username" required>
            </div>
            <div class="col-md-4">
                <label for="api-password" class="form-label">Contraseña</label>
                <input id="api-password" type="password" class="form-control" autocomplete="current-password" required>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button id="movement-login-button" type="submit" class="btn btn-primary">Iniciar sesión</button>
                <button id="movement-logout-button" type="button" class="btn btn-outline-secondary" hidden>Cerrar sesión</button>
            </div>
        </form>
        <div id="movement-auth-status" class="mt-3 small" role="status" aria-live="polite"></div>
    </div>
</div>

<div id="movement-registration" class="card mb-4" hidden>
    <div class="card-header py-3">
        <h6 class="mb-0"><i class="bi bi-plus-circle me-2 text-success"></i>Registrar entrada o salida</h6>
    </div>
    <div class="card-body">
        <form id="movement-form">
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label for="movement-type" class="form-label">Tipo</label>
                    <select id="movement-type" class="form-select" required>
                        <option value="entrada">Entrada</option>
                        <option value="salida">Salida / merma</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="movement-subtype" class="form-label">Motivo</label>
                    <input id="movement-subtype" class="form-control" maxlength="60" required placeholder="Compra, preparación, merma...">
                </div>
                <div class="col-md-3">
                    <label for="movement-supplier" class="form-label">Proveedor (opcional)</label>
                    <select id="movement-supplier" class="form-select">
                        <option value="">Sin proveedor</option>
                        @foreach($proveedores as $proveedor)
                            <option value="{{ $proveedor->id_proveedor }}">{{ $proveedor->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="movement-observation" class="form-label">Observaciones</label>
                    <input id="movement-observation" class="form-control" maxlength="1000">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Productos</h6>
                <button id="add-movement-detail" type="button" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-plus-lg"></i> Agregar producto
                </button>
            </div>
            <div id="movement-details" class="vstack gap-2">
                <div class="row g-2 align-items-end movement-detail">
                    <div class="col-md-6">
                        <label class="form-label">Producto</label>
                        <select class="form-select detail-product" required>
                            <option value="">Seleccione un producto</option>
                            @foreach($productos as $producto)
                                <option value="{{ $producto->id_producto }}" data-price="{{ $producto->precio_compra }}">{{ $producto->codigo }} - {{ $producto->nombre }} ({{ $producto->cantidad }} {{ $producto->unidad_medida }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Cantidad</label>
                        <input type="number" class="form-control detail-quantity" min="0.01" step="0.01" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Costo unitario (COP)</label>
                        <input type="number" class="form-control detail-cost" min="0" step="0.01" required>
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-outline-danger remove-movement-detail" aria-label="Quitar producto" disabled>
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button id="save-movement-button" type="submit" class="btn btn-success">
                    <i class="bi bi-check2-circle me-1"></i> Guardar movimiento
                </button>
            </div>
            <div id="movement-form-status" class="mt-3 small" role="status" aria-live="polite"></div>
        </form>
    </div>
</div>

<template id="movement-detail-template">
    <div class="row g-2 align-items-end movement-detail">
        <div class="col-md-6">
            <label class="form-label">Producto</label>
            <select class="form-select detail-product" required>
                <option value="">Seleccione un producto</option>
                @foreach($productos as $producto)
                    <option value="{{ $producto->id_producto }}" data-price="{{ $producto->precio_compra }}">{{ $producto->codigo }} - {{ $producto->nombre }} ({{ $producto->cantidad }} {{ $producto->unidad_medida }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Cantidad</label>
            <input type="number" class="form-control detail-quantity" min="0.01" step="0.01" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Costo unitario (COP)</label>
            <input type="number" class="form-control detail-cost" min="0" step="0.01" required>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-outline-danger remove-movement-detail" aria-label="Quitar producto">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    </div>
</template>

<div class="card">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-arrow-left-right me-2 text-danger"></i>Registro de Kardex</h6>
        <span class="badge bg-secondary">{{ $movimientos->count() }} operaciones</span>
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
                </tr>
            </thead>
            <tbody>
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
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        No hay movimientos de inventario registrados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
(() => {
    const tokenKey = 'gama-faststock-api-token';
    const loginForm = document.getElementById('movement-login-form');
    const loginButton = document.getElementById('movement-login-button');
    const logoutButton = document.getElementById('movement-logout-button');
    const authStatus = document.getElementById('movement-auth-status');
    const registration = document.getElementById('movement-registration');
    const movementForm = document.getElementById('movement-form');
    const movementStatus = document.getElementById('movement-form-status');
    const saveButton = document.getElementById('save-movement-button');
    const details = document.getElementById('movement-details');
    const detailTemplate = document.getElementById('movement-detail-template');

    const showStatus = (element, message, isError) => {
        element.textContent = message;
        element.className = `mt-3 small ${isError ? 'text-danger' : 'text-success'}`;
    };

    const setAuthenticated = (user) => {
        registration.hidden = false;
        loginButton.hidden = true;
        logoutButton.hidden = false;
        document.getElementById('api-identifier').disabled = true;
        document.getElementById('api-password').disabled = true;
        showStatus(authStatus, `Sesión iniciada: ${user.nombre} (${user.rol}).`, false);
    };

    const clearAuthentication = () => {
        sessionStorage.removeItem(tokenKey);
        registration.hidden = true;
        loginButton.hidden = false;
        logoutButton.hidden = true;
        document.getElementById('api-identifier').disabled = false;
        document.getElementById('api-password').disabled = false;
    };

    const apiRequest = async (path, options = {}) => {
        const headers = { 'Accept': 'application/json', ...options.headers };
        const token = sessionStorage.getItem(tokenKey);
        if (token) headers.Authorization = `Bearer ${token}`;
        if (options.body) headers['Content-Type'] = 'application/json';
        const response = await fetch(`/api/v1${path}`, { ...options, headers });
        const payload = await response.json();
        return { response, payload };
    };

    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!loginForm.reportValidity()) return;

        loginButton.disabled = true;
        showStatus(authStatus, 'Validando credenciales...', false);
        try {
            const { response, payload } = await apiRequest('/auth/login', {
                method: 'POST',
                body: JSON.stringify({
                    identificador: document.getElementById('api-identifier').value.trim(),
                    password: document.getElementById('api-password').value,
                    dispositivo: 'FastStock Web',
                }),
            });
            if (!response.ok) {
                showStatus(authStatus, payload.mensaje || 'No fue posible iniciar sesión.', true);
                return;
            }
            sessionStorage.setItem(tokenKey, payload.datos.token_acceso);
            setAuthenticated(payload.datos.usuario);
            document.getElementById('api-password').value = '';
        } catch (error) {
            showStatus(authStatus, 'No se pudo conectar con la API. Verifique la conexión e inténtelo nuevamente.', true);
        } finally {
            loginButton.disabled = false;
        }
    });

    logoutButton.addEventListener('click', async () => {
        logoutButton.disabled = true;
        try {
            const { response, payload } = await apiRequest('/auth/logout', { method: 'POST' });
            if (!response.ok) {
                showStatus(authStatus, payload.mensaje || 'No se pudo revocar la sesión. Inténtelo nuevamente.', true);
                return;
            }
            clearAuthentication();
            showStatus(authStatus, 'Sesión cerrada y token revocado.', false);
        } catch (error) {
            showStatus(authStatus, 'No se pudo conectar con la API; la sesión sigue activa. Inténtelo nuevamente.', true);
        } finally {
            logoutButton.disabled = false;
        }
    });

    document.getElementById('add-movement-detail').addEventListener('click', () => {
        details.append(detailTemplate.content.cloneNode(true));
        details.querySelectorAll('.remove-movement-detail').forEach((button) => {
            button.disabled = details.querySelectorAll('.movement-detail').length === 1;
        });
    });

    details.addEventListener('change', (event) => {
        if (event.target.matches('.detail-product')) {
            const selectedOption = event.target.selectedOptions[0];
            const costInput = event.target.closest('.movement-detail').querySelector('.detail-cost');
            if (selectedOption.dataset.price) costInput.value = selectedOption.dataset.price;
        }
    });

    details.addEventListener('click', (event) => {
        const button = event.target.closest('.remove-movement-detail');
        if (!button || details.querySelectorAll('.movement-detail').length <= 1) return;
        button.closest('.movement-detail').remove();
    });

    movementForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!movementForm.reportValidity()) return;

        const movementDetails = Array.from(details.querySelectorAll('.movement-detail')).map((row) => ({
            id_producto: Number(row.querySelector('.detail-product').value),
            cantidad: Number(row.querySelector('.detail-quantity').value),
            costo_unitario: Number(row.querySelector('.detail-cost').value),
        }));
        if (!movementDetails.length || movementDetails.some((item) => item.cantidad <= 0 || item.costo_unitario < 0)) {
            showStatus(movementStatus, 'Agregue al menos un producto con cantidad mayor que cero y costo no negativo.', true);
            return;
        }

        saveButton.disabled = true;
        showStatus(movementStatus, 'Guardando movimiento y actualizando existencias...', false);
        try {
            const { response, payload } = await apiRequest('/movimientos', {
                method: 'POST',
                body: JSON.stringify({
                    tipo: document.getElementById('movement-type').value,
                    subtipo: document.getElementById('movement-subtype').value.trim(),
                    id_proveedor: document.getElementById('movement-supplier').value || null,
                    observacion: document.getElementById('movement-observation').value.trim() || null,
                    detalles: movementDetails,
                }),
            });
            if (!response.ok) {
                const validationMessages = payload.errores
                    ? Object.values(payload.errores).flat().join(' ')
                    : '';
                showStatus(movementStatus, [payload.mensaje, validationMessages].filter(Boolean).join(' '), true);
                if (response.status === 401) clearAuthentication();
                return;
            }
            showStatus(movementStatus, payload.mensaje || 'Movimiento registrado correctamente.', false);
            window.setTimeout(() => window.location.reload(), 1000);
        } catch (error) {
            showStatus(movementStatus, 'No se pudo conectar con la API. El movimiento no fue confirmado; revise el Kardex antes de reintentar.', true);
        } finally {
            saveButton.disabled = false;
        }
    });

    const savedToken = sessionStorage.getItem(tokenKey);
    if (savedToken) {
        apiRequest('/auth/perfil')
            .then(({ response, payload }) => {
                if (response.ok) {
                    setAuthenticated(payload.datos);
                } else {
                    clearAuthentication();
                    showStatus(authStatus, payload.mensaje || 'La sesión expiró. Inicie sesión nuevamente.', true);
                }
            })
            .catch(() => showStatus(authStatus, 'No se pudo validar la sesión. Verifique la conexión con la API.', true));
    }
})();
</script>
@endsection
