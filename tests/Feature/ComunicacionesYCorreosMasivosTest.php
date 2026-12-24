<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Livewire\Admin\GestionComunicaciones;
use App\Livewire\Admin\GestionUsuarios;
use App\Livewire\Publico\FormularioSolicitudLicencia;
use App\Mail\BienvenidaUsuarioMail;
use App\Mail\ComunicadoPlataformaMail;
use App\Mail\NotificacionCertificadoEmitidoMail;
use App\Mail\NuevaSolicitudLicenciaAdminMail;
use App\Models\CampanaCorreo;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\InscripcionCurso;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Programa;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioAcademia;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ComunicacionesYCorreosMasivosTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $superAdmin;

    private Usuario $editor;

    private Usuario $estudiante1;

    private Usuario $estudiante2;

    private Usuario $suspendido;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolAdmin = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();

        $this->superAdmin = Usuario::factory()->create([
            'nombre' => 'Jefe Portafolio',
            'email' => 'admin@miportafolio.com',
            'email_verificado_en' => now(),
            'activo' => true,
        ]);
        $this->superAdmin->roles()->attach($rolAdmin->id);

        $this->editor = Usuario::factory()->create([
            'nombre' => 'Editor Delegado',
            'email' => 'editor@miportafolio.com',
            'email_verificado_en' => now(),
            'activo' => true,
        ]);
        $this->editor->roles()->attach($rolEditor->id);
        $this->editor->otorgarPermisoDirecto('configuracion.gestionar');

        $this->estudiante1 = Usuario::factory()->create([
            'nombre' => 'Ana Pérez',
            'email' => 'ana.perez@ejemplo.com',
            'email_verificado_en' => now(),
            'activo' => true,
        ]);
        $this->estudiante1->roles()->attach($rolEstudiante->id);

        $this->estudiante2 = Usuario::factory()->create([
            'nombre' => 'Carlos Gómez',
            'email' => 'carlos.gomez@ejemplo.com',
            'email_verificado_en' => null,
            'activo' => true,
        ]);
        $this->estudiante2->roles()->attach($rolEstudiante->id);

        $this->suspendido = Usuario::factory()->create([
            'nombre' => 'Cuenta Suspendida',
            'email' => 'suspendido@ejemplo.com',
            'email_verificado_en' => now(),
            'activo' => false,
        ]);
        $this->suspendido->roles()->attach($rolEstudiante->id);

        ConfiguracionSitio::obtener()->update([
            'nombre_marca' => 'Portafolio Pro',
            'email_contacto' => 'contacto@miportafolio.com',
            'mail_remitente_correo' => 'envios@miportafolio.com',
            'mail_remitente_nombre' => 'Portafolio Pro Oficial',
        ]);
    }

    public function test_solo_super_admin_activo_accede_al_centro_de_comunicaciones(): void
    {
        $this->get(route('admin.comunicaciones'))->assertRedirect(route('login'));
        $this->actingAs($this->estudiante1)->get(route('admin.comunicaciones'))->assertForbidden();
        $this->actingAs($this->editor)->get(route('admin.comunicaciones'))->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->get(route('admin.comunicaciones'))
            ->assertOk()
            ->assertSee('envios@miportafolio.com')
            ->assertSee('Redactar Comunicado');
    }

    public function test_envio_masivo_general_personaliza_variables_excluye_suspendidos_y_guarda_historial(): void
    {
        Mail::fake();

        Livewire::actingAs($this->superAdmin)
            ->test(GestionComunicaciones::class)
            ->set('segmento', 'todos')
            ->set('asunto', 'Hola {nombre} desde {marca}')
            ->set('contenido_markdown', 'Bienvenido **{nombre}** ({email}) a las novedades de **{marca}**.')
            ->set('cta_texto', 'Ver Portafolio')
            ->set('cta_url', '/portafolio')
            ->set('modoEnvio', 'cola')
            ->call('enviarComunicado')
            ->assertHasNoErrors();

        // 4 activos (superAdmin, editor, estudiante1, estudiante2); suspendido excluido
        Mail::assertQueued(ComunicadoPlataformaMail::class, 4);
        Mail::assertNotQueued(ComunicadoPlataformaMail::class, fn (ComunicadoPlataformaMail $m) => $m->hasTo('suspendido@ejemplo.com'));

        Mail::assertQueued(ComunicadoPlataformaMail::class, function (ComunicadoPlataformaMail $mail): bool {
            if (! $mail->hasTo('ana.perez@ejemplo.com')) {
                return false;
            }
            $sobre = $mail->envelope();

            return $sobre->from?->address === 'envios@miportafolio.com'
                && $sobre->subject === 'Hola Ana Pérez desde Portafolio Pro';
        });

        $campana = CampanaCorreo::query()->latest('id')->firstOrFail();
        $this->assertSame(4, $campana->total_destinatarios);
        $this->assertSame('encolada', $campana->estado);
        $this->assertDatabaseHas('registros_auditoria', [
            'accion' => 'comunicaciones.campana_enviada',
            'entidad_id' => $campana->id,
        ]);
    }

    public function test_checklist_con_buscador_y_segmentos_por_curso_y_verificacion(): void
    {
        Mail::fake();

        // 1. Checklist manual con buscador + envío inmediato
        Livewire::actingAs($this->superAdmin)
            ->test(GestionComunicaciones::class)
            ->set('segmento', 'seleccion_manual')
            ->set('busquedaUsuario', 'Ana Pérez')
            ->call('seleccionarTodosFiltrados')
            ->assertSet('usuariosSeleccionadosIds', [$this->estudiante1->id])
            ->call('aplicarPlantillaMensaje', 'novedad_portafolio')
            ->set('modoEnvio', 'inmediato')
            ->call('enviarComunicado')
            ->assertHasNoErrors();

        Mail::assertSent(ComunicadoPlataformaMail::class, 1);
        Mail::assertSent(ComunicadoPlataformaMail::class, fn (ComunicadoPlataformaMail $m) => $m->hasTo('ana.perez@ejemplo.com'));
        $this->assertDatabaseHas('campanas_correo', [
            'segmento_tipo' => 'seleccion_manual',
            'total_destinatarios' => 1,
            'estado' => 'completada',
        ]);

        // 2. Segmento por curso inscrito
        Mail::fake();
        $curso = Curso::query()->create([
            'titulo' => 'Curso Laravel Avanzado',
            'slug' => 'curso-laravel-avanzado',
            'nivel_id' => NivelCursoEnum::AVANZADO->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'usuario_id' => $this->superAdmin->id,
        ]);
        InscripcionCurso::query()->create([
            'usuario_id' => $this->estudiante2->id,
            'curso_id' => $curso->id,
            'progreso_porcentaje' => 25,
        ]);

        Livewire::actingAs($this->superAdmin)
            ->test(GestionComunicaciones::class)
            ->set('segmento', 'curso')
            ->set('filtroCursoId', (string) $curso->id)
            ->set('asunto', 'Nueva lección en tu curso')
            ->set('contenido_markdown', 'Hola {nombre}, revisa el nuevo módulo del curso.')
            ->set('modoEnvio', 'cola')
            ->call('enviarComunicado')
            ->assertHasNoErrors();

        Mail::assertQueued(ComunicadoPlataformaMail::class, 1);
        Mail::assertQueued(ComunicadoPlataformaMail::class, fn (ComunicadoPlataformaMail $m) => $m->hasTo('carlos.gomez@ejemplo.com'));

        // 3. Segmento sin verificar
        Mail::fake();
        Livewire::actingAs($this->superAdmin)
            ->test(GestionComunicaciones::class)
            ->set('segmento', 'sin_verificar')
            ->call('aplicarPlantillaMensaje', 'recordatorio_verificacion')
            ->call('enviarComunicado')
            ->assertHasNoErrors();

        Mail::assertQueued(ComunicadoPlataformaMail::class, 1);
        Mail::assertQueued(ComunicadoPlataformaMail::class, fn (ComunicadoPlataformaMail $m) => $m->hasTo('carlos.gomez@ejemplo.com'));

        // 4. Reutilizar campaña desde historial
        $campana = CampanaCorreo::query()->latest('id')->firstOrFail();
        Livewire::actingAs($this->superAdmin)
            ->test(GestionComunicaciones::class)
            ->call('cargarCampanaEnRedactor', $campana->id)
            ->assertSet('asunto', $campana->asunto)
            ->assertSet('pestana', 'redactar');
    }

    public function test_correos_automaticos_de_bienvenida_solicitud_licencia_y_certificado(): void
    {
        Mail::fake();

        // 1. Bienvenida al crear usuario desde GestionUsuarios
        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        Livewire::actingAs($this->superAdmin)
            ->test(GestionUsuarios::class)
            ->call('abrirModalCrear')
            ->set('nombre', 'Sofía Nueva')
            ->set('email', 'sofia.nueva@ejemplo.com')
            ->set('password', 'ClaveSegura2026!')
            ->set('rol_id', $rolEstudiante->id)
            ->set('enviar_bienvenida', true)
            ->call('guardarUsuario')
            ->assertHasNoErrors();

        Mail::assertQueued(BienvenidaUsuarioMail::class, function (BienvenidaUsuarioMail $mail): bool {
            return $mail->hasTo('sofia.nueva@ejemplo.com')
                && $mail->envelope()->from?->address === 'envios@miportafolio.com';
        });

        // 2. Alerta al correo administrativo cuando alguien envía una solicitud de licencia
        $programa = Programa::query()->create([
            'nombre' => 'Facturador Cloud',
            'slug' => 'facturador-cloud',
            'resumen' => 'Sistema de facturación comercial.',
            'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 120,
        ]);

        Livewire::test(FormularioSolicitudLicencia::class, ['programaId' => $programa->id])
            ->set('nombre', 'Empresa Interesada')
            ->set('correo', 'compras@empresa.com')
            ->set('whatsapp', '+584121234567')
            ->set('plan_solicitado', 'Licencia Anual')
            ->set('mensaje', 'Necesitamos 5 estaciones.')
            ->call('enviarSolicitud')
            ->assertHasNoErrors();

        Mail::assertQueued(NuevaSolicitudLicenciaAdminMail::class, function (NuevaSolicitudLicenciaAdminMail $mail): bool {
            return $mail->hasTo('contacto@miportafolio.com')
                && $mail->envelope()->from?->address === 'envios@miportafolio.com';
        });

        // 3. Notificación automática al emitir certificado UUID del curso
        $curso = Curso::query()->create([
            'titulo' => 'Curso Certificado Express',
            'slug' => 'curso-certificado-express',
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'usuario_id' => $this->superAdmin->id,
            'publicado_en' => now(),
        ]);
        $modulo = ModuloCurso::query()->create(['curso_id' => $curso->id, 'titulo' => 'Módulo 1', 'orden' => 1]);
        $leccion = Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Lección Final',
            'slug' => 'leccion-final',
            'duracion_minutos' => 10,
            'orden' => 1,
            'publicada' => true,
        ]);

        app(ServicioAcademia::class)->alternarLeccionCompletada($this->estudiante1, $curso, $leccion);

        Mail::assertQueued(NotificacionCertificadoEmitidoMail::class, function (NotificacionCertificadoEmitidoMail $mail): bool {
            return $mail->hasTo('ana.perez@ejemplo.com')
                && $mail->envelope()->from?->address === 'envios@miportafolio.com';
        });
    }
}
