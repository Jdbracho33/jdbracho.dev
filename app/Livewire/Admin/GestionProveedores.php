<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Proveedor;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GestionProveedores extends Component
{
    use WithPagination;

    public string $busqueda = '';
    public bool $mostrarModal = false;
    #[Locked]
    public ?int $proveedorIdEdicion = null;

    // Campos del formulario
    public string $tipo_documento = 'J';
    public string $numero_documento = '';
    public string $nombre_razon_social = '';
    public string $contacto_nombre = '';
    public string $email = '';
    public string $telefono = '';
    public string $direccion = '';
    public int $dias_credito = 15;
    public float $porcentaje_retencion_iva = 75.00;
    public bool $activo = true;

    protected function rules(): array
    {
        return [
            'tipo_documento' => 'required|in:J,G,V,E',
            'numero_documento' => 'required|min:3|max:30',
            'nombre_razon_social' => 'required|min:3|max:150',
            'contacto_nombre' => 'nullable|max:100',
            'email' => 'nullable|email|max:120',
            'telefono' => 'nullable|max:40',
            'direccion' => 'nullable|max:250',
            'dias_credito' => 'required|integer|min:0|max:365',
            'porcentaje_retencion_iva' => 'required|numeric|min:0|max:100',
            'activo' => 'boolean',
        ];
    }

    public function mount(): void
    {
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('compras.revisar')) {
            $this->redirectRoute('pos', navigate: true);
        }
    }

    public function abrirModalCrear(): void
    {
        $this->reset([
            'proveedorIdEdicion',
            'numero_documento',
            'nombre_razon_social',
            'contacto_nombre',
            'email',
            'telefono',
            'direccion',
        ]);
        $this->tipo_documento = 'J';
        $this->dias_credito = 15;
        $this->porcentaje_retencion_iva = 75.00;
        $this->activo = true;
        $this->mostrarModal = true;
    }

    public function abrirModalEditar(int $id): void
    {
        $proveedor = Proveedor::findOrFail($id);
        $this->proveedorIdEdicion = $proveedor->id;
        $this->tipo_documento = $proveedor->tipo_documento;
        $this->numero_documento = $proveedor->numero_documento;
        $this->nombre_razon_social = $proveedor->nombre_razon_social;
        $this->contacto_nombre = $proveedor->contacto_nombre ?? '';
        $this->email = $proveedor->email ?? '';
        $this->telefono = $proveedor->telefono ?? '';
        $this->direccion = $proveedor->direccion ?? '';
        $this->dias_credito = (int) $proveedor->dias_credito;
        $this->porcentaje_retencion_iva = (float) ($proveedor->porcentaje_retencion_iva ?? 75.0);
        $this->activo = (bool) $proveedor->activo;
        $this->mostrarModal = true;
    }

    public function guardar(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('compras.modificar') && !$usuario->tienePermiso('compras.crear'))) {
            abort(403, 'No posee autorización para crear o modificar proveedores.');
        }

        $this->validate();

        $datos = [
            'tipo_documento' => $this->tipo_documento,
            'numero_documento' => trim($this->numero_documento),
            'nombre_razon_social' => trim($this->nombre_razon_social),
            'contacto_nombre' => trim($this->contacto_nombre),
            'email' => trim($this->email) ?: null,
            'telefono' => trim($this->telefono) ?: null,
            'direccion' => trim($this->direccion) ?: null,
            'dias_credito' => $this->dias_credito,
            'porcentaje_retencion_iva' => $this->porcentaje_retencion_iva,
            'activo' => $this->activo,
        ];

        $mensaje = '';
        DB::transaction(function () use ($datos, &$mensaje) {
            if ($this->proveedorIdEdicion) {
                $proveedor = Proveedor::lockForUpdate()->findOrFail($this->proveedorIdEdicion);
                $proveedor->update($datos);
                $accion = 'ACTUALIZAR_PROVEEDOR';
                $mensaje = "Proveedor {$proveedor->nombre_razon_social} actualizado exitosamente.";
            } else {
                $proveedor = Proveedor::create($datos);
                $accion = 'CREAR_PROVEEDOR';
                $mensaje = "Proveedor {$proveedor->nombre_razon_social} registrado exitosamente.";
            }

            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'PROVEEDORES',
                'accion' => $accion,
                'tabla' => 'proveedores',
                'registro_id' => $proveedor->id,
                'datos_nuevos' => $datos,
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'CLI/System',
            ]);
        });

        $this->mostrarModal = false;
        $this->dispatch('alerta', ['tipo' => 'success', 'mensaje' => $mensaje]);
    }

    public function alternarEstado(int $id): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('compras.modificar'))) {
            abort(403, 'No posee autorización para cambiar el estado de proveedores.');
        }

        $proveedor = Proveedor::findOrFail($id);
        $proveedor->activo = !$proveedor->activo;
        $proveedor->save();

        $estado = $proveedor->activo ? 'activado' : 'desactivado';
        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => "Proveedor {$proveedor->nombre_razon_social} {$estado}.",
        ]);
    }

    public function render()
    {
        $query = Proveedor::query();

        if (trim($this->busqueda) !== '') {
            $term = '%' . trim($this->busqueda) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereLike('nombre_razon_social', $term, caseSensitive: false)
                  ->orWhereLike('numero_documento', $term, caseSensitive: false)
                  ->orWhereLike('contacto_nombre', $term, caseSensitive: false);
            });
        }

        return view('livewire.admin.gestion-proveedores', [
            'proveedores' => $query->orderBy('nombre_razon_social')->paginate(10),
        ]);
    }
}
