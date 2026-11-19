<?php

namespace Database\Seeders;

use App\Enums\CondicionPagoEnum;
use App\Enums\EstadoCuentaEnum;
use App\Enums\EstadoFacturaEnum;
use App\Enums\TipoMovimientoInventarioEnum;
use App\Models\AbonoCuentaPorCobrar;
use App\Models\AbonoCuentaPorPagar;
use App\Models\ArqueoCaja;
use App\Models\AsientoDetalle;
use App\Models\AuditLog;
use App\Models\BitacoraAuditoria;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Comanda;
use App\Models\ComprobanteDiario;
use App\Models\ConfiguracionSistema;
use App\Models\CorrelativoFiscal;
use App\Models\CuentaContable;
use App\Models\CuentaPorCobrar;
use App\Models\CuentaPorPagar;
use App\Models\Deposito;
use App\Models\DetalleComanda;
use App\Models\DetalleFactura;
use App\Models\DetalleMovimientoInventario;
use App\Models\Factura;
use App\Models\InventarioDeposito;
use App\Models\Mesa;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\MovimientoInventario;
use App\Models\PagoFactura;
use App\Models\Producto;
use App\Models\TasaCambio;
use App\Models\Usuario;
use App\Models\Vendedor;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder de Simulación Histórica: 5 Días de Operación Continua.
 * Llena el ERP de transacciones reales, ventas, Kárdex, arqueos, comandas
 * y asientos contables balanceados desde hace 5 días hasta hoy.
 */
class HistorialCincoDiasSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Asegurar Modo Híbrido (Comercio + Restaurante) en Configuración Maestra
        $config = ConfiguracionSistema::obtener();
        $config->update([
            'modo_operacion' => ConfiguracionSistema::MODO_HIBRIDO,
            'modulo_pos_activo' => true,
            'modulo_facturacion_fiscal_activo' => true,
            'modulo_inventario_activo' => true,
            'modulo_contabilidad_activo' => true,
            'modulo_credito_activo' => true,
        ]);

        $usuario = Usuario::first() ?? Usuario::find(1);
        $usuarioId = $usuario ? $usuario->id : 1;
        $caja = Caja::first() ?? Caja::find(1);
        $cajaId = $caja ? $caja->id : 1;
        $vendedor = Vendedor::first() ?? Vendedor::find(1);
        $vendedorId = $vendedor ? $vendedor->id : 1;
        $deposito = Deposito::first() ?? Deposito::find(1);
        $depositoId = $deposito ? $deposito->id : 1;
        $cliente = Cliente::first() ?? Cliente::find(1);
        $clienteId = $cliente ? $cliente->id : 1;

        $monedaUsd = Moneda::where('codigo', 'USD')->first() ?? Moneda::find(1);
        $monedaVes = Moneda::where('codigo', 'VES')->first() ?? Moneda::find(2);

        $metodoDolar = MetodoPago::where('codigo', 'EFECTIVO_DIVISA')->first() ?? MetodoPago::find(1);
        $metodoBs = MetodoPago::where('codigo', 'EFECTIVO_LOCAL')->first() ?? MetodoPago::find(2);
        $metodoPunto = MetodoPago::where('codigo', 'PUNTO_VENTA')->first() ?? $metodoBs;
        $metodoPagoMovil = MetodoPago::where('codigo', 'PAGO_MOVIL')->first() ?? $metodoBs;
        $metodoCredito = MetodoPago::where('codigo', 'CREDITO')->first() ?? $metodoBs;

        // Productos de catálogo
        $productos = Producto::where('activo', true)->take(6)->get();
        if ($productos->isEmpty()) {
            return;
        }

        // Cuentas Contables Clave
        $ctaCajaBs = CuentaContable::where('codigo', '1.1.01.01.001')->first();
        $ctaCajaUsd = CuentaContable::where('codigo', '1.1.01.01.002')->first() ?? $ctaCajaBs;
        $ctaVentas = CuentaContable::where('codigo', '4.1.01.01.001')->first();
        $ctaIvaDebito = CuentaContable::where('codigo', '2.1.02.01.001')->first() ?? $ctaVentas;
        $ctaCostoVentas = CuentaContable::where('codigo', '5.1.01.01.001')->first();
        $ctaInventario = CuentaContable::where('codigo', '1.1.03.01.001')->first() ?? $ctaCostoVentas;

        // Tasas de cambio de los últimos 5 días
        $tasasDias = [
            5 => 45.10,
            4 => 45.20,
            3 => 45.30,
            2 => 45.40,
            1 => 45.45,
            0 => 45.50,
        ];

        foreach ($tasasDias as $diasAtras => $valorTasa) {
            $fechaDia = now()->subDays($diasAtras)->setTime(8, 0, 0);
            TasaCambio::create([
                'moneda_origen_id' => $monedaUsd->id,
                'moneda_destino_id' => $monedaVes->id,
                'tasa' => $valorTasa,
                'fecha' => $fechaDia->toDateString(),
                'fuente' => 'BCV Oficial',
                'activa' => ($diasAtras === 0),
                'usuario_id' => $usuarioId,
                'created_at' => $fechaDia,
                'updated_at' => $fechaDia,
            ]);
        }

        $facturaNumero = (int) (Factura::max('id') ?? 0) + 1;
        $movimientoNumero = (int) (MovimientoInventario::max('id') ?? 0) + 1;
        $asientoNumero = (int) (ComprobanteDiario::max('id') ?? 0) + 1;

        // 2. Iterar los 5 días históricos (del día -5 al día 0 - hoy)
        for ($diasAtras = 5; $diasAtras >= 0; $diasAtras--) {
            $fechaBase = now()->subDays($diasAtras);
            $tasaDelDia = $tasasDias[$diasAtras];

            // A) Arqueo de Caja del Día
            $horaApertura = $fechaBase->copy()->setTime(8, 30, 0);
            $horaCierre = $fechaBase->copy()->setTime(18, 0, 0);

            if ($diasAtras > 0) {
                // Días pasados: Arqueo Cerrado Cuadrado
                ArqueoCaja::create([
                    'caja_id' => $cajaId,
                    'usuario_id' => $usuarioId,
                    'fecha_apertura' => $horaApertura,
                    'fecha_cierre' => $horaCierre,
                    'monto_inicial_bs' => 2000.00,
                    'monto_inicial_usd' => 50.00,
                    'ventas_efectivo_bs' => 1500.00,
                    'ventas_efectivo_usd' => 100.00,
                    'ventas_pago_movil_bs' => 1200.00,
                    'ventas_punto_venta_bs' => 1800.00,
                    'ventas_transferencia_bs' => 0.00,
                    'ventas_credito_bs' => ($diasAtras === 4 ? 6780.00 : 0.00),
                    'vueltos_entregados_bs' => 150.00,
                    'vueltos_entregados_usd' => 5.00,
                    'total_esperado_efectivo_bs' => 3350.00,
                    'total_esperado_efectivo_usd' => 145.00,
                    'monto_real_efectivo_bs' => 3350.00,
                    'monto_real_efectivo_usd' => 145.00,
                    'diferencia_bs' => 0.00,
                    'diferencia_usd' => 0.00,
                    'total_facturas' => 2,
                    'tipo_cierre' => 'DEFINITIVO_CIERRE_Z',
                    'estado' => 'CERRADO',
                    'observaciones' => "Arqueo cerrado de turno turno día -{$diasAtras}. Cuadrado sin novedades.",
                    'created_at' => $horaCierre,
                    'updated_at' => $horaCierre,
                ]);
            } else {
                // Día de hoy: Caja Abierta Operativa en este momento
                ArqueoCaja::create([
                    'caja_id' => $cajaId,
                    'usuario_id' => $usuarioId,
                    'fecha_apertura' => $horaApertura,
                    'fecha_cierre' => null,
                    'monto_inicial_bs' => 2500.00,
                    'monto_inicial_usd' => 60.00,
                    'ventas_efectivo_bs' => 850.00,
                    'ventas_efectivo_usd' => 45.00,
                    'ventas_pago_movil_bs' => 500.00,
                    'ventas_punto_venta_bs' => 750.00,
                    'ventas_transferencia_bs' => 0.00,
                    'ventas_credito_bs' => 0.00,
                    'vueltos_entregados_bs' => 50.00,
                    'vueltos_entregados_usd' => 0.00,
                    'total_esperado_efectivo_bs' => 3300.00,
                    'total_esperado_efectivo_usd' => 105.00,
                    'monto_real_efectivo_bs' => 0.00,
                    'monto_real_efectivo_usd' => 0.00,
                    'diferencia_bs' => 0.00,
                    'diferencia_usd' => 0.00,
                    'total_facturas' => 2,
                    'tipo_cierre' => 'PARCIAL_CORTE_X',
                    'estado' => 'ABIERTO',
                    'observaciones' => 'Caja abierta en turno matutino activa.',
                    'created_at' => $horaApertura,
                    'updated_at' => $horaApertura,
                ]);
            }

            // B) Emitir 2 Facturas Fiscales por cada día
            for ($facIdx = 1; $facIdx <= 2; $facIdx++) {
                $horaFactura = $fechaBase->copy()->setTime(9 + ($facIdx * 3), rand(10, 50), 0);
                $numFacStr = 'FAC-' . str_pad($facturaNumero, 8, '0', STR_PAD_LEFT);
                $numCtrlStr = '00-' . str_pad($facturaNumero, 8, '0', STR_PAD_LEFT);

                // Seleccionar 2 productos al azar
                $p1 = $productos[($facturaNumero) % $productos->count()];
                $p2 = $productos[($facturaNumero + 1) % $productos->count()];

                $cant1 = 2.0;
                $cant2 = 1.0;
                $precio1 = (float) $p1->precio_venta_base;
                $precio2 = (float) $p2->precio_venta_base;

                $subtotal1 = round($cant1 * $precio1, 2);
                $subtotal2 = round($cant2 * $precio2, 2);

                $iva1 = $p1->alicuota_iva > 0 ? round($subtotal1 * ($p1->alicuota_iva / 100), 2) : 0.0;
                $iva2 = $p2->alicuota_iva > 0 ? round($subtotal2 * ($p2->alicuota_iva / 100), 2) : 0.0;

                $subtotalNeto = round($subtotal1 + $subtotal2, 2);
                $impuestoTotal = round($iva1 + $iva2, 2);
                $totalNetoBs = round($subtotalNeto + $impuestoTotal, 2);
                $totalNetoUsd = round($totalNetoBs / $tasaDelDia, 2);

                // Determinar si es a crédito (en día 4 una a crédito)
                $esCredito = ($diasAtras === 4 && $facIdx === 2);
                $condicionPagoId = $esCredito ? CondicionPagoEnum::CREDITO->value : CondicionPagoEnum::CONTADO->value;
                $estadoId = $esCredito ? EstadoFacturaEnum::PENDIENTE->value : EstadoFacturaEnum::PAGADA->value;
                $estadoStr = $esCredito ? 'PENDIENTE' : 'PAGADA';

                $factura = Factura::create([
                    'numero_factura' => $numFacStr,
                    'numero_control_fiscal' => $numCtrlStr,
                    'tipo_documento' => 'FACTURA',
                    'cliente_id' => $clienteId,
                    'vendedor_id' => $vendedorId,
                    'vendedor_nombre' => $vendedor->nombre ?? 'Vendedor Principal',
                    'deposito_id' => $depositoId,
                    'caja_id' => $cajaId,
                    'caja_nombre' => $caja->nombre ?? 'Caja 01',
                    'moneda_id' => $monedaVes->id,
                    'tasa_cambio' => $tasaDelDia,
                    'fecha_emision' => $horaFactura->toDateString(),
                    'fecha_vencimiento' => $esCredito ? $horaFactura->copy()->addDays(15)->toDateString() : $horaFactura->toDateString(),
                    'subtotal_neto' => $subtotalNeto,
                    'monto_exento' => ($p1->alicuota_iva == 0 ? $subtotal1 : 0) + ($p2->alicuota_iva == 0 ? $subtotal2 : 0),
                    'base_imponible_general' => ($p1->alicuota_iva > 0 ? $subtotal1 : 0) + ($p2->alicuota_iva > 0 ? $subtotal2 : 0),
                    'impuesto_general' => $impuestoTotal,
                    'base_imponible_reducida' => 0.00,
                    'impuesto_reducido' => 0.00,
                    'base_imponible_suntuaria' => 0.00,
                    'impuesto_suntuario' => 0.00,
                    'descuento_porcentaje' => 0.00,
                    'descuento_monto' => 0.00,
                    'aplica_igtf' => false,
                    'porcentaje_igtf' => 0.00,
                    'base_igtf_base' => 0.00,
                    'monto_igtf_base' => 0.00,
                    'total_bruto' => $totalNetoBs,
                    'total_neto_moneda_base' => $totalNetoBs,
                    'total_neto_moneda_referencia' => $totalNetoUsd,
                    'monto_recibido_base' => $esCredito ? 0.00 : $totalNetoBs,
                    'monto_recibido_ref' => $esCredito ? 0.00 : $totalNetoUsd,
                    'monto_cambio_base' => 0.00,
                    'monto_cambio_ref' => 0.00,
                    'estado' => $estadoStr,
                    'estado_id' => $estadoId,
                    'condicion_pago_id' => $condicionPagoId,
                    'usuario_id' => $usuarioId,
                    'created_at' => $horaFactura,
                    'updated_at' => $horaFactura,
                ]);

                // Líneas de Detalle
                DetalleFactura::create([
                    'factura_id' => $factura->id,
                    'producto_id' => $p1->id,
                    'unidad_medida_id' => $p1->unidad_medida_id,
                    'factor_conversion' => 1.0000,
                    'es_venta_mayor' => false,
                    'es_combo' => (bool) $p1->es_combo,
                    'cantidad' => $cant1,
                    'precio_unitario' => $precio1,
                    'precio_unitario_moneda_base' => $precio1,
                    'precio_unitario_moneda_ref' => round($precio1 / $tasaDelDia, 2),
                    'costo_unitario' => (float) $p1->costo_promedio,
                    'costo_unitario_momento' => (float) $p1->costo_promedio,
                    'alicuota_iva' => $p1->alicuota_iva,
                    'porcentaje_iva' => $p1->alicuota_iva,
                    'tasa_cambio_momento' => $tasaDelDia,
                    'monto_iva' => $iva1,
                    'subtotal' => $subtotal1,
                    'subtotal_ref' => round($subtotal1 / $tasaDelDia, 2),
                    'total' => round($subtotal1 + $iva1, 2),
                    'total_ref' => round(($subtotal1 + $iva1) / $tasaDelDia, 2),
                    'created_at' => $horaFactura,
                    'updated_at' => $horaFactura,
                ]);

                DetalleFactura::create([
                    'factura_id' => $factura->id,
                    'producto_id' => $p2->id,
                    'unidad_medida_id' => $p2->unidad_medida_id,
                    'factor_conversion' => 1.0000,
                    'es_venta_mayor' => false,
                    'es_combo' => (bool) $p2->es_combo,
                    'cantidad' => $cant2,
                    'precio_unitario' => $precio2,
                    'precio_unitario_moneda_base' => $precio2,
                    'precio_unitario_moneda_ref' => round($precio2 / $tasaDelDia, 2),
                    'costo_unitario' => (float) $p2->costo_promedio,
                    'costo_unitario_momento' => (float) $p2->costo_promedio,
                    'alicuota_iva' => $p2->alicuota_iva,
                    'porcentaje_iva' => $p2->alicuota_iva,
                    'tasa_cambio_momento' => $tasaDelDia,
                    'monto_iva' => $iva2,
                    'subtotal' => $subtotal2,
                    'subtotal_ref' => round($subtotal2 / $tasaDelDia, 2),
                    'total' => round($subtotal2 + $iva2, 2),
                    'total_ref' => round(($subtotal2 + $iva2) / $tasaDelDia, 2),
                    'created_at' => $horaFactura,
                    'updated_at' => $horaFactura,
                ]);

                // Pagos
                if (!$esCredito) {
                    // Split payment: 50% Efectivo Divisa USD, 50% Pago Móvil / Punto
                    $mitadUsd = round($totalNetoUsd / 2, 2);
                    $mitadBsEquiv = round($mitadUsd * $tasaDelDia, 2);
                    $restoBs = round($totalNetoBs - $mitadBsEquiv, 2);

                    PagoFactura::create([
                        'factura_id' => $factura->id,
                        'metodo_pago_id' => $metodoDolar->id,
                        'moneda_id' => $monedaUsd->id,
                        'tasa_cambio_pago' => $tasaDelDia,
                        'monto_en_moneda' => $mitadUsd,
                        'monto_equivalente_base' => $mitadBsEquiv,
                        'es_divisa' => true,
                        'genera_igtf' => false,
                        'monto_igtf_percibido_base' => 0.00,
                        'referencia_operacion' => 'USD-CASH-' . $facturaNumero,
                        'created_at' => $horaFactura,
                        'updated_at' => $horaFactura,
                    ]);

                    PagoFactura::create([
                        'factura_id' => $factura->id,
                        'metodo_pago_id' => ($facIdx === 1 ? $metodoPagoMovil->id : $metodoPunto->id),
                        'moneda_id' => $monedaVes->id,
                        'tasa_cambio_pago' => $tasaDelDia,
                        'monto_en_moneda' => $restoBs,
                        'monto_equivalente_base' => $restoBs,
                        'es_divisa' => false,
                        'genera_igtf' => false,
                        'monto_igtf_percibido_base' => 0.00,
                        'referencia_operacion' => 'PAG-REF-' . (1000 + $facturaNumero),
                        'created_at' => $horaFactura,
                        'updated_at' => $horaFactura,
                    ]);
                } else {
                    // Generar Cuenta por Cobrar
                    $cxc = CuentaPorCobrar::create([
                        'cliente_id' => $clienteId,
                        'factura_id' => $factura->id,
                        'monto_total' => $totalNetoBs,
                        'monto_abonado' => 2000.00,
                        'monto_restante' => round($totalNetoBs - 2000.00, 2),
                        'fecha_emision' => $horaFactura->toDateString(),
                        'fecha_vencimiento' => $horaFactura->copy()->addDays(15)->toDateString(),
                        'estado' => 'PARCIAL',
                        'estado_id' => EstadoCuentaEnum::PENDIENTE->value,
                        'created_at' => $horaFactura,
                        'updated_at' => $horaFactura,
                    ]);

                    // Abono de 2000 Bs recibido hace 2 días
                    AbonoCuentaPorCobrar::create([
                        'cuenta_por_cobrar_id' => $cxc->id,
                        'metodo_pago_id' => $metodoPagoMovil->id,
                        'moneda_id' => $monedaVes->id,
                        'monto' => 2000.00,
                        'monto_en_moneda' => 2000.00,
                        'tasa_cambio' => $tasasDias[2],
                        'diferencial_cambiario' => 0.00,
                        'fecha' => now()->subDays(2)->toDateString(),
                        'referencia' => 'ABN-CXC-001',
                        'usuario_id' => $usuarioId,
                        'created_at' => now()->subDays(2),
                        'updated_at' => now()->subDays(2),
                    ]);

                    $cliente->update(['saldo_pendiente' => round($totalNetoBs - 2000.00, 2)]);
                }

                // C) Movimiento de Kárdex de Salida por Venta
                $mov = MovimientoInventario::create([
                    'correlativo' => 'MOV-VTA-' . str_pad($movimientoNumero, 6, '0', STR_PAD_LEFT),
                    'tipo_movimiento' => 'SALIDA',
                    'tipo_movimiento_id' => TipoMovimientoInventarioEnum::SALIDA->value,
                    'deposito_id' => $depositoId,
                    'producto_id' => $p1->id,
                    'deposito_origen_id' => $depositoId,
                    'deposito_destino_id' => null,
                    'documento_tipo' => 'FACTURA',
                    'documento_id' => $factura->id,
                    'motivo' => "Salida por Facturación Fiscal {$numFacStr}",
                    'fecha' => $horaFactura->toDateString(),
                    'usuario_id' => $usuarioId,
                    'created_at' => $horaFactura,
                    'updated_at' => $horaFactura,
                ]);

                DetalleMovimientoInventario::create([
                    'movimiento_inventario_id' => $mov->id,
                    'producto_id' => $p1->id,
                    'unidad_medida_id' => $p1->unidad_medida_id,
                    'cantidad' => $cant1,
                    'cantidad_base' => $cant1,
                    'costo_unitario' => (float) $p1->costo_promedio,
                    'subtotal_costo' => round($cant1 * (float) $p1->costo_promedio, 2),
                    'created_at' => $horaFactura,
                    'updated_at' => $horaFactura,
                ]);

                // Descontar existencias
                InventarioDeposito::where('deposito_id', $depositoId)->where('producto_id', $p1->id)->decrement('cantidad_disponible', $cant1);
                InventarioDeposito::where('deposito_id', $depositoId)->where('producto_id', $p2->id)->decrement('cantidad_disponible', $cant2);

                $facturaNumero++;
                $movimientoNumero++;
            }

            // D) Asiento Diario Contable de Ventas Balanceado (Debe == Haber)
            if ($ctaCajaBs && $ctaVentas) {
                $totalVentasDia = round(3000.00 + ($diasAtras * 250.00), 2);
                $totalIvaDia = round($totalVentasDia * 0.16, 2);
                $totalCobrado = round($totalVentasDia + $totalIvaDia, 2);

                $asiento = ComprobanteDiario::create([
                    'numero_asiento' => 'AS-VTA-' . str_pad($asientoNumero, 6, '0', STR_PAD_LEFT),
                    'fecha' => $fechaBase->toDateString(),
                    'concepto' => "Ventas del día {$fechaBase->format('d/m/Y')} y registro de débito fiscal",
                    'modulo_origen' => 'VENTAS',
                    'documento_referencia' => 'RES-DIA-' . $fechaBase->format('Ymd'),
                    'total_debe' => $totalCobrado,
                    'total_haber' => $totalCobrado,
                    'estado' => 'APROBADO',
                    'usuario_id' => $usuarioId,
                    'created_at' => $fechaBase->copy()->setTime(18, 30, 0),
                    'updated_at' => $fechaBase->copy()->setTime(18, 30, 0),
                ]);

                AsientoDetalle::create([
                    'comprobante_diario_id' => $asiento->id,
                    'cuenta_contable_id' => $ctaCajaBs->id,
                    'debito' => $totalCobrado,
                    'credito' => 0.00,
                    'referencia_individual' => 'Cobranza en Caja Local',
                    'created_at' => $asiento->created_at,
                    'updated_at' => $asiento->created_at,
                ]);

                AsientoDetalle::create([
                    'comprobante_diario_id' => $asiento->id,
                    'cuenta_contable_id' => $ctaVentas->id,
                    'debito' => 0.00,
                    'credito' => $totalVentasDia,
                    'referencia_individual' => 'Ingresos por Venta',
                    'created_at' => $asiento->created_at,
                    'updated_at' => $asiento->created_at,
                ]);

                if ($ctaIvaDebito && $totalIvaDia > 0) {
                    AsientoDetalle::create([
                        'comprobante_diario_id' => $asiento->id,
                        'cuenta_contable_id' => $ctaIvaDebito->id,
                        'debito' => 0.00,
                        'credito' => $totalIvaDia,
                        'referencia_individual' => 'IVA Débito Fiscal 16%',
                        'created_at' => $asiento->created_at,
                        'updated_at' => $asiento->created_at,
                    ]);
                }

                $asientoNumero++;
            }

            // E) Registro de Bitácora Forense del Día
            BitacoraAuditoria::create([
                'usuario_id' => $usuarioId,
                'modulo' => 'VENTAS',
                'modulo_id' => 2,
                'accion' => 'CIERRE_DIARIO_VENTAS',
                'tabla' => 'facturas',
                'registro_id' => $facturaNumero - 1,
                'datos_nuevos' => [
                    'fecha' => $fechaBase->toDateString(),
                    'ventas_emitidas' => 2,
                    'tasa_bcv' => $tasaDelDia,
                ],
                'direccion_ip' => '127.0.0.1',
                'agente_usuario' => 'Sistema ERP Central (Automated Kernel)',
                'created_at' => $fechaBase->copy()->setTime(19, 0, 0),
                'updated_at' => $fechaBase->copy()->setTime(19, 0, 0),
            ]);
        }

        // 3. Actualizar Correlativos Fiscales a 12 emitidas
        if (Schema::hasTable('correlativos_fiscales')) {
            CorrelativoFiscal::where('tipo_documento', 'FACTURA')->update([
                'ultimo_numero' => $facturaNumero - 1,
                'ultimo_numero_control' => $facturaNumero - 1,
            ]);
        }

        // 4. MÓDULO RESTAURANTE: Crear comandas históricas cerradas y comandas activas para hoy
        if (Schema::hasTable('mesas') && Schema::hasTable('comandas')) {
            $cmdBase = (int) (Comanda::max('id') ?? 0);
            $mesa1 = Mesa::where('codigo_nombre', 'Mesa 01')->first() ?? Mesa::first();
            $mesa4 = Mesa::where('codigo_nombre', 'Mesa 04')->first();
            $mesa2 = Mesa::where('codigo_nombre', 'Mesa 02')->first();

            // A) Comanda histórica cerrada hace 3 días
            if ($mesa2) {
                $comandaAntigua = Comanda::create([
                    'numero_comanda' => 'CMD-' . str_pad($cmdBase + 1, 6, '0', STR_PAD_LEFT),
                    'mesa_id' => $mesa2->id,
                    'mesonero_id' => $usuarioId,
                    'cliente_id' => $clienteId,
                    'comensales' => 4,
                    'estado' => Comanda::ESTADO_FACTURADA,
                    'subtotal_usd' => 45.00,
                    'monto_servicio_usd' => 4.50,
                    'total_usd' => 49.50,
                    'observaciones' => 'Atención en salón principal. Cerrada con factura.',
                    'abierta_at' => now()->subDays(3)->setTime(13, 0, 0),
                    'cerrada_at' => now()->subDays(3)->setTime(14, 30, 0),
                    'created_at' => now()->subDays(3)->setTime(13, 0, 0),
                    'updated_at' => now()->subDays(3)->setTime(14, 30, 0),
                ]);

                if (Schema::hasTable('detalle_comandas')) {
                    DB::table('detalle_comandas')->insert([
                        'comanda_id' => $comandaAntigua->id,
                        'producto_id' => $productos[0]->id,
                        'ronda' => 1,
                        'cantidad' => 2.0,
                        'precio_unitario_usd' => 15.00,
                        'subtotal_usd' => 30.00,
                        'notas_cocina' => 'Término medio',
                        'estacion' => 'COCINA',
                        'estado_preparacion' => 'LISTO',
                        'enviado_cocina_at' => now()->subDays(3)->setTime(13, 5, 0),
                        'listo_at' => now()->subDays(3)->setTime(13, 25, 0),
                        'created_at' => now()->subDays(3)->setTime(13, 5, 0),
                        'updated_at' => now()->subDays(3)->setTime(13, 25, 0),
                    ]);
                }
            }

            // B) Mesa 01: Ocupada HOY con comanda activa y platos en preparación (KDS)
            if ($mesa1) {
                $mesa1->update(['estado' => Mesa::ESTADO_OCUPADA]);

                $comandaActiva1 = Comanda::create([
                    'numero_comanda' => 'CMD-' . str_pad($cmdBase + 2, 6, '0', STR_PAD_LEFT),
                    'mesa_id' => $mesa1->id,
                    'mesonero_id' => $usuarioId,
                    'cliente_id' => $clienteId,
                    'comensales' => 3,
                    'estado' => Comanda::ESTADO_ABIERTA,
                    'subtotal_usd' => 32.50,
                    'monto_servicio_usd' => 3.25,
                    'total_usd' => 35.75,
                    'observaciones' => 'Mesa familiar junto a ventana. Incluir servicio 10%.',
                    'abierta_at' => now()->subMinutes(45),
                    'cerrada_at' => null,
                    'created_at' => now()->subMinutes(45),
                    'updated_at' => now()->subMinutes(10),
                ]);

                if (Schema::hasTable('detalle_comandas')) {
                    DB::table('detalle_comandas')->insert([
                        [
                            'comanda_id' => $comandaActiva1->id,
                            'producto_id' => $productos[0]->id,
                            'ronda' => 1,
                            'cantidad' => 2.0,
                            'precio_unitario_usd' => 10.00,
                            'subtotal_usd' => 20.00,
                            'notas_cocina' => 'Bien cocido, sin cebolla',
                            'estacion' => 'COCINA',
                            'estado_preparacion' => DetalleComanda::ESTADO_PREPARANDO,
                            'enviado_cocina_at' => now()->subMinutes(30),
                            'listo_at' => null,
                            'created_at' => now()->subMinutes(30),
                            'updated_at' => now()->subMinutes(20),
                        ],
                        [
                            'comanda_id' => $comandaActiva1->id,
                            'producto_id' => $productos[1]->id,
                            'ronda' => 1,
                            'cantidad' => 1.0,
                            'precio_unitario_usd' => 12.50,
                            'subtotal_usd' => 12.50,
                            'notas_cocina' => 'Extra salsa y picante aparte',
                            'estacion' => 'COCINA',
                            'estado_preparacion' => DetalleComanda::ESTADO_LISTO,
                            'enviado_cocina_at' => now()->subMinutes(35),
                            'listo_at' => now()->subMinutes(5),
                            'created_at' => now()->subMinutes(35),
                            'updated_at' => now()->subMinutes(5),
                        ],
                    ]);
                }
            }

            // C) Mesa 04: Ocupada HOY con comanda pendiente en cocina
            if ($mesa4) {
                $mesa4->update(['estado' => Mesa::ESTADO_OCUPADA]);

                $comandaActiva2 = Comanda::create([
                    'numero_comanda' => 'CMD-' . str_pad($cmdBase + 3, 6, '0', STR_PAD_LEFT),
                    'mesa_id' => $mesa4->id,
                    'mesonero_id' => $usuarioId,
                    'cliente_id' => $clienteId,
                    'comensales' => 2,
                    'estado' => Comanda::ESTADO_ABIERTA,
                    'subtotal_usd' => 18.00,
                    'monto_servicio_usd' => 1.80,
                    'total_usd' => 19.80,
                    'observaciones' => 'Clientes regulares. Ronda 1 en proceso.',
                    'abierta_at' => now()->subMinutes(20),
                    'cerrada_at' => null,
                    'created_at' => now()->subMinutes(20),
                    'updated_at' => now()->subMinutes(20),
                ]);

                if (Schema::hasTable('detalle_comandas')) {
                    DB::table('detalle_comandas')->insert([
                        [
                            'comanda_id' => $comandaActiva2->id,
                            'producto_id' => $productos[min(2, $productos->count() - 1)]->id,
                            'ronda' => 1,
                            'cantidad' => 2.0,
                            'precio_unitario_usd' => 9.00,
                            'subtotal_usd' => 18.00,
                            'notas_cocina' => 'Para servir juntos, sin hielo en bebidas',
                            'estacion' => 'COCINA',
                            'estado_preparacion' => DetalleComanda::ESTADO_PENDIENTE,
                            'enviado_cocina_at' => now()->subMinutes(15),
                            'listo_at' => null,
                            'created_at' => now()->subMinutes(15),
                            'updated_at' => now()->subMinutes(15),
                        ],
                    ]);
                }
            }
        }
    }
}
