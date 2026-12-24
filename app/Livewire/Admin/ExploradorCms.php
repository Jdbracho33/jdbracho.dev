<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\ArchivoMedia;
use App\Models\Carpeta;
use App\Models\Pagina;
use App\Models\Usuario;
use App\Services\ServicioAuditoria;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use App\Traits\ConOrdenamientoTabla;
use App\Traits\ConSubidaAutorizada;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin', ['titulo' => 'Explorador de Carpetas y Páginas', 'moduloActivo' => 'explorador'])]
class ExploradorCms extends Component
{
    use ConOrdenamientoTabla;
    use ConSubidaAutorizada;

    protected function columnasOrdenables(): array
    {
        return [
            'titulo' => 'paginas.titulo',
            'estado_id' => 'paginas.estado_id',
            'vistas' => 'paginas.vistas',
            'orden' => 'paginas.orden',
        ];
    }

    #[Locked]
    public ?int $carpetaActualId = null;

    public string $pestana = 'contenido';

    public string $busqueda = '';

    // Modal Carpeta
    public bool $mostrarModalCarpeta = false;

    #[Locked]
    public ?int $carpetaIdEdicion = null;

    public ?int $carpeta_padre_id = null;

    public string $carpeta_nombre = '';

    public string $carpeta_slug = '';

    public string $carpeta_descripcion = '';

    public string $carpeta_color = 'indigo';

    public int $carpeta_orden = 0;

    public int $carpeta_visibilidad_id = 1;

    public bool $carpeta_mostrar_en_menu = false;

    public bool $carpeta_mostrar_en_portada = false;

    public bool $carpeta_activa = true;

    // Modal Nueva Página
    public bool $mostrarModalPagina = false;

    public string $pagina_titulo = '';

    public string $pagina_slug = '';

    public ?int $pagina_carpeta_id = null;

    public string $pagina_plantilla = 'estandar';

    public int $pagina_estado_id = 1;

    public int $pagina_visibilidad_id = 1;

    public string $pagina_extracto = '';

    // Modal Mover Página
    public bool $mostrarModalMoverPagina = false;

    #[Locked]
    public ?int $paginaIdMover = null;

    public ?int $destinoCarpetaId = null;

    // Biblioteca Media
    public $archivoSubida = null;

    public string $media_alt_texto = '';

    public function seleccionarCarpeta(?int $carpetaId): void
    {
        if ($carpetaId !== null && ! Carpeta::query()->whereKey($carpetaId)->exists()) {
            $this->carpetaActualId = null;

            return;
        }

        $this->carpetaActualId = $carpetaId;
    }

    public function cambiarPestana(string $pestana): void
    {
        if (in_array($pestana, ['contenido', 'media'], true)) {
            $this->pestana = $pestana;
        }
    }

    public function abrirModalCrearCarpeta(): void
    {
        $this->autorizarGestion();

        $this->resetValidation();
        $this->carpetaIdEdicion = null;
        $this->carpeta_padre_id = $this->carpetaActualId;
        $this->carpeta_nombre = '';
        $this->carpeta_slug = '';
        $this->carpeta_descripcion = '';
        $this->carpeta_color = 'indigo';
        $this->carpeta_orden = 0;
        $this->carpeta_visibilidad_id = VisibilidadContenidoEnum::PUBLICA->value;
        $this->carpeta_mostrar_en_menu = false;
        $this->carpeta_mostrar_en_portada = false;
        $this->carpeta_activa = true;
        $this->mostrarModalCarpeta = true;
    }

    public function abrirModalEditarCarpeta(int $carpetaId): void
    {
        $this->autorizarGestion();

        $carpeta = Carpeta::query()->findOrFail($carpetaId);

        $this->resetValidation();
        $this->carpetaIdEdicion = $carpeta->id;
        $this->carpeta_padre_id = $carpeta->carpeta_padre_id;
        $this->carpeta_nombre = $carpeta->nombre;
        $this->carpeta_slug = $carpeta->slug;
        $this->carpeta_descripcion = (string) ($carpeta->descripcion ?? '');
        $this->carpeta_color = $carpeta->color;
        $this->carpeta_orden = $carpeta->orden;
        $this->carpeta_visibilidad_id = $carpeta->visibilidad_id->value;
        $this->carpeta_mostrar_en_menu = $carpeta->mostrar_en_menu;
        $this->carpeta_mostrar_en_portada = $carpeta->mostrar_en_portada;
        $this->carpeta_activa = $carpeta->activa;
        $this->mostrarModalCarpeta = true;
    }

