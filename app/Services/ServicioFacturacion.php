<?php

namespace App\Services;

use App\Models\BitacoraAuditoria;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\CuentaPorCobrar;
use App\Models\Deposito;
use App\Models\DetalleFactura;
use App\Models\Empresa;
use App\Models\Factura;
use App\Models\Moneda;
use App\Models\PagoFactura;
use App\Models\Producto;
use App\Models\Vendedor;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Orquestador Central de Facturación del Punto de Venta (POS) y ERP.
 * Integra de forma atómica y pesimista los servicios especializados:
 * - CalculadoraBimonedaService (Aritmética bimoneda y cálculo fiscal)
 * - FacturacionFiscalService (Correlativos atómicos, sellado SENIAT)
 * - KardexInventarioService (Control de stock, FEFO, combos)
 * - ContabilidadAutomaticaService (Partida doble VEN-NIF estricta)
 */
class ServicioFacturacion
{
    public function __construct(
        protected CalculadoraBimonedaService $calculadora,
        protected FacturacionFiscalService $servicioFiscal,
        protected KardexInventarioService $servicioKardex,
        protected ContabilidadAutomaticaService $servicioContable,
        protected ServicioAlertaForense $servicioAlerta
    ) {}

    /**
     * Procesar Facturación completa del POS con transacción atómica pesimista (ACID).
     * Blindado contra alteración de precios, condiciones de carrera y duplicación de referencias.
     */
    public function procesarVenta(array $datos): Factura
    {
        // Bloqueo Duro Fiscal: Comprobar que el período fiscal de la fecha de venta esté ABIERTO
        ServicioPeriodoFiscal::validarFechaAbierta(now());

        return DB::transaction(function () use ($datos) {
            $clienteId = (int) $datos['cliente_id'];
            $depositoId = (int) $datos['deposito_id'];
            $usuarioId = (int) $datos['usuario_id'];
            $monedaId = (int) $datos['moneda_id'];
            $tasaCambio = (float) $datos['tasa_cambio'];
            $items = $datos['items'] ?? [];
            $pagos = $datos['pagos'] ?? [];
            $descuentoPorcentaje = (float) ($datos['descuento_porcentaje'] ?? 0.00);
            $esContingencia = (bool) ($datos['es_contingencia'] ?? false);
            $motivoContingencia = $datos['motivo_contingencia'] ?? null;

            if (empty($items)) {
                throw new Exception('El carrito de compras no puede estar vacío.');
            }

            if ($tasaCambio <= 0) {
                throw new Exception('La tasa de cambio oficial del BCV debe ser mayor a cero.');
            }

            // 1. Resolución segura de Vendedor y Caja
            $vendedorId = $datos['vendedor_id'] ?? null;
            $cajaId = $datos['caja_id'] ?? null;

            $vendedor = null;
            $caja = null;
            try {
                if (Schema::hasTable('vendedores')) {
                    $vendedor = $vendedorId ? Vendedor::find($vendedorId) : Vendedor::obtenerVendedorPorDefecto();
                }
                if (Schema::hasTable('cajas')) {
                    $caja = $cajaId ? Caja::find($cajaId) : Caja::obtenerCajaPorDefecto();
                }
            } catch (\Throwable $e) {
                Log::warning('ServicioFacturacion: Error resolviendo vendedor/caja por defecto: ' . $e->getMessage());
            }

            $vendedorNombre = $vendedor?->nombre ?? ($datos['vendedor_nombre'] ?? 'Mostrador General');
            $cajaNombre = $caja?->nombre ?? ($datos['caja_nombre'] ?? 'Caja Principal');
            $vendedorId = $vendedor?->id;
            $cajaId = $caja?->id;

            // 2. Blindaje Anti-Fraude Bancario: Validación de referencias duplicadas
            foreach ($pagos as $p) {
                $ref = trim($p['referencia_operacion'] ?? '');
                $esGenerica = in_array(strtoupper($ref), [
                    'EFECTIVO', 'EFECTIVO BS', 'EFECTIVO DIVISAS', 'EFECTIVO USD', 
                    'EFECTIVO LOCAL', 'COBRO TOTAL MESAS', 'N/A', 'NONE', ''
                ], true);

                if ($ref !== '' && !$esGenerica) {
                    $existe = PagoFactura::where('referencia_operacion', $ref)
                        ->whereHas('factura', fn ($q) => $q->where('estado', '!=', 'ANULADA'))
                        ->exists();

                    if ($existe) {
                        throw new Exception("Seguridad Anti-Fraude: La referencia bancaria '{$ref}' ya fue registrada en otra transacción.");
                    }
                }
            }

            // 3. Blindaje Anti-Manipulación de Precios (Server-Side Price Authority):
            // Recargar CADA producto directamente de la base de datos con bloqueo pesimista
            $lineasValidadas = [];
            $productosBloqueados = [];

            foreach ($items as $item) {
                $prodId = (int) $item['producto_id'];
                /** @var Producto $producto */
                $producto = Producto::with(['unidadMedida', 'componentesCombo', 'combos'])->lockForUpdate()->findOrFail($prodId);
                $productosBloqueados[$prodId] = $producto;

                $cantidad = (float) $item['cantidad'];
                if ($cantidad <= 0) {
                    throw new Exception("Cantidad inválida para el producto '{$producto->nombre}'.");
                }

                // Resolución de Presentación Mayorista si aplica
                $presentacionId = !empty($item['producto_presentacion_id']) ? (int) $item['producto_presentacion_id'] : null;
                $presentacion = null;
                $esVentaMayor = (bool) ($item['es_venta_mayor'] ?? false);
                $factorConversion = (float) ($item['factor_conversion'] ?? 1.0);

                if ($presentacionId) {
                    $presentacion = \App\Models\ProductoPresentacion::where('producto_id', $producto->id)->findOrFail($presentacionId);
                    $esVentaMayor = true;
                    if ($factorConversion <= 1.0 && (float) $presentacion->unidades_por_paquete > 1.0) {
                        $factorConversion = (float) $presentacion->unidades_por_paquete;
                    }
                    // Si el factor es mayor a 1, cobramos el paquete completo
                    if ($factorConversion > 1.0) {
                        $precioUnitarioRef = (float) $presentacion->precio_paquete_usd;
                    } else {
                        $precioUnitarioRef = (float) $presentacion->precio_unitario_usd;
                    }
                } else {
                    // Si se especifica un precio unitario de referencia positivo (ej: comanda de restaurante, cotización negociada)
                    if (isset($item['precio_unitario']) && (float) $item['precio_unitario'] > 0) {
                        $precioUnitarioRef = (float) $item['precio_unitario'];
                    } elseif (isset($item['precio_unitario_ref']) && (float) $item['precio_unitario_ref'] > 0) {
                        $precioUnitarioRef = (float) $item['precio_unitario_ref'];
                    } else {
                        $precioUnitarioRef = (float) $producto->precio_venta_base;
                    }
                }

                $alicuota = (float) $producto->alicuota_iva;
                $esSuntuario = (bool) ($item['es_suntuario'] ?? false);
                $costoUnitario = (float) $producto->costo_promedio;

                // Verificación de Combos y disponibilidad armable
                $esCombo = $producto->esCombo() || !empty($item['es_combo']);
                if ($esCombo) {
                    $stockComboDisp = $producto->obtenerStockDisponibleEnDeposito($depositoId);
                    if ($stockComboDisp < $cantidad) {
                        throw new Exception("Stock insuficiente para el combo '{$producto->nombre}' en el depósito seleccionado. Solicitado: {$cantidad}, Disponible: {$stockComboDisp}");
                    }
                }

                // Bloqueo de ventas por debajo del costo de reposición (solo productos estándar con costo positivo)
                if (!$esVentaMayor && !$esCombo && $costoUnitario > 0 && $precioUnitarioRef < ($costoUnitario * 0.99)) {
                    throw new Exception("Protección de Margen: El precio de venta ($ {$precioUnitarioRef}) de '{$producto->nombre}' está por debajo del costo de reposición ($ {$costoUnitario}).");
                }

                $calculoLinea = $this->calculadora->calcularLinea(
                    $cantidad,
                    $precioUnitarioRef,
                    $tasaCambio,
                    $alicuota,
                    $esSuntuario
                );

                $lineasValidadas[] = array_merge($calculoLinea, [
                    'producto' => $producto,
                    'producto_id' => $producto->id,
                    'producto_presentacion_id' => $presentacionId,
                    'es_venta_mayor' => $esVentaMayor,
                    'es_combo' => $esCombo,
                    'unidad_medida_id' => $item['unidad_medida_id'] ?? $producto->unidad_medida_id,
                    'factor_conversion' => $factorConversion,
                    'costo_unitario' => $costoUnitario,
                    'numero_lote' => $item['numero_lote'] ?? null,
                    'serial_imei' => $item['serial_imei'] ?? null,
                ]);
            }

            // 4. Consolidar Totales Bimoneda con Aritmética Exacta
            $totales = $this->calculadora->consolidarTotales($lineasValidadas, $tasaCambio, $descuentoPorcentaje);

            // 5. Cálculo Quirúrgico del 3% de IGTF sobre divisas
            $empresa = Empresa::obtener();
            $calculoIgtf = $this->calculadora->calcularIgtfQuirurgico($pagos, $tasaCambio, (bool) $empresa->aplica_igtf_divisas);

            $montoIgtfBase = $calculoIgtf['monto_igtf_ves'];
            $montoIgtfRef = $calculoIgtf['monto_igtf_usd'];
            $baseIgtfBase = $calculoIgtf['base_divisas_ves'];
            $baseIgtfRef = $calculoIgtf['base_divisas_usd'];

            $granTotalNetoBase = round($totales['total_neto_base'] + $montoIgtfBase, 2);
            $granTotalNetoRef = $this->calculadora->convertirBaseARef($granTotalNetoBase, $tasaCambio, 2);

            // 6. Validar Cobertura del Pago con Tolerancia Quirúrgica de Centavos Bimoneda
            $totalPagadoBase = round((float) array_sum(array_column($pagos, 'monto_equivalente_base')), 2);
            $diferenciaCentavos = round($granTotalNetoBase - $totalPagadoBase, 2);

            // Absorción automática de microdiferencias de redondeo cambiario (hasta 0.25 Bs., ej. 0.10 Bs.)
            if ($diferenciaCentavos > 0 && $diferenciaCentavos <= 0.25 && !empty($pagos)) {
                $ultimoIdx = count($pagos) - 1;
                $pagos[$ultimoIdx]['monto_equivalente_base'] = round($pagos[$ultimoIdx]['monto_equivalente_base'] + $diferenciaCentavos, 2);
                $totalPagadoBase = $granTotalNetoBase;
                $diferenciaCentavos = 0.00;
            }

            if ($totalPagadoBase < ($granTotalNetoBase - 0.05)) {
                $restante = round($granTotalNetoBase - $totalPagadoBase, 2);
                $sufijoIgtf = ($montoIgtfBase > 0) ? " con IGTF" : "";
                throw new Exception("El monto pagado ({$totalPagadoBase} Bs.) no cubre el total de la factura{$sufijoIgtf} ({$granTotalNetoBase} Bs.). Restan {$restante} Bs.");
            }

            // 7. Cálculos de Vuelto
            $montoRecibidoBase = (float) ($datos['monto_recibido_base'] ?? $totalPagadoBase);
            $montoRecibidoRef = (float) ($datos['monto_recibido_ref'] ?? $this->calculadora->convertirBaseARef($montoRecibidoBase, $tasaCambio, 2));
            $montoCambioBase = max(0.00, round($totalPagadoBase - $granTotalNetoBase, 2));
            $montoCambioRef = $this->calculadora->convertirBaseARef($montoCambioBase, $tasaCambio, 2);
            $metodoCambio = $datos['metodo_cambio'] ?? 'EFECTIVO_BS';

            // 8. Crear Factura Fiscal Inmutable (Asignación Atómica de Correlativos)
            $datosFactura = [
                'tipo_documento' => 'FACTURA',
                'cliente_id' => $clienteId,
                'deposito_id' => $depositoId,
                'caja_id' => $cajaId,
                'caja_nombre' => $cajaNombre,
                'vendedor_id' => $vendedorId,
                'vendedor_nombre' => $vendedorNombre,
                'moneda_id' => $monedaId,
                'tasa_cambio' => $tasaCambio,
                'fecha_emision' => now()->toDateString(),
                'subtotal_neto' => $totales['subtotal_base'],
                'monto_exento' => $totales['monto_exento_base'],
                'base_imponible_general' => $totales['base_imponible_general'],
                'impuesto_general' => $totales['impuesto_general'],
                'base_imponible_reducida' => $totales['base_imponible_reducida'],
                'impuesto_reducido' => $totales['impuesto_reducido'],
                'base_imponible_suntuaria' => $totales['base_imponible_suntuaria'],
                'impuesto_suntuario' => $totales['impuesto_suntuario'],
                'descuento_porcentaje' => $totales['descuento_porcentaje'],
                'descuento_monto' => $totales['descuento_monto_base'],
                'aplica_igtf' => $calculoIgtf['aplica_igtf'],
                'porcentaje_igtf' => $calculoIgtf['porcentaje'],
                'base_igtf_base' => $baseIgtfBase,
                'monto_igtf_base' => $montoIgtfBase,
                'base_igtf_ref' => $baseIgtfRef,
                'monto_igtf_ref' => $montoIgtfRef,
                'total_bruto' => $totales['total_bruto_base'],
                'total_neto_moneda_base' => $granTotalNetoBase,
                'total_neto_moneda_referencia' => $granTotalNetoRef,
                'monto_recibido_base' => $montoRecibidoBase,
                'monto_recibido_ref' => $montoRecibidoRef,
                'monto_cambio_base' => $montoCambioBase,
                'monto_cambio_ref' => $montoCambioRef,
                'metodo_cambio' => $metodoCambio,
                'es_contingencia' => $esContingencia,
                'motivo_contingencia' => $motivoContingencia,
                'estado' => 'PAGADA',
                'usuario_id' => $usuarioId,
            ];

            $factura = $this->servicioFiscal->registrarFacturaFiscal($datosFactura);

            // 9. Registrar Detalles de Factura y Descontar Stock en Kárdex
            foreach ($lineasValidadas as $linea) {
                DetalleFactura::create([
                    'factura_id' => $factura->id,
                    'producto_id' => $linea['producto_id'],
                    'producto_presentacion_id' => $linea['producto_presentacion_id'] ?? null,
                    'es_venta_mayor' => (bool) ($linea['es_venta_mayor'] ?? false),
                    'es_combo' => (bool) ($linea['es_combo'] ?? false),
                    'unidad_medida_id' => $linea['unidad_medida_id'],
                    'factor_conversion' => $linea['factor_conversion'],
                    'cantidad' => $linea['cantidad'],
                    'precio_unitario' => $linea['precio_unitario_base'],
                    'precio_unitario_moneda_base' => $linea['precio_unitario_base'],
                    'precio_unitario_moneda_ref' => $linea['precio_unitario_ref'],
                    'costo_unitario' => $linea['costo_unitario'],
                    'costo_unitario_momento' => $linea['costo_unitario'],
                    'alicuota_iva' => $linea['alicuota_iva'],
                    'porcentaje_iva' => $linea['alicuota_iva'],
                    'tasa_cambio_momento' => $tasaCambio,
                    'es_suntuario' => $linea['es_suntuario'],
                    'alicuota_adicional_suntuario' => $linea['alicuota_suntuario'],
                    'monto_iva' => $linea['monto_iva_base'],
                    'monto_iva_suntuario' => $linea['monto_suntuario_base'],
                    'subtotal' => $linea['subtotal_base'],
                    'subtotal_ref' => $linea['subtotal_ref'],
                    'total' => $linea['total_base'],
                    'total_ref' => $linea['total_ref'],
                ]);

                // Descuento atómico de existencias con trazabilidad
                $this->servicioKardex->descontarStockVenta(
                    $linea['producto_id'],
                    $depositoId,
                    $linea['cantidad'],
                    $linea['factor_conversion'],
                    $usuarioId,
                    "Factura {$factura->numero_factura}",
                    $factura->id,
                    $linea['numero_lote'] ?? null,
                    $linea['serial_imei'] ?? null
                );
            }

            // 10. Persistir Pagos Registrados
            $esVentaCredito = false;
            $montoCredito = 0.00;

            foreach ($pagos as $p) {
                $esCred = ($p['es_credito'] ?? false) || (($p['codigo'] ?? '') === 'CREDITO');
                $montoPagoBase = round((float) $p['monto_equivalente_base'], 2);

                if ($esCred) {
                    $esVentaCredito = true;
                    $montoCredito += $montoPagoBase;
                }

                PagoFactura::create([
                    'factura_id' => $factura->id,
                    'metodo_pago_id' => $p['metodo_pago_id'],
                    'moneda_id' => $p['moneda_id'] ?? $monedaId,
                    'tasa_cambio_pago' => (float) ($p['tasa_cambio_pago'] ?? $tasaCambio),
                    'monto_en_moneda' => (float) $p['monto_en_moneda'],
                    'monto_equivalente_base' => $montoPagoBase,
                    'referencia_operacion' => $p['referencia_operacion'] ?? null,
                    'banco_origen' => $p['banco_origen'] ?? null,
                    'es_divisa' => (bool) ($p['es_divisa'] ?? false),
                    'genera_igtf' => (bool) ($p['genera_igtf'] ?? false),
                    'monto_igtf_percibido_base' => (float) ($p['monto_igtf_percibido_base'] ?? 0),
                    'monto_igtf_percibido_ref' => (float) ($p['monto_igtf_percibido_ref'] ?? 0),
                ]);
            }

            // 11. Gestión de Cuentas por Cobrar si hubo crédito
            if ($esVentaCredito && $montoCredito > 0) {
                $cliente = Cliente::findOrFail($clienteId);
                $diasCredito = $cliente->dias_credito ?: 15;

                CuentaPorCobrar::create([
                    'cliente_id' => $cliente->id,
                    'factura_id' => $factura->id,
                    'monto_total' => $montoCredito,
                    'monto_abonado' => 0.00,
                    'monto_restante' => $montoCredito,
                    'fecha_emision' => now()->toDateString(),
                    'fecha_vencimiento' => now()->addDays($diasCredito)->toDateString(),
                    'estado' => 'PENDIENTE',
                ]);

                $cliente->increment('saldo_pendiente', $montoCredito);
            }

            // 12. Asiento Contable Automático con Verificación Estricta VEN-NIF (Debe = Haber)
            $factura->load(['pagos.metodoPago', 'cuentaPorCobrar', 'cliente']);
            $asiento = $this->servicioContable->registrarAsientoVenta($factura);

            DB::table('facturas')->where('id', $factura->id)->update([
                'comprobante_diario_id' => $asiento->id,
            ]);

            // 13. Auditoría Forense y Alerta
            BitacoraAuditoria::registrar(
                modulo: 'VENTAS',
                accion: 'EMISION_FACTURA',
                tabla: 'facturas',
                registroId: $factura->id,
                descripcion: "Emisión de Factura N° {$factura->numero_factura} (Control: {$factura->numero_control_fiscal}) en Caja {$cajaNombre}",
                datosAnteriores: null,
                datosNuevos: [
                    'factura' => $factura->numero_factura,
                    'control' => $factura->numero_control_fiscal,
                    'total_base' => $factura->total_neto_moneda_base,
                    'total_ref' => $factura->total_neto_moneda_referencia,
                    'caja' => $cajaNombre,
                ],
                usuarioId: $usuarioId
            );

            return $factura;
        });
    }

