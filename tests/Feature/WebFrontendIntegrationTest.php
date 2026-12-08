<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebFrontendIntegrationTest extends TestCase
{
    /**
     * Verifica que todas las vistas principales cargan con estado HTTP 200
     * e incluyen los recursos del sistema de diseño e integración API.
     */
    public function test_todas_las_vistas_web_cargan_con_recursos_e_integracion_api(): void
    {
        $rutas = [
            '/' => 'Resumen General del Inventario',
            '/login' => 'Control de Acceso',
            '/inventario' => 'Listado de Existencias',
            '/categorias' => 'Categorías de Inventario',
            '/proveedores' => 'Directorio de Proveedores',
            '/movimientos' => 'Registro de Kardex',
            '/recetas' => 'Escandallo y Recetas del Menú',
            '/lotes' => 'Lotes Registrados',
            '/reportes' => 'Métricas de Existencias y Valoración',
            '/usuarios' => 'Usuarios del Sistema y Permisos',
        ];

        foreach ($rutas as $ruta => $textoEsperado) {
            $response = $this->get($ruta);
            $response->assertStatus(200);
            $response->assertSee($textoEsperado, false);
            $response->assertSee('/css/gama-template.css', false);
            $response->assertSee('/js/gama-api.js', false);
        }
    }

    /**
     * Verifica que las interfaces clave contienen sus formularios, modales y controles CRUD conectados a API.
     */
    public function test_vistas_contienen_modales_y_formularios_con_validacion(): void
    {
        $this->get('/')->assertSee('gamaLoginModal')->assertSee('gamaConfirmModal')->assertSee('DashboardPage.refresh');
        $this->get('/inventario')->assertSee('productoModal')->assertSee('productoForm')->assertSee('productoDetalleModal');
        $this->get('/categorias')->assertSee('categoriaModal')->assertSee('categoriaForm');
        $this->get('/proveedores')->assertSee('proveedorModal')->assertSee('proveedorForm');
        $this->get('/movimientos')->assertSee('movimientoModal')->assertSee('movimientoForm')->assertSee('movimientoDetalleModal');
        $this->get('/recetas')->assertSee('recetaModal')->assertSee('prepararRecetaModal')->assertSee('prepararRecetaForm');
        $this->get('/lotes')->assertSee('loteModal')->assertSee('loteForm');
        $this->get('/usuarios')->assertSee('usuarioModal')->assertSee('usuarioForm')->assertSee('usuariosRbacNotice');
        $this->get('/reportes')->assertSee('reabastecerModal')->assertSee('reabastecerForm');

        // Verificar módulos de inicio de sesión, registro y recuperación de contraseña en /login
        $this->get('/login')
            ->assertSee('gamaPageLoginForm')
            ->assertSee('gamaRegisterForm')
            ->assertSee('gamaForgotForm')
            ->assertSee('gamaResetForm')
            ->assertSee('data-toggle-password', false);

        // Verificar que la barra lateral móvil no inicia abierta por defecto (BUG-01 corregido)
        $this->get('/')->assertSee('sidebar collapse"', false)->assertDontSee('sidebar collapse show', false);
    }
}
