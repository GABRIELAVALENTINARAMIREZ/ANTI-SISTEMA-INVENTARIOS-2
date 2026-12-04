<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Services\InventarioBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UsuarioApiController extends BaseApiController
{
    public function __construct(private readonly InventarioBusinessService $servicio)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = User::with('rol');

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('buscar')) {
            $termino = trim($request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('nombre', 'LIKE', "%{$termino}%")
                  ->orWhere('usuario', 'LIKE', "%{$termino}%")
                  ->orWhere('correo', 'LIKE', "%{$termino}%");
            });
        }

        $usuarios = $query->orderBy('nombre', 'asc')->get();

        return $this->respuestaExito($usuarios, 'Listado de usuarios obtenido');
    }

    public function store(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'nombre' => 'required|string|max:120',
            'usuario' => 'required|string|max:60|alpha_dash|unique:usuarios,usuario',
            'correo' => 'required|email|max:120|unique:usuarios,correo',
            'id_rol' => 'required|integer|exists:roles,id_rol',
            'password' => 'required|string|min:6|max:100',
            'estado' => 'nullable|in:Activo,Inactivo',
        ], [
            'nombre.required' => 'El nombre completo es obligatorio.',
            'usuario.required' => 'El nombre de usuario es obligatorio.',
            'usuario.alpha_dash' => 'El usuario solo puede contener letras, números, guiones y guion bajo.',
            'usuario.unique' => 'El nombre de usuario ya está en uso.',
            'correo.required' => 'El correo electrónico es obligatorio.',
            'correo.email' => 'Ingrese un correo electrónico válido.',
            'correo.unique' => 'El correo electrónico ya se encuentra registrado.',
            'id_rol.required' => 'Debe seleccionar un rol para el usuario.',
            'id_rol.exists' => 'El rol seleccionado no es válido.',
            'password.required' => 'Debe asignar una contraseña inicial.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos de usuario inválidos', 422, $validador->errors());
        }

        $datos = $validador->validated();
        $nuevoUsuario = User::create([
            'nombre' => $datos['nombre'],
            'usuario' => $datos['usuario'],
            'correo' => $datos['correo'],
            'id_rol' => $datos['id_rol'],
            'password_hash' => Hash::make($datos['password']),
            'estado' => $datos['estado'] ?? 'Activo',
        ]);

        $nuevoUsuario->load('rol');
        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'CREAR_USUARIO',
            'Usuarios',
            "Usuario creado: {$nuevoUsuario->usuario} ({$nuevoUsuario->rol?->nombre})"
        );

        return $this->respuestaExito($nuevoUsuario, 'Usuario creado exitosamente', 201);
    }

    public function show(int $id): JsonResponse
    {
        $usuario = User::with('rol')->find($id);
        if (!$usuario) {
            return $this->respuestaError('Usuario no encontrado', 404);
        }

        return $this->respuestaExito($usuario, 'Detalle de usuario obtenido');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $usuario = User::find($id);
        if (!$usuario) {
            return $this->respuestaError('Usuario no encontrado', 404);
        }

        $validador = Validator::make($request->all(), [
            'nombre' => 'sometimes|required|string|max:120',
            'usuario' => 'sometimes|required|string|max:60|alpha_dash|unique:usuarios,usuario,'.$id.',id_usuario',
            'correo' => 'sometimes|required|email|max:120|unique:usuarios,correo,'.$id.',id_usuario',
            'id_rol' => 'sometimes|required|integer|exists:roles,id_rol',
            'password' => 'nullable|string|min:6|max:100',
            'estado' => 'sometimes|required|in:Activo,Inactivo',
        ], [
            'usuario.unique' => 'El nombre de usuario ya pertenece a otra cuenta.',
            'correo.email' => 'Ingrese un correo electrónico válido.',
            'correo.unique' => 'El correo ya pertenece a otra cuenta.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Error al validar los datos del usuario', 422, $validador->errors());
        }

        $datos = $validador->validated();

        if (!empty($datos['password'])) {
            $datos['password_hash'] = Hash::make($datos['password']);
        }
        unset($datos['password']);

        // Evitar que el administrador en sesión se desactive a sí mismo
        if ($request->user()?->id_usuario === $usuario->id_usuario && ($datos['estado'] ?? $usuario->estado) === 'Inactivo') {
            return $this->respuestaError('No puede desactivar su propia cuenta mientras tiene sesión activa.', 422);
        }

        $usuario->update($datos);
        $usuario->load('rol');

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'ACTUALIZAR_USUARIO',
            'Usuarios',
            "Usuario actualizado: {$usuario->usuario} (estado: {$usuario->estado})"
        );

        return $this->respuestaExito($usuario, 'Usuario actualizado correctamente');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $usuario = User::find($id);
        if (!$usuario) {
            return $this->respuestaError('Usuario no encontrado', 404);
        }

        if ($request->user()?->id_usuario === $usuario->id_usuario) {
            return $this->respuestaError('No puede eliminar su propia cuenta en sesión.', 409);
        }

        if ($usuario->movimientos()->exists() || $usuario->auditorias()->exists()) {
            return $this->respuestaError(
                'No se puede eliminar el usuario porque tiene movimientos o registros de auditoría asociados. Cambie su estado a Inactivo.',
                409
            );
        }

        $nombreUsuario = $usuario->usuario;
        $usuario->tokens()->delete();
        $usuario->delete();

        $this->servicio->registrarAuditoria(
            $request->user()?->id_usuario,
            'ELIMINAR_USUARIO',
            'Usuarios',
            "Usuario eliminado: {$nombreUsuario}"
        );

        return $this->respuestaExito(null, 'Usuario eliminado exitosamente');
    }
}
