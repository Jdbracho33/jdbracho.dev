<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\EstadoSolicitudLicenciaEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Mail\NotificacionLicenciaAprobadaMail;
use App\Models\DescargaPrograma;
use App\Models\Programa;
use App\Models\SolicitudLicencia;
use App\Models\Usuario;
use App\Models\VersionPrograma;
use App\Services\ServicioAuditoria;
use App\Services\ServicioBloquesMultimedia;
use App\Services\ServicioCorreoPlataforma;
use App\Traits\ConConstructorMultimedia;
use App\Traits\ConOrdenamientoTabla;
use App\Traits\ConSubidaAutorizada;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('components.layouts.admin', ['titulo' => 'Hub de Programas y Versiones', 'moduloActivo' => 'programas'])]
class GestionProgramas extends Component
{
    use ConConstructorMultimedia;
    use ConOrdenamientoTabla;
    use ConSubidaAutorizada;
    use WithPagination;

    public string $pestana = 'programas';

    public string $busqueda = '';

    // Modal Programa
    public bool $mostrarModalPrograma = false;

    #[Locked]
    public ?int $programaIdEdicion = null;

    public string $nombre = '';

    public string $slug = '';

    public string $categoria = 'Empresarial';

    public string $resumen = '';

    public string $descripcion_markdown = '';

    public string $plataformas_texto = 'Windows, Linux, Web';

    public string $requisitos_sistema = '';

    public int $tipo_acceso_id = 1;

    public int $visibilidad_id = 1;

    public int $estado_id = 2;

    public string $precio_usd = '0';

    public bool $es_producto_estrella = false;

    public bool $destacado = false;

    public bool $comentarios_habilitados = true;

    public int $orden = 0;

    // Gestión de Versiones
    #[Locked]
    public ?int $programaSeleccionadoId = null;

    #[Locked]
    public ?int $versionIdEdicion = null;

    public bool $mostrarModalVersion = false;

    public string $numero_version = '';

    public string $titulo_lanzamiento = '';

    public string $changelog = '';

    public string $url_externa = '';

    public $archivoPaquete = null;

    public bool $version_es_actual = true;

    // Gestión de Solicitudes de Licencia
    public string $filtroEstadoSolicitud = '';

    #[Locked]
    public ?int $solicitudEditandoId = null;

    public int $solicitud_estado_id = 1;

    public string $solicitud_notas = '';

    protected function columnasOrdenables(): array
    {
        return [
            'nombre' => 'programas.nombre',
            'precio_usd' => 'programas.precio_usd',
            'descargas_totales' => 'programas.descargas_totales',
            'estado_id' => 'programas.estado_id',
            'sol_fecha' => 'solicitudes_licencia.created_at',
            'sol_estado' => 'solicitudes_licencia.estado_solicitud_id',
        ];
    }

    public function updatedBusqueda(): void
    {
        $this->resetPage('pag_solicitudes');
    }

    public function updatedFiltroEstadoSolicitud(): void
    {
        $this->resetPage('pag_solicitudes');
    }

    public function cambiarPestana(string $pestana): void
    {
        if (in_array($pestana, ['programas', 'versiones', 'solicitudes', 'descargas'], true)) {
            $this->resetValidation();
            $this->pestana = $pestana;
            if ($pestana === 'versiones' && $this->programaSeleccionadoId === null) {
                $this->programaSeleccionadoId = Programa::query()->orderBy('orden')->value('id');
            }
        }
    }

    public function updatedNombre(string $valor): void
    {
        if ($this->programaIdEdicion === null && trim($this->slug) === '') {
            $this->slug = Str::slug($valor);
        }
    }

    public function updatedMostrarModalPrograma(bool $valor): void
    {
        if (! $valor) {
            $this->resetearEtapasMultimedia();
        }
    }

    public function abrirModalCrearPrograma(): void
    {
        $this->autorizarGestion();
        $this->resetValidation();
        $this->resetearEtapasMultimedia();

        $this->programaIdEdicion = null;
        $this->nombre = '';
        $this->slug = '';
        $this->categoria = 'Empresarial';
        $this->resumen = '';
        $this->descripcion_markdown = '';
        $this->plataformas_texto = 'Windows, Linux, macOS';
        $this->requisitos_sistema = '';
        $this->tipo_acceso_id = TipoAccesoEnum::GRATUITO->value;
        $this->visibilidad_id = VisibilidadContenidoEnum::PUBLICA->value;
        $this->estado_id = EstadoPublicacionEnum::PUBLICADO->value;
        $this->precio_usd = '0';
        $this->es_producto_estrella = false;
        $this->destacado = false;
        $this->comentarios_habilitados = true;
        $this->orden = 0;
        $this->mostrarModalPrograma = true;
    }

