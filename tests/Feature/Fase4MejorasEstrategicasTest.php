<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\EstadoSolicitudLicenciaEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Http\Controllers\SeoController;
use App\Livewire\Academia\AulaVirtual;
use App\Livewire\Admin\BitacoraAuditoria;
use App\Livewire\Admin\EditorPagina;
use App\Livewire\Admin\ExploradorCms;
use App\Livewire\Admin\GestionBlog;
use App\Livewire\Admin\GestionConfiguracionSitio;
use App\Livewire\Admin\GestionCursos;
use App\Livewire\Admin\GestionPortafolio;
use App\Livewire\Admin\GestionProgramas;
use App\Livewire\Auth\OlvideContrasena;
use App\Livewire\Auth\Registro;
use App\Livewire\Auth\RestablecerContrasena;
use App\Livewire\Cuenta\PerfilUsuario;
use App\Mail\CorreoPruebaPlataformaMail;
use App\Mail\NotificacionLicenciaAprobadaMail;
use App\Mail\RestablecerContrasenaMail;
use App\Mail\VerificarCorreoMail;
use App\Models\ArchivoMedia;
use App\Models\CategoriaContenido;
use App\Models\Certificado;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\EvaluacionModulo;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Pagina;
use App\Models\Programa;
use App\Models\Rol;
use App\Models\RutaAprendizaje;
use App\Models\SolicitudLicencia;
use App\Models\Usuario;
use App\Models\VersionPrograma;
use App\Services\ServicioCachePlataforma;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class Fase4MejorasEstrategicasTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    private Usuario $estudiante;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolAdmin = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $this->admin = Usuario::factory()->create(['email_verificado_en' => now()]);
        $this->admin->roles()->attach($rolAdmin->id);

        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        $this->estudiante = Usuario::factory()->create(['email_verificado_en' => now()]);
        $this->estudiante->roles()->attach($rolEstudiante->id);
    }

    public function test_aud06_monetizacion_real_de_cursos_y_activacion_automatica_de_licencias(): void
    {
        Mail::fake();

        $cursoPago = Curso::query()->create([
            'titulo' => 'Arquitectura SaaS Empresarial',
            'slug' => 'arquitectura-saas-empresarial',
            'nivel_id' => NivelCursoEnum::AVANZADO->value,
            'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 99,
            'usuario_id' => $this->admin->id,
            'publicado_en' => now(),
        ]);

        // Cliente gratuito NO puede inscribirse ni entrar al aula en un curso PAGO
        $this->actingAs($this->estudiante)
            ->post(route('cursos.inscribir', ['slug' => $cursoPago->slug]))
            ->assertForbidden();

        $this->actingAs($this->estudiante)
            ->get(route('aula.ver', ['curso' => $cursoPago->slug]))
            ->assertForbidden();

        $this->actingAs($this->estudiante)
            ->get(route('cursos.mostrar', ['slug' => $cursoPago->slug]))
            ->assertOk()
            ->assertSee('Curso Premium — Requiere licencia activa');

        // Al conceder permiso cursos.acceder_premium sí puede inscribirse y acceder
        $this->estudiante->otorgarPermisoDirecto('cursos.acceder_premium');
        $this->actingAs($this->estudiante->fresh())
            ->post(route('cursos.inscribir', ['slug' => $cursoPago->slug]))
            ->assertRedirect(route('aula.ver', ['curso' => $cursoPago->slug]));

        // Aprobación de SolicitudLicencia otorga programas.descargar_premium y encola correo
        $programa = Programa::query()->create([
            'nombre' => 'Suite Fiscal Pro',
            'slug' => 'suite-fiscal-pro',
            'resumen' => 'Software tributario avanzado.',
            'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 180,
        ]);

        $solicitud = SolicitudLicencia::query()->create([
            'programa_id' => $programa->id,
            'nombre' => $this->estudiante->nombre,
            'correo' => $this->estudiante->email,
            'whatsapp' => '+58 412 0000000',
            'plan_solicitado' => 'Anual',
            'estado_solicitud_id' => EstadoSolicitudLicenciaEnum::PENDIENTE->value,
        ]);

        $this->assertFalse($this->estudiante->fresh()->tienePermiso('programas.descargar_premium'));

        Livewire::actingAs($this->admin)
            ->test(GestionProgramas::class)
            ->call('abrirGestionSolicitud', $solicitud->id)
            ->set('solicitud_estado_id', EstadoSolicitudLicenciaEnum::APROBADA->value)
            ->set('solicitud_notas', 'Pago confirmado #1234')
            ->call('guardarSolicitud')
            ->assertHasNoErrors();

        $this->assertTrue($this->estudiante->fresh()->tienePermiso('programas.descargar_premium'));
        $this->assertSame($this->estudiante->id, $solicitud->fresh()->usuario_id);

        Mail::assertQueued(NotificacionLicenciaAprobadaMail::class, function (NotificacionLicenciaAprobadaMail $mail): bool {
            return $mail->hasTo($this->estudiante->email) && $mail->accesoActivado === true;
        });

        $this->assertDatabaseHas('registros_auditoria', [
            'accion' => 'licencia.solicitud_actualizada',
            'entidad_id' => $solicitud->id,
        ]);
    }

    public function test_bloque41_middleware_suspendido_cabeceras_seguridad_marca_dinamica_y_cache_eventos(): void
    {
        // Color primario dinámico + cabeceras HTTP de seguridad
        $config = ConfiguracionSitio::obtener();
        $config->update(['color_primario' => '#0f766e']);

        $respuesta = $this->get(route('inicio'));
        $respuesta->assertOk()
            ->assertSee('--color-marca: #0f766e', false)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy')
            ->assertHeader('Content-Security-Policy');

        // Invalidación automática de caché al guardar contenido
        Cache::put(SeoController::CLAVE_CACHE_SITEMAP, '<xml>cache</xml>', 300);
        Cache::put(ServicioCachePlataforma::CLAVE_DASHBOARD_KPIS, ['test' => 1], 300);

        Pagina::query()->create([
            'titulo' => 'Guía Caché',
            'slug' => 'guia-cache',
            'ruta_completa' => 'guia-cache',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);

        $this->assertFalse(Cache::has(SeoController::CLAVE_CACHE_SITEMAP));
        $this->assertFalse(Cache::has(ServicioCachePlataforma::CLAVE_DASHBOARD_KPIS));

        // VerificarUsuarioActivo cierra sesión y retorna 403 a usuario suspendido en ruta protegida
        $suspendido = Usuario::factory()->create(['activo' => false]);
        $this->actingAs($suspendido)
            ->get(route('cuenta.perfil'))
            ->assertForbidden();
        $this->assertGuest();
    }

    public function test_bloque42_bitacora_auditoria_y_descarga_reanudable_accept_ranges(): void
    {
        Storage::fake('local');

        Livewire::actingAs($this->admin)
            ->test(GestionConfiguracionSitio::class)
            ->set('nombre_marca', 'Marca Auditada Pro')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('registros_auditoria', [
            'accion' => 'configuracion.actualizada',
            'usuario_id' => $this->admin->id,
        ]);

        // Acceso a /admin/auditoria restringido por RBAC
        $this->actingAs($this->estudiante)->get(route('admin.auditoria'))->assertForbidden();
        $this->actingAs($this->admin)
            ->get(route('admin.auditoria'))
            ->assertOk()
            ->assertSee('configuracion.actualizada');

        Livewire::actingAs($this->admin)
            ->test(BitacoraAuditoria::class)
            ->set('busqueda', 'Marca Auditada Pro')
            ->assertSee('configuracion.actualizada');

        // Descarga con soporte HTTP Range (Accept-Ranges: bytes)
        $programa = Programa::query()->create([
            'nombre' => 'Instalador Rango',
            'slug' => 'instalador-rango',
            'resumen' => 'Paquete de prueba con soporte de descarga reanudable.',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        Storage::disk('local')->put('programas/rango.bin', str_repeat('ABCD', 64));
        VersionPrograma::query()->create([
            'programa_id' => $programa->id,
            'numero_version' => 'v1.0.0',
            'ruta_archivo_local' => 'programas/rango.bin',
            'nombre_archivo_descarga' => 'rango.bin',
            'tamano_bytes' => 256,
            'hash_sha256' => hash('sha256', str_repeat('ABCD', 64)),
            'es_actual' => true,
            'publicado_en' => now(),
        ]);

        $this->get(route('programas.descargar', ['slug' => $programa->slug]))
            ->assertOk()
            ->assertHeader('Accept-Ranges', 'bytes');
    }

    public function test_bloque43_aula_navegacion_autoavance_media_picker_y_crud_completo(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $curso = Curso::query()->create([
            'titulo' => 'Curso UX Completo',
            'slug' => 'curso-ux-completo',
            'nivel_id' => NivelCursoEnum::INTERMEDIO->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'usuario_id' => $this->admin->id,
            'publicado_en' => now(),
        ]);
        $modulo = ModuloCurso::query()->create([
            'curso_id' => $curso->id,
            'titulo' => 'Módulo Inicial',
            'orden' => 1,
        ]);
        $lec1 = Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Lección Uno',
            'slug' => 'leccion-uno',
            'duracion_minutos' => 10,
            'orden' => 1,
            'publicada' => true,
        ]);
        $lec2 = Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Lección Dos',
            'slug' => 'leccion-dos',
            'duracion_minutos' => 15,
            'orden' => 2,
            'publicada' => true,
        ]);

        // Navegación anterior/siguiente + auto-avanzar al completar
        Livewire::actingAs($this->estudiante)
            ->test(AulaVirtual::class, ['curso' => $curso->slug])
            ->assertSet('leccionActivaId', $lec1->id)
            ->call('irLeccionSiguiente')
            ->assertSet('leccionActivaId', $lec2->id)
            ->call('irLeccionAnterior')
            ->assertSet('leccionActivaId', $lec1->id)
            ->set('autoAvanzar', true)
            ->call('alternarCompletada')
            ->assertSet('leccionActivaId', $lec2->id);

        // Selector visual de Biblioteca Media en EditorPagina y GestionPortafolio
        Storage::disk('public')->put('media/general/portada.png', 'png-demo');
        $media = ArchivoMedia::query()->create([
            'nombre_original' => 'portada.png',
            'nombre_archivo' => 'portada.png',
            'ruta' => 'media/general/portada.png',
            'disco' => 'public',
            'tipo_mime' => 'image/png',
            'tamano_bytes' => 8,
            'alt_texto' => 'Portada demo',
            'usuario_id' => $this->admin->id,
        ]);

        $pagina = Pagina::query()->create([
            'titulo' => 'Página Media Picker',
            'slug' => 'pagina-media-picker',
            'ruta_completa' => 'pagina-media-picker',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);

        Livewire::actingAs($this->admin)
            ->test(EditorPagina::class, ['pagina' => $pagina])
            ->call('abrirPickerMedia', 'portada')
            ->call('seleccionarMedia', $media->id)
            ->assertSet('imagen_portada', $media->url())
            ->assertSet('mostrarPickerMedia', false);

        Livewire::actingAs($this->admin)
            ->test(GestionPortafolio::class)
            ->call('abrirModalCrearProyecto')
            ->call('abrirPickerMedia')
            ->call('seleccionarMedia', $media->id)
            ->assertSet('proyecto_imagen_portada', $media->url())
            ->call('ordenarPor', 'titulo', 'pag_proyectos')
            ->assertSet('ordenColumna', 'titulo');

        // CRUD completo en GestionCursos: editar módulo, despublicar lección, editar/eliminar ruta, eliminar categoría y módulo
        $categoria = CategoriaContenido::query()->create(['slug' => 'temp-cat', 'nombre' => 'Temp Cat', 'tipo' => 'cursos', 'activa' => true]);
        $ruta = RutaAprendizaje::query()->create([
            'nombre' => 'Ruta Temporal',
            'slug' => 'ruta-temporal',
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'usuario_id' => $this->admin->id,
        ]);

        Livewire::actingAs($this->admin)
            ->test(GestionCursos::class)
            ->call('ordenarPor', 'titulo')
            ->assertSet('ordenColumna', 'titulo')
            ->call('abrirEditarModulo', $modulo->id)
            ->set('modulo_titulo_edicion', 'Módulo Editado')
            ->call('guardarEdicionModulo')
            ->assertHasNoErrors()
            ->call('abrirModalEditarLeccion', $lec2->id)
            ->set('leccion_publicada', false)
            ->call('guardarLeccion')
            ->assertHasNoErrors()
            ->call('abrirModalEditarRuta', $ruta->id)
            ->set('ruta_nombre', 'Ruta Actualizada')
            ->call('guardarRuta')
            ->assertHasNoErrors()
            ->call('eliminarRuta', $ruta->id)
            ->call('eliminarCategoria', $categoria->id)
            ->call('eliminarModulo', $modulo->id)
            ->call('eliminarCurso', $curso->id);

        $this->assertDatabaseMissing('cursos', ['id' => $curso->id]);
        $this->assertDatabaseMissing('modulos_curso', ['id' => $modulo->id]);
        $this->assertDatabaseMissing('rutas_aprendizaje', ['id' => $ruta->id]);
        $this->assertDatabaseMissing('categorias_contenido', ['id' => $categoria->id]);

        // CRUD completo en GestionProgramas: editar versión sin re-subir y eliminar programa
        $programa = Programa::query()->create([
            'nombre' => 'App Editable',
            'slug' => 'app-editable',
            'resumen' => 'Aplicación de escritorio para pruebas CRUD.',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        Storage::disk('local')->put('programas/editable.zip', 'binario');
        $version = VersionPrograma::query()->create([
            'programa_id' => $programa->id,
            'numero_version' => 'v1.0',
            'ruta_archivo_local' => 'programas/editable.zip',
            'nombre_archivo_descarga' => 'editable.zip',
            'tamano_bytes' => 7,
            'hash_sha256' => hash('sha256', 'binario'),
            'es_actual' => true,
            'publicado_en' => now(),
        ]);

        Livewire::actingAs($this->admin)
            ->test(GestionProgramas::class)
            ->call('ordenarPor', 'nombre')
            ->assertSet('ordenColumna', 'nombre')
            ->call('abrirModalEditarVersion', $version->id)
            ->set('titulo_lanzamiento', 'Release Editado')
            ->call('guardarVersion')
            ->assertHasNoErrors();

        $this->assertSame('Release Editado', $version->fresh()->titulo_lanzamiento);

        Livewire::actingAs($this->admin)
            ->test(GestionProgramas::class)
            ->call('eliminarPrograma', $programa->id);

        $this->assertDatabaseMissing('programas', ['id' => $programa->id]);
        Storage::disk('local')->assertMissing('programas/editable.zip');

        // Ordenamiento SQL en GestionBlog y ExploradorCms
        Livewire::actingAs($this->admin)
            ->test(GestionBlog::class)
            ->call('ordenarPor', 'vistas', 'pag_articulos')
            ->assertSet('ordenColumna', 'vistas');

        Livewire::actingAs($this->admin)
            ->test(ExploradorCms::class)
            ->call('ordenarPor', 'titulo')
            ->assertSet('ordenColumna', 'titulo');
    }

    public function test_bloque44_recuperacion_contrasena_verificacion_correo_quizzes_pdf_y_mantenimiento(): void
    {
        Mail::fake();
        Storage::fake('local');

        // 1. Registro envía verificación de correo y enlace firmado verifica email_verificado_en
        Livewire::test(Registro::class)
            ->set('nombre', 'Nuevo Alumno')
            ->set('email', 'nuevo.alumno@ejemplo.com')
            ->set('password', 'ClaveSegura2026!')
            ->set('password_confirmation', 'ClaveSegura2026!')
            ->call('registrar')
            ->assertHasNoErrors();

        $nuevoUsuario = Usuario::query()->where('email', 'nuevo.alumno@ejemplo.com')->firstOrFail();
        $this->assertFalse($nuevoUsuario->tieneEmailVerificado());

        Mail::assertQueued(VerificarCorreoMail::class, fn (VerificarCorreoMail $m) => $m->hasTo('nuevo.alumno@ejemplo.com'));

        $urlFirmada = URL::temporarySignedRoute('verificacion.verificar', now()->addHour(), [
            'id' => $nuevoUsuario->id,
            'hash' => sha1($nuevoUsuario->email),
        ]);

        $this->actingAs($nuevoUsuario)
            ->get($urlFirmada)
            ->assertRedirect(route('cuenta.perfil'));

        $this->assertTrue($nuevoUsuario->fresh()->tieneEmailVerificado());

        // Reenvío desde perfil para usuario sin verificar
        $sinVerificar = Usuario::factory()->create(['email_verificado_en' => null]);
        Livewire::actingAs($sinVerificar)
            ->test(PerfilUsuario::class)
            ->call('reenviarVerificacionCorreo')
            ->assertDispatched('alerta');

        // 2. Recuperación de contraseña con token nativo
        auth()->logout();
        $tokenCapturado = null;
        Livewire::test(OlvideContrasena::class)
            ->set('email', $this->estudiante->email)
            ->call('enviarEnlace')
            ->assertSet('enviado', true);

        Mail::assertQueued(RestablecerContrasenaMail::class, function (RestablecerContrasenaMail $m) use (&$tokenCapturado): bool {
            if ($m->hasTo($this->estudiante->email)) {
                $tokenCapturado = $m->token;

                return true;
            }

            return false;
        });

        $this->assertNotEmpty($tokenCapturado);

        Livewire::test(RestablecerContrasena::class, ['token' => $tokenCapturado])
            ->set('email', $this->estudiante->email)
            ->set('password', 'NuevaClave2026!')
            ->set('password_confirmation', 'NuevaClave2026!')
            ->call('restablecer')
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NuevaClave2026!', $this->estudiante->fresh()->password));

        // 3. Evaluaciones / Quizzes obligatorios bloquean certificado hasta aprobar, luego PDF vectorial
        $curso = Curso::query()->create([
            'titulo' => 'Curso con Evaluación Final',
            'slug' => 'curso-con-evaluacion-final',
            'nivel_id' => NivelCursoEnum::INTERMEDIO->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'usuario_id' => $this->admin->id,
            'publicado_en' => now(),
        ]);
        $modulo = ModuloCurso::query()->create([
            'curso_id' => $curso->id,
            'titulo' => 'Módulo Evaluado',
            'orden' => 1,
        ]);
        Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Clase Única',
            'slug' => 'clase-unica',
            'duracion_minutos' => 10,
            'orden' => 1,
            'publicada' => true,
        ]);

        Livewire::actingAs($this->admin)
            ->test(GestionCursos::class)
            ->call('abrirModalEvaluacion', $modulo->id)
            ->set('evaluacion_titulo', 'Quiz de Seguridad')
            ->set('evaluacion_puntaje_minimo', 80)
            ->set('evaluacion_obligatoria', true)
            ->set('evaluacion_preguntas', [
                [
                    'enunciado' => '¿Qué protege contra XSS en Blade?',
                    'opciones' => ['Escapar con {{ }}', 'Desactivar CSRF', 'Usar eval()', ''],
                    'indice_correcto' => 0,
                ],
            ])
            ->call('guardarEvaluacion')
            ->assertHasNoErrors();

        $evaluacion = EvaluacionModulo::query()->with('preguntas')->where('modulo_curso_id', $modulo->id)->firstOrFail();
        $pregunta = $evaluacion->preguntas->firstOrFail();

        // Estudiante completa la lección al 100%, pero el quiz obligatorio bloquea el certificado
        $aula = Livewire::actingAs($this->estudiante)
            ->test(AulaVirtual::class, ['curso' => $curso->slug])
            ->call('alternarCompletada')
            ->assertSet('progresoPorcentaje', 100)
            ->assertSet('codigoCertificado', null)
            ->assertSet('evaluacionesPendientes', 1);

        // Intento reprobado mantiene certificado bloqueado
        $aula->call('abrirEvaluacion', $evaluacion->id)
            ->set("respuestasEvaluacion.{$pregunta->id}", 1)
            ->call('enviarEvaluacion')
            ->assertSet('codigoCertificado', null);

        // Intento aprobado desbloquea y emite certificado UUID automáticamente
        $aula->set("respuestasEvaluacion.{$pregunta->id}", 0)
            ->call('enviarEvaluacion')
            ->assertSet('evaluacionesPendientes', 0);

        $certificado = Certificado::query()
            ->where('usuario_id', $this->estudiante->id)
            ->where('curso_id', $curso->id)
            ->firstOrFail();

        // 4. Descarga de diploma PDF vectorial nativo offline (%PDF-1.4)
        $pdfResp = $this->get(route('certificados.pdf', ['codigo' => $certificado->codigo_verificacion]));
        $pdfResp->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $contenidoPdf = $pdfResp->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $contenidoPdf);
        $this->assertStringContainsString('%%EOF', $contenidoPdf);
        $this->assertStringContainsString($certificado->codigo_verificacion, $contenidoPdf);

        // 5. Comando programado plataforma:mantenimiento verifica SHA-256 y registra auditoría
        $progM = Programa::query()->create([
            'nombre' => 'Paquete Integridad',
            'slug' => 'paquete-integridad',
            'resumen' => 'Verificación automática SHA-256.',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        Storage::disk('local')->put('programas/integro.zip', 'datos-intactos');
        $verM = VersionPrograma::query()->create([
            'programa_id' => $progM->id,
            'numero_version' => 'v1.0',
            'ruta_archivo_local' => 'programas/integro.zip',
            'nombre_archivo_descarga' => 'integro.zip',
            'tamano_bytes' => 14,
            'hash_sha256' => hash('sha256', 'datos-intactos'),
            'es_actual' => true,
            'publicado_en' => now(),
        ]);

        $this->artisan('plataforma:mantenimiento', ['--estricto' => true])
            ->assertExitCode(0);

        $this->assertDatabaseHas('registros_auditoria', [
            'accion' => 'mantenimiento.ejecutado',
        ]);

        // Si el archivo se corrompe en disco, --estricto retorna código de fallo (1)
        Storage::disk('local')->put('programas/integro.zip', 'datos-alterados');
        $this->artisan('plataforma:mantenimiento', ['--estricto' => true])
            ->assertExitCode(1);
    }

    public function test_super_admin_configura_correo_remitente_cifrado_y_bloquea_delegados(): void
    {
        Mail::fake();

        // 1. Super Admin configura correo de envío, Reply-To y SMTP cifrado
        Livewire::actingAs($this->admin)
            ->test(GestionConfiguracionSitio::class)
            ->assertSee('Correo de Envío de Mensajes a Usuarios')
            ->set('mail_remitente_correo', 'envios@miportafolio.com')
            ->set('mail_remitente_nombre', 'Mi Portafolio Oficial')
            ->set('mail_responder_a', 'respuestas@miportafolio.com')
            ->set('mail_driver', 'smtp')
            ->set('mail_host', 'smtp.miportafolio.com')
            ->set('mail_puerto', 587)
            ->set('mail_esquema', 'tls')
            ->set('mail_usuario', 'envios@miportafolio.com')
            ->set('mail_password_nueva', 'ClaveSmtpUltraSecreta123')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mail_password_nueva', '')
            ->assertSet('tienePasswordSmtp', true);

        $config = ConfiguracionSitio::query()->firstOrFail();
        $this->assertSame('envios@miportafolio.com', $config->mail_remitente_correo);
        $this->assertSame('Mi Portafolio Oficial', $config->mail_remitente_nombre);
        $this->assertSame('respuestas@miportafolio.com', $config->mail_responder_a);
        $this->assertNotSame('ClaveSmtpUltraSecreta123', $config->mail_password);
        $this->assertSame('ClaveSmtpUltraSecreta123', $config->obtenerPasswordSmtpDescifrada());
        $this->assertArrayNotHasKey('mail_password', $config->toArray());

        // 2. Guardar sin ingresar nueva contraseña conserva la contraseña SMTP cifrada
        Livewire::actingAs($this->admin)
            ->test(GestionConfiguracionSitio::class)
            ->set('mail_password_nueva', '')
            ->call('guardar')
            ->assertHasNoErrors();
        $this->assertSame('ClaveSmtpUltraSecreta123', $config->fresh()->obtenerPasswordSmtpDescifrada());

        // 3. Correo de prueba y correos automáticos heredan el remitente y Reply-To configurados
        Livewire::actingAs($this->admin)
            ->test(GestionConfiguracionSitio::class)
            ->set('correo_prueba_destino', 'cliente@ejemplo.com')
            ->call('enviarCorreoPrueba')
            ->assertHasNoErrors();

        Mail::assertSent(CorreoPruebaPlataformaMail::class, function (CorreoPruebaPlataformaMail $mail): bool {
            $sobre = $mail->envelope();

            return $mail->hasTo('cliente@ejemplo.com')
                && $sobre->from?->address === 'envios@miportafolio.com'
                && $sobre->from?->name === 'Mi Portafolio Oficial'
                && ($sobre->replyTo[0]->address ?? null) === 'respuestas@miportafolio.com';
        });

        $mailableVerificacion = new VerificarCorreoMail($this->estudiante, 'https://miportafolio.com/verificar');
        $this->assertSame('envios@miportafolio.com', $mailableVerificacion->envelope()->from?->address);

        // 4. Usuario delegado con configuracion.gestionar pero NO Super Admin no puede ver ni alterar correo de envío
        $delegado = Usuario::factory()->create(['activo' => true]);
        $delegado->otorgarPermisoDirecto('configuracion.ver');
        $delegado->otorgarPermisoDirecto('configuracion.gestionar');

        Livewire::actingAs($delegado)
            ->test(GestionConfiguracionSitio::class)
            ->assertDontSee('Correo de Envío de Mensajes a Usuarios')
            ->set('mail_remitente_correo', 'atacante@malicioso.com')
            ->set('mail_driver', 'log')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('envios@miportafolio.com', $config->fresh()->mail_remitente_correo);
        $this->assertSame('smtp', $config->fresh()->mail_driver);

        Livewire::actingAs($delegado)
            ->test(GestionConfiguracionSitio::class)
            ->call('enviarCorreoPrueba')
            ->assertForbidden();

        Livewire::actingAs($delegado)
            ->test(GestionConfiguracionSitio::class)
            ->call('limpiarPasswordSmtp')
            ->assertForbidden();

        // 5. Plantillas rápidas (Proton Mail / Yahoo), normalización Gmail 4x4 y eliminación de contraseña SMTP
        Livewire::actingAs($this->admin)
            ->test(GestionConfiguracionSitio::class)
            ->call('aplicarPlantillaSmtp', 'protonmail')
            ->assertSet('mail_host', 'smtp.protonmail.ch')
            ->assertSet('mail_puerto', 587)
            ->call('aplicarPlantillaSmtp', 'yahoo')
            ->assertSet('mail_host', 'smtp.mail.yahoo.com')
            ->assertSet('mail_puerto', 465)
            ->set('mail_driver', 'smtp')
            ->set('mail_host', 'smtp.gmail.com')
            ->set('mail_puerto', 587)
            ->set('mail_password_nueva', 'abcd efgh ijkl mnop')
            ->call('guardar')
            ->assertHasNoErrors();
        $this->assertSame('abcdefghijklmnop', $config->fresh()->obtenerPasswordSmtpDescifrada());

        Livewire::actingAs($this->admin)
            ->test(GestionConfiguracionSitio::class)
            ->call('limpiarPasswordSmtp')
            ->assertSet('tienePasswordSmtp', false);

        $this->assertFalse($config->fresh()->tienePasswordSmtp());
    }
}