    public function updatedCarpetaNombre(string $valor): void
    {
        if ($this->carpetaIdEdicion === null && trim($this->carpeta_slug) === '') {
            $this->carpeta_slug = Str::slug($valor);
        }
    }

    public function guardarCarpeta(ServicioCarpetas $servicioCarpetas): void
    {
        $this->autorizarGestion();

        $datos = $this->validate([
            'carpeta_nombre' => ['required', 'string', 'min:2', 'max:120'],
            'carpeta_slug' => ['nullable', 'string', 'max:120'],
            'carpeta_padre_id' => ['nullable', 'integer', 'exists:carpetas,id'],
            'carpeta_descripcion' => ['nullable', 'string', 'max:1000'],
            'carpeta_color' => ['required', 'string', 'in:indigo,emerald,sky,amber,violet,rose,slate'],
            'carpeta_orden' => ['integer', 'min:0', 'max:9999'],
            'carpeta_visibilidad_id' => ['required', 'integer', 'in:1,2,3,4'],
            'carpeta_mostrar_en_menu' => ['boolean'],
            'carpeta_mostrar_en_portada' => ['boolean'],
            'carpeta_activa' => ['boolean'],
        ], [
            'carpeta_nombre.required' => 'El nombre de la carpeta es obligatorio.',
        ]);

        $payload = [
            'carpeta_padre_id' => $datos['carpeta_padre_id'] ?: null,
            'nombre' => $datos['carpeta_nombre'],
            'slug' => $datos['carpeta_slug'] ?: Str::slug($datos['carpeta_nombre']),
            'descripcion' => $datos['carpeta_descripcion'],
            'color' => $datos['carpeta_color'],
            'orden' => $datos['carpeta_orden'],
            'visibilidad_id' => $datos['carpeta_visibilidad_id'],
            'mostrar_en_menu' => $datos['carpeta_mostrar_en_menu'],
            'mostrar_en_portada' => $datos['carpeta_mostrar_en_portada'],
            'activa' => $datos['carpeta_activa'],
        ];

        try {
            if ($this->carpetaIdEdicion !== null) {
                $carpeta = Carpeta::query()->findOrFail($this->carpetaIdEdicion);
                $servicioCarpetas->actualizar($carpeta, $payload);
                $mensaje = 'Carpeta actualizada y rutas sincronizadas correctamente.';
            } else {
                /** @var Usuario $autor */
                $autor = Auth::user();
                $servicioCarpetas->crear($payload, $autor);
                $mensaje = 'Carpeta creada correctamente.';
            }
        } catch (DomainException $e) {
            $this->addError('carpeta_slug', $e->getMessage());

            return;
        }

        $this->mostrarModalCarpeta = false;
        $this->carpetaIdEdicion = null;
        $this->dispatch('alerta', mensaje: $mensaje, tipo: 'success');
    }

    public function eliminarCarpeta(int $carpetaId, ServicioCarpetas $servicioCarpetas): void
    {
        $this->autorizarGestion();

        $carpeta = Carpeta::query()->findOrFail($carpetaId);
        $nombreCarpeta = $carpeta->nombre;
        $rutaCarpeta = $carpeta->ruta_completa;
        try {
            $servicioCarpetas->eliminar($carpeta);
            if ($this->carpetaActualId === $carpetaId) {
                $this->carpetaActualId = $carpeta->carpeta_padre_id;
            }
            ServicioAuditoria::registrar(
                'cms.carpeta_eliminada',
                "Eliminó la carpeta '{$nombreCarpeta}' (/{$rutaCarpeta}).",
                Carpeta::class,
                $carpetaId
            );
            $this->dispatch('alerta', mensaje: 'Carpeta eliminada correctamente.', tipo: 'info');
        } catch (DomainException $e) {
            $this->dispatch('alerta', mensaje: $e->getMessage(), tipo: 'error');
        }
    }

