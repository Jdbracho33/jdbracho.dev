<?php

namespace App\Services;

use App\Models\CorrelativoFiscal;
use App\Models\DetalleMovimientoInventario;
use App\Models\DetalleProduccionCocina;
use App\Models\InventarioDeposito;
use App\Models\MovimientoInventario;
use App\Models\ProduccionCocina;
use App\Models\Producto;
use App\Models\ProductoReceta;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Motor Transaccional de Descuento Proporcional y Control de Insumos (Escandallos / Recetas).
 * Gestiona la deducción atómica de ingredientes crudos por cada preparación vendida o comandada,
 * así como los reportes de producción directa de cocina por personal autorizado,
 * incorporando factores de rendimiento de lote, merma y trazabilidad completa en el Kárdex.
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

        $rendimiento = (float) ($producto->rendimiento_porciones > 0 ? $producto->rendimiento_porciones : 1.0);
        $movimientosRegistrados = [];

        foreach ($recetaItems as $item) {
            $insumo = $item->insumo;
            if (!$insumo) {
                continue;
            }

            // Cantidad a descontar calculada en base al rendimiento por porción y merma
            $cantidadDescontar = round(($cantidadVendida / $rendimiento) * $item->cantidadConMerma(), 4);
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

        $rendimiento = (float) ($producto->rendimiento_porciones > 0 ? $producto->rendimiento_porciones : 1.0);

        foreach ($recetaItems as $item) {
            $insumo = $item->insumo;
            if (!$insumo) {
                continue;
            }

            $cantidadReintegrar = round(($cantidadAnulada / $rendimiento) * $item->cantidadConMerma(), 4);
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
     * Registra un informe de preparación de cocina por parte del personal de cocina.
     * Descuenta atómicamente del inventario los materiales consumidos asegurando que
     * SOLO pertenezcan a la lista de ingredientes autorizados de la receta del platillo.
     *
     * @param Producto $producto Platillo preparado (tipo RECETA)
     * @param float $porcionesProducidas Cantidad de platos/porciones cocinadas
     * @param array $insumosConsumidos Lista de insumos tomados: [['insumo_id' => int, 'cantidad_consumida' => float]]
     * @param int $depositoId Depósito o almacén de donde se extrajeron los insumos
     * @param int $cocineroId Usuario del cocinero que preparó la comida
     * @param string|null $observaciones Notas o incidencias de la preparación
     * @return ProduccionCocina
     * @throws Exception Si el producto no es receta, si se incluye un insumo no autorizado o stock insuficiente
     */
    public function registrarProduccionCocina(
        Producto $producto,
        float $porcionesProducidas,
        array $insumosConsumidos,
        int $depositoId,
        int $cocineroId,
        ?string $observaciones = null
    ): ProduccionCocina {
        if ($porcionesProducidas <= 0) {
            throw new Exception("La cantidad de platillos preparados debe ser mayor a cero.");
        }

        if (!$producto->esReceta()) {
            throw new Exception("El producto '{$producto->nombre}' no está configurado como un platillo tipo RECETA.");
        }

        // Cargar ingredientes oficiales de la receta
        $recetaColeccion = $producto->relationLoaded('receta')
            ? $producto->receta
            : $producto->receta()->with('insumo')->get();
        $recetaItems = $recetaColeccion->keyBy('insumo_id');
        if ($recetaItems->isEmpty()) {
            throw new Exception("El platillo '{$producto->nombre}' no tiene una receta o escandallo de ingredientes configurado.");
        }

        // 1. REGLA ESTRICTA: Validar que todos los materiales tomados estén en la lista de ingredientes de la receta
        $rendimiento = (float) ($producto->rendimiento_porciones > 0 ? $producto->rendimiento_porciones : 1.0);
        $factorEscala = $porcionesProducidas / $rendimiento;

        foreach ($insumosConsumidos as $ing) {
            $insumoId = (int) ($ing['insumo_id'] ?? 0);
            $cantConsumida = (float) ($ing['cantidad_consumida'] ?? 0.0);

            if ($cantConsumida <= 0) {
                continue;
            }

            if (!$recetaItems->has($insumoId)) {
                $nombreInsumo = "Insumo #{$insumoId}";
                try {
                    $insumoAjeno = Producto::find($insumoId);
                    if ($insumoAjeno) {
                        $nombreInsumo = $insumoAjeno->nombre;
                    }
                } catch (\Throwable $e) {}
                throw new Exception("El material '{$nombreInsumo}' no pertenece a la lista de ingredientes autorizados para preparar el platillo '{$producto->nombre}'.");
            }
        }

        return DB::transaction(function () use (
            $producto,
            $porcionesProducidas,
            $insumosConsumidos,
            $depositoId,
            $cocineroId,
            $observaciones,
            $recetaItems,
            $factorEscala
        ) {
            ServicioPeriodoFiscal::validarFechaAbierta(now());

            // 1. Obtener correlativo seguro para la orden de producción de cocina
            $correlativoDoc = CorrelativoFiscal::obtenerSiguienteCorrelativo('PRODUCCION_COCINA');
            $correlativoNumero = $correlativoDoc['numero_documento'] ?? ('PRD-' . date('YmdHis'));

            // 2. Crear cabecera de Producción de Cocina
            $produccion = ProduccionCocina::create([
                'correlativo' => $correlativoNumero,
                'producto_id' => $producto->id,
                'deposito_id' => $depositoId,
                'cocinero_id' => $cocineroId,
                'porciones_producidas' => $porcionesProducidas,
                'costo_total' => 0.0000,
                'costo_unitario' => 0.0000,
                'fecha' => now(),
                'observaciones' => $observaciones,
            ]);

            // 3. Crear cabecera de movimiento Kárdex de salida
            $correlativoKardex = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');
            $movKardex = MovimientoInventario::create([
                'correlativo' => $correlativoKardex['numero_documento'],
                'tipo_movimiento' => 'SALIDA',
                'deposito_origen_id' => $depositoId,
                'deposito_destino_id' => null,
                'documento_tipo' => 'PRODUCCION_COCINA',
                'documento_id' => $produccion->id,
                'motivo' => "Consumo de insumos en cocina para {$porcionesProducidas} platos de '{$producto->nombre}'",
                'fecha' => now(),
                'usuario_id' => $cocineroId,
            ]);

            $costoTotalProduccion = 0.0;

            // 4. Procesar cada insumo consumido
            foreach ($insumosConsumidos as $ing) {
                $insumoId = (int) ($ing['insumo_id'] ?? 0);
                $cantConsumida = (float) ($ing['cantidad_consumida'] ?? 0.0);

                if ($cantConsumida <= 0) {
                    continue;
                }

                $recetaItem = $recetaItems->get($insumoId);
                $insumo = $recetaItem->insumo;
                if (!$insumo) {
                    $insumo = Producto::findOrFail($insumoId);
                }

                // Cantidad sugerida según formulación matemática de escandallo
                $cantSugerida = round($factorEscala * $recetaItem->cantidadConMerma(), 4);

                // Bloqueo pesimista de stock
                $stockActual = InventarioDeposito::where('producto_id', $insumoId)
                    ->where('deposito_id', $depositoId)
                    ->lockForUpdate()
                    ->first();

                if (!$stockActual || $stockActual->cantidad_disponible < $cantConsumida) {
                    $disp = $stockActual ? (float) $stockActual->cantidad_disponible : 0.00;
                    throw new Exception(
                        "Stock insuficiente del ingrediente '{$insumo->nombre}' en el depósito seleccionado. " .
                        "Requerido a descontar: {$cantConsumida}, Disponible actual: {$disp}."
                    );
                }

                // Descontar inventario
                $stockActual->cantidad_disponible = round($stockActual->cantidad_disponible - $cantConsumida, 4);
                $stockActual->save();

                $costoUnitarioInsumo = (float) ($insumo->costo_promedio > 0 ? $insumo->costo_promedio : $insumo->ultimo_costo);
                $subtotalCosto = round($cantConsumida * $costoUnitarioInsumo, 4);
                $costoTotalProduccion += $subtotalCosto;

                // Registrar detalle de producción de cocina
                DetalleProduccionCocina::create([
                    'produccion_cocina_id' => $produccion->id,
                    'insumo_id' => $insumoId,
                    'cantidad_sugerida' => $cantSugerida,
                    'cantidad_consumida' => $cantConsumida,
                    'costo_unitario' => $costoUnitarioInsumo,
                    'subtotal_costo' => $subtotalCosto,
                ]);

                // Registrar detalle en Kárdex
                DetalleMovimientoInventario::create([
                    'movimiento_inventario_id' => $movKardex->id,
                    'producto_id' => $insumoId,
                    'unidad_medida_id' => $insumo->unidad_medida_id,
                    'cantidad' => $cantConsumida,
                    'cantidad_base' => $cantConsumida,
                    'costo_unitario' => $costoUnitarioInsumo,
                    'subtotal_costo' => $subtotalCosto,
                ]);
            }

            // 5. Actualizar totales en la cabecera de producción
            $produccion->costo_total = round($costoTotalProduccion, 4);
            $produccion->costo_unitario = round($costoTotalProduccion / max(0.0001, $porcionesProducidas), 4);
            $produccion->save();

            return $produccion->fresh(['detalles.insumo', 'producto', 'cocinero']);
        });
    }

    /**
     * Calcula los insumos sugeridos teóricamente para una cantidad dada de platos a preparar
     */
    public function calcularInsumosSugeridos(Producto $producto, float $porciones): array
    {
        $rendimiento = (float) ($producto->rendimiento_porciones > 0 ? $producto->rendimiento_porciones : 1.0);
        $factor = max(0.0001, $porciones) / $rendimiento;

        $items = [];
        $recetaItems = $producto->relationLoaded('receta')
            ? $producto->receta
            : $producto->receta()->with('insumo.unidadMedida')->get();

        foreach ($recetaItems as $item) {
            $insumo = $item->insumo;
            if (!$insumo) {
                continue;
            }

            $cantSugerida = round($factor * $item->cantidadConMerma(), 4);
            $costoUnit = (float) ($insumo->costo_promedio > 0 ? $insumo->costo_promedio : $insumo->ultimo_costo);

            $items[] = [
                'insumo_id' => $insumo->id,
                'nombre' => $insumo->nombre,
                'codigo_interno' => $insumo->codigo_interno,
                'unidad' => $insumo->unidad_receta ?? $insumo->unidadMedida?->abreviatura ?? 'UND',
                'cantidad_requerida_receta' => (float) $item->cantidad_requerida,
                'merma_porcentaje' => (float) $item->merma_porcentaje,
                'cantidad_sugerida' => $cantSugerida,
                'cantidad_consumida' => $cantSugerida, // Valor por defecto ajustable por el cocinero
                'costo_unitario' => $costoUnit,
                'subtotal_costo' => round($cantSugerida * $costoUnit, 4),
            ];
        }

        return $items;
    }

    /**
     * Guarda o actualiza la receta de un platillo gastronómico (CRUD de Recetas)
     */
    public function guardarReceta(
        Producto $producto,
        array $ingredientes,
        float $rendimiento = 1.0,
        ?string $unidadReceta = null,
        ?string $estacion = null
    ): Producto {
        return DB::transaction(function () use ($producto, $ingredientes, $rendimiento, $unidadReceta, $estacion) {
            $producto->tipo_producto = Producto::TIPO_RECETA;
            $producto->rendimiento_porciones = max(0.01, $rendimiento);

            if ($unidadReceta) {
                $producto->unidad_receta = $unidadReceta;
            }
            if ($estacion) {
                $producto->estacion_preparacion = $estacion;
            }

            // Sincronizar ingredientes
            ProductoReceta::where('producto_padre_id', $producto->id)->delete();

            foreach ($ingredientes as $item) {
                $insumoId = (int) ($item['insumo_id'] ?? 0);
                $cant = (float) ($item['cantidad_requerida'] ?? 0.0);
                $merma = (float) ($item['merma_porcentaje'] ?? 0.0);

                if ($insumoId > 0 && $cant > 0) {
                    ProductoReceta::create([
                        'producto_padre_id' => $producto->id,
                        'insumo_id' => $insumoId,
                        'cantidad_requerida' => $cant,
                        'merma_porcentaje' => max(0.0, min(100.0, $merma)),
                    ]);
                }
            }

            // Recalcular y actualizar costo promedio teórico
            $producto->costo_promedio = $producto->calcularCostoTeoricoReceta();
            $producto->save();

            return $producto->fresh(['receta.insumo']);
        });
    }

    /**
     * Elimina una receta de platillo
     */
    public function eliminarReceta(Producto $producto): void
    {
        DB::transaction(function () use ($producto) {
            ProductoReceta::where('producto_padre_id', $producto->id)->delete();
            $producto->tipo_producto = Producto::TIPO_SIMPLE;
            $producto->rendimiento_porciones = 1.00;
            $producto->save();
        });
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

        $rendimiento = (float) ($producto->rendimiento_porciones > 0 ? $producto->rendimiento_porciones : 1.0);
        $factor = $cantidad / $rendimiento;
        $faltantes = [];

        foreach ($recetaItems as $item) {
            $insumo = $item->insumo;
            if (!$insumo) {
                continue;
            }

            $cantidadRequerida = round($factor * $item->cantidadConMerma(), 4);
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
     * Calcula en tiempo real el costo teórico unitario del plato (costo lote / rendimiento)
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
