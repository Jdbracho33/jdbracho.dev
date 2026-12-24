<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoComentarioEnum;
use App\Enums\EstadoPublicacionEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\Articulo;
use App\Models\CategoriaContenido;
use App\Models\Comentario;
use App\Models\ConfiguracionSitio;
use App\Models\Etiqueta;
use App\Models\Usuario;
use App\Services\ServicioAcademia;
use App\Services\ServicioAuditoria;
use App\Services\ServicioBloquesMultimedia;
use App\Traits\ConConstructorMultimedia;
use App\Traits\ConOrdenamientoTabla;
use App\Traits\ConSubidaAutorizada;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('components.layouts.admin', ['titulo' => 'Blog Técnico y Moderación', 'moduloActivo' => 'blog'])]
class GestionBlog extends Component
{
    use ConConstructorMultimedia;
    use ConOrdenamientoTabla;
    use ConSubidaAutorizada;
    use WithPagination;

    protected function columnasOrdenables(): array
    {
        return [
            'titulo' => 'articulos.titulo',
            'vistas' => 'articulos.vistas',
            'estado_id' => 'articulos.estado_id',
        ];
    }

    public string $pestana = 'articulos';

    public string $busqueda = '';

    public string $filtroEstadoComentario = '';

    public bool $mostrarModalArticulo = false;

    #[Locked]
    public ?int $articuloIdEdicion = null;

    public ?int $categoria_id = null;

    public string $titulo = '';

    public string $slug = '';

    public string $extracto = '';

    public string $contenido_markdown = '';

    public string $etiquetas_texto = '';

    public int $estado_id = 2;

    public int $visibilidad_id = 1;

    public bool $destacado = false;

    public bool $comentarios_habilitados = true;

    public function updatedBusqueda(): void
    {
        $this->resetPage('pag_articulos');
        $this->resetPage('pag_comentarios');
    }

    public function updatedFiltroEstadoComentario(): void
    {
        $this->resetPage('pag_comentarios');
    }

    public function updatedMostrarModalArticulo(bool $valor): void
    {
        if (! $valor) {
            $this->resetearEtapasMultimedia();
        }
    }

    public function cambiarPestana(string $pestana): void
    {
        if (in_array($pestana, ['articulos', 'comentarios'], true)) {
            $this->resetValidation();
            $this->pestana = $pestana;
            $this->resetPage('pag_articulos');
            $this->resetPage('pag_comentarios');
        }
    }

    public function abrirModalCrear(): void
    {
        $this->autorizarGestion();
        $this->resetValidation();
        $this->resetearEtapasMultimedia();

        $this->articuloIdEdicion = null;
        $this->categoria_id = CategoriaContenido::query()->whereIn('tipo', ['blog', 'general'])->value('id');
        $this->titulo = '';
        $this->slug = '';
        $this->extracto = '';
        $this->contenido_markdown = "## Introducción\n\nEscribe aquí tu artículo técnico en Markdown.\n\n```php\n// Código de ejemplo\n```";
        $this->etiquetas_texto = 'Laravel 12, Livewire 3';
        $this->estado_id = EstadoPublicacionEnum::PUBLICADO->value;
        $this->visibilidad_id = VisibilidadContenidoEnum::PUBLICA->value;
        $this->destacado = false;
        $this->comentarios_habilitados = true;
        $this->mostrarModalArticulo = true;
    }

    public function abrirModalEditar(int $articuloId): void
    {
        $this->autorizarGestion();
        $articulo = Articulo::query()->with('etiquetas')->findOrFail($articuloId);

        $this->resetValidation();
        $this->articuloIdEdicion = $articulo->id;
        $this->categoria_id = $articulo->categoria_id;
        $this->titulo = $articulo->titulo;
        $this->slug = $articulo->slug;
        $this->extracto = $articulo->extracto;
        $this->contenido_markdown = $articulo->contenido_markdown;
        $this->etiquetas_texto = $articulo->etiquetas->pluck('nombre')->implode(', ');
        $this->estado_id = $articulo->estado_id->value;
        $this->visibilidad_id = $articulo->visibilidad_id->value;
        $this->destacado = $articulo->destacado;
        $this->comentarios_habilitados = (bool) ($articulo->comentarios_habilitados ?? true);
        $this->cargarEtapasMultimedia($articulo->etapas_json);
        $this->mostrarModalArticulo = true;
    }