    public function abrirModalEditarPrograma(int $programaId): void
    {
        $this->autorizarGestion();
        $programa = Programa::query()->findOrFail($programaId);

        $this->resetValidation();
        $this->programaIdEdicion = $programa->id;
        $this->nombre = $programa->nombre;
        $this->slug = $programa->slug;
        $this->categoria = $programa->categoria;
        $this->resumen = $programa->resumen;
        $this->descripcion_markdown = (string) ($programa->descripcion_markdown ?? '');
        $this->plataformas_texto = implode(', ', $programa->plataformas_json ?? []);
        $this->requisitos_sistema = (string) ($programa->requisitos_sistema ?? '');
        $this->tipo_acceso_id = $programa->tipo_acceso_id->value;
        $this->visibilidad_id = $programa->visibilidad_id->value;
        $this->estado_id = $programa->estado_id->value;
        $this->precio_usd = (string) $programa->precio_usd;
        $this->es_producto_estrella = $programa->es_producto_estrella;
        $this->destacado = $programa->destacado;
        $this->comentarios_habilitados = (bool) ($programa->comentarios_habilitados ?? true);
        $this->orden = $programa->orden;
        $this->cargarEtapasMultimedia($programa->etapas_json);
        $this->mostrarModalPrograma = true;
    }

    public function guardarPrograma(): void
    {
        $this->autorizarGestion();

        $this->slug = rtrim(Str::limit(Str::slug($this->slug ?: $this->nombre), 160, ''), '-');

        $datos = $this->validate(array_merge([
            'nombre' => ['required', 'string', 'min:3', 'max:160'],
            'slug' => ['required', 'string', 'max:160', Rule::unique('programas', 'slug')->ignore($this->programaIdEdicion)],
            'categoria' => ['required', 'string', 'max:80'],
            'resumen' => ['required', 'string', 'min:10', 'max:320'],
            'descripcion_markdown' => ['nullable', 'string'],
            'plataformas_texto' => ['nullable', 'string', 'max:500'],
            'requisitos_sistema' => ['nullable', 'string', 'max:1000'],
            'tipo_acceso_id' => ['required', 'integer', 'in:1,2,3'],
            'visibilidad_id' => ['required', 'integer', 'in:1,2,3,4'],
            'estado_id' => ['required', 'integer', 'in:1,2,3'],
            'precio_usd' => ['required', 'numeric', 'min:0', 'max:999999'],
            'es_producto_estrella' => ['boolean'],
            'destacado' => ['boolean'],
            'comentarios_habilitados' => ['boolean'],
            'orden' => ['integer', 'min:0', 'max:9999'],
        ], $this->reglasValidacionEtapasMultimedia()), $this->mensajesValidacionEtapasMultimedia());

        $programaPrevio = $this->programaIdEdicion !== null
            ? Programa::query()->findOrFail($this->programaIdEdicion)
            : null;

        $procesado = $this->procesarEtapasMultimediaParaGuardar('programas', $programaPrevio?->etapas_json);
        if ($procesado === false) {
            return;
        }

        $plataformas = array_slice(array_values(array_filter(array_map('trim', explode(',', (string) ($datos['plataformas_texto'] ?? ''))))), 0, 20);

        try {
            DB::transaction(function () use ($datos, $plataformas, $procesado): void {
                if ($datos['es_producto_estrella']) {
                    Programa::query()
                        ->when($this->programaIdEdicion !== null, fn ($q) => $q->where('id', '!=', $this->programaIdEdicion))
                        ->where('es_producto_estrella', true)
                        ->update(['es_producto_estrella' => false]);
                }

                $payload = [
                    'nombre' => trim($datos['nombre']),
                    'slug' => $datos['slug'],
                    'categoria' => trim($datos['categoria']),
                    'resumen' => trim($datos['resumen']),
                    'descripcion_markdown' => trim((string) $datos['descripcion_markdown']) !== '' ? $datos['descripcion_markdown'] : null,
                    'etapas_json' => $procesado['etapas'],
                    'plataformas_json' => $plataformas,
                    'requisitos_sistema' => trim((string) $datos['requisitos_sistema']) !== '' ? trim((string) $datos['requisitos_sistema']) : null,
                    'tipo_acceso_id' => (int) $datos['tipo_acceso_id'],
                    'visibilidad_id' => (int) $datos['visibilidad_id'],
                    'estado_id' => (int) $datos['estado_id'],
                    'precio_usd' => (float) $datos['precio_usd'],
                    'es_producto_estrella' => (bool) $datos['es_producto_estrella'],
                    'destacado' => (bool) $datos['destacado'],
                    'comentarios_habilitados' => (bool) $datos['comentarios_habilitados'],
                    'orden' => (int) $datos['orden'],
                ];

                if ($this->programaIdEdicion !== null) {
                    $programa = Programa::query()->findOrFail($this->programaIdEdicion);
                    if ((int) $datos['estado_id'] === EstadoPublicacionEnum::PUBLICADO->value && $programa->publicado_en === null) {
                        $payload['publicado_en'] = now();
                    }
                    $programa->update($payload);
                } else {
                    $payload['usuario_id'] = Auth::id();
                    if ((int) $datos['estado_id'] === EstadoPublicacionEnum::PUBLICADO->value) {
                        $payload['publicado_en'] = now();
                    }
                    $creado = Programa::query()->create($payload);
                    $this->programaSeleccionadoId = $creado->id;
                }
            });
        } catch (Throwable $e) {
            app(ServicioBloquesMultimedia::class)->eliminarRutasSeguras($procesado['archivos_nuevos']);
            throw $e;
        }

        $this->limpiarRutasMultimediaObsoletas($procesado['rutas_previas'], $procesado['etapas']);
        $this->resetearEtapasMultimedia();
        $this->mostrarModalPrograma = false;
        $this->programaIdEdicion = null;
        $this->dispatch('alerta', mensaje: 'Programa guardado correctamente.', tipo: 'success');
    }

