<?php

namespace App\Livewire\Admin;

use App\Mail\ComunicadoPlataformaMail;
use App\Models\CampanaCorreo;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioAuditoria;
use App\Services\ServicioCorreoPlataforma;
use App\Services\ServicioSanitizadorHtml;
use App\Traits\ConOrdenamientoTabla;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin', ['titulo' => 'Comunicaciones y Correos Masivos', 'moduloActivo' => 'comunicaciones'])]
class GestionComunicaciones extends Component
{
    use ConOrdenamientoTabla;
    use WithPagination;

    public string $pestana = 'redactar';

    // Audiencia y Segmentación
    public string $segmento = 'todos';

    public bool $soloVerificados = false;

    public bool $incluirInactivos = false;

    public string $filtroRolSegmento = '';

    public string $filtroCursoId = '';

    // Buscador y Checklist Manual
    public string $busquedaUsuario = '';

    public string $filtroRolChecklist = '';

    public string $filtroVerificacionChecklist = '';

    /** @var array<int, int|string> */
    public array $usuariosSeleccionadosIds = [];

    // Redactor del Mensaje
    public string $asunto = '';

    public string $contenido_markdown = '';

    public string $cta_texto = '';

    public string $cta_url = '';

    public string $modoEnvio = 'cola';

    public bool $mostrarVistaPrevia = false;

    // Resultado último envío
    #[Locked]
    public ?string $resumenUltimoEnvio = null;

    #[Locked]
    public string $tipoUltimoEnvio = 'success';

    public function mount(): void
    {
        $this->autorizarSuperAdmin();
    }

    protected function columnasOrdenables(): array
    {
        return [
            'asunto' => 'campanas_correo.asunto',
            'total_destinatarios' => 'campanas_correo.total_destinatarios',
            'estado' => 'campanas_correo.estado',
            'enviado_en' => 'campanas_correo.enviado_en',
        ];
    }

    public function cambiarPestana(string $pestana): void
    {
        $this->autorizarSuperAdmin();
        if (in_array($pestana, ['redactar', 'historial'], true)) {
            $this->pestana = $pestana;
        }
    }

    public function updatedBusquedaUsuario(): void
    {
        $this->resetPage('pag_usuarios');
    }

    public function updatedFiltroRolChecklist(): void
    {
        $this->resetPage('pag_usuarios');
    }

    public function updatedFiltroVerificacionChecklist(): void
    {
        $this->resetPage('pag_usuarios');
    }

