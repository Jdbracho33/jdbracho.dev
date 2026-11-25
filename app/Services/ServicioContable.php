<?php

namespace App\Services;

use App\Models\AsientoDetalle;
use App\Models\Compra;
use App\Models\ComprobanteDiario;
use App\Models\CorrelativoFiscal;
use App\Models\CuentaContable;
use App\Models\Factura;
use App\Models\Nomina;
use Exception;
use Illuminate\Support\Facades\DB;

class ServicioContable
{
    public function __construct(
        protected ?ContabilidadAutomaticaService $contabilidadAutomatica = null
    ) {
        $this->contabilidadAutomatica ??= new ContabilidadAutomaticaService();
    }

    /**
     * Generar Asiento Contable Automático de Factura de Venta.
     * Delega a ContabilidadAutomaticaService con validación estricta de partida doble.
     */
    public function registrarAsientoVenta(Factura $factura): ComprobanteDiario
    {
        return $this->contabilidadAutomatica->registrarAsientoVenta($factura);
    }

    /**
     * Generar Asiento Contable Automático de Nota de Crédito (Reversión).
     */
    public function registrarAsientoNotaCredito(Factura $notaCredito, Factura $facturaOriginal): ComprobanteDiario
    {
        return $this->contabilidadAutomatica->registrarAsientoNotaCredito($notaCredito, $facturaOriginal);
    }

