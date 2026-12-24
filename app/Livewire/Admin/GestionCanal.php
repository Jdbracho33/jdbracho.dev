<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoPublicacionCanalEnum;
use App\Models\PublicacionCanal;
use App\Models\Usuario;
use App\Services\ServicioBloquesMultimedia;
use App\Traits\ConConstructorMultimedia;
use App\Traits\ConSubidaAutorizada;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('components.layouts.admin', ['titulo' => 'Canal y Comunidad', 'moduloActivo' => 'canal'])]
class GestionCanal extends Component
{
    use ConConstructorMultimedia;
    use ConSubidaAutorizada;
    use WithPagination;

    public string $busqueda = '';

    public function updatedBusqueda(): void
    {
        $this->resetPage();
    }

    public bool $mostrarModal = false;

    #[Locked]
    public ?int $publicacionIdEdicion = null;

    public string $titulo = '';

    public string $slug = '';

    public int $tipo_publicacion_id = 1;

    public string $resumen = '';

    public string $url_video = '';

    public string $url_recurso = '';

    public string $duracion_texto = '';

    public int $estado_id = 2;

    public bool $destacada = false;

    public bool $comentarios_habilitados = true;

    public function updatedMostrarModal(bool $valor): void
    {
        if (! $valor) {
            $this->resetearEtapasMultimedia();
        }
    }

    public function abrirModalCrear(): void
    {
        $this->autorizarGestion();
        $this->resetValidation();
        $this->resetearEtapasMultimedia();

        $this->publicacionIdEdicion = null;
        $this->titulo = '';
        $this->slug = '';
        $this->tipo_publicacion_id = TipoPublicacionCanalEnum::YOUTUBE->value;
        $this->resumen = '';
        $this->url_video = '';
        $this->url_recurso = '';
        $this->duracion_texto = '';
        $this->estado_id = EstadoPublicacionEnum::PUBLICADO->value;
        $this->destacada = false;
        $this->comentarios_habilitados = true;
        $this->mostrarModal = true;
    }

    public function abrirModalEditar(int $publicacionId): void
    {
        $this->autorizarGestion();
        $pub = PublicacionCanal::query()->findOrFail($publicacionId);

        $this->resetValidation();
        $this->publicacionIdEdicion = $pub->id;
        $this->titulo = $pub->titulo;
        $this->slug = $pub->slug;
        $this->tipo_publicacion_id = $pub->tipo_publicacion_id->value;
        $this->resumen = $pub->resumen;
        $this->url_video = (string) ($pub->url_video ?? '');
        $this->url_recurso = (string) ($pub->url_recurso ?? '');
        $this->duracion_texto = (string) ($pub->duracion_texto ?? '');
        $this->estado_id = $pub->estado_id->value;
        $this->destacada = $pub->destacada;
        $this->comentarios_habilitados = (bool) ($pub->comentarios_habilitados ?? true);
        $this->cargarEtapasMultimedia($pub->etapas_json);
        $this->mostrarModal = true;
    }

