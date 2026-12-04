<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Auditoria;
use App\Models\Categoria;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Notificacion;
use App\Models\Producto;
use App\Models\Role;
use App\Models\Ubicacion;
use App\Services\InventarioBusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends BaseApiController
{
    public function __construct(private readonly InventarioBusinessService $servicio)
    {
    }

    /**
     * Resumen operativo completo del inventario, alertas y movimientos recientes.
     */
    public function resumen(): JsonResponse
    {
        $this->servicio->sincronizarAlertasVencimiento();

        $totalProductos = Producto::count();
        $totalCategorias = Categoria::count();
        $bajoStockCount = Producto::whereColumn('cantidad', '<=', 'stock_minimo')
            ->where('cantidad', '>', 0)
            ->count();
        $agotadosCount = Producto::where('cantidad', '<=', 0)->count();

        $valorInventario = (float) (Producto::selectRaw('SUM(cantidad * precio_compra) as total')->value('total') ?? 0);
        $totalItems = (float) Producto::sum('cantidad');

        $lotesProximosCount = Lote::where('dado_de_baja', false)
            ->where('fecha_vencimiento', '<=', now()->addDays(5)->endOfDay())
            ->count();

        $lotesProximos = Lote::with(['producto', 'ubicacion'])
            ->where('dado_de_baja', false)
            ->where('fecha_vencimiento', '<=', now()->addDays(5)->endOfDay())
            ->orderBy('fecha_vencimiento', 'asc')
            ->take(6)
            ->get();

        $lotesVencidosCount = Lote::where('dado_de_baja', false)
            ->where('fecha_vencimiento', '<', now()->startOfDay())
            ->count();

        $movimientosRecientes = Movimiento::with(['usuario', 'proveedor', 'detalles.producto'])
            ->orderBy('fecha', 'desc')
            ->take(8)
            ->get();

        $productosBajoStock = Producto::with(['categoria', 'proveedor'])
            ->whereColumn('cantidad', '<=', 'stock_minimo')
            ->orderBy('cantidad', 'asc')
            ->get();

        $notificaciones = Notificacion::orderBy('creada_en', 'desc')
            ->take(10)
            ->get();

        $notificacionesNoLeidas = Notificacion::where('leida', false)->count();

        return $this->respuestaExito([
            'kpis' => [
                'total_productos' => $totalProductos,
                'total_categorias' => $totalCategorias,
                'bajo_stock' => $bajoStockCount,
                'agotados' => $agotadosCount,
                'lotes_proximos' => $lotesProximosCount,
                'lotes_vencidos' => $lotesVencidosCount,
                'valor_inventario_cop' => $valorInventario,
                'total_unidades' => $totalItems,
                'notificaciones_no_leidas' => $notificacionesNoLeidas,
            ],
            'lotes_proximos' => $lotesProximos,
            'movimientos_recientes' => $movimientosRecientes,
            'productos_bajo_stock' => $productosBajoStock,
            'notificaciones' => $notificaciones,
        ], 'Resumen del dashboard obtenido');
    }

    /**
     * Listado de ubicaciones disponibles en bodega/cocina.
     */
    public function ubicaciones(): JsonResponse
    {
        $ubicaciones = Ubicacion::orderBy('nombre', 'asc')->get();
        return $this->respuestaExito($ubicaciones, 'Listado de ubicaciones');
    }

    /**
     * Listado de roles disponibles en el sistema.
     */
    public function roles(): JsonResponse
    {
        $roles = Role::orderBy('id_rol', 'asc')->get();
        return $this->respuestaExito($roles, 'Listado de roles');
    }

    /**
     * Listado de notificaciones operativas.
     */
    public function notificaciones(): JsonResponse
    {
        $this->servicio->sincronizarAlertasVencimiento();

        $notificaciones = Notificacion::orderBy('creada_en', 'desc')->take(25)->get();
        $noLeidas = Notificacion::where('leida', false)->count();

        return $this->respuestaExito([
            'no_leidas' => $noLeidas,
            'lista' => $notificaciones,
        ], 'Notificaciones obtenidas');
    }

    /**
     * Marca una notificación como leída.
     */
    public function marcarNotificacionLeida(int $id): JsonResponse
    {
        $notificacion = Notificacion::find($id);
        if (!$notificacion) {
            return $this->respuestaError('Notificación no encontrada', 404);
        }

        $notificacion->update(['leida' => true]);

        return $this->respuestaExito($notificacion, 'Notificación marcada como leída');
    }

    /**
     * Historial de auditoría del sistema.
     */
    public function auditoria(Request $request): JsonResponse
    {
        $query = Auditoria::with('usuario');

        if ($request->filled('modulo')) {
            $query->where('modulo', $request->input('modulo'));
        }

        $registros = $query->orderBy('fecha', 'desc')
            ->paginate((int) $request->input('por_pagina', 25));

        return $this->respuestaExito($registros, 'Registro de auditoría obtenido');
    }
}
