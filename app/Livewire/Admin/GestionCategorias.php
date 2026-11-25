<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Categoria;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Rule;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GestionCategorias extends Component
{
    public string $busqueda = '';
    public bool $mostrarModal = false;
    #[Locked]
    public ?int $categoriaIdEdicion = null;

    #[Rule('required|min:2|max:30', message: 'El código debe tener entre 2 y 30 caracteres.')]
    public string $codigo = '';

    #[Rule('required|min:3|max:100', message: 'El nombre debe tener al menos 3 caracteres.')]
    public string $nombre = '';

    public ?string $descripcion = '';
    public bool $activo = true;

    public function mount(): void
    {
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('categorias.revisar')) {
            $this->redirectRoute('pos', navigate: true);
        }
    }

    public function abrirModalCrear(): void
    {
        $this->reset(['codigo', 'nombre', 'descripcion', 'categoriaIdEdicion']);
        $this->activo = true;
        do {
            $codigoSugerido = 'CAT-' . strtoupper(\Illuminate\Support\Str::random(5));
        } while (Categoria::where('codigo', $codigoSugerido)->exists());
        $this->codigo = $codigoSugerido;
        $this->mostrarModal = true;
    }

    public function abrirModalEditar(int $id): void
    {
        $cat = Categoria::findOrFail($id);
        $this->categoriaIdEdicion = $cat->id;
        $this->codigo = $cat->codigo;
        $this->nombre = $cat->nombre;
        $this->descripcion = $cat->descripcion;
        $this->activo = (bool) $cat->activo;
        $this->mostrarModal = true;
    }

    public function guardarCategoria(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('categorias.modificar') && !$usuario->tienePermiso('categorias.crear'))) {
            abort(403, 'No posee autorización para crear o modificar categorías.');
        }

        $mensaje = '';
        DB::transaction(function () use (&$mensaje) {
            if ($this->categoriaIdEdicion) {
                $this->validate([
                    'codigo' => 'required|min:2|max:30|unique:categorias,codigo,' . $this->categoriaIdEdicion,
                    'nombre' => 'required|min:3|max:100',
                ]);
                $cat = Categoria::lockForUpdate()->findOrFail($this->categoriaIdEdicion);
                $cat->update([
                    'codigo' => $this->codigo,
                    'nombre' => $this->nombre,
                    'descripcion' => $this->descripcion,
                    'activo' => $this->activo,
                ]);
                $accion = 'EDITAR';
                $mensaje = "Categoría '{$cat->nombre}' actualizada.";
            } else {
                $this->validate([
                    'codigo' => 'required|min:2|max:30|unique:categorias,codigo',
                    'nombre' => 'required|min:3|max:100',
                ]);
                $cat = Categoria::create([
                    'codigo' => $this->codigo,
                    'nombre' => $this->nombre,
                    'descripcion' => $this->descripcion,
                    'activo' => $this->activo,
                ]);
                $accion = 'CREAR';
                $mensaje = "Nueva categoría '{$cat->nombre}' registrada con éxito.";
            }

            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'CATEGORIAS',
                'accion' => $accion,
                'tabla' => 'categorias',
                'registro_id' => $cat->id,
                'datos_nuevos' => $cat->only(['codigo', 'nombre', 'activo']),
                'direccion_ip' => request()->ip(),
                'agente_usuario' => request()->userAgent(),
            ]);
        });

        $this->mostrarModal = false;
        $this->dispatch('alerta', ['tipo' => 'success', 'mensaje' => $mensaje]);
    }

    public function alternarEstado(int $id): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('categorias.modificar'))) {
            abort(403, 'No posee autorización para cambiar el estado de categorías.');
        }

        DB::transaction(function () use ($id) {
            $cat = Categoria::lockForUpdate()->findOrFail($id);
            $cat->activo = !$cat->activo;
            $cat->save();

            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'CATEGORIAS',
                'accion' => $cat->activo ? 'ACTIVAR' : 'DESACTIVAR',
                'tabla' => 'categorias',
                'registro_id' => $cat->id,
                'datos_nuevos' => ['activo' => $cat->activo],
                'direccion_ip' => request()->ip(),
                'agente_usuario' => request()->userAgent(),
            ]);
        });

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => "Estado de categoría '{$cat->nombre}' cambiado a: " . ($cat->activo ? 'ACTIVO' : 'INACTIVO'),
        ]);
    }

    public function render()
    {
        $query = Categoria::withCount('productos');

        if (trim($this->busqueda) !== '') {
            $query->where(function ($q) {
                $q->whereLike('nombre', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereLike('codigo', '%' . $this->busqueda . '%', caseSensitive: false);
            });
        }

        return view('livewire.admin.gestion-categorias', [
            'categorias' => $query->orderBy('nombre')->paginate(10),
        ]);
    }
}
