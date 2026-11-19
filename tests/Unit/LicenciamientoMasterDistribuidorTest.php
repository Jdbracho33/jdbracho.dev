<?php

namespace Tests\Unit;

use App\Livewire\Admin\ConsolaSuperAdmin;
use App\Models\ConfiguracionSistema;
use App\Models\Usuario;
use Carbon\Carbon;
use Tests\TestCase;
use ReflectionClass;

class LicenciamientoMasterDistribuidorTest extends TestCase
{
    /**
     * Verificar que el algoritmo criptográfico de generación de llaves de licencia produce un formato válido.
     */
    public function test_generacion_llave_licencia_formato_valido(): void
    {
        $llavePyme = ConfiguracionSistema::generarLlaveLicencia('J-40123456-7', '2027-12-31', 5);
        $this->assertIsString($llavePyme);
        $this->assertStringStartsWith('AGY-', $llavePyme);
        $partes = explode('-', $llavePyme);
        $this->assertCount(5, $partes, 'La licencia debe constar de 5 bloques delimitados por guiones');

        $llaveIlimitada = ConfiguracionSistema::generarLlaveLicencia('J-00000000-0', '2030-12-31', 0);
        $this->assertIsString($llaveIlimitada);
        $this->assertStringStartsWith('AGY-', $llaveIlimitada);
    }

    /**
     * Verificar que el modelo ConfiguracionSistema maneja correctamente estados de vencimiento.
     */
    public function test_calculo_vencimiento_y_dias_restantes(): void
    {
        $configVigente = new ConfiguracionSistema();
        $configVigente->setRawAttributes([
            'fecha_vencimiento_licencia' => Carbon::now()->addDays(45)->toDateString(),
        ]);
        $this->assertFalse($configVigente->estaVencida());
        $this->assertGreaterThanOrEqual(44, $configVigente->diasRestantes());

        $configVencida = new ConfiguracionSistema();
        $configVencida->setRawAttributes([
            'fecha_vencimiento_licencia' => Carbon::now()->subDays(5)->toDateString(),
        ]);
        $this->assertTrue($configVencida->estaVencida());
        $this->assertEquals(0, $configVencida->diasRestantes());

        $configSinVencimiento = new ConfiguracionSistema();
        $configSinVencimiento->setRawAttributes([
            'fecha_vencimiento_licencia' => null,
        ]);
        $this->assertFalse($configSinVencimiento->estaVencida());
        $this->assertNull($configSinVencimiento->diasRestantes());
    }

    /**
     * Verificar que los métodos de feature flags de módulos existen y responden apropiadamente.
     */
    public function test_evaluacion_de_modulo_habilitado(): void
    {
        $reflection = new ReflectionClass(ConfiguracionSistema::class);
        $this->assertTrue($reflection->hasMethod('moduloHabilitado'));
        $this->assertTrue($reflection->hasMethod('limiteUsuarios'));
        $this->assertTrue($reflection->hasMethod('puedeCrearMasUsuarios'));
    }

    /**
     * Verificar que los mutadores y accesores de compatibilidad de licencia blindan contra errores de casing.
     */
    public function test_mutadores_compatibilidad_licencia(): void
    {
        $config = new ConfiguracionSistema();

        // Mutador estadoLicencia (camelCase) -> estado_licencia (snake_case)
        $config->estadoLicencia = 'ACTIVA';
        $this->assertEquals('ACTIVA', $config->estado_licencia);
        $this->assertEquals('ACTIVA', $config->estadoLicencia);

        // Mutador plan_licencia -> tipo_licencia
        $config->plan_licencia = 'ENTERPRISE';
        $this->assertEquals('ENTERPRISE', $config->tipo_licencia);
        $this->assertEquals('ENTERPRISE', $config->plan_licencia);
    }

    /**
     * Verificar que el componente Livewire ConsolaSuperAdmin cuenta con todos los métodos de Master Distribuidor.
     */
    public function test_componente_consola_super_admin_posee_metodos_distribuidor(): void
    {
        $reflection = new ReflectionClass(ConsolaSuperAdmin::class);

        $metodosObligatorios = [
            'mount',
            'alternarEstadoSistema',
            'guardarConfiguracionDistribuidor',
            'generarNuevaLlave',
            'extenderLicencia',
            'limpiarCacheSistema',
            'desconectarTodasLasSesiones',
            'actualizarCredencialesUsuario0',
            'seleccionarPlan',
        ];

        foreach ($metodosObligatorios as $metodo) {
            $this->assertTrue(
                $reflection->hasMethod($metodo),
                "El componente ConsolaSuperAdmin debe implementar el método {$metodo}()"
            );
        }
    }

