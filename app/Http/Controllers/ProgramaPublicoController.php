<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoAccesoEnum;
use App\Models\ConfiguracionSitio;
use App\Models\DescargaPrograma;
use App\Models\Programa;
use App\Models\Usuario;
use App\Models\VersionPrograma;
use App\Services\ServicioSanitizadorHtml;
use App\Services\ServicioVisibilidadContenido;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgramaPublicoController extends Controller
{
    public function __construct(
        private readonly ServicioVisibilidadContenido $servicioVisibilidad,
        private readonly ServicioSanitizadorHtml $sanitizador
    ) {}

    public function index(Request $request): View
    {
        $categoriaCruda = $request->query('categoria');
        $categoria = is_scalar($categoriaCruda) ? trim((string) $categoriaCruda) : '';
        $accesoCrudo = $request->query('acceso');
        $acceso = is_scalar($accesoCrudo) && ctype_digit(trim((string) $accesoCrudo)) && TipoAccesoEnum::tryFrom((int) trim((string) $accesoCrudo)) !== null
            ? trim((string) $accesoCrudo)
            : null;
        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $visibilidades = $this->servicioVisibilidad->visibilidadesPermitidas($usuario);

        $programas = Programa::query()
            ->with('versionActual')
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->whereIn('visibilidad_id', $visibilidades)
            ->when($categoria !== '', fn ($q) => $q->where('categoria', $categoria))
            ->when($acceso !== null && $acceso !== '', fn ($q) => $q->where('tipo_acceso_id', (int) $acceso))
            ->orderByDesc('es_producto_estrella')
            ->orderByDesc('destacado')
            ->orderBy('orden')
            ->paginate(12)
            ->withQueryString();

        $categorias = Programa::query()
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->whereIn('visibilidad_id', $visibilidades)
            ->select('categoria')
            ->distinct()
            ->orderBy('categoria')
            ->pluck('categoria');

        return view('publico.programas.index', [
            'programas' => $programas,
            'categorias' => $categorias,
            'categoriaActiva' => $categoria,
            'accesoActivo' => $acceso,
            'tiposAcceso' => TipoAccesoEnum::opciones(),
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }

    public function mostrar(Request $request, string $slug): View|RedirectResponse
    {
        $programa = Programa::query()
            ->with(['versiones', 'versionActual', 'autor'])
            ->where('slug', $slug)
            ->firstOrFail();

        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $esEditorial = $usuario !== null && $usuario->esEquipoEditorialActivo();

        if (! $programa->estaPublicado() && ! $esEditorial) {
            abort(404);
        }

        if (! $this->servicioVisibilidad->puedeAcceder($programa->visibilidad_id, $usuario)) {
            if ($usuario === null && $this->servicioVisibilidad->requiereAutenticacion($programa->visibilidad_id)) {
                return redirect()->guest(route('login'));
            }
            abort(403, 'No tienes permisos para ver este programa.');
        }

        return view('publico.programas.mostrar', [
            'programa' => $programa,
            'puedeDescargar' => $this->puedeDescargarPrograma($programa, $usuario),
            'sanitizador' => $this->sanitizador,
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }

    public function descargar(Request $request, string $slug, ?int $versionId = null): BinaryFileResponse|StreamedResponse|RedirectResponse
    {
        $programa = Programa::query()
            ->with('versionActual')
            ->where('slug', $slug)
            ->firstOrFail();

        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $esEditorial = $usuario !== null && $usuario->esEquipoEditorialActivo();

        if (! $programa->estaPublicado() && ! $esEditorial) {
            abort(404);
        }

        // Control estricto de permisos y visibilidad
        if (! $this->puedeDescargarPrograma($programa, $usuario)) {
            if ($usuario === null) {
                return redirect()->guest(route('login'));
            }
            abort(403, 'No posees permiso autorizado para descargar este programa.');
        }

        // RateLimiter por IP y programa (10 descargas por minuto)
        $claveThrottle = "descarga-programa:{$programa->id}:".$request->ip();
        if (RateLimiter::tooManyAttempts($claveThrottle, 10)) {
            abort(429, 'Has superado el límite temporal de descargas. Intenta en unos momentos.');
        }
        RateLimiter::hit($claveThrottle, 60);

        $version = $versionId !== null
            ? VersionPrograma::query()->where('programa_id', $programa->id)->findOrFail($versionId)
            : ($programa->versionActual ?? $programa->versiones()->first());

        if (! $version) {
            abort(404, 'No hay una versión disponible para descargar.');
        }

        return $this->procesarYEntregarDescarga($request, $programa, $version, $usuario);
    }

    private function procesarYEntregarDescarga(
        Request $request,
        Programa $programa,
        VersionPrograma $version,
        ?Usuario $usuario
    ): BinaryFileResponse|StreamedResponse|RedirectResponse {
        $rutaRelativa = $this->sanitizarRutaPrivada($version->ruta_archivo_local);
        $disco = $this->resolverDiscoAlmacenamiento($rutaRelativa);

        $tieneArchivoAlmacenado = $rutaRelativa !== null && $disco !== null;

        $tieneUrlExterna = $version->url_externa
            && ServicioSanitizadorHtml::esUrlHttpORelativa($version->url_externa, false);

        if (! $tieneArchivoAlmacenado && ! $tieneUrlExterna) {
            abort(404, 'El paquete de descarga no se encuentra disponible en almacenamiento privado.');
        }

        // Validar integridad física anti path-traversal ANTES de incrementar contadores o auditar
        $archivoRealLocal = null;
        if ($tieneArchivoAlmacenado && $disco !== null && $rutaRelativa !== null) {
            $driver = (string) config("filesystems.disks.{$disco}.driver", 'local');
            if ($driver === 'local') {
                $raizReal = realpath(Storage::disk($disco)->path(''));
                $candidato = realpath(Storage::disk($disco)->path($rutaRelativa));

                if ($raizReal === false || $candidato === false || ! is_file($candidato) || ! is_readable($candidato) || ! str_starts_with($candidato, $raizReal.DIRECTORY_SEPARATOR)) {
                    abort(404, 'No se pudo verificar la integridad de la ruta privada del paquete.');
                }
                $archivoRealLocal = $candidato;
            }
        }

        // Registrar auditoría e incrementar contadores atómicamente solo cuando el recurso existe y es válido
        DB::transaction(function () use ($programa, $version, $usuario, $request): void {
            DescargaPrograma::query()->create([
                'programa_id' => $programa->id,
                'version_programa_id' => $version->id,
                'usuario_id' => $usuario?->id,
                'direccion_ip' => $request->ip(),
                'agente_usuario' => mb_substr((string) $request->userAgent(), 0, 290),
                'created_at' => now(),
            ]);

            VersionPrograma::query()->whereKey($version->id)->increment('descargas');
            Programa::query()->whereKey($programa->id)->increment('descargas_totales');
        });

        if ($tieneArchivoAlmacenado && $disco !== null && $rutaRelativa !== null) {
            return $this->entregarPaquetePorStream($disco, $rutaRelativa, $version, $archivoRealLocal);
        }

        return redirect()->away((string) $version->url_externa);
    }

    private function entregarPaquetePorStream(string $disco, string $rutaRelativa, VersionPrograma $version, ?string $archivoRealLocal = null): BinaryFileResponse|StreamedResponse|RedirectResponse
    {
        $nombreCrudo = $version->nombre_archivo_descarga ?: basename($rutaRelativa);
        $nombreArchivo = preg_replace('/[\x00-\x1F\x7F\/\\\\"]/', '_', basename(str_replace('\\', '/', $nombreCrudo))) ?: 'paquete.bin';
        $driver = (string) config("filesystems.disks.{$disco}.driver", 'local');

        // Discos S3/R2: entrega mediante URL temporal firmada con expiración corta
        if ($driver !== 'local') {
            try {
                $minutos = max(1, (int) config('plataforma.url_temporal_minutos', 10));
                $urlFirmada = Storage::disk($disco)->temporaryUrl(
                    $rutaRelativa,
                    now()->addMinutes($minutos),
                    ['ResponseContentDisposition' => 'attachment; filename="'.$nombreArchivo.'"']
                );

                return redirect()->away($urlFirmada);
            } catch (\Throwable $e) {
                Log::warning('Fallo generando temporaryUrl para paquete; usando descarga por stream: '.$e->getMessage(), [
                    'disco' => $disco,
                    'version_id' => $version->id,
                ]);

                return Storage::disk($disco)->download($rutaRelativa, $nombreArchivo, [
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                    'Pragma' => 'no-cache',
                ]);
            }
        }

        // Verificación defensiva anti path-traversal sobre la raíz real del disco privado
        $archivoReal = $archivoRealLocal;
        if ($archivoReal === null) {
            $raizReal = realpath(Storage::disk($disco)->path(''));
            $candidato = realpath(Storage::disk($disco)->path($rutaRelativa));

            if ($raizReal === false || $candidato === false || ! is_file($candidato) || ! is_readable($candidato) || ! str_starts_with($candidato, $raizReal.DIRECTORY_SEPARATOR)) {
                abort(404, 'No se pudo verificar la integridad de la ruta privada del paquete.');
            }
            $archivoReal = $candidato;
        }

        $contentType = str_ends_with(strtolower($nombreArchivo), '.zip')
            ? 'application/zip'
            : ((string) (Storage::disk($disco)->mimeType($rutaRelativa) ?: 'application/octet-stream'));

        $cabeceras = [
            'Content-Type' => $contentType,
            'Accept-Ranges' => 'bytes',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ];

        if (! empty($version->hash_sha256)) {
            $cabeceras['X-Content-SHA256'] = (string) $version->hash_sha256;
        }

        // BinaryFileResponse implementa nativamente RFC 9110 (Range / 206 Partial Content / 416) sin cargar en RAM
        return response()->download($archivoReal, $nombreArchivo, $cabeceras);
    }

    private function sanitizarRutaPrivada(?string $ruta): ?string
    {
        if ($ruta === null) {
            return null;
        }

        $limpia = ltrim(str_replace('\\', '/', trim($ruta)), '/');
        if ($limpia === '' || str_contains($limpia, "\0") || preg_match('#(^|/)\.\.(/|$)#', $limpia) === 1) {
            return null;
        }

        return $limpia;
    }

    private function resolverDiscoAlmacenamiento(?string $rutaRelativa): ?string
    {
        if ($rutaRelativa === null) {
            return null;
        }

        $discoProgramas = (string) config('plataforma.disco_programas', 'local');

        return Storage::disk($discoProgramas)->exists($rutaRelativa) ? $discoProgramas : null;
    }

    private function puedeDescargarPrograma(Programa $programa, ?Usuario $usuario): bool
    {
        if (! $this->servicioVisibilidad->puedeAcceder($programa->visibilidad_id, $usuario)) {
            return false;
        }

        if ($programa->tipo_acceso_id === TipoAccesoEnum::PAGO) {
            return $usuario !== null
                && $usuario->activo
                && (
                    $usuario->esEquipoEditorial()
                    || $usuario->tienePermiso('programas.descargar_premium')
                );
        }

        return true;
    }
}
