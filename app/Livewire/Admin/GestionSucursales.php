<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Caja;
use App\Models\Deposito;
use App\Models\InventarioDeposito;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Manejo de Sucursales & Tiendas - ERP')]
class GestionSucursales extends Component
{
    use WithPagination;

    public string $busqueda = '';
    public int $porPagina = 12;

    // Estado de Modales
    public bool $mostrarModal = false;
    public bool $mostrarModalDetalle = false;

    // Formulario de Sucursal
    #[Locked]
    public ?int $sucursalIdEdicion = null;
    public string $codigo = '';
    public string $nombre = '';
    public string $ubicacion = '';
    public string $telefono = '';
    public string $direccion = '';
    public string $ciudad = '';
    public bool $es_principal = false;
    public bool $es_sucursal = true;
    public bool $activo = true;

    // Ficha de Detalle
    #[Locked]
    public ?int $sucursalDetalleId = null;
    public ?Deposito $sucursalDetalle = null;
    public int $totalSkusDetalle = 0;
    public float $totalUnidadesDetalle = 0.0;

    // Mensajes de Alerta
    public ?string $mensajeExito = null;
    public ?string $mensajeError = null;

    protected function rules(): array
    {
        $reglaCodigo = 'required|string|max:30';
        if ($this->sucursalIdEdicion) {
            $reglaCodigo .= '|unique:depositos,codigo,' . $this->sucursalIdEdicion;
        } else {
            $reglaCodigo .= '|unique:depositos,codigo';
        }

        return [
            'codigo' => $reglaCodigo,
            'nombre' => 'required|string|min:3|max:100',
            'ciudad' => 'nullable|string|max:100',
            'direccion' => 'nullable|string|max:255',
            'telefono' => 'nullable|string|max:50',
            'ubicacion' => 'nullable|string|max:150',
            'es_principal' => 'boolean',
            'es_sucursal' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    protected $messages = [
        'codigo.required' => 'El código de la sucursal es obligatorio.',
        'codigo.unique' => 'Este código ya está asignado a otra sucursal.',
        'nombre.required' => 'El nombre de la sucursal o tienda es obligatorio.',
        'nombre.min' => 'El nombre debe tener al menos 3 caracteres.',
    ];

    public function mount(): void
    {
        $usuario = Auth::user();
        if ($usuario && !$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('inventario.revisar') && !$usuario->tienePermiso('sistema.configurar')) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    /**
     * Seleccionar la sucursal indicada como la sucursal activa de operación del usuario.
     * Esta sucursal pasará a ser la primera opción en pantalla y se utilizará en el POS y ventas.
     */
    public function seleccionarComoMiSucursal(int $id): void
    {
        $usuario = Auth::user();
        if (!$usuario) {
            $this->mensajeError = 'Debes iniciar sesión para seleccionar una sucursal activa.';
            return;
        }

        $sucursal = Deposito::find($id);
        if (!$sucursal) {
            $this->mensajeError = 'La sucursal seleccionada no existe en el sistema.';
            return;
        }

        if (!$sucursal->activo) {
            $this->mensajeError = "No puedes seleccionar '{$sucursal->nombre}' porque está inactiva. Actívala primero.";
            return;
        }

        $usuario->establecerSucursalActiva($sucursal->id);

        try {
            BitacoraAuditoria::registrar(
                modulo: 'SUCURSALES',
                accion: 'SELECCION_ACTIVA',
                tabla: 'depositos',
                registroId: $sucursal->id,
                descripcion: "Sucursal activa cambiada a {$sucursal->nombre}",
                datosAnteriores: ['sucursal_anterior_id' => $usuario->deposito_id],
                datosNuevos: ['sucursal_nueva_id' => $sucursal->id, 'nombre' => $sucursal->nombre],
                usuarioId: $usuario->id
            );
        } catch (\Throwable $e) {
            Log::warning('Error registrando auditoría en seleccionarComoMiSucursal: ' . $e->getMessage());
        }

        $this->mensajeExito = "¡Excelente! Has seleccionado la sucursal '{$sucursal->nombre}' ({$sucursal->codigo}) como tu sucursal activa de trabajo.";
        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Sucursal activa actualizada a: {$sucursal->nombre}",
        ]);
    }

    /**
     * Abrir modal para crear una nueva sucursal o tienda
     */
    public function abrirModalCrear(): void
    {
        $this->resetValidation();
        $this->sucursalIdEdicion = null;

        // Sugerir siguiente correlativo de sucursal
        $ultimoId = Deposito::max('id') ?? 0;
        $proximoNumero = str_pad((string) ($ultimoId + 1), 3, '0', STR_PAD_LEFT);
        $this->codigo = 'SUC-' . $proximoNumero;

        $this->nombre = '';
        $this->ubicacion = '';
        $this->telefono = '';
        $this->direccion = '';
        $this->ciudad = 'Valencia';
        $this->es_principal = (Deposito::where('es_principal', true)->count() === 0);
        $this->es_sucursal = true;
        $this->activo = true;

        $this->mostrarModal = true;
    }

    /**
     * Abrir modal para editar los datos de una sucursal existente
     */
    public function abrirModalEditar(int $id): void
    {
        $this->resetValidation();
        $sucursal = Deposito::findOrFail($id);

        $this->sucursalIdEdicion = $sucursal->id;
        $this->codigo = $sucursal->codigo;
        $this->nombre = $sucursal->nombre;
        $this->ubicacion = (string) $sucursal->ubicacion;
        $this->telefono = (string) $sucursal->telefono;
        $this->direccion = (string) $sucursal->direccion;
        $this->ciudad = (string) $sucursal->ciudad;
        $this->es_principal = (bool) $sucursal->es_principal;
        $this->es_sucursal = (bool) $sucursal->es_sucursal;
        $this->activo = (bool) $sucursal->activo;

        $this->mostrarModal = true;
    }

    /**
     * Guardar sucursal (Crear o Actualizar)
     */
    public function guardarSucursal(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('sistema.configurar'))) {
            abort(403, 'Acción denegada: no posee permisos para modificar sucursales.');
        }

