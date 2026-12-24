<?php

namespace Tests\Feature;

use App\Livewire\Admin\BlocNotasPrivado;
use App\Models\NotaPrivada;
use App\Models\RegistroAuditoria;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioCifradoNotas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class BlocNotasPrivadoTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuarioConRol(string $claveRol, string $email): Usuario
    {
        $rol = Rol::query()->firstOrCreate(
            ['clave' => $claveRol],
            ['nombre' => ucfirst(str_replace('_', ' ', $claveRol)), 'es_sistema' => true]
        );

        $usuario = Usuario::query()->create([
            'nombre' => 'Usuario '.explode('@', $email)[0],
            'email' => $email,
            'password' => 'password123',
            'activo' => true,
            'email_verificado_en' => now(),
        ]);
        $usuario->roles()->sync([$rol->id]);

        return $usuario;
    }

    public function test_solo_super_admin_activo_puede_acceder_al_bloc_de_notas(): void
    {
        $editor = $this->crearUsuarioConRol(Rol::CLAVE_EDITOR_INSTRUCTOR, 'editor-notas@ejemplo.test');
        $superAdmin = $this->crearUsuarioConRol(Rol::CLAVE_SUPER_ADMIN, 'admin-notas@ejemplo.test');

        $this->actingAs($editor)
            ->get(route('admin.notas-privadas'))
            ->assertForbidden();

        Livewire::actingAs($editor)
            ->test(BlocNotasPrivado::class)
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('admin.notas-privadas'))
            ->assertOk()
            ->assertSee('Bloc de Notas Privado')
            ->assertSee('Cifrado AES-256-CBC');
    }

    public function test_todos_los_campos_de_la_nota_se_guardan_cifrados_y_no_se_filtran_en_auditoria(): void
    {
        $superAdmin = $this->crearUsuarioConRol(Rol::CLAVE_SUPER_ADMIN, 'dueno-cifrado@ejemplo.test');

        Livewire::actingAs($superAdmin)
            ->test(BlocNotasPrivado::class)
            ->call('nuevaNota')
            ->set('titulo', 'Acceso Privado Demo')
            ->set('contenido', 'Contenido confidencial alpha-987654')
            ->set('categoria', 'Infraestructura')
            ->set('etiquetasTexto', 'servidor, respaldo')
            ->set('color', 'indigo')
            ->set('fijada', true)
            ->call('guardarNota')
            ->assertHasNoErrors()
            ->assertSee('Acceso Privado Demo')
            ->assertSee('Contenido confidencial alpha-987654')
            ->assertSee('Infraestructura')
            ->assertSee('#servidor');

        $filaCruda = DB::table('notas_privadas')->first();
        $this->assertNotNull($filaCruda);

        // Ningún campo de texto debe quedar en texto plano en la base de datos
        $this->assertStringNotContainsString('Acceso Privado Demo', $filaCruda->titulo_cifrado);
        $this->assertStringNotContainsString('alpha-987654', $filaCruda->contenido_cifrado);
        $this->assertStringNotContainsString('Infraestructura', (string) $filaCruda->categoria_cifrada);
        $this->assertStringNotContainsString('servidor', (string) $filaCruda->etiquetas_cifradas);

        // Verificar que la serialización del modelo oculta los blobs cifrados
        $modelo = NotaPrivada::query()->findOrFail($filaCruda->id);
        $json = $modelo->toArray();
        $this->assertArrayNotHasKey('titulo_cifrado', $json);
        $this->assertArrayNotHasKey('contenido_cifrado', $json);
        $this->assertArrayNotHasKey('categoria_cifrada', $json);
        $this->assertArrayNotHasKey('etiquetas_cifradas', $json);

        // La auditoría no debe contener el título ni el contenido en texto plano
        $audit = RegistroAuditoria::query()->where('accion', 'nota_privada.creada')->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString('Acceso Privado Demo', $audit->descripcion);
        $this->assertStringNotContainsString('alpha-987654', $audit->descripcion);
    }

    public function test_aislamiento_estricto_entre_dos_super_administradores_y_claves_hkdf(): void
    {
        $adminA = $this->crearUsuarioConRol(Rol::CLAVE_SUPER_ADMIN, 'admin-a@ejemplo.test');
        $adminB = $this->crearUsuarioConRol(Rol::CLAVE_SUPER_ADMIN, 'admin-b@ejemplo.test');

        Livewire::actingAs($adminA)
            ->test(BlocNotasPrivado::class)
            ->call('nuevaNota')
            ->set('titulo', 'Nota Exclusiva A')
            ->set('contenido', 'Solo visible para A')
            ->call('guardarNota')
            ->assertHasNoErrors();

        $notaA = NotaPrivada::query()->firstOrFail();

        // La clave derivada HKDF de adminB no puede descifrar el payload de adminA
        $cifrado = app(ServicioCifradoNotas::class);
        $this->assertSame('Solo visible para A', $cifrado->descifrarTexto($adminA->id, $notaA->contenido_cifrado));
        $this->assertNull($cifrado->descifrarTexto($adminB->id, $notaA->contenido_cifrado));

        // adminB no ve la nota ni puede editarla o eliminarla
        Livewire::actingAs($adminB)
            ->test(BlocNotasPrivado::class)
            ->assertDontSee('Nota Exclusiva A')
            ->assertDontSee('Solo visible para A');

        try {
            Livewire::actingAs($adminB)
                ->test(BlocNotasPrivado::class)
                ->call('eliminarNota', $notaA->id);
            $this->fail('Debió fallar al intentar eliminar una nota privada ajena.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            $this->assertDatabaseHas('notas_privadas', ['id' => $notaA->id]);
        }
    }

    public function test_crud_completo_fijar_archivar_y_buscar_en_memoria(): void
    {
        $superAdmin = $this->crearUsuarioConRol(Rol::CLAVE_SUPER_ADMIN, 'crud-notas@ejemplo.test');

        $comp = Livewire::actingAs($superAdmin)
            ->test(BlocNotasPrivado::class)
            ->call('nuevaNota')
            ->set('titulo', 'Recordatorio Uno')
            ->set('contenido', 'Revisar copias de seguridad semanales')
            ->set('categoria', 'Operaciones')
            ->call('guardarNota')
            ->assertHasNoErrors();

        $nota = NotaPrivada::query()->firstOrFail();

        // Buscar en memoria
        $comp->set('busqueda', 'respaldo')->assertDontSee('Recordatorio Uno');
        $comp->set('busqueda', 'semanales')->assertSee('Recordatorio Uno');
        $comp->set('busqueda', '');

        // Editar
        $comp->call('editarNota', $nota->id)
            ->assertSet('titulo', 'Recordatorio Uno')
            ->set('titulo', 'Recordatorio Editado')
            ->call('guardarNota')
            ->assertSee('Recordatorio Editado');

        // Fijar y Archivar
        $comp->call('alternarFijada', $nota->id);
        $this->assertTrue($nota->fresh()->fijada);

        $comp->call('alternarArchivada', $nota->id)
            ->assertDontSee('Recordatorio Editado');
        $this->assertTrue($nota->fresh()->archivada);
        $this->assertFalse($nota->fresh()->fijada);

        $comp->call('cambiarVista', 'archivadas')
            ->assertSee('Recordatorio Editado')
            ->call('eliminarNota', $nota->id);

        $this->assertDatabaseMissing('notas_privadas', ['id' => $nota->id]);
    }
}
