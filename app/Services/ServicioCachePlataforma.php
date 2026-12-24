<?php

namespace App\Services;

use App\Enums\EstadoPublicacionEnum;
use App\Http\Controllers\SeoController;
use App\Models\Carpeta;
use App\Models\Pagina;
use App\Models\Usuario;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Centraliza caché e invalidación determinística por eventos de modelos
 * para Sitemap XML, menú de navegación CMS y KPIs del Dashboard.
 */
class ServicioCachePlataforma
{
    public const CLAVE_DASHBOARD_KPIS = 'admin_dashboard_kpis_v1';

    public const CLAVE_MENU_VERSION = 'plataforma_menu_publico_version';

    public const CLAVE_CONTENIDO_VERSION = 'plataforma_contenido_publico_version';

    public static function invalidarSitemap(): void
    {
        Cache::forget(SeoController::CLAVE_CACHE_SITEMAP);
    }

    public static function invalidarDashboard(): void
    {
        Cache::forget(self::CLAVE_DASHBOARD_KPIS);
    }

    public static function invalidarMenuPublico(): void
    {
        Cache::add(self::CLAVE_MENU_VERSION, 1, now()->addYear());
        Cache::increment(self::CLAVE_MENU_VERSION);
    }

    public static function invalidarContenidoPublico(): void
    {
        Cache::add(self::CLAVE_CONTENIDO_VERSION, 1, now()->addYear());
        Cache::increment(self::CLAVE_CONTENIDO_VERSION);
    }

    public static function invalidarTodoContenido(): void
    {
        self::invalidarSitemap();
        self::invalidarMenuPublico();
        self::invalidarContenidoPublico();
        self::invalidarDashboard();
    }

    public static function invalidarContenidoSinMenu(): void
    {
        self::invalidarSitemap();
        self::invalidarContenidoPublico();
        self::invalidarDashboard();
    }

    /**
     * Obtiene carpetas raíz y páginas públicas marcadas con mostrar_en_menu,
     * cacheadas por nivel de visibilidad y versión invalidada por eventos.
     *
     * @return array{carpetas: Collection<int, Carpeta>, paginas: Collection<int, Pagina>}
     */
    public function obtenerMenuPublico(?Usuario $usuario): array
    {
        $servicioVis = app(ServicioVisibilidadContenido::class);
        $visibilidades = $servicioVis->visibilidadesPermitidas($usuario);
        sort($visibilidades);

        $version = (int) Cache::get(self::CLAVE_MENU_VERSION, 1);
        $clave = 'plataforma_menu_publico_v'.$version.'_'.implode('_', $visibilidades);

        $construir = function () use ($visibilidades): array {
            $todasCarpetas = Carpeta::query()
                ->select(['id', 'carpeta_padre_id', 'nombre', 'ruta_completa', 'visibilidad_id', 'activa', 'mostrar_en_menu', 'orden'])
                ->orderBy('orden')
                ->orderBy('nombre')
                ->get()
                ->keyBy('id');

            $carpetasMenu = $todasCarpetas
                ->filter(fn (Carpeta $c) => $c->carpeta_padre_id === null
                    && $c->activa
                    && $c->mostrar_en_menu
                    && in_array($c->visibilidad_id->value, $visibilidades, true))
                ->take(5)
                ->values();

            $carpetaAccesible = static function (?int $carpetaId) use ($todasCarpetas, $visibilidades): bool {
                if ($carpetaId === null) {
                    return true;
                }
                $cursor = $todasCarpetas->get($carpetaId);
                if (! $cursor instanceof Carpeta) {
                    return false;
                }
                $visitados = [];
                while ($cursor !== null) {
                    if (in_array($cursor->id, $visitados, true)) {
                        return false;
                    }
                    if (! $cursor->activa || ! in_array($cursor->visibilidad_id->value, $visibilidades, true)) {
                        return false;
                    }
                    $visitados[] = $cursor->id;
                    $cursor = $cursor->carpeta_padre_id ? $todasCarpetas->get($cursor->carpeta_padre_id) : null;
                }

                return true;
            };

            $idsCarpetasAccesibles = $todasCarpetas
                ->filter(fn (Carpeta $c) => $carpetaAccesible($c->id))
                ->keys()
                ->all();

            $paginasMenu = Pagina::query()
                ->select(['id', 'carpeta_id', 'titulo', 'ruta_completa', 'visibilidad_id', 'orden'])
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->where('mostrar_en_menu', true)
                ->whereIn('visibilidad_id', $visibilidades)
                ->where(function ($query) use ($idsCarpetasAccesibles): void {
                    $query->whereNull('carpeta_id');
                    if ($idsCarpetasAccesibles !== []) {
                        $query->orWhereIn('carpeta_id', $idsCarpetasAccesibles);
                    }
                })
                ->orderBy('orden')
                ->orderBy('titulo')
                ->limit(5)
                ->get();

            return [
                'carpetas' => $carpetasMenu,
                'paginas' => $paginasMenu,
            ];
        };

        return Cache::remember($clave, 600, $construir);
    }
}
