<?php

namespace Tests\Feature;

use App\Models\Lote;
use App\Models\Notificacion;
use App\Models\Producto;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FullBusinessFlowIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    private function obtenerToken(string $usuario = 'cmendoza', string $clave = 'Admin123*'): string
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'identificador' => $usuario,
            'password' => $clave,
        ]);

        $loginResponse->assertStatus(200);
        return $loginResponse->json('datos.token_acceso');
    }

    /**
     * Verifica CRUD completo de Categorías y protección 409 ante productos vinculados.
     */
    public function test_flujo_completo_categorias_crud_y_conflicto_409(): void
    {
        $token = $this->obtenerToken();

        // Validación campo requerido
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/categorias', [])
            ->assertStatus(422)
            ->assertJsonPath('exito', false)
            ->assertJsonStructure(['errores' => ['nombre']]);

        // Crear
        $create = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/categorias', [
                'nombre' => 'Postres Test ' . uniqid(),
                'descripcion' => 'Postres fríos',
                'icono' => 'bi-cup-straw',
                'color' => '#E63946',
            ]);
        $create->assertStatus(201)->assertJsonPath('exito', true);
        $catId = $create->json('datos.id_categoria');

        // Actualizar
        $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/v1/categorias/{$catId}", ['nombre' => 'Postres Editado ' . uniqid()])
            ->assertStatus(200)
            ->assertJsonPath('exito', true);

        // Eliminar categoría sin productos
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/categorias/{$catId}")
            ->assertStatus(200)
            ->assertJsonPath('exito', true);

        // Conflicto 409 al eliminar categoría 1 que tiene productos asociados
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson('/api/v1/categorias/1')
            ->assertStatus(409)
            ->assertJsonPath('exito', false);
    }

    /**
     * Verifica CRUD de Proveedores y validación de correo y NIT único.
     */
    public function test_flujo_proveedores_validacion_y_crud(): void
    {
        $token = $this->obtenerToken();

        // Correo inválido y falta de NIT
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/proveedores', [
                'nombre' => 'Proveedor Inválido',
                'correo' => 'correo-invalido',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errores' => ['nit', 'correo']]);

        $nit = '909.' . rand(100, 999) . '.111-1';
        $create = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/proveedores', [
                'nombre' => 'Proveedor Integración S.A.S.',
                'nit' => $nit,
                'telefono' => '3001234567',
                'correo' => 'ventas@integracion.co',
                'productos_suministrados' => ['Queso', 'Salsa'],
                'estado' => 'Activo',
            ]);
        $create->assertStatus(201)->assertJsonPath('exito', true);
        $provId = $create->json('datos.id_proveedor');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/v1/proveedores/{$provId}", ['estado' => 'Inactivo'])
            ->assertStatus(200)
            ->assertJsonPath('datos.estado', 'Inactivo');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/proveedores/{$provId}")
            ->assertStatus(200);
    }

    /**
     * Verifica movimiento atómico de entrada/salida, bloqueo de stock insuficiente,
     * registro de auditoría y generación automática de notificación de bajo stock.
     */
    public function test_movimientos_atomicos_kardex_auditoria_y_alertas(): void
    {
        $token = $this->obtenerToken();
        $producto = Producto::findOrFail(1);
        $stockInicial = (float) $producto->cantidad;

        // 1. Intento de salida mayor al stock disponible -> 422 sin afectar stock
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/movimientos', [
                'tipo' => 'salida',
                'subtipo' => 'Consumo operativo',
                'detalles' => [
                    ['id_producto' => 1, 'cantidad' => $stockInicial + 500, 'costo_unitario' => 950],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('exito', false);

        $this->assertEquals($stockInicial, (float) Producto::find(1)->cantidad);

        // 2. Entrada válida -> aumenta stock y registra auditoría
        $entrada = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/movimientos', [
                'tipo' => 'entrada',
                'subtipo' => 'Compra a proveedor',
                'id_proveedor' => 2,
                'observacion' => 'Prueba de integración entrada',
                'detalles' => [
                    ['id_producto' => 1, 'cantidad' => 10, 'costo_unitario' => 950],
                ],
            ]);
        $entrada->assertStatus(201)->assertJsonPath('exito', true);
        $this->assertEquals($stockInicial + 10, (float) Producto::find(1)->cantidad);

        $this->assertDatabaseHas('auditoria', [
            'accion' => 'REGISTRAR_ENTRADA',
            'modulo' => 'Movimientos',
        ]);

        // 3. Salida que deja producto bajo stock mínimo -> genera notificación de alerta
        $cantidadSalida = ($stockInicial + 10) - ((float) $producto->stock_minimo - 2);
        if ($cantidadSalida > 0) {
            $this->withHeader('Authorization', "Bearer {$token}")
                ->postJson('/api/v1/movimientos', [
                    'tipo' => 'salida',
                    'subtipo' => 'Consumo operativo',
                    'detalles' => [
                        ['id_producto' => 1, 'cantidad' => $cantidadSalida, 'costo_unitario' => 950],
                    ],
                ])
                ->assertStatus(201);

            $this->assertTrue(
                Notificacion::where('titulo', 'LIKE', "%{$producto->nombre}%")->exists()
            );
        }
    }

    /**
     * Verifica ciclo completo de Recetas + preparación atómica con deducción FEFO y validación de stock.
     */
    public function test_recetas_crud_y_preparacion_atomica_con_descuento(): void
    {
        $tokenAdmin = $this->obtenerToken('cmendoza', 'Admin123*');
        $tokenEmpleado = $this->obtenerToken('mrojas', 'Empleado123*');

        $stockProd1 = (float) Producto::findOrFail(1)->cantidad;
        $stockProd2 = (float) Producto::findOrFail(2)->cantidad;

        // Validación de ingrediente duplicado en receta (BUG-04 corregido)
        $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson('/api/v1/recetas', [
                'nombre' => 'Burger Duplicada ' . uniqid(),
                'categoria_menu' => 'Hamburguesas',
                'precio_venta' => 20000,
                'ingredientes' => [
                    ['id_producto' => 1, 'cantidad' => 1],
                    ['id_producto' => 1, 'cantidad' => 2],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errores' => ['ingredientes.1.id_producto']]);

        // Crear nueva receta con 2 ingredientes
        $create = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson('/api/v1/recetas', [
                'nombre' => 'Burger Test Integración ' . uniqid(),
                'categoria_menu' => 'Hamburguesas',
                'precio_venta' => 22000,
                'tiempo_preparacion_min' => 12,
                'ingredientes' => [
                    ['id_producto' => 1, 'cantidad' => 1],
                    ['id_producto' => 2, 'cantidad' => 2],
                ],
            ]);
        $create->assertStatus(201)->assertJsonPath('exito', true);
        $recetaId = $create->json('datos.id_receta');

        // Editar receta e ingredientes
        $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->putJson("/api/v1/recetas/{$recetaId}", [
                'precio_venta' => 24000,
                'ingredientes' => [
                    ['id_producto' => 1, 'cantidad' => 1],
                    ['id_producto' => 2, 'cantidad' => 1],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonPath('datos.precio_venta', '24000.00');

        // Empleado puede preparar 2 porciones de la receta
        $prep = $this->withHeader('Authorization', "Bearer {$tokenEmpleado}")
            ->postJson("/api/v1/recetas/{$recetaId}/preparar", [
                'porciones' => 2,
                'observacion' => 'Comanda prueba integración',
            ]);
        $prep->assertStatus(200)->assertJsonPath('exito', true);

        $this->assertEquals($stockProd1 - 2, (float) Producto::find(1)->cantidad);
        $this->assertEquals($stockProd2 - 2, (float) Producto::find(2)->cantidad);

        // Intentar preparar 5000 porciones -> 422 stock insuficiente
        $this->withHeader('Authorization', "Bearer {$tokenEmpleado}")
            ->postJson("/api/v1/recetas/{$recetaId}/preparar", ['porciones' => 5000])
            ->assertStatus(422)
            ->assertJsonPath('exito', false);

        // Eliminar receta de prueba
        $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->deleteJson("/api/v1/recetas/{$recetaId}")
            ->assertStatus(200);
    }

    /**
     * Verifica validaciones de fechas en Lotes y flujo de baja con descuento de merma.
     */
    public function test_lotes_validacion_fechas_y_baja_de_lote(): void
    {
        $token = $this->obtenerToken();

        // Fecha de vencimiento menor a fecha de ingreso -> 422
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/lotes', [
                'numero_lote' => 'LOT-ERR-' . uniqid(),
                'id_producto' => 2,
                'cantidad' => 10,
                'fecha_ingreso' => '2026-12-10',
                'fecha_vencimiento' => '2026-12-01',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errores' => ['fecha_vencimiento']]);

        // Crear lote válido
        $numLote = 'LOT-INT-' . uniqid();
        $create = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/lotes', [
                'numero_lote' => $numLote,
                'id_producto' => 2,
                'cantidad' => 4,
                'fecha_ingreso' => '2026-12-01',
                'fecha_vencimiento' => '2026-12-15',
                'id_ubicacion' => 2,
            ]);
        $create->assertStatus(201);
        $loteId = $create->json('datos.id_lote');

        $stockAntes = (float) Producto::findOrFail(2)->cantidad;

        // Dar de baja lote descontando del inventario como merma
        $baja = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/lotes/{$loteId}/baja", ['descontar_stock' => true]);
        $baja->assertStatus(200)
            ->assertJsonPath('exito', true)
            ->assertJsonPath('datos.lote.dado_de_baja', true);

        $this->assertEquals($stockAntes - 4, (float) Producto::find(2)->cantidad);
        $this->assertTrue((bool) Lote::find($loteId)->dado_de_baja);
    }

    /**
     * Verifica CRUD de Usuarios (exclusivo Administrador), hashing Bcrypt, RBAC y login con usuario nuevo.
     */
    public function test_usuarios_crud_rbac_y_autenticacion_nueva_cuenta(): void
    {
        $tokenAdmin = $this->obtenerToken('cmendoza', 'Admin123*');
        $tokenEncargado = $this->obtenerToken('jvargas', 'Inventario123*');

        // Encargado no puede listar ni crear usuarios (403)
        $this->withHeader('Authorization', "Bearer {$tokenEncargado}")
            ->getJson('/api/v1/usuarios')
            ->assertStatus(403);

        // Admin crea usuario nuevo
        $username = 'usrtest' . rand(100, 999);
        $create = $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->postJson('/api/v1/usuarios', [
                'nombre' => 'Usuario Prueba Integración',
                'usuario' => $username,
                'correo' => "{$username}@gama.com.co",
                'id_rol' => 3,
                'password' => 'ClaveSegura2026*',
                'estado' => 'Activo',
            ]);
        $create->assertStatus(201)->assertJsonPath('exito', true);
        $newId = $create->json('datos.id_usuario');

        // Login con usuario recién creado
        $this->postJson('/api/v1/auth/login', [
            'identificador' => $username,
            'password' => 'ClaveSegura2026*',
        ])->assertStatus(200)->assertJsonPath('datos.usuario.usuario', $username);

        // Admin actualiza estado/rol
        $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->putJson("/api/v1/usuarios/{$newId}", ['nombre' => 'Usuario Editado'])
            ->assertStatus(200)
            ->assertJsonPath('datos.nombre', 'Usuario Editado');

        // Admin no puede eliminarse a sí mismo (409)
        $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->deleteJson('/api/v1/usuarios/1')
            ->assertStatus(409);

        // Admin elimina usuario de prueba sin movimientos
        $this->withHeader('Authorization', "Bearer {$tokenAdmin}")
            ->deleteJson("/api/v1/usuarios/{$newId}")
            ->assertStatus(200);
    }

    /**
     * Verifica endpoints de Dashboard, Ubicaciones, Notificaciones, Auditoría y errores controlados 404/405.
     */
    public function test_dashboard_ubicaciones_notificaciones_y_manejo_controlado_errores(): void
    {
        $token = $this->obtenerToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/dashboard/resumen')
            ->assertStatus(200)
            ->assertJsonStructure([
                'exito',
                'datos' => ['kpis', 'lotes_proximos', 'movimientos_recientes', 'productos_bajo_stock', 'notificaciones'],
            ]);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/ubicaciones')
            ->assertStatus(200)
            ->assertJsonPath('exito', true);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auditoria')
            ->assertStatus(200)
            ->assertJsonPath('exito', true);

        // Ruta API inexistente debe retornar JSON controlado 404 sin trazas internas
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/recurso-inexistente')
            ->assertStatus(404)
            ->assertJsonPath('exito', false);

        // Método HTTP no permitido debe retornar JSON controlado 405
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson('/api/v1/productos')
            ->assertStatus(405)
            ->assertJsonPath('exito', false);
    }
}
