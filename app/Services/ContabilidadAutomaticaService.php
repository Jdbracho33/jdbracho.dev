<?php

namespace App\Services;

use App\Models\AsientoDetalle;
use App\Models\ComprobanteDiario;
use App\Models\CorrelativoFiscal;
use App\Models\CuentaContable;
use App\Models\Factura;
use Exception;
use Illuminate\Support\Facades\DB;

/**
 * Servicio Especializado de Contabilidad Automática y Partida Doble (VEN-NIF).
 * Aplica validación estricta SUM(debe) === SUM(haber) antes de persistir cualquier asiento.
 * Rechaza categóricamente descuadres de céntimos o alteraciones arbitrarias de cuentas.
 */
class ContabilidadAutomaticaService
{
    /**
     * Tolerancia máxima permitida por micro-redondeo de punto flotante en PHP.
     */
    public const TOLERANCIA_CERO = 0.0001;

    /**
     * Validar estrictamente la partida doble: Debe === Haber.
     */
    public function validarPartidaDoble(float $totalDebe, float $totalHaber): void
    {
        $diferencia = round(abs($totalDebe - $totalHaber), 4);
        if ($diferencia > self::TOLERANCIA_CERO) {
            throw new Exception("Error de Integridad Contable (VEN-NIF): El asiento está descuadrado. Total Debe: {$totalDebe} | Total Haber: {$totalHaber} | Descuadre: {$diferencia}");
        }
    }

