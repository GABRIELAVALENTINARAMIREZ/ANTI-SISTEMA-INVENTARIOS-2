<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Role;
use App\Models\User;
use App\Services\InventarioBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends BaseApiController
{
    public function __construct(private readonly InventarioBusinessService $servicio)
    {
    }

    /**
     * Inicio de sesión para emitir token Bearer seguro.
     */
    public function login(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'identificador' => 'required|string|max:120',
            'password' => 'required|string|max:100',
            'dispositivo' => 'nullable|string|max:80',
        ], [
            'identificador.required' => 'Debe ingresar su nombre de usuario o correo electrónico.',
            'password.required' => 'Debe ingresar su contraseña.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos de autenticación incompletos', 422, $validador->errors());
        }

        $identificador = mb_strtolower(trim((string) $request->input('identificador')));
        $password = (string) $request->input('password');

        // Búsqueda insensible a mayúsculas y parametrizada (prevención de SQL Injection)
        $usuario = User::with('rol')
            ->where(function ($query) use ($identificador) {
                $query->whereRaw('LOWER(usuario) = ?', [$identificador])
                      ->orWhereRaw('LOWER(correo) = ?', [$identificador]);
            })
            ->first();

        if (!$usuario || !Hash::check($password, $usuario->password_hash)) {
            return $this->respuestaError('Credenciales inválidas. Verifique sus datos de acceso.', 401);
        }

        if ($usuario->estado !== 'Activo') {
            return $this->respuestaError('Su cuenta se encuentra inactiva. Comuníquese con el administrador.', 403);
        }

        $usuario->update(['ultimo_acceso' => now()]);

        $nombreToken = $request->input('dispositivo', 'API Client - '.now()->toDateString());
        $tokenPlano = $usuario->crearTokenApi($nombreToken, ['*'], 480);

        return $this->respuestaExito([
            'token_acceso' => $tokenPlano,
            'tipo_token' => 'Bearer',
            'expira_en_minutos' => 480,
            'usuario' => [
                'id_usuario' => $usuario->id_usuario,
                'nombre' => $usuario->nombre,
                'usuario' => $usuario->usuario,
                'correo' => $usuario->correo,
                'rol' => $usuario->rol?->nombre,
                'avatar' => $usuario->avatar,
            ],
        ], 'Autenticación exitosa. Token generado.');
    }

    /**
     * Registro público de nueva cuenta operativa (asigna rol estándar Empleado por mínimo privilegio).
     */
    public function register(Request $request): JsonResponse
    {
        $datosNormalizados = [
            'nombre' => trim((string) $request->input('nombre', '')),
            'usuario' => trim((string) $request->input('usuario', '')),
            'correo' => mb_strtolower(trim((string) $request->input('correo', ''))),
            'password' => (string) $request->input('password', ''),
            'password_confirmation' => (string) $request->input('password_confirmation', ''),
            'dispositivo' => $request->input('dispositivo'),
        ];

        $validador = Validator::make($datosNormalizados, [
            'nombre' => 'required|string|min:3|max:120',
            'usuario' => [
                'required',
                'string',
                'min:3',
                'max:60',
                'regex:/^[A-Za-z0-9._-]+$/',
                'unique:usuarios,usuario',
            ],
            'correo' => 'required|email|max:120|unique:usuarios,correo',
            'password' => [
                'required',
                'string',
                'min:8',
                'max:100',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/',
            ],
            'dispositivo' => 'nullable|string|max:80',
        ], [
            'nombre.required' => 'El nombre completo es obligatorio.',
            'nombre.min' => 'El nombre debe tener al menos 3 caracteres.',
            'usuario.required' => 'El nombre de usuario es obligatorio.',
            'usuario.min' => 'El usuario debe tener al menos 3 caracteres.',
            'usuario.regex' => 'El usuario solo puede contener letras, números, punto (.), guion (-) y guion bajo (_).',
            'usuario.unique' => 'Este nombre de usuario ya está registrado.',
            'correo.required' => 'El correo electrónico es obligatorio.',
            'correo.email' => 'Ingrese un correo electrónico válido.',
            'correo.unique' => 'Este correo electrónico ya está registrado.',
            'password.required' => 'Debe definir una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'password.regex' => 'La contraseña debe incluir mayúscula, minúscula, número y un símbolo especial.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Revise los datos del formulario de registro.', 422, $validador->errors());
        }

        // Principio de mínimo privilegio: todo autorregistro inicia con rol Empleado
        $rolEmpleado = Role::where('nombre', 'Empleado')->first() ?? Role::orderBy('id_rol', 'desc')->first();
        if (!$rolEmpleado) {
            return $this->respuestaError('No existen roles configurados para completar el registro.', 500);
        }

        $nuevoUsuario = DB::transaction(function () use ($datosNormalizados, $rolEmpleado) {
            $user = User::create([
                'id_rol' => $rolEmpleado->id_rol,
                'nombre' => $datosNormalizados['nombre'],
                'usuario' => $datosNormalizados['usuario'],
                'correo' => $datosNormalizados['correo'],
                'password_hash' => Hash::make($datosNormalizados['password']),
                'estado' => 'Activo',
                'ultimo_acceso' => now(),
            ]);

            $this->servicio->registrarAuditoria(
                $user->id_usuario,
                'REGISTRO_USUARIO',
                'Autenticación',
                "Nuevo usuario registrado: {$user->usuario} ({$user->correo})"
            );

            return $user;
        });

        $nuevoUsuario->load('rol');
        $nombreToken = $datosNormalizados['dispositivo'] ?: 'Registro Web GAMA';
        $tokenPlano = $nuevoUsuario->crearTokenApi($nombreToken, ['*'], 480);

        return $this->respuestaExito([
            'token_acceso' => $tokenPlano,
            'tipo_token' => 'Bearer',
            'expira_en_minutos' => 480,
            'usuario' => [
                'id_usuario' => $nuevoUsuario->id_usuario,
                'nombre' => $nuevoUsuario->nombre,
                'usuario' => $nuevoUsuario->usuario,
                'correo' => $nuevoUsuario->correo,
                'rol' => $nuevoUsuario->rol?->nombre,
                'avatar' => $nuevoUsuario->avatar,
            ],
        ], 'Cuenta creada exitosamente. Ya puedes operar en GAMA FastStock.', 201);
    }

    /**
     * Solicitud de código de recuperación de contraseña (almacenado con hash SHA-256).
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'identificador' => 'required|string|max:120',
        ], [
            'identificador.required' => 'Ingrese su usuario o correo electrónico registrado.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Debe ingresar su usuario o correo electrónico.', 422, $validador->errors());
        }

        $identificador = mb_strtolower(trim((string) $request->input('identificador')));

        $usuario = User::where(function ($query) use ($identificador) {
            $query->whereRaw('LOWER(usuario) = ?', [$identificador])
                  ->orWhereRaw('LOWER(correo) = ?', [$identificador]);
        })->first();

        if (!$usuario) {
            return $this->respuestaError('No existe ninguna cuenta asociada a ese usuario o correo.', 404);
        }

        if ($usuario->estado !== 'Activo') {
            return $this->respuestaError('La cuenta se encuentra inactiva. Contacte al administrador.', 403);
        }

        // Código alfanumérico de 8 caracteres (almacenado con SHA-256, nunca en texto plano)
        $codigoPlano = strtoupper(Str::random(8));
        $codigoHash = hash('sha256', $codigoPlano);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $usuario->correo],
            [
                'token' => $codigoHash,
                'created_at' => now(),
            ]
        );

        $this->servicio->registrarAuditoria(
            $usuario->id_usuario,
            'SOLICITUD_RECUPERACION',
            'Autenticación',
            "Código de recuperación generado para {$usuario->correo}"
        );

        $datosRespuesta = [
            'correo_destino' => $usuario->correo,
            'expira_en_minutos' => 60,
        ];

        // Solo en entorno local/testing sin servidor SMTP se entrega código de verificación para pruebas
        if (app()->environment(['local', 'testing'])) {
            $datosRespuesta['codigo_verificacion'] = $codigoPlano;
        }

        return $this->respuestaExito(
            $datosRespuesta,
            'Código de recuperación generado. Úselo dentro de los próximos 60 minutos para restablecer su contraseña.'
        );
    }

    /**
     * Restablece la contraseña validando el código de recuperación y revoca tokens anteriores.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'identificador' => 'required|string|max:120',
            'codigo' => 'required|string|max:64',
            'password' => [
                'required',
                'string',
                'min:8',
                'max:100',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/',
            ],
        ], [
            'identificador.required' => 'Ingrese su usuario o correo electrónico.',
            'codigo.required' => 'Ingrese el código de verificación recibido.',
            'password.required' => 'Debe ingresar una nueva contraseña.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'password.regex' => 'La contraseña debe incluir mayúscula, minúscula, número y un símbolo especial.',
        ]);

        if ($validador->fails()) {
            return $this->respuestaError('Datos inválidos para restablecer contraseña.', 422, $validador->errors());
        }

        $identificador = mb_strtolower(trim((string) $request->input('identificador')));
        $codigo = strtoupper(trim((string) $request->input('codigo')));

        $usuario = User::where(function ($query) use ($identificador) {
            $query->whereRaw('LOWER(usuario) = ?', [$identificador])
                  ->orWhereRaw('LOWER(correo) = ?', [$identificador]);
        })->first();

        if (!$usuario) {
            return $this->respuestaError('Usuario o correo no encontrado.', 404);
        }

        if ($usuario->estado !== 'Activo') {
            return $this->respuestaError('Su cuenta se encuentra inactiva. Comuníquese con el administrador.', 403);
        }

        $registro = DB::table('password_reset_tokens')
            ->where('email', $usuario->correo)
            ->first();

        if (!$registro || !hash_equals((string) $registro->token, hash('sha256', $codigo))) {
            return $this->respuestaError('El código de recuperación es incorrecto.', 422, [
                'codigo' => ['El código de verificación ingresado no es válido.'],
            ]);
        }

        if ($registro->created_at && Carbon::parse($registro->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $usuario->correo)->delete();
            return $this->respuestaError('El código de recuperación ha expirado. Solicite uno nuevo.', 422, [
                'codigo' => ['El código ha expirado.'],
            ]);
        }

        DB::transaction(function () use ($usuario, $request) {
            $usuario->update([
                'password_hash' => Hash::make((string) $request->input('password')),
            ]);

            // Revocar tokens activos previos tras cambio de contraseña
            $usuario->tokens()->delete();
            DB::table('password_reset_tokens')->where('email', $usuario->correo)->delete();

            $this->servicio->registrarAuditoria(
                $usuario->id_usuario,
                'RECUPERAR_PASSWORD',
                'Autenticación',
                "Contraseña restablecida para {$usuario->usuario}"
            );
        });

        return $this->respuestaExito(
            ['usuario' => $usuario->usuario, 'correo' => $usuario->correo],
            'Contraseña restablecida correctamente. Ya puedes iniciar sesión con tu nueva clave.'
        );
    }

    /**
     * Cierre de sesión y revocación del token en uso.
     */
    public function logout(Request $request): JsonResponse
    {
        $tokenRecord = $request->attributes->get('auth_token');

        if ($tokenRecord) {
            $tokenRecord->delete();
        }

        return $this->respuestaExito(null, 'Sesión cerrada correctamente. Token revocado.');
    }

    /**
     * Obtener el perfil y roles del usuario autenticado.
     */
    public function perfil(Request $request): JsonResponse
    {
        $usuario = $request->user()->load('rol');

        return $this->respuestaExito([
            'id_usuario' => $usuario->id_usuario,
            'nombre' => $usuario->nombre,
            'usuario' => $usuario->usuario,
            'correo' => $usuario->correo,
            'rol' => $usuario->rol?->nombre,
            'descripcion_rol' => $usuario->rol?->descripcion,
            'avatar' => $usuario->avatar,
            'estado' => $usuario->estado,
            'ultimo_acceso' => $usuario->ultimo_acceso?->toIso8601String(),
        ], 'Perfil de usuario obtenido');
    }
}
