<?php

namespace App\Livewire\Admin;

use App\Models\AsientoDetalle;
use App\Models\BitacoraAuditoria;
use App\Models\ComprobanteDiario;
use App\Models\CorrelativoFiscal;
use App\Models\CuentaContable;
use App\Services\ContabilidadAutomaticaService;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
class GestionContabilidad extends Component
{
    use WithPagination;

    public string $pestanaActiva = 'plan'; // 'plan', 'diario', 'nuevo_asiento', 'estados', 'auditoria'
    public string $subpestanaEstados = 'comprobacion'; // 'comprobacion', 'resultados', 'balance_general'

    public string $busquedaCuenta = '';
    public string $busquedaAsiento = '';

    // Detalle de Comprobante seleccionado para inspección
    #[Locked]
    public ?int $comprobanteSeleccionadoId = null;

    // Modal para Crear Nueva Cuenta Contable
    public bool $mostrarModalCuenta = false;
    public string $nuevaCuentaCodigo = '';
    public string $nuevaCuentaNombre = '';
    public string $nuevaCuentaTipo = 'ACTIVO';
    public string $nuevaCuentaNaturaleza = 'DEUDORA';
    public int $nuevaCuentaNivel = 5;
    public bool $nuevaCuentaPermiteMovimiento = true;

    // Formulario de Asiento Manual de Diario
    public string $asientoFecha = '';
    public string $asientoConcepto = '';
    public string $asientoReferencia = '';
    public array $lineasAsiento = [];

    public function mount(): void
    {
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('contabilidad.revisar')) {
            $this->redirectRoute('pos', navigate: true);
        }

