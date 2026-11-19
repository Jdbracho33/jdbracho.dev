<?php

namespace App\Services;

use App\Models\BitacoraAuditoria;
use App\Models\ConceptoNomina;
use App\Models\DetalleNomina;
use App\Models\Empleado;
use App\Models\Nomina;
use Exception;
use Illuminate\Support\Facades\DB;

class ServicioNomina
{
    public function __construct(
        protected ?ServicioContable $servicioContable = null
    ) {
        $this->servicioContable ??= new ServicioContable();
    }

    /**
     * Asegurar que existan los conceptos de ley venezolana y contractuales estándar.
     */
    public function asegurarConceptosBase(): array
    {
        $conceptos = [
            'ASIG_SUELDO' => [
                'codigo' => 'ASIG_SUELDO',
                'descripcion' => 'Sueldo Básico del Período',
                'tipo' => 'ASIGNACION',
                'tipo_calculo' => 'FIJO',
                'porcentaje' => 0.00,
                'monto_fijo' => 0.00,
                'aplica_a_todos' => true,
                'cuenta_contable_codigo' => '5.1.02.01.001',
            ],
            'ASIG_CESTATICKET' => [
                'codigo' => 'ASIG_CESTATICKET',
                'descripcion' => 'Bono de Alimentación (Cestaticket)',
                'tipo' => 'ASIGNACION',
                'tipo_calculo' => 'FIJO',
                'porcentaje' => 0.00,
                'monto_fijo' => 1400.00, // Referencial en Bs según decreto vigente
                'aplica_a_todos' => true,
                'cuenta_contable_codigo' => '5.1.02.01.002',
            ],
            'ASIG_HORAS_EXTRAS' => [
                'codigo' => 'ASIG_HORAS_EXTRAS',
                'descripcion' => 'Horas Extras Diurnas / Nocturnas',
                'tipo' => 'ASIGNACION',
                'tipo_calculo' => 'HORAS_EXTRAS',
                'porcentaje' => 50.00,
                'monto_fijo' => 0.00,
                'aplica_a_todos' => false,
                'cuenta_contable_codigo' => '5.1.02.01.003',
            ],
            'DED_SSO' => [
                'codigo' => 'DED_SSO',
                'descripcion' => 'Seguro Social Obligatorio (SSO 4%)',
                'tipo' => 'DEDUCCION',
                'tipo_calculo' => 'PORCENTAJE',
                'porcentaje' => 4.00,
                'monto_fijo' => 0.00,
                'aplica_a_todos' => true,
                'cuenta_contable_codigo' => '2.1.03.01.001',
            ],
            'DED_SPF' => [
                'codigo' => 'DED_SPF',
                'descripcion' => 'Régimen Prestacional de Empleo / Paro Forzoso (SPF 0.5%)',
                'tipo' => 'DEDUCCION',
                'tipo_calculo' => 'PORCENTAJE',
                'porcentaje' => 0.50,
                'monto_fijo' => 0.00,
                'aplica_a_todos' => true,
                'cuenta_contable_codigo' => '2.1.03.01.002',
            ],
            'DED_FAOV' => [
                'codigo' => 'DED_FAOV',
                'descripcion' => 'Fondo de Ahorro Obligatorio para la Vivienda (FAOV 1%)',
                'tipo' => 'DEDUCCION',
                'tipo_calculo' => 'PORCENTAJE',
                'porcentaje' => 1.00,
                'monto_fijo' => 0.00,
                'aplica_a_todos' => true,
                'cuenta_contable_codigo' => '2.1.03.01.003',
            ],
        ];

        $registros = [];
        foreach ($conceptos as $codigo => $datos) {
            $registros[$codigo] = ConceptoNomina::firstOrCreate(
                ['codigo' => $codigo],
                $datos
            );
        }

        return $registros;
    }