        $this->validate();

        $sucursal = null;
        DB::transaction(function () use (&$sucursal) {
            $datosAnteriores = null;
            if ($this->sucursalIdEdicion) {
                $sucursal = Deposito::lockForUpdate()->findOrFail($this->sucursalIdEdicion);
                $datosAnteriores = $sucursal->toArray();
            } else {
                $sucursal = new Deposito();
            }

            // Si se marca como principal, las demás sucursales dejan de serlo
            if ($this->es_principal) {
                Deposito::when($this->sucursalIdEdicion, function ($q) {
                    $q->where('id', '!=', $this->sucursalIdEdicion);
                })->update(['es_principal' => false]);
            }

            $sucursal->codigo = strtoupper(trim($this->codigo));
            $sucursal->nombre = trim($this->nombre);
            $sucursal->ubicacion = trim($this->ubicacion);
            $sucursal->telefono = trim($this->telefono);
            $sucursal->direccion = trim($this->direccion);
            $sucursal->ciudad = trim($this->ciudad);
            $sucursal->es_principal = $this->es_principal;
            $sucursal->es_sucursal = $this->es_sucursal;
            $sucursal->activo = $this->activo;
            $sucursal->save();

            try {
                BitacoraAuditoria::registrar(
                    modulo: 'SUCURSALES',
                    accion: $this->sucursalIdEdicion ? 'EDITAR_SUCURSAL' : 'CREAR_SUCURSAL',
                    tabla: 'depositos',
                    registroId: $sucursal->id,
                    descripcion: $this->sucursalIdEdicion ? "Edición de sucursal {$sucursal->nombre}" : "Creación de sucursal {$sucursal->nombre}",
                    datosAnteriores: $datosAnteriores,
                    datosNuevos: $sucursal->toArray()
                );
            } catch (\Throwable $e) {
                Log::warning('Error registrando auditoría en guardarSucursal: ' . $e->getMessage());
            }
        });