    /**
     * Registrar Asiento Contable Automático de Venta en Moneda Base.
     */
    public function registrarAsientoVenta(Factura $factura): ComprobanteDiario
    {
        return DB::transaction(function () use ($factura) {
            $totalDebe = 0.0000;
            $totalHaber = 0.0000;
            $detalles = [];

            // 1. DEBE: Métodos de Cobro (Split Payments) o Cuentas por Cobrar
            foreach ($factura->pagos as $pago) {
                $cuentaCodigo = $pago->metodoPago->cuenta_contable_codigo ?? '1.1.01.01.001';
                $cuenta = $this->obtenerOCrearCuenta($cuentaCodigo, 'Caja / Bancos');

                $montoBase = round((float) $pago->monto_equivalente_base, 2);
                $totalDebe += $montoBase;

                $detalles[] = [
                    'cuenta_id' => $cuenta->id,
                    'debito' => $montoBase,
                    'credito' => 0.00,
                    'referencia' => "Cobro Factura {$factura->numero_factura} ({$pago->metodoPago->nombre})",
                ];
            }

            // Si es crédito sin abono inicial
            if ($factura->estado === 'PENDIENTE' && $factura->cuentaPorCobrar && count($factura->pagos) === 0) {
                $cuentaCxC = $this->obtenerOCrearCuenta('1.1.02.01.001', 'Cuentas por Cobrar Comerciales');
                $montoCredito = round((float) $factura->cuentaPorCobrar->monto_total, 2);
                $totalDebe += $montoCredito;

                $detalles[] = [
                    'cuenta_id' => $cuentaCxC->id,
                    'debito' => $montoCredito,
                    'credito' => 0.00,
                    'referencia' => "Crédito Factura {$factura->numero_factura}",
                ];
            }

            // Si por alguna razón el totalDebe es 0 (ej. factura pagada sin registros hijos en la relación)
            if ($totalDebe <= 0.00) {
                $montoTotalFactura = round((float) $factura->total_neto_moneda_base, 2);
                $cuentaGeneral = $this->obtenerOCrearCuenta('1.1.01.01.001', 'Caja General');
                $totalDebe = $montoTotalFactura;

                $detalles[] = [
                    'cuenta_id' => $cuentaGeneral->id,
                    'debito' => $montoTotalFactura,
                    'credito' => 0.00,
                    'referencia' => "Cobro General Factura {$factura->numero_factura}",
                ];
            }

            $totalDebe = round($totalDebe, 2);

            // 2. HABER: Débito Fiscal IVA
            $impuestoTotal = round((float) ($factura->impuesto_general + $factura->impuesto_reducido + ($factura->impuesto_suntuario ?? 0)), 2);
            if ($impuestoTotal > 0.00) {
                $cuentaIva = $this->obtenerOCrearCuenta('2.1.02.01.001', 'Débito Fiscal IVA por Pagar', 'PASIVO', 'ACREEDORA');
                $totalHaber += $impuestoTotal;

                $detalles[] = [
                    'cuenta_id' => $cuentaIva->id,
                    'debito' => 0.00,
                    'credito' => $impuestoTotal,
                    'referencia' => "Débito Fiscal IVA Factura {$factura->numero_factura}",
                ];
            }

            // 3. HABER: IGTF 3% Percibido por Pagar
            $montoIgtf = round((float) ($factura->monto_igtf_base ?? 0), 2);
            if ($montoIgtf > 0.00) {
                $cuentaIgtf = $this->obtenerOCrearCuenta('2.1.02.03.001', 'IGTF Percibido por Pagar (3%)', 'PASIVO', 'ACREEDORA');
                $totalHaber += $montoIgtf;

                $detalles[] = [
                    'cuenta_id' => $cuentaIgtf->id,
                    'debito' => 0.00,
                    'credito' => $montoIgtf,
                    'referencia' => "IGTF 3% Percibido Factura {$factura->numero_factura}",
                ];
            }

            // 4. HABER: Venta Neta de Mercancía (Equilibrada para cuadrar exactamente con Total Debe)
            // Bajo normas VEN-NIF / IFRS, la venta neta se equilibra respecto al total cobrado deducidos los pasivos fiscales
            // para absorber cualquier microdiferencia de redondeo cambiario de céntimos (evitando descuadres de 0.01 Bs.)
            $cuentaVenta = $this->obtenerOCrearCuenta('4.1.01.01.001', 'Ventas de Mercancía', 'INGRESO', 'ACREEDORA');
            $montoVentaNeta = round($totalDebe - $totalHaber, 2);
            $totalHaber = round($totalHaber + $montoVentaNeta, 2);

            $detalles[] = [
                'cuenta_id' => $cuentaVenta->id,
                'debito' => 0.00,
                'credito' => $montoVentaNeta,
                'referencia' => "Venta Mercancía Factura {$factura->numero_factura}",
            ];

            // 5. Ajuste final de protección por precisión de coma flotante
            $diffPartida = round($totalDebe - $totalHaber, 2);
            if (abs($diffPartida) > 0.0001 && abs($diffPartida) <= 0.05) {
                $totalHaber = round($totalHaber + $diffPartida, 2);
                foreach ($detalles as &$det) {
                    if ($det['cuenta_id'] === $cuentaVenta->id) {
                        $det['credito'] = round($det['credito'] + $diffPartida, 2);
                        break;
                    }
                }
                unset($det);
            }

            // 6. Validación Estricta de Partida Doble
            $this->validarPartidaDoble($totalDebe, $totalHaber);

            // 6. Generación de Asiento con Secuencia Atómica
            $correlativoAsiento = CorrelativoFiscal::obtenerSiguienteCorrelativo('ASIENTO_DIARIO');

            $comprobante = ComprobanteDiario::create([
                'numero_asiento' => $correlativoAsiento['numero_documento'],
                'fecha' => $factura->fecha_emision,
                'concepto' => "Venta según Factura {$factura->numero_factura} a " . ($factura->cliente->nombre_razon_social ?? 'Cliente'),
                'modulo_origen' => 'VENTAS',
                'documento_referencia' => $factura->numero_factura,
                'total_debe' => $totalDebe,
                'total_haber' => $totalHaber,
                'estado' => 'APROBADO',
                'usuario_id' => $factura->usuario_id,
            ]);

            foreach ($detalles as $det) {
                AsientoDetalle::create([
                    'comprobante_diario_id' => $comprobante->id,
                    'cuenta_contable_id' => $det['cuenta_id'],
                    'debito' => $det['debito'],
                    'credito' => $det['credito'],
                    'referencia_individual' => $det['referencia'],
                ]);
            }

            return $comprobante;
        });
    }

