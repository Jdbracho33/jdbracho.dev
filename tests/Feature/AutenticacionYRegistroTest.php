<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Registro;
use App\Models\ConfiguracionSitio;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisosBaseSeeder;
use Database\Seeders\ProduccionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AutenticacionYRegistroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);
    }

    public function test_super_administrador_inicia_sesion_y_redirige_a_admin(): void
    {
        $rol = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $admin = Usuario::factory()->create([
            'email' => 'jefe@plataforma.local',
            'password' => Hash::make('ClaveSegura123!'),
        ]);
        $admin->roles()->attach($rol->id);

        Livewire::test(Login::class)
            ->set('email', 'jefe@plataforma.local')
            ->set('password', 'ClaveSegura123!')
            ->call('iniciarSesion')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_usuario_inactivo_no_puede_iniciar_sesion(): void
    {
        $usuario = Usuario::factory()->inactivo()->create([
            'email' => 'suspendido@plataforma.local',
            'password' => Hash::make('ClaveSegura123!'),
        ]);

        Livewire::test(Login::class)
            ->set('email', $usuario->email)
            ->set('password', 'ClaveSegura123!')
            ->call('iniciarSesion')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_rate_limiter_bloquea_tras_cinco_intentos_fallidos(): void
    {
        Usuario::factory()->create([
            'email' => 'intentos@plataforma.local',
            'password' => Hash::make('ClaveCorrecta123!'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)
                ->set('email', 'intentos@plataforma.local')
                ->set('password', 'Incorrecta!')
                ->call('iniciarSesion')
                ->assertHasErrors(['email']);
        }

        Livewire::test(Login::class)
            ->set('email', 'intentos@plataforma.local')
            ->set('password', 'ClaveCorrecta123!')
            ->call('iniciarSesion')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_registro_publico_crea_usuario_con_rol_cliente_estudiante(): void
    {
        Livewire::test(Registro::class)
            ->set('nombre', 'Sofía Herrera')
            ->set('email', 'sofia@plataforma.local')
            ->set('password', 'Secreto2026!')
            ->set('password_confirmation', 'Secreto2026!')
            ->call('registrar')
            ->assertRedirect(route('cuenta.perfil'));

        $usuario = Usuario::where('email', 'sofia@plataforma.local')->with('roles')->firstOrFail();
        $this->assertTrue($usuario->tieneRol(Rol::CLIENTE_ESTUDIANTE));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_registro_publico_rechaza_cuando_esta_deshabilitado(): void
    {
        $config = ConfiguracionSitio::obtener();
        $config->update(['registro_publico_habilitado' => false]);

        Livewire::test(Registro::class)
            ->set('nombre', 'Pedro Bloqueado')
            ->set('email', 'pedro@plataforma.local')
            ->set('password', 'Secreto2026!')
            ->set('password_confirmation', 'Secreto2026!')
            ->call('registrar')
            ->assertHasErrors(['email']);

        $this->assertDatabaseMissing('usuarios', ['email' => 'pedro@plataforma.local']);
    }

    public function test_usuario_maestro_usuario0_inicia_sesion_correctamente(): void
    {
        $this->seed(ProduccionSeeder::class);

        Livewire::test(Login::class)
            ->set('email', 'Usuario0@usuario0.com')
            ->set('password', 'Usuario0')
            ->call('iniciarSesion')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertTrue(auth()->user()->esSuperAdmin());
    }

    public function test_cierre_de_sesion_invalida_autenticacion(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->post(route('logout'))
            ->assertRedirect(route('inicio'));

        $this->assertGuest();
    }
}
