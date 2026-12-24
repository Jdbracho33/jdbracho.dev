<?php

namespace Tests\Feature;

use App\Livewire\Admin\GestionConfiguracionSitio;
use App\Models\ConfiguracionSitio;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioTasaBcv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ActualizacionTasaBcvTest extends TestCase
{
    use RefreshDatabase;

    private function crearSuperAdmin(): Usuario
    {
        $rol = Rol::query()->firstOrCreate(
            ['clave' => Rol::CLAVE_SUPER_ADMIN],
            ['nombre' => Rol::SUPER_ADMIN, 'es_sistema' => true]
        );
        $pVer = Permiso::query()->firstOrCreate(['clave' => 'configuracion.ver'], ['nombre' => 'Ver config', 'modulo' => 'CONFIGURACION']);
        $pGes = Permiso::query()->firstOrCreate(['clave' => 'configuracion.gestionar'], ['nombre' => 'Editar config', 'modulo' => 'CONFIGURACION']);
        $rol->permisos()->syncWithoutDetaching([$pVer->id, $pGes->id]);

        $usuario = Usuario::query()->create([
            'nombre' => 'Admin BCV',
            'email' => 'admin-bcv@ejemplo.test',
            'password' => 'password123',
            'activo' => true,
            'email_verificado_en' => now(),
        ]);
        $usuario->roles()->sync([$rol->id]);

        return $usuario;
    }

    public function test_extractor_soporta_multiples_formatos_json_de_tasa_bcv(): void
    {
        $servicio = app(ServicioTasaBcv::class);

        $this->assertSame(86.45, $servicio->extraerTasaDePayload(['promedio' => 86.45]));
        $this->assertSame(87.12, $servicio->extraerTasaDePayload(['monitors' => ['bcv' => ['price' => '87,12']]]));
        $this->assertSame(88.5, $servicio->extraerTasaDePayload([
            ['fuente' => 'paralelo', 'promedio' => 95.0],
            ['fuente' => 'oficial', 'promedio' => 88.5],
        ]));
        $this->assertSame(89.25, $servicio->extraerTasaDePayload(['custom' => ['nested' => ['val' => 89.25]]], 'custom.nested.val'));
    }

    public function test_actualiza_tasa_bcv_desde_panel_admin_y_cifra_token(): void
    {
        $admin = $this->crearSuperAdmin();

        Http::fake([
            'https://ve.dolarapi.com/v1/dolares/oficial' => Http::response([
                'fuente' => 'oficial',
                'nombre' => 'Oficial',
                'promedio' => 91.3456,
            ], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(GestionConfiguracionSitio::class)
            ->set('bcv_auto_habilitado', true)
            ->set('bcv_api_url', 'https://ve.dolarapi.com/v1/dolares/oficial')
            ->set('bcv_api_token_nuevo', 'mi-token-secreto-bcv')
            ->set('bcv_intervalo_minutos', 60)
            ->call('actualizarTasaBcvAhora')
            ->assertHasNoErrors()
            ->assertSet('tasa_referencia_bs', '91.3456')
            ->assertSet('resultadoBcvTipo', 'success');

        $config = ConfiguracionSitio::obtener()->fresh();
        $this->assertSame(91.3456, (float) $config->tasa_referencia_bs);
        $this->assertNotNull($config->bcv_ultima_actualizacion_en);
        $this->assertNotSame('mi-token-secreto-bcv', $config->getAttributes()['bcv_api_token']);
        $this->assertSame('mi-token-secreto-bcv', $config->obtenerBcvApiTokenDescifrado());
    }

    public function test_bloquea_urls_inseguras_ssrf_en_produccion(): void
    {
        $envOriginal = $this->app['env'];
        $this->app['env'] = 'production';
        try {
            $this->assertFalse(ServicioTasaBcv::esUrlApiPermitida('http://ve.dolarapi.com/v1/dolares/oficial'));
            $this->assertFalse(ServicioTasaBcv::esUrlApiPermitida('https://127.0.0.1/api'));
            $this->assertFalse(ServicioTasaBcv::esUrlApiPermitida('https://localhost/api'));
            $this->assertFalse(ServicioTasaBcv::esUrlApiPermitida('https://169.254.169.254/latest/meta-data/'));
        } finally {
            $this->app['env'] = $envOriginal;
        }
    }

    public function test_comando_programado_respeta_intervalo_y_flag_forzar(): void
    {
        $config = ConfiguracionSitio::obtener();
        $config->update([
            'bcv_auto_habilitado' => true,
            'bcv_api_url' => 'https://api-bcv.ejemplo.test/tasa',
            'bcv_intervalo_minutos' => 60,
            'tasa_referencia_bs' => 80.0000,
            'bcv_ultima_actualizacion_en' => now()->subMinutes(10),
        ]);

        Http::fake([
            'https://api-bcv.ejemplo.test/tasa' => Http::response(['promedio' => 92.5], 200),
        ]);

        // Sin --forzar debe omitirse por no haber transcurrido 60 min
        $this->assertSame(0, Artisan::call('plataforma:actualizar-tasa-bcv'));
        Http::assertNothingSent();
        $this->assertSame(80.0, (float) $config->fresh()->tasa_referencia_bs);

        // Con --forzar actualiza inmediatamente
        $this->assertSame(0, Artisan::call('plataforma:actualizar-tasa-bcv', ['--forzar' => true]));
        $this->assertSame(92.5, (float) $config->fresh()->tasa_referencia_bs);
    }
}
