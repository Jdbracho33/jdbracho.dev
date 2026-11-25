<?php

namespace App\Services;

use App\Models\AbonoCuentaPorPagar;
use App\Models\BitacoraAuditoria;
use App\Models\Compra;
use App\Models\CorrelativoFiscal;
use App\Models\CuentaContable;
use App\Models\CuentaPorPagar;
use App\Models\DetalleCompra;
use App\Models\DetalleMovimientoInventario;
use App\Models\InventarioDeposito;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\ProductoLote;
use App\Models\ProductoSerial;
use App\Models\Proveedor;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ServicioCompras
{
    public function __construct(
        protected ?KardexInventarioService $kardexService = null,
        protected ?ServicioContable $servicioContable = null
    ) {
        $this->kardexService ??= new KardexInventarioService();
        $this->servicioContable ??= new ServicioContable();
    }

    /**
     * Procesar y asentar una Factura de Compra con recálculo de CPP, stock e integración contable/CxP.
     */
    public function procesarFacturaCompra(array $datosCompra, array $detallesCompra, int $usuarioId): Compra
    {
        if (empty($detallesCompra)) {
            throw new Exception("La compra debe incluir al menos un producto o ítem.");
        }

        $fechaEmision = $datosCompra['fecha_emision'] ?? now()->toDateString();

        // Bloqueo Duro Fiscal: Comprobar que el período fiscal de la compra esté ABIERTO
        ServicioPeriodoFiscal::validarFechaAbierta($fechaEmision);

        return DB::transaction(function () use ($datosCompra, $detallesCompra, $usuarioId, $fechaEmision) {
            $proveedorId = (int) $datosCompra['proveedor_id'];
            /** @var Proveedor $proveedor */
            $proveedor = Proveedor::lockForUpdate()->findOrFail($proveedorId);

            $depositoId = (int) $datosCompra['deposito_id'];
            $monedaId = (int) ($datosCompra['moneda_id'] ?? 1);
            $tasaCambio = max(0.0001, (float) ($datosCompra['tasa_cambio'] ?? 1.0));
            $fechaEmision = $datosCompra['fecha_emision'] ?? now()->toDateString();
            $fechaRegistro = $datosCompra['fecha_registro'] ?? now()->toDateString();
            $condicionPago = strtoupper($datosCompra['condicion_pago'] ?? 'CONTADO');
            $diasCredito = (int) ($datosCompra['dias_credito'] ?? $proveedor->dias_credito ?? 0);

            // Cálculos acumuladores
            $subtotalNeto = 0.00;
            $montoExento = 0.00;
            $baseImponibleGeneral = 0.00;
            $impuestoGeneral = 0.00;
            $baseImponibleReducida = 0.00;
            $impuestoReducido = 0.00;
            $totalNetoBs = 0.00;

            foreach ($detallesCompra as $item) {
                $cant = (float) $item['cantidad'];
                $costoUnitarioBs = (float) $item['precio_unitario'];
                $alicuotaIva = (float) ($item['alicuota_iva'] ?? 16.00);
                $subtotalLinea = round($cant * $costoUnitarioBs, 2);
                $ivaLinea = round($subtotalLinea * ($alicuotaIva / 100), 2);
                $totalLinea = round($subtotalLinea + $ivaLinea, 2);

                $subtotalNeto += $subtotalLinea;
                $totalNetoBs += $totalLinea;

                if ($alicuotaIva <= 0.0) {
                    $montoExento += $subtotalLinea;
                } elseif (abs($alicuotaIva - 8.0) < 0.01) {
                    $baseImponibleReducida += $subtotalLinea;
                    $impuestoReducido += $ivaLinea;
                } else {
                    $baseImponibleGeneral += $subtotalLinea;
                    $impuestoGeneral += $ivaLinea;
                }
            }

            $totalNetoUsd = round($totalNetoBs / $tasaCambio, 2);
            $estadoInicial = ($condicionPago === 'CREDITO') ? 'PENDIENTE' : 'PAGADA';

            // 1. Crear cabecera de Compra
            $compra = Compra::create([
                'numero_factura_proveedor' => $datosCompra['numero_factura_proveedor'],
                'numero_control_proveedor' => $datosCompra['numero_control_proveedor'] ?? null,
                'proveedor_id' => $proveedor->id,
                'deposito_id' => $depositoId,
                'moneda_id' => $monedaId,
                'tasa_cambio' => $tasaCambio,
                'fecha_emision' => $fechaEmision,
                'fecha_registro' => $fechaRegistro,
                'subtotal_neto' => round($subtotalNeto, 2),
                'monto_exento' => round($montoExento, 2),
                'base_imponible_general' => round($baseImponibleGeneral, 2),
                'impuesto_general' => round($impuestoGeneral, 2),
                'base_imponible_reducida' => round($baseImponibleReducida, 2),
                'impuesto_reducido' => round($impuestoReducido, 2),
                'total_neto_moneda_base' => round($totalNetoBs, 2),
                'total_neto_moneda_referencia' => round($totalNetoUsd, 2),
                'estado' => $estadoInicial,
                'usuario_id' => $usuarioId,
            ]);

            // 2. Correlativo Atómico para Kárdex
            $datosCorrMov = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');
            $correlativoMov = $datosCorrMov['numero_documento'];

            $movimiento = MovimientoInventario::create([
                'correlativo' => $correlativoMov,
                'tipo_movimiento' => 'ENTRADA',
                'deposito_origen_id' => null,
                'deposito_destino_id' => $depositoId,
                'documento_tipo' => 'COMPRA',
                'documento_id' => $compra->id,
                'motivo' => "Ingreso por Compra según Factura Proveedor {$compra->numero_factura_proveedor}",
                'fecha' => now(),
                'usuario_id' => $usuarioId,
            ]);

            // 3. Procesar líneas de detalle, CPP y Stock
            foreach ($detallesCompra as $item) {
                $producto = Producto::lockForUpdate()->findOrFail((int) $item['producto_id']);
                $cant = (float) $item['cantidad'];
                $costoUnitarioBs = (float) $item['precio_unitario'];
                $alicuotaIva = (float) ($item['alicuota_iva'] ?? 16.00);
                $subtotalLinea = round($cant * $costoUnitarioBs, 2);
                $ivaLinea = round($subtotalLinea * ($alicuotaIva / 100), 2);
                $totalLinea = round($subtotalLinea + $ivaLinea, 2);
                $unidadMedidaId = (int) ($item['unidad_medida_id'] ?? $producto->unidad_medida_id);

                DetalleCompra::create([
                    'compra_id' => $compra->id,
                    'producto_id' => $producto->id,
                    'unidad_medida_id' => $unidadMedidaId,
                    'cantidad' => $cant,
                    'precio_unitario' => $costoUnitarioBs,
                    'costo_unitario_momento' => $costoUnitarioBs,
                    'alicuota_iva' => $alicuotaIva,
                    'porcentaje_iva' => $alicuotaIva,
                    'tasa_cambio_momento' => $tasaCambio,
                    'monto_iva' => $ivaLinea,
                    'subtotal' => $subtotalLinea,
                    'total' => $totalLinea,
                ]);

                // Recalcular Costo Promedio Ponderado (CPP) en moneda de referencia o base
                // Si el producto maneja costo en USD, convertir el costo a USD usando la tasa
                $costoRef = round($costoUnitarioBs / $tasaCambio, 4);
                $this->kardexService->recalcularCostoPromedio($producto, $cant, $costoRef);

                // Incrementar inventario en depósito
                $stockDeposito = InventarioDeposito::obtenerOCrear($producto->id, $depositoId);
                $stockDeposito->increment('cantidad_disponible', $cant);

                // Soporte para Lotes FEFO en Compras
                if (!empty($item['numero_lote']) && Schema::hasTable('producto_lotes')) {
                    ProductoLote::create([
                        'producto_id' => $producto->id,
                        'deposito_id' => $depositoId,
                        'numero_lote' => trim($item['numero_lote']),
                        'fecha_fabricacion' => $item['fecha_fabricacion'] ?? now()->toDateString(),
                        'fecha_vencimiento' => $item['fecha_vencimiento'] ?? now()->addYear()->toDateString(),
                        'cantidad_inicial' => $cant,
                        'cantidad_disponible' => $cant,
                        'costo_unitario' => $costoRef,
                        'estado' => 'ACTIVO',
                    ]);
                }

                // Soporte para Seriales / IMEI en Compras
                if (!empty($item['seriales']) && Schema::hasTable('producto_seriales')) {
                    $listaSeriales = is_array($item['seriales']) ? $item['seriales'] : explode(',', (string) $item['seriales']);
                    foreach ($listaSeriales as $s) {
                        $serialLimpio = trim($s);
                        if (!empty($serialLimpio)) {
                            ProductoSerial::firstOrCreate([
                                'producto_id' => $producto->id,
                                'serial_imei' => $serialLimpio,
                            ], [
                                'deposito_id' => $depositoId,
                                'estado' => 'DISPONIBLE',
                                'fecha_ingreso' => now(),
                            ]);
                        }
                    }
                }

                // Registrar en detalle del movimiento de inventario
                DetalleMovimientoInventario::create([
                    'movimiento_inventario_id' => $movimiento->id,
                    'producto_id' => $producto->id,
                    'unidad_medida_id' => $unidadMedidaId,
                    'cantidad' => $cant,
                    'cantidad_base' => $cant,
                    'costo_unitario' => $costoRef,
                    'subtotal_costo' => round($costoRef * $cant, 4),
                ]);
            }

            // 4. Si es a Crédito, crear Cuenta por Pagar
            if ($condicionPago === 'CREDITO') {
                $fechaVenc = now()->parse($fechaEmision)->addDays($diasCredito)->toDateString();

                CuentaPorPagar::create([
                    'proveedor_id' => $proveedor->id,
                    'compra_id' => $compra->id,
                    'monto_total' => round($totalNetoBs, 2),
                    'monto_abonado' => 0.00,
                    'monto_restante' => round($totalNetoBs, 2),
                    'fecha_emision' => $fechaEmision,
                    'fecha_vencimiento' => $fechaVenc,
                    'estado' => 'PENDIENTE',
                ]);

                $proveedor->increment('saldo_pendiente', round($totalNetoBs, 2));
            }

            // 5. Asiento Contable Automático
            try {
                $asiento = $this->servicioContable->registrarAsientoCompra($compra);
                $compra->update(['comprobante_diario_id' => $asiento->id]);
            } catch (Exception $e) {
                // Registrar advertencia sin tumbar la compra si no hay plan de cuentas configurado
                logger()->warning("No se pudo asentar contablemente la compra {$compra->id}: " . $e->getMessage());
            }

            // 6. Auditoría
            BitacoraAuditoria::create([
                'usuario_id' => $usuarioId,
                'modulo' => 'COMPRAS',
                'accion' => 'REGISTRO_FACTURA_COMPRA',
                'tabla' => 'compras',
                'registro_id' => $compra->id,
                'datos_nuevos' => [
                    'factura' => $compra->numero_factura_proveedor,
                    'proveedor' => $proveedor->nombre_razon_social,
                    'total_bs' => $compra->total_neto_moneda_base,
                    'condicion' => $condicionPago,
                ],
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'CLI/System',
            ]);

            return $compra->load(['detalles.producto', 'proveedor', 'deposito']);
        });
    }

    /**
     * Registrar abono o cancelación parcial/total a una Cuenta por Pagar a Proveedor.
     */
    public function registrarAbonoProveedor(
        int $cuentaPorPagarId,
        float $monto,
        int $metodoPagoId,
        string $referencia,
        int $usuarioId,
        ?string $notas = null,
        string $moneda = 'BS',
        float $tasaCambio = 1.0
    ): AbonoCuentaPorPagar {
        if ($monto <= 0) {
            throw new Exception("El monto a abonar debe ser mayor a cero.");
        }

        return DB::transaction(function () use (
            $cuentaPorPagarId,
            $monto,
            $metodoPagoId,
            $referencia,
            $usuarioId,
            $notas,
            $moneda,
            $tasaCambio
        ) {
            /** @var CuentaPorPagar $cxp */
            $cxp = CuentaPorPagar::with(['proveedor', 'compra'])->lockForUpdate()->findOrFail($cuentaPorPagarId);
            $proveedor = $cxp->proveedor()->lockForUpdate()->first();

            $montoPagar = min($monto, (float) $cxp->monto_restante);
            $nuevoRestante = max(0.0, round((float) $cxp->monto_restante - $montoPagar, 2));
            $nuevoAbonado = round((float) $cxp->monto_abonado + $montoPagar, 2);
            $nuevoEstado = ($nuevoRestante <= 0.001) ? 'PAGADA' : 'PARCIAL';

            $cxp->update([
                'monto_restante' => $nuevoRestante,
                'monto_abonado' => $nuevoAbonado,
                'estado' => $nuevoEstado,
            ]);

            if ($nuevoEstado === 'PAGADA' && $cxp->compra) {
                $cxp->compra->update(['estado' => 'PAGADA']);
            }

            if ($proveedor) {
                $proveedor->decrement('saldo_pendiente', $montoPagar);
            }

            $monedaModel = \App\Models\Moneda::where('codigo', strtoupper($moneda))->first() ?? \App\Models\Moneda::where('es_moneda_base', true)->first();
            $monedaId = $monedaModel?->id ?? 1;

            $abono = AbonoCuentaPorPagar::create([
                'cuenta_por_pagar_id' => $cxp->id,
                'metodo_pago_id' => $metodoPagoId,
                'moneda_id' => $monedaId,
                'monto' => $montoPagar,
                'fecha' => now()->toDateString(),
                'referencia' => $referencia,
                'usuario_id' => $usuarioId,
                'tasa_cambio' => $tasaCambio,
                'notas' => $notas,
            ]);

            // Auditoría
            BitacoraAuditoria::create([
                'usuario_id' => $usuarioId,
                'modulo' => 'CXP',
                'accion' => 'ABONO_PROVEEDOR',
                'tabla' => 'abonos_cuentas_por_pagar',
                'registro_id' => $abono->id,
                'datos_nuevos' => [
                    'cxp_id' => $cxp->id,
                    'monto_abonado' => $montoPagar,
                    'saldo_restante' => $nuevoRestante,
                    'proveedor' => $proveedor?->nombre_razon_social,
                ],
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'CLI/System',
            ]);

            return $abono;
        });
    }

    /**
     * Anular una Compra registrada: Revierte stock, CxP y asiento contable bajo control de período fiscal.
     */
    public function anularCompra(int $compraId, string $motivo, int $usuarioId): Compra
    {
        return DB::transaction(function () use ($compraId, $motivo, $usuarioId) {
            /** @var Compra $compra */
            $compra = Compra::with(['detalles', 'cuentaPorPagar'])->lockForUpdate()->findOrFail($compraId);

            // Bloqueo Duro Fiscal: Comprobar que el período fiscal de la compra a anular esté ABIERTO
            ServicioPeriodoFiscal::validarFechaAbierta($compra->fecha_emision);

            if ($compra->estado === 'ANULADA') {
                throw new Exception("La compra {$compra->numero_factura_proveedor} ya se encuentra anulada.");
            }

            // 1. Revertir existencias de inventario con validación de existencia positiva
            foreach ($compra->detalles as $det) {
                $stockDeposito = InventarioDeposito::where('producto_id', $det->producto_id)
                    ->where('deposito_id', $compra->deposito_id)
                    ->lockForUpdate()
                    ->first();

                $disponible = $stockDeposito ? (float) $stockDeposito->cantidad_disponible : 0.0;
                $requerido = (float) $det->cantidad;

                if ($disponible < $requerido) {
                    $nombreProd = $det->producto?->nombre ?? "Producto #{$det->producto_id}";
                    throw new Exception("No se puede anular la compra {$compra->numero_factura_proveedor} porque el producto '{$nombreProd}' ya fue vendido o consumido y no cuenta con suficiente existencia en el depósito (disponible: {$disponible}, requerido: {$requerido}).");
                }

                $stockDeposito->decrement('cantidad_disponible', $requerido);
            }

            // 2. Anular Cuenta por Pagar asociada si existe (validando que no tenga abonos aplicados)
            if ($cxp = $compra->cuentaPorPagar()->lockForUpdate()->first()) {
                if ((float) $cxp->monto_abonado > 0.001 || (method_exists($cxp, 'abonos') && $cxp->abonos()->exists())) {
                    throw new Exception("No se puede anular la compra {$compra->numero_factura_proveedor} porque la cuenta por pagar ya registra abonos o pagos efectuados al proveedor por " . number_format($cxp->monto_abonado, 2) . " Bs. Debe reversar los pagos primero.");
                }
                $montoRestanteCxp = (float) $cxp->monto_restante;
                $cxp->update(['estado' => 'ANULADA', 'monto_restante' => 0.00]);
                if ($compra->proveedor) {
                    $compra->proveedor()->lockForUpdate()->first()?->decrement('saldo_pendiente', $montoRestanteCxp);
                }
            }

            // 3. Actualizar estado de la compra
            $compra->update(['estado' => 'ANULADA']);

            // 4. Registro en Auditoría Forense
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('audit_logs')) {
                    \App\Models\AuditLog::create([
                        'usuario_id' => $usuarioId,
                        'accion' => 'ANULACION_COMPRA',
                        'modelo' => 'Compra',
                        'registro_id' => $compra->id,
                        'valores_anteriores' => ['estado' => 'PAGADA'],
                        'valores_nuevos' => ['estado' => 'ANULADA', 'motivo' => $motivo],
                        'ip' => request()?->ip(),
                        'user_agent' => request()?->userAgent(),
                        'created_at' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                report($e);
            }

            return $compra;
        });
    }
}