    public function guardarArticulo(ServicioAcademia $servicioAcademia): void
    {
        $this->autorizarGestion();
        $this->slug = rtrim(Str::limit(Str::slug($this->slug ?: $this->titulo), 180, ''), '-');

        $tieneEtapas = $this->etapasMultimedia !== [];

        $datos = $this->validate(array_merge([
            'categoria_id' => ['nullable', 'integer', 'exists:categorias_contenido,id'],
            'titulo' => ['required', 'string', 'min:4', 'max:200'],
            'slug' => ['required', 'string', 'max:180', Rule::unique('articulos', 'slug')->ignore($this->articuloIdEdicion)],
            'extracto' => ['required', 'string', 'min:10', 'max:360'],
            'contenido_markdown' => $tieneEtapas ? ['nullable', 'string', 'max:100000'] : ['required', 'string', 'min:20', 'max:100000'],
            'etiquetas_texto' => ['nullable', 'string', 'max:500'],
            'estado_id' => ['required', 'integer', 'in:1,2,3'],
            'visibilidad_id' => ['required', 'integer', 'in:1,2,3,4'],
            'destacado' => ['boolean'],
            'comentarios_habilitados' => ['boolean'],
        ], $this->reglasValidacionEtapasMultimedia()), $this->mensajesValidacionEtapasMultimedia());

        $articuloPrevio = $this->articuloIdEdicion !== null
            ? Articulo::query()->findOrFail($this->articuloIdEdicion)
            : null;

        $procesado = $this->procesarEtapasMultimediaParaGuardar('blog', $articuloPrevio?->etapas_json);
        if ($procesado === false) {
            return;
        }

        $nombresEtiquetas = array_slice(array_values(array_filter(array_map('trim', explode(',', $this->etiquetas_texto)))), 0, 20);
        $textoLectura = (string) ($datos['contenido_markdown'] ?? '');
        foreach ($procesado['etapas'] ?? [] as $et) {
            $textoLectura .= "\n".(string) ($et['contenido'] ?? '');
        }

        try {
            DB::transaction(function () use ($datos, $nombresEtiquetas, $servicioAcademia, $procesado, $textoLectura): void {
                $payload = [
                    'categoria_id' => $datos['categoria_id'] ?: null,
                    'titulo' => trim($datos['titulo']),
                    'slug' => $datos['slug'],
                    'extracto' => trim($datos['extracto']),
                    'contenido_markdown' => trim((string) ($datos['contenido_markdown'] ?? '')),
                    'etapas_json' => $procesado['etapas'],
                    'estado_id' => (int) $datos['estado_id'],
                    'visibilidad_id' => (int) $datos['visibilidad_id'],
                    'tiempo_lectura_min' => $servicioAcademia->calcularTiempoLectura($textoLectura),
                    'destacado' => (bool) $datos['destacado'],
                    'comentarios_habilitados' => (bool) $datos['comentarios_habilitados'],
                ];

                if ($this->articuloIdEdicion !== null) {
                    $articulo = Articulo::query()->findOrFail($this->articuloIdEdicion);
                    if ((int) $datos['estado_id'] === EstadoPublicacionEnum::PUBLICADO->value && $articulo->publicado_en === null) {
                        $payload['publicado_en'] = now();
                    }
                    $articulo->update($payload);
                } else {
                    $payload['usuario_id'] = Auth::id();
                    if ((int) $datos['estado_id'] === EstadoPublicacionEnum::PUBLICADO->value) {
                        $payload['publicado_en'] = now();
                    }
                    $articulo = Articulo::query()->create($payload);
                }

                $idsEtiquetas = [];
                foreach ($nombresEtiquetas as $nombre) {
                    $slugTag = rtrim(Str::limit(Str::slug($nombre), 100, ''), '-');
                    if ($slugTag === '') {
                        continue;
                    }
                    try {
                        $etiqueta = Etiqueta::query()->firstOrCreate(
                            ['slug' => $slugTag],
                            ['nombre' => mb_substr($nombre, 0, 80)]
                        );
                    } catch (UniqueConstraintViolationException) {
                        $etiqueta = Etiqueta::query()->where('slug', $slugTag)->firstOrFail();
                    }
                    $idsEtiquetas[] = $etiqueta->id;
                }
                $articulo->etiquetas()->sync(array_values(array_unique($idsEtiquetas)));
            });
        } catch (Throwable $e) {
            app(ServicioBloquesMultimedia::class)->eliminarRutasSeguras($procesado['archivos_nuevos']);
            throw $e;
        }

        $this->limpiarRutasMultimediaObsoletas($procesado['rutas_previas'], $procesado['etapas']);
        $this->resetearEtapasMultimedia();
        $this->resetValidation();
        $this->mostrarModalArticulo = false;
        $this->articuloIdEdicion = null;
        $this->dispatch('alerta', mensaje: 'Artículo guardado correctamente.', tipo: 'success');
    }

