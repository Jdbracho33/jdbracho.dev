<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\Carpeta;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Programa;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\VersionPrograma;
use App\Services\ServicioAcademia;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use App\Traits\ConOrdenamientoTabla;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PermisosBaseSeeder;
use Database\Seeders\ProduccionSeeder;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaLote1IntegridadTest extends TestCase
{
    use RefreshDatabase;

    public function test_version_actual_de_programa_devuelve_version_marcada_actual_aunque_exista_una_mas_reciente_inactiva(): void
    {
        $programa = Programa::query()->create([
            'nombre' => 'Suite Contable',
            'slug' => 'suite-contable',
            'resumen' => 'Control contable multiempresa.',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        $v1 = VersionPrograma::query()->create([
            'programa_id' => $programa->id,
            'numero_version' => 'v1.0.0',
            'es_actual' => true,
            'publicado_en' => now()->subDays(2),
        ]);

        VersionPrograma::query()->create([
            'programa_id' => $programa->id,
            'numero_version' => 'v2.0.0-beta',
            'es_actual' => false,
            'publicado_en' => now(),
        ]);

        $this->assertNotNull($programa->versionActual);
        $this->assertSame($v1->id, $programa->versionActual->id);

        $cargado = Programa::query()->with('versionActual')->findOrFail($programa->id);
        $this->assertNotNull($cargado->versionActual);
        $this->assertSame($v1->id, $cargado->versionActual->id);
    }

    public function test_duplicar_pagina_sin_eager_load_autor_no_viola_modo_estricto_y_trunca_titulos_largos(): void
    {
        $this->seed(PermisosBaseSeeder::class);
        $autor = Usuario::factory()->create();

        $servicioCarpetas = app(ServicioCarpetas::class);
        $servicioPaginas = app(ServicioPaginas::class);

        $carpeta = $servicioCarpetas->crear([
            'nombre' => 'Documentación',
            'slug' => str_repeat('doc-', 20).'base',
        ], $autor);

        $tituloLargo = str_repeat('Guia Avanzada Laravel ', 8); // 176 caracteres
        $slugLargo = str_repeat('guia-avanzada-', 9).'fin'; // 129 caracteres

        $pagina = $servicioPaginas->crear([
            'carpeta_id' => $carpeta->id,
            'titulo' => $tituloLargo,
            'slug' => $slugLargo,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ], $autor);

        $b1 = $servicioPaginas->agregarBloque($pagina, TipoBloquePaginaEnum::TEXTO_MARKDOWN, 'Bloque Uno');
        $b2 = $servicioPaginas->agregarBloque($pagina, TipoBloquePaginaEnum::CODIGO, 'Bloque Dos');

        // Recargar página SIN relación autor para verificar cumplimiento estricto de Model::shouldBeStrict
        $paginaSinAutor = $pagina->fresh();
        $copia = $servicioPaginas->duplicar($paginaSinAutor);

        $this->assertSame($autor->id, $copia->usuario_id);
        $this->assertLessThanOrEqual(180, strlen($copia->titulo));
        $this->assertLessThanOrEqual(140, strlen($copia->slug));
        $this->assertLessThanOrEqual(255, strlen($copia->ruta_completa));
        $this->assertCount(2, $copia->bloques);

        // crear() sin clave slug y moverBloque() con dirección inválida no falla ni altera orden
        $paginaSinSlug = $servicioPaginas->crear([
            'carpeta_id' => $carpeta->id,
            'titulo' => 'Página Sin Slug Explícito',
        ], $autor);
        $this->assertSame('pagina-sin-slug-explicito', $paginaSinSlug->slug);

        $servicioPaginas->moverBloque($b1, 'lateral');
        $this->assertSame(1, $b1->fresh()->orden);
        $this->assertSame(2, $b2->fresh()->orden);
    }

    public function test_servicio_carpetas_valida_slug_omitido_visibilidad_invalida_padre_inexistente_y_rutas_reservadas(): void
    {
        $servicioCarpetas = app(ServicioCarpetas::class);

        $raiz = $servicioCarpetas->crear([
            'nombre' => 'Guías Oficiales',
        ]);
        $this->assertSame('guias-oficiales', $raiz->slug);
        $this->assertCount(1, $raiz->migasDePan());

        try {
            $servicioCarpetas->crear(['nombre' => 'Mala Visibilidad', 'visibilidad_id' => 99]);
            $this->fail('Debió lanzar DomainException para visibilidad inválida.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('visibilidad', $e->getMessage());
        }

        try {
            $servicioCarpetas->crear(['nombre' => 'Padre Perdido', 'carpeta_padre_id' => 999999]);
            $this->fail('Debió lanzar DomainException cuando la carpeta padre no existe.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('padre', $e->getMessage());
        }

        $this->expectException(DomainException::class);
        $servicioCarpetas->crear(['nombre' => 'Assets Build', 'slug' => 'build']);
    }

    public function test_academia_rechaza_completar_leccion_de_otro_curso_o_no_publicada(): void
    {
        $estudiante = Usuario::factory()->create();
        $academia = app(ServicioAcademia::class);

        $cursoA = Curso::query()->create([
            'titulo' => 'Curso A',
            'slug' => 'curso-a',
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        $moduloA = ModuloCurso::query()->create(['curso_id' => $cursoA->id, 'titulo' => 'M1', 'orden' => 1]);
        $leccionBorradorA = Leccion::query()->create([
            'modulo_curso_id' => $moduloA->id,
            'titulo' => 'Oculta',
            'slug' => 'oculta',
            'orden' => 1,
            'publicada' => false,
        ]);

        $cursoB = Curso::query()->create([
            'titulo' => 'Curso B',
            'slug' => 'curso-b',
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        $moduloB = ModuloCurso::query()->create(['curso_id' => $cursoB->id, 'titulo' => 'M1', 'orden' => 1]);
        $leccionB = Leccion::query()->create([
            'modulo_curso_id' => $moduloB->id,
            'titulo' => 'De Otro Curso',
            'slug' => 'de-otro-curso',
            'orden' => 1,
            'publicada' => true,
        ]);

        try {
            $academia->alternarLeccionCompletada($estudiante, $cursoA, $leccionB);
            $this->fail('Debió rechazar lección perteneciente a otro curso.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('no pertenece', $e->getMessage());
        }

        $this->expectException(DomainException::class);
        $academia->alternarLeccionCompletada($estudiante, $cursoA, $leccionBorradorA);
    }

    public function test_usuario_suspendido_no_conserva_permisos_ni_acceso_admin(): void
    {
        $this->seed(PermisosBaseSeeder::class);

        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $usuario = Usuario::factory()->inactivo()->create();
        $usuario->roles()->attach($rolSuper->id);

        $this->assertFalse($usuario->tienePermiso('dashboard.ver'));
        $this->assertFalse($usuario->puedeAccederAdmin());

        $config = ConfiguracionSitio::obtener();
        $this->assertSame(0.0, $config->convertirUsdABs(-50));
    }

    public function test_con_ordenamiento_tabla_no_invoca_funciones_globales_php_como_callables(): void
    {
        $componente = new class
        {
            use ConOrdenamientoTabla;

            protected function columnasOrdenables(): array
            {
                return ['fecha' => 'date'];
            }

            public function aplicar(Builder $query): Builder
            {
                return $this->aplicarOrdenamiento($query, 'id', 'desc');
            }
        };

        $componente->ordenarPor('fecha');
        $sql = $componente->aplicar(Usuario::query())->toSql();

        $this->assertStringContainsString('order by `date` asc', strtolower(str_replace('"', '`', $sql)));
    }

    public function test_produccion_seeder_usa_config_y_database_seeder_es_idempotente_en_ejecucion_doble(): void
    {
        config([
            'auth.seed_superadmin.email' => 'admin.custom@ejemplo.com',
            'auth.seed_superadmin.password' => 'ClaveCustom2026!',
        ]);

        $this->seed(ProduccionSeeder::class);

        $admin = Usuario::where('email', 'admin.custom@ejemplo.com')->firstOrFail();
        $this->assertTrue($admin->esSuperAdmin());

        $this->seed(DatabaseSeeder::class);
        $conteoUsuarios = Usuario::count();
        $conteoCarpetas = Carpeta::count();
        $conteoProgramas = Programa::count();
        $conteoCursos = Curso::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($conteoUsuarios, Usuario::count());
        $this->assertSame($conteoCarpetas, Carpeta::count());
        $this->assertSame($conteoProgramas, Programa::count());
        $this->assertSame($conteoCursos, Curso::count());
    }
}