    public function eliminarPrograma(int $programaId, ServicioBloquesMultimedia $servicioMultimedia): void
    {
        $this->autorizarGestion();

        $disco = (string) config('plataforma.disco_programas', 'local');
        $rutasEliminar = [];
        $rutasMultimediaEliminar = [];
        $nombrePrograma = '';

        DB::transaction(function () use ($programaId, $servicioMultimedia, &$rutasEliminar, &$rutasMultimediaEliminar, &$nombrePrograma): void {
            $programa = Programa::query()->with('versiones')->lockForUpdate()->findOrFail($programaId);
            $nombrePrograma = $programa->nombre;
            $rutasMultimediaEliminar = $servicioMultimedia->extraerRutasInternas($programa->etapas_json);
            foreach ($programa->versiones as $version) {
                if ($version->ruta_archivo_local) {
                    $rutasEliminar[] = (string) $version->ruta_archivo_local;
                }
            }
            $programa->comentarios()->delete();
            $programa->intentosQuizTemario()->delete();
            $programa->delete();
        });

        foreach (array_unique($rutasEliminar) as $ruta) {
            Storage::disk($disco)->delete($ruta);
        }
        $servicioMultimedia->eliminarRutasSeguras($rutasMultimediaEliminar);

        if ($this->programaSeleccionadoId === $programaId) {
            $this->programaSeleccionadoId = null;
        }

        ServicioAuditoria::registrar(
            'programa.eliminado',
            "Eliminó el programa '{$nombrePrograma}' y ".count($rutasEliminar).' paquete(s) asociado(s).',
            Programa::class,
            $programaId
        );

        $this->dispatch('alerta', mensaje: 'Programa eliminado correctamente.', tipo: 'info');
    }

    public function verVersionesDe(int $programaId): void
    {
        $this->resetValidation();
        $this->programaSeleccionadoId = Programa::query()->findOrFail($programaId)->id;
        $this->pestana = 'versiones';
    }

