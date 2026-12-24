<?php

namespace App\Livewire\Admin;

use App\Models\NotaPrivada;
use App\Models\Usuario;
use App\Services\ServicioAuditoria;
use App\Services\ServicioCifradoNotas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin', ['titulo' => 'Bloc de Notas Privado', 'moduloActivo' => 'notas_privadas'])]
class BlocNotasPrivado extends Component
{
    #[Locked]
    public ?int $notaIdEdicion = null;

    public string $titulo = '';

    public string $contenido = '';

    public string $categoria = '';

    public string $etiquetasTexto = '';

    public string $color = 'slate';

    public bool $fijada = false;

    public string $busqueda = '';

    public string $filtroCategoria = '';

    public string $vista = 'activas';

    public bool $modoPrivacidad = false;

    public bool $mostrarFormulario = false;

    public function mount(): void
    {
        $this->autorizarPropietarioSuperAdmin();
    }

    public function cambiarVista(string $vista): void
    {
        $this->autorizarPropietarioSuperAdmin();
        if (in_array($vista, ['activas', 'archivadas'], true)) {
            $this->vista = $vista;
            $this->filtroCategoria = '';
        }
    }

    public function alternarModoPrivacidad(): void
    {
        $this->autorizarPropietarioSuperAdmin();
        $this->modoPrivacidad = ! $this->modoPrivacidad;
    }

    public function nuevaNota(): void
    {
        $this->autorizarPropietarioSuperAdmin();
        $this->resetValidation();
        $this->notaIdEdicion = null;
        $this->titulo = '';
        $this->contenido = '';
        $this->categoria = '';
        $this->etiquetasTexto = '';
        $this->color = 'slate';
        $this->fijada = false;
        $this->mostrarFormulario = true;
    }

    public function cancelarFormulario(): void
    {
        $this->resetValidation();
        $this->notaIdEdicion = null;
        $this->titulo = '';
        $this->contenido = '';
        $this->categoria = '';
        $this->etiquetasTexto = '';
        $this->color = 'slate';
        $this->fijada = false;
        $this->mostrarFormulario = false;
    }

    public function editarNota(int $notaId, ServicioCifradoNotas $cifrado): void
    {
        $usuario = $this->autorizarPropietarioSuperAdmin();

        $nota = NotaPrivada::query()
            ->where('usuario_id', $usuario->id)
            ->findOrFail($notaId);

        $datos = $nota->descifrarPara($usuario, $cifrado);
        if ($datos['error_descifrado']) {
            $this->dispatch('alerta', mensaje: 'No se pudo descifrar esta nota. Verifica que APP_KEY coincida con la clave usada al crearla.', tipo: 'error');

            return;
        }

        $this->resetValidation();
        $this->notaIdEdicion = $nota->id;
        $this->titulo = $datos['titulo'];
        $this->contenido = $datos['contenido'];
        $this->categoria = $datos['categoria'];
        $this->etiquetasTexto = implode(', ', $datos['etiquetas']);
        $this->color = $datos['color'];
        $this->fijada = $datos['fijada'];
        $this->mostrarFormulario = true;
    }

    public function guardarNota(ServicioCifradoNotas $cifrado): void
    {
        $usuario = $this->autorizarPropietarioSuperAdmin();

        $datos = $this->validate([
            'titulo' => ['required', 'string', 'min:1', 'max:180'],
            'contenido' => ['required', 'string', 'max:65535'],
            'categoria' => ['nullable', 'string', 'max:80'],
            'etiquetasTexto' => ['nullable', 'string', 'max:250'],
            'color' => ['required', 'string', Rule::in(array_keys(NotaPrivada::COLORES))],
            'fijada' => ['boolean'],
        ], [
            'titulo.required' => 'El título de la nota es obligatorio.',
            'contenido.required' => 'El contenido de la nota es obligatorio.',
        ]);

        $etiquetas = array_slice(array_values(array_unique(array_filter(
            array_map('trim', explode(',', (string) ($datos['etiquetasTexto'] ?? ''))),
            static fn (string $v): bool => $v !== ''
        ))), 0, 12);

        $categoriaLimpia = trim((string) ($datos['categoria'] ?? ''));

        $payload = [
            'titulo_cifrado' => $cifrado->cifrarTexto($usuario->id, trim($datos['titulo'])),
            'contenido_cifrado' => $cifrado->cifrarTexto($usuario->id, $datos['contenido']),
            'categoria_cifrada' => $categoriaLimpia !== ''
                ? $cifrado->cifrarTexto($usuario->id, $categoriaLimpia)
                : null,
            'etiquetas_cifradas' => $etiquetas !== []
                ? $cifrado->cifrarLista($usuario->id, $etiquetas)
                : null,
            'color' => $datos['color'],
            'fijada' => (bool) $datos['fijada'],
            'cifrado_version' => 1,
        ];

        $esEdicion = $this->notaIdEdicion !== null;
        if ($esEdicion) {
            $nota = NotaPrivada::query()
                ->where('usuario_id', $usuario->id)
                ->findOrFail($this->notaIdEdicion);
            $nota->update($payload);
        } else {
            $nota = NotaPrivada::query()->create(array_merge($payload, [
                'usuario_id' => $usuario->id,
                'archivada' => false,
            ]));
        }

        // Nunca registrar título ni contenido en la bitácora de auditoría
        ServicioAuditoria::registrar(
            $esEdicion ? 'nota_privada.actualizada' : 'nota_privada.creada',
            ($esEdicion ? 'Actualizó' : 'Creó')." nota privada #{$nota->id} (contenido cifrado).",
            NotaPrivada::class,
            $nota->id
        );

        $this->cancelarFormulario();
        $this->dispatch('alerta', mensaje: $esEdicion ? 'Nota privada actualizada y cifrada.' : 'Nota privada guardada y cifrada.', tipo: 'success');
    }

