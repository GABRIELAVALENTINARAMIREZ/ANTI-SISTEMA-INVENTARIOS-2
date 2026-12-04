<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Proveedor;
use App\Services\InventarioBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProveedorApiController extends BaseApiController
{
    public function __construct(private readonly InventarioBusinessService $servicio)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Proveedor::withCount('productos');

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('buscar')) {
            $termino = trim($request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('nombre', 'LIKE', "%{$termino}%")
                  ->orWhere('nit', 'LIKE', "%{$termino}%");
            });
        }

        $proveedores = $query->orderBy('nombre', 'asc')->get();
        return $this->respuestaExito($proveedores, 'Directorio de proveedores');
    }

    public function store(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'nombre' => 'required|string|max:150',
            'nit' => 'required|string|max:30|unique:proveedores,nit',
            'telefono' => 'nullable|string|max:30',
            'correo' => 'nullable|email|max:120',
            'direccion' => 'nullable|string|max:200',
            'productos_suministrados' => 'nullable|array',
            'estado' => 'nullable|in:Activo,Inactivo',
        ], [
            'nombre.required' => 'La razón social del proveedor es obligatoria.',
            'nit.required' => 'El NIT o documento tributario es obligatorio.',
            'nit.unique' => 'Ya existe un proveedor registrado con ese NIT.',
            'correo.email' => 'El formato del correo electrónico no es válido.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos de proveedor inválidos', 422, $validador->errors());
        }

        $datos = $validador->validated();
        $datos['estado'] = $datos['estado'] ?? 'Activo';

        $proveedor = Proveedor::create($datos);
        $proveedor->loadCount('productos');

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'CREAR_PROVEEDOR',
            'Proveedores',
            "Proveedor registrado: {$proveedor->nombre} (NIT: {$proveedor->nit})"
        );

        return $this->respuestaExito($proveedor, 'Proveedor registrado exitosamente', 201);
    }

    public function show(int $id): JsonResponse
    {
        $proveedor = Proveedor::with('productos')->find($id);
        if (!$proveedor) {
            return $this->respuestaError('Proveedor no encontrado', 404);
        }
        return $this->respuestaExito($proveedor, 'Detalle de proveedor');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $proveedor = Proveedor::find($id);
        if (!$proveedor) {
            return $this->respuestaError('Proveedor no encontrado', 404);
        }

        $validador = Validator::make($request->all(), [
            'nombre' => 'sometimes|required|string|max:150',
            'nit' => 'sometimes|required|string|max:30|unique:proveedores,nit,'.$id.',id_proveedor',
            'telefono' => 'nullable|string|max:30',
            'correo' => 'nullable|email|max:120',
            'direccion' => 'nullable|string|max:200',
            'productos_suministrados' => 'nullable|array',
            'estado' => 'nullable|in:Activo,Inactivo',
        ], [
            'nit.unique' => 'El NIT ya corresponde a otro proveedor.',
            'correo.email' => 'El formato del correo electrónico no es válido.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Error al actualizar datos de proveedor', 422, $validador->errors());
        }

        $proveedor->update($validador->validated());
        $proveedor->loadCount('productos');

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'ACTUALIZAR_PROVEEDOR',
            'Proveedores',
            "Proveedor actualizado: {$proveedor->nombre}"
        );

        return $this->respuestaExito($proveedor, 'Proveedor actualizado correctamente');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $proveedor = Proveedor::find($id);
        if (!$proveedor) {
            return $this->respuestaError('Proveedor no encontrado', 404);
        }

        if ($proveedor->productos()->exists() || $proveedor->movimientos()->exists()) {
            return $this->respuestaError('No se puede eliminar el proveedor porque tiene productos o movimientos vinculados', 409);
        }

        $nombre = $proveedor->nombre;
        $proveedor->delete();

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'ELIMINAR_PROVEEDOR',
            'Proveedores',
            "Proveedor eliminado: {$nombre}"
        );

        return $this->respuestaExito(null, 'Proveedor eliminado correctamente');
    }
}