    public function abrirModalCrearPagina(): void
    {
        $this->autorizarGestion();

        $this->resetValidation();
        $this->pagina_titulo = '';
        $this->pagina_slug = '';
        $this->pagina_carpeta_id = $this->carpetaActualId;
        $this->pagina_plantilla = 'estandar';
        $this->pagina_estado_id = EstadoPublicacionEnum::BORRADOR->value;
        $this->pagina_visibilidad_id = VisibilidadContenidoEnum::PUBLICA->value;
        $this->pagina_extracto = '';
        $this->mostrarModalPagina = true;
    }

    public function updatedPaginaTitulo(string $valor): void
    {
        if (trim($this->pagina_slug) === '') {
            $this->pagina_slug = Str::slug($valor);
        }
    }

    public function crearPagina(ServicioPaginas $servicioPaginas): void
    {
        $this->autorizarGestion();

        $datos = $this->validate([
            'pagina_titulo' => ['required', 'string', 'min:2', 'max:180'],
            'pagina_slug' => ['nullable', 'string', 'max:140'],
            'pagina_carpeta_id' => ['nullable', 'integer', 'exists:carpetas,id'],
            'pagina_plantilla' => ['required', 'string', 'in:estandar,landing,documentacion,ancho_completo'],
            'pagina_estado_id' => ['required', 'integer', 'in:1,2,3'],
            'pagina_visibilidad_id' => ['required', 'integer', 'in:1,2,3,4'],
            'pagina_extracto' => ['nullable', 'string', 'max:500'],
        ], [
            'pagina_titulo.required' => 'El título de la página es obligatorio.',
        ]);

        try {
            /** @var Usuario $autor */
            $autor = Auth::user();
            $pagina = $servicioPaginas->crear([
                'carpeta_id' => $datos['pagina_carpeta_id'] ?: null,
                'titulo' => $datos['pagina_titulo'],
                'slug' => $datos['pagina_slug'] ?: Str::slug($datos['pagina_titulo']),
                'plantilla' => $datos['pagina_plantilla'],
                'estado_id' => $datos['pagina_estado_id'],
                'visibilidad_id' => $datos['pagina_visibilidad_id'],
                'extracto' => $datos['pagina_extracto'],
            ], $autor);
        } catch (DomainException $e) {
            $this->addError('pagina_slug', $e->getMessage());

            return;
        }

        $this->mostrarModalPagina = false;
        $this->redirectRoute('admin.paginas.editar', ['pagina' => $pagina->id], navigate: false);
    }

    public function duplicarPagina(int $paginaId, ServicioPaginas $servicioPaginas): void
    {
        $this->autorizarGestion();

        $pagina = Pagina::query()->findOrFail($paginaId);
        /** @var Usuario $autor */
        $autor = Auth::user();

        try {
            $servicioPaginas->duplicar($pagina, $autor);
            $this->dispatch('alerta', mensaje: 'Página duplicada con todos sus bloques en estado Borrador.', tipo: 'success');
        } catch (DomainException $e) {
            $this->dispatch('alerta', mensaje: $e->getMessage(), tipo: 'error');
        }
    }

    public function abrirModalMoverPagina(int $paginaId): void
    {
        $this->autorizarGestion();

        $pagina = Pagina::query()->findOrFail($paginaId);
        $this->resetValidation();
        $this->paginaIdMover = $pagina->id;
        $this->destinoCarpetaId = $pagina->carpeta_id;
        $this->mostrarModalMoverPagina = true;
    }

