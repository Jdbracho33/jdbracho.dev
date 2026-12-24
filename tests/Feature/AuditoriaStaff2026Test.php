<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Http\Middleware\VerificarPermisoRuta;
use App\Http\Middleware\VerificarUsuarioActivo;
use App\Livewire\Academia\AulaVirtual;
use App\Livewire\Admin\GestionProgramas;
use App\Livewire\Admin\GestionUsuarios;
use App\Livewire\Publico\CajaComentarios;
use App\Livewire\Publico\EvaluadorQuizzesTemario;
use App\Models\Certificado;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\EvaluacionModulo;
use App\Models\InscripcionCurso;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Permiso;
use App\Models\PreguntaEvaluacion;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioAcademia;
use App\Services\ServicioCorreoPlataforma;
use App\Services\ServicioDiplomaPdf;
use App\Services\ServicioSanitizadorHtml;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AuditoriaStaff2026Test extends TestCase
{
    use RefreshDatabase;

    private Usuario $superAdmin;

    private Usuario $estudiante;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $this->superAdmin = Usuario::factory()->create(['email_verificado_en' => now()]);
        $this->superAdmin->roles()->attach($rolSuper->id);

        $rolEst = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        $this->estudiante = Usuario::factory()->create(['email_verificado_en' => now()]);
        $this->estudiante->roles()->attach($rolEst->id);
    }

    public function test_aud_01_middleware_permisos_falla_cerrado_y_livewire_registra_middlewares_persistentes(): void
    {
        $persistentes = Livewire::getPersistentMiddleware();
        $this->assertContains(VerificarUsuarioActivo::class, $persistentes);
        $this->assertContains(VerificarPermisoRuta::class, $persistentes);

        $middleware = new VerificarPermisoRuta;
        $request = Request::create('/admin/prueba', 'GET');
        $request->setUserResolver(fn () => $this->estudiante);

        try {
            $middleware->handle($request, fn () => response('ok'));
            $this->fail('Se esperaba HTTP 403 cuando VerificarPermisoRuta recibe criterios vacíos.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        // Usuario sin programas.ver recibe 403 al renderizar GestionProgramas
        $this->actingAs($this->estudiante);
        Livewire::test(GestionProgramas::class)->assertForbidden();
    }

    public function test_aud_03_no_superadmin_no_puede_escalar_permisos_ni_cambiar_su_propio_rol(): void
    {
        $rolLimitado = Rol::query()->create([
            'clave' => 'gestor_limitado_aud03',
            'nombre' => 'Gestor Limitado',
            'descripcion' => 'Solo gestiona usuarios y roles limitados.',
            'es_sistema' => false,
        ]);

        $permisosBase = Permiso::query()
            ->whereIn('clave', ['usuarios.ver', 'usuarios.gestionar', 'roles.gestionar'])
            ->pluck('id')
            ->all();
        $permisoExtra = Permiso::query()->where('clave', 'configuracion.gestionar')->firstOrFail();
        $rolLimitado->permisos()->sync($permisosBase);

        $actor = Usuario::factory()->create(['email_verificado_en' => now()]);
        $actor->roles()->attach($rolLimitado->id);

        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();

        $this->actingAs($actor);

        // No puede editar los permisos de su propio rol
        Livewire::test(GestionUsuarios::class)
            ->call('seleccionarRol', $rolLimitado->id)
            ->set('permisosRolSeleccionado', array_merge($permisosBase, [$permisoExtra->id]))
            ->call('guardarPermisosRol')
            ->assertForbidden();

        $this->assertFalse($rolLimitado->fresh()->permisos()->whereKey($permisoExtra->id)->exists());

        // Tampoco puede otorgar a otro rol permisos que él mismo no posee
        $otroRol = Rol::query()->create([
            'clave' => 'otro_rol_aud03',
            'nombre' => 'Otro Rol',
            'descripcion' => 'Rol objetivo.',
            'es_sistema' => false,
        ]);

        Livewire::test(GestionUsuarios::class)
            ->call('seleccionarRol', $otroRol->id)
            ->set('permisosRolSeleccionado', [$permisoExtra->id])
            ->call('guardarPermisosRol')
            ->assertForbidden();

        $this->assertFalse($otroRol->fresh()->permisos()->whereKey($permisoExtra->id)->exists());

        // No puede cambiar su propio rol_id ni asignarse SuperAdmin
        Livewire::test(GestionUsuarios::class)
            ->call('abrirModalEditar', $actor->id)
            ->set('rol_id', $rolSuper->id)
            ->call('guardarUsuario')
            ->assertForbidden();

        $this->assertSame($rolLimitado->id, $actor->fresh()->roles()->first()?->id);

        // No puede editar una cuenta con permisos que él mismo no posee (ej. estudiante con cursos.estudiar)
        Livewire::test(GestionUsuarios::class)
            ->call('abrirModalEditar', $this->estudiante->id)
            ->assertForbidden();

        // Tampoco puede asignar un rol con permisos superiores a una cuenta sin privilegios
        $subordinado = Usuario::factory()->create(['email_verificado_en' => now()]);
        Livewire::test(GestionUsuarios::class)
            ->call('abrirModalEditar', $subordinado->id)
            ->set('rol_id', $rolSuper->id)
            ->call('guardarUsuario')
            ->assertForbidden();

        $this->assertFalse($subordinado->fresh()->esSuperAdmin());
    }

    public function test_aud_04_sanitizador_elimina_atributos_xml_urls_sin_host_y_clases_overlay(): void
    {
        $sanitizador = app(ServicioSanitizadorHtml::class);
        $entrada = '<div class="fixed inset-0 z-50 -inset-2 bg-white" xml:base="https://evil.test/" xml:onerror="alert(1)" xml:href="javascript:alert(1)">'
            .'<a href="http:sinhost" class="sticky -z-10 absolute text-indigo-600">Link</a>'
            .'<p class="p-4 text-sm">Seguro</p>'
            .'</div>';

        $salida = $sanitizador->sanitizarHtml($entrada);

        $this->assertStringNotContainsString('xml:base', $salida);
        $this->assertStringNotContainsString('xml:onerror', $salida);
        $this->assertStringNotContainsString('xml:href', $salida);
        $this->assertStringNotContainsString('http:sinhost', $salida);
        $this->assertDoesNotMatchRegularExpression('/\b(fixed|sticky|absolute|z-50|-z-10|inset-0|-inset-2)\b/', $salida);
        $this->assertStringContainsString('text-indigo-600', $salida);
        $this->assertStringContainsString('Seguro', $salida);
    }

    public function test_aud_08_estudiante_sin_acceso_a_curso_pago_no_accede_a_comentarios_quiz_ni_reinscripcion(): void
    {
        $cursoPago = Curso::query()->create([
            'titulo' => 'Curso Pago Aud08',
            'slug' => 'curso-pago-aud08',
            'nivel_id' => NivelCursoEnum::AVANZADO->value,
            'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'comentarios_habilitados' => true,
        ]);

        $modulo = ModuloCurso::query()->create([
            'curso_id' => $cursoPago->id,
            'titulo' => 'Módulo 1',
            'orden' => 1,
        ]);

        $leccion = Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Lección Secreta',
            'slug' => 'leccion-secreta-aud08',
            'contenido_markdown' => 'Contenido de pago.',
            'publicada' => true,
            'orden' => 1,
        ]);

        $this->actingAs($this->estudiante);

        Livewire::test(CajaComentarios::class, [
            'tipoModelo' => Leccion::class,
            'modeloId' => $leccion->id,
        ])->assertForbidden();

        Livewire::test(EvaluadorQuizzesTemario::class, [
            'tipoModelo' => Leccion::class,
            'modeloId' => $leccion->id,
        ])->assertForbidden();

        // Monta estando inscrito y luego le revocan la inscripción: no debe poder completar ni re-inscribirse
        $inscripcion = InscripcionCurso::query()->create([
            'usuario_id' => $this->estudiante->id,
            'curso_id' => $cursoPago->id,
            'progreso_porcentaje' => 0,
        ]);

        $componente = Livewire::test(AulaVirtual::class, ['curso' => $cursoPago->slug]);
        $inscripcion->delete();

        $componente->call('alternarCompletada')->assertForbidden();
        $this->assertFalse(
            InscripcionCurso::query()
                ->where('usuario_id', $this->estudiante->id)
                ->where('curso_id', $cursoPago->id)
                ->exists()
        );
    }

    public function test_aud_11_evaluacion_opcional_no_satisface_evaluacion_obligatoria(): void
    {
        $curso = Curso::query()->create([
            'titulo' => 'Curso Evaluaciones Aud11',
            'slug' => 'curso-evaluaciones-aud11',
            'nivel_id' => NivelCursoEnum::INTERMEDIO->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        $modulo = ModuloCurso::query()->create([
            'curso_id' => $curso->id,
            'titulo' => 'Módulo Evaluado',
            'orden' => 1,
        ]);
        $opcional = EvaluacionModulo::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Quiz Opcional',
            'puntaje_minimo' => 50,
            'obligatoria' => false,
            'activa' => true,
            'orden' => 1,
        ]);
        $obligatoria = EvaluacionModulo::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Examen Obligatorio',
            'puntaje_minimo' => 50,
            'obligatoria' => true,
            'activa' => true,
            'orden' => 2,
        ]);

        $pregOpcional = PreguntaEvaluacion::query()->create([
            'evaluacion_modulo_id' => $opcional->id,
            'enunciado' => 'Opcional?',
            'opciones_json' => ['Si', 'No'],
            'indice_correcto' => 0,
            'orden' => 1,
        ]);
        PreguntaEvaluacion::query()->create([
            'evaluacion_modulo_id' => $obligatoria->id,
            'enunciado' => 'Obligatoria?',
            'opciones_json' => ['Si', 'No'],
            'indice_correcto' => 0,
            'orden' => 1,
        ]);

        $servicio = app(ServicioAcademia::class);
        $servicio->registrarIntentoEvaluacion($this->estudiante, $curso, $opcional, [$pregOpcional->id => 0]);

        $pendientes = $servicio->evaluacionesObligatoriasPendientes($this->estudiante, $curso);
        $this->assertGreaterThan(0, $pendientes);
    }

    public function test_aud_13_correo_restaura_driver_env_y_bloquea_ssrf_en_produccion(): void
    {
        $refSnapshot = new \ReflectionProperty(ServicioCorreoPlataforma::class, 'configOriginalEnv');
        $snapshotPrevio = $refSnapshot->getValue();
        $refSnapshot->setValue(null, null);

        Config::set('mail.default', 'log');
        $config = ConfiguracionSitio::obtener();

        $envOriginal = $this->app['env'];
        $this->app['env'] = 'production';
        try {
            $this->assertFalse(ServicioCorreoPlataforma::esHostSmtpPermitido('127.0.0.1'));
            $this->assertFalse(ServicioCorreoPlataforma::esHostSmtpPermitido('localhost'));
            $this->assertFalse(ServicioCorreoPlataforma::esHostSmtpPermitido('169.254.169.254'));
            $this->assertFalse(ServicioCorreoPlataforma::esHostSmtpPermitido('smtp.no-existe.invalid'));

            $config->update([
                'mail_driver' => 'smtp',
                'mail_host' => '93.184.216.34',
                'mail_puerto' => 587,
            ]);
            $this->assertSame('smtp', Config::get('mail.default'));

            $config->update(['mail_driver' => 'env', 'mail_host' => null]);
            $this->assertSame('log', Config::get('mail.default'));
        } finally {
            $this->app['env'] = $envOriginal;
            $refSnapshot->setValue(null, $snapshotPrevio);
        }
    }

    public function test_aud_18_parametros_array_no_producen_500_y_api_inexistente_devuelve_json_404(): void
    {
        $this->get('/buscar?q[]=x')->assertOk();
        $this->get('/cursos?categoria[]=a&nivel[]=1')->assertOk();
        $this->get('/programas?acceso[]=1')->assertOk();
        $this->get('/portafolio?categoria[]=x')->assertOk();

        $this->get('/api/no-existe')
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json');
    }

    public function test_aud_21_diploma_pdf_no_trunca_segunda_linea_ni_uuid_verificacion(): void
    {
        $tituloLargo = 'Arquitectura Empresarial Avanzada con Laravel Livewire y Sistemas Distribuidos Modernos';
        $curso = Curso::query()->create([
            'titulo' => $tituloLargo,
            'slug' => 'curso-titulo-largo-aud21',
            'nivel_id' => NivelCursoEnum::AVANZADO->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        $uuid = '11111111-2222-3333-4444-555555555555';
        $certificado = Certificado::query()->create([
            'codigo_verificacion' => $uuid,
            'usuario_id' => $this->estudiante->id,
            'curso_id' => $curso->id,
            'emitido_en' => now(),
        ]);

        $pdf = app(ServicioDiplomaPdf::class)->generarPdf($certificado, ConfiguracionSitio::obtener());

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        // La segunda línea debe contener varias palabras consecutivas, no quedar truncada tras la primera
        $this->assertStringContainsString('Sistemas Distribuidos', $pdf);
        // La URL de verificación no debe truncar el UUID completo
        $this->assertStringContainsString('/certificados/'.$uuid.')', $pdf);
    }
}
