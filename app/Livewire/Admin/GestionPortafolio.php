<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoPublicacionEnum;
use App\Models\ArchivoMedia;
use App\Models\ProyectoPortafolio;
use App\Models\ServicioAgencia;
use App\Models\Usuario;
use App\Services\ServicioBloquesMultimedia;
use App\Services\ServicioSanitizadorHtml;
use App\Traits\ConConstructorMultimedia;
use App\Traits\ConOrdenamientoTabla;
use App\Traits\ConSubidaAutorizada;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('components.layouts.admin', ['titulo' => 'Portafolio y Servicios de Agencia', 'moduloActivo' => 'portafolio'])]
class GestionPortafolio extends Component
{
    use ConConstructorMultimedia;
    use ConOrdenamientoTabla;
    use ConSubidaAutorizada;
    use WithPagination;

    public bool $mostrarPickerMedia = false;

    public string $busquedaMedia = '';

    protected function columnasOrdenables(): array
    {
        return [
            'titulo' => 'proyectos_portafolio.titulo',
            'categoria' => 'proyectos_portafolio.categoria',
            'estado_id' => 'proyectos_portafolio.estado_id',
        ];
    }

    public function abrirPickerMedia(): void
    {
        $this->autorizarGestion();
        $this->busquedaMedia = '';
        $this->mostrarPickerMedia = true;
    }

    public function seleccionarMedia(int $archivoId): void
    {
        $this->autorizarGestion();
        $archivo = ArchivoMedia::query()->findOrFail($archivoId);
        $this->proyecto_imagen_portada = $archivo->url();
        $this->mostrarPickerMedia = false;
        $this->dispatch('alerta', mensaje: 'Imagen de portada seleccionada de la Biblioteca Media.', tipo: 'info');
    }

    public string $pestana = 'proyectos';

    public string $busqueda = '';

    // Modal Proyecto
    public bool $mostrarModalProyecto = false;

    #[Locked]
    public ?int $proyectoIdEdicion = null;

    public string $proyecto_titulo = '';

    public string $proyecto_slug = '';

    public string $proyecto_cliente = '';

    public string $proyecto_categoria = 'Desarrollo Web';

    public string $proyecto_resumen = '';

    public string $proyecto_descripcion_markdown = '';

    public string $proyecto_imagen_portada = '';

    public string $proyecto_tecnologias_texto = '';

    public string $proyecto_url_demo = '';

    public string $proyecto_url_repositorio = '';

    public int $proyecto_estado_id = 2;

    public bool $proyecto_destacado = false;

    public bool $proyecto_comentarios_habilitados = true;

    public int $proyecto_orden = 0;

    // Modal Servicio
    public bool $mostrarModalServicio = false;

    #[Locked]
    public ?int $servicioIdEdicion = null;

    public string $servicio_nombre = '';

    public string $servicio_slug = '';

    public string $servicio_descripcion_corta = '';

    public string $servicio_descripcion_markdown = '';

    public string $servicio_precio_desde_usd = '';

    public string $servicio_periodo_facturacion = 'proyecto';

    public string $servicio_caracteristicas_texto = '';

    public bool $servicio_destacado = false;

    public bool $servicio_activo = true;

    public int $servicio_orden = 0;

    public function updatedBusqueda(): void
    {
        $this->resetPage('pag_proyectos');
        $this->resetPage('pag_servicios');
    }

    public function cambiarPestana(string $pestana): void
    {
        if (in_array($pestana, ['proyectos', 'servicios'], true)) {
            $this->pestana = $pestana;
            $this->resetPage('pag_proyectos');
            $this->resetPage('pag_servicios');
        }
    }

    public function updatedProyectoTitulo(string $valor): void
    {
        if ($this->proyectoIdEdicion === null && trim($this->proyecto_slug) === '') {
            $this->proyecto_slug = Str::slug($valor);
        }
    }

    public function updatedServicioNombre(string $valor): void
    {
        if ($this->servicioIdEdicion === null && trim($this->servicio_slug) === '') {
            $this->servicio_slug = Str::slug($valor);
        }
    }

    public function updatedMostrarModalProyecto(bool $valor): void
    {
        if (! $valor) {
            $this->resetearEtapasMultimedia();
        }
    }

    public function updatedMostrarModalServicio(bool $valor): void
    {
        if (! $valor) {
            $this->resetearEtapasMultimedia();
        }
    }