    public function confirmarMoverPagina(ServicioPaginas $servicioPaginas): void
    {
        $this->autorizarGestion();

        if ($this->paginaIdMover === null) {
            return;
        }

        $this->validate([
            'destinoCarpetaId' => ['nullable', 'integer', 'exists:carpetas,id'],
        ]);

        $pagina = Pagina::query()->findOrFail($this->paginaIdMover);
        try {
            $servicioPaginas->moverACarpeta($pagina, $this->destinoCarpetaId ?: null);
        } catch (DomainException $e) {
            $this->addError('destinoCarpetaId', $e->getMessage());

            return;
        }

        $this->mostrarModalMoverPagina = false;
        $this->paginaIdMover = null;
        $this->dispatch('alerta', mensaje: 'Página movida y ruta actualizada correctamente.', tipo: 'success');
    }

    public function eliminarPagina(int $paginaId): void
    {
        $this->autorizarGestion();

        $tituloPagina = null;
        $rutaPagina = null;

        DB::transaction(function () use ($paginaId, &$tituloPagina, &$rutaPagina): void {
            $pagina = Pagina::query()->findOrFail($paginaId);
            $tituloPagina = $pagina->titulo;
            $rutaPagina = $pagina->ruta_completa;
            $pagina->delete();
        });

        ServicioAuditoria::registrar(
            'cms.pagina_eliminada',
            "Eliminó la página '{$tituloPagina}' (/{$rutaPagina}).",
            Pagina::class,
            $paginaId
        );

        $this->dispatch('alerta', mensaje: 'Página eliminada.', tipo: 'info');
    }