    /**
     * Generar Asiento Contable Automático de Compra de Mercancía.
     */
    public function registrarAsientoCompra(Compra $compra): ComprobanteDiario
    {
        return DB::transaction(function () use ($compra) {
            $totalDebe = 0.00;
            $totalHaber = 0.00;
            $detalles = [];

            // 1. DEBE: Inventario de Mercancía
            $cuentaInv = CuentaContable::firstOrCreate(
                ['codigo' => '1.1.03.01.001'],
                ['nombre' => 'Inventario de Mercancía para la Venta', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5]
            );

            $subtotalNeto = round((float) $compra->subtotal_neto, 2);
            $totalDebe += $subtotalNeto;

            $detalles[] = [
                'cuenta_id' => $cuentaInv->id,
                'debito' => $subtotalNeto,
                'credito' => 0.00,
                'referencia' => "Compra de Mercancía Factura {$compra->numero_factura_proveedor}",
            ];

            // 2. DEBE: Crédito Fiscal IVA
            $impuestoTotal = round((float) ($compra->impuesto_general + $compra->impuesto_reducido), 2);
            if ($impuestoTotal > 0.00) {
                $cuentaCreditoIva = CuentaContable::firstOrCreate(
                    ['codigo' => '1.1.04.01.001'],
                    ['nombre' => 'Crédito Fiscal IVA', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5]
                );

                $totalDebe += $impuestoTotal;
                $detalles[] = [
                    'cuenta_id' => $cuentaCreditoIva->id,
                    'debito' => $impuestoTotal,
                    'credito' => 0.00,
                    'referencia' => "Crédito Fiscal IVA Compra {$compra->numero_factura_proveedor}",
                ];
            }

            // 3. HABER: Cuentas por Pagar Proveedores
            $cuentaCxP = CuentaContable::firstOrCreate(
                ['codigo' => '2.1.01.01.001'],
                ['nombre' => 'Cuentas por Pagar a Proveedores', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5]
            );

            $totalCompra = round((float) $compra->total_neto_moneda_base, 2);
            $totalHaber += $totalCompra;

            $detalles[] = [
                'cuenta_id' => $cuentaCxP->id,
                'debito' => 0.00,
                'credito' => $totalCompra,
                'referencia' => "Pasivo Proveedor {$compra->proveedor->nombre_razon_social}",
            ];

            // Ajuste defensivo de microdiferencias de centavos por redondeo para garantizar Debe === Haber
            $diffCompra = round($totalHaber - $totalDebe, 2);
            if (abs($diffCompra) > 0.0001 && abs($diffCompra) <= 0.05) {
                $totalDebe = round($totalDebe + $diffCompra, 2);
                foreach ($detalles as &$det) {
                    if ($det['cuenta_id'] === $cuentaInv->id) {
                        $det['debito'] = round($det['debito'] + $diffCompra, 2);
                        break;
                    }
                }
                unset($det);
            }

            $this->contabilidadAutomatica->validarPartidaDoble($totalDebe, $totalHaber);

            $correlativoAsiento = CorrelativoFiscal::obtenerSiguienteCorrelativo('ASIENTO_DIARIO');

            $comprobante = ComprobanteDiario::create([
                'numero_asiento' => $correlativoAsiento['numero_documento'],
                'fecha' => $compra->fecha_registro,
                'concepto' => "Compra según Factura Proveedor {$compra->numero_factura_proveedor}",
                'modulo_origen' => 'COMPRAS',
                'documento_referencia' => $compra->numero_factura_proveedor,
                'total_debe' => $totalDebe,
                'total_haber' => $totalHaber,
                'estado' => 'APROBADO',
                'usuario_id' => $compra->usuario_id,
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
     * Generar Asiento Contable Automático de Nómina Procesada.
     */
    public function registrarAsientoNomina(Nomina $nomina): ComprobanteDiario
    {
        return DB::transaction(function () use ($nomina) {
            $totalDebe = round((float) $nomina->total_asignaciones, 2);
            $totalHaber = round((float) $nomina->total_asignaciones, 2);

            $cuentaGastoSueldos = CuentaContable::firstOrCreate(
                ['codigo' => '5.1.02.01.001'],
                ['nombre' => 'Sueldos y Salarios', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'nivel' => 5]
            );

            $cuentaRetenciones = CuentaContable::firstOrCreate(
                ['codigo' => '2.1.03.01.001'],
                ['nombre' => 'Retenciones de Nómina por Pagar (IVSS/FAOV/RPE)', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5]
            );

            $cuentaSueldosPorPagar = CuentaContable::firstOrCreate(
                ['codigo' => '2.1.03.02.001'],
                ['nombre' => 'Sueldos y Salarios por Pagar', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5]
            );

            $correlativoAsiento = CorrelativoFiscal::obtenerSiguienteCorrelativo('ASIENTO_DIARIO');

            $comprobante = ComprobanteDiario::create([
                'numero_asiento' => $correlativoAsiento['numero_documento'],
                'fecha' => $nomina->fecha_fin,
                'concepto' => "Nómina {$nomina->titulo} período {$nomina->fecha_inicio} al {$nomina->fecha_fin}",
                'modulo_origen' => 'NOMINA',
                'documento_referencia' => $nomina->codigo,
                'total_debe' => $totalDebe,
                'total_haber' => $totalHaber,
                'estado' => 'APROBADO',
                'usuario_id' => $nomina->usuario_id,
            ]);

            AsientoDetalle::create([
                'comprobante_diario_id' => $comprobante->id,
                'cuenta_contable_id' => $cuentaGastoSueldos->id,
                'debito' => $totalDebe,
                'credito' => 0.00,
                'referencia_individual' => 'Gasto Total Asignaciones Nómina',
            ]);

            $montoDeducciones = round((float) $nomina->total_deducciones, 2);
            if ($montoDeducciones > 0.00) {
                AsientoDetalle::create([
                    'comprobante_diario_id' => $comprobante->id,
                    'cuenta_contable_id' => $cuentaRetenciones->id,
                    'debito' => 0.00,
                    'credito' => $montoDeducciones,
                    'referencia_individual' => 'Retenciones Legales de Nómina por Enterar',
                ]);
            }

            $montoNeto = round((float) $nomina->total_neto, 2);
            AsientoDetalle::create([
                'comprobante_diario_id' => $comprobante->id,
                'cuenta_contable_id' => $cuentaSueldosPorPagar->id,
                'debito' => 0.00,
                'credito' => $montoNeto,
                'referencia_individual' => 'Pasivo Sueldos Netos por Pagar a Empleados',
            ]);

            return $comprobante;
        });
    }
}
