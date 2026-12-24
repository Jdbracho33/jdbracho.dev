<?php

namespace Tests\Feature;

use App\Livewire\Admin\GestionConfiguracionSitio;
use App\Models\ConfiguracionSitio;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactoYRedesDinamicasTest extends TestCase
{
    use RefreshDatabase;

    private function crearSuperAdmin(): Usuario
    {
        $rol = Rol::query()->firstOrCreate(
            ['clave' => Rol::CLAVE_SUPER_ADMIN],
            ['nombre' => Rol::SUPER_ADMIN, 'es_sistema' => true]
        );
        $pVer = Permiso::query()->firstOrCreate(['clave' => 'configuracion.ver'], ['nombre' => 'Ver config', 'modulo' => 'CONFIGURACION']);
        $pGes = Permiso::query()->firstOrCreate(['clave' => 'configuracion.gestionar'], ['nombre' => 'Editar config', 'modulo' => 'CONFIGURACION']);
        $rol->permisos()->syncWithoutDetaching([$pVer->id, $pGes->id]);

        $usuario = Usuario::query()->create([
            'nombre' => 'Admin Redes',
            'email' => 'admin-redes@ejemplo.test',
            'password' => 'password123',
            'activo' => true,
            'email_verificado_en' => now(),
        ]);
        $usuario->roles()->sync([$rol->id]);

        return $usuario;
    }

    public function test_inicia_vacio_sin_opciones_previas_y_permite_agregar_manualmente(): void
    {
        $admin = $this->crearSuperAdmin();

        $this->assertSame([], ConfiguracionSitio::obtener()->contactosYRedes());

        Livewire::actingAs($admin)
            ->test(GestionConfiguracionSitio::class)
            ->assertSet('contactosRedes', [])
            ->call('agregarContactoRed')
            ->set('contactosRedes.0.etiqueta', 'Oficina')
            ->set('contactosRedes.0.valor', '+582125551234')
            ->call('agregarContactoRed')
            ->set('contactosRedes.1.etiqueta', 'WhatsApp Ventas')
            ->set('contactosRedes.1.valor', '+584129991122')
            ->call('agregarContactoRed')
            ->set('contactosRedes.2.etiqueta', 'soporte@ejemplo.test')
            ->set('contactosRedes.2.valor', 'soporte@ejemplo.test')
            ->call('agregarContactoRed')
            ->set('contactosRedes.3.etiqueta', 'Mi GitHub')
            ->set('contactosRedes.3.valor', 'https://github.com/mi-org')
            ->call('agregarContactoRed')
            ->set('contactosRedes.4.etiqueta', 'Canal Telegram')
            ->set('contactosRedes.4.valor', 'https://t.me/mi_canal')
            ->call('moverContactoRed', 4, 'arriba')
            ->call('guardar')
            ->assertHasNoErrors();

        $actualizada = ConfiguracionSitio::obtener()->fresh();
        $lista = $actualizada->contactosYRedes();

        $this->assertCount(5, $lista);
        $this->assertSame('telegram', $lista[3]['tipo']);
        $this->assertSame('github', $lista[4]['tipo']);
        $this->assertSame('soporte@ejemplo.test', $actualizada->email_contacto);
        $this->assertSame('+584129991122', $actualizada->telefono_whatsapp);
        $this->assertSame('https://github.com/mi-org', $actualizada->url_github);
        $this->assertStringContainsString('wa.me/584129991122', (string) $actualizada->urlWhatsapp());

        $this->get('/')
            ->assertOk()
            ->assertSee('Oficina: +582125551234')
            ->assertSee('WhatsApp Ventas')
            ->assertSee('soporte@ejemplo.test')
            ->assertSee('Canal Telegram')
            ->assertSee('Mi GitHub')
            ->assertSeeInOrder(['Canal Telegram', 'Mi GitHub']);
    }

    public function test_rechaza_url_javascript_y_permite_guardar_lista_vacia(): void
    {
        $admin = $this->crearSuperAdmin();

        Livewire::actingAs($admin)
            ->test(GestionConfiguracionSitio::class)
            ->call('agregarContactoRed')
            ->set('contactosRedes', [
                ['id' => 'mal1', 'etiqueta' => 'Malicioso', 'valor' => 'javascript:alert(1)'],
            ])
            ->call('guardar')
            ->assertHasErrors(['contactosRedes.0.valor']);

        // También permitir vaciar por completo la lista
        Livewire::actingAs($admin)
            ->test(GestionConfiguracionSitio::class)
            ->call('agregarContactoRed')
            ->call('eliminarContactoRed', 0)
            ->call('guardar')
            ->assertHasNoErrors();

        $actualizada = ConfiguracionSitio::obtener()->fresh();
        $this->assertSame([], $actualizada->contactos_redes_json);
        $this->assertSame([], $actualizada->contactosYRedes());
        $this->assertNull($actualizada->email_contacto);
        $this->assertNull($actualizada->url_github);
    }
}