    public function abrirModalCrearVersion(): void
    {
        $this->autorizarGestion();
        if (! $this->programaSeleccionadoId) {
            return;
        }

        $this->resetValidation();
        $this->versionIdEdicion = null;
        $this->numero_version = '';
        $this->titulo_lanzamiento = '';
        $this->changelog = '';
        $this->url_externa = '';
        $this->archivoPaquete = null;
        $this->version_es_actual = true;
        $this->mostrarModalVersion = true;
    }

    public function abrirModalEditarVersion(int $versionId): void
    {
        $this->autorizarGestion();
        $version = VersionPrograma::query()->findOrFail($versionId);

        $this->resetValidation();
        $this->programaSeleccionadoId = $version->programa_id;
        $this->versionIdEdicion = $version->id;
        $this->numero_version = $version->numero_version;
        $this->titulo_lanzamiento = (string) ($version->titulo_lanzamiento ?? '');
        $this->changelog = (string) ($version->changelog ?? '');
        $this->url_externa = (string) ($version->url_externa ?? '');
        $this->archivoPaquete = null;
        $this->version_es_actual = (bool) $version->es_actual;
        $this->mostrarModalVersion = true;
    }

    public function guardarVersion(): void
    {
        $this->autorizarGestion();

        if (! $this->programaSeleccionadoId) {
            return;
        }

        $esEdicion = $this->versionIdEdicion !== null;
        $versionExistente = $esEdicion
            ? VersionPrograma::query()->where('programa_id', $this->programaSeleccionadoId)->findOrFail($this->versionIdEdicion)
            : null;

        $datos = $this->validate([
            'numero_version' => [
                'required',
                'string',
                'max:40',
                Rule::unique('versiones_programa', 'numero_version')
                    ->where('programa_id', $this->programaSeleccionadoId)
                    ->ignore($this->versionIdEdicion),
            ],
            'titulo_lanzamiento' => ['nullable', 'string', 'max:160'],
            'changelog' => ['nullable', 'string'],
            'url_externa' => ['nullable', 'url:http,https', 'max:255'],
            'archivoPaquete' => ['nullable', 'file', 'max:102400'],
            'version_es_actual' => ['boolean'],
        ], [
            'numero_version.unique' => 'Esa versión ya existe para este programa.',
        ]);

        $tieneArchivoPrevio = $versionExistente !== null && ! empty($versionExistente->ruta_archivo_local);
        if (! $this->archivoPaquete && ! $tieneArchivoPrevio && trim((string) ($datos['url_externa'] ?? '')) === '') {
            $this->addError('archivoPaquete', 'Debes subir un archivo privado o especificar una URL externa de descarga.');

            return;
        }

        $disco = (string) config('plataforma.disco_programas', 'local');
        $rutaAlmacenada = null;
        $rutaReemplazada = null;
        $versionGuardadaId = null;

        try {
            DB::transaction(function () use ($datos, $disco, $versionExistente, &$rutaAlmacenada, &$rutaReemplazada, &$versionGuardadaId): void {
                $rutaLocal = $versionExistente?->ruta_archivo_local;
                $nombreDescarga = $versionExistente?->nombre_archivo_descarga;
                $tamanoBytes = (int) ($versionExistente?->tamano_bytes ?? 0);
                $hashSha256 = $versionExistente?->hash_sha256;

                if ($this->archivoPaquete) {
                    if ($rutaLocal) {
                        $rutaReemplazada = (string) $rutaLocal;
                    }
                    $rutaLocal = $this->archivoPaquete->store("programas/{$this->programaSeleccionadoId}", $disco);
                    $rutaAlmacenada = $rutaLocal;
                    $nombreCrudo = basename(str_replace('\\', '/', (string) $this->archivoPaquete->getClientOriginalName()));
                    $nombreDescarga = preg_replace('/[\x00-\x1F\x7F\/\\\\"]/', '_', $nombreCrudo) ?: 'paquete.bin';
                    $nombreDescarga = mb_substr($nombreDescarga, 0, 200);
                    $tamanoBytes = (int) Storage::disk($disco)->size($rutaLocal);
                    $rutaTemporal = $this->archivoPaquete->getRealPath();
                    if ($rutaTemporal && is_file($rutaTemporal)) {
                        $hashSha256 = hash_file('sha256', $rutaTemporal);
                    } else {
                        $rutaAbsoluta = Storage::disk($disco)->path($rutaLocal);
                        $hashSha256 = is_file($rutaAbsoluta) ? hash_file('sha256', $rutaAbsoluta) : null;
                    }
                }

                if ($datos['version_es_actual']) {
                    VersionPrograma::query()
                        ->where('programa_id', $this->programaSeleccionadoId)
                        ->when($versionExistente !== null, fn ($q) => $q->where('id', '!=', $versionExistente->id))
                        ->where('es_actual', true)
                        ->update(['es_actual' => false]);
                }

                $payload = [
                    'numero_version' => trim($datos['numero_version']),
                    'titulo_lanzamiento' => trim((string) ($datos['titulo_lanzamiento'] ?? '')) !== '' ? trim((string) $datos['titulo_lanzamiento']) : null,
                    'changelog' => trim((string) ($datos['changelog'] ?? '')) !== '' ? $datos['changelog'] : null,
                    'ruta_archivo_local' => $rutaLocal,
                    'nombre_archivo_descarga' => $nombreDescarga,
                    'url_externa' => trim((string) ($datos['url_externa'] ?? '')) !== '' ? trim((string) $datos['url_externa']) : null,
                    'tamano_bytes' => $tamanoBytes,
                    'hash_sha256' => $hashSha256,
                    'es_actual' => (bool) $datos['version_es_actual'],
                ];

                if ($versionExistente !== null) {
                    $versionExistente->update($payload);
                    $versionGuardadaId = $versionExistente->id;
                } else {
                    $creada = VersionPrograma::query()->create(array_merge($payload, [
                        'programa_id' => $this->programaSeleccionadoId,
                        'publicado_en' => now(),
                        'usuario_id' => Auth::id(),
                    ]));
                    $versionGuardadaId = $creada->id;
                }
            });
        } catch (Throwable $e) {
            if ($rutaAlmacenada) {
                Storage::disk($disco)->delete($rutaAlmacenada);
            }
            throw $e;
        }

        if ($rutaReemplazada) {
            Storage::disk($disco)->delete($rutaReemplazada);
        }

        ServicioAuditoria::registrar(
            $esEdicion ? 'programa.version_actualizada' : 'programa.version_publicada',
            ($esEdicion ? 'Actualizó' : 'Publicó')." la versión {$datos['numero_version']} (programa #{$this->programaSeleccionadoId}).",
            VersionPrograma::class,
            $versionGuardadaId
        );

        $this->mostrarModalVersion = false;
        $this->versionIdEdicion = null;
        $this->archivoPaquete = null;
        $this->dispatch('alerta', mensaje: $esEdicion ? 'Versión actualizada correctamente.' : 'Versión publicada con hash SHA-256 verificado.', tipo: 'success');
    }

