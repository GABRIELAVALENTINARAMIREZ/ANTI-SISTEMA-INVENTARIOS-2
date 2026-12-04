<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Movimiento;
use App\Services\InventarioBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MovimientoApiController extends BaseApiController
{
    public function __construct(private readonly InventarioBusinessService $servicio)
    {
    }

    /**
     * Listar movimientos de inventario con filtros de Kardex.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Movimiento::with(['usuario', 'proveedor', 'detalles.producto']);

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }

        if ($request->filled('subtipo')) {
            $query->where('subtipo', $request->input('subtipo'));
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha', '>=', $request->input('fecha_desde'));
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha', '<=', $request->input('fecha_hasta'));
        }

        $perPage = min(max((int) $request->input('por_pagina', 50), 1), 200);
        $movimientos = $query->orderBy('fecha', 'desc')->orderBy('id_movimiento', 'desc')->paginate($perPage);

        return $this->respuestaExito($movimientos, 'Historial de movimientos obtenido');
    }

    /**
     * Registrar un movimiento atómico (cabecera + detalle + actualización de stock + auditoría).
     */
    public function store(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'tipo' => 'required|in:entrada,salida',
            'subtipo' => 'required|string|max:60',
            'id_proveedor' => 'nullable|integer|exists:proveedores,id_proveedor',
            'observacion' => 'nullable|string|max:500',
            'detalles' => 'required|array|min:1',
            'detalles.*.id_producto' => 'required|integer|exists:productos,id_producto',
            'detalles.*.cantidad' => 'required|numeric|gt:0',
            'detalles.*.costo_unitario' => 'required|numeric|min:0',
        ], [
            'tipo.required' => 'Debe seleccionar el tipo de movimiento (entrada o salida).',
            'tipo.in' => 'El tipo de movimiento debe ser entrada o salida.',
            'subtipo.required' => 'Debe especificar el motivo o subtipo del movimiento.',
            'id_proveedor.exists' => 'El proveedor seleccionado no existe.',
            'detalles.required' => 'Debe incluir al menos un ítem en los detalles del movimiento.',
            'detalles.min' => 'Debe agregar al menos un producto al movimiento.',
            'detalles.*.id_producto.exists' => 'Uno de los productos indicados no existe en el catálogo.',
            'detalles.*.cantidad.gt' => 'La cantidad de cada ítem debe ser mayor a cero.',
            'detalles.*.costo_unitario.min' => 'El costo unitario no puede ser negativo.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos de movimiento inválidos', 422, $validador->errors());
        }

        try {
            $movimiento = $this->servicio->aplicarMovimiento(
                $validador->validated(),
                $request->user()->id_usuario
            );

            return $this->respuestaExito($movimiento, 'Movimiento de inventario procesado exitosamente', 201);
        } catch (ValidationException $e) {
            $primerMensaje = collect($e->errors())->flatten()->first() ?? 'Stock insuficiente para realizar la operación.';
            return $this->respuestaError($primerMensaje, 422, $e->errors());
        } catch (\Throwable $e) {
            Log::error('Error interno al registrar movimiento', ['error' => $e->getMessage()]);
            return $this->respuestaError('Error interno al procesar el movimiento de inventario.', 500);
        }
    }

    /**
     * Consultar detalle de un movimiento.
     */
    public function show(int $id): JsonResponse
    {
        $movimiento = Movimiento::with(['usuario', 'proveedor', 'detalles.producto'])->find($id);

        if (!$movimiento) {
            return $this->respuestaError('Movimiento no encontrado', 404);
        }

        return $this->respuestaExito($movimiento, 'Detalle de movimiento obtenido');
    }
}
