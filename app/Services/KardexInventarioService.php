<?php

namespace App\Services;

use App\Models\CorrelativoFiscal;
use App\Models\DetalleMovimientoInventario;
use App\Models\InventarioDeposito;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\ProductoCombo;
use App\Models\ProductoComboItem;
use App\Models\ProductoLote;
use App\Models\ProductoSerial;
use App\Models\TrasladoMercancia;
use App\Models\DetalleTrasladoMercancia;
use App\Models\TomaInventario;
use App\Models\DetalleTomaInventario;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Servicio Especializado de Kárdex Continuo, Costeo Multi-Divisa (CPP / Último Costo)
 * y Trazabilidad Avanzada (FEFO, Lotes, Seriales/IMEI, Combos/Recetas, Mayor/Detal).
 */
class KardexInventarioService
{
    /**
     * Validar y descontar existencias atómicamente con bloqueo pesimista (lockForUpdate).
     * Soporta productos simples, pesables, combos/recetas, lotes FEFO y seriales.
     */
    public function descontarStockVenta(
        int $productoId,
        int $depositoId,
        float $cantidad,
        float $factorConversion,
        int $usuarioId,
        string $documentoReferencia,
        ?int $documentoId = null,
        ?string $numeroLote = null,
        ?string $serialImei = null
    ): array {
        // Bloqueo Duro Fiscal: Comprobar que el período fiscal actual esté ABIERTO
        ServicioPeriodoFiscal::validarFechaAbierta(now());

        /** @var Producto $producto */
        $producto = Producto::with(['unidadMedida', 'componentesCombo', 'combos'])->lockForUpdate()->findOrFail($productoId);
        $cantidadBase = round($cantidad * $factorConversion, 4);

        if ($cantidadBase <= 0) {
            throw new Exception("La cantidad a descontar debe ser mayor a cero.");
        }

        // Si es un combo o receta, descontar sus ingredientes/componentes
        if ($producto->esCombo()) {
            return $this->descontarComponentesCombo(
                $producto,
                $depositoId,
                $cantidad,
                $usuarioId,
                $documentoReferencia,
                $documentoId
            );
        }

        if ($producto->esReceta()) {
            return app(ServicioRecetas::class)->descontarInsumosPorVenta(
                $producto,
                $cantidadBase,
                $depositoId,
                $documentoId,
                $documentoReferencia,
                $usuarioId
            );
        }

        // Bloqueo pesimista del inventario en depósito
        $stockActual = InventarioDeposito::where('producto_id', $producto->id)
            ->where('deposito_id', $depositoId)
            ->lockForUpdate()
            ->first();

        if (!$stockActual || $stockActual->cantidad_disponible < $cantidadBase) {
            $disponible = $stockActual ? $stockActual->cantidad_disponible : 0.00;
            throw new Exception("Stock insuficiente para '{$producto->nombre}' en el depósito seleccionado. Solicitado: {$cantidadBase}, Disponible: {$disponible}");
        }

        // 1. Descontar en tabla de existencias
        $stockActual->cantidad_disponible = round($stockActual->cantidad_disponible - $cantidadBase, 4);
        $stockActual->save();

        // 2. Control de Lote FEFO si aplica
        if (Schema::hasTable('producto_lotes')) {
            $this->procesarSalidaLoteFEFO($producto->id, $depositoId, $cantidadBase, $numeroLote);
        }

        // 3. Control de Serial / IMEI si aplica
        if ($serialImei && Schema::hasTable('producto_seriales')) {
            $this->marcarSerialFacturado($producto->id, $serialImei, $documentoId);
        }

        // 4. Registro en Kárdex
        $correlativoMov = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');

        $movimiento = MovimientoInventario::create([
            'correlativo' => $correlativoMov['numero_documento'],
            'tipo_movimiento' => 'SALIDA',
            'deposito_id' => $depositoId,
            'producto_id' => $producto->id,
            'deposito_origen_id' => $depositoId,
            'deposito_destino_id' => null,
            'documento_tipo' => 'VENTA',
            'documento_id' => $documentoId,
            'motivo' => "Despacho por Venta según {$documentoReferencia}",
            'fecha' => now(),
            'usuario_id' => $usuarioId,
        ]);

        $costoUnitario = (float) $producto->costo_promedio;
        $subtotalCosto = round($costoUnitario * $cantidadBase, 4);

        DetalleMovimientoInventario::create([
            'movimiento_inventario_id' => $movimiento->id,
            'producto_id' => $producto->id,
            'unidad_medida_id' => $producto->unidad_medida_id,
            'cantidad' => $cantidad,
            'cantidad_base' => $cantidadBase,
            'costo_unitario' => $costoUnitario,
            'subtotal_costo' => $subtotalCosto,
        ]);

        return [
            'producto_id' => $producto->id,
            'cantidad_base_descontada' => $cantidadBase,
            'stock_restante' => $stockActual->cantidad_disponible,
            'costo_total_salida' => $subtotalCosto,
        ];
    }

