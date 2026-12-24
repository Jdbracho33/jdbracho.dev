<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Livewire\Admin\GestionUsuarios;
use App\Livewire\Publico\EvaluadorQuizzesTemario;
use App\Models\Articulo;
use App\Models\Certificado;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioAcademia;
use App\Services\ServicioBloquesMultimedia;
use App\Services\ServicioCorreoPlataforma;
use App\Services\ServicioDiplomaPdf;
use App\Services\ServicioSanitizadorHtml;
use App\Services\ServicioTemarioCurso;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AuditoriaIntegral2026Fase3Test extends TestCase
{
    use RefreshDatabase;

    private function crearUsuarioConRol(string $claveRol, string $email): Usuario
    {
        $rol = Rol::query()->firstOrCreate(
            ['clave' => $claveRol],
            ['nombre' => ucfirst(str_replace('_', ' ', $claveRol)), 'es_sistema' => true]
        );

        $usuario = Usuario::query()->create([
            'nombre' => 'Usuario '.Str::random(5),
            'email' => $email,
            'password' => 'password123',
            'activo' => true,
            'email_verificado_en' => now(),
        ]);

        $usuario->roles()->sync([$rol->id]);

        return $usuario;
    }

    public function test_aud_01_usuario_inactivo_y_curso_borrador_bloqueados_en_servicio_academia(): void
    {
        $servicio = app(ServicioAcademia::class);
        $inactivo = $this->crearUsuarioConRol(Rol::CLAVE_CLIENTE_ESTUDIANTE, 'inactivo-aud01@ejemplo.test');
        $inactivo->update(['activo' => false]);

        $activo = $this->crearUsuarioConRol(Rol::CLAVE_CLIENTE_ESTUDIANTE, 'activo-aud01@ejemplo.test');

        $cursoGratuitoPublicado = Curso::query()->create([
            'titulo' => 'Curso Público Gratuito',
            'slug' => 'curso-pub-gratuito-aud01',
            'subtitulo' => 'Subtítulo de prueba',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        $cursoBorrador = Curso::query()->create([
            'titulo' => 'Curso en Borrador',
            'slug' => 'curso-borrador-aud01',
            'subtitulo' => 'Subtítulo de prueba',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'estado_id' => EstadoPublicacionEnum::BORRADOR->value,
        ]);

        $this->assertFalse($servicio->puedeAccederCurso($inactivo, $cursoGratuitoPublicado));
        $this->assertFalse($servicio->puedeAccederCurso($activo, $cursoBorrador));

        $this->expectException(DomainException::class);
        $servicio->inscribir($inactivo, $cursoGratuitoPublicado);
    }

    public function test_aud_02_admin_no_puede_editar_usuario_con_permiso_directo_superior(): void
    {
        $permVer = Permiso::query()->firstOrCreate(['clave' => 'usuarios.ver'], ['nombre' => 'Ver usuarios', 'modulo' => 'usuarios']);
        $permGestionar = Permiso::query()->firstOrCreate(['clave' => 'usuarios.gestionar'], ['nombre' => 'Gestionar usuarios', 'modulo' => 'usuarios']);
        $permConfig = Permiso::query()->firstOrCreate(['clave' => 'configuracion.gestionar'], ['nombre' => 'Configurar sitio', 'modulo' => 'config']);

        $adminMenor = $this->crearUsuarioConRol('gestor_usuarios_aud02', 'admin-menor@ejemplo.test');
        $adminMenor->roles()->first()?->permisos()->sync([$permVer->id, $permGestionar->id]);

        $objetivo = $this->crearUsuarioConRol(Rol::CLAVE_CLIENTE_ESTUDIANTE, 'objetivo-elevado@ejemplo.test');
        $objetivo->otorgarPermisoDirecto($permConfig);

        Livewire::actingAs($adminMenor)
            ->test(GestionUsuarios::class)
            ->call('abrirModalEditar', $objetivo->id)
            ->assertForbidden();
    }

    public function test_aud_03_invalidar_sesiones_elimina_registros_de_otros_dispositivos(): void
    {
        config(['session.driver' => 'database']);
        if (! Schema::hasTable('sessions')) {
            $this->markTestSkipped('La tabla sessions no existe en el entorno actual.');
        }

        $usuario = $this->crearUsuarioConRol(Rol::CLAVE_CLIENTE_ESTUDIANTE, 'sesiones-aud03@ejemplo.test');

        DB::table('sessions')->insert([
            ['id' => 'ses_actual', 'user_id' => $usuario->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => 'a', 'last_activity' => time()],
            ['id' => 'ses_remota', 'user_id' => $usuario->id, 'ip_address' => '127.0.0.2', 'user_agent' => 'test', 'payload' => 'b', 'last_activity' => time()],
        ]);

        $usuario->invalidarSesiones('ses_actual');
        $this->assertDatabaseHas('sessions', ['id' => 'ses_actual']);
        $this->assertDatabaseMissing('sessions', ['id' => 'ses_remota']);

        $usuario->invalidarSesiones();
        $this->assertDatabaseMissing('sessions', ['id' => 'ses_actual']);
    }

    public function test_aud_05_correo_bloquea_ipv6_privado_y_loopback_en_produccion(): void
    {
        $envOriginal = $this->app['env'];
        $this->app['env'] = 'production';
        try {
            $this->assertFalse(ServicioCorreoPlataforma::esHostSmtpPermitido('::1'));
            $this->assertFalse(ServicioCorreoPlataforma::esHostSmtpPermitido('[::1]'));
            $this->assertFalse(ServicioCorreoPlataforma::esHostSmtpPermitido('fe80::1'));
            $this->assertFalse(ServicioCorreoPlataforma::esHostSmtpPermitido('fc00::1'));
        } finally {
            $this->app['env'] = $envOriginal;
        }
    }

    public function test_aud_09_no_permite_eliminar_curso_con_certificados_emitidos(): void
    {
        $estudiante = $this->crearUsuarioConRol(Rol::CLAVE_CLIENTE_ESTUDIANTE, 'cert-aud09@ejemplo.test');
        $curso = Curso::query()->create([
            'titulo' => 'Curso Certificado',
            'slug' => 'curso-certificado-aud09',
            'subtitulo' => 'Subtítulo de prueba',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        Certificado::query()->create([
            'usuario_id' => $estudiante->id,
            'curso_id' => $curso->id,
            'codigo_verificacion' => (string) Str::uuid(),
            'emitido_en' => now(),
        ]);

        $this->expectException(DomainException::class);
        app(ServicioTemarioCurso::class)->eliminarCurso($curso->id);
    }

    public function test_aud_12_sanitizador_bloquea_propiedades_arbitrarias_anti_overlay(): void
    {
        $sanitizador = app(ServicioSanitizadorHtml::class);
        $html = '<div class="[position:fixed] [inset:0] [z-index:9999] p-4 bg-white">Contenido</div>';
        $limpio = $sanitizador->sanitizarHtml($html);

        $this->assertStringNotContainsString('[position:fixed]', $limpio);
        $this->assertStringNotContainsString('[inset:0]', $limpio);
        $this->assertStringNotContainsString('[z-index:9999]', $limpio);
        $this->assertStringContainsString('p-4', $limpio);
    }

    public function test_aud_14_resumen_quizzes_no_pierde_puntos_por_redondeo_prematuro(): void
    {
        $servicio = app(ServicioBloquesMultimedia::class);
        $etapas = [];
        $mejores = [];

        for ($i = 1; $i <= 60; $i++) {
            $id = "q{$i}";
            $etapas[] = ['id' => $id, 'tipo' => 'quiz', 'quiz_puntos' => 0];
            $mejores[$id] = 50;
        }

        $resumen = $servicio->calcularResumenQuizzes($etapas, $mejores);
        $this->assertSame(50.0, $resumen['puntos_acumulados']);
        $this->assertTrue($resumen['aprobado']);
    }

    public function test_aud_17_diploma_pdf_soporta_nombres_y_titulos_largos_con_tildes(): void
    {
        $estudiante = $this->crearUsuarioConRol(Rol::CLAVE_CLIENTE_ESTUDIANTE, 'pdf-aud17@ejemplo.test');
        $estudiante->update(['nombre' => 'Alejandro Maximiliano Fernández de la Concepción y Morales']);

        $curso = Curso::query()->create([
            'titulo' => 'ArquitecturaDeSoftwareDistribuidaSinEspaciosYConNombreExtensoParaValidacion',
            'slug' => 'curso-pdf-aud17',
            'subtitulo' => 'Prueba PDF',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'nivel_id' => NivelCursoEnum::INTERMEDIO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        $certificado = Certificado::query()->create([
            'usuario_id' => $estudiante->id,
            'curso_id' => $curso->id,
            'codigo_verificacion' => (string) Str::uuid(),
            'emitido_en' => now(),
        ]);

        $pdf = app(ServicioDiplomaPdf::class)->generarPdf($certificado, ConfiguracionSitio::obtener());

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
    }

    public function test_aud_26_quiz_incompleto_no_consume_intentos_rate_limiter(): void
    {
        $articulo = Articulo::query()->create([
            'titulo' => 'Artículo Quiz AUD-26',
            'slug' => 'articulo-quiz-aud26',
            'extracto' => 'Extracto de prueba',
            'contenido_markdown' => 'Contenido de prueba',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'etapas_json' => [
                [
                    'id' => 'etapa_quiz_1',
                    'tipo' => 'quiz',
                    'titulo' => 'Quiz de prueba',
                    'quiz_puntos' => 100,
                    'quiz_preguntas' => [
                        ['id' => 'p1', 'enunciado' => 'P1?', 'opciones' => ['A', 'B'], 'indice_correcto' => 0],
                        ['id' => 'p2', 'enunciado' => 'P2?', 'opciones' => ['C', 'D'], 'indice_correcto' => 1],
                    ],
                ],
            ],
        ]);

        $usuario = $this->crearUsuarioConRol(Rol::CLAVE_CLIENTE_ESTUDIANTE, 'quiz-aud26@ejemplo.test');
        $claveThrottle = "quiz-temario:u:{$usuario->id}:Articulo:{$articulo->id}:etapa_quiz_1";
        RateLimiter::clear($claveThrottle);

        Livewire::actingAs($usuario)
            ->test(EvaluadorQuizzesTemario::class, ['tipoModelo' => Articulo::class, 'modeloId' => $articulo->id])
            ->set('respuestas.etapa_quiz_1.p1', 0)
            ->call('calificarQuiz', 'etapa_quiz_1');

        $this->assertSame(0, RateLimiter::attempts($claveThrottle));
    }
}
