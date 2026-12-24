<?php

namespace Tests\Feature;

use App\Livewire\Admin\GestionUsuarios;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class RbacYRutasAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);
    }

    public function test_invitado_es_redirigido_a_login_en_rutas_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.usuarios'))->assertRedirect(route('login'));
        $this->get(route('admin.configuracion'))->assertRedirect(route('login'));
    }

    public function test_cliente_estudiante_recibe_403_en_panel_admin_pero_accede_a_su_perfil(): void
    {
        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        $estudiante = Usuario::factory()->create();
        $estudiante->roles()->attach($rolEstudiante->id);

        $this->actingAs($estudiante)->get(route('cuenta.perfil'))->assertOk();
        $this->actingAs($estudiante)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($estudiante)->get(route('admin.usuarios'))->assertForbidden();
        $this->actingAs($estudiante)->get(route('admin.configuracion'))->assertForbidden();
    }

    public function test_editor_instructor_accede_a_dashboard_pero_no_a_usuarios_ni_configuracion(): void
    {
        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $editor = Usuario::factory()->create();
        $editor->roles()->attach($rolEditor->id);

        $this->actingAs($editor)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($editor)->get(route('admin.usuarios'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.configuracion'))->assertForbidden();
    }

    public function test_super_administrador_accede_a_todas_las_rutas_admin(): void
    {
        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $super = Usuario::factory()->create();
        $super->roles()->attach($rolSuper->id);

        $this->actingAs($super)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($super)->get(route('admin.usuarios'))->assertOk();
        $this->actingAs($super)->get(route('admin.configuracion'))->assertOk();
    }

    public function test_excepciones_directas_de_permiso_sobrescriben_al_rol(): void
    {
        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $editor = Usuario::factory()->create();
        $editor->roles()->attach($rolEditor->id);

        $this->assertFalse($editor->tienePermiso('usuarios.ver'));
        $editor->otorgarPermisoDirecto('usuarios.ver');
        $this->assertTrue($editor->tienePermiso('usuarios.ver'));

        $this->assertTrue($editor->tienePermiso('blog.gestionar'));
        $editor->revocarPermisoDirecto('blog.gestionar');
        $this->assertFalse($editor->tienePermiso('blog.gestionar'));
    }

    public function test_propiedades_sensibles_en_gestion_usuarios_estan_protegidas_con_locked(): void
    {
        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $super = Usuario::factory()->create();
        $super->roles()->attach($rolSuper->id);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($super)
            ->test(GestionUsuarios::class)
            ->set('usuarioIdEdicion', 999);
    }
}
