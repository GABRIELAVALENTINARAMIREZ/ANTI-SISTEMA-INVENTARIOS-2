<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Lote;
use App\Services\InventarioBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LoteApiController extends BaseApiController
{
    public function __construct(private readonly InventarioBusinessService $servicio)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Lote::with(['producto', 'ubicacion']);

        if ($request->filled('id_producto')) {
            $query->where('id_producto', $request->input('id_producto'));
        }

        if ($request->boolean('vigentes_solamente', false)) {
            $query->where('dado_de_baja', false)->where('fecha_vencimiento', '>=', now()->startOfDay());
        }

        if ($request->filled('estado')) {
            $estado = $request->input('estado');
            if ($estado === 'dado_de_baja') {
                $query->where('dado_de_baja', true);
            } elseif ($estado === 'vencido') {
                $query->where('dado_de_baja', false)->where('fecha_vencimiento', '<', now()->startOfDay());
            } elseif ($estado === 'proximo_vencer') {
                $query->where('dado_de_baja', false)
                    ->where('fecha_vencimiento', '>=', now()->startOfDay())
                    ->where('fecha_vencimiento', '<=', now()->addDays(5)->endOfDay());
            } elseif ($estado === 'vigente') {
                $query->where('dado_de_baja', false)->where('fecha_vencimiento', '>', now()->addDays(5)->endOfDay());
            }
        }

        $lotes = $query->orderBy('fecha_vencimiento', 'asc')->get()->map(function ($lote) {
            $lote->append('estado');
            return $lote;
        });

        return $this->respuestaExito($lotes, 'Listado de lotes y trazabilidad');
    }

    public function store(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'numero_lote' => 'required|string|max:50|unique:lotes,numero_lote',
            'id_producto' => 'required|integer|exists:productos,id_producto',
            'cantidad' => 'required|numeric|gt:0',
            'fecha_ingreso' => 'required|date',
            'fecha_vencimiento' => 'required|date|after_or_equal:fecha_ingreso',
            'id_ubicacion' => 'nullable|integer|exists:ubicaciones,id_ubicacion',
        ], [
            'numero_lote.required' => 'El número de lote es obligatorio.',
            'numero_lote.unique' => 'El número de lote ya se encuentra registrado.',
            'id_producto.required' => 'Debe seleccionar un producto.',
            'id_producto.exists' => 'El producto seleccionado no existe.',
            'cantidad.required' => 'La cantidad del lote es obligatoria.',
            'cantidad.gt' => 'La cantidad del lote debe ser mayor a cero.',
            'fecha_ingreso.required' => 'La fecha de ingreso es obligatoria.',
            'fecha_vencimiento.required' => 'La fecha de vencimiento es obligatoria.',
            'fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a la fecha de ingreso.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos del lote inválidos', 422, $validador->errors());
        }

        $lote = Lote::create(array_merge($validador->validated(), ['dado_de_baja' => false]));
        $lote->load(['producto', 'ubicacion']);
        $lote->append('estado');

        $this->servicio->sincronizarAlertasVencimiento();
        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'CREAR_LOTE',
            'Lotes',
            "Lote registrado: {$lote->numero_lote} ({$lote->producto?->nombre})"
        );

        return $this->respuestaExito($lote, 'Lote registrado exitosamente', 201);
    }

    public function show(int $id): JsonResponse
    {
        $lote = Lote::with(['producto', 'ubicacion'])->find($id);

        if (!$lote) {
            return $this->respuestaError('Lote no encontrado', 404);
        }

        $lote->append('estado');
        return $this->respuestaExito($lote, 'Detalle de lote');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $lote = Lote::find($id);

        if (!$lote) {
            return $this->respuestaError('Lote no encontrado', 404);
        }

        $fechaIngresoReferencia = $request->input('fecha_ingreso', $lote->fecha_ingreso?->format('Y-m-d'));

        $validador = Validator::make($request->all(), [
            'numero_lote' => 'sometimes|required|string|max:50|unique:lotes,numero_lote,'.$id.',id_lote',
            'id_producto' => 'sometimes|required|integer|exists:productos,id_producto',
            'cantidad' => 'sometimes|required|numeric|min:0',
            'fecha_ingreso' => 'sometimes|required|date',
            'fecha_vencimiento' => 'sometimes|required|date'.($fechaIngresoReferencia ? '|after_or_equal:'.$fechaIngresoReferencia : ''),
            'id_ubicacion' => 'nullable|integer|exists:ubicaciones,id_ubicacion',
            'dado_de_baja' => 'nullable|boolean',
        ], [
            'numero_lote.unique' => 'El número de lote ya está asignado a otro registro.',
            'fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a la fecha de ingreso.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Error en los datos del lote', 422, $validador->errors());
        }

        $lote->update($validador->validated());
        $lote->load(['producto', 'ubicacion']);
        $lote->append('estado');

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'ACTUALIZAR_LOTE',
            'Lotes',
            "Lote actualizado: {$lote->numero_lote}"
        );

        return $this->respuestaExito($lote, 'Lote actualizado correctamente');
    }

    /**
     * Dar de baja un lote vencido o deteriorado y descontarlo como merma si corresponde.
     */
    public function baja(Request $request, int $id): JsonResponse
    {
        $lote = Lote::find($id);
        if (!$lote) {
            return $this->respuestaError('Lote no encontrado', 404);
        }

        $validador = Validator::make($request->all(), [
            'descontar_stock' => 'nullable|boolean',
            'observacion' => 'nullable|string|max:255',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Parámetros inválidos', 422, $validador->errors());
        }

        try {
            $resultado = $this->servicio->darDeBajaLote(
                $lote,
                $request->boolean('descontar_stock', true),
                $request->input('observacion'),
                $request->user()->id_usuario
            );
            $resultado['lote']->append('estado');

            return $this->respuestaExito($resultado, 'Lote dado de baja correctamente');
        } catch (ValidationException $e) {
            $primerMensaje = collect($e->errors())->flatten()->first() ?? 'No se pudo dar de baja el lote.';
            return $this->respuestaError($primerMensaje, 422, $e->errors());
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $lote = Lote::find($id);

        if (!$lote) {
            return $this->respuestaError('Lote no encontrado', 404);
        }

        $num = $lote->numero_lote;
        $lote->delete();

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'ELIMINAR_LOTE',
            'Lotes',
            "Lote eliminado: {$num}"
        );

        return $this->respuestaExito(null, 'Lote eliminado');
    }
}
