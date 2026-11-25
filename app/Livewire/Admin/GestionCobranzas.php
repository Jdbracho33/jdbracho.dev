<?php

namespace App\Livewire\Admin;

use App\Models\Cliente;
use App\Models\CuentaPorCobrar;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Services\ServicioCobranzas;
use Exception;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GestionCobranzas extends Component
{
    use WithPagination;

    public string $pestanaActiva = 'cxc'; // 'cxc', 'antiguedad', 'estado_cuenta'

    public string $busqueda = '';
    public ?int $filtroClienteId = null;
    public string $filtroEstado = '';

    // Modal de Abono de Cliente
    public bool $mostrarModalCobro = false;
    #[Locked]
    public ?int $cxcSeleccionadaId = null;
    public float $montoAbono = 0.0;
    public string $monedaAbono = 'USD'; // 'USD' o 'BS'
    public float $tasaCambioActual = 36.50;
    public int $metodoPagoCobroId = 1;
    public string $referenciaCobro = '';
    public ?string $notasCobro = null;

    // Modal / Vista de Estado de Cuenta de Cliente
    #[Locked]
    public ?int $clienteEstadoCuentaId = null;
    public array $datosEstadoCuenta = [];

    protected function rules(): array
    {
        return [
            'cxcSeleccionadaId' => 'required|exists:cuentas_por_cobrar,id',
            'montoAbono' => 'required|numeric|min:0.01',
            'monedaAbono' => 'required|in:USD,BS',
            'tasaCambioActual' => 'required|numeric|min:0.0001',
            'metodoPagoCobroId' => 'required|exists:metodos_pago,id',
            'referenciaCobro' => 'nullable|string|max:80',
        ];
    }

    public function mount(): void
    {
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('ventas.revisar')) {
            $this->redirectRoute('pos', navigate: true);
        }

        $monedaRef = Moneda::where('es_moneda_base', false)->where('activo', true)->first();
        if ($monedaRef && $monedaRef->tasa_cambio > 0) {
            $this->tasaCambioActual = (float) $monedaRef->tasa_cambio;
        }

        $primerMetodo = MetodoPago::where('activo', true)->first();
        if ($primerMetodo) {
            $this->metodoPagoCobroId = $primerMetodo->id;
        }
    }

    public function cambiarPestana(string $pestana): void
    {
        $this->pestanaActiva = in_array($pestana, ['cxc', 'antiguedad', 'estado_cuenta']) ? $pestana : 'cxc';
        $this->resetPage();
    }

    public function abrirModalCobro(int $cxcId): void
    {
        $cxc = CuentaPorCobrar::with(['factura', 'cliente'])->findOrFail($cxcId);
        $this->cxcSeleccionadaId = $cxc->id;
        $tasa = max(0.0001, (float) ($cxc->factura?->tasa_cambio ?? $this->tasaCambioActual));

        // Por defecto sugerir el monto restante convertido a la moneda del modal
        if ($this->monedaAbono === 'USD') {
            $this->montoAbono = round((float) $cxc->monto_restante / $tasa, 2);
        } else {
            $this->montoAbono = (float) $cxc->monto_restante;
        }

        $this->referenciaCobro = '';
        $this->notasCobro = null;
        $this->mostrarModalCobro = true;
    }

    public function updatedMonedaAbono($value): void
    {
        if ($this->cxcSeleccionadaId) {
            $cxc = CuentaPorCobrar::with('factura')->find($this->cxcSeleccionadaId);
            if ($cxc) {
                $tasa = max(0.0001, $this->tasaCambioActual);
                if ($value === 'USD') {
                    $this->montoAbono = round((float) $cxc->monto_restante / $tasa, 2);
                } else {
                    $this->montoAbono = (float) $cxc->monto_restante;
                }
            }
        }
    }

    public function getCalculoDiferencialProperty(): array
    {
        if (!$this->cxcSeleccionadaId) {
            return ['diferencial' => 0.0, 'monto_bs' => 0.0, 'tipo' => 'neutro'];
        }

        $cxc = CuentaPorCobrar::with('factura')->find($this->cxcSeleccionadaId);
        if (!$cxc || !$cxc->factura) {
            return ['diferencial' => 0.0, 'monto_bs' => $this->montoAbono, 'tipo' => 'neutro'];
        }

        $tasaOriginal = (float) $cxc->factura->tasa_cambio;
        $tasaActual = max(0.0001, (float) $this->tasaCambioActual);

        if ($this->monedaAbono === 'USD') {
            $montoBsIngreso = round($this->montoAbono * $tasaActual, 2);
            $montoBsOriginal = round($this->montoAbono * $tasaOriginal, 2);
            $diferencial = round($montoBsIngreso - $montoBsOriginal, 2);
        } else {
            $montoBsIngreso = $this->montoAbono;
            $diferencial = 0.00;
        }

        return [
            'diferencial' => $diferencial,
            'monto_bs' => $montoBsIngreso,
            'tipo' => $diferencial > 0 ? 'ganancia' : ($diferencial < 0 ? 'perdida' : 'neutro'),
            'tasa_factura' => $tasaOriginal,
        ];
    }

    public function procesarCobro(ServicioCobranzas $servicioCobranzas): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('ventas.modificar') && !$usuario->tienePermiso('ventas.revisar'))) {
            abort(403, 'No posee autorización para procesar abonos o cobros de clientes.');
        }

        $this->validate();

        try {
            $servicioCobranzas->registrarAbonoCliente(
                $this->cxcSeleccionadaId,
                $this->montoAbono,
                $this->monedaAbono,
                $this->tasaCambioActual,
                $this->metodoPagoCobroId,
                $this->referenciaCobro ?: 'COBRO-DIRECTO',
                Auth::id(),
                $this->notasCobro
            );

            $this->mostrarModalCobro = false;
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => 'Abono procesado exitosamente con asiento contable y cálculo de diferencial cambiario.',
            ]);
        } catch (Exception $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al procesar el cobro: ' . $e->getMessage(),
            ]);
        }
    }

    public function verEstadoCuenta(int $clienteId, ServicioCobranzas $servicioCobranzas): void
    {
        $this->clienteEstadoCuentaId = $clienteId;
        $this->datosEstadoCuenta = $servicioCobranzas->obtenerEstadoCuentaCliente($clienteId);
        $this->pestanaActiva = 'estado_cuenta';
    }

    public function render(ServicioCobranzas $servicioCobranzas)
    {
        // 1. Cuentas por Cobrar con proyecciones optimizadas
        $queryCxC = CuentaPorCobrar::select([
                'id', 'cliente_id', 'factura_id', 'monto_total', 
                'monto_abonado', 'monto_restante', 'fecha_emision', 
                'fecha_vencimiento', 'estado_id', 'estado'
            ])
            ->with([
                'cliente:id,nombre_razon_social,numero_documento,telefono,dias_credito',
                'factura:id,numero_factura,fecha_emision,total_neto_moneda_base,total_neto_moneda_referencia',
                'abonos:id,cuenta_por_cobrar_id,metodo_pago_id,moneda_id,monto,fecha,referencia',
                'abonos.metodoPago:id,nombre',
            ]);
        if ($this->filtroClienteId) {
            $queryCxC->where('cliente_id', $this->filtroClienteId);
        }
        if ($this->filtroEstado) {
            $queryCxC->where('estado', $this->filtroEstado);
        }
        if (trim($this->busqueda) !== '') {
            $term = '%' . trim($this->busqueda) . '%';
            $queryCxC->where(function ($q) use ($term) {
                $q->whereHas('cliente', function ($qc) use ($term) {
                    $qc->whereLike('nombre_razon_social', $term, caseSensitive: false)
                       ->orWhereLike('numero_documento', $term, caseSensitive: false);
                })->orWhereHas('factura', function ($qf) use ($term) {
                    $qf->whereLike('numero_factura', $term, caseSensitive: false)
                       ->orWhereLike('numero_control_fiscal', $term, caseSensitive: false);
                });
            });
        }

        $reporteAntiguedad = ($this->pestanaActiva === 'antiguedad') 
            ? $servicioCobranzas->obtenerReporteAntiguedadSaldos() 
            : [];

        return view('livewire.admin.gestion-cobranzas', [
            'cuentasPorCobrar' => $this->pestanaActiva === 'cxc' ? $queryCxC->latest('fecha_vencimiento')->paginate(10) : collect(),
            'clientes' => Cliente::select(['id', 'nombre_razon_social', 'numero_documento', 'telefono', 'dias_credito', 'activo'])->where('activo', true)->orderBy('nombre_razon_social')->get(),
            'metodosPago' => MetodoPago::select(['id', 'nombre', 'codigo', 'activo'])->where('activo', true)->get(),
            'reporteAntiguedad' => $reporteAntiguedad,
            'calculoDiferencial' => $this->calculoDiferencial,
        ]);
    }
}