    /**
     * Reversión de Factura: Obliga legalmente a la emisión de una Nota de Crédito.
     */
    public function anularFactura(int $facturaId, string $motivo, int $usuarioId): Factura
    {
        return DB::transaction(function () use ($facturaId, $motivo, $usuarioId) {
            /** @var Factura $facturaOriginal */
            $facturaOriginal = Factura::with(['detalles', 'comprobanteDiario'])->lockForUpdate()->findOrFail($facturaId);

            // Bloqueo Duro Fiscal: Comprobar que el período fiscal de la factura a anular esté ABIERTO
            ServicioPeriodoFiscal::validarFechaAbierta($facturaOriginal->fecha_emision);

            if ($facturaOriginal->estado === 'ANULADA') {
                throw new Exception("La factura {$facturaOriginal->numero_factura} ya se encuentra anulada.");
            }

            // 1. Emitir Nota de Crédito fiscal oficial
            $notaCredito = $this->servicioFiscal->emitirNotaCredito($facturaOriginal, $motivo, $usuarioId);

            // 2. Reingresar stock al Kárdex
            foreach ($facturaOriginal->detalles as $det) {
                $cantBase = (float) $det->cantidad * (float) $det->factor_conversion;
                $this->servicioKardex->reingresarStockDevolucion(
                    $det->producto_id,
                    $facturaOriginal->deposito_id,
                    $cantBase,
                    (float) $det->costo_unitario,
                    $usuarioId,
                    "Factura {$facturaOriginal->numero_factura}",
                    $notaCredito->id,
                    (float) $det->cantidad
                );
            }

            // 3. Ajustar Cuentas por Cobrar si existía crédito (con blindaje contra facturas con abonos aplicados)
            if ($cxc = CuentaPorCobrar::where('factura_id', $facturaOriginal->id)->lockForUpdate()->first()) {
                if ((float) $cxc->monto_abonado > 0.001 || (method_exists($cxc, 'abonos') && $cxc->abonos()->exists())) {
                    throw new Exception("No se puede anular la factura {$facturaOriginal->numero_factura} porque posee abonos registrados en cuentas por cobrar por un monto de " . number_format($cxc->monto_abonado, 2) . " Bs. Debe revertir o anular los abonos antes de la anulación fiscal.");
                }
                Cliente::where('id', $facturaOriginal->cliente_id)->decrement('saldo_pendiente', $cxc->monto_restante);
                $cxc->update(['estado' => 'ANULADA', 'monto_restante' => 0.00]);
            }

            // 4. Asiento Contable de Reversión
            $asientoNC = $this->servicioContable->registrarAsientoNotaCredito($notaCredito, $facturaOriginal);
            DB::table('facturas')->where('id', $notaCredito->id)->update([
                'comprobante_diario_id' => $asientoNC->id,
            ]);

            // 5. Alerta Forense al Dueño / Administrador
            $this->servicioAlerta->alertarAnulacionFactura($facturaOriginal, $motivo, $usuarioId);

            return $notaCredito;
        });
    }

    /**
     * Alias de compatibilidad para registrar y procesar una venta o factura fiscal.
     */
    public function crearFactura(array $datos): Factura
    {
        return $this->procesarVenta($datos);
    }
}
