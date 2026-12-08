<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Notificacion;
use App\Models\Producto;
use App\Models\Receta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventarioBusinessService
{
    /**
     * Registra una entrada en la tabla de auditoría del sistema.
     */
    public function registrarAuditoria(?int $idUsuario, string $accion, string $modulo, string $detalle): void
    {
        if (!$idUsuario) {
            return;
        }

        Auditoria::create([
            'id_usuario' => $idUsuario,
            'accion' => $accion,
            'modulo' => $modulo,
            'detalle' => $detalle,
            'fecha' => now(),
        ]);
    }

    /**
     * Evalúa el nivel de existencias de un producto y emite alertas si está agotado o en bajo stock.
     */
    public function verificarAlertasStock(Producto $producto): void
    {
        if ($producto->cantidad <= 0) {
            $titulo = "Stock agotado: {$producto->nombre}";
            $existe = Notificacion::where('titulo', $titulo)->where('leida', false)->exists();
            if (!$existe) {
                Notificacion::create([
                    'titulo' => $titulo,
                    'mensaje' => "El insumo {$producto->codigo} ({$producto->nombre}) llegó a 0 {$producto->unidad_medida}. Requiere reposición inmediata.",
                    'severidad' => 'critica',
                    'leida' => false,
                    'creada_en' => now(),
                ]);
            }
            return;
        }

        if ($producto->cantidad <= $producto->stock_minimo) {
            $titulo = "Stock bajo mínimo: {$producto->nombre}";
            $existe = Notificacion::where('titulo', $titulo)->where('leida', false)->exists();
            if (!$existe) {
                Notificacion::create([
                    'titulo' => $titulo,
                    'mensaje' => "Existencias actuales: {$producto->cantidad} {$producto->unidad_medida} (mínimo requerido: {$producto->stock_minimo}).",
                    'severidad' => 'advertencia',
                    'leida' => false,
                    'creada_en' => now(),
                ]);
            }
        }
    }

    /**
     * Genera notificaciones para lotes vencidos o próximos a vencer (<= 5 días) si no tienen alerta activa.
     */
    public function sincronizarAlertasVencimiento(): void
    {
        $lotesCriticos = Lote::with('producto')
            ->where('dado_de_baja', false)
            ->where('cantidad', '>', 0)
            ->where('fecha_vencimiento', '<=', now()->addDays(5)->endOfDay())
            ->get();

        foreach ($lotesCriticos as $lote) {
            $estado = $lote->estado;
            $nombreProducto = $lote->producto?->nombre ?? 'Insumo';
            $titulo = $estado === 'vencido'
                ? "Lote vencido: {$lote->numero_lote}"
                : "Lote próximo a vencer: {$lote->numero_lote}";

            $existe = Notificacion::where('titulo', $titulo)->where('leida', false)->exists();
            if (!$existe) {
                Notificacion::create([
                    'titulo' => $titulo,
                    'mensaje' => "{$nombreProducto} ({$lote->cantidad} unidades) vence el {$lote->fecha_vencimiento->format('d/m/Y')}.",
                    'severidad' => $estado === 'vencido' ? 'critica' : 'advertencia',
                    'leida' => false,
                    'creada_en' => now(),
                ]);
            }
        }
    }

    /**
     * Procesa un movimiento de inventario atómico (entrada/salida) actualizando existencias, auditoría y alertas.
     *
     * @throws ValidationException
     */
    public function aplicarMovimiento(array $datos, int $idUsuario): Movimiento
    {
        return DB::transaction(function () use ($datos, $idUsuario) {
            $tipo = $datos['tipo'];
            $detalles = $datos['detalles'];

            $cantidadesPorProducto = collect($detalles)
                ->groupBy(fn ($item) => (int) $item['id_producto'])
                ->map(fn ($items) => (float) $items->sum('cantidad'));

            $productos = Producto::whereIn('id_producto', $cantidadesPorProducto->keys())
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_producto');

            foreach ($cantidadesPorProducto as $idProducto => $cantidadSolicitada) {
                $producto = $productos->get($idProducto);
                if (!$producto) {
                    throw ValidationException::withMessages([
                        'detalles' => ['Uno de los productos seleccionados ya no está disponible.'],
                    ]);
                }

                if ($tipo === 'salida' && (float) $producto->cantidad < $cantidadSolicitada) {
                    throw ValidationException::withMessages([
                        'detalles' => [
                            "Stock insuficiente para '{$producto->nombre}'. Disponible: {$producto->cantidad} {$producto->unidad_medida}, Solicitado: {$cantidadSolicitada}",
                        ],
                    ]);
                }
            }

            $totalCOP = 0;
            $lineasPreparadas = [];
            foreach ($detalles as $item) {
                $producto = $productos->get((int) $item['id_producto']);
                $cantidad = (float) $item['cantidad'];
                $costoUnitario = isset($item['costo_unitario'])
                    ? (float) $item['costo_unitario']
                    : (float) $producto->precio_compra;

                $totalCOP += $cantidad * $costoUnitario;
                $lineasPreparadas[] = [
                    'id_producto' => $producto->id_producto,
                    'cantidad' => $cantidad,
                    'costo_unitario' => $costoUnitario,
                ];
            }

            $movimiento = Movimiento::create([
                'tipo' => $tipo,
                'subtipo' => $datos['subtipo'],
                'id_proveedor' => $datos['id_proveedor'] ?? null,
                'id_usuario' => $idUsuario,
                'observacion' => $datos['observacion'] ?? null,
                'total_cop' => $totalCOP,
                'fecha' => now(),
            ]);

            foreach ($lineasPreparadas as $linea) {
                $movimiento->detalles()->create($linea);
            }

            $resumenItems = [];
            foreach ($cantidadesPorProducto as $idProducto => $cantidadTotal) {
                /** @var Producto $producto */
                $producto = $productos->get($idProducto);
                if ($tipo === 'entrada') {
                    $producto->increment('cantidad', $cantidadTotal);
                } else {
                    $producto->decrement('cantidad', $cantidadTotal);
                }

                $producto->refresh();
                $this->verificarAlertasStock($producto);
                $resumenItems[] = "{$cantidadTotal} {$producto->unidad_medida} de {$producto->nombre}";
            }

            $accion = $tipo === 'entrada' ? 'REGISTRAR_ENTRADA' : 'REGISTRAR_SALIDA';
            if (stripos($datos['subtipo'], 'merma') !== false || stripos($datos['subtipo'], 'pérdida') !== false || stripos($datos['subtipo'], 'perdida') !== false) {
                $accion = 'REGISTRAR_MERMA';
            }

            $this->registrarAuditoria(
                $idUsuario,
                $accion,
                'Movimientos',
                "{$datos['subtipo']}: ".implode(', ', $resumenItems)
            );

            return $movimiento->load(['usuario', 'proveedor', 'detalles.producto']);
        });
    }

    /**
     * Descuenta ingredientes de inventario por preparación de N porciones de una receta (con deducción FEFO en lotes).
     *
     * @throws ValidationException
     */
    public function prepararReceta(Receta $receta, int $porciones, ?string $observacion, int $idUsuario): array
    {
        return DB::transaction(function () use ($receta, $porciones, $observacion, $idUsuario) {
            $receta->load('ingredientes.producto');

            if ($receta->ingredientes->isEmpty()) {
                throw ValidationException::withMessages([
                    'ingredientes' => ['La receta no tiene ingredientes configurados para descontar del inventario.'],
                ]);
            }

            $faltantes = [];
            $detallesMovimiento = [];

            foreach ($receta->ingredientes as $ing) {
                $producto = Producto::lockForUpdate()->find($ing->id_producto);
                $requerido = round((float) $ing->cantidad * $porciones, 2);

                if (!$producto) {
                    $faltantes[] = "Ingrediente #{$ing->id_producto} no encontrado en catálogo.";
                    continue;
                }

                if ((float) $producto->cantidad < $requerido) {
                    $faltantes[] = "{$producto->nombre}: disponible {$producto->cantidad} {$producto->unidad_medida}, requerido {$requerido} {$producto->unidad_medida}";
                }

                $detallesMovimiento[] = [
                    'producto' => $producto,
                    'cantidad' => $requerido,
                    'costo_unitario' => (float) $producto->precio_compra,
                ];
            }

            if (!empty($faltantes)) {
                throw ValidationException::withMessages([
                    'stock' => ['Stock insuficiente para preparar '.$porciones.' porción(es): '.implode('; ', $faltantes)],
                ]);
            }

            $totalCosto = 0;
            foreach ($detallesMovimiento as $item) {
                $totalCosto += $item['cantidad'] * $item['costo_unitario'];
            }

            $movimiento = Movimiento::create([
                'tipo' => 'salida',
                'subtipo' => 'Venta / Receta',
                'id_proveedor' => null,
                'id_usuario' => $idUsuario,
                'observacion' => $observacion ?: "Preparación de {$porciones}x {$receta->nombre}",
                'total_cop' => $totalCosto,
                'fecha' => now(),
            ]);

            foreach ($detallesMovimiento as $item) {
                /** @var Producto $producto */
                $producto = $item['producto'];
                $requerido = $item['cantidad'];

                $movimiento->detalles()->create([
                    'id_producto' => $producto->id_producto,
                    'cantidad' => $requerido,
                    'costo_unitario' => $item['costo_unitario'],
                ]);

                $producto->decrement('cantidad', $requerido);
                $producto->refresh();

                // Descuento FEFO opcional en lotes activos (primero el más próximo a vencer)
                $porDescontarLote = $requerido;
                $lotesActivos = Lote::where('id_producto', $producto->id_producto)
                    ->where('dado_de_baja', false)
                    ->where('cantidad', '>', 0)
                    ->orderBy('fecha_vencimiento', 'asc')
                    ->lockForUpdate()
                    ->get();

                foreach ($lotesActivos as $lote) {
                    if ($porDescontarLote <= 0) {
                        break;
                    }
                    $disponibleLote = (float) $lote->cantidad;
                    $descuento = min($disponibleLote, $porDescontarLote);
                    $lote->decrement('cantidad', $descuento);
                    $porDescontarLote -= $descuento;
                }

                $this->verificarAlertasStock($producto);
            }

            $this->registrarAuditoria(
                $idUsuario,
                'EJECUTAR_RECETA',
                'Recetas',
                "Descuento automático por preparación de {$porciones}x {$receta->nombre} (Movimiento #{$movimiento->id_movimiento})"
            );

            return [
                'receta' => $receta->fresh(['ingredientes.producto']),
                'porciones' => $porciones,
                'costo_insumos_cop' => $totalCosto,
                'movimiento' => $movimiento->load(['usuario', 'detalles.producto']),
            ];
        });
    }

    /**
     * Da de baja un lote (por vencimiento o merma) y opcionalmente descuenta del stock general.
     *
     * @throws ValidationException
     */
    public function darDeBajaLote(Lote $lote, bool $descontarStock, ?string $observacion, int $idUsuario): array
    {
        return DB::transaction(function () use ($lote, $descontarStock, $observacion, $idUsuario) {
            $loteLocked = Lote::with('producto')->lockForUpdate()->findOrFail($lote->id_lote);

            if ($loteLocked->dado_de_baja) {
                throw ValidationException::withMessages([
                    'lote' => ['Este lote ya fue dado de baja previamente.'],
                ]);
            }

            $cantidadLote = (float) $loteLocked->cantidad;
            $movimiento = null;

            if ($descontarStock && $cantidadLote > 0 && $loteLocked->id_producto) {
                $producto = Producto::lockForUpdate()->find($loteLocked->id_producto);
                if ($producto && (float) $producto->cantidad > 0) {
                    $descuento = min((float) $producto->cantidad, $cantidadLote);
                    $totalCop = $descuento * (float) $producto->precio_compra;

                    $movimiento = Movimiento::create([
                        'tipo' => 'salida',
                        'subtipo' => 'Pérdida / Desperdicio',
                        'id_proveedor' => null,
                        'id_usuario' => $idUsuario,
                        'observacion' => $observacion ?: "Baja de lote {$loteLocked->numero_lote} ({$producto->nombre})",
                        'total_cop' => $totalCop,
                        'fecha' => now(),
                    ]);

                    $movimiento->detalles()->create([
                        'id_producto' => $producto->id_producto,
                        'cantidad' => $descuento,
                        'costo_unitario' => (float) $producto->precio_compra,
                    ]);

                    $producto->decrement('cantidad', $descuento);
                    $producto->refresh();
                    $this->verificarAlertasStock($producto);
                }
            }

            $loteLocked->update(['dado_de_baja' => true]);

            $this->registrarAuditoria(
                $idUsuario,
                'BAJA_LOTE',
                'Lotes',
                "Lote {$loteLocked->numero_lote} dado de baja (cantidad: {$cantidadLote})"
            );

            return [
                'lote' => $loteLocked->fresh(['producto', 'ubicacion']),
                'movimiento' => $movimiento ? $movimiento->load(['usuario', 'detalles.producto']) : null,
            ];
        });
    }
}