        $this->mostrarModal = false;
        $this->mensajeExito = $this->sucursalIdEdicion
            ? "Sucursal '{$sucursal->nombre}' actualizada exitosamente."
            : "Nueva sucursal '{$sucursal->nombre}' creada y dada de alta correctamente.";

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => $this->mensajeExito,
        ]);
    }

    /**
     * Alternar estado Activo / Inactivo de la sucursal
     */
    public function alternarEstado(int $id): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('sistema.configurar'))) {
            abort(403, 'Acción denegada: no posee permisos para modificar sucursales.');
        }

        $sucursal = Deposito::findOrFail($id);

        if ($sucursal->activo && $sucursal->es_principal) {
            $this->mensajeError = 'No puedes desactivar la Tienda Principal de la empresa. Asigna otra sucursal como principal primero.';
            return;
        }

        $usuario = Auth::user();
        if ($usuario && $usuario->obtenerSucursalActualId() === $sucursal->id && $sucursal->activo) {
            $this->mensajeError = 'No puedes desactivar tu propia sucursal activa. Cambia primero a otra sucursal de trabajo.';
            return;
        }

        $sucursal->activo = !$sucursal->activo;
        $sucursal->save();

        $estadoTxt = $sucursal->activo ? 'reactivada' : 'desactivada';
        $this->mensajeExito = "La sucursal '{$sucursal->nombre}' ha sido {$estadoTxt}.";

        $this->dispatch('alerta', [
            'tipo' => $sucursal->activo ? 'success' : 'warning',
            'mensaje' => $this->mensajeExito,
        ]);
    }

    /**
     * Ver ficha técnica y resumen de stock de una sucursal
     */
    public function verDetalleSucursal(int $id): void
    {
        $this->sucursalDetalle = Deposito::with(['cajas', 'usuarios'])->findOrFail($id);
        $this->sucursalDetalleId = $id;

        try {
            $this->totalSkusDetalle = InventarioDeposito::where('deposito_id', $id)
                ->where('cantidad_disponible', '>', 0)
                ->count();

            $this->totalUnidadesDetalle = (float) (InventarioDeposito::where('deposito_id', $id)
                ->sum('cantidad_disponible') ?? 0.0);
        } catch (\Throwable $e) {
            Log::warning('Error consultando stock detalle sucursal: ' . $e->getMessage());
            $this->totalSkusDetalle = 0;
            $this->totalUnidadesDetalle = 0.0;
        }

        $this->mostrarModalDetalle = true;
    }

    public function cerrarModal(): void
    {
        $this->mostrarModal = false;
        $this->mostrarModalDetalle = false;
    }

    public function render()
    {
        $usuario = Auth::user();
        $sucursalUsuarioId = $usuario ? $usuario->obtenerSucursalActualId() : 1;

        // Sucursal actualmente seleccionada por el usuario (Opción destacada inicial)
        $sucursalActual = Deposito::withCount(['existencias', 'cajas', 'usuarios'])->find($sucursalUsuarioId)
            ?? Deposito::where('es_principal', true)->withCount(['existencias', 'cajas', 'usuarios'])->first()
            ?? Deposito::first();

        // Consulta de todas las sucursales, ORDENADAS DE MODO QUE LA SUCURSAL DEL USUARIO SEA LA PRIMERA
        $sucursales = Deposito::query()
            ->withCount(['existencias', 'cajas', 'usuarios'])
            ->when($this->busqueda, function ($query) {
                $b = '%' . trim($this->busqueda) . '%';
                $query->where(function ($sub) use ($b) {
                    $sub->whereLike('codigo', $b, caseSensitive: false)
                        ->orWhereLike('nombre', $b, caseSensitive: false)
                        ->orWhereLike('ciudad', $b, caseSensitive: false)
                        ->orWhereLike('direccion', $b, caseSensitive: false)
                        ->orWhereLike('ubicacion', $b, caseSensitive: false)
                        ->orWhereLike('telefono', $b, caseSensitive: false);
                });
            })
            // ORDEN ESTRICTO: Sucursal del usuario SIEMPRE primero (0), luego las demás (1)
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$sucursalUsuarioId])
            ->orderBy('es_principal', 'desc')
            ->orderBy('nombre', 'asc')
            ->paginate($this->porPagina);

        // Contadores globales
        $totalSucursales = Deposito::count();
        $totalActivas = Deposito::where('activo', true)->count();
        $totalCajas = Caja::count();

        return view('livewire.admin.gestion-sucursales', [
            'sucursalUsuarioId' => $sucursalUsuarioId,
            'sucursalActual' => $sucursalActual,
            'sucursales' => $sucursales,
            'totalSucursales' => $totalSucursales,
            'totalActivas' => $totalActivas,
            'totalCajas' => $totalCajas,
        ]);
    }
}
