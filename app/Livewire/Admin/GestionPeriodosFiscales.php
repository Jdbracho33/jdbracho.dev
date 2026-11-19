<?php

namespace App\Livewire\Admin;

use App\Models\Caja;
use App\Models\ComprobanteDiario;
use App\Models\PeriodoFiscal;
use App\Models\Usuario;
use App\Services\ServicioPeriodoFiscal;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GestionPeriodosFiscales extends Component
{
    public int $anioSeleccionado = 2026;

    // Modal de Cierre de Período
    public bool $mostrarModalCierre = false;
    #[Locked]
    public ?int $mesCierre = null;
    public string $observacionesCierre = '';

    // Modal de Reapertura (Exclusivo Super Administrador)
    public bool $mostrarModalReapertura = false;
    #[Locked]
    public ?int $mesReapertura = null;
    public string $motivoReapertura = '';

    public function mount(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();

        // Acceso para Contador, Administrador y Super Administrador
        $puedeAcceder = $usuario && (
            $usuario->esSuperAdmin()
            || $usuario->tieneRol('Administrador')
            || $usuario->tieneRol('Contador')
            || $usuario->tienePermiso('contabilidad.cerrar_periodo')
            || $usuario->tienePermiso('contabilidad.revisar')
        );

        if (!$puedeAcceder) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        $this->anioSeleccionado = (int) now()->year;
    }

    public function cambiarAnio(int $anio): void
    {
        $this->anioSeleccionado = $anio;
    }

    public function abrirModalCierre(int $mes): void
    {
        $this->mesCierre = $mes;
        $this->observacionesCierre = '';
        $this->mostrarModalCierre = true;
    }

    public function cerrarModalCierre(): void
    {
        $this->mostrarModalCierre = false;
        $this->mesCierre = null;
        $this->observacionesCierre = '';
    }

    /**
     * Ejecuta el cierre fiscal del mes seleccionado con pre-validaciones
     */
    public function ejecutarCierre(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tieneRol('Contador') && !$usuario->tienePermiso('contabilidad.cerrar_periodo'))) {
            abort(403, 'No posee autorización para ejecutar cierres de períodos fiscales.');
        }

        if (!$this->mesCierre) {
            return;
        }

        // 1. Pre-validación: Comprobar que no existan asientos contables descuadrados en este período
        try {
            if (Schema::hasTable('comprobantes_diario')) {
                $asientosDescuadrados = ComprobanteDiario::whereYear('fecha', $this->anioSeleccionado)
                    ->whereMonth('fecha', $this->mesCierre)
                    ->whereRaw('ABS(total_debe - total_haber) > 0.01')
                    ->count();

                if ($asientosDescuadrados > 0) {
                    $this->dispatch('alerta', [
                        'tipo' => 'error',
                        'mensaje' => "Bloqueo Contable: Existen {$asientosDescuadrados} comprobantes descuadrados en este período. Debe cuadrar el libro diario antes de cerrar.",
                    ]);
                    return;
                }
            }
        } catch (\Throwable $e) {
            // Tolerante si la tabla aún se está sincronizando
        }

        try {
            ServicioPeriodoFiscal::cerrarPeriodo(
                $this->anioSeleccionado,
                $this->mesCierre,
                Auth::id(),
                $this->observacionesCierre ?: 'Cierre contable mensual ordinario.'
            );

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Período fiscal {$this->mesCierre}/{$this->anioSeleccionado} CERRADO exitosamente. Quedan bloqueadas nuevas transacciones.",
            ]);

            $this->cerrarModalCierre();
        } catch (DomainException $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => $e->getMessage(),
            ]);
        }
    }

    public function abrirModalReapertura(int $mes): void
    {
        if (!Auth::user()->esSuperAdmin()) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Únicamente el Super Administrador supremo posee autorización para reabrir un período cerrado.',
            ]);
            return;
        }

        $this->mesReapertura = $mes;
        $this->motivoReapertura = '';
        $this->mostrarModalReapertura = true;
    }

    public function cerrarModalReapertura(): void
    {
        $this->mostrarModalReapertura = false;
        $this->mesReapertura = null;
        $this->motivoReapertura = '';
    }

    /**
     * Ejecuta la reapertura excepcional de un período cerrado (Solo Super Admin)
     */
    public function ejecutarReapertura(): void
    {
        if (!Auth::user()?->esSuperAdmin()) {
            abort(403, 'Acceso denegado: Únicamente el Super Administrador posee autorización para reabrir un período cerrado.');
        }

        if (!$this->mesReapertura) {
            return;
        }

        if (trim($this->motivoReapertura) === '') {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'Debe indicar un motivo justificado para la reapertura del período.',
            ]);
            return;
        }

        try {
            ServicioPeriodoFiscal::reabrirPeriodo(
                $this->anioSeleccionado,
                $this->mesReapertura,
                Auth::id(),
                $this->motivoReapertura
            );

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Período {$this->mesReapertura}/{$this->anioSeleccionado} REABIERTO bajo registro de auditoría forense.",
            ]);

            $this->cerrarModalReapertura();
        } catch (DomainException $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => $e->getMessage(),
            ]);
        }
    }

    public function render()
    {
        $periodosRegistrados = PeriodoFiscal::with('cerradoPor')
            ->where('anio', $this->anioSeleccionado)
            ->get()
            ->keyBy('mes');

        $meses = [];
        for ($m = 1; $m <= 12; $m++) {
            $fechaMes = Carbon::create($this->anioSeleccionado, $m, 1);
            $nombreMes = ucfirst($fechaMes->translatedFormat('F'));
            $periodo = $periodosRegistrados->get($m);

            $meses[$m] = [
                'numero' => $m,
                'nombre' => $nombreMes,
                'estado' => $periodo ? $periodo->estado : PeriodoFiscal::ESTADO_ABIERTO,
                'es_cerrado' => $periodo ? $periodo->esCerrado() : false,
                'fecha_cierre' => $periodo?->fecha_cierre,
                'cerrado_por' => $periodo?->cerradoPor?->nombre,
                'observaciones' => $periodo?->observaciones,
            ];
        }

        return view('livewire.admin.gestion-periodos-fiscales', [
            'meses' => $meses,
            'aniosDisponibles' => [2025, 2026, 2027, 2028],
            'esSuperAdmin' => Auth::user()->esSuperAdmin(),
        ]);
    }
}
