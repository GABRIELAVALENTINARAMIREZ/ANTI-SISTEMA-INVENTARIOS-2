<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Categoria;
use App\Services\InventarioBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CategoriaApiController extends BaseApiController
{
    public function __construct(private readonly InventarioBusinessService $servicio)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Categoria::withCount('productos');

        if ($request->filled('buscar')) {
            $termino = trim($request->input('buscar'));
            $query->where('nombre', 'LIKE', "%{$termino}%");
        }

        $categorias = $query->orderBy('nombre', 'asc')->get();
        return $this->respuestaExito($categorias, 'Listado de categorías');
    }

    public function store(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'nombre' => 'required|string|max:80|unique:categorias,nombre',
            'descripcion' => 'nullable|string|max:255',
            'icono' => 'nullable|string|max:40',
            'color' => 'nullable|string|max:20',
        ], [
            'nombre.required' => 'El nombre de la categoría es obligatorio.',
            'nombre.unique' => 'Ya existe una categoría con ese nombre.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos de categoría inválidos', 422, $validador->errors());
        }

        $datos = $validador->validated();
        $datos['icono'] = $datos['icono'] ?? 'bi-tag';
        $datos['color'] = $datos['color'] ?? '#1D3557';

        $categoria = Categoria::create($datos);
        $categoria->loadCount('productos');

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'CREAR_CATEGORIA',
            'Categorías',
            "Categoría creada: {$categoria->nombre}"
        );

        return $this->respuestaExito($categoria, 'Categoría creada exitosamente', 201);
    }

    public function show(int $id): JsonResponse
    {
        $categoria = Categoria::with('productos')->find($id);
        if (!$categoria) {
            return $this->respuestaError('Categoría no encontrada', 404);
        }
        return $this->respuestaExito($categoria, 'Detalle de categoría');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $categoria = Categoria::find($id);
        if (!$categoria) {
            return $this->respuestaError('Categoría no encontrada', 404);
        }

        $validador = Validator::make($request->all(), [
            'nombre' => 'sometimes|required|string|max:80|unique:categorias,nombre,'.$id.',id_categoria',
            'descripcion' => 'nullable|string|max:255',
            'icono' => 'nullable|string|max:40',
            'color' => 'nullable|string|max:20',
        ], [
            'nombre.unique' => 'Ya existe otra categoría con ese nombre.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos inválidos para actualizar', 422, $validador->errors());
        }

        $categoria->update($validador->validated());
        $categoria->loadCount('productos');

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'ACTUALIZAR_CATEGORIA',
            'Categorías',
            "Categoría actualizada: {$categoria->nombre}"
        );

        return $this->respuestaExito($categoria, 'Categoría actualizada correctamente');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $categoria = Categoria::find($id);
        if (!$categoria) {
            return $this->respuestaError('Categoría no encontrada', 404);
        }

        if ($categoria->productos()->exists()) {
            return $this->respuestaError('No se puede eliminar la categoría porque tiene productos asignados', 409);
        }

        $nombre = $categoria->nombre;
        $categoria->delete();

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'ELIMINAR_CATEGORIA',
            'Categorías',
            "Categoría eliminada: {$nombre}"
        );

        return $this->respuestaExito(null, 'Categoría eliminada');
    }
}