    public function marcarVersionActual(int $versionId): void
    {
        $this->autorizarGestion();

        DB::transaction(function () use ($versionId): void {
            $version = VersionPrograma::query()->findOrFail($versionId);
            VersionPrograma::query()
                ->where('programa_id', $version->programa_id)
                ->update(['es_actual' => false]);
            $version->update(['es_actual' => true]);
        });

        $this->dispatch('alerta', mensaje: 'Versión marcada como actual.', tipo: 'success');
    }

    public function eliminarVersion(int $versionId): void
    {
        $this->autorizarGestion();

        $disco = (string) config('plataforma.disco_programas', 'local');
        $rutaLocal = null;
        $numeroVersion = '';
        DB::transaction(function () use ($versionId, &$rutaLocal, &$numeroVersion): void {
            $version = VersionPrograma::query()->lockForUpdate()->findOrFail($versionId);
            $programaId = $version->programa_id;
            $eraActual = (bool) $version->es_actual;
            $rutaLocal = $version->ruta_archivo_local;
            $numeroVersion = $version->numero_version;
            $version->delete();

            if ($eraActual) {
                $siguiente = VersionPrograma::query()
                    ->where('programa_id', $programaId)
                    ->orderByDesc('publicado_en')
                    ->orderByDesc('id')
                    ->first();

                if ($siguiente) {
                    $siguiente->update(['es_actual' => true]);
                }
            }
        });

        if ($rutaLocal) {
            Storage::disk($disco)->delete($rutaLocal);
        }

        ServicioAuditoria::registrar(
            'programa.version_eliminada',
            "Eliminó la versión {$numeroVersion}.",
            VersionPrograma::class,
            $versionId
        );

        $this->dispatch('alerta', mensaje: 'Versión eliminada.', tipo: 'info');
    }