    /**
     * Reversar inventario por anulación o emisión de Nota de Crédito.
     */
    public function reingresarStockDevolucion(
        int $productoId,
        int $depositoId,
        float $cantidadBase,
        float $costoUnitario,
        int $usuarioId,
        string $documentoReferencia,
        ?int $documentoId = null,
        ?float $cantidadDocumento = null
    ): void {
        // Bloqueo Duro Fiscal: Comprobar que el período fiscal actual esté ABIERTO
        ServicioPeriodoFiscal::validarFechaAbierta(now());
        /** @var Producto $producto */
        $producto = Producto::with(['componentesCombo', 'combos'])->lockForUpdate()->findOrFail($productoId);

        // Si es combo, reingresar los componentes individuales
        if ($producto->esCombo()) {
            $cantidadCombo = $cantidadDocumento ?? $cantidadBase;
            $items = $producto->componentesCombo()->exists() 
                ? $producto->componentesCombo()->get() 
                : $producto->combos()->get();

            foreach ($items as $combo) {
                $componenteId = $combo->producto_componente_id;
                $cantRequeridaFactor = (float) ($combo->cantidad ?? $combo->cantidad_requerida ?? 1.0);
                $cantAReingresar = round($cantidadCombo * $cantRequeridaFactor, 4);
                $componente = Producto::lockForUpdate()->findOrFail($componenteId);

                $stock = InventarioDeposito::where('producto_id', $componente->id)
                    ->where('deposito_id', $depositoId)
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    $stock = InventarioDeposito::create([
                        'producto_id' => $componente->id,
                        'deposito_id' => $depositoId,
                        'cantidad_disponible' => 0.00,
                        'cantidad_reservada' => 0.00,
                    ]);
                    $stock = InventarioDeposito::where('id', $stock->id)->lockForUpdate()->first();
                }

                $stock->cantidad_disponible = round($stock->cantidad_disponible + $cantAReingresar, 4);
                $stock->save();

                $correlativoMov = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');
                $movimiento = MovimientoInventario::create([
                    'correlativo' => $correlativoMov['numero_documento'],
                    'tipo_movimiento' => 'ENTRADA',
                    'deposito_id' => $depositoId,
                    'producto_id' => $componente->id,
                    'deposito_origen_id' => null,
                    'deposito_destino_id' => $depositoId,
                    'documento_tipo' => 'NOTA_CREDITO',
                    'documento_id' => $documentoId,
                    'motivo' => "Reingreso de componente '{$componente->nombre}' por devolución de combo {$producto->nombre} sobre {$documentoReferencia}",
                    'fecha' => now(),
                    'usuario_id' => $usuarioId,
                ]);

                DetalleMovimientoInventario::create([
                    'movimiento_inventario_id' => $movimiento->id,
                    'producto_id' => $componente->id,
                    'unidad_medida_id' => $componente->unidad_medida_id,
                    'cantidad' => $cantAReingresar,
                    'cantidad_base' => $cantAReingresar,
                    'costo_unitario' => (float) $componente->costo_promedio,
                    'subtotal_costo' => round((float) $componente->costo_promedio * $cantAReingresar, 4),
                ]);
            }
            return;
        }

        // Si es producto tipo receta gastronómica, reingresar los insumos crudos
        if ($producto->esReceta()) {
            app(ServicioRecetas::class)->revertirInsumosPorAnulacion(
                $producto,
                $cantidadDocumento ?? $cantidadBase,
                $depositoId,
                $documentoId,
                $documentoReferencia,
                $usuarioId
            );
            return;
        }

        $stock = InventarioDeposito::where('producto_id', $producto->id)
            ->where('deposito_id', $depositoId)
            ->lockForUpdate()
            ->first();

        if (!$stock) {
            $stock = InventarioDeposito::create([
                'producto_id' => $producto->id,
                'deposito_id' => $depositoId,
                'cantidad_disponible' => 0.00,
                'cantidad_reservada' => 0.00,
            ]);
            $stock = InventarioDeposito::where('id', $stock->id)->lockForUpdate()->first();
        }

        $stock->cantidad_disponible = round($stock->cantidad_disponible + $cantidadBase, 4);
        $stock->save();

        // Registrar movimiento de Entrada en Kárdex
        $correlativoMov = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');

