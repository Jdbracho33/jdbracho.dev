<?php

namespace Tests\Feature;

use App\Livewire\Admin\GestionConfiguracionSitio;
use App\Livewire\Admin\GestionUsuarios;
use App\Models\ConfiguracionSitio;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GestionUsuariosYConfiguracionTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $this->superAdmin = Usuario::factory()->create([
            'nombre' => 'Administrador Maestro',
            'email' => 'maestro@plataforma.local',
        ]);
        $this->superAdmin->roles()->attach($rolSuper->id);
    }

    public function test_super_admin_puede_crear_buscar_y_suspender_usuarios(): void
    {
        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();

        Livewire::actingAs($this->superAdmin)
            ->test(GestionUsuarios::class)
            ->call('abrirModalCrear')
            ->set('nombre', 'Luis Instructor')
            ->set('email', 'luis.instructor@plataforma.local')
            ->set('titulo_profesional', 'Arquitecto Laravel')
            ->set('rol_id', $rolEditor->id)
            ->set('password', 'Instructor2026!')
            ->call('guardarUsuario')
            ->assertHasNoErrors();

        $creado = Usuario::where('email', 'luis.instructor@plataforma.local')->with('roles')->firstOrFail();
        $this->assertTrue($creado->activo);
        $this->assertTrue($creado->tieneRol(Rol::EDITOR_INSTRUCTOR));

        Livewire::actingAs($this->superAdmin)
            ->test(GestionUsuarios::class)
            ->set('busqueda', 'Luis Instructor')
            ->assertSee('luis.instructor@plataforma.local')
            ->call('ordenarPor', 'nombre')
            ->call('alternarEstadoUsuario', $creado->id);

        $this->assertFalse($creado->fresh()->activo);
    }

    public function test_no_se_puede_quitar_el_rol_al_unico_super_administrador_activo(): void
    {
        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();

        Livewire::actingAs($this->superAdmin)
            ->test(GestionUsuarios::class)
            ->call('abrirModalEditar', $this->superAdmin->id)
            ->set('rol_id', $rolEstudiante->id)
            ->call('guardarUsuario')
            ->assertHasErrors(['rol_id']);

        $this->assertTrue($this->superAdmin->fresh()->esSuperAdmin());
    }

    public function test_super_admin_puede_actualizar_matriz_de_permisos_de_un_rol(): void
    {
        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        $permisoBlogVer = Permiso::where('clave', 'blog.ver')->firstOrFail();
        $permisoCursos = Permiso::where('clave', 'cursos.estudiar')->firstOrFail();

        Livewire::actingAs($this->superAdmin)
            ->test(GestionUsuarios::class)
            ->call('cambiarPestana', 'roles')
            ->call('seleccionarRol', $rolEstudiante->id)
            ->set('permisosRolSeleccionado', [$permisoCursos->id, $permisoBlogVer->id])
            ->call('guardarPermisosRol');

        $rolActualizado = $rolEstudiante->fresh('permisos');
        $this->assertTrue($rolActualizado->permisos->contains('clave', 'blog.ver'));
    }

    public function test_super_admin_puede_guardar_configuracion_de_sitio_y_marca(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(GestionConfiguracionSitio::class)
            ->set('nombre_marca', 'CodersHub Pro')
            ->set('eslogan', 'Aprende, descarga y construye software profesional')
            ->set('color_primario', '#2563eb')
            ->set('tasa_referencia_bs', '52.5000')
            ->set('telefono_whatsapp', '+584129998877')
            ->call('guardar')
            ->assertHasNoErrors();

        $config = ConfiguracionSitio::obtener();
        $this->assertSame('CodersHub Pro', $config->nombre_marca);
        $this->assertSame(525.0, $config->convertirUsdABs(10.0));
        $this->assertStringContainsString('wa.me/584129998877', (string) $config->urlWhatsapp());
    }
}
