<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProductoApiController;
use App\Http\Controllers\Api\V1\CategoriaApiController;
use App\Http\Controllers\Api\V1\ProveedorApiController;
use App\Http\Controllers\Api\V1\MovimientoApiController;
use App\Http\Controllers\Api\V1\LoteApiController;
use App\Http\Controllers\Api\V1\RecetaApiController;
use App\Http\Controllers\Api\V1\DashboardApiController;
use App\Http\Controllers\Api\V1\UsuarioApiController;

/*
|--------------------------------------------------------------------------
| API Routes - Sistema de Inventarios GAMA (FastStock) - Versión 1 (v1)
|--------------------------------------------------------------------------
|
| Todas las rutas de esta sección están prefijadas con '/api/v1'.
| Siguen las convenciones RESTful estándar con respuestas JSON consistentes.
|
*/

Route::prefix('v1')->group(function () {

    // =========================================================================
    // 1. RUTAS PÚBLICAS (AUTENTICACIÓN, REGISTRO Y RECUPERACIÓN)
    // =========================================================================
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

    // =========================================================================
    // 2. RUTAS PROTEGIDAS MEDIANTE TOKEN BEARER (auth.api)
    // =========================================================================
    Route::middleware('auth.api')->group(function () {

        // Sesión y Perfil del usuario
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/perfil', [AuthController::class, 'perfil']);

        // Dashboard, Ubicaciones y Notificaciones
        Route::get('/dashboard/resumen', [DashboardApiController::class, 'resumen']);
        Route::get('/ubicaciones', [DashboardApiController::class, 'ubicaciones']);
        Route::get('/notificaciones', [DashboardApiController::class, 'notificaciones']);
        Route::patch('/notificaciones/{id}/leer', [DashboardApiController::class, 'marcarNotificacionLeida']);

        // ---------------------------------------------------------------------
        // CONSULTAS DE LECTURA (Administrador, Encargado de inventario, Empleado)
        // ---------------------------------------------------------------------
        Route::get('/productos', [ProductoApiController::class, 'index']);
        Route::get('/productos/{id}', [ProductoApiController::class, 'show']);

        Route::get('/categorias', [CategoriaApiController::class, 'index']);
        Route::get('/categorias/{id}', [CategoriaApiController::class, 'show']);

        Route::get('/proveedores', [ProveedorApiController::class, 'index']);
        Route::get('/proveedores/{id}', [ProveedorApiController::class, 'show']);

        Route::get('/recetas', [RecetaApiController::class, 'index']);
        Route::get('/recetas/{id}', [RecetaApiController::class, 'show']);

        Route::get('/lotes', [LoteApiController::class, 'index']);
        Route::get('/lotes/{id}', [LoteApiController::class, 'show']);

        Route::get('/movimientos', [MovimientoApiController::class, 'index']);
        Route::get('/movimientos/{id}', [MovimientoApiController::class, 'show']);

        // Operaciones permitidas para todos los roles operativos autenticados
        Route::post('/movimientos', [MovimientoApiController::class, 'store']);
        Route::post('/recetas/{id}/preparar', [RecetaApiController::class, 'preparar']);

        // ---------------------------------------------------------------------
        // GESTIÓN DE INVENTARIO Y CATÁLOGO (Administrador, Encargado de inventario)
        // ---------------------------------------------------------------------
        Route::middleware('role:Administrador,Encargado de inventario')->group(function () {
            // Productos
            Route::post('/productos', [ProductoApiController::class, 'store']);
            Route::put('/productos/{id}', [ProductoApiController::class, 'update']);
            Route::patch('/productos/{id}', [ProductoApiController::class, 'update']);

            // Categorías
            Route::post('/categorias', [CategoriaApiController::class, 'store']);
            Route::put('/categorias/{id}', [CategoriaApiController::class, 'update']);
            Route::patch('/categorias/{id}', [CategoriaApiController::class, 'update']);

            // Proveedores
            Route::post('/proveedores', [ProveedorApiController::class, 'store']);
            Route::put('/proveedores/{id}', [ProveedorApiController::class, 'update']);
            Route::patch('/proveedores/{id}', [ProveedorApiController::class, 'update']);

            // Lotes y baja de lotes
            Route::post('/lotes', [LoteApiController::class, 'store']);
            Route::put('/lotes/{id}', [LoteApiController::class, 'update']);
            Route::patch('/lotes/{id}', [LoteApiController::class, 'update']);
            Route::post('/lotes/{id}/baja', [LoteApiController::class, 'baja']);

            // Recetas
            Route::post('/recetas', [RecetaApiController::class, 'store']);
            Route::put('/recetas/{id}', [RecetaApiController::class, 'update']);
            Route::patch('/recetas/{id}', [RecetaApiController::class, 'update']);

            // Auditoría
            Route::get('/auditoria', [DashboardApiController::class, 'auditoria']);
        });

        // ---------------------------------------------------------------------
        // OPERACIONES DE ALTO IMPACTO Y USUARIOS (Solo Administrador)
        // ---------------------------------------------------------------------
        Route::middleware('role:Administrador')->group(function () {
            Route::delete('/productos/{id}', [ProductoApiController::class, 'destroy']);
            Route::delete('/categorias/{id}', [CategoriaApiController::class, 'destroy']);
            Route::delete('/proveedores/{id}', [ProveedorApiController::class, 'destroy']);
            Route::delete('/lotes/{id}', [LoteApiController::class, 'destroy']);
            Route::delete('/recetas/{id}', [RecetaApiController::class, 'destroy']);

            // Roles y Usuarios CRUD
            Route::get('/roles', [DashboardApiController::class, 'roles']);
            Route::get('/usuarios', [UsuarioApiController::class, 'index']);
            Route::get('/usuarios/{id}', [UsuarioApiController::class, 'show']);
            Route::post('/usuarios', [UsuarioApiController::class, 'store']);
            Route::put('/usuarios/{id}', [UsuarioApiController::class, 'update']);
            Route::patch('/usuarios/{id}', [UsuarioApiController::class, 'update']);
            Route::delete('/usuarios/{id}', [UsuarioApiController::class, 'destroy']);
        });

    });

});
