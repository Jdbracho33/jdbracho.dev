<?php

namespace App\Services;

use App\Models\CorrelativoFiscal;
use App\Models\DetalleMovimientoInventario;
use App\Models\InventarioDeposito;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\ProductoReceta;
use Exception;
use Illuminate\Support\Facades\DB;

/**
 * Motor Transaccional de Descuento Proporcional y Control de Insumos (Escandallos / Recetas).
 * Gestiona la deducción atómica de ingredientes crudos por cada preparación vendida o comandada,
 * incorporando factores de merma y trazabilidad completa en el Kárdex.
 */
class ServicioRecetas
{
    /**
     * Descuenta proporcionalmente los insumos de una receta vendida o comandada
     *
     * @throws Exception Si algún insumo carece de stock físico en el depósito
     */
    public function descontarInsumosPorVenta(
        Producto $producto,
        float $cantidadVendida,
        int $depositoId,
        ?int $documentoReferenciaId = null,
        string $documentoReferencia = '',
        int $usuarioId = 1
    ): array {
        ServicioPeriodoFiscal::validarFechaAbierta(now());

        $recetaItems = $producto->receta()->with('insumo')->get();
        if ($recetaItems->isEmpty()) {
            return [];
        }

        $movimientosRegistrados = [];

        foreach ($recetaItems as $item) {
            $insumo = $item->insumo;
            if (!$insumo) {
                continue;
            }

            $cantidadDescontar = round($cantidadVendida * $item->cantidadConMerma(), 4);
            if ($cantidadDescontar <= 0) {
                continue;
            }

            // Bloqueo pesimista del inventario en depósito para evitar condiciones de carrera
            $stockActual = InventarioDeposito::where('producto_id', $insumo->id)
                ->where('deposito_id', $depositoId)
                ->lockForUpdate()
                ->first();

            if (!$stockActual || $stockActual->cantidad_disponible < $cantidadDescontar) {
                $disponible = $stockActual ? (float) $stockActual->cantidad_disponible : 0.00;
                throw new Exception(
                    "Stock insuficiente del insumo '{$insumo->nombre}' para preparar {$cantidadVendida}x '{$producto->nombre}'. " .
                    "Requerido: {$cantidadDescontar} {$insumo->unidad_receta}, Disponible: {$disponible}."
                );
            }

            // 1. Descontar en tabla de existencias
            $stockActual->cantidad_disponible = round($stockActual->cantidad_disponible - $cantidadDescontar, 4);
            $stockActual->save();

            // 2. Asignar correlativo seguro de Kárdex
            $correlativoDoc = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');

            // 3. Registrar Movimiento en Kárdex
            $mov = MovimientoInventario::create([
                'correlativo' => $correlativoDoc['numero_documento'],
                'tipo_movimiento' => 'SALIDA',
                'deposito_origen_id' => $depositoId,
                'deposito_destino_id' => null,
                'documento_tipo' => 'VENTA_RECETA',
                'documento_id' => $documentoReferenciaId,
                'motivo' => "Consumo de Insumo para {$cantidadVendida}x '{$producto->nombre}' según {$documentoReferencia}",
                'fecha' => now(),
                'usuario_id' => $usuarioId,
            ]);

            DetalleMovimientoInventario::create([
                'movimiento_inventario_id' => $mov->id,
                'producto_id' => $insumo->id,
                'unidad_medida_id' => $insumo->unidad_medida_id,
                'cantidad' => $cantidadDescontar,
                'cantidad_base' => $cantidadDescontar,
                'costo_unitario' => (float) $insumo->costo_promedio,
                'subtotal_costo' => round($insumo->costo_promedio * $cantidadDescontar, 4),
            ]);

            $movimientosRegistrados[] = [
                'insumo_id' => $insumo->id,
                'insumo_nombre' => $insumo->nombre,
                'cantidad_descontada' => $cantidadDescontar,
                'stock_restante' => (float) $stockActual->cantidad_disponible,
            ];
        }

        return $movimientosRegistrados;
    }

