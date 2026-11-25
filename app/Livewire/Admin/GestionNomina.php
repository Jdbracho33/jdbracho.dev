<?php

namespace App\Livewire\Admin;

use App\Models\Cargo;
use App\Models\ConceptoNomina;
use App\Models\Departamento;
use App\Models\DetalleNomina;
use App\Models\Empleado;
use App\Models\Nomina;
use App\Services\ServicioNomina;
use Exception;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GestionNomina extends Component
{
    use WithPagination;

    public string $pestana = 'empleados'; // 'empleados', 'liquidar', 'historial'
    public string $busqueda = '';
    public bool $mostrarModal = false;
    #[Locked]
    public ?int $empleadoIdEdicion = null;

    // Campos de Ficha de Empleado
    #[Rule('required|min:3|max:80', message: 'Nombres obligatorios')]
    public string $nombres = '';

    #[Rule('required|min:3|max:80', message: 'Apellidos obligatorios')]
    public string $apellidos = '';

    #[Rule('required|max:30', message: 'Número de documento obligatorio')]
    public string $numero_documento = '';

    public string $email = '';
    public string $telefono = '';

    #[Rule('required|exists:cargos,id', message: 'Seleccione un cargo')]
    public int $cargo_id = 1;

    public float $salario_base = 350.00;
    public string $frecuencia_pago = 'QUINCENAL';
    public string $estado = 'ACTIVO';

    // Campos para Liquidación Operativa de Nómina
    public string $codigo_periodo = '';
    public string $descripcion_periodo = '';
    public string $frecuencia_periodo = 'QUINCENAL';
    public string $fecha_inicio_periodo = '';
    public string $fecha_fin_periodo = '';
    public float $cestaticket_mensual = 1400.00;
    public array $empleadosSeleccionados = [];
    public array $horasExtras = []; // [empleado_id => float]

    // Modal de Recibo Individual Imprimible
    public bool $mostrarModalRecibo = false;
    public array $datosRecibo = [];

    public function mount(): void
    {
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('nomina.revisar')) {
            $this->redirectRoute('pos', navigate: true);
        }

        $primerCargo = Cargo::first();
        if ($primerCargo) {
            $this->cargo_id = $primerCargo->id;
            $this->salario_base = (float) $primerCargo->salario_base_mensual;
        }

        $this->inicializarPeriodo();
    }

    public function inicializarPeriodo(): void
    {
        $mes = now()->format('m');
        $ano = now()->format('Y');
        $dia = (int) now()->format('d');

        if ($dia <= 15) {
            $this->codigo_periodo = "NOM-{$ano}-{$mes}-1Q";
            $this->descripcion_periodo = "Primera Quincena de " . now()->locale('es')->monthName . " {$ano}";
            $this->fecha_inicio_periodo = now()->startOfMonth()->toDateString();
            $this->fecha_fin_periodo = now()->startOfMonth()->addDays(14)->toDateString();
        } else {
            $this->codigo_periodo = "NOM-{$ano}-{$mes}-2Q";
            $this->descripcion_periodo = "Segunda Quincena de " . now()->locale('es')->monthName . " {$ano}";
            $this->fecha_inicio_periodo = now()->startOfMonth()->addDays(15)->toDateString();
            $this->fecha_fin_periodo = now()->endOfMonth()->toDateString();
        }

        $this->empleadosSeleccionados = Empleado::where('estado', 'ACTIVO')->pluck('id')->toArray();
    }

    public function cambiarPestana(string $nuevaPestana): void
    {
        $this->pestana = in_array($nuevaPestana, ['empleados', 'liquidar', 'historial']) ? $nuevaPestana : 'empleados';
        $this->resetPage();
    }

    public function seleccionarTodos(): void
    {
        $todos = Empleado::where('estado', 'ACTIVO')->pluck('id')->toArray();
        if (count($this->empleadosSeleccionados) === count($todos)) {
            $this->empleadosSeleccionados = [];
        } else {
            $this->empleadosSeleccionados = $todos;
        }
    }

    public function abrirModalCrear(): void
    {
        $this->reset(['nombres', 'apellidos', 'email', 'telefono', 'empleadoIdEdicion']);
        do {
            $docSugerido = 'V-' . rand(10000000, 30000000);
        } while (Empleado::where('numero_documento', $docSugerido)->exists());
        $this->numero_documento = $docSugerido;

        $this->salario_base = 350.00;
        $this->frecuencia_pago = 'QUINCENAL';
        $this->estado = 'ACTIVO';
        $this->mostrarModal = true;
    }

    public function abrirModalEditar(int $id): void
    {
        $emp = Empleado::findOrFail($id);
        $this->empleadoIdEdicion = $emp->id;
        $this->nombres = $emp->nombres;
        $this->apellidos = $emp->apellidos;
        $this->numero_documento = $emp->numero_documento;
        $this->email = $emp->email ?? '';
        $this->telefono = $emp->telefono ?? '';
        $this->cargo_id = $emp->cargo_id;
        $this->salario_base = (float) $emp->salario_base;
        $this->frecuencia_pago = $emp->frecuencia_pago;
        $this->estado = $emp->estado;
        $this->mostrarModal = true;
    }

    public function guardarEmpleado(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('nomina.modificar') && !$usuario->tienePermiso('nomina.crear'))) {
            abort(403, 'Acción denegada: no posee permisos para gestionar empleados.');
        }

        if ($this->empleadoIdEdicion) {
            $this->validate([
                'nombres' => 'required|min:3|max:80',
                'apellidos' => 'required|min:3|max:80',
                'numero_documento' => 'required|max:30|unique:empleados,numero_documento,' . $this->empleadoIdEdicion,
                'cargo_id' => 'required|exists:cargos,id',
            ]);

            $emp = Empleado::findOrFail($this->empleadoIdEdicion);
            $emp->update([
                'nombres' => $this->nombres,
                'apellidos' => $this->apellidos,
                'numero_documento' => $this->numero_documento,
                'email' => $this->email ?: null,
                'telefono' => $this->telefono ?: null,
                'cargo_id' => $this->cargo_id,
                'salario_base' => $this->salario_base,
                'frecuencia_pago' => $this->frecuencia_pago,
                'estado' => $this->estado,
            ]);
            $mensaje = "Ficha de empleado '{$emp->nombre_completo}' actualizada.";
        } else {
            $this->validate([
                'nombres' => 'required|min:3|max:80',
                'apellidos' => 'required|min:3|max:80',
                'numero_documento' => 'required|max:30|unique:empleados,numero_documento',
                'cargo_id' => 'required|exists:cargos,id',
            ]);

            $emp = Empleado::create([
                'nombres' => $this->nombres,
                'apellidos' => $this->apellidos,
                'tipo_documento' => 'V',
                'numero_documento' => $this->numero_documento,
                'email' => $this->email ?: null,
                'telefono' => $this->telefono ?: null,
                'cargo_id' => $this->cargo_id,
                'salario_base' => $this->salario_base,
                'frecuencia_pago' => $this->frecuencia_pago,
                'fecha_ingreso' => now()->toDateString(),
                'estado' => 'ACTIVO',
            ]);
            $mensaje = "Nuevo empleado '{$emp->nombre_completo}' registrado en nómina.";
        }

        $this->mostrarModal = false;
        $this->dispatch('alerta', ['tipo' => 'success', 'mensaje' => $mensaje]);
    }

    public function liquidarNomina(ServicioNomina $servicioNomina): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('nomina.crear'))) {
            abort(403, 'Acción denegada: no posee permisos para liquidar nómina.');
        }

        $this->validate([
            'codigo_periodo' => 'required|string|max:40',
            'descripcion_periodo' => 'required|string|max:160',
            'fecha_inicio_periodo' => 'required|date',
            'fecha_fin_periodo' => 'required|date|after_or_equal:fecha_inicio_periodo',
            'empleadosSeleccionados' => 'required|array|min:1',
            'cestaticket_mensual' => 'required|numeric|min:0',
        ]);

        try {
            $nomina = $servicioNomina->liquidarPeriodoNomina(
                trim($this->codigo_periodo),
                trim($this->descripcion_periodo),
                $this->frecuencia_periodo,
                $this->fecha_inicio_periodo,
                $this->fecha_fin_periodo,
                $this->empleadosSeleccionados,
                Auth::id(),
                [
                    'cestaticket_mensual' => $this->cestaticket_mensual,
                    'horas_extras' => $this->horasExtras,
                    'estado' => 'PAGADA',
                ]
            );

            $this->pestana = 'historial';
            $this->inicializarPeriodo();

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "¡Nómina {$nomina->codigo_periodo} liquidada con éxito! Asiento contable generado.",
            ]);
        } catch (Exception $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al liquidar nómina: ' . $e->getMessage(),
            ]);
        }
    }

    public function verRecibo(int $empleadoId, int $nominaId, ServicioNomina $servicioNomina): void
    {
        try {
            $this->datosRecibo = $servicioNomina->generarReciboPago($empleadoId, $nominaId);
            $this->mostrarModalRecibo = true;
        } catch (Exception $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No se pudo generar el recibo de pago: ' . $e->getMessage(),
            ]);
        }
    }

    public function cerrarRecibo(): void
    {
        $this->mostrarModalRecibo = false;
        $this->datosRecibo = [];
    }

    public function render()
    {
        $queryEmpleados = Empleado::with(['cargo.departamento']);
        if (trim($this->busqueda) !== '') {
            $queryEmpleados->where(function ($q) {
                $q->whereLike('nombres', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereLike('apellidos', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereLike('numero_documento', '%' . $this->busqueda . '%', caseSensitive: false);
            });
        }

        $queryNominas = Nomina::with(['usuario', 'detalles.empleado']);

        return view('livewire.admin.gestion-nomina', [
            'empleados' => $queryEmpleados->orderBy('id', 'desc')->paginate(10),
            'nominas' => $this->pestana === 'historial' ? $queryNominas->latest('fecha_fin')->paginate(10) : collect(),
            'cargos' => Cargo::with('departamento')->get(),
            'conceptos' => ConceptoNomina::where('activo', true)->get(),
            'empleadosParaLiquidar' => Empleado::with('cargo')->where('estado', 'ACTIVO')->get(),
        ]);
    }
}
