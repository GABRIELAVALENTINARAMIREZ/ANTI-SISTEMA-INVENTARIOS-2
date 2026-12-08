<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Prueba de inicio de sesión exitoso con credenciales válidas.
     */
    public function test_login_exitoso_genera_token_bearer(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'identificador' => 'cmendoza',
            'password' => 'Admin123*',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('exito', true)
            ->assertJsonStructure([
                'exito',
                'mensaje',
                'datos' => [
                    'token_acceso',
                    'tipo_token',
                    'expira_en_minutos',
                    'usuario' => [
                        'id_usuario',
                        'nombre',
                        'usuario',
                        'correo',
                        'rol',
                    ],
                ],
            ]);
    }

    /**
     * Prueba de intento de inicio de sesión con credenciales erróneas.
     */
    public function test_login_fallido_con_clave_invalida(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'identificador' => 'cmendoza',
            'password' => 'ClaveIncorrecta999*',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('exito', false);
    }

    /**
     * Prueba de intento de acceso a ruta protegida sin token Bearer.
     */
    public function test_acceso_denegado_sin_token(): void
    {
        $response = $this->getJson('/api/v1/auth/perfil');

        $response->assertStatus(401)
            ->assertJsonPath('exito', false);
    }

    /**
     * Prueba de consulta de perfil de usuario con token válido.
     */
    public function test_consulta_perfil_con_token_valido(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'identificador' => 'cmendoza',
            'password' => 'Admin123*',
        ]);

        $token = $loginResponse->json('datos.token_acceso');

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/perfil');

        $response->assertStatus(200)
            ->assertJsonPath('exito', true)
            ->assertJsonPath('datos.usuario', 'cmendoza')
            ->assertJsonPath('datos.rol', 'Administrador');
    }

    /**
     * Prueba de revocación de token al cerrar sesión.
     */
    public function test_logout_revoca_token_y_bloquea_reuso(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'identificador' => 'cmendoza',
            'password' => 'Admin123*',
        ]);

        $token = $loginResponse->json('datos.token_acceso');

        $logoutResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJsonPath('exito', true);

        $reuseResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/perfil');

        $reuseResponse->assertStatus(401)
            ->assertJsonPath('exito', false);
    }

    /**
     * Prueba de registro público con validación de contraseña segura, rol Empleado por defecto
     * y posterior inicio de sesión insensible a mayúsculas.
     */
    public function test_registro_publico_y_login_posterior_con_politica_segura(): void
    {
        // Rechaza contraseña débil y confirmación no coincidente
        $this->postJson('/api/v1/auth/register', [
            'nombre' => 'Gabriela Test',
            'usuario' => 'Gabi_test01',
            'correo' => 'gabi.test01@gama.com.co',
            'password' => '123456',
            'password_confirmation' => '654321',
        ])
            ->assertStatus(422)
            ->assertJsonPath('exito', false)
            ->assertJsonStructure(['errores' => ['password']]);

        // Registro válido intentando inyectar id_rol=1 -> debe asignar Empleado por seguridad
        $register = $this->postJson('/api/v1/auth/register', [
            'nombre' => 'Gabriela Ramirez',
            'usuario' => 'Gabi_rmz03',
            'correo' => 'gabi.rmz03@gama.com.co',
            'id_rol' => 1,
            'password' => '12345678Gabi.r',
            'password_confirmation' => '12345678Gabi.r',
        ]);

        $register->assertStatus(201)
            ->assertJsonPath('exito', true)
            ->assertJsonPath('datos.usuario.usuario', 'Gabi_rmz03')
            ->assertJsonPath('datos.usuario.rol', 'Empleado');

        // Login posterior (incluso con variación de mayúsculas/espacios)
        $this->postJson('/api/v1/auth/login', [
            'identificador' => ' gabi_rmz03 ',
            'password' => '12345678Gabi.r',
        ])
            ->assertStatus(200)
            ->assertJsonPath('exito', true)
            ->assertJsonPath('datos.usuario.usuario', 'Gabi_rmz03');
    }

    /**
     * Prueba flujo completo de recuperación de contraseña con código SHA-256,
     * rechazo de código inválido, expiración/revocación de tokens previos y login con nueva clave.
     */
    public function test_flujo_completo_recuperar_y_restablecer_contrasena(): void
    {
        // Obtener token previo del usuario mrojas
        $loginPrevio = $this->postJson('/api/v1/auth/login', [
            'identificador' => 'mrojas',
            'password' => 'Empleado123*',
        ])->assertStatus(200);
        $tokenPrevio = $loginPrevio->json('datos.token_acceso');

        // Paso 1: Solicitar código para usuario inexistente -> 404
        $this->postJson('/api/v1/auth/forgot-password', [
            'identificador' => 'usuario_no_existe_999',
        ])->assertStatus(404);

        // Paso 1 válido
        $forgot = $this->postJson('/api/v1/auth/forgot-password', [
            'identificador' => 'mrojas',
        ]);
        $forgot->assertStatus(200)
            ->assertJsonPath('exito', true)
            ->assertJsonStructure(['datos' => ['correo_destino', 'expira_en_minutos', 'codigo_verificacion']]);

        $codigo = $forgot->json('datos.codigo_verificacion');

        // Verificar que en BD el token está hasheado con SHA-256 (no en texto plano)
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'mateo.rojas@gama.com.co',
            'token' => hash('sha256', $codigo),
        ]);

        // Paso 2 con código incorrecto -> 422
        $this->postJson('/api/v1/auth/reset-password', [
            'identificador' => 'mrojas',
            'codigo' => 'INVALIDO',
            'password' => 'NuevaClave2026*',
            'password_confirmation' => 'NuevaClave2026*',
        ])->assertStatus(422);

        // Paso 2 válido
        $this->postJson('/api/v1/auth/reset-password', [
            'identificador' => 'mrojas',
            'codigo' => $codigo,
            'password' => 'NuevaClave2026*',
            'password_confirmation' => 'NuevaClave2026*',
        ])
            ->assertStatus(200)
            ->assertJsonPath('exito', true);

        // El token previo debe haber sido revocado
        $this->withHeader('Authorization', "Bearer {$tokenPrevio}")
            ->getJson('/api/v1/auth/perfil')
            ->assertStatus(401);

        // La clave anterior ya no sirve
        $this->postJson('/api/v1/auth/login', [
            'identificador' => 'mrojas',
            'password' => 'Empleado123*',
        ])->assertStatus(401);

        // La nueva clave funciona correctamente
        $this->postJson('/api/v1/auth/login', [
            'identificador' => 'mrojas',
            'password' => 'NuevaClave2026*',
        ])->assertStatus(200)->assertJsonPath('exito', true);

        // Verificar que un código ya usado no se puede reutilizar
        $this->assertEquals(0, DB::table('password_reset_tokens')->where('email', 'mateo.rojas@gama.com.co')->count());
    }
}