    public function guardar(): void
    {
        $this->autorizarGestion();
        $this->slug = rtrim(Str::limit(Str::slug($this->slug ?: $this->titulo), 180, ''), '-');

        $datos = $this->validate(array_merge([
            'titulo' => ['required', 'string', 'min:3', 'max:190'],
            'slug' => ['required', 'string', 'max:180', Rule::unique('publicaciones_canal', 'slug')->ignore($this->publicacionIdEdicion)],
            'tipo_publicacion_id' => ['required', 'integer', 'in:1,2,3,4,5'],
            'resumen' => ['required', 'string', 'min:8', 'max:340'],
            'url_video' => ['nullable', 'url:http,https', 'max:255'],
            'url_recurso' => ['nullable', 'url:http,https', 'max:255'],
            'duracion_texto' => ['nullable', 'string', 'max:25'],
            'estado_id' => ['required', 'integer', 'in:1,2,3'],
            'destacada' => ['boolean'],
            'comentarios_habilitados' => ['boolean'],
        ], $this->reglasValidacionEtapasMultimedia()), $this->mensajesValidacionEtapasMultimedia());

        $pubPrevia = $this->publicacionIdEdicion !== null
            ? PublicacionCanal::query()->findOrFail($this->publicacionIdEdicion)
            : null;

        $procesado = $this->procesarEtapasMultimediaParaGuardar('canal', $pubPrevia?->etapas_json);
        if ($procesado === false) {
            return;
        }

        $payload = [
            'titulo' => trim($datos['titulo']),
            'slug' => $datos['slug'],
            'tipo_publicacion_id' => (int) $datos['tipo_publicacion_id'],
            'resumen' => trim($datos['resumen']),
            'etapas_json' => $procesado['etapas'],
            'url_video' => trim((string) $datos['url_video']) !== '' ? trim((string) $datos['url_video']) : null,
            'url_recurso' => trim((string) $datos['url_recurso']) !== '' ? trim((string) $datos['url_recurso']) : null,
            'duracion_texto' => trim((string) $datos['duracion_texto']) !== '' ? trim((string) $datos['duracion_texto']) : null,
            'estado_id' => (int) $datos['estado_id'],
            'destacada' => (bool) $datos['destacada'],
            'comentarios_habilitados' => (bool) $datos['comentarios_habilitados'],
        ];

        try {
            DB::transaction(function () use ($datos, $payload): void {
                if ($this->publicacionIdEdicion !== null) {
                    $pub = PublicacionCanal::query()->findOrFail($this->publicacionIdEdicion);
                    if ((int) $datos['estado_id'] === EstadoPublicacionEnum::PUBLICADO->value && $pub->publicado_en === null) {
                        $payload['publicado_en'] = now();
                    }
                    $pub->update($payload);
                } else {
                    $payload['usuario_id'] = Auth::id();
                    if ((int) $datos['estado_id'] === EstadoPublicacionEnum::PUBLICADO->value) {
                        $payload['publicado_en'] = now();
                    }
                    PublicacionCanal::query()->create($payload);
                }
            });
        } catch (Throwable $e) {
            app(ServicioBloquesMultimedia::class)->eliminarRutasSeguras($procesado['archivos_nuevos']);
            throw $e;
        }

        $this->limpiarRutasMultimediaObsoletas($procesado['rutas_previas'], $procesado['etapas']);
        $this->resetearEtapasMultimedia();
        $this->mostrarModal = false;
        $this->publicacionIdEdicion = null;
        $this->dispatch('alerta', mensaje: 'Publicación del canal guardada.', tipo: 'success');
    }

    public function eliminar(int $publicacionId, ServicioBloquesMultimedia $servicioMultimedia): void
    {
        $this->autorizarGestion();
        $rutasEliminar = [];
        DB::transaction(function () use ($publicacionId, $servicioMultimedia, &$rutasEliminar): void {
            $pub = PublicacionCanal::query()->findOrFail($publicacionId);
            $rutasEliminar = $servicioMultimedia->extraerRutasInternas($pub->etapas_json);
            $pub->comentarios()->delete();
            $pub->intentosQuizTemario()->delete();
            $pub->delete();
        });
        $servicioMultimedia->eliminarRutasSeguras($rutasEliminar);
        $this->dispatch('alerta', mensaje: 'Publicación eliminada.', tipo: 'info');
    }

    private function autorizarGestion(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('canal.gestionar')) {
            abort(403, 'No tienes permisos para administrar el canal.');
        }
    }

    protected function autorizarSubidaArchivos(): void
    {
        $this->autorizarGestion();
    }

    public function render()
    {
        /** @var Usuario|null $usuarioActual */
        $usuarioActual = Auth::user();
        if (! $usuarioActual || ! $usuarioActual->tienePermiso('canal.ver')) {
            abort(403, 'No tienes permisos para acceder al módulo de canal.');
        }

        $termino = trim($this->busqueda);
        $terminoSeguro = addcslashes($termino, '%_\\');

        return view('livewire.admin.gestion-canal', [
            'publicaciones' => PublicacionCanal::query()
                ->when($termino !== '', fn ($q) => $q->whereLike('titulo', "%{$terminoSeguro}%"))
                ->latest('id')
                ->paginate(12),
            'tipos' => TipoPublicacionCanalEnum::opciones(),
            'estados' => EstadoPublicacionEnum::opciones(),
            'puedeGestionar' => (bool) Auth::user()?->tienePermiso('canal.gestionar'),
        ]);
    }
}
