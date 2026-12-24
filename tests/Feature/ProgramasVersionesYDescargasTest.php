<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Livewire\Admin\GestionProgramas;
use App\Models\DescargaPrograma;
use App\Models\Programa;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\VersionPrograma;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProgramasVersionesYDescargasTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $editor;

    private Usuario $estudiante;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $this->editor = Usuario::factory()->create();
        $this->editor->roles()->attach($rolEditor->id);

        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        $this->estudiante = Usuario::factory()->create();
        $this->estudiante->roles()->attach($rolEstudiante->id);
    }

    public function test_publicacion_de_programa_y_version_privada_con_sha256_y_descarga_auditada(): void
    {
        Storage::fake('local');

        Livewire::actingAs($this->editor)
            ->test(GestionProgramas::class)
            ->call('abrirModalCrearPrograma')
            ->set('nombre', 'Herramienta Backup CLI')
            ->set('slug', 'herramienta-backup-cli')
            ->set('categoria', 'DevOps')
            ->set('resumen', 'Respaldos cifrados rápidos para proyectos Laravel.')
            ->set('tipo_acceso_id', TipoAccesoEnum::GRATUITO->value)
            ->set('visibilidad_id', VisibilidadContenidoEnum::PUBLICA->value)
            ->set('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->call('guardarPrograma')
            ->assertHasNoErrors();

        $programa = Programa::where('slug', 'herramienta-backup-cli')->firstOrFail();

        $archivoFake = UploadedFile::fake()->createWithContent('backup-cli-v1.0.zip', 'contenido-binario-de-prueba-v1');

        Livewire::actingAs($this->editor)
            ->test(GestionProgramas::class)
            ->call('verVersionesDe', $programa->id)
            ->call('abrirModalCrearVersion')
            ->set('numero_version', 'v1.0.0')
            ->set('titulo_lanzamiento', 'Lanzamiento Inicial')
            ->set('changelog', '- Soporte inicial Linux/Windows')
            ->set('archivoPaquete', $archivoFake)
            ->set('version_es_actual', true)
            ->call('guardarVersion')
            ->assertHasNoErrors();

        $version = VersionPrograma::where('programa_id', $programa->id)->where('numero_version', 'v1.0.0')->firstOrFail();
        $this->assertTrue($version->es_actual);
        $this->assertNotEmpty($version->hash_sha256);
        $this->assertSame(64, strlen($version->hash_sha256));
        Storage::disk('local')->assertExists($version->ruta_archivo_local);

        // Descarga pública exitosa e incremento real de contadores + auditoría
        $respuesta = $this->get(route('programas.descargar', ['slug' => $programa->slug]));
        $respuesta->assertOk();
        $respuesta->assertHeader('content-disposition');

        $this->assertSame(1, $programa->fresh()->descargas_totales);
        $this->assertSame(1, $version->fresh()->descargas);
        $this->assertSame(1, DescargaPrograma::where('programa_id', $programa->id)->count());
    }

    public function test_programa_de_pago_bloquea_descarga_a_invitados_y_permite_a_clientes_autorizados(): void
    {
        Storage::fake('local');

        $programaPago = Programa::query()->create([
            'nombre' => 'ERP Pro Licencia',
            'slug' => 'erp-pro-licencia',
            'resumen' => 'Software comercial con control de licencias.',
            'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 150,
            'es_producto_estrella' => true,
        ]);

        Storage::disk('local')->put('programas/erp-pro.zip', 'paquete-comercial');
        VersionPrograma::query()->create([
            'programa_id' => $programaPago->id,
            'numero_version' => 'v2.0.0',
            'ruta_archivo_local' => 'programas/erp-pro.zip',
            'nombre_archivo_descarga' => 'erp-pro-v2.0.0.zip',
            'tamano_bytes' => 17,
            'hash_sha256' => hash('sha256', 'paquete-comercial'),
            'es_actual' => true,
            'publicado_en' => now(),
        ]);

        // Invitado redirige a login
        $this->get(route('programas.descargar', ['slug' => 'erp-pro-licencia']))->assertRedirect(route('login'));

        // Usuario autenticado SIN permiso programas.descargar_premium recibe 403
        $sinPermiso = Usuario::factory()->create();
        $this->actingAs($sinPermiso)
            ->get(route('programas.descargar', ['slug' => 'erp-pro-licencia']))
            ->assertForbidden();

        // Cliente / Estudiante gratuito SIN permiso premium asignado también recibe 403 (AUD-06)
        $this->actingAs($this->estudiante)
            ->get(route('programas.descargar', ['slug' => 'erp-pro-licencia']))
            ->assertForbidden();

        // Tras conceder permiso autorizado programas.descargar_premium sí puede descargar
        $this->estudiante->otorgarPermisoDirecto('programas.descargar_premium');
        $this->actingAs($this->estudiante->fresh())
            ->get(route('programas.descargar', ['slug' => 'erp-pro-licencia']))
            ->assertOk();

        $this->assertSame(1, $programaPago->fresh()->descargas_totales);
    }
}
