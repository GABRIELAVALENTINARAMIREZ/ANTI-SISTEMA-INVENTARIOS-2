<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Receta;
use App\Services\InventarioBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RecetaApiController extends BaseApiController
{
    public function __construct(private readonly InventarioBusinessService $servicio)
    {
    }

    public function index(): JsonResponse
    {
        $recetas = Receta::with('ingredientes.producto')->orderBy('nombre', 'asc')->get();
        return $this->respuestaExito($recetas, 'Recetario culinario');
    }

    public function store(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'nombre' => 'required|string|max:120|unique:recetas,nombre',
            'categoria_menu' => 'required|string|max:80',
            'precio_venta' => 'required|numeric|min:0',
            'tiempo_preparacion_min' => 'nullable|integer|min:1|max:480',
            'ingredientes' => 'required|array|min:1',
            'ingredientes.*.id_producto' => 'required|integer|distinct|exists:productos,id_producto',
            'ingredientes.*.cantidad' => 'required|numeric|gt:0',
        ], [
            'nombre.required' => 'El nombre de la receta es obligatorio.',
            'nombre.unique' => 'Ya existe una receta registrada con ese nombre.',
            'categoria_menu.required' => 'La categoría de menú es obligatoria.',
            'precio_venta.required' => 'El precio de venta es obligatorio.',
            'precio_venta.min' => 'El precio de venta no puede ser negativo.',
            'ingredientes.required' => 'Debe agregar al menos un ingrediente a la receta.',
            'ingredientes.min' => 'Debe agregar al menos un ingrediente a la receta.',
            'ingredientes.*.id_producto.distinct' => 'No repita el mismo ingrediente en una receta.',
            'ingredientes.*.id_producto.exists' => 'Uno de los ingredientes seleccionados no existe.',
            'ingredientes.*.cantidad.gt' => 'La cantidad de cada ingrediente debe ser mayor a cero.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos de receta inválidos', 422, $validador->errors());
        }

        DB::beginTransaction();
        try {
            $receta = Receta::create([
                'nombre' => $request->input('nombre'),
                'categoria_menu' => $request->input('categoria_menu'),
                'precio_venta' => $request->input('precio_venta'),
                'tiempo_preparacion_min' => $request->input('tiempo_preparacion_min', 10),
            ]);

            foreach ($request->input('ingredientes') as $ing) {
                $receta->ingredientes()->create([
                    'id_producto' => $ing['id_producto'],
                    'cantidad' => $ing['cantidad'],
                ]);
            }

            DB::commit();

            $receta->load('ingredientes.producto');
            $this->servicio->registrarAuditoria(
                $request->user()?->id_usuario,
                'CREAR_RECETA',
                'Recetas',
                "Receta creada: {$receta->nombre}"
            );

            return $this->respuestaExito($receta, 'Receta creada exitosamente', 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al crear receta', ['error' => $e->getMessage()]);
            return $this->respuestaError('Error interno al guardar la receta.', 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        $receta = Receta::with('ingredientes.producto')->find($id);

        if (!$receta) {
            return $this->respuestaError('Receta no encontrada', 404);
        }

        return $this->respuestaExito($receta, 'Detalle de receta');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $receta = Receta::find($id);

        if (!$receta) {
            return $this->respuestaError('Receta no encontrada', 404);
        }

        $validador = Validator::make($request->all(), [
            'nombre' => 'sometimes|required|string|max:120|unique:recetas,nombre,'.$id.',id_receta',
            'categoria_menu' => 'sometimes|required|string|max:80',
            'precio_venta' => 'sometimes|required|numeric|min:0',
            'tiempo_preparacion_min' => 'nullable|integer|min:1|max:480',
            'ingredientes' => 'sometimes|required|array|min:1',
            'ingredientes.*.id_producto' => 'required_with:ingredientes|integer|distinct|exists:productos,id_producto',
            'ingredientes.*.cantidad' => 'required_with:ingredientes|numeric|gt:0',
        ], [
            'nombre.unique' => 'Ya existe otra receta con ese nombre.',
            'ingredientes.min' => 'La receta debe tener al menos un ingrediente.',
            'ingredientes.*.id_producto.distinct' => 'No repita el mismo ingrediente en una receta.',
            'ingredientes.*.cantidad.gt' => 'La cantidad de cada ingrediente debe ser mayor a cero.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos inválidos para actualizar', 422, $validador->errors());
        }

        DB::beginTransaction();
        try {
            $datos = $validador->validated();
            unset($datos['ingredientes']);

            $receta->update($datos);

            if ($request->has('ingredientes')) {
                $receta->ingredientes()->delete();
                foreach ($request->input('ingredientes') as $ing) {
                    $receta->ingredientes()->create([
                        'id_producto' => $ing['id_producto'],
                        'cantidad' => $ing['cantidad'],
                    ]);
                }
            }

            DB::commit();
            $receta->load('ingredientes.producto');

            $this->servicio->registrarAuditoria(
                $request->user()?->id_usuario,
                'ACTUALIZAR_RECETA',
                'Recetas',
                "Receta actualizada: {$receta->nombre}"
            );

            return $this->respuestaExito($receta, 'Receta actualizada');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al actualizar receta', ['error' => $e->getMessage()]);
            return $this->respuestaError('Error interno al actualizar la receta.', 500);
        }
    }

    /**
     * Prepara N porciones de la receta, descontando sus ingredientes del inventario de forma atómica.
     */
    public function preparar(Request $request, int $id): JsonResponse
    {
        $receta = Receta::find($id);
        if (!$receta) {
            return $this->respuestaError('Receta no encontrada', 404);
        }

        $validador = Validator::make($request->all(), [
            'porciones' => 'required|integer|min:1|max:1000',
            'observacion' => 'nullable|string|max:300',
        ], [
            'porciones.required' => 'Debe indicar la cantidad de porciones a preparar.',
            'porciones.integer' => 'La cantidad de porciones debe ser un número entero.',
            'porciones.min' => 'Debe preparar al menos 1 porción.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos inválidos para preparar receta', 422, $validador->errors());
        }

        try {
            $resultado = $this->servicio->prepararReceta(
                $receta,
                (int) $request->input('porciones'),
                $request->input('observacion'),
                $request->user()->id_usuario
            );

            return $this->respuestaExito(
                $resultado,
                "Se prepararon {$resultado['porciones']} porción(es) de {$receta->nombre} y se descontó el inventario."
            );
        } catch (ValidationException $e) {
            $primerMensaje = collect($e->errors())->flatten()->first() ?? 'No hay existencias suficientes para preparar la receta.';
            return $this->respuestaError($primerMensaje, 422, $e->errors());
        } catch (\Throwable $e) {
            Log::error('Error al preparar receta', ['error' => $e->getMessage()]);
            return $this->respuestaError('Error interno al descontar ingredientes de la receta.', 500);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $receta = Receta::find($id);

        if (!$receta) {
            return $this->respuestaError('Receta no encontrada', 404);
        }

        $nombre = $receta->nombre;
        $receta->delete();

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'ELIMINAR_RECETA',
            'Recetas',
            "Receta eliminada: {$nombre}"
        );

        return $this->respuestaExito(null, 'Receta eliminada correctamente');
    }
}