    public function seleccionarTodosFiltrados(): void
    {
        $this->autorizarSuperAdmin();
        $this->segmento = 'seleccion_manual';

        $ids = $this->consultaChecklistUsuarios()
            ->limit(500)
            ->pluck('usuarios.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $existentes = $this->idsSeleccionadosNormalizados();
        $this->usuariosSeleccionadosIds = array_values(array_unique(array_merge($existentes, $ids)));
    }

    public function deseleccionarTodos(): void
    {
        $this->autorizarSuperAdmin();
        $this->usuariosSeleccionadosIds = [];
    }

    public function quitarSeleccionado(int $usuarioId): void
    {
        $this->autorizarSuperAdmin();
        $this->usuariosSeleccionadosIds = array_values(array_filter(
            $this->idsSeleccionadosNormalizados(),
            static fn (int $id): bool => $id !== $usuarioId
        ));
    }

    public function agregarGrupoASeleccion(string $tipo, ?int $referenciaId = null): void
    {
        $this->autorizarSuperAdmin();
        $this->segmento = 'seleccion_manual';

        $consulta = Usuario::query()->where('activo', true);
        if ($tipo === 'rol' && $referenciaId) {
            $consulta->whereHas('roles', fn ($q) => $q->where('roles.id', $referenciaId));
        } elseif ($tipo === 'curso' && $referenciaId) {
            $consulta->whereHas('inscripciones', fn ($q) => $q->where('curso_id', $referenciaId));
        } elseif ($tipo === 'sin_verificar') {
            $consulta->whereNull('email_verificado_en');
        } else {
            return;
        }

        $nuevos = $consulta->limit(500)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->usuariosSeleccionadosIds = array_values(array_unique(array_merge($this->idsSeleccionadosNormalizados(), $nuevos)));
        $this->dispatch('alerta', mensaje: 'Usuarios añadidos a tu lista seleccionada ('.count($this->usuariosSeleccionadosIds).' total).', tipo: 'info');
    }

    public function aplicarPlantillaMensaje(string $plantilla): void
    {
        $this->autorizarSuperAdmin();
        $config = ConfiguracionSitio::obtener();
        $marca = $config->nombre_marca ?: 'Nuestro Portafolio';

        $catalogo = [
            'novedad_portafolio' => [
                'asunto' => "Novedades en {$marca}: nuevo proyecto publicado",
                'contenido' => "Hola **{nombre}**,\n\nAcabamos de publicar un nuevo proyecto y mejoras importantes en **{marca}**.\n\n### ¿Qué hay de nuevo?\n- Casos técnicos documentados paso a paso.\n- Nuevos recursos y herramientas listas para probar.\n\nGracias por formar parte de nuestra comunidad.",
                'cta_texto' => 'Explorar el Portafolio',
                'cta_url' => '/portafolio',
            ],
            'nuevo_curso' => [
                'asunto' => "Nuevo contenido disponible en la Academia · {$marca}",
                'contenido' => "Hola **{nombre}**,\n\nYa tienes nuevo material disponible en la Academia de **{marca}**.\n\n- Lecciones prácticas actualizadas y quizzes interactivos.\n- Certificado oficial verificable con código UUID y descarga PDF.\n\n¡Te esperamos en el Aula Virtual!",
                'cta_texto' => 'Ir al Catálogo de Cursos',
                'cta_url' => '/cursos',
            ],
            'nueva_version' => [
                'asunto' => "Nueva versión de software disponible en {$marca}",
                'contenido' => "Hola **{nombre}**,\n\nHemos liberado una actualización de software en el Hub de Descargas de **{marca}**.\n\n### Mejoras principales\n- Correcciones de rendimiento y estabilidad.\n- Paquetes verificados con hash SHA-256.\n\nIngresa con tu cuenta para consultar el historial de cambios y descargar.",
                'cta_texto' => 'Ver Programas y Versiones',
                'cta_url' => '/programas',
            ],
            'recordatorio_verificacion' => [
                'asunto' => "Verifica tu correo en {$marca} para activar avisos",
                'contenido' => "Hola **{nombre}**,\n\nNotamos que tu cuenta (**{email}**) aún tiene pendiente la confirmación de correo electrónico en **{marca}**.\n\nIngresa a tu perfil y solicita un nuevo enlace firmado en un clic para asegurarte de recibir certificados, licencias y alertas importantes.",
                'cta_texto' => 'Ir a Mi Cuenta',
                'cta_url' => '/mi-cuenta',
            ],
            'anuncio_general' => [
                'asunto' => "Aviso importante de {$marca}",
                'contenido' => "Hola **{nombre}**,\n\nTe compartimos un comunicado general de **{marca}**:\n\nEscribe aquí los detalles del anuncio, fecha o novedades para los usuarios registrados.",
                'cta_texto' => 'Visitar la Plataforma',
                'cta_url' => '/',
            ],
        ];

        if (! isset($catalogo[$plantilla])) {
            return;
        }

        $this->asunto = $catalogo[$plantilla]['asunto'];
        $this->contenido_markdown = $catalogo[$plantilla]['contenido'];
        $this->cta_texto = $catalogo[$plantilla]['cta_texto'];
        $this->cta_url = $catalogo[$plantilla]['cta_url'];
        $this->dispatch('alerta', mensaje: 'Plantilla cargada en el redactor.', tipo: 'info');
    }

    public function cargarCampanaEnRedactor(int $campanaId): void
    {
        $this->autorizarSuperAdmin();
        $campana = CampanaCorreo::query()->findOrFail($campanaId);

        $this->asunto = $campana->asunto;
        $this->contenido_markdown = $campana->contenido_markdown;
        $this->cta_texto = (string) ($campana->cta_texto ?? '');
        $this->cta_url = (string) ($campana->cta_url ?? '');
        $this->pestana = 'redactar';
        $this->dispatch('alerta', mensaje: 'Campaña cargada como borrador en el redactor.', tipo: 'info');
    }

    public function enviarComunicado(): void
    {
        $actor = $this->autorizarSuperAdmin();

        $claveThrottle = 'comunicaciones-envio:'.$actor->id;
        if (RateLimiter::tooManyAttempts($claveThrottle, 10)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            $this->dispatch('alerta', mensaje: "Has enviado varios comunicados muy rápido. Espera {$segundos} segundos.", tipo: 'warning');

            return;
        }

        $datos = $this->validate([
            'segmento' => ['required', 'string', 'in:todos,rol,curso,premium,verificados,sin_verificar,seleccion_manual'],
            'asunto' => ['required', 'string', 'min:3', 'max:180'],
            'contenido_markdown' => ['required', 'string', 'min:10', 'max:20000'],
            'cta_texto' => ['nullable', 'string', 'max:80'],
            'cta_url' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $url = is_scalar($value) ? trim((string) $value) : '';
                    if ($url !== '' && (str_starts_with($url, '#') || ! ServicioSanitizadorHtml::esUrlHttpORelativa($url, true))) {
                        $fail('El enlace del botón debe ser una URL http(s) o una ruta interna segura (ej. /cursos).');
                    }
                },
            ],
            'modoEnvio' => ['required', 'string', 'in:cola,inmediato'],
        ], [
            'asunto.required' => 'El asunto del correo es obligatorio.',
            'contenido_markdown.required' => 'Redacta el contenido del mensaje antes de enviar.',
            'contenido_markdown.min' => 'El mensaje debe contener al menos 10 caracteres.',
        ]);

