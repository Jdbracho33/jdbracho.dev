<?php

namespace Tests\Feature;

use App\Models\ConfiguracionSitio;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProduccionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedersYRutasPublicasFase1Test extends TestCase
{
    use RefreshDatabase;

    public function test_produccion_seeder_es_limpio_e_idempotente(): void
    {
        $this->seed(ProduccionSeeder::class);
        $this->seed(ProduccionSeeder::class);

        $this->assertSame(3, Rol::count());
        $this->assertSame(1, Usuario::count());
        $this->assertSame(1, ConfiguracionSitio::count());
        $this->assertTrue(Usuario::firstOrFail()->esSuperAdmin());
    }

    public function test_database_seeder_siembra_usuarios_demo_sin_errores(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThanOrEqual(8, Usuario::count());
        $this->assertTrue(Usuario::where('email', 'instructor@plataforma.local')->firstOrFail()->tieneRol(Rol::EDITOR_INSTRUCTOR));
        $this->assertTrue(Usuario::where('email', 'estudiante@plataforma.local')->firstOrFail()->tieneRol(Rol::CLIENTE_ESTUDIANTE));
    }

    public function test_rutas_publicas_base_responden_http_200(): void
    {
        $this->seed(ProduccionSeeder::class);

        foreach ([
            route('inicio'),
            route('buscar', ['q' => 'laravel']),
            route('portafolio.index'),
            route('programas.index'),
            route('cursos.index'),
            route('blog.index'),
            route('canal.index'),
            route('login'),
            route('registro'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
