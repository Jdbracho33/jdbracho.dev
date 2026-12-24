<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\Articulo;
use App\Models\Carpeta;
use App\Models\Curso;
use App\Models\Pagina;
use App\Models\Programa;
use App\Models\ProyectoPortafolio;
use App\Models\PublicacionCanal;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public const CLAVE_CACHE_SITEMAP = 'plataforma_seo_sitemap_xml_v1';

    public function sitemap(): Response
    {
        $xml = Cache::remember(self::CLAVE_CACHE_SITEMAP, 600, fn (): string => $this->construirXmlSitemap());

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    private function construirXmlSitemap(): string
    {
        $urls = [];
        $ahora = now()->toAtomString();

        // Secciones raíz públicas
        foreach ([
            ['loc' => route('inicio'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('portafolio.index'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('programas.index'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('cursos.index'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('rutas.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('blog.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('canal.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ] as $estatica) {
            $urls[] = array_merge($estatica, ['lastmod' => $ahora]);
        }

        // Carpetas CMS públicas y activas (verificando que toda su cadena ancestra también sea pública y activa)
        $todasCarpetas = Carpeta::query()
            ->select(['id', 'carpeta_padre_id', 'ruta_completa', 'visibilidad_id', 'activa', 'updated_at'])
            ->orderBy('ruta_completa')
            ->get()
            ->keyBy('id');

        $carpetasPublicasIds = [];
        foreach ($todasCarpetas as $carpeta) {
            $cursor = $carpeta;
            $visitados = [];
            $esPublica = true;

            while ($cursor !== null) {
                if (in_array($cursor->id, $visitados, true)) {
                    $esPublica = false;
                    break;
                }
                $visitados[] = $cursor->id;
                if (! $cursor->activa || $cursor->visibilidad_id !== VisibilidadContenidoEnum::PUBLICA) {
                    $esPublica = false;
                    break;
                }
                if ($cursor->carpeta_padre_id !== null) {
                    $padre = $todasCarpetas->get($cursor->carpeta_padre_id);
                    if (! $padre instanceof Carpeta) {
                        $esPublica = false;
                        break;
                    }
                    $cursor = $padre;
                } else {
                    $cursor = null;
                }
            }

            if ($esPublica) {
                $carpetasPublicasIds[$carpeta->id] = true;
                $urls[] = [
                    'loc' => url('/'.$carpeta->ruta_completa),
                    'lastmod' => $carpeta->updated_at?->toAtomString() ?? now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                ];
            }
        }

        // Páginas CMS publicadas y públicas (solo en raíz o dentro de carpetas completamente públicas/activas)
        Pagina::query()
            ->select(['carpeta_id', 'ruta_completa', 'updated_at'])
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->where('visibilidad_id', VisibilidadContenidoEnum::PUBLICA->value)
            ->orderBy('ruta_completa')
            ->get()
            ->each(function (Pagina $p) use (&$urls, $carpetasPublicasIds): void {
                if ($p->carpeta_id !== null && ! isset($carpetasPublicasIds[$p->carpeta_id])) {
                    return;
                }
                $urls[] = [
                    'loc' => url('/'.$p->ruta_completa),
                    'lastmod' => $p->updated_at?->toAtomString() ?? now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            });

        // Proyectos de Portafolio publicados
        ProyectoPortafolio::query()
            ->select(['slug', 'updated_at'])
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->orderBy('slug')
            ->get()
            ->each(function (ProyectoPortafolio $p) use (&$urls): void {
                $urls[] = [
                    'loc' => route('portafolio.mostrar', ['slug' => $p->slug]),
                    'lastmod' => $p->updated_at?->toAtomString() ?? now()->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ];
            });

        // Programas publicados
        Programa::query()
            ->select(['slug', 'updated_at'])
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->where('visibilidad_id', VisibilidadContenidoEnum::PUBLICA->value)
            ->orderBy('slug')
            ->get()
            ->each(function (Programa $p) use (&$urls): void {
                $urls[] = [
                    'loc' => route('programas.mostrar', ['slug' => $p->slug]),
                    'lastmod' => $p->updated_at?->toAtomString() ?? now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            });

        // Cursos publicados
        Curso::query()
            ->select(['slug', 'updated_at'])
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->orderBy('slug')
            ->get()
            ->each(function (Curso $c) use (&$urls): void {
                $urls[] = [
                    'loc' => route('cursos.mostrar', ['slug' => $c->slug]),
                    'lastmod' => $c->updated_at?->toAtomString() ?? now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            });

        // Artículos técnicos publicados y públicos
        Articulo::query()
            ->select(['slug', 'updated_at'])
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->where('visibilidad_id', VisibilidadContenidoEnum::PUBLICA->value)
            ->orderBy('slug')
            ->get()
            ->each(function (Articulo $a) use (&$urls): void {
                $urls[] = [
                    'loc' => route('blog.mostrar', ['slug' => $a->slug]),
                    'lastmod' => $a->updated_at?->toAtomString() ?? now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            });

        // Publicaciones del canal publicadas
        PublicacionCanal::query()
            ->select(['slug', 'updated_at'])
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->orderBy('slug')
            ->get()
            ->each(function (PublicacionCanal $p) use (&$urls): void {
                $urls[] = [
                    'loc' => route('canal.mostrar', ['slug' => $p->slug]),
                    'lastmod' => $p->updated_at?->toAtomString() ?? now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                ];
            });

        return view('seo.sitemap', ['urls' => $urls])->render();
    }

    public function robots(): Response
    {
        $contenido = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /mi-cuenta',
            'Disallow: /aula',
            'Disallow: /descargas',
            'Disallow: /api',
            'Disallow: /ingresar',
            'Disallow: /registro',
            '',
            'Sitemap: '.route('seo.sitemap'),
            '',
        ]);

        return response($contenido, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