        if (trim((string) ($datos['cta_texto'] ?? '')) !== '' && trim((string) ($datos['cta_url'] ?? '')) === '') {
            $this->addError('cta_url', 'Indica la URL de destino para el botón de acción.');

            return;
        }

        $conteoPrevio = $this->consultaSegmentoActivo()
            ->distinct('usuarios.email')
            ->count('usuarios.email');
        if ($conteoPrevio === 0) {
            $this->addError('segmento', 'No hay destinatarios válidos con correo electrónico para el filtro o checklist seleccionado.');

            return;
        }

        RateLimiter::hit($claveThrottle, 60);

        $config = ConfiguracionSitio::obtener();
        ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);
        $driverReal = ServicioCorreoPlataforma::driverEfectivo($config);

        $ctaTexto = trim((string) ($datos['cta_texto'] ?? '')) !== '' ? trim((string) $datos['cta_texto']) : null;
        $ctaUrl = trim((string) ($datos['cta_url'] ?? '')) !== '' ? trim((string) $datos['cta_url']) : null;
        $usarInmediato = $datos['modoEnvio'] === 'inmediato' && $conteoPrevio <= 25;

        $enviados = 0;
        $fallidos = 0;
        $correosMuestra = [];
        $correosProcesados = [];
        $totalDestinatarios = 0;

        $this->consultaSegmentoActivo()
            ->select(['usuarios.id', 'usuarios.nombre', 'usuarios.email'])
            ->orderBy('usuarios.id')
            ->chunkById(100, function ($lote) use ($datos, $ctaTexto, $ctaUrl, $usarInmediato, $config, &$enviados, &$fallidos, &$correosMuestra, &$correosProcesados, &$totalDestinatarios): void {
                foreach ($lote as $dest) {
                    $correoNormalizado = strtolower(trim((string) $dest->email));
                    if ($correoNormalizado === '' || filter_var($correoNormalizado, FILTER_VALIDATE_EMAIL) === false) {
                        continue;
                    }
                    if (isset($correosProcesados[$correoNormalizado])) {
                        continue;
                    }
                    $correosProcesados[$correoNormalizado] = true;
                    $totalDestinatarios++;
                    if (count($correosMuestra) < 50) {
                        $correosMuestra[] = $dest->email;
                    }

                    $mailable = new ComunicadoPlataformaMail(
                        asuntoPersonalizado: trim($datos['asunto']),
                        cuerpoMarkdown: $datos['contenido_markdown'],
                        nombreDestinatario: $dest->nombre,
                        correoDestinatario: $dest->email,
                        ctaTexto: $ctaTexto,
                        ctaUrl: $ctaUrl,
                    );

                    try {
                        ServicioCorreoPlataforma::despachar($dest->email, $mailable, $usarInmediato, $config);
                        $enviados++;
                    } catch (\Throwable $e) {
                        $fallidos++;
                        Log::warning('Error al despachar comunicado masivo a destinatario.', [
                            'usuario_id' => $dest->id,
                            'email' => $dest->email,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }, 'usuarios.id', 'id');

        $estadoFinal = match (true) {
            $enviados === 0 && $fallidos > 0 => 'fallida',
            $fallidos > 0 => 'parcial',
            ! $usarInmediato => 'encolada',
            default => 'completada',
        };

        $campana = CampanaCorreo::query()->create([
            'usuario_id' => $actor->id,
            'asunto' => trim($datos['asunto']),
            'contenido_markdown' => $datos['contenido_markdown'],
            'cta_texto' => $ctaTexto,
            'cta_url' => $ctaUrl,
            'segmento_tipo' => $datos['segmento'],
            'filtros_json' => [
                'solo_verificados' => $this->soloVerificados,
                'incluir_inactivos' => $this->incluirInactivos,
                'rol_id' => $this->filtroRolSegmento !== '' ? (int) $this->filtroRolSegmento : null,
                'curso_id' => $this->filtroCursoId !== '' ? (int) $this->filtroCursoId : null,
                'modo_envio' => $usarInmediato ? 'inmediato' : 'cola',
                'driver' => $driverReal,
            ],
            'destinatarios_json' => $correosMuestra,
            'total_destinatarios' => $totalDestinatarios,
            'enviados_count' => $enviados,
            'fallidos_count' => $fallidos,
            'estado' => $estadoFinal,
            'enviado_en' => now(),
        ]);

        ServicioAuditoria::registrar(
            'comunicaciones.campana_enviada',
            "Despachó comunicado '{$campana->asunto}' a {$campana->total_destinatarios} usuario(s) (segmento: {$campana->segmento_tipo}, modo: ".($usarInmediato ? 'inmediato' : 'cola').').',
            CampanaCorreo::class,
            $campana->id,
            [
                'total' => $campana->total_destinatarios,
                'enviados' => $enviados,
                'fallidos' => $fallidos,
                'driver' => $driverReal,
            ]
        );

        if ($driverReal === 'log') {
            $this->tipoUltimoEnvio = 'warning';
            $this->resumenUltimoEnvio = "Se registraron {$enviados} correo(s) en modo LOG (no salieron a internet). Configura SMTP en Configuración para entregas reales.";
        } elseif ($fallidos > 0) {
            $this->tipoUltimoEnvio = 'warning';
            $this->resumenUltimoEnvio = "Envío parcial: {$enviados} procesado(s), {$fallidos} fallido(s).";
        } elseif (! $usarInmediato) {
            $this->tipoUltimoEnvio = 'success';
            $this->resumenUltimoEnvio = "Campaña encolada correctamente para {$enviados} destinatario(s). El worker en segundo plano los despachará usando tu correo configurado.";
        } else {
            $this->tipoUltimoEnvio = 'success';
            $this->resumenUltimoEnvio = "¡Comunicado enviado inmediatamente a {$enviados} destinatario(s) vía ".strtoupper($driverReal).'!';
        }

        $this->dispatch('alerta', mensaje: $this->resumenUltimoEnvio, tipo: $this->tipoUltimoEnvio);
    }

    public function procesarColaAhora(): void
    {
        $actor = $this->autorizarSuperAdmin();

        $claveThrottle = 'comunicaciones-procesar-cola:'.$actor->id;
        if (RateLimiter::tooManyAttempts($claveThrottle, 5)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            $this->dispatch('alerta', mensaje: "Espera {$segundos} segundos antes de volver a procesar la cola.", tipo: 'warning');

            return;
        }

        $lock = Cache::lock('comunicaciones:procesar-cola', 60);
        if (! $lock->get()) {
            $this->dispatch('alerta', mensaje: 'Ya hay un proceso de cola en ejecución. Espera unos segundos.', tipo: 'info');

            return;
        }

        RateLimiter::hit($claveThrottle, 60);

        try {
            ConfiguracionSitio::limpiarCache();
            ServicioCorreoPlataforma::aplicarConfiguracionDinamica();
            Artisan::call('queue:work', [
                '--stop-when-empty' => true,
                '--max-jobs' => 25,
                '--max-time' => 25,
                '--tries' => 3,
                '--timeout' => 20,
            ]);
            $this->dispatch('alerta', mensaje: 'Lote de cola de correos procesado correctamente.', tipo: 'success');
        } catch (\Throwable $e) {
            $this->dispatch('alerta', mensaje: 'Error al procesar cola: '.Str::limit($e->getMessage(), 140), tipo: 'error');
        } finally {
            $lock->release();
        }
    }

    public function reintentarFallidos(): void
    {
        $this->autorizarSuperAdmin();

        try {
            Artisan::call('queue:retry', ['id' => ['all']]);
            $this->dispatch('alerta', mensaje: 'Trabajos fallidos reencolados para reintento.', tipo: 'info');
        } catch (\Throwable $e) {
            $this->dispatch('alerta', mensaje: 'No se pudieron reencolar: '.Str::limit($e->getMessage(), 120), tipo: 'error');
        }
    }

    /**
     * @return Collection<int, Usuario>
     */
    private function obtenerDestinatariosFinales(): Collection
    {
        return $this->consultaSegmentoActivo()
            ->select(['usuarios.id', 'usuarios.nombre', 'usuarios.email'])
            ->get()
            ->filter(static fn (Usuario $u): bool => filter_var($u->email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique(static fn (Usuario $u): string => strtolower($u->email))
            ->values();
    }

    private function consultaSegmentoActivo(): Builder
    {
        $consulta = Usuario::query()
            ->whereNotNull('email')
            ->where('email', '!=', '');

        if (! $this->incluirInactivos) {
            $consulta->where('activo', true);
        }

        if ($this->segmento === 'seleccion_manual') {
            $ids = $this->idsSeleccionadosNormalizados();

            return $ids !== []
                ? $consulta->whereIn('id', $ids)->orderBy('nombre')
                : $consulta->whereRaw('1 = 0');
        }

        if ($this->soloVerificados && $this->segmento !== 'sin_verificar') {
            $consulta->whereNotNull('email_verificado_en');
        }

        if ($this->segmento === 'rol') {
            if ($this->filtroRolSegmento === '') {
                return $consulta->whereRaw('1 = 0');
            }
            $rolId = (int) $this->filtroRolSegmento;
            $consulta->whereHas('roles', fn ($q) => $q->where('roles.id', $rolId));
        } elseif ($this->segmento === 'curso') {
            if ($this->filtroCursoId === '') {
                return $consulta->whereRaw('1 = 0');
            }
            $cursoId = (int) $this->filtroCursoId;
            $consulta->whereHas('inscripciones', fn ($q) => $q->where('curso_id', $cursoId));
        } elseif ($this->segmento === 'premium') {
            $consulta->where(function (Builder $q): void {
                $q->whereHas('permisosDirectos', fn ($p) => $p->whereIn('permisos.clave', ['programas.descargar_premium', 'cursos.acceder_premium'])->where('permiso_usuario.concedido', true))
                    ->orWhereHas('roles.permisos', fn ($p) => $p->whereIn('permisos.clave', ['programas.descargar_premium', 'cursos.acceder_premium']));
            });
        } elseif ($this->segmento === 'verificados') {
            $consulta->whereNotNull('email_verificado_en');
        } elseif ($this->segmento === 'sin_verificar') {
            $consulta->whereNull('email_verificado_en');
        }

        return $consulta->orderBy('nombre');
    }

    private function consultaChecklistUsuarios(): Builder
    {
        $termino = trim($this->busquedaUsuario);
        $terminoSeguro = addcslashes($termino, '%_\\');

        $consulta = Usuario::query()->with('roles');

        if (! $this->incluirInactivos) {
            $consulta->where('activo', true);
        }

        if ($termino !== '') {
            $consulta->where(function (Builder $q) use ($terminoSeguro): void {
                $q->whereLike('nombre', "%{$terminoSeguro}%")
                    ->orWhereLike('email', "%{$terminoSeguro}%")
                    ->orWhereLike('titulo_profesional', "%{$terminoSeguro}%");
            });
        }

        if ($this->filtroRolChecklist !== '') {
            $rolId = (int) $this->filtroRolChecklist;
            $consulta->whereHas('roles', fn ($q) => $q->where('roles.id', $rolId));
        }

        if ($this->filtroVerificacionChecklist === 'verificados') {
            $consulta->whereNotNull('email_verificado_en');
        } elseif ($this->filtroVerificacionChecklist === 'sin_verificar') {
            $consulta->whereNull('email_verificado_en');
        }

        return $consulta->orderBy('nombre');
    }

    /**
     * @return list<int>
     */
    private function idsSeleccionadosNormalizados(): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn ($v): ?int => is_scalar($v) && is_numeric($v) ? (int) $v : null, $this->usuariosSeleccionadosIds),
            static fn (?int $id): bool => $id !== null && $id > 0
        )));
    }

    private function autorizarSuperAdmin(): Usuario
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->esSuperAdminActivo()) {
            abort(403, 'El Centro de Comunicaciones es exclusivo del Super Administrador.');
        }

        return $usuario;
    }

    public function render(ServicioSanitizadorHtml $sanitizador)
    {
        $this->autorizarSuperAdmin();
        $config = ConfiguracionSitio::obtener();
        $remitente = ServicioCorreoPlataforma::obtenerRemitente($config);
        $driverEfectivo = ServicioCorreoPlataforma::driverEfectivo($config);

        $conteoDestinatarios = $this->consultaSegmentoActivo()->count();
        $idsSel = $this->idsSeleccionadosNormalizados();

        $chipsSeleccionados = ($this->segmento === 'seleccion_manual' && $idsSel !== [])
            ? Usuario::query()->whereIn('id', array_slice($idsSel, 0, 25))->orderBy('nombre')->get(['id', 'nombre', 'email'])
            : collect();

        $usuariosChecklist = $this->segmento === 'seleccion_manual'
            ? $this->consultaChecklistUsuarios()->paginate(12, ['*'], 'pag_usuarios')
            : null;

        $consultaCampanas = CampanaCorreo::query()->with('autor');
        $this->aplicarOrdenamiento($consultaCampanas, 'campanas_correo.id', 'desc');
        $campanas = $consultaCampanas->paginate(12, ['*'], 'pag_campanas');

        $trabajosPendientes = Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : 0;
        $trabajosFallidos = Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : 0;

        $htmlPreview = '';
        if ($this->mostrarVistaPrevia) {
            $muestraNombre = Auth::user()?->nombre ?: 'Estudiante Demo';
            $muestraEmail = Auth::user()?->email ?: 'usuario@ejemplo.com';
            $md = str_replace(
                ['{nombre}', '{email}', '{marca}'],
                [$muestraNombre, $muestraEmail, (string) $config->nombre_marca],
                $this->contenido_markdown ?: 'Escribe aquí tu mensaje para visualizar la vista previa.'
            );
            $htmlPreview = $sanitizador->markdownSeguro($md);
        }

        return view('livewire.admin.gestion-comunicaciones', [
            'config' => $config,
            'remitente' => $remitente,
            'driverEfectivo' => $driverEfectivo,
            'conteoDestinatarios' => $conteoDestinatarios,
            'totalSeleccionados' => count($idsSel),
            'chipsSeleccionados' => $chipsSeleccionados,
            'usuariosChecklist' => $usuariosChecklist,
            'roles' => Rol::query()->withCount('usuarios')->orderBy('id')->get(),
            'cursos' => Curso::query()->withCount('inscripciones')->orderBy('titulo')->get(['id', 'titulo']),
            'campanas' => $campanas,
            'trabajosPendientes' => $trabajosPendientes,
            'trabajosFallidos' => $trabajosFallidos,
            'htmlPreview' => $htmlPreview,
        ]);
    }
}
