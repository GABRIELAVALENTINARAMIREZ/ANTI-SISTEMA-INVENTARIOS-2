<?php

namespace Tests\Feature;

use App\Models\Movimiento;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MovementApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    private function tokenAdmin(): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'identificador' => 'cmendoza',
            'password' => 'Admin123*',
        ]);

        $response->assertOk();

        return $response->json('datos.token_acceso');
    }

    public function test_registra_entrada_y_suma_todos_los_detalles_del_producto(): void
    {
        $token = $this->tokenAdmin();
        $producto = Producto::findOrFail(11);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/movimientos', [
                'tipo' => 'entrada',
                'subtipo' => 'Recepción de prueba',
                'detalles' => [
                    ['id_producto' => $producto->id_producto, 'cantidad' => 2, 'costo_unitario' => 300],
                    ['id_producto' => $producto->id_producto, 'cantidad' => 3, 'costo_unitario' => 300],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('datos.detalles.0.cantidad', '2.00')
            ->assertJsonPath('datos.detalles.1.cantidad', '3.00');

        $this->assertSame(5.0, (float) $producto->fresh()->cantidad);
    }

    public function test_rechaza_salidas_duplicadas_que_superan_el_stock_y_no_guarda_movimiento(): void
    {
        $token = $this->tokenAdmin();
        $producto = Producto::findOrFail(11);
        $movimientosAntes = Movimiento::count();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/movimientos', [
                'tipo' => 'salida',
                'subtipo' => 'Consumo de prueba',
                'detalles' => [
                    ['id_producto' => $producto->id_producto, 'cantidad' => 1, 'costo_unitario' => 300],
                    ['id_producto' => $producto->id_producto, 'cantidad' => 1, 'costo_unitario' => 300],
                ],
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('exito', false)
            ->assertJsonPath('mensaje', "Stock insuficiente para '{$producto->nombre}'. Disponible: 0.00 {$producto->unidad_medida}, Solicitado: 2");

        $this->assertSame(0.0, (float) $producto->fresh()->cantidad);
        $this->assertSame($movimientosAntes, Movimiento::count());
    }

    public function test_registra_salida_y_descuenta_existencias(): void
    {
        $token = $this->tokenAdmin();
        $producto = Producto::findOrFail(11);
        $producto->update(['cantidad' => 4]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/movimientos', [
                'tipo' => 'salida',
                'subtipo' => 'Consumo de prueba',
                'detalles' => [
                    ['id_producto' => $producto->id_producto, 'cantidad' => 1.5, 'costo_unitario' => 300],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('exito', true);

        $this->assertSame(2.5, (float) $producto->fresh()->cantidad);
    }

    public function test_rechaza_cantidades_cero_o_negativas(): void
    {
        $token = $this->tokenAdmin();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/movimientos', [
                'tipo' => 'entrada',
                'subtipo' => 'Recepción de prueba',
                'detalles' => [
                    ['id_producto' => 11, 'cantidad' => 0, 'costo_unitario' => 300],
                ],
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('exito', false)
            ->assertJsonStructure(['errores' => ['detalles.0.cantidad']]);
    }
}
