<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPublicacionEnum;
use App\Models\Articulo;
use App\Models\Carpeta;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\Pagina;
use App\Models\Programa;
use App\Models\ProyectoPortafolio;
use App\Models\ServicioAgencia;
use App\Models\Usuario;
use App\Services\ServicioCachePlataforma;
use App\Services\ServicioSanitizadorHtml;
use App\Services\ServicioVisibilidadContenido;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class InicioPublicoController extends Controller
{
    public function __construct(
        private readonly ServicioVisibilidadContenido $servicioVisibilidad,
        private readonly ServicioSanitizadorHtml $sanitizador
    ) {}

    public function inicio(Request $request): View
    {
        $config = ConfiguracionSitio::obtener();
        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $visibilidades = $this->servicioVisibilidad->visibilidadesPermitidas($usuario);

        $mapaCarpetas = Carpeta::query()
            ->select(['id', 'carpeta_padre_id', 'activa', 'visibilidad_id'])
            ->get()
            ->keyBy('id');

        // Si existe una página CMS publicada y accesible marcada como portada principal, renderizarla en /
        $paginaInicio = Pagina::query()
            ->with(['carpeta', 'bloquesVisibles', 'autor'])
            ->where('es_pagina_inicio', true)
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->whereIn('visibilidad_id', $visibilidades)
            ->first();

        if (
            $paginaInicio instanceof Pagina
            && ($paginaInicio->carpeta_id === null || $this->carpetaAccesibleEnMapa($paginaInicio->carpeta_id, $mapaCarpetas, $usuario))
        ) {
            $claveSesion = "cms_vista_pagina_{$paginaInicio->id}";
            if (! $request->session()->has($claveSesion)) {
                Pagina::query()->whereKey($paginaInicio->id)->increment('vistas');
                $paginaInicio->vistas = $paginaInicio->vistas + 1;
                $request->session()->put($claveSesion, true);
            }

            $migas = $paginaInicio->carpeta ? $paginaInicio->carpeta->migasDePan() : collect();
            $paginasHermanas = collect();
            if ($paginaInicio->plantilla === 'documentacion' && $paginaInicio->carpeta_id !== null) {
                $paginasHermanas = Pagina::query()
                    ->where('carpeta_id', $paginaInicio->carpeta_id)
                    ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                    ->whereIn('visibilidad_id', $visibilidades)
                    ->orderBy('orden')
                    ->orderBy('titulo')
                    ->get();
            }

            return view('publico.cms.pagina', [
                'pagina' => $paginaInicio,
                'migas' => $migas,
                'paginasHermanas' => $paginasHermanas,
                'sanitizador' => $this->sanitizador,
                'config' => $config,
            ]);
        }

        $versionContenido = (int) Cache::get(ServicioCachePlataforma::CLAVE_CONTENIDO_VERSION, 1);
        $visKey = $visibilidades;
        sort($visKey);
        $perfilCache = ($usuario !== null && $usuario->esEquipoEditorialActivo()) ? 'ed' : 'std';
        $claveInicio = 'plataforma_inicio_v'.$versionContenido.'_'.$perfilCache.'_'.implode('_', $visKey);

        $datosPortada = Cache::remember($claveInicio, now()->addMinutes(10), function () use ($visibilidades, $mapaCarpetas, $usuario): array {
            $productoEstrella = Programa::query()
                ->with('versionActual')
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->whereIn('visibilidad_id', $visibilidades)
                ->where('es_producto_estrella', true)
                ->first();

            $servicios = ServicioAgencia::query()
                ->where('activo', true)
                ->orderByDesc('destacado')
                ->orderBy('orden')
                ->limit(4)
                ->get();

            $proyectosDestacados = ProyectoPortafolio::query()
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->orderByDesc('destacado')
                ->orderBy('orden')
                ->limit(3)
                ->get();

            $programasDestacados = Programa::query()
                ->with('versionActual')
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->whereIn('visibilidad_id', $visibilidades)
                ->orderByDesc('destacado')
                ->orderBy('orden')
                ->limit(3)
                ->get();

            $cursosDestacados = Curso::query()
                ->with('categoria')
                ->withCount(['lecciones' => fn ($q) => $q->where('lecciones.publicada', true)])
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->orderByDesc('destacado')
                ->latest('publicado_en')
                ->limit(3)
                ->get();

            $articulosRecientes = Articulo::query()
                ->with('categoria')
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->whereIn('visibilidad_id', $visibilidades)
                ->latest('publicado_en')
                ->limit(3)
                ->get();

            $carpetasPortada = Carpeta::query()
                ->where('activa', true)
                ->where('mostrar_en_portada', true)
                ->whereIn('visibilidad_id', $visibilidades)
                ->withCount([
                    'subcarpetas' => fn ($q) => $q->where('activa', true)->whereIn('visibilidad_id', $visibilidades),
                    'paginas' => fn ($q) => $q->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)->whereIn('visibilidad_id', $visibilidades),
                ])
                ->orderBy('orden')
                ->get()
                ->filter(fn (Carpeta $c) => $this->carpetaAccesibleEnMapa($c->id, $mapaCarpetas, $usuario))
                ->take(6)
                ->values();

            return compact(
                'productoEstrella',
                'servicios',
                'proyectosDestacados',
                'programasDestacados',
                'cursosDestacados',
                'articulosRecientes',
                'carpetasPortada'
            );
        });

        return view('publico.inicio', array_merge(['config' => $config], $datosPortada));
    }

    public function buscar(Request $request): View
    {
        $qCrudo = $request->query('q');
        $termino = is_scalar($qCrudo) ? mb_substr(trim((string) $qCrudo), 0, 120) : '';
        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $visibilidades = $this->servicioVisibilidad->visibilidadesPermitidas($usuario);

        $carpetas = collect();
        $paginas = collect();
        $proyectos = collect();
        $programas = collect();
        $cursos = collect();
        $articulos = collect();

        if ($termino !== '') {
            $terminoSeguro = addcslashes($termino, '%_\\');
            $mapaCarpetas = Carpeta::query()
                ->select(['id', 'carpeta_padre_id', 'activa', 'visibilidad_id'])
                ->get()
                ->keyBy('id');

            $carpetas = Carpeta::query()
                ->where('activa', true)
                ->whereIn('visibilidad_id', $visibilidades)
                ->where(fn ($q) => $q->whereLike('nombre', "%{$terminoSeguro}%")->orWhereLike('descripcion', "%{$terminoSeguro}%"))
                ->orderBy('nombre')
                ->limit(40)
                ->get()
                ->filter(fn (Carpeta $c) => $this->carpetaAccesibleEnMapa($c->id, $mapaCarpetas, $usuario))
                ->take(10)
                ->values();

            $paginas = Pagina::query()
                ->with('carpeta')
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->whereIn('visibilidad_id', $visibilidades)
                ->where(fn ($q) => $q->whereLike('titulo', "%{$terminoSeguro}%")->orWhereLike('extracto', "%{$terminoSeguro}%"))
                ->latest('publicado_en')
                ->limit(40)
                ->get()
                ->filter(fn (Pagina $p) => $p->carpeta_id === null || $this->carpetaAccesibleEnMapa($p->carpeta_id, $mapaCarpetas, $usuario))
                ->take(12)
                ->values();

            $proyectos = ProyectoPortafolio::query()
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->where(fn ($q) => $q->whereLike('titulo', "%{$terminoSeguro}%")->orWhereLike('resumen', "%{$terminoSeguro}%"))
                ->limit(10)
                ->get();

            $programas = Programa::query()
                ->with('versionActual')
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->whereIn('visibilidad_id', $visibilidades)
                ->where(fn ($q) => $q->whereLike('nombre', "%{$terminoSeguro}%")->orWhereLike('resumen', "%{$terminoSeguro}%"))
                ->limit(10)
                ->get();

            $cursos = Curso::query()
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->where(fn ($q) => $q->whereLike('titulo', "%{$terminoSeguro}%")->orWhereLike('subtitulo', "%{$terminoSeguro}%"))
                ->limit(10)
                ->get();

            $articulos = Articulo::query()
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->whereIn('visibilidad_id', $visibilidades)
                ->where(fn ($q) => $q->whereLike('titulo', "%{$terminoSeguro}%")->orWhereLike('extracto', "%{$terminoSeguro}%"))
                ->limit(10)
                ->get();
        }

        return view('publico.buscar', [
            'termino' => $termino,
            'carpetas' => $carpetas,
            'paginas' => $paginas,
            'proyectos' => $proyectos,
            'programas' => $programas,
            'cursos' => $cursos,
            'articulos' => $articulos,
        ]);
    }

    /**
     * Evalúa toda la cadena ancestra de una carpeta en memoria sin consultas N+1.
     *
     * @param  Collection<int, Carpeta>  $mapaCarpetas
     */
    private function carpetaAccesibleEnMapa(int $carpetaId, Collection $mapaCarpetas, ?Usuario $usuario): bool
    {
        $cursor = $mapaCarpetas->get($carpetaId);
        if (! $cursor instanceof Carpeta) {
            return false;
        }

        $visitados = [];
        while ($cursor !== null) {
            if (in_array($cursor->id, $visitados, true)) {
                return false;
            }
            if (! $cursor->activa || ! $this->servicioVisibilidad->puedeAcceder($cursor->visibilidad_id, $usuario)) {
                return false;
            }
            $visitados[] = $cursor->id;
            $cursor = $cursor->carpeta_padre_id ? $mapaCarpetas->get($cursor->carpeta_padre_id) : null;
        }

        return true;
    }
}
