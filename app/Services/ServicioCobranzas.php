<?php

namespace App\Services;

use App\Models\AbonoCuentaPorCobrar;
use App\Models\BitacoraAuditoria;
use App\Models\Cliente;
use App\Models\ComprobanteDiario;
use App\Models\CorrelativoFiscal;
use App\Models\CuentaContable;
use App\Models\CuentaPorCobrar;
use App\Models\AsientoDetalle;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class ServicioCobranzas
{
    public function __construct(
        protected ?ContabilidadAutomaticaService $contabilidadAutomatica = null
    ) {
        $this->contabilidadAutomatica ??= new ContabilidadAutomaticaService();
    }

    /**
     * Obtener Estado de Cuenta detallado de un cliente.
     */
    public function obtenerEstadoCuentaCliente(int $clienteId): array
    {
        $cliente = Cliente::with([
            'cuentasPorCobrar' => function ($q) {
                $q->with(['factura', 'abonos.metodoPago'])->orderBy('fecha_emision', 'desc');
            }
        ])->findOrFail($clienteId);

        $totalFacturado = (float) $cliente->cuentasPorCobrar->sum('monto_total');
        $totalAbonado = (float) $cliente->cuentasPorCobrar->sum('monto_abonado');
        $totalPendiente = (float) $cliente->cuentasPorCobrar->whereIn('estado', ['PENDIENTE', 'PARCIAL', 'VENCIDA'])->sum('monto_restante');

        return [
            'cliente' => $cliente,
            'total_facturado' => round($totalFacturado, 2),
            'total_abonado' => round($totalAbonado, 2),
            'total_pendiente' => round($totalPendiente, 2),
            'cuentas' => $cliente->cuentasPorCobrar,
        ];
    }

    /**
     * Reporte consolidado de Antigüedad de Saldos por rangos fiscales.
     * Rangos: Corriente/Vigente, 1-15 días, 16-30 días, más de 30 días.
     */
    public function obtenerReporteAntiguedadSaldos(): array
    {
        $cuentas = CuentaPorCobrar::with(['cliente', 'factura'])
            ->whereIn('estado', ['PENDIENTE', 'PARCIAL', 'VENCIDA'])
            ->where('monto_restante', '>', 0)
            ->get();

        $hoy = Carbon::now()->startOfDay();

        $totales = [
            'vigente' => 0.00,
            'de_1_a_15' => 0.00,
            'de_16_a_30' => 0.00,
            'mas_de_30' => 0.00,
            'total_general' => 0.00,
        ];

        $clientesMap = [];

        foreach ($cuentas as $cxc) {
            $clienteId = $cxc->cliente_id;
            $nombreCliente = $cxc->cliente->nombre_razon_social ?? 'Cliente General';
            $docCliente = ($cxc->cliente->tipo_documento ?? '') . '-' . ($cxc->cliente->numero_documento ?? '');
            $restante = (float) $cxc->monto_restante;

            if (!isset($clientesMap[$clienteId])) {
                $clientesMap[$clienteId] = [
                    'cliente_id' => $clienteId,
                    'nombre' => $nombreCliente,
                    'documento' => $docCliente,
                    'vigente' => 0.00,
                    'de_1_a_15' => 0.00,
                    'de_16_a_30' => 0.00,
                    'mas_de_30' => 0.00,
                    'total_deuda' => 0.00,
                    'facturas' => [],
                ];
            }

            $fechaVenc = Carbon::parse($cxc->fecha_vencimiento)->startOfDay();
            $diasVencido = $hoy->diffInDays($fechaVenc, false); // negativo si ya venció

            $rango = 'vigente';
            if ($diasVencido < 0) {
                $diasRetraso = abs($diasVencido);
                if ($diasRetraso <= 15) {
                    $rango = 'de_1_a_15';
                } elseif ($diasRetraso <= 30) {
                    $rango = 'de_16_a_30';
                } else {
                    $rango = 'mas_de_30';
                }
            }

            $clientesMap[$clienteId][$rango] += $restante;
            $clientesMap[$clienteId]['total_deuda'] += $restante;
            $totales[$rango] += $restante;
            $totales['total_general'] += $restante;

            $clientesMap[$clienteId]['facturas'][] = [
                'cxc_id' => $cxc->id,
                'numero_factura' => $cxc->factura->numero_factura ?? "CXC-{$cxc->id}",
                'fecha_emision' => $cxc->fecha_emision->format('Y-m-d'),
                'fecha_vencimiento' => $cxc->fecha_vencimiento->format('Y-m-d'),
                'monto_total' => (float) $cxc->monto_total,
                'monto_restante' => $restante,
                'rango' => $rango,
            ];
        }

        return [
            'totales' => [
                'vigente' => round($totales['vigente'], 2),
                'de_1_a_15' => round($totales['de_1_a_15'], 2),
                'de_16_a_30' => round($totales['de_16_a_30'], 2),
                'mas_de_30' => round($totales['mas_de_30'], 2),
                'total_general' => round($totales['total_general'], 2),
            ],
            'detalle_clientes' => array_values($clientesMap),
        ];
    }

    /**
     * Registrar abono de cliente calculando diferencial cambiario y generando asiento contable.
     */
    public function registrarAbonoCliente(
        int $cuentaPorCobrarId,
        float $montoAbono,
        string $monedaAbono,
        float $tasaCambioActual,
        int $metodoPagoId,
        string $referencia,
        int $usuarioId,
        ?string $notas = null
    ): AbonoCuentaPorCobrar {
        if ($montoAbono <= 0) {
            throw new Exception("El monto del abono debe ser mayor a cero.");
        }

        // Bloqueo Duro Fiscal: Comprobar que el período fiscal actual esté ABIERTO
        ServicioPeriodoFiscal::validarFechaAbierta(now());

        return DB::transaction(function () use (
            $cuentaPorCobrarId,
            $montoAbono,
            $monedaAbono,
            $tasaCambioActual,
            $metodoPagoId,
            $referencia,
            $usuarioId,
            $notas
        ) {
            /** @var CuentaPorCobrar $cxc */
            $cxc = CuentaPorCobrar::with(['factura', 'cliente'])->lockForUpdate()->findOrFail($cuentaPorCobrarId);
            $cliente = $cxc->cliente()->lockForUpdate()->first();
            $factura = $cxc->factura;

            $moneda = strtoupper($monedaAbono);
            $tasaActual = max(0.0001, $tasaCambioActual);

            // Calcular monto equivalente en Bs (moneda base contable)
            if ($moneda === 'USD') {
                $montoBsIngresado = round($montoAbono * $tasaActual, 2);
            } else {
                $montoBsIngresado = round($montoAbono, 2);
            }

            // Calcular diferencial cambiario si la factura original tenía una tasa previa
            $diferencialCambiario = 0.00;
            if ($factura && $moneda === 'USD') {
                $tasaOriginal = max(0.0001, (float) $factura->tasa_cambio);
                $montoBsOriginal = round($montoAbono * $tasaOriginal, 2);
                $diferencialCambiario = round($montoBsIngresado - $montoBsOriginal, 2);
            }

            // Determinar cuánto amortiza de la deuda en Bs
            $montoAmortizar = min($montoBsIngresado, (float) $cxc->monto_restante);
            $nuevoRestante = max(0.0, round((float) $cxc->monto_restante - $montoAmortizar, 2));
            $nuevoAbonado = round((float) $cxc->monto_abonado + $montoAmortizar, 2);
            $nuevoEstado = ($nuevoRestante <= 0.001) ? 'PAGADA' : 'PARCIAL';

            $cxc->update([
                'monto_restante' => $nuevoRestante,
                'monto_abonado' => $nuevoAbonado,
                'estado' => $nuevoEstado,
            ]);

            if ($nuevoEstado === 'PAGADA' && $factura) {
                $factura->update(['estado' => 'PAGADA']);
            }

            if ($cliente) {
                $cliente->decrement('saldo_pendiente', $montoAmortizar);
            }

            $monedaModel = \App\Models\Moneda::where('codigo', strtoupper($moneda))->first() ?? \App\Models\Moneda::where('es_moneda_base', true)->first();
            $monedaId = $monedaModel?->id ?? 1;

            // Crear registro de abono
            $abono = AbonoCuentaPorCobrar::create([
                'cuenta_por_cobrar_id' => $cxc->id,
                'metodo_pago_id' => $metodoPagoId,
                'moneda_id' => $monedaId,
                'monto' => $montoAbono,
                'tasa_cambio' => $tasaActual,
                'diferencial_cambiario' => $diferencialCambiario,
                'fecha' => now()->toDateString(),
                'referencia' => $referencia,
                'notas' => $notas,
                'usuario_id' => $usuarioId,
            ]);

            // Asiento Contable Automático con Diferencial Cambiario
            try {
                $this->generarAsientoCobranza($cxc, $abono, $montoBsIngresado, $montoAmortizar, $diferencialCambiario, $usuarioId);
            } catch (Exception $e) {
                logger()->warning("Advertencia contable en cobranza {$abono->id}: " . $e->getMessage());
            }

            // Auditoría
            BitacoraAuditoria::create([
                'usuario_id' => $usuarioId,
                'modulo' => 'COBRANZAS',
                'accion' => 'ABONO_CLIENTE',
                'tabla' => 'abonos_cuentas_por_cobrar',
                'registro_id' => $abono->id,
                'datos_nuevos' => [
                    'cxc_id' => $cxc->id,
                    'cliente' => $cliente?->nombre_razon_social,
                    'monto_original' => $montoAbono,
                    'moneda' => $moneda,
                    'monto_bs' => $montoBsIngresado,
                    'diferencial_cambiario' => $diferencialCambiario,
                    'saldo_restante' => $nuevoRestante,
                ],
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'CLI/System',
            ]);

            return $abono;
        });
    }

    /**
     * Generar comprobante de diario para la cobranza respetando partida doble.
     */
    protected function generarAsientoCobranza(
        CuentaPorCobrar $cxc,
        AbonoCuentaPorCobrar $abono,
        float $montoRecibidoBs,
        float $montoDeudaAmortizadaBs,
        float $diferencial,
        int $usuarioId
    ): ?ComprobanteDiario {
        $cuentaCajaBanco = CuentaContable::firstOrCreate(
            ['codigo' => '1.1.01.01.001'],
            ['nombre' => 'Caja General / Banco Moneda Nacional', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5]
        );

        $cuentaCxC = CuentaContable::firstOrCreate(
            ['codigo' => '1.1.02.01.001'],
            ['nombre' => 'Cuentas por Cobrar Clientes', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5]
        );

        $detalles = [];
        $totalDebe = 0.00;
        $totalHaber = 0.00;

        // 1. DEBE: Entrada a Caja/Banco por el dinero efectivamente cobrado
        $detalles[] = [
            'cuenta_id' => $cuentaCajaBanco->id,
            'debito' => $montoRecibidoBs,
            'credito' => 0.00,
            'referencia' => "Cobro a {$cxc->cliente?->nombre_razon_social} Ref: {$abono->referencia}",
        ];
        $totalDebe += $montoRecibidoBs;

        // 2. HABER: Salida de Cuentas por Cobrar (se cancela la deuda por el monto nominal)
        $montoDisminuirCxC = round($montoRecibidoBs - $diferencial, 2);
        $detalles[] = [
            'cuenta_id' => $cuentaCxC->id,
            'debito' => 0.00,
            'credito' => $montoDisminuirCxC,
            'referencia' => "Cancelación cuenta por cobrar Factura " . ($cxc->factura?->numero_factura ?? $cxc->id),
        ];
        $totalHaber += $montoDisminuirCxC;

        // 3. Ajuste por Diferencial Cambiario
        if (abs($diferencial) >= 0.01) {
            if ($diferencial > 0) {
                // Ganancia cambiaria (ingreso) -> HABER
                $cuentaGanancia = CuentaContable::firstOrCreate(
                    ['codigo' => '4.2.01.01.001'],
                    ['nombre' => 'Ganancia por Diferencial Cambiario', 'tipo' => 'INGRESO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5]
                );
                $detalles[] = [
                    'cuenta_id' => $cuentaGanancia->id,
                    'debito' => 0.00,
                    'credito' => $diferencial,
                    'referencia' => "Ganancia por fluctuación cambiaria",
                ];
                $totalHaber += $diferencial;
            } else {
                // Pérdida cambiaria (gasto) -> DEBE
                $perdida = abs($diferencial);
                $cuentaPerdida = CuentaContable::firstOrCreate(
                    ['codigo' => '5.2.01.01.001'],
                    ['nombre' => 'Pérdida por Diferencial Cambiario', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'nivel' => 5]
                );
                $detalles[] = [
                    'cuenta_id' => $cuentaPerdida->id,
                    'debito' => $perdida,
                    'credito' => 0.00,
                    'referencia' => "Pérdida por fluctuación cambiaria",
                ];
                $totalDebe += $perdida;
            }
        }

        $this->contabilidadAutomatica->validarPartidaDoble($totalDebe, $totalHaber);

        $correlativoAsiento = CorrelativoFiscal::obtenerSiguienteCorrelativo('ASIENTO_DIARIO');

        $comprobante = ComprobanteDiario::create([
            'numero_asiento' => $correlativoAsiento['numero_documento'],
            'fecha' => now()->toDateString(),
            'concepto' => "Cobranza de Factura " . ($cxc->factura?->numero_factura ?? $cxc->id) . " - " . ($cxc->cliente?->nombre_razon_social ?? ''),
            'modulo_origen' => 'COBRANZAS',
            'documento_referencia' => $abono->referencia ?? "ABONO-{$abono->id}",
            'total_debe' => $totalDebe,
            'total_haber' => $totalHaber,
            'estado' => 'APROBADO',
            'usuario_id' => $usuarioId,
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
    }
}