    public function eliminarArticulo(int $articuloId, ServicioBloquesMultimedia $servicioMultimedia): void
    {
        $this->autorizarGestion();
        $rutasEliminar = [];
        DB::transaction(function () use ($articuloId, $servicioMultimedia, &$rutasEliminar): void {
            $articulo = Articulo::query()->findOrFail($articuloId);
            $rutasEliminar = $servicioMultimedia->extraerRutasInternas($articulo->etapas_json);
            // Limpiar comentarios polimórficos asociados para evitar registros huérfanos
            $articulo->comentarios()->delete();
            $articulo->intentosQuizTemario()->delete();
            $articulo->delete();
        });
        $servicioMultimedia->eliminarRutasSeguras($rutasEliminar);
        $this->dispatch('alerta', mensaje: 'Artículo eliminado.', tipo: 'info');
    }

    public function alternarComentariosArticulo(int $articuloId): void
    {
        $this->autorizarGestion();
        $articulo = Articulo::query()->findOrFail($articuloId);
        $nuevo = ! (bool) ($articulo->comentarios_habilitados ?? true);
        $articulo->update(['comentarios_habilitados' => $nuevo]);
        $this->dispatch('alerta', mensaje: $nuevo ? 'Comentarios habilitados en el artículo.' : 'Comentarios desactivados en el artículo.', tipo: 'info');
    }

    public function moderarComentario(int $comentarioId, int $nuevoEstado): void
    {
        $this->autorizarGestion();
        if (! in_array($nuevoEstado, [1, 2, 3], true)) {
            return;
        }

        $comentario = Comentario::query()->findOrFail($comentarioId);
        $comentario->update([
            'estado_comentario_id' => $nuevoEstado,
        ]);

        ServicioAuditoria::registrar(
            'comentario.moderado',
            "Cambió estado del comentario #{$comentario->id} ({$comentario->autor_nombre}) a ".EstadoComentarioEnum::from($nuevoEstado)->etiqueta().'.',
            Comentario::class,
            $comentario->id
        );

        $this->dispatch('alerta', mensaje: 'Estado del comentario actualizado.', tipo: 'success');
    }

    public function aprobarTodosPendientes(): void
    {
        $this->autorizarGestion();
        $actualizados = Comentario::query()
            ->where('estado_comentario_id', EstadoComentarioEnum::PENDIENTE->value)
            ->update(['estado_comentario_id' => EstadoComentarioEnum::APROBADO->value]);

        if ($actualizados > 0) {
            ServicioAuditoria::registrar(
                'comentario.aprobacion_masiva',
                "Aprobó masivamente {$actualizados} comentario(s) pendiente(s)."
            );
        }

        $this->dispatch('alerta', mensaje: $actualizados > 0 ? "{$actualizados} comentario(s) aprobado(s)." : 'No hay comentarios pendientes.', tipo: 'success');
    }

    public function alternarComentariosGlobal(): void
    {
        $this->autorizarConfiguracion();
        $nuevo = false;
        $configId = null;

        DB::transaction(function () use (&$nuevo, &$configId): void {
            $config = ConfiguracionSitio::query()->orderBy('id')->lockForUpdate()->first()
                ?? ConfiguracionSitio::query()->create(ConfiguracionSitio::valoresPorDefecto());
            $nuevo = ! $config->comentariosHabilitadosGlobal();
            $config->update(['comentarios_habilitados_global' => $nuevo]);
            $configId = $config->id;
        });

        ServicioAuditoria::registrar(
            'configuracion.comentarios_global',
            $nuevo ? 'Activó los comentarios globalmente en la plataforma.' : 'Desactivó los comentarios globalmente en la plataforma.',
            ConfiguracionSitio::class,
            $configId
        );

        $this->dispatch('alerta', mensaje: $nuevo ? 'Comentarios activados en toda la plataforma.' : 'Comentarios desactivados globalmente.', tipo: 'info');
    }