    /**
     * Revierte los insumos descontados en caso de anulación de comanda o factura
     */
    public function revertirInsumosPorAnulacion(
        Producto $producto,
        float $cantidadAnulada,
        int $depositoId,
        ?int $documentoReferenciaId = null,
        string $documentoReferencia = '',
        int $usuarioId = 1
    ): void {
        ServicioPeriodoFiscal::validarFechaAbierta(now());

        $recetaItems = $producto->receta()->with('insumo')->get();
        if ($recetaItems->isEmpty()) {
            return;
        }

        foreach ($recetaItems as $item) {
            $insumo = $item->insumo;
            if (!$insumo) {
                continue;
            }

            $cantidadReintegrar = round($cantidadAnulada * $item->cantidadConMerma(), 4);
            if ($cantidadReintegrar <= 0) {
                continue;
            }

            $stock = InventarioDeposito::where('producto_id', $insumo->id)
                ->where('deposito_id', $depositoId)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $stock = InventarioDeposito::create([
                    'producto_id' => $insumo->id,
                    'deposito_id' => $depositoId,
                    'cantidad_disponible' => 0.00,
                    'cantidad_reservada' => 0.00,
                ]);
                $stock = InventarioDeposito::where('id', $stock->id)->lockForUpdate()->first();
            }

            $stock->cantidad_disponible = round($stock->cantidad_disponible + $cantidadReintegrar, 4);
            $stock->save();

            // Registrar Reintegro en Kárdex
            $correlativoDoc = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');

            $mov = MovimientoInventario::create([
                'correlativo' => $correlativoDoc['numero_documento'],
                'tipo_movimiento' => 'ENTRADA',
                'deposito_origen_id' => $depositoId,
                'deposito_destino_id' => null,
                'documento_tipo' => 'ANULACION_RECETA',
                'documento_id' => $documentoReferenciaId,
                'motivo' => "Reintegro de Insumo por Anulación de {$cantidadAnulada}x '{$producto->nombre}' según {$documentoReferencia}",
                'fecha' => now(),
                'usuario_id' => $usuarioId,
            ]);

            DetalleMovimientoInventario::create([
                'movimiento_inventario_id' => $mov->id,
                'producto_id' => $insumo->id,
                'unidad_medida_id' => $insumo->unidad_medida_id,
                'cantidad' => $cantidadReintegrar,
                'cantidad_base' => $cantidadReintegrar,
                'costo_unitario' => (float) $insumo->costo_promedio,
                'subtotal_costo' => round($insumo->costo_promedio * $cantidadReintegrar, 4),
            ]);
        }
    }

    /**
     * Verifica preventivamente si todos los insumos tienen stock suficiente en el depósito
     */
    public function verificarDisponibilidadInsumos(Producto $producto, float $cantidad, int $depositoId): array
    {
        $recetaItems = $producto->receta()->with('insumo')->get();
        if ($recetaItems->isEmpty()) {
            return ['disponible' => true, 'faltantes' => []];
        }

        $faltantes = [];

        foreach ($recetaItems as $item) {
            $insumo = $item->insumo;
            if (!$insumo) {
                continue;
            }

            $cantidadRequerida = round($cantidad * $item->cantidadConMerma(), 4);
            $stockActual = (float) (InventarioDeposito::where('producto_id', $insumo->id)
                ->where('deposito_id', $depositoId)
                ->value('cantidad_disponible') ?? 0.0);

            if ($stockActual < $cantidadRequerida) {
                $faltantes[] = [
                    'insumo_id' => $insumo->id,
                    'insumo_nombre' => $insumo->nombre,
                    'requerido' => $cantidadRequerida,
                    'disponible' => $stockActual,
                    'deficit' => round($cantidadRequerida - $stockActual, 4),
                ];
            }
        }

        return [
            'disponible' => empty($faltantes),
            'faltantes' => $faltantes,
        ];
    }

    /**
     * Calcula en tiempo real el costo teórico del plato sumando el costo CPP de cada ingrediente con su merma
     */
    public function calcularCostoTeorico(Producto $producto): float
    {
        return $producto->calcularCostoTeoricoReceta();
    }

    /**
     * Sugiere el precio de venta en USD según el costo teórico y el margen deseado
     */
    public function sugerirPrecioVenta(Producto $producto, float $margenPorcentaje = 30.0): float
    {
        $costoTeorico = $this->calcularCostoTeorico($producto);
        if ($costoTeorico <= 0) {
            return (float) $producto->precio_venta_base;
        }

        return round($costoTeorico * (1 + ($margenPorcentaje / 100)), 2);
    }
}