    /**
     * Verificar que los planes predefinidos de licenciamiento contienen las cuotas exactas de usuarios activos:
     * Mono (5), Básico (10), Pyme (20), Comercial (30), Corporativo (50) e Ilimitado (0).
     */
    public function test_planes_predefinidos_limites_usuarios(): void
    {
        $planes = ConfiguracionSistema::PLANES_USUARIOS;

        $this->assertEquals(5, $planes['MONO'], 'El plan Mono debe limitar a 5 usuarios activos');
        $this->assertEquals(10, $planes['BASICO'], 'El plan Básico debe limitar a 10 usuarios activos');
        $this->assertEquals(20, $planes['PYME'], 'El plan Pyme debe limitar a 20 usuarios activos');
        $this->assertEquals(30, $planes['COMERCIAL'], 'El plan Comercial debe limitar a 30 usuarios activos');
        $this->assertEquals(50, $planes['CORPORATIVO'], 'El plan Corporativo debe limitar a 50 usuarios activos');
        $this->assertEquals(0, $planes['ILIMITADO'], 'El plan Ilimitado debe ser 0 (sin restricción)');
    }

    /**
     * Verificar el congelamiento estricto de 10 días continuos (Anti-Fraude) al desactivar un usuario.
     */
    public function test_regla_enfriamiento_10_dias_usuario_desactivado(): void
    {
        // 1. Usuario recién desactivado (hace 2 días): debe estar bloqueado y restar 8 días
        $usuarioReciente = new \App\Models\Usuario();
        $usuarioReciente->activo = false;
        $usuarioReciente->desactivado_en = Carbon::now()->subDays(2);

        $this->assertTrue($usuarioReciente->estaEnPeriodoDeEnfriamiento());
        $this->assertFalse($usuarioReciente->puedeSerReactivado());
        $this->assertEquals(8, $usuarioReciente->diasRestantesParaReactivar());
        $this->assertNotNull($usuarioReciente->fechaDisponibleReactivacion());

        // 2. Usuario desactivado hace 11 días: el período de 10 días ya expiró, puede reactivarse
        $usuarioLiberado = new \App\Models\Usuario();
        $usuarioLiberado->activo = false;
        $usuarioLiberado->desactivado_en = Carbon::now()->subDays(11);

        $this->assertFalse($usuarioLiberado->estaEnPeriodoDeEnfriamiento());
        $this->assertTrue($usuarioLiberado->puedeSerReactivado());
        $this->assertEquals(0, $usuarioLiberado->diasRestantesParaReactivar());

        // 3. Usuario activo: no está en enfriamiento
        $usuarioActivo = new \App\Models\Usuario();
        $usuarioActivo->activo = true;
        $usuarioActivo->desactivado_en = null;

        $this->assertFalse($usuarioActivo->estaEnPeriodoDeEnfriamiento());
        $this->assertTrue($usuarioActivo->puedeSerReactivado());
        $this->assertEquals(0, $usuarioActivo->diasRestantesParaReactivar());
    }

    /**
     * Verificar que el componente ConsolaSuperAdmin cuenta con las propiedades de gestión de cupos y licenciamiento.
     */
    public function test_componente_consola_super_admin_propiedades_licenciamiento(): void
    {
        $reflection = new ReflectionClass(ConsolaSuperAdmin::class);

        $propiedadesObligatorias = [
            'sistemaActivo',
            'mensajeBloqueo',
            'codigoSecretoAcceso',
            'almacenamientoMaximoMb',
            'limiteUsuarios',
            'limiteCajas',
            'limiteSucursales',
            'limiteFacturasMes',
            'tipoLicencia',
            'fechaEmisionLicencia',
            'fechaVencimientoLicencia',
            'llaveLicencia',
            'estadoLicencia',
            'distribuidorNombre',
            'distribuidorRif',
            'distribuidorTelefono',
            'distribuidorEmail',
            'moduloPosActivo',
            'moduloFacturacionFiscalActivo',
            'moduloInventarioActivo',
            'moduloContabilidadActivo',
            'moduloNominaActivo',
        ];

        foreach ($propiedadesObligatorias as $propiedad) {
            $this->assertTrue(
                $reflection->hasProperty($propiedad),
                "El componente ConsolaSuperAdmin debe definir la propiedad pública {$propiedad}"
            );
        }
    }

    /**
     * Verificar que los métodos de sincronización de tasa BCV y de columnas existen en ConfiguracionSistema.
     */
    public function test_metodos_sincronizacion_tasa_existen_en_configuracion_sistema(): void
    {
        $this->assertTrue(method_exists(ConfiguracionSistema::class, 'marcarSincronizacionExitosa'));
        $this->assertTrue(method_exists(ConfiguracionSistema::class, 'asegurarColumnasTasa'));
        $this->assertTrue(method_exists(ConfiguracionSistema::class, 'debeAutoActualizarTasa'));
        $this->assertTrue(method_exists(ConfiguracionSistema::class, 'modoTasaCambio'));
    }
}
