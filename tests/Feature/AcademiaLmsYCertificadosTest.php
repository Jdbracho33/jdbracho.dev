<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Livewire\Academia\AulaVirtual;
use App\Livewire\Admin\GestionCursos;
use App\Models\Certificado;
use App\Models\Curso;
use App\Models\InscripcionCurso;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AcademiaLmsYCertificadosTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $instructor;

    private Usuario $estudiante;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $this->instructor = Usuario::factory()->create();
        $this->instructor->roles()->attach($rolEditor->id);

        $rolEst = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        $this->estudiante = Usuario::factory()->create(['nombre' => 'Elena Estudiante']);
        $this->estudiante->roles()->attach($rolEst->id);
    }

    public function test_instructor_crea_curso_modulos_lecciones_y_estudiante_obtiene_certificado_uuid(): void
    {
        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('abrirModalCrearCurso')
            ->set('titulo', 'Curso Livewire 3 Avanzado')
            ->set('slug', 'curso-livewire-3-avanzado')
            ->set('subtitulo', 'Componentes reactivos de producción')
            ->set('nivel_id', NivelCursoEnum::INTERMEDIO->value)
            ->set('tipo_acceso_id', TipoAccesoEnum::GRATUITO->value)
            ->set('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->call('guardarCurso')
            ->assertHasNoErrors();

        $curso = Curso::where('slug', 'curso-livewire-3-avanzado')->firstOrFail();

        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $curso->id)
            ->set('nuevoModuloTitulo', 'Módulo 1: Fundamentos')
            ->call('agregarModulo')
            ->assertHasNoErrors();

        $modulo = ModuloCurso::where('curso_id', $curso->id)->firstOrFail();

        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $curso->id)
            ->call('abrirModalLeccion', $modulo->id)
            ->set('leccion_titulo', 'Lección 1: Ciclo de vida')
            ->set('leccion_duracion_minutos', 15)
            ->call('guardarLeccion')
            ->call('abrirModalLeccion', $modulo->id)
            ->set('leccion_titulo', 'Lección 2: Propiedades Locked')
            ->set('leccion_duracion_minutos', 20)
            ->call('guardarLeccion')
            ->assertHasNoErrors();

        $lecciones = Leccion::where('modulo_curso_id', $modulo->id)->orderBy('orden')->get();
        $this->assertCount(2, $lecciones);

        // Inscripción del estudiante
        $this->actingAs($this->estudiante)
            ->post(route('cursos.inscribir', ['slug' => $curso->slug]))
            ->assertRedirect(route('aula.ver', ['curso' => $curso->slug]));

        // Progreso en Aula Virtual hasta 100 % y emisión de certificado UUID
        Livewire::actingAs($this->estudiante)
            ->test(AulaVirtual::class, ['curso' => $curso->slug])
            ->call('alternarCompletada')
            ->assertSet('progresoPorcentaje', 50)
            ->call('seleccionarLeccion', $lecciones[1]->id)
            ->call('alternarCompletada')
            ->assertSet('progresoPorcentaje', 100);

        $inscripcion = InscripcionCurso::where('usuario_id', $this->estudiante->id)
            ->where('curso_id', $curso->id)
            ->firstOrFail();
        $this->assertSame(100, $inscripcion->progreso_porcentaje);
        $this->assertNotNull($inscripcion->completado_en);

        $certificado = Certificado::where('usuario_id', $this->estudiante->id)
            ->where('curso_id', $curso->id)
            ->firstOrFail();

        // Verificador público de certificado UUID
        $this->get(route('certificados.verificar', ['codigo' => $certificado->codigo_verificacion]))
            ->assertOk()
            ->assertSee('Elena Estudiante')
            ->assertSee('Curso Livewire 3 Avanzado')
            ->assertSee($certificado->codigo_verificacion);
    }

    public function test_catalogo_de_cursos_y_rutas_responden_http_200(): void
    {
        $this->get(route('cursos.index'))->assertOk();
        $this->get(route('rutas.index'))->assertOk();
    }
}