    public function abrirModalCrearProyecto(): void
    {
        $this->autorizarGestion();

        $this->resetValidation();
        $this->resetearEtapasMultimedia();
        $this->proyectoIdEdicion = null;
        $this->proyecto_titulo = '';
        $this->proyecto_slug = '';
        $this->proyecto_cliente = '';
        $this->proyecto_categoria = 'Desarrollo Web';
        $this->proyecto_resumen = '';
        $this->proyecto_descripcion_markdown = '';
        $this->proyecto_imagen_portada = '';
        $this->proyecto_tecnologias_texto = 'Laravel 12, Livewire 3, Tailwind CSS';
        $this->proyecto_url_demo = '';
        $this->proyecto_url_repositorio = '';
        $this->proyecto_estado_id = EstadoPublicacionEnum::PUBLICADO->value;
        $this->proyecto_destacado = false;
        $this->proyecto_comentarios_habilitados = true;
        $this->proyecto_orden = 0;
        $this->mostrarModalProyecto = true;
    }

    public function abrirModalEditarProyecto(int $proyectoId): void
    {
        $this->autorizarGestion();

        $proyecto = ProyectoPortafolio::query()->findOrFail($proyectoId);
        $this->resetValidation();
        $this->proyectoIdEdicion = $proyecto->id;
        $this->proyecto_titulo = $proyecto->titulo;
        $this->proyecto_slug = $proyecto->slug;
        $this->proyecto_cliente = (string) ($proyecto->cliente ?? '');
        $this->proyecto_categoria = $proyecto->categoria;
        $this->proyecto_resumen = $proyecto->resumen;
        $this->proyecto_descripcion_markdown = (string) ($proyecto->descripcion_markdown ?? '');
        $this->proyecto_imagen_portada = (string) ($proyecto->imagen_portada ?? '');
        $this->proyecto_tecnologias_texto = implode(', ', $proyecto->tecnologias_json ?? []);
        $this->proyecto_url_demo = (string) ($proyecto->url_demo ?? '');
        $this->proyecto_url_repositorio = (string) ($proyecto->url_repositorio ?? '');
        $this->proyecto_estado_id = $proyecto->estado_id->value;
        $this->proyecto_destacado = $proyecto->destacado;
        $this->proyecto_comentarios_habilitados = (bool) ($proyecto->comentarios_habilitados ?? true);
        $this->proyecto_orden = $proyecto->orden;
        $this->cargarEtapasMultimedia($proyecto->etapas_json);
        $this->mostrarModalProyecto = true;
    }

