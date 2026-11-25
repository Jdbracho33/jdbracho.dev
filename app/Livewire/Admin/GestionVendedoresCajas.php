<?php

namespace App\Livewire\Admin;

use App\Models\ArqueoCaja;
use App\Models\BitacoraAuditoria;
use App\Models\Caja;
use App\Models\Deposito;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GestionVendedoresCajas extends Component
{
    public string $pestañaActiva = 'vendedores'; // 'vendedores', 'cajas', 'arqueos'
    public string $busqueda = '';

    // Modal Arqueo Ticket
    #[Locked]
    public ?int $arqueoSeleccionadoId = null;
    public bool $mostrarModalTicketArqueo = false;

    // Modal Vendedor
    public bool $mostrarModalVendedor = false;
    #[Locked]
    public ?int $vendedorIdEdicion = null;
    public string $vendedorCodigo = '';
    public string $vendedorNombre = '';
    public string $vendedorCedula = '';
    public string $vendedorTelefono = '';
    public string $vendedorEmail = '';
    public float $vendedorComision = 0.00;
    public bool $vendedorActivo = true;

    // Modal Caja
    public bool $mostrarModalCaja = false;
    #[Locked]
    public ?int $cajaIdEdicion = null;
    public string $cajaCodigo = '';
    public string $cajaNombre = '';
    public string $cajaDescripcion = '';
    public ?int $cajaDepositoId = null;
    public ?int $cajaUsuarioId = null;
    public bool $cajaActiva = true;

    public function mount(): void
    {
        $usuario = Auth::user();
        if (!$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('ventas.revisar')) {
            $this->redirectRoute('pos', navigate: true);
        }

        // Asegurar que existan tablas y datos por defecto sin lanzar excepciones
        try {
            Caja::asegurarTablaExiste();
            Vendedor::asegurarTablaExiste();
            Caja::obtenerCajaPorDefecto();
            Vendedor::obtenerVendedorPorDefecto();
        } catch (\Throwable $e) {
            // Tolerante
        }
    }

    /**
     * GESTIÓN DE VENDEDORES
     */
    public function abrirModalCrearVendedor(): void
    {
        $this->reset(['vendedorIdEdicion', 'vendedorNombre', 'vendedorCedula', 'vendedorTelefono', 'vendedorEmail']);
        $this->vendedorComision = 0.00;
        $this->vendedorActivo = true;

        $conteo = 1;
        try {
            Vendedor::asegurarTablaExiste();
            $conteo = (Vendedor::max('id') ?? 0) + 1;
        } catch (\Throwable $e) {
            $conteo = 1;
        }

        $this->vendedorCodigo = 'VEN-' . str_pad((string) $conteo, 3, '0', STR_PAD_LEFT);
        try {
            while (Vendedor::where('codigo', $this->vendedorCodigo)->exists()) {
                $conteo++;
                $this->vendedorCodigo = 'VEN-' . str_pad((string) $conteo, 3, '0', STR_PAD_LEFT);
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        $this->mostrarModalVendedor = true;
    }

    public function abrirModalEditarVendedor(int $id): void
    {
        $vnd = Vendedor::findOrFail($id);
        $this->vendedorIdEdicion = $vnd->id;
        $this->vendedorCodigo = $vnd->codigo;
        $this->vendedorNombre = $vnd->nombre;
        $this->vendedorCedula = $vnd->cedula ?? '';
        $this->vendedorTelefono = $vnd->telefono ?? '';
        $this->vendedorEmail = $vnd->email ?? '';
        $this->vendedorComision = (float) $vnd->comision_porcentaje;
        $this->vendedorActivo = (bool) $vnd->activo;
        $this->mostrarModalVendedor = true;
    }

    public function guardarVendedor(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('ventas.modificar') && !$usuario->tienePermiso('ventas.crear'))) {
            abort(403, 'Acción denegada: no posee permisos para gestionar vendedores.');
        }

        Vendedor::asegurarTablaExiste();

        $reglaCodigo = 'required|string|max:30|unique:vendedores,codigo';
        if ($this->vendedorIdEdicion) {
            $reglaCodigo .= ',' . $this->vendedorIdEdicion . ',id';
        }

        $this->validate([
            'vendedorCodigo' => $reglaCodigo,
            'vendedorNombre' => 'required|string|min:3|max:120',
            'vendedorComision' => 'numeric|min:0|max:100',
        ], [
            'vendedorCodigo.required' => 'El código es obligatorio.',
            'vendedorCodigo.unique' => 'Ya existe otro vendedor con este código.',
            'vendedorNombre.required' => 'El nombre del vendedor es obligatorio.',
            'vendedorNombre.min' => 'El nombre debe tener al menos 3 caracteres.',
        ]);

        $datos = [
            'codigo' => strtoupper(trim($this->vendedorCodigo)),
            'nombre' => trim($this->vendedorNombre),
            'cedula' => trim($this->vendedorCedula) ?: null,
            'telefono' => trim($this->vendedorTelefono) ?: null,
            'email' => trim($this->vendedorEmail) ?: null,
            'comision_porcentaje' => $this->vendedorComision,
            'activo' => $this->vendedorActivo,
        ];

        try {
            if ($this->vendedorIdEdicion) {
                $vnd = Vendedor::findOrFail($this->vendedorIdEdicion);
                $vnd->update($datos);
                $mensaje = "Vendedor '{$vnd->nombre}' actualizado con éxito.";
            } else {
                $vnd = Vendedor::create($datos);
                $mensaje = "Vendedor '{$vnd->nombre}' registrado con éxito.";
            }

            BitacoraAuditoria::registrar(
                modulo: 'VENTAS',
                accion: $this->vendedorIdEdicion ? 'ACTUALIZAR' : 'CREAR',
                descripcion: $mensaje,
                tabla: 'vendedores',
                registroId: $vnd->id
            );

            $this->mostrarModalVendedor = false;
            session()->flash('exito', $mensaje);
        } catch (\Throwable $e) {
            Log::error('Error al guardar vendedor: ' . $e->getMessage());
            session()->flash('error', 'Error al procesar vendedor: ' . $e->getMessage());
        }
    }

    public function toggleActivoVendedor(int $id): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('ventas.modificar'))) {
            abort(403, 'Acción denegada: no posee permisos para modificar vendedores.');
        }

        try {
            $vnd = Vendedor::findOrFail($id);
            $vnd->update(['activo' => !$vnd->activo]);
            session()->flash('exito', "Estado del vendedor '{$vnd->nombre}' modificado.");
        } catch (\Throwable $e) {
            Log::error('Error al modificar vendedor: ' . $e->getMessage());
            session()->flash('error', 'Error al modificar vendedor: ' . $e->getMessage());
        }
    }

    /**
     * GESTIÓN DE CAJAS
     */
    public function abrirModalCrearCaja(): void
    {
        $this->reset(['cajaIdEdicion', 'cajaNombre', 'cajaDescripcion', 'cajaUsuarioId']);
        $this->cajaActiva = true;
        $this->cajaDepositoId = Deposito::where('es_principal', true)->value('id') ?? Deposito::first()?->id;

        $conteo = 1;
        try {
            Caja::asegurarTablaExiste();
            $conteo = (Caja::max('id') ?? 0) + 1;
        } catch (\Throwable $e) {
            $conteo = 1;
        }

        $this->cajaCodigo = 'CAJA-' . str_pad((string) $conteo, 2, '0', STR_PAD_LEFT);
        try {
            while (Caja::where('codigo', $this->cajaCodigo)->exists()) {
                $conteo++;
                $this->cajaCodigo = 'CAJA-' . str_pad((string) $conteo, 2, '0', STR_PAD_LEFT);
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        $this->cajaNombre = 'Caja ' . str_pad((string) $conteo, 2, '0', STR_PAD_LEFT);
        $this->mostrarModalCaja = true;
    }

    public function abrirModalEditarCaja(int $id): void
    {
        $caja = Caja::findOrFail($id);
        $this->cajaIdEdicion = $caja->id;
        $this->cajaCodigo = $caja->codigo;
        $this->cajaNombre = $caja->nombre;
        $this->cajaDescripcion = $caja->descripcion ?? '';
        $this->cajaDepositoId = $caja->deposito_id;
        $this->cajaUsuarioId = $caja->usuario_id;
        $this->cajaActiva = (bool) $caja->activa;
        $this->mostrarModalCaja = true;
    }

    public function guardarCaja(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('ventas.modificar') && !$usuario->tienePermiso('sistema.configurar'))) {
            abort(403, 'Acción denegada: no posee permisos para gestionar cajas.');
        }

        Caja::asegurarTablaExiste();

        $reglaCodigo = 'required|string|max:30|unique:cajas,codigo';
        if ($this->cajaIdEdicion) {
            $reglaCodigo .= ',' . $this->cajaIdEdicion . ',id';
        }

        $this->validate([
            'cajaCodigo' => $reglaCodigo,
            'cajaNombre' => 'required|string|min:2|max:100',
        ], [
            'cajaCodigo.required' => 'El código de caja es obligatorio.',
            'cajaCodigo.unique' => 'Ya existe otra caja con este código.',
            'cajaNombre.required' => 'El nombre de la caja es obligatorio.',
        ]);

        $datos = [
            'codigo' => strtoupper(trim($this->cajaCodigo)),
            'nombre' => trim($this->cajaNombre),
            'descripcion' => trim($this->cajaDescripcion) ?: null,
            'deposito_id' => $this->cajaDepositoId,
            'usuario_id' => $this->cajaUsuarioId ?: null,
            'activa' => $this->cajaActiva,
        ];

        try {
            if ($this->cajaIdEdicion) {
                $caja = Caja::findOrFail($this->cajaIdEdicion);
                $caja->update($datos);
                $mensaje = "Caja '{$caja->nombre}' actualizada con éxito.";
            } else {
                $caja = Caja::create($datos);
                $mensaje = "Caja '{$caja->nombre}' creada con éxito.";
            }

            BitacoraAuditoria::registrar(
                modulo: 'VENTAS',
                accion: $this->cajaIdEdicion ? 'ACTUALIZAR' : 'CREAR',
                descripcion: $mensaje,
                tabla: 'cajas',
                registroId: $caja->id
            );

            $this->mostrarModalCaja = false;
            session()->flash('exito', $mensaje);
        } catch (\Throwable $e) {
            Log::error('Error al guardar caja: ' . $e->getMessage());
            session()->flash('error', 'Error al procesar caja: ' . $e->getMessage());
        }
    }

    public function toggleActivoCaja(int $id): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('ventas.modificar') && !$usuario->tienePermiso('sistema.configurar'))) {
            abort(403, 'Acción denegada: no posee permisos para modificar cajas.');
        }

        try {
            $caja = Caja::findOrFail($id);
            $caja->update(['activa' => !$caja->activa]);
            session()->flash('exito', "Estado de la caja '{$caja->nombre}' modificado.");
        } catch (\Throwable $e) {
            Log::error('Error al modificar caja: ' . $e->getMessage());
            session()->flash('error', 'Error al modificar caja: ' . $e->getMessage());
        }
    }

    public function verTicketArqueo(int $id): void
    {
        $this->arqueoSeleccionadoId = $id;
        $this->mostrarModalTicketArqueo = true;
    }

    public function render()
    {
        $vendedores = collect();
        $cajas = collect();
        $arqueos = collect();

        try {
            if (Schema::hasTable('vendedores')) {
                $queryVnd = Vendedor::withCount(['facturas', 'clientesAtendidos'])->orderBy('nombre');
                if (trim($this->busqueda) !== '') {
                    $b = trim($this->busqueda);
                    $queryVnd->where(function ($q) use ($b) {
                        $q->whereLike('nombre', "%{$b}%", caseSensitive: false)
                          ->orWhereLike('codigo', "%{$b}%", caseSensitive: false)
                          ->orWhereLike('cedula', "%{$b}%", caseSensitive: false);
                    });
                }
                $vendedores = $queryVnd->get();
            }

            if (Schema::hasTable('cajas')) {
                $relCja = ['deposito'];
                if (Schema::hasColumn('cajas', 'usuario_id')) {
                    $relCja[] = 'usuario';
                }
                $queryCja = Caja::with($relCja)->withCount('facturas')->orderBy('nombre');
                if (trim($this->busqueda) !== '') {
                    $b = trim($this->busqueda);
                    $queryCja->where(function ($q) use ($b) {
                        $q->whereLike('nombre', "%{$b}%", caseSensitive: false)
                          ->orWhereLike('codigo', "%{$b}%", caseSensitive: false);
                    });
                }
                $cajas = $queryCja->get();
            }

            if (Schema::hasTable('arqueos_caja')) {
                $queryArq = ArqueoCaja::with(['caja', 'usuario'])->orderByDesc('id');
                if (trim($this->busqueda) !== '') {
                    $b = trim($this->busqueda);
                    $queryArq->where(function ($q) use ($b) {
                        $q->whereHas('caja', fn($sub) => $sub->whereLike('nombre', "%{$b}%", caseSensitive: false))
                          ->orWhereHas('usuario', fn($sub) => $sub->whereLike('nombre', "%{$b}%", caseSensitive: false))
                          ->orWhereLike('id', "%{$b}%", caseSensitive: false);
                    });
                }
                $arqueos = $queryArq->limit(50)->get();
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        $usuarios = collect();
        try {
            if (Schema::hasTable('usuarios')) {
                $usuarios = Usuario::where('activo', true)->orderBy('nombre')->get();
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        $arqueoTicket = null;
        if ($this->arqueoSeleccionadoId && Schema::hasTable('arqueos_caja')) {
            $arqueoTicket = ArqueoCaja::with(['caja', 'usuario'])->find($this->arqueoSeleccionadoId);
        }

        return view('livewire.admin.gestion-vendedores-cajas', [
            'vendedores' => $vendedores,
            'cajas' => $cajas,
            'arqueos' => $arqueos,
            'arqueoTicket' => $arqueoTicket,
            'depositos' => Deposito::where('activo', true)->get(),
            'usuarios' => $usuarios,
        ]);
    }
}
