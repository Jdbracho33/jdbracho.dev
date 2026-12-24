<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\EstadoSolicitudLicenciaEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Livewire\Admin\GestionProgramas;
use App\Livewire\Publico\FormularioSolicitudLicencia;
use App\Models\Programa;
use App\Models\Rol;
use App\Models\SolicitudLicencia;
use App\Models\Usuario;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SolicitudesLicenciaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $editor;

    private Programa $programa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $this->editor = Usuario::factory()->create();
        $this->editor->roles()->attach($rolEditor->id);

        $this->programa = Programa::query()->create([
            'nombre' => 'ERP Fiscal Pro',
            'slug' => 'erp-fiscal-pro',
            'resumen' => 'Sistema comercial completo.',
            'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 199,
        ]);
    }

    public function test_visitante_envia_solicitud_de_licencia_y_editor_la_aprueba(): void
    {
        Livewire::test(FormularioSolicitudLicencia::class, ['programaId' => $this->programa->id])
            ->set('nombre', 'José Martínez')
            ->set('empresa', 'Inversiones Norte C.A.')
            ->set('rif', 'j-40123456-7')
            ->set('correo', 'jose@inversionesnorte.com')
            ->set('whatsapp', '+58 414 777 8899')
            ->set('plan_solicitado', 'Licencia Multisucursal / Empresa')
            ->set('mensaje', 'Necesitamos 3 cajas en red local.')
            ->call('enviarSolicitud')
            ->assertHasNoErrors()
            ->assertSet('enviado', true);

        $solicitud = SolicitudLicencia::where('correo', 'jose@inversionesnorte.com')->firstOrFail();
        $this->assertSame('J-40123456-7', $solicitud->rif);
        $this->assertSame(EstadoSolicitudLicenciaEnum::PENDIENTE, $solicitud->estado_solicitud_id);

        Livewire::actingAs($this->editor)
            ->test(GestionProgramas::class)
            ->call('cambiarPestana', 'solicitudes')
            ->call('abrirGestionSolicitud', $solicitud->id)
            ->set('solicitud_estado_id', EstadoSolicitudLicenciaEnum::APROBADA->value)
            ->set('solicitud_notas', 'Licencia emitida y enviada por correo.')
            ->call('guardarSolicitud')
            ->assertHasNoErrors();

        $this->assertSame(EstadoSolicitudLicenciaEnum::APROBADA, $solicitud->fresh()->estado_solicitud_id);
        $this->assertSame('Licencia emitida y enviada por correo.', $solicitud->fresh()->notas_internas);
    }
}