    public function alternarFijada(int $notaId): void
    {
        $usuario = $this->autorizarPropietarioSuperAdmin();

        $nota = NotaPrivada::query()
            ->where('usuario_id', $usuario->id)
            ->findOrFail($notaId);

        $nota->update(['fijada' => ! $nota->fijada]);
        $this->dispatch('alerta', mensaje: $nota->fijada ? 'Nota fijada arriba.' : 'Nota desfijada.', tipo: 'info');
    }

    public function alternarArchivada(int $notaId): void
    {
        $usuario = $this->autorizarPropietarioSuperAdmin();

        $nota = NotaPrivada::query()
            ->where('usuario_id', $usuario->id)
            ->findOrFail($notaId);

        $nuevoEstado = ! $nota->archivada;
        $nota->update([
            'archivada' => $nuevoEstado,
            'fijada' => $nuevoEstado ? false : $nota->fijada,
        ]);

        ServicioAuditoria::registrar(
            $nuevoEstado ? 'nota_privada.archivada' : 'nota_privada.restaurada',
            ($nuevoEstado ? 'Archivó' : 'Restauró')." nota privada #{$nota->id}.",
            NotaPrivada::class,
            $nota->id
        );

        $this->dispatch('alerta', mensaje: $nuevoEstado ? 'Nota archivada.' : 'Nota restaurada.', tipo: 'info');
    }

    public function eliminarNota(int $notaId): void
    {
        $usuario = $this->autorizarPropietarioSuperAdmin();

        $nota = NotaPrivada::query()
            ->where('usuario_id', $usuario->id)
            ->findOrFail($notaId);

        $idEliminado = $nota->id;
        $nota->delete();

        if ($this->notaIdEdicion === $idEliminado) {
            $this->cancelarFormulario();
        }

        ServicioAuditoria::registrar(
            'nota_privada.eliminada',
            "Eliminó permanentemente nota privada #{$idEliminado}.",
            NotaPrivada::class,
            $idEliminado
        );

        $this->dispatch('alerta', mensaje: 'Nota eliminada permanentemente.', tipo: 'success');
    }

    private function autorizarPropietarioSuperAdmin(): Usuario
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->esSuperAdminActivo()) {
            abort(403, 'El Bloc de Notas Privado es exclusivo para el Super Administrador.');
        }

        return $usuario;
    }

    public function render(ServicioCifradoNotas $cifrado)
    {
        $usuario = $this->autorizarPropietarioSuperAdmin();

        $modelos = NotaPrivada::query()
            ->where('usuario_id', $usuario->id)
            ->where('archivada', $this->vista === 'archivadas')
            ->orderByDesc('fijada')
            ->orderByDesc('updated_at')
            ->get();

        $todasDescifradas = $modelos->map(
            fn (NotaPrivada $nota): array => $nota->descifrarPara($usuario, $cifrado)
        );

        $categoriasDisponibles = $todasDescifradas
            ->pluck('categoria')
            ->filter(static fn (string $c): bool => $c !== '')
            ->unique()
            ->sort()
            ->values();

        $termino = Str::lower(trim($this->busqueda));
        $categoriaFiltro = trim($this->filtroCategoria);

        $notasFiltradas = $todasDescifradas
            ->when($categoriaFiltro !== '', fn ($col) => $col->filter(
                static fn (array $n): bool => $n['categoria'] === $categoriaFiltro
            ))
            ->when($termino !== '', fn ($col) => $col->filter(static function (array $n) use ($termino): bool {
                $pajar = Str::lower(implode(' ', [
                    $n['titulo'],
                    $n['contenido'],
                    $n['categoria'],
                    implode(' ', $n['etiquetas']),
                ]));

                return str_contains($pajar, $termino);
            }))
            ->values();

        $totalActivas = NotaPrivada::query()->where('usuario_id', $usuario->id)->where('archivada', false)->count();
        $totalArchivadas = NotaPrivada::query()->where('usuario_id', $usuario->id)->where('archivada', true)->count();

        return view('livewire.admin.bloc-notas-privado', [
            'notas' => $notasFiltradas,
            'categoriasDisponibles' => $categoriasDisponibles,
            'coloresDisponibles' => NotaPrivada::COLORES,
            'totalActivas' => $totalActivas,
            'totalArchivadas' => $totalArchivadas,
        ]);
    }
}