    public function guardarProyecto(): void
    {
        $this->autorizarGestion();

        $slugNorm = rtrim(Str::limit(Str::slug($this->proyecto_slug ?: $this->proyecto_titulo), 160, ''), '-');
        $this->proyecto_slug = $slugNorm;

        $datos = $this->validate(array_merge([
            'proyecto_titulo' => ['required', 'string', 'min:3', 'max:180'],
            'proyecto_slug' => ['required', 'string', 'max:160', Rule::unique('proyectos_portafolio', 'slug')->ignore($this->proyectoIdEdicion)],
            'proyecto_cliente' => ['nullable', 'string', 'max:140'],
            'proyecto_categoria' => ['required', 'string', 'max:80'],
            'proyecto_resumen' => ['required', 'string', 'min:10', 'max:320'],
            'proyecto_descripcion_markdown' => ['nullable', 'string'],
            'proyecto_imagen_portada' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $url = is_scalar($value) ? trim((string) $value) : '';
                    if ($url !== '' && (str_starts_with($url, '#') || ! ServicioSanitizadorHtml::esUrlHttpORelativa($url, true))) {
                        $fail('La URL de la imagen de portada debe ser http(s) o una ruta relativa segura.');
                    }
                },
            ],
            'proyecto_url_demo' => ['nullable', 'url:http,https', 'max:255'],
            'proyecto_url_repositorio' => ['nullable', 'url:http,https', 'max:255'],
            'proyecto_estado_id' => ['required', 'integer', 'in:1,2,3'],
            'proyecto_destacado' => ['boolean'],
            'proyecto_comentarios_habilitados' => ['boolean'],
            'proyecto_orden' => ['integer', 'min:0', 'max:9999'],
            'proyecto_tecnologias_texto' => ['nullable', 'string', 'max:500'],
        ], $this->reglasValidacionEtapasMultimedia()), $this->mensajesValidacionEtapasMultimedia());

        $proyectoPrevio = $this->proyectoIdEdicion !== null
            ? ProyectoPortafolio::query()->findOrFail($this->proyectoIdEdicion)
            : null;

        $procesado = $this->procesarEtapasMultimediaParaGuardar('portafolio', $proyectoPrevio?->etapas_json);
        if ($procesado === false) {
            return;
        }

        $tecnologias = array_values(array_filter(array_map('trim', explode(',', $this->proyecto_tecnologias_texto))));

        try {
            DB::transaction(function () use ($datos, $tecnologias, $procesado): void {
                $payload = [
                    'titulo' => trim($datos['proyecto_titulo']),
                    'slug' => $datos['proyecto_slug'],
                    'cliente' => trim((string) $datos['proyecto_cliente']) !== '' ? trim((string) $datos['proyecto_cliente']) : null,
                    'categoria' => trim($datos['proyecto_categoria']),
                    'resumen' => trim($datos['proyecto_resumen']),
                    'descripcion_markdown' => trim((string) $datos['proyecto_descripcion_markdown']) !== '' ? $datos['proyecto_descripcion_markdown'] : null,
                    'etapas_json' => $procesado['etapas'],
                    'imagen_portada' => trim((string) $datos['proyecto_imagen_portada']) !== '' ? trim((string) $datos['proyecto_imagen_portada']) : null,
                    'tecnologias_json' => $tecnologias,
                    'url_demo' => trim((string) $datos['proyecto_url_demo']) !== '' ? trim((string) $datos['proyecto_url_demo']) : null,
                    'url_repositorio' => trim((string) $datos['proyecto_url_repositorio']) !== '' ? trim((string) $datos['proyecto_url_repositorio']) : null,
                    'estado_id' => (int) $datos['proyecto_estado_id'],
                    'destacado' => (bool) $datos['proyecto_destacado'],
                    'comentarios_habilitados' => (bool) $datos['proyecto_comentarios_habilitados'],
                    'orden' => (int) $datos['proyecto_orden'],
                ];

                if ($this->proyectoIdEdicion !== null) {
                    $proyecto = ProyectoPortafolio::query()->findOrFail($this->proyectoIdEdicion);
                    if ((int) $datos['proyecto_estado_id'] === EstadoPublicacionEnum::PUBLICADO->value && $proyecto->publicado_en === null) {
                        $payload['publicado_en'] = now();
                    }
                    $proyecto->update($payload);
                } else {
                    $payload['usuario_id'] = Auth::id();
                    if ((int) $datos['proyecto_estado_id'] === EstadoPublicacionEnum::PUBLICADO->value) {
                        $payload['publicado_en'] = now();
                    }
                    ProyectoPortafolio::query()->create($payload);
                }
            });
        } catch (Throwable $e) {
            app(ServicioBloquesMultimedia::class)->eliminarRutasSeguras($procesado['archivos_nuevos']);
            throw $e;
        }

        $this->limpiarRutasMultimediaObsoletas($procesado['rutas_previas'], $procesado['etapas']);
        $this->resetearEtapasMultimedia();
        $this->mostrarModalProyecto = false;
        $this->proyectoIdEdicion = null;
        $this->dispatch('alerta', mensaje: 'Proyecto del portafolio guardado correctamente.', tipo: 'success');
    }

    public function eliminarProyecto(int $proyectoId, ServicioBloquesMultimedia $servicioMultimedia): void
    {
        $this->autorizarGestion();
        $rutasEliminar = [];
        DB::transaction(function () use ($proyectoId, $servicioMultimedia, &$rutasEliminar): void {
            $proyecto = ProyectoPortafolio::query()->findOrFail($proyectoId);
            $rutasEliminar = $servicioMultimedia->extraerRutasInternas($proyecto->etapas_json);
            $proyecto->comentarios()->delete();
            $proyecto->intentosQuizTemario()->delete();
            $proyecto->delete();
        });
        $servicioMultimedia->eliminarRutasSeguras($rutasEliminar);
        $this->dispatch('alerta', mensaje: 'Proyecto eliminado del portafolio.', tipo: 'info');
    }

    public function abrirModalCrearServicio(): void
    {
        $this->autorizarGestion();

        $this->resetValidation();
        $this->resetearEtapasMultimedia();
        $this->servicioIdEdicion = null;
        $this->servicio_nombre = '';
        $this->servicio_slug = '';
        $this->servicio_descripcion_corta = '';
        $this->servicio_descripcion_markdown = '';
        $this->servicio_precio_desde_usd = '350';
        $this->servicio_periodo_facturacion = 'proyecto';
        $this->servicio_caracteristicas_texto = "Arquitectura limpia en Laravel 12\nSoporte y documentación técnica";
        $this->servicio_destacado = false;
        $this->servicio_activo = true;
        $this->servicio_orden = 0;
        $this->mostrarModalServicio = true;
    }

    public function abrirModalEditarServicio(int $servicioId): void
    {
        $this->autorizarGestion();

        $servicio = ServicioAgencia::query()->findOrFail($servicioId);
        $this->resetValidation();
        $this->servicioIdEdicion = $servicio->id;
        $this->servicio_nombre = $servicio->nombre;
        $this->servicio_slug = $servicio->slug;
        $this->servicio_descripcion_corta = $servicio->descripcion_corta;
        $this->servicio_descripcion_markdown = (string) ($servicio->descripcion_markdown ?? '');
        $this->servicio_precio_desde_usd = $servicio->precio_desde_usd !== null ? (string) $servicio->precio_desde_usd : '';
        $this->servicio_periodo_facturacion = (string) ($servicio->periodo_facturacion ?? '');
        $this->servicio_caracteristicas_texto = implode("\n", $servicio->caracteristicas_json ?? []);
        $this->servicio_destacado = $servicio->destacado;
        $this->servicio_activo = $servicio->activo;
        $this->servicio_orden = $servicio->orden;
        $this->cargarEtapasMultimedia($servicio->etapas_json);
        $this->mostrarModalServicio = true;
    }

    public function guardarServicio(): void
    {
        $this->autorizarGestion();

        $slugNorm = rtrim(Str::limit(Str::slug($this->servicio_slug ?: $this->servicio_nombre), 150, ''), '-');
        $this->servicio_slug = $slugNorm;

        $datos = $this->validate(array_merge([
            'servicio_nombre' => ['required', 'string', 'min:3', 'max:150'],
            'servicio_slug' => ['required', 'string', 'max:150', Rule::unique('servicios_agencia', 'slug')->ignore($this->servicioIdEdicion)],
            'servicio_descripcion_corta' => ['required', 'string', 'min:10', 'max:300'],
            'servicio_descripcion_markdown' => ['nullable', 'string'],
            'servicio_precio_desde_usd' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'servicio_periodo_facturacion' => ['nullable', 'string', 'max:40'],
            'servicio_destacado' => ['boolean'],
            'servicio_activo' => ['boolean'],
            'servicio_orden' => ['integer', 'min:0', 'max:9999'],
            'servicio_caracteristicas_texto' => ['nullable', 'string', 'max:3000'],
        ], $this->reglasValidacionEtapasMultimedia()), $this->mensajesValidacionEtapasMultimedia());

        $servicioPrevio = $this->servicioIdEdicion !== null
            ? ServicioAgencia::query()->findOrFail($this->servicioIdEdicion)
            : null;

        $procesado = $this->procesarEtapasMultimediaParaGuardar('servicios', $servicioPrevio?->etapas_json);
        if ($procesado === false) {
            return;
        }

        $caracteristicas = array_values(array_filter(array_map('trim', explode("\n", $this->servicio_caracteristicas_texto))));

        try {
            DB::transaction(function () use ($datos, $caracteristicas, $procesado): void {
                $payload = [
                    'nombre' => trim($datos['servicio_nombre']),
                    'slug' => $datos['servicio_slug'],
                    'descripcion_corta' => trim($datos['servicio_descripcion_corta']),
                    'descripcion_markdown' => trim((string) $datos['servicio_descripcion_markdown']) !== '' ? $datos['servicio_descripcion_markdown'] : null,
                    'precio_desde_usd' => $datos['servicio_precio_desde_usd'] !== '' && $datos['servicio_precio_desde_usd'] !== null ? (float) $datos['servicio_precio_desde_usd'] : null,
                    'periodo_facturacion' => trim((string) $datos['servicio_periodo_facturacion']) !== '' ? trim((string) $datos['servicio_periodo_facturacion']) : null,
                    'caracteristicas_json' => $caracteristicas,
                    'etapas_json' => $procesado['etapas'],
                    'destacado' => (bool) $datos['servicio_destacado'],
                    'activo' => (bool) $datos['servicio_activo'],
                    'orden' => (int) $datos['servicio_orden'],
                ];

                if ($this->servicioIdEdicion !== null) {
                    ServicioAgencia::query()->findOrFail($this->servicioIdEdicion)->update($payload);
                } else {
                    ServicioAgencia::query()->create($payload);
                }
            });
        } catch (Throwable $e) {
            app(ServicioBloquesMultimedia::class)->eliminarRutasSeguras($procesado['archivos_nuevos']);
            throw $e;
        }

        $this->limpiarRutasMultimediaObsoletas($procesado['rutas_previas'], $procesado['etapas']);
        $this->resetearEtapasMultimedia();
        $this->mostrarModalServicio = false;
        $this->servicioIdEdicion = null;
        $this->dispatch('alerta', mensaje: 'Servicio guardado correctamente.', tipo: 'success');
    }

    public function eliminarServicio(int $servicioId, ServicioBloquesMultimedia $servicioMultimedia): void
    {
        $this->autorizarGestion();
        $rutasEliminar = [];
        DB::transaction(function () use ($servicioId, $servicioMultimedia, &$rutasEliminar): void {
            $servicio = ServicioAgencia::query()->findOrFail($servicioId);
            $rutasEliminar = $servicioMultimedia->extraerRutasInternas($servicio->etapas_json);
            $servicio->intentosQuizTemario()->delete();
            $servicio->delete();
        });
        $servicioMultimedia->eliminarRutasSeguras($rutasEliminar);
        $this->dispatch('alerta', mensaje: 'Servicio eliminado.', tipo: 'info');
    }

    private function autorizarGestion(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('portafolio.gestionar')) {
            abort(403, 'No tienes permisos para modificar el portafolio o servicios.');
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
        if (! $usuarioActual || ! $usuarioActual->tienePermiso('portafolio.ver')) {
            abort(403, 'No tienes permisos para acceder al módulo de portafolio.');
        }

        $termino = trim($this->busqueda);
        $terminoSeguro = addcslashes($termino, '%_\\');

        $consultaProyectos = ProyectoPortafolio::query()
            ->when($termino !== '', fn ($q) => $q->where(fn ($s) => $s->whereLike('titulo', "%{$terminoSeguro}%")->orWhereLike('categoria', "%{$terminoSeguro}%")->orWhereLike('cliente', "%{$terminoSeguro}%")));

        if ($this->ordenColumna !== '') {
            $this->aplicarOrdenamiento($consultaProyectos, 'proyectos_portafolio.orden', 'asc');
        } else {
            $consultaProyectos->orderByDesc('destacado')->orderBy('orden')->latest('id');
        }
        $proyectos = $consultaProyectos->paginate(10, ['*'], 'pag_proyectos');

        $servicios = ServicioAgencia::query()
            ->when($termino !== '', fn ($q) => $q->where(fn ($s) => $s->whereLike('nombre', "%{$terminoSeguro}%")->orWhereLike('descripcion_corta', "%{$terminoSeguro}%")))
            ->orderBy('orden')
            ->latest('id')
            ->paginate(10, ['*'], 'pag_servicios');

        $terminoMedia = trim($this->busquedaMedia);
        $terminoMediaSeguro = addcslashes($terminoMedia, '%_\\');
        $archivosMediaPicker = $this->mostrarPickerMedia
            ? ArchivoMedia::query()
                ->whereLike('tipo_mime', 'image/%')
                ->when($terminoMedia !== '', fn ($q) => $q->where(fn ($s) => $s->whereLike('nombre_original', "%{$terminoMediaSeguro}%")->orWhereLike('alt_texto', "%{$terminoMediaSeguro}%")))
                ->latest('id')
                ->limit(24)
                ->get()
            : collect();

        return view('livewire.admin.gestion-portafolio', [
            'proyectos' => $proyectos,
            'servicios' => $servicios,
            'archivosMediaPicker' => $archivosMediaPicker,
            'estados' => EstadoPublicacionEnum::opciones(),
            'puedeGestionar' => (bool) Auth::user()?->tienePermiso('portafolio.gestionar'),
        ]);
    }
}