        $this->asientoFecha = now()->toDateString();
        $this->iniciarLineasAsiento();
    }

    public function cambiarPestana(string $pestana): void
    {
        $this->pestanaActiva = in_array($pestana, ['plan', 'diario', 'nuevo_asiento', 'estados', 'auditoria']) ? $pestana : 'plan';
        $this->resetPage();
    }

    public function verComprobante(int $id): void
    {
        $this->comprobanteSeleccionadoId = $id;
    }

    public function cerrarComprobante(): void
    {
        $this->comprobanteSeleccionadoId = null;
    }

    // --- CRUD DE CUENTAS CONTABLES ---
    public function abrirModalCuenta(): void
    {
        $this->reset([
            'nuevaCuentaCodigo',
            'nuevaCuentaNombre',
        ]);
        $this->nuevaCuentaTipo = 'ACTIVO';
        $this->nuevaCuentaNaturaleza = 'DEUDORA';
        $this->nuevaCuentaNivel = 5;
        $this->nuevaCuentaPermiteMovimiento = true;
        $this->mostrarModalCuenta = true;
    }

    public function updatedNuevaCuentaTipo($value): void
    {
        if (in_array($value, ['ACTIVO', 'GASTO'])) {
            $this->nuevaCuentaNaturaleza = 'DEUDORA';
        } else {
            $this->nuevaCuentaNaturaleza = 'ACREEDORA';
        }
    }

    public function guardarCuenta(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('contabilidad.modificar'))) {
            abort(403, 'Acción denegada: no posee permisos para modificar el catálogo contable.');
        }

        $this->validate([
            'nuevaCuentaCodigo' => 'required|string|max:40|unique:cuentas_contables,codigo',
            'nuevaCuentaNombre' => 'required|string|max:120',
            'nuevaCuentaTipo' => 'required|in:ACTIVO,PASIVO,PATRIMONIO,INGRESO,GASTO',
            'nuevaCuentaNaturaleza' => 'required|in:DEUDORA,ACREEDORA',
            'nuevaCuentaNivel' => 'required|integer|min:1|max:8',
        ]);

        $cuenta = CuentaContable::create([
            'codigo' => trim($this->nuevaCuentaCodigo),
            'nombre' => trim($this->nuevaCuentaNombre),
            'tipo' => $this->nuevaCuentaTipo,
            'naturaleza' => $this->nuevaCuentaNaturaleza,
            'nivel' => $this->nuevaCuentaNivel,
            'permite_movimiento' => $this->nuevaCuentaPermiteMovimiento,
            'activo' => true,
        ]);

        BitacoraAuditoria::create([
            'usuario_id' => Auth::id(),
            'modulo' => 'CONTABILIDAD',
            'accion' => 'CREAR_CUENTA_CONTABLE',
            'tabla' => 'cuentas_contables',
            'registro_id' => $cuenta->id,
            'datos_nuevos' => $cuenta->toArray(),
            'direccion_ip' => request()->ip() ?? '127.0.0.1',
            'agente_usuario' => request()->userAgent() ?? 'CLI/System',
        ]);

        $this->mostrarModalCuenta = false;
        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Cuenta contable '{$cuenta->codigo} - {$cuenta->nombre}' registrada con éxito.",
        ]);
    }

    // --- FORMULARIO DE ASIENTO MANUAL ---
    public function iniciarLineasAsiento(): void
    {
        if (empty($this->lineasAsiento)) {
            $primerasCuentas = CuentaContable::where('permite_movimiento', true)->take(2)->get();
            $c1 = $primerasCuentas->first()?->id ?? 1;
            $c2 = $primerasCuentas->last()?->id ?? 1;

            $this->lineasAsiento = [
                ['cuenta_id' => $c1, 'debito' => 0.0, 'credito' => 0.0, 'referencia' => ''],
                ['cuenta_id' => $c2, 'debito' => 0.0, 'credito' => 0.0, 'referencia' => ''],
            ];
        }
    }

    public function agregarLineaAsiento(): void
    {
        $primerCuenta = CuentaContable::where('permite_movimiento', true)->first();
        $this->lineasAsiento[] = [
            'cuenta_id' => $primerCuenta?->id ?? 1,
            'debito' => 0.0,
            'credito' => 0.0,
            'referencia' => '',
        ];
    }

    public function eliminarLineaAsiento(int $index): void
    {
        if (count($this->lineasAsiento) > 2) {
            unset($this->lineasAsiento[$index]);
            $this->lineasAsiento = array_values($this->lineasAsiento);
        }
    }

    public function getTotalesAsientoProperty(): array
    {
        $totalDebe = 0.00;
        $totalHaber = 0.00;

        foreach ($this->lineasAsiento as $linea) {
            $totalDebe += round((float) ($linea['debito'] ?? 0), 2);
            $totalHaber += round((float) ($linea['credito'] ?? 0), 2);
        }

        $diferencia = round(abs($totalDebe - $totalHaber), 2);
        $estaCuadrado = ($diferencia < 0.001) && ($totalDebe > 0);

        return [
            'total_debe' => round($totalDebe, 2),
            'total_haber' => round($totalHaber, 2),
            'diferencia' => $diferencia,
            'cuadrado' => $estaCuadrado,
        ];
    }

    public function guardarAsientoManual(ContabilidadAutomaticaService $contabilidadService): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('contabilidad.asientos'))) {
            abort(403, 'Acción denegada: no posee permisos para registrar asientos contables.');
        }

        $this->validate([
            'asientoFecha' => 'required|date',
            'asientoConcepto' => 'required|string|min:5|max:200',
            'asientoReferencia' => 'nullable|string|max:80',
            'lineasAsiento' => 'required|array|min:2',
            'lineasAsiento.*.cuenta_id' => 'required|exists:cuentas_contables,id',
            'lineasAsiento.*.debito' => 'required|numeric|min:0',
            'lineasAsiento.*.credito' => 'required|numeric|min:0',
        ]);

        $totales = $this->totalesAsiento;
        if (!$totales['cuadrado']) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => "El asiento no cumple con la partida doble. Diferencia: {$totales['diferencia']} Bs.",
            ]);
            return;
        }

        try {
            \App\Services\ServicioPeriodoFiscal::validarFechaAbierta($this->asientoFecha);
        } catch (\DomainException $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => $e->getMessage(),
            ]);
            return;
        }

        DB::transaction(function () use ($totales) {
            $correlativo = CorrelativoFiscal::obtenerSiguienteCorrelativo('ASIENTO_DIARIO');

            $comprobante = ComprobanteDiario::create([
                'numero_asiento' => $correlativo['numero_documento'],
                'fecha' => $this->asientoFecha,
                'concepto' => trim($this->asientoConcepto),
                'modulo_origen' => 'MANUAL',
                'documento_referencia' => trim($this->asientoReferencia) ?: 'ASIENTO-MANUAL',
                'total_debe' => $totales['total_debe'],
                'total_haber' => $totales['total_haber'],
                'estado' => 'APROBADO',
                'usuario_id' => Auth::id(),
            ]);

            foreach ($this->lineasAsiento as $linea) {
                $deb = round((float) $linea['debito'], 2);
                $cred = round((float) $linea['credito'], 2);

                if ($deb <= 0 && $cred <= 0) {
                    continue;
                }

                AsientoDetalle::create([
                    'comprobante_diario_id' => $comprobante->id,
                    'cuenta_contable_id' => (int) $linea['cuenta_id'],
                    'debito' => $deb,
                    'credito' => $cred,
                    'referencia_individual' => trim($linea['referencia'] ?? '') ?: $this->asientoConcepto,
                ]);
            }

            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'CONTABILIDAD',
                'accion' => 'ASIENTO_MANUAL_DIARIO',
                'tabla' => 'comprobantes_diario',
                'registro_id' => $comprobante->id,
                'datos_nuevos' => [
                    'numero' => $comprobante->numero_asiento,
                    'concepto' => $comprobante->concepto,
                    'total_debe' => $comprobante->total_debe,
                    'total_haber' => $comprobante->total_haber,
                ],
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'CLI/System',
            ]);

            $this->reset(['asientoConcepto', 'asientoReferencia']);
            $this->lineasAsiento = [];
            $this->iniciarLineasAsiento();
            $this->pestanaActiva = 'diario';

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "¡Asiento manual {$comprobante->numero_asiento} registrado y cuadrado correctamente!",
            ]);
        });
    }

    // --- CÁLCULO DE ESTADOS FINANCIEROS ---
    public function getBalanceComprobacionProperty(): array
    {
        $cuentas = CuentaContable::where('activo', true)
            ->where('permite_movimiento', true)
            ->orderBy('codigo')
            ->get();

        $filas = [];
        $totalDebe = 0.00;
        $totalHaber = 0.00;
        $totalSaldoDeudor = 0.00;
        $totalSaldoAcreedor = 0.00;

        foreach ($cuentas as $cta) {
            $sumas = DB::table('asientos_detalle')
                ->where('cuenta_contable_id', $cta->id)
                ->selectRaw('COALESCE(SUM(debito), 0) as total_debito, COALESCE(SUM(credito), 0) as total_credito')
                ->first();

            $debito = (float) ($sumas->total_debito ?? 0);
            $credito = (float) ($sumas->total_credito ?? 0);

            if ($debito <= 0 && $credito <= 0) {
                continue;
            }

            $saldoDeudor = 0.00;
            $saldoAcreedor = 0.00;

            if ($debito >= $credito) {
                $saldoDeudor = round($debito - $credito, 2);
            } else {
                $saldoAcreedor = round($credito - $debito, 2);
            }

            $totalDebe += $debito;
            $totalHaber += $credito;
            $totalSaldoDeudor += $saldoDeudor;
            $totalSaldoAcreedor += $saldoAcreedor;

            $filas[] = [
                'codigo' => $cta->codigo,
                'nombre' => $cta->nombre,
                'tipo' => $cta->tipo,
                'debito' => $debito,
                'credito' => $credito,
                'saldo_deudor' => $saldoDeudor,
                'saldo_acreedor' => $saldoAcreedor,
            ];
        }

        return [
            'filas' => $filas,
            'total_debe' => round($totalDebe, 2),
            'total_haber' => round($totalHaber, 2),
            'total_saldo_deudor' => round($totalSaldoDeudor, 2),
            'total_saldo_acreedor' => round($totalSaldoAcreedor, 2),
        ];
    }

    public function getEstadoResultadosProperty(): array
    {
        // Ingresos (clase 4)
        $cuentasIngresos = CuentaContable::where('tipo', 'INGRESO')->pluck('id');
        $sumasIngresos = DB::table('asientos_detalle')
            ->whereIn('cuenta_contable_id', $cuentasIngresos)
            ->selectRaw('COALESCE(SUM(credito), 0) - COALESCE(SUM(debito), 0) as saldo')
            ->first();
        $totalIngresos = max(0.0, (float) ($sumasIngresos->saldo ?? 0));

        // Gastos y Costos (clase 5)
        $cuentasGastos = CuentaContable::where('tipo', 'GASTO')->pluck('id');
        $sumasGastos = DB::table('asientos_detalle')
            ->whereIn('cuenta_contable_id', $cuentasGastos)
            ->selectRaw('COALESCE(SUM(debito), 0) - COALESCE(SUM(credito), 0) as saldo')
            ->first();
        $totalGastos = max(0.0, (float) ($sumasGastos->saldo ?? 0));

        $utilidadNeta = round($totalIngresos - $totalGastos, 2);

        return [
            'total_ingresos' => round($totalIngresos, 2),
            'total_gastos' => round($totalGastos, 2),
            'utilidad_neta' => $utilidadNeta,
            'es_ganancia' => $utilidadNeta >= 0,
        ];
    }

    public function getBalanceGeneralProperty(): array
    {
        // 1. Activos (clase 1)
        $cuentasActivo = CuentaContable::where('tipo', 'ACTIVO')->pluck('id');
        $sumasActivo = DB::table('asientos_detalle')
            ->whereIn('cuenta_contable_id', $cuentasActivo)
            ->selectRaw('COALESCE(SUM(debito), 0) - COALESCE(SUM(credito), 0) as saldo')
            ->first();
        $totalActivos = round((float) ($sumasActivo->saldo ?? 0), 2);

        // 2. Pasivos (clase 2)
        $cuentasPasivo = CuentaContable::where('tipo', 'PASIVO')->pluck('id');
        $sumasPasivo = DB::table('asientos_detalle')
            ->whereIn('cuenta_contable_id', $cuentasPasivo)
            ->selectRaw('COALESCE(SUM(credito), 0) - COALESCE(SUM(debito), 0) as saldo')
            ->first();
        $totalPasivos = round((float) ($sumasPasivo->saldo ?? 0), 2);

        // 3. Patrimonio (clase 3)
        $cuentasPatrimonio = CuentaContable::where('tipo', 'PATRIMONIO')->pluck('id');
        $sumasPatrimonio = DB::table('asientos_detalle')
            ->whereIn('cuenta_contable_id', $cuentasPatrimonio)
            ->selectRaw('COALESCE(SUM(credito), 0) - COALESCE(SUM(debito), 0) as saldo')
            ->first();
        $totalPatrimonioBase = round((float) ($sumasPatrimonio->saldo ?? 0), 2);

        // Incorporar resultado del ejercicio en patrimonio
        $pnl = $this->estadoResultados;
        $utilidadPeriodo = (float) $pnl['utilidad_neta'];
        $totalPatrimonioTotal = round($totalPatrimonioBase + $utilidadPeriodo, 2);

        $totalPasivoMasPatrimonio = round($totalPasivos + $totalPatrimonioTotal, 2);
        $diferencia = round(abs($totalActivos - $totalPasivoMasPatrimonio), 2);

        return [
            'total_activos' => $totalActivos,
            'total_pasivos' => $totalPasivos,
            'patrimonio_base' => $totalPatrimonioBase,
            'utilidad_ejercicio' => $utilidadPeriodo,
            'total_patrimonio' => $totalPatrimonioTotal,
            'total_pasivo_mas_patrimonio' => $totalPasivoMasPatrimonio,
            'cuadrado' => $diferencia < 0.01,
            'diferencia' => $diferencia,
        ];
    }

    // --- EXPORTACIÓN CSV ---
    public function exportarCsv(string $tipo): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"reporte_contable_{$tipo}_" . date('Ymd_His') . ".csv\"",
        ];

        return response()->stream(function () use ($tipo) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 para Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            if ($tipo === 'comprobacion') {
                fputcsv($handle, ['Codigo', 'Cuenta Contable', 'Tipo', 'Debito (Bs)', 'Credito (Bs)', 'Saldo Deudor (Bs)', 'Saldo Acreedor (Bs)']);
                $bc = $this->balanceComprobacion;
                foreach ($bc['filas'] as $f) {
                    fputcsv($handle, [$f['codigo'], $f['nombre'], $f['tipo'], $f['debito'], $f['credito'], $f['saldo_deudor'], $f['saldo_acreedor']]);
                }
                fputcsv($handle, ['TOTALES', '', '', $bc['total_debe'], $bc['total_haber'], $bc['total_saldo_deudor'], $bc['total_saldo_acreedor']]);
            } elseif ($tipo === 'resultados') {
                fputcsv($handle, ['Rubro', 'Monto (Bs)']);
                $er = $this->estadoResultados;
                fputcsv($handle, ['Ingresos Operacionales', $er['total_ingresos']]);
                fputcsv($handle, ['Costos y Gastos Operacionales', $er['total_gastos']]);
                fputcsv($handle, ['Utilidad Neta del Ejercicio', $er['utilidad_neta']]);
            } elseif ($tipo === 'balance_general') {
                fputcsv($handle, ['Concepto', 'Monto (Bs)']);
                $bg = $this->balanceGeneral;
                fputcsv($handle, ['TOTAL ACTIVOS', $bg['total_activos']]);
                fputcsv($handle, ['TOTAL PASIVOS', $bg['total_pasivos']]);
                fputcsv($handle, ['PATRIMONIO BASE', $bg['patrimonio_base']]);
                fputcsv($handle, ['RESULTADO DEL EJERCICIO', $bg['utilidad_ejercicio']]);
                fputcsv($handle, ['TOTAL PASIVO + PATRIMONIO', $bg['total_pasivo_mas_patrimonio']]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    public function render()
    {
        // 1. Cuentas Contables con proyecciones explícitas
        $queryCuentas = CuentaContable::select([
                'id', 'codigo', 'nombre', 'tipo', 'nivel', 
                'cuenta_padre_id', 'permite_movimiento', 'activo'
            ])
            ->with(['subcuentas:id,codigo,nombre,tipo,nivel,cuenta_padre_id,permite_movimiento,activo']);
        if (trim($this->busquedaCuenta) !== '') {
            $queryCuentas->where(function ($q) {
                $q->whereLike('codigo', $this->busquedaCuenta . '%', caseSensitive: false)
                  ->orWhereLike('nombre', '%' . $this->busquedaCuenta . '%', caseSensitive: false);
            });
        }

        // 2. Comprobantes Diario optimizados
        $queryDiario = ComprobanteDiario::select([
                'id', 'numero_asiento', 'fecha', 'concepto', 
                'documento_referencia', 'total_debe', 'total_haber', 'usuario_id'
            ])
            ->with([
                'detalles:id,comprobante_diario_id,cuenta_contable_id,debito,credito,referencia_individual',
                'detalles.cuenta:id,codigo,nombre',
                'usuario:id,nombre',
            ])->latest('fecha');
        if (trim($this->busquedaAsiento) !== '') {
            $queryDiario->where(function ($q) {
                $q->whereLike('numero_asiento', '%' . $this->busquedaAsiento . '%', caseSensitive: false)
                  ->orWhereLike('concepto', '%' . $this->busquedaAsiento . '%', caseSensitive: false)
                  ->orWhereLike('documento_referencia', '%' . $this->busquedaAsiento . '%', caseSensitive: false);
            });
        }

        // 3. Auditoría con proyecciones
        $queryAuditoria = BitacoraAuditoria::select(['id', 'usuario_id', 'modulo', 'modulo_id', 'accion', 'tabla', 'registro_id', 'created_at'])
            ->with('usuario:id,nombre,email')
            ->latest('id');

        return view('livewire.admin.gestion-contabilidad', [
            'cuentas' => $queryCuentas->orderBy('codigo')->get(),
            'cuentasAuxiliares' => CuentaContable::select(['id', 'codigo', 'nombre', 'tipo', 'permite_movimiento', 'activo'])->where('permite_movimiento', true)->where('activo', true)->orderBy('codigo')->get(),
            'comprobantes' => $queryDiario->paginate(10),
            'comprobanteActual' => $this->comprobanteSeleccionadoId ? ComprobanteDiario::select(['id', 'numero_asiento', 'fecha', 'concepto', 'documento_referencia', 'total_debe', 'total_haber', 'usuario_id'])->with(['detalles:id,comprobante_diario_id,cuenta_contable_id,debito,credito,referencia_individual', 'detalles.cuenta:id,codigo,nombre', 'usuario:id,nombre'])->find($this->comprobanteSeleccionadoId) : null,
            'bitacoras' => $queryAuditoria->paginate(12),
            'totalesAsiento' => $this->totalesAsiento,
            'balanceComprobacion' => $this->pestanaActiva === 'estados' ? $this->balanceComprobacion : [],
            'estadoResultados' => $this->pestanaActiva === 'estados' ? $this->estadoResultados : [],
            'balanceGeneral' => $this->pestanaActiva === 'estados' ? $this->balanceGeneral : [],
        ]);
    }
}
