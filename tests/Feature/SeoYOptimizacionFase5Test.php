<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class SeoYOptimizacionFase5Test extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_incluye_contenido_publico_y_excluye_privado_o_borradores(): void
    {
        $this->seed(DatabaseSeeder::class);

        $carpetaPrivada = app(ServicioCarpetas::class)->crear([
            'nombre' => 'Solo Interno',
            'slug' => 'solo-interno',
            'visibilidad_id' => VisibilidadContenidoEnum::PRIVADA->value,
        ]);

        app(ServicioPaginas::class)->crear([
            'carpeta_id' => $carpetaPrivada->id,
            'titulo' => 'Borrador Oculto',
            'slug' => 'borrador-oculto',
            'estado_id' => EstadoPublicacionEnum::BORRADOR->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);

        $respuesta = $this->get(route('seo.sitemap'));
        $respuesta->assertOk();
        $respuesta->assertHeader('content-type', 'application/xml; charset=UTF-8');

        $xml = $respuesta->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));

        // Contenido público sembrado presente
        $this->assertStringContainsString('/documentacion', $xml);
        $this->assertStringContainsString('/portafolio/suite-erp-pos-multimoneda', $xml);
        $this->assertStringContainsString('/programas/erp-pos-multimoneda-pro', $xml);
        $this->assertStringContainsString('/cursos/laravel-12-livewire-3-desde-cero', $xml);
        $this->assertStringContainsString('/blog/erradicar-consultas-n1-laravel-12-modo-estricto', $xml);

        // Contenido privado o borrador excluido
        $this->assertStringNotContainsString('/solo-interno', $xml);
        $this->assertStringNotContainsString('/borrador-oculto', $xml);
    }

    public function test_robots_txt_dinamico_protege_rutas_privadas_y_declara_sitemap(): void
    {
        $respuesta = $this->get(route('seo.robots'));
        $respuesta->assertOk();
        $respuesta->assertHeader('content-type', 'text/plain; charset=UTF-8');

        $texto = $respuesta->getContent();
        $this->assertStringContainsString('Disallow: /admin', $texto);
        $this->assertStringContainsString('Disallow: /mi-cuenta', $texto);
        $this->assertStringContainsString('Disallow: /aula', $texto);
        $this->assertStringContainsString('Sitemap: '.route('seo.sitemap'), $texto);
    }

    public function test_metadatos_opengraph_y_canonical_se_renderizan_en_paginas_publicas(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:description"', false)
            ->assertSee('property="og:locale" content="es_ES"', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('name="twitter:card"', false);
    }

    public function test_vistas_blade_no_dependen_de_cdns_externos(): void
    {
        $directorio = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
        $patronesProhibidos = ['cdn.tailwindcss.com', 'unpkg.com', 'cdn.jsdelivr.net', 'cdnjs.cloudflare.com', 'fonts.googleapis.com'];

        foreach ($directorio as $archivo) {
            if (! $archivo->isFile() || $archivo->getExtension() !== 'php') {
                continue;
            }
            $contenido = file_get_contents($archivo->getPathname()) ?: '';
            foreach ($patronesProhibidos as $cdn) {
                $this->assertStringNotContainsString($cdn, $contenido, "Se detectó CDN externo ({$cdn}) en {$archivo->getPathname()}");
            }
        }
    }
}