    /**
     * Liquidar de forma automatizada un período de nómina para una lista de empleados.
     */
    public function liquidarPeriodoNomina(
        string $codigoPeriodo,
        string $descripcion,
        string $frecuencia,
        string $fechaInicio,
        string $fechaFin,
        array $empleadosIds,
        int $usuarioId,
        array $parametros = []
    ): Nomina {
        if (empty($empleadosIds)) {
            throw new Exception("Debe seleccionar al menos un empleado para liquidar la nómina.");
        }

        return DB::transaction(function () use (
            $codigoPeriodo,
            $descripcion,
            $frecuencia,
            $fechaInicio,
            $fechaFin,
            $empleadosIds,
            $usuarioId,
            $parametros
        ) {
            $conceptosBase = $this->asegurarConceptosBase();

            $frecuencia = strtoupper($frecuencia);
            $factorFrecuencia = ($frecuencia === 'QUINCENAL') ? 0.5 : 1.0;

            $totalAsignacionesPeriodo = 0.00;
            $totalDeduccionesPeriodo = 0.00;

            // 1. Crear cabecera de la Nómina
            $nomina = Nomina::create([
                'codigo_periodo' => $codigoPeriodo,
                'descripcion' => $descripcion,
                'frecuencia' => $frecuencia,
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'total_asignaciones' => 0.00,
                'total_deducciones' => 0.00,
                'total_neto' => 0.00,
                'estado' => $parametros['estado'] ?? 'PAGADA',
                'usuario_id' => $usuarioId,
            ]);

            $empleados = Empleado::whereIn('id', $empleadosIds)
                ->where('estado', 'ACTIVO')
                ->get();

            foreach ($empleados as $empleado) {
                $salarioBaseMensual = (float) $empleado->salario_base;
                $salarioPeriodo = round($salarioBaseMensual * $factorFrecuencia, 2);

                // Asignación 1: Sueldo Básico
                DetalleNomina::create([
                    'nomina_id' => $nomina->id,
                    'empleado_id' => $empleado->id,
                    'concepto_nomina_id' => $conceptosBase['ASIG_SUELDO']->id,
                    'tipo' => 'ASIGNACION',
                    'cantidad_horas' => 0.00,
                    'monto' => $salarioPeriodo,
                ]);
                $totalAsignacionesPeriodo += $salarioPeriodo;

                // Asignación 2: Cestaticket (Bono de Alimentación)
                $cestaticketMensual = (float) ($parametros['cestaticket_mensual'] ?? $conceptosBase['ASIG_CESTATICKET']->monto_fijo ?? 1400.00);
                $cestaticketPeriodo = round($cestaticketMensual * $factorFrecuencia, 2);
                DetalleNomina::create([
                    'nomina_id' => $nomina->id,
                    'empleado_id' => $empleado->id,
                    'concepto_nomina_id' => $conceptosBase['ASIG_CESTATICKET']->id,
                    'tipo' => 'ASIGNACION',
                    'cantidad_horas' => 0.00,
                    'monto' => $cestaticketPeriodo,
                ]);
                $totalAsignacionesPeriodo += $cestaticketPeriodo;

                // Asignación 3: Horas Extras si fueron registradas en parámetros
                $horasExtras = (float) ($parametros['horas_extras'][$empleado->id] ?? 0.0);
                if ($horasExtras > 0) {
                    $valorHoraOrdinaria = ($salarioBaseMensual / 30) / 8;
                    $recargoHoraExtra = 1.50; // 50% de recargo según LOTTT
                    $montoHorasExtras = round($horasExtras * ($valorHoraOrdinaria * $recargoHoraExtra), 2);

                    DetalleNomina::create([
                        'nomina_id' => $nomina->id,
                        'empleado_id' => $empleado->id,
                        'concepto_nomina_id' => $conceptosBase['ASIG_HORAS_EXTRAS']->id,
                        'tipo' => 'ASIGNACION',
                        'cantidad_horas' => $horasExtras,
                        'monto' => $montoHorasExtras,
                    ]);
                    $totalAsignacionesPeriodo += $montoHorasExtras;
                }

                // Deducción 1: SSO (4% sobre salario básico del período)
                $montoSSO = round($salarioPeriodo * 0.04, 2);
                DetalleNomina::create([
                    'nomina_id' => $nomina->id,
                    'empleado_id' => $empleado->id,
                    'concepto_nomina_id' => $conceptosBase['DED_SSO']->id,
                    'tipo' => 'DEDUCCION',
                    'cantidad_horas' => 0.00,
                    'monto' => $montoSSO,
                ]);
                $totalDeduccionesPeriodo += $montoSSO;

                // Deducción 2: SPF (0.5% sobre salario básico del período)
                $montoSPF = round($salarioPeriodo * 0.005, 2);
                DetalleNomina::create([
                    'nomina_id' => $nomina->id,
                    'empleado_id' => $empleado->id,
                    'concepto_nomina_id' => $conceptosBase['DED_SPF']->id,
                    'tipo' => 'DEDUCCION',
                    'cantidad_horas' => 0.00,
                    'monto' => $montoSPF,
                ]);
                $totalDeduccionesPeriodo += $montoSPF;

                // Deducción 3: FAOV (1% sobre salario integral del período)
                $montoFAOV = round($salarioPeriodo * 0.01, 2);
                DetalleNomina::create([
                    'nomina_id' => $nomina->id,
                    'empleado_id' => $empleado->id,
                    'concepto_nomina_id' => $conceptosBase['DED_FAOV']->id,
                    'tipo' => 'DEDUCCION',
                    'cantidad_horas' => 0.00,
                    'monto' => $montoFAOV,
                ]);
                $totalDeduccionesPeriodo += $montoFAOV;
            }

            $totalNetoPeriodo = round($totalAsignacionesPeriodo - $totalDeduccionesPeriodo, 2);

            $nomina->update([
                'total_asignaciones' => round($totalAsignacionesPeriodo, 2),
                'total_deducciones' => round($totalDeduccionesPeriodo, 2),
                'total_neto' => round($totalNetoPeriodo, 2),
            ]);

            // Asiento Contable Automático si la nómina está PAGADA o APROBADA
            if (in_array($nomina->estado, ['APROBADA', 'PAGADA'])) {
                try {
                    $asiento = $this->servicioContable->registrarAsientoNomina($nomina);
                    $nomina->update(['comprobante_diario_id' => $asiento->id]);
                } catch (Exception $e) {
                    logger()->warning("Advertencia al asentar contablemente la nómina {$nomina->id}: " . $e->getMessage());
                }
            }

            // Auditoría
            BitacoraAuditoria::create([
                'usuario_id' => $usuarioId,
                'modulo' => 'NOMINA',
                'accion' => 'LIQUIDACION_NOMINA',
                'tabla' => 'nominas',
                'registro_id' => $nomina->id,
                'datos_nuevos' => [
                    'codigo' => $nomina->codigo_periodo,
                    'empleados_liquidados' => count($empleados),
                    'total_asignaciones' => $nomina->total_asignaciones,
                    'total_deducciones' => $nomina->total_deducciones,
                    'total_neto' => $nomina->total_neto,
                ],
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'CLI/System',
            ]);

            return $nomina->load(['detalles.empleado', 'detalles.concepto']);
        });
    }

