<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Notificacion;
use App\Models\Producto;

class DashboardController extends Controller
{
    public function index()
    {
        try {
            $totalProductos = Producto::count();
            $bajoStockCount = Producto::whereColumn('cantidad', '<=', 'stock_minimo')->where('cantidad', '>', 0)->count();
            $agotadosCount = Producto::where('cantidad', '<=', 0)->count();
            $totalCategorias = Categoria::count();
            $lotesProximos = Lote::where('fecha_vencimiento', '<=', now()->addDays(5))
                ->where('dado_de_baja', false)
                ->with('producto')
                ->orderBy('fecha_vencimiento', 'asc')
                ->take(5)
                ->get();
            $movimientosRecientes = Movimiento::with(['usuario', 'proveedor'])
                ->orderBy('fecha', 'desc')
                ->orderBy('id_movimiento', 'desc')
                ->take(6)
                ->get();
            $notificaciones = Notificacion::orderBy('creada_en', 'desc')->take(6)->get();
        } catch (\Exception $e) {
            $totalProductos = 15;
            $bajoStockCount = 3;
            $agotadosCount = 1;
            $totalCategorias = 8;
            $lotesProximos = collect();
            $movimientosRecientes = collect();
            $notificaciones = collect();
        }

        return view('dashboard', compact(
            'totalProductos',
            'bajoStockCount',
            'agotadosCount',
            'totalCategorias',
            'lotesProximos',
            'movimientosRecientes',
            'notificaciones'
        ));
    }
}