    public function abrirGestionSolicitud(int $solicitudId): void
    {
        $this->autorizarGestion();
        $solicitud = SolicitudLicencia::query()->findOrFail($solicitudId);

        $this->resetValidation();
        $this->solicitudEditandoId = $solicitud->id;
        $this->solicitud_estado_id = $solicitud->estado_solicitud_id->value;
        $this->solicitud_notas = (string) ($solicitud->notas_internas ?? '');
    }

    public function cerrarGestionSolicitud(): void
    {
        $this->resetValidation();
        $this->solicitudEditandoId = null;
        $this->solicitud_notas = '';
    }

    public function guardarSolicitud(): void
    {
        $this->autorizarGestion();
        if (! $this->solicitudEditandoId) {
            return;
        }

        $this->validate([
            'solicitud_estado_id' => ['required', 'integer', 'in:1,2,3,4'],
            'solicitud_notas' => ['nullable', 'string', 'max:2000'],
        ]);

        $solicitudActualizada = null;
        $accesoActivado = false;
        $enviarNotificacion = false;

        DB::transaction(function () use (&$solicitudActualizada, &$accesoActivado, &$enviarNotificacion): void {
            $solicitud = SolicitudLicencia::query()->with('programa')->lockForUpdate()->findOrFail($this->solicitudEditandoId);
            $estadoPrevio = $solicitud->estado_solicitud_id;
            $nuevoEstado = EstadoSolicitudLicenciaEnum::from((int) $this->solicitud_estado_id);

            $solicitud->update([
                'estado_solicitud_id' => $nuevoEstado->value,
                'notas_internas' => trim($this->solicitud_notas) !== '' ? trim($this->solicitud_notas) : null,
            ]);

            if ($nuevoEstado === EstadoSolicitudLicenciaEnum::APROBADA && $estadoPrevio !== EstadoSolicitudLicenciaEnum::APROBADA) {
                $usuarioCliente = $solicitud->usuario_id
                    ? Usuario::query()->find($solicitud->usuario_id)
                    : Usuario::query()
                        ->where('email', Str::lower(trim($solicitud->correo)))
                        ->whereNotNull('email_verificado_en')
                        ->first();

                if ($usuarioCliente instanceof Usuario) {
                    if ($solicitud->usuario_id === null) {
                        $solicitud->update(['usuario_id' => $usuarioCliente->id]);
                    }
                    $usuarioCliente->otorgarPermisoDirecto('programas.descargar_premium');
                    $accesoActivado = true;
                }

                $enviarNotificacion = true;
            } elseif ($estadoPrevio === EstadoSolicitudLicenciaEnum::APROBADA && $nuevoEstado !== EstadoSolicitudLicenciaEnum::APROBADA && $solicitud->usuario_id) {
                $tieneOtraAprobada = SolicitudLicencia::query()
                    ->where('usuario_id', $solicitud->usuario_id)
                    ->where('id', '!=', $solicitud->id)
                    ->where('estado_solicitud_id', EstadoSolicitudLicenciaEnum::APROBADA->value)
                    ->exists();

                if (! $tieneOtraAprobada) {
                    Usuario::query()->find($solicitud->usuario_id)?->revocarPermisoDirecto('programas.descargar_premium');
                }
            }

            $solicitudActualizada = $solicitud->fresh('programa');
        });

        if ($enviarNotificacion && $solicitudActualizada instanceof SolicitudLicencia && filter_var($solicitudActualizada->correo, FILTER_VALIDATE_EMAIL)) {
            ServicioCorreoPlataforma::despachar(
                $solicitudActualizada->correo,
                new NotificacionLicenciaAprobadaMail($solicitudActualizada, $accesoActivado)
            );
        }

        if ($solicitudActualizada instanceof SolicitudLicencia) {
            ServicioAuditoria::registrar(
                'licencia.solicitud_actualizada',
                "Actualizó solicitud #{$solicitudActualizada->id} ({$solicitudActualizada->correo}) a estado {$solicitudActualizada->estado_solicitud_id->etiqueta()}.",
                SolicitudLicencia::class,
                $solicitudActualizada->id,
                ['estado' => $solicitudActualizada->estado_solicitud_id->etiqueta(), 'acceso_activado' => $accesoActivado]
            );
        }

        $this->solicitudEditandoId = null;
        $this->solicitud_notas = '';
        $this->resetValidation();
        $mensaje = $accesoActivado
            ? 'Solicitud aprobada, permiso premium activado y notificación enviada.'
            : 'Solicitud de licencia actualizada.';
        $this->dispatch('alerta', mensaje: $mensaje, tipo: 'success');
    }

