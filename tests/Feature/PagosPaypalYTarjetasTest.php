<?php

namespace Tests\Feature;

use App\Enums\EstadoPagoEnum;
use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoPagoEnum;
use App\Livewire\Admin\GestionPagos;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\Pago;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PagosPaypalYTarjetasTest extends TestCase
{
    use RefreshDatabase;

    private function habilitarPaypal(): ConfiguracionSitio
    {
        $config = ConfiguracionSitio::obtener();
        $config->update([
            'paypal_habilitado' => true,
            'paypal_modo' => 'sandbox',
            'paypal_client_id' => 'client-id-sandbox-test',
            'paypal_client_secret' => ConfiguracionSitio::cifrarPaypalClientSecret('secret-sandbox-test'),
            'paypal_moneda' => 'USD',
            'paypal_tarjetas_habilitadas' => true,
            'donaciones_habilitadas' => true,
        ]);

        return $config->fresh();
    }

    private function crearUsuario(string $claveRol, string $email): Usuario
    {
        $rol = Rol::query()->firstOrCreate(
            ['clave' => $claveRol],
            ['nombre' => ucfirst(str_replace('_', ' ', $claveRol)), 'es_sistema' => true]
        );

        $usuario = Usuario::query()->create([
            'nombre' => 'Cliente Prueba',
            'email' => $email,
            'password' => 'password123',
            'activo' => true,
            'email_verificado_en' => now(),
        ]);
        $usuario->roles()->sync([$rol->id]);

        return $usuario;
    }

    public function test_pagina_donar_y_cabeceras_paypal_csp(): void
    {
        $this->habilitarPaypal();

        $resp = $this->get(route('pagos.donar'));
        $resp->assertOk()
            ->assertSee('Apoya este proyecto')
            ->assertSee('www.paypal.com/sdk/js');

        $csp = (string) $resp->headers->get('Content-Security-Policy');
        $pp = (string) $resp->headers->get('Permissions-Policy');

        $this->assertStringContainsString('https://www.paypal.com', $csp);
        $this->assertStringContainsString('https://*.paypalobjects.com', $csp);
        $this->assertStringContainsString('payment=(self "https://www.paypal.com"', $pp);
    }

    public function test_secret_paypal_se_almacena_cifrado(): void
    {
        $config = $this->habilitarPaypal();
        $crudo = $config->getAttributes()['paypal_client_secret'];

        $this->assertNotSame('secret-sandbox-test', $crudo);
        $this->assertSame('secret-sandbox-test', $config->obtenerPaypalClientSecretDescifrado());
    }

    public function test_flujo_completo_donacion_con_tarjeta_via_paypal(): void
    {
        $this->habilitarPaypal();

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'tok-test-123',
                'expires_in' => 3600,
            ], 200),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'ORD-DON-001',
                'status' => 'CREATED',
            ], 201),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/ORD-DON-001/capture' => Http::response([
                'id' => 'ORD-DON-001',
                'status' => 'COMPLETED',
                'payment_source' => [
                    'card' => ['brand' => 'VISA', 'last_digits' => '4242', 'type' => 'DEBIT'],
                ],
                'purchase_units' => [
                    [
                        'payments' => [
                            'captures' => [
                                [
                                    'id' => 'CAP-DON-001',
                                    'status' => 'COMPLETED',
                                    'amount' => ['currency_code' => 'USD', 'value' => '25.00'],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 201),
        ]);

        $crear = $this->postJson(route('pagos.paypal.crear-orden'), [
            'tipo' => 'donacion',
            'monto' => 25,
            'pagador_nombre' => 'Ana Morales',
            'pagador_correo' => 'ana@ejemplo.test',
            'pagador_telefono' => '+584121112233',
            'pagador_pais' => 'Venezuela',
            'pagador_documento' => 'V-12345678',
            'mensaje_donacion' => 'Excelente proyecto',
        ]);

        $crear->assertOk()->assertJson(['ok' => true, 'id' => 'ORD-DON-001']);

        $capturar = $this->postJson(route('pagos.paypal.capturar-orden'), [
            'order_id' => 'ORD-DON-001',
        ]);

        $capturar->assertOk()->assertJson(['ok' => true]);

        $pago = Pago::query()->where('paypal_order_id', 'ORD-DON-001')->firstOrFail();
        $this->assertSame(TipoPagoEnum::DONACION, $pago->tipo_pago_id);
        $this->assertSame(EstadoPagoEnum::COMPLETADO, $pago->estado_pago_id);
        $this->assertSame('card', $pago->metodo_pago);
        $this->assertSame('CAP-DON-001', $pago->paypal_capture_id);
        $this->assertSame('Venezuela', $pago->pagador_pais);
        $this->assertSame('V-12345678', $pago->pagador_documento);

        $this->get(route('pagos.recibo', ['referencia' => $pago->referencia_local]))
            ->assertOk()
            ->assertSee('Ana Morales')
            ->assertSee('25.00 USD')
            ->assertSee('CAP-DON-001');
    }

    public function test_compra_curso_ignora_monto_cliente_y_activa_inscripcion(): void
    {
        $this->habilitarPaypal();
        $estudiante = $this->crearUsuario(Rol::CLAVE_CLIENTE_ESTUDIANTE, 'est-pp@ejemplo.test');
        $curso = Curso::query()->create([
            'titulo' => 'Curso Avanzado Laravel',
            'slug' => 'curso-avanzado-pp',
            'subtitulo' => 'Curso pago',
            'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
            'nivel_id' => NivelCursoEnum::AVANZADO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 49.99,
        ]);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'tok-curso-123',
                'expires_in' => 3600,
            ], 200),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'ORD-CUR-001',
                'status' => 'CREATED',
            ], 201),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/ORD-CUR-001/capture' => Http::response([
                'id' => 'ORD-CUR-001',
                'status' => 'COMPLETED',
                'payment_source' => ['paypal' => ['email_address' => 'est-pp@ejemplo.test']],
                'purchase_units' => [
                    [
                        'payments' => [
                            'captures' => [
                                [
                                    'id' => 'CAP-CUR-001',
                                    'status' => 'COMPLETED',
                                    'amount' => ['currency_code' => 'USD', 'value' => '49.99'],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 201),
        ]);

        // Intentar manipular el monto enviando 1.00 desde el cliente
        $this->actingAs($estudiante)
            ->postJson(route('pagos.paypal.crear-orden'), [
                'tipo' => 'curso',
                'curso_id' => $curso->id,
                'monto' => 1.00,
                'pagador_nombre' => 'Cliente Prueba',
                'pagador_correo' => 'est-pp@ejemplo.test',
            ])
            ->assertOk();

        $pago = Pago::query()->where('paypal_order_id', 'ORD-CUR-001')->firstOrFail();
        $this->assertEquals(49.99, (float) $pago->monto);

        $this->actingAs($estudiante)
            ->postJson(route('pagos.paypal.capturar-orden'), ['order_id' => 'ORD-CUR-001'])
            ->assertOk();

        $this->assertDatabaseHas('inscripciones_curso', [
            'usuario_id' => $estudiante->id,
            'curso_id' => $curso->id,
        ]);
    }

    public function test_admin_puede_ver_historial_de_pagos(): void
    {
        $perm = Permiso::query()->firstOrCreate(
            ['clave' => 'configuracion.ver'],
            ['nombre' => 'Ver configuración', 'modulo' => 'configuracion']
        );
        $admin = $this->crearUsuario('admin_pagos_test', 'admin-pagos@ejemplo.test');
        $admin->roles()->first()?->permisos()->sync([$perm->id]);

        Pago::query()->create([
            'referencia_local' => 'PAG-TEST-ADMIN01',
            'tipo_pago_id' => TipoPagoEnum::DONACION->value,
            'estado_pago_id' => EstadoPagoEnum::COMPLETADO->value,
            'proveedor' => 'paypal',
            'metodo_pago' => 'card',
            'monto' => 15.00,
            'moneda' => 'USD',
            'pagador_nombre' => 'Donante Admin Test',
            'pagador_correo' => 'donante@ejemplo.test',
            'pagado_en' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(GestionPagos::class)
            ->assertOk()
            ->assertSee('PAG-TEST-ADMIN01')
            ->assertSee('Donante Admin Test')
            ->assertSee('15.00 USD');
    }
}