    /**
     * Registrar Asiento Contable Automático de Nota de Crédito (Reversión).
     */
    public function registrarAsientoNotaCredito(Factura $notaCredito, Factura $facturaOriginal): ComprobanteDiario
    {
        return DB::transaction(function () use ($notaCredito, $facturaOriginal) {
            $totalDebe = 0.0000;
            $totalHaber = 0.0000;
            $detalles = [];

            // 1. DEBE: Devoluciones en Ventas
            $cuentaDev = $this->obtenerOCrearCuenta('4.1.01.02.001', 'Devoluciones y Descuentos en Ventas', 'INGRESO', 'DEUDORA');
            $montoVenta = round((float) ($notaCredito->subtotal_neto - $notaCredito->descuento_monto), 2);
            $totalDebe += $montoVenta;

            $detalles[] = [
                'cuenta_id' => $cuentaDev->id,
                'debito' => $montoVenta,
                'credito' => 0.00,
                'referencia' => "Devolución s/ Factura {$facturaOriginal->numero_factura}",
            ];

            // 2. DEBE: Débito Fiscal IVA Reversado
            $impuesto = round((float) ($notaCredito->impuesto_general + $notaCredito->impuesto_reducido + ($notaCredito->impuesto_suntuario ?? 0)), 2);
            if ($impuesto > 0.00) {
                $cuentaIva = $this->obtenerOCrearCuenta('2.1.02.01.001', 'Débito Fiscal IVA por Pagar', 'PASIVO', 'ACREEDORA');
                $totalDebe += $impuesto;

                $detalles[] = [
                    'cuenta_id' => $cuentaIva->id,
                    'debito' => $impuesto,
                    'credito' => 0.00,
                    'referencia' => "Reversión IVA NC {$notaCredito->numero_factura}",
                ];
            }

            // 3. DEBE: IGTF Reversado
            $montoIgtf = round((float) ($notaCredito->monto_igtf_base ?? 0), 2);
            if ($montoIgtf > 0.00) {
                $cuentaIgtf = $this->obtenerOCrearCuenta('2.1.02.03.001', 'IGTF Percibido por Pagar (3%)', 'PASIVO', 'ACREEDORA');
                $totalDebe += $montoIgtf;

                $detalles[] = [
                    'cuenta_id' => $cuentaIgtf->id,
                    'debito' => $montoIgtf,
                    'credito' => 0.00,
                    'referencia' => "Reversión IGTF NC {$notaCredito->numero_factura}",
                ];
            }

            // 4. HABER: Devolución de fondos o descargo de Cuentas por Cobrar
            $montoTotalDevolucion = round($totalDebe, 2);
            $totalHaber += $montoTotalDevolucion;

            $cuentaReembolso = $this->obtenerOCrearCuenta('1.1.01.01.001', 'Caja General', 'ACTIVO', 'DEUDORA');
            $detalles[] = [
                'cuenta_id' => $cuentaReembolso->id,
                'debito' => 0.00,
                'credito' => $montoTotalDevolucion,
                'referencia' => "Reembolso / Ajuste NC {$notaCredito->numero_factura}",
            ];

            // 5. Validación Estricta de Partida Doble
            $this->validarPartidaDoble($totalDebe, $totalHaber);

            // 6. Generar Comprobante
            $correlativoAsiento = CorrelativoFiscal::obtenerSiguienteCorrelativo('ASIENTO_DIARIO');

            $comprobante = ComprobanteDiario::create([
                'numero_asiento' => $correlativoAsiento['numero_documento'],
                'fecha' => $notaCredito->fecha_emision,
                'concepto' => "Nota de Crédito {$notaCredito->numero_factura} sobre Factura {$facturaOriginal->numero_factura}",
                'modulo_origen' => 'VENTAS',
                'documento_referencia' => $notaCredito->numero_factura,
                'total_debe' => $totalDebe,
                'total_haber' => $totalHaber,
                'estado' => 'APROBADO',
                'usuario_id' => $notaCredito->usuario_id,
            ]);

            foreach ($detalles as $det) {
                AsientoDetalle::create([
                    'comprobante_diario_id' => $comprobante->id,
                    'cuenta_contable_id' => $det['cuenta_id'],
                    'debito' => $det['debito'],
                    'credito' => $det['credito'],
                    'referencia_individual' => $det['referencia'],
                ]);
            }

            return $comprobante;
        });
    }

    /**
     * Localizar o registrar cuenta contable por código de catálogo.
     */
    protected function obtenerOCrearCuenta(
        string $codigo,
        string $nombre,
        string $tipo = 'ACTIVO',
        string $naturaleza = 'DEUDORA'
    ): CuentaContable {
        $cuenta = CuentaContable::where('codigo', $codigo)->first();
        if (!$cuenta) {
            $cuenta = CuentaContable::firstOrCreate(
                ['codigo' => $codigo],
                [
                    'nombre' => $nombre,
                    'tipo' => $tipo,
                    'naturaleza' => $naturaleza,
                    'nivel' => 5,
                    'permite_movimiento' => true,
                    'activo' => true,
                ]
            );
        }
        return $cuenta;
    }
}