    /**
     * Generar estructura formateada de recibo de pago para un empleado en un período.
     */
    public function generarReciboPago(int $empleadoId, int $nominaId): array
    {
        $nomina = Nomina::findOrFail($nominaId);
        $empleado = Empleado::with('cargo.departamento')->findOrFail($empleadoId);

        $detalles = DetalleNomina::with('concepto')
            ->where('nomina_id', $nominaId)
            ->where('empleado_id', $empleadoId)
            ->get();

        $asignaciones = $detalles->where('tipo', 'ASIGNACION')->values();
        $deducciones = $detalles->where('tipo', 'DEDUCCION')->values();

        $totalAsignaciones = (float) $asignaciones->sum('monto');
        $totalDeducciones = (float) $deducciones->sum('monto');
        $netoCobrar = round($totalAsignaciones - $totalDeducciones, 2);

        return [
            'nomina' => $nomina,
            'empleado' => $empleado,
            'cargo' => $empleado->cargo->nombre ?? 'Sin Cargo Asignado',
            'departamento' => $empleado->cargo->departamento->nombre ?? 'General',
            'periodo' => "{$nomina->fecha_inicio->format('d/m/Y')} al {$nomina->fecha_fin->format('d/m/Y')}",
            'frecuencia' => $nomina->frecuencia,
            'asignaciones' => $asignaciones,
            'deducciones' => $deducciones,
            'total_asignaciones' => round($totalAsignaciones, 2),
            'total_deducciones' => round($totalDeducciones, 2),
            'neto_cobrar' => $netoCobrar,
        ];
    }
}