        $movimiento = MovimientoInventario::create([
            'correlativo' => $correlativoMov['numero_documento'],
            'tipo_movimiento' => 'ENTRADA',
            'deposito_id' => $depositoId,
            'producto_id' => $producto->id,
            'deposito_origen_id' => null,
            'deposito_destino_id' => $depositoId,
            'documento_tipo' => 'NOTA_CREDITO',
            'documento_id' => $documentoId,
            'motivo' => "Reingreso por Devolución / Nota de Crédito sobre {$documentoReferencia}",
            'fecha' => now(),
            'usuario_id' => $usuarioId,
        ]);

        DetalleMovimientoInventario::create([
            'movimiento_inventario_id' => $movimiento->id,
            'producto_id' => $producto->id,
            'unidad_medida_id' => $producto->unidad_medida_id,
            'cantidad' => $cantidadBase,
            'cantidad_base' => $cantidadBase,
            'costo_unitario' => $costoUnitario,
            'subtotal_costo' => round($costoUnitario * $cantidadBase, 4),
        ]);
    }

    /**
     * Recalcular Costo Promedio Ponderado (CPP) multi-divisa en una nueva entrada de compra.
     */
    public function recalcularCostoPromedio(
        Producto $producto,
        float $cantidadNueva,
        float $costoNuevoRef
    ): float {
        $stockActual = (float) $producto->existencias()->sum('cantidad_disponible');
        $costoActualRef = (float) $producto->costo_promedio;

        if ($stockActual <= 0) {
            $nuevoCostoPromedio = $costoNuevoRef;
        } else {
            $valorAnterior = $stockActual * $costoActualRef;
            $valorEntrada = $cantidadNueva * $costoNuevoRef;
            $nuevoCostoPromedio = round(($valorAnterior + $valorEntrada) / ($stockActual + $cantidadNueva), 4);
        }

        $producto->costo_promedio = $nuevoCostoPromedio;
        $producto->ultimo_costo = round($costoNuevoRef, 4);
        $producto->save();

        return $nuevoCostoPromedio;
    }

    /**
     * Descontar componentes de un combo o receta médica / gastronómica.
     */
    protected function descontarComponentesCombo(
        Producto $productoCombo,
        int $depositoId,
        float $cantidadCombo,
        int $usuarioId,
        string $documentoReferencia,
        ?int $documentoId
    ): array {
        $resultados = [];
        $items = $productoCombo->componentesCombo()->exists()
            ? $productoCombo->componentesCombo()->get()
            : $productoCombo->combos()->get();

        if ($items->isEmpty()) {
            throw new Exception("El combo '{$productoCombo->nombre}' no tiene componentes configurados.");
        }

        // Ordenamiento canónico por ID de componente para evitar interbloqueos (Deadlocks) en MySQL y PostgreSQL
        $items = $items->sortBy('producto_componente_id');

        foreach ($items as $combo) {
            $componenteId = $combo->producto_componente_id;
            $cantRequeridaFactor = (float) ($combo->cantidad ?? $combo->cantidad_requerida ?? 1.0);
            $componente = Producto::lockForUpdate()->findOrFail($componenteId);
            $cantRequerida = round($cantidadCombo * $cantRequeridaFactor, 4);

            $stockComp = InventarioDeposito::where('producto_id', $componente->id)
                ->where('deposito_id', $depositoId)
                ->lockForUpdate()
                ->first();

            if (!$stockComp || $stockComp->cantidad_disponible < $cantRequerida) {
                $disp = $stockComp ? $stockComp->cantidad_disponible : 0.00;
                throw new Exception("Stock insuficiente en el ingrediente/componente '{$componente->nombre}' del combo '{$productoCombo->nombre}'. Solicitado: {$cantRequerida}, Disponible: {$disp}");
            }

            $stockComp->cantidad_disponible = round($stockComp->cantidad_disponible - $cantRequerida, 4);
            $stockComp->save();

            // Registrar movimiento individual en Kárdex para el componente
            $correlativoMov = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');

            $mov = MovimientoInventario::create([
                'correlativo' => $correlativoMov['numero_documento'],
                'tipo_movimiento' => 'SALIDA',
                'deposito_id' => $depositoId,
                'producto_id' => $componente->id,
                'deposito_origen_id' => $depositoId,
                'deposito_destino_id' => null,
                'documento_tipo' => 'VENTA',
                'documento_id' => $documentoId,
                'motivo' => "Despacho de componente '{$componente->nombre}' por venta de combo {$productoCombo->nombre} según {$documentoReferencia}",
                'fecha' => now(),
                'usuario_id' => $usuarioId,
            ]);

            DetalleMovimientoInventario::create([
                'movimiento_inventario_id' => $mov->id,
                'producto_id' => $componente->id,
                'unidad_medida_id' => $componente->unidad_medida_id,
                'cantidad' => $cantRequerida,
                'cantidad_base' => $cantRequerida,
                'costo_unitario' => (float) $componente->costo_promedio,
                'subtotal_costo' => round((float) $componente->costo_promedio * $cantRequerida, 4),
            ]);

            $resultados[] = [
                'componente_id' => $componente->id,
                'cantidad_descontada' => $cantRequerida,
            ];
        }

        return [
            'producto_combo_id' => $productoCombo->id,
            'es_combo' => true,
            'componentes' => $resultados,
        ];
    }

    /**
     * Procesar salida respetando el principio FEFO (First Expired, First Out).
     */
    public function procesarSalidaLoteFEFO(int $productoId, int $depositoId, float $cantidadRequerida, ?string $numeroLote = null): void
    {
        $query = ProductoLote::where('producto_id', $productoId)
            ->where('deposito_id', $depositoId)
            ->where('cantidad_disponible', '>', 0)
            ->where('estado', 'ACTIVO');

        if ($numeroLote) {
            $query->where('numero_lote', $numeroLote);
        } else {
            // Ordenar por fecha de vencimiento más próxima (FEFO)
            $query->orderBy('fecha_vencimiento', 'asc');
        }

        $lotes = $query->lockForUpdate()->get();
        $restante = $cantidadRequerida;

        foreach ($lotes as $lote) {
            if ($restante <= 0) break;

            $descontar = min($lote->cantidad_disponible, $restante);
            $lote->cantidad_disponible = round($lote->cantidad_disponible - $descontar, 4);
            if ($lote->cantidad_disponible <= 0) {
                $lote->estado = 'AGOTADO';
            }
            $lote->save();

            $restante = round($restante - $descontar, 4);
        }
    }

    /**
     * Marcar un serial/IMEI como facturado y registrar fecha de salida.
     */
    public function marcarSerialFacturado(int $productoId, string $serialImei, ?int $facturaId = null): void
    {
        $serial = ProductoSerial::where('producto_id', $productoId)
            ->where('serial_imei', $serialImei)
            ->where('estado', 'DISPONIBLE')
            ->lockForUpdate()
            ->first();

        if ($serial) {
            $serial->estado = 'FACTURADO';
            $serial->factura_id = $facturaId;
            $serial->fecha_salida = now();
            $serial->save();
        }
    }

    /**
     * Registrar ajuste por toma física (sobrante o faltante) en inventario y Kárdex.
     */
    public function registrarAjusteInventario(
        int $productoId,
        int $depositoId,
        float $cantidadDiferencia,
        int $usuarioId,
        string $motivo,
        ?int $tomaInventarioId = null
    ): array {
        ServicioPeriodoFiscal::validarFechaAbierta(now());

        $producto = Producto::lockForUpdate()->findOrFail($productoId);
        $stockActual = InventarioDeposito::obtenerOCrear($producto->id, $depositoId);

        $tipoMovimiento = $cantidadDiferencia > 0 ? 'ENTRADA' : 'SALIDA';
        $cantidadAbs = abs($cantidadDiferencia);

        if ($tipoMovimiento === 'ENTRADA') {
            $stockActual->cantidad_disponible = round($stockActual->cantidad_disponible + $cantidadAbs, 4);
        } else {
            $stockActual->cantidad_disponible = max(0, round($stockActual->cantidad_disponible - $cantidadAbs, 4));
        }
        $stockActual->save();

        $correlativoMov = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');
        $movimiento = MovimientoInventario::create([
            'correlativo' => $correlativoMov['numero_documento'],
            'tipo_movimiento' => $tipoMovimiento,
            'deposito_id' => $depositoId,
            'producto_id' => $producto->id,
            'deposito_origen_id' => $tipoMovimiento === 'SALIDA' ? $depositoId : null,
            'deposito_destino_id' => $tipoMovimiento === 'ENTRADA' ? $depositoId : null,
            'documento_tipo' => 'AJUSTE',
            'documento_id' => $tomaInventarioId,
            'motivo' => $motivo,
            'fecha' => now(),
            'usuario_id' => $usuarioId,
        ]);

        $costoUnitario = (float) $producto->costo_promedio;
        $subtotalCosto = round($costoUnitario * $cantidadAbs, 4);

        DetalleMovimientoInventario::create([
            'movimiento_inventario_id' => $movimiento->id,
            'producto_id' => $producto->id,
            'unidad_medida_id' => $producto->unidad_medida_id,
            'cantidad' => $cantidadAbs,
            'cantidad_base' => $cantidadAbs,
            'costo_unitario' => $costoUnitario,
            'subtotal_costo' => $subtotalCosto,
        ]);

        return [
            'tipo_movimiento' => $tipoMovimiento,
            'cantidad_ajustada' => $cantidadAbs,
            'stock_nuevo' => $stockActual->cantidad_disponible,
            'impacto_financiero' => $subtotalCosto,
        ];
    }
}