    public function alternarAutoAprobacionComentarios(): void
    {
        $this->autorizarConfiguracion();
        $nuevo = false;
        $configId = null;

        DB::transaction(function () use (&$nuevo, &$configId): void {
            $config = ConfiguracionSitio::query()->orderBy('id')->lockForUpdate()->first()
                ?? ConfiguracionSitio::query()->create(ConfiguracionSitio::valoresPorDefecto());
            $nuevo = ! $config->comentariosAutoaprobados();
            $config->update(['comentarios_autoaprobados' => $nuevo]);
            $configId = $config->id;
        });

        ServicioAuditoria::registrar(
            'configuracion.comentarios_autoaprobados',
            $nuevo ? 'Activó la aprobación automática por defecto para comentarios.' : 'Activó la moderación manual previa para nuevos comentarios.',
            ConfiguracionSitio::class,
            $configId
        );

        $this->dispatch('alerta', mensaje: $nuevo ? 'Todos los comentarios se aprobarán automáticamente.' : 'Los nuevos comentarios pasarán a moderación manual.', tipo: 'info');
    }

    public function eliminarComentario(int $comentarioId): void
    {
        $this->autorizarGestion();
        $comentario = Comentario::query()->findOrFail($comentarioId);
        $autor = $comentario->autor_nombre;
        $comentario->delete();

        ServicioAuditoria::registrar(
            'comentario.eliminado',
            "Eliminó permanentemente el comentario #{$comentarioId} de {$autor}.",
            Comentario::class,
            $comentarioId
        );

        $this->dispatch('alerta', mensaje: 'Comentario eliminado.', tipo: 'info');
    }

    private function autorizarGestion(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('blog.gestionar')) {
            abort(403, 'No tienes permisos para gestionar el blog técnico.');
        }
    }

    private function autorizarConfiguracion(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->activo || ! $usuario->tienePermiso('configuracion.gestionar')) {
            abort(403, 'Solo el Super Administrador o usuarios con permiso de configuración pueden cambiar ajustes globales.');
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
        if (! $usuarioActual || ! $usuarioActual->tienePermiso('blog.ver')) {
            abort(403, 'No tienes permisos para acceder al módulo de blog.');
        }

        $termino = trim($this->busqueda);
        $terminoSeguro = addcslashes($termino, '%_\\');

        $consultaArticulos = Articulo::query()
            ->with(['categoria', 'etiquetas'])
            ->withCount('comentarios')
            ->when($termino !== '', fn ($q) => $q->whereLike('titulo', "%{$terminoSeguro}%"));
        $this->aplicarOrdenamiento($consultaArticulos, 'articulos.id', 'desc');
        $articulos = $consultaArticulos->paginate(12, ['*'], 'pag_articulos');

        $comentarios = Comentario::query()
            ->with(['usuario', 'comentable'])
            ->when($this->filtroEstadoComentario !== '', fn ($q) => $q->where('estado_comentario_id', (int) $this->filtroEstadoComentario))
            ->when($termino !== '', fn ($q) => $q->where(fn ($s) => $s->whereLike('autor_nombre', "%{$terminoSeguro}%")->orWhereLike('contenido', "%{$terminoSeguro}%")))
            ->latest('id')
            ->paginate(20, ['*'], 'pag_comentarios');

        $config = ConfiguracionSitio::obtener();
        $pendientesCount = Comentario::query()->where('estado_comentario_id', EstadoComentarioEnum::PENDIENTE->value)->count();

        return view('livewire.admin.gestion-blog', [
            'articulos' => $articulos,
            'comentarios' => $comentarios,
            'pendientesCount' => $pendientesCount,
            'comentariosGlobalActivos' => $config->comentariosHabilitadosGlobal(),
            'comentariosAutoAprobados' => $config->comentariosAutoaprobados(),
            'puedeConfigurarGlobal' => (bool) Auth::user()?->tienePermiso('configuracion.gestionar'),
            'categorias' => CategoriaContenido::query()->whereIn('tipo', ['blog', 'general'])->orderBy('nombre')->get(),
            'estados' => EstadoPublicacionEnum::opciones(),
            'visibilidades' => VisibilidadContenidoEnum::opciones(),
            'estadosComentario' => EstadoComentarioEnum::opciones(),
            'puedeGestionar' => (bool) Auth::user()?->tienePermiso('blog.gestionar'),
        ]);
    }
}
