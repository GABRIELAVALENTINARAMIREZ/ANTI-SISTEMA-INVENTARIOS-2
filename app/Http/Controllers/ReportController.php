<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Lote;
use App\Models\Producto;

class ReportController extends Controller
{
    public function index()
    {
        try {
            $valorInventario = Producto::selectRaw('SUM(cantidad * precio_compra) as total')->value('total') ?? 0;
            $totalItems = Producto::sum('cantidad');
            $productosBajoStock = Producto::with(['categoria', 'proveedor'])
                ->whereColumn('cantidad', '<=', 'stock_minimo')
                ->orderBy('cantidad', 'asc')
                ->get();
            $lotesVencidos = Lote::with('producto')
                ->where('fecha_vencimiento', '<=', now()->addDays(5))
                ->where('dado_de_baja', false)
                ->orderBy('fecha_vencimiento', 'asc')
                ->get();
            $auditorias = Auditoria::with('usuario')
                ->orderBy('fecha', 'desc')
                ->take(15)
                ->get();
        } catch (\Exception $e) {
            $valorInventario = 0;
            $totalItems = 0;
            $productosBajoStock = collect();
            $lotesVencidos = collect();
            $auditorias = collect();
        }

        return view('reportes.index', compact(
            'valorInventario',
            'totalItems',
            'productosBajoStock',
            'lotesVencidos',
            'auditorias'
        ));
    }
}
