<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsCarpetasRecursivasTest extends TestCase
{
    use RefreshDatabase;

    private ServicioCarpetas $servicioCarpetas;

    private ServicioPaginas $servicioPaginas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->servicioCarpetas = app(ServicioCarpetas::class);
        $this->servicioPaginas = app(ServicioPaginas::class);
    }

    public function test_renombrar_y_mover_carpeta_recalcula_rutas_en_cascada(): void
    {
        $raiz = $this->servicioCarpetas->crear(['nombre' => 'Docs', 'slug' => 'docs']);
        $sub = $this->servicioCarpetas->crear([
            'carpeta_padre_id' => $raiz->id,
            'nombre' => 'Laravel',
            'slug' => 'laravel',
        ]);
        $nieto = $this->servicioCarpetas->crear([
            'carpeta_padre_id' => $sub->id,
            'nombre' => 'Livewire',
            'slug' => 'livewire',
        ]);

        $pagina = $this->servicioPaginas->crear([
            'carpeta_id' => $nieto->id,
            'titulo' => 'Primeros pasos',
            'slug' => 'primeros-pasos',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        $this->assertSame('docs/laravel/livewire', $nieto->ruta_completa);
        $this->assertSame('docs/laravel/livewire/primeros-pasos', $pagina->ruta_completa);

        // Renombrar la raíz debe actualizar en cascada todo el subárbol y sus páginas
        $this->servicioCarpetas->actualizar($raiz, ['slug' => 'documentacion']);

        $this->assertSame('documentacion', $raiz->fresh()->ruta_completa);
        $this->assertSame('documentacion/laravel', $sub->fresh()->ruta_completa);
        $this->assertSame('documentacion/laravel/livewire', $nieto->fresh()->ruta_completa);
        $this->assertSame('documentacion/laravel/livewire/primeros-pasos', $pagina->fresh()->ruta_completa);
    }

    public function test_previene_ciclo_infinito_al_mover_carpeta_dentro_de_descendiente(): void
    {
        $padre = $this->servicioCarpetas->crear(['nombre' => 'Guias', 'slug' => 'guias']);
        $hijo = $this->servicioCarpetas->crear(['carpeta_padre_id' => $padre->id, 'nombre' => 'Backend', 'slug' => 'backend']);
        $nieto = $this->servicioCarpetas->crear(['carpeta_padre_id' => $hijo->id, 'nombre' => 'SQL', 'slug' => 'sql']);

        $this->expectException(DomainException::class);
        $this->servicioCarpetas->actualizar($padre, ['carpeta_padre_id' => $nieto->id]);
    }

    public function test_previene_colision_con_rutas_reservadas_y_entre_carpetas_y_paginas(): void
    {
        try {
            $this->servicioCarpetas->crear(['nombre' => 'Cursos', 'slug' => 'cursos']);
            $this->fail('Debió rechazar ruta reservada cursos.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('reservada', $e->getMessage());
        }

        $carpeta = $this->servicioCarpetas->crear(['nombre' => 'Manuales', 'slug' => 'manuales']);

        $this->expectException(DomainException::class);
        $this->servicioPaginas->crear([
            'carpeta_id' => null,
            'titulo' => 'Manuales',
            'slug' => $carpeta->slug,
        ]);
    }

    public function test_no_permite_eliminar_carpeta_con_hijos_o_paginas(): void
    {
        $carpeta = $this->servicioCarpetas->crear(['nombre' => 'Con Contenido', 'slug' => 'con-contenido']);
        $this->servicioPaginas->crear(['carpeta_id' => $carpeta->id, 'titulo' => 'Hoja', 'slug' => 'hoja']);

        $this->expectException(DomainException::class);
        $this->servicioCarpetas->eliminar($carpeta);
    }
}