    public function subirMedia(): void
    {
        $this->autorizarGestion();

        $this->validate([
            'archivoSubida' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf,zip,txt,md'],
            'media_alt_texto' => ['nullable', 'string', 'max:200'],
        ], [
            'archivoSubida.required' => 'Selecciona un archivo para subir.',
            'archivoSubida.max' => 'El archivo no puede superar los 10 MB.',
            'archivoSubida.mimes' => 'Formato no permitido. Usa imágenes seguras (JPG, PNG, WEBP, GIF), PDF, ZIP, TXT o MD.',
        ]);

        $subcarpeta = $this->carpetaActualId ? "media/carpeta-{$this->carpetaActualId}" : 'media/general';
        $ruta = $this->archivoSubida->store($subcarpeta, 'public');

        try {
            ArchivoMedia::query()->create([
                'carpeta_id' => $this->carpetaActualId,
                'nombre_original' => mb_substr(basename($this->archivoSubida->getClientOriginalName()), 0, 200),
                'nombre_archivo' => basename($ruta),
                'ruta' => $ruta,
                'disco' => 'public',
                'tipo_mime' => (string) ($this->archivoSubida->getMimeType() ?: 'application/octet-stream'),
                'tamano_bytes' => (int) $this->archivoSubida->getSize(),
                'alt_texto' => trim($this->media_alt_texto) !== '' ? trim($this->media_alt_texto) : null,
                'usuario_id' => Auth::id(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($ruta);
            throw $e;
        }

        $this->resetValidation();
        $this->reset(['archivoSubida', 'media_alt_texto']);
        $this->dispatch('alerta', mensaje: 'Archivo agregado a la biblioteca media.', tipo: 'success');
    }

    public function eliminarMedia(int $mediaId): void
    {
        $this->autorizarGestion();

        $disco = 'public';
        $ruta = null;

        DB::transaction(function () use ($mediaId, &$disco, &$ruta): void {
            $media = ArchivoMedia::query()->findOrFail($mediaId);
            $disco = $media->disco ?: 'public';
            $ruta = $media->ruta;
            $media->delete();
        });

        if ($ruta) {
            Storage::disk($disco)->delete($ruta);
        }

        $this->dispatch('alerta', mensaje: 'Archivo eliminado de la biblioteca media.', tipo: 'info');
    }

    private function autorizarGestion(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('explorador.gestionar')) {
            abort(403, 'No tienes permisos para modificar carpetas, páginas o archivos media.');
        }
    }

    protected function autorizarSubidaArchivos(): void
    {
        $this->autorizarGestion();
    }

    public function render(ServicioCarpetas $servicioCarpetas)
    {
        /** @var Usuario|null $usuarioActual */
        $usuarioActual = Auth::user();
        if (! $usuarioActual || ! $usuarioActual->tienePermiso('explorador.ver')) {
            abort(403, 'No tienes permisos para acceder al explorador CMS.');
        }

        $arbolPlano = $servicioCarpetas->obtenerListaPlanaConNivel();
        $mapaArbol = $arbolPlano->keyBy('id');
        $carpetaActual = $this->carpetaActualId
            ? $mapaArbol->get($this->carpetaActualId)
            : null;

        $termino = trim($this->busqueda);
        $terminoSeguro = addcslashes($termino, '%_\\');

        $subcarpetas = $this->pestana === 'contenido'
            ? Carpeta::query()
                ->withCount(['subcarpetas', 'paginas'])
                ->when(
                    $termino !== '',
                    fn ($q) => $q->where(fn ($sub) => $sub->whereLike('nombre', "%{$terminoSeguro}%")->orWhereLike('ruta_completa', "%{$terminoSeguro}%")),
                    fn ($q) => $q->where('carpeta_padre_id', $this->carpetaActualId)
                )
                ->orderBy('orden')
                ->orderBy('nombre')
                ->get()
            : collect();

        $paginas = collect();
        if ($this->pestana === 'contenido') {
            $consultaPaginas = Pagina::query()
                ->with('carpeta')
                ->withCount('bloques')
                ->when(
                    $termino !== '',
                    fn ($q) => $q->where(fn ($sub) => $sub->whereLike('titulo', "%{$terminoSeguro}%")->orWhereLike('ruta_completa', "%{$terminoSeguro}%")),
                    fn ($q) => $q->where('carpeta_id', $this->carpetaActualId)
                );

            $this->aplicarOrdenamiento($consultaPaginas, 'paginas.orden', 'asc');
            $paginas = $consultaPaginas->orderBy('titulo')->get();
        }

        $archivosMedia = $this->pestana === 'media'
            ? ArchivoMedia::query()
                ->when($this->carpetaActualId !== null, fn ($q) => $q->where('carpeta_id', $this->carpetaActualId))
                ->when($termino !== '', fn ($q) => $q->whereLike('nombre_original', "%{$terminoSeguro}%"))
                ->latest('id')
                ->limit(40)
                ->get()
            : collect();

        // Calcular migas y opciones de carpeta padre en memoria a partir del árbol ya cargado
        $migas = collect();
        if ($carpetaActual instanceof Carpeta) {
            $visitados = [];
            $cursor = $carpetaActual;
            while ($cursor !== null && ! isset($visitados[$cursor->id])) {
                $visitados[$cursor->id] = true;
                $migas->prepend($cursor);
                $cursor = $cursor->carpeta_padre_id ? $mapaArbol->get($cursor->carpeta_padre_id) : null;
            }
        }

        $excluidos = [];
        if ($this->carpetaIdEdicion !== null) {
            $excluidos[$this->carpetaIdEdicion] = true;
            $cola = [$this->carpetaIdEdicion];
            while ($cola !== []) {
                $idActual = array_shift($cola);
                foreach ($arbolPlano as $nodo) {
                    if ((int) $nodo->carpeta_padre_id === $idActual && ! isset($excluidos[$nodo->id])) {
                        $excluidos[$nodo->id] = true;
                        $cola[] = $nodo->id;
                    }
                }
            }
        }
        $carpetasPadreOpciones = $excluidos === []
            ? $arbolPlano
            : $arbolPlano->reject(static fn (Carpeta $c): bool => isset($excluidos[$c->id]))->values();

        return view('livewire.admin.explorador-cms', [
            'arbolPlano' => $arbolPlano,
            'carpetasPadreOpciones' => $carpetasPadreOpciones,
            'carpetaActual' => $carpetaActual,
            'migas' => $migas,
            'subcarpetas' => $subcarpetas,
            'paginas' => $paginas,
            'archivosMedia' => $archivosMedia,
            'puedeGestionar' => (bool) Auth::user()?->tienePermiso('explorador.gestionar'),
            'visibilidades' => VisibilidadContenidoEnum::opciones(),
            'estados' => EstadoPublicacionEnum::opciones(),
            'plantillas' => Pagina::PLANTILLAS,
        ]);
    }
}