    private function autorizarGestion(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('programas.gestionar')) {
            abort(403, 'No tienes permisos para administrar programas y versiones.');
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
        if (! $usuarioActual || ! $usuarioActual->tienePermiso('programas.ver')) {
            abort(403, 'No tienes permisos para acceder al módulo de programas.');
        }

        $puedeGestionar = $usuarioActual->tienePermiso('programas.gestionar');

        $termino = trim($this->busqueda);
        $terminoSeguro = addcslashes($termino, '%_\\');

        $consultaProgramas = Programa::query()
            ->with('versionActual')
            ->withCount(['versiones', 'solicitudesLicencia'])
            ->when($termino !== '', fn ($q) => $q->where(fn ($s) => $s->whereLike('nombre', "%{$terminoSeguro}%")->orWhereLike('categoria', "%{$terminoSeguro}%")));

        $mapaProgramas = [
            'nombre' => 'programas.nombre',
            'precio_usd' => 'programas.precio_usd',
            'descargas_totales' => 'programas.descargas_totales',
            'estado_id' => 'programas.estado_id',
        ];
        if (array_key_exists($this->ordenColumna, $mapaProgramas)) {
            $this->aplicarOrdenamiento($consultaProgramas, 'programas.orden', 'asc', $mapaProgramas);
        } else {
            $consultaProgramas->orderByDesc('es_producto_estrella')->orderBy('orden')->latest('id');
        }
        $programas = $consultaProgramas->get();

        $programaActivo = $this->programaSeleccionadoId
            ? ($programas->firstWhere('id', $this->programaSeleccionadoId) ?? Programa::query()->withCount('versiones')->find($this->programaSeleccionadoId))
            : $programas->first();

        $versiones = $programaActivo
            ? VersionPrograma::query()
                ->where('programa_id', $programaActivo->id)
                ->orderByDesc('es_actual')
                ->latest('id')
                ->get()
            : collect();

        $consultaSolicitudes = SolicitudLicencia::query()
            ->with('programa')
            ->when($this->filtroEstadoSolicitud !== '', fn ($q) => $q->where('estado_solicitud_id', (int) $this->filtroEstadoSolicitud))
            ->when($termino !== '', fn ($q) => $q->where(fn ($s) => $s->whereLike('nombre', "%{$terminoSeguro}%")->orWhereLike('empresa', "%{$terminoSeguro}%")->orWhereLike('correo', "%{$terminoSeguro}%")));

        $mapaSolicitudes = [
            'sol_fecha' => 'solicitudes_licencia.created_at',
            'sol_estado' => 'solicitudes_licencia.estado_solicitud_id',
        ];
        $this->aplicarOrdenamiento($consultaSolicitudes, 'solicitudes_licencia.id', 'desc', $mapaSolicitudes);
        $solicitudes = $consultaSolicitudes->paginate(20, ['*'], 'pag_solicitudes');

        $solicitudEditando = $this->solicitudEditandoId
            ? SolicitudLicencia::query()->with('programa')->find($this->solicitudEditandoId)
            : null;

        $descargas = DescargaPrograma::query()
            ->with(['programa', 'version', 'usuario'])
            ->latest('created_at')
            ->paginate(25, ['*'], 'pag_descargas');

        return view('livewire.admin.gestion-programas', [
            'programas' => $programas,
            'programaActivo' => $programaActivo,
            'versiones' => $versiones,
            'solicitudes' => $solicitudes,
            'solicitudEditando' => $solicitudEditando,
            'descargas' => $descargas,
            'tiposAcceso' => TipoAccesoEnum::opciones(),
            'visibilidades' => VisibilidadContenidoEnum::opciones(),
            'estados' => EstadoPublicacionEnum::opciones(),
            'estadosSolicitud' => EstadoSolicitudLicenciaEnum::opciones(),
            'puedeGestionar' => $puedeGestionar,
        ]);
    }
}
