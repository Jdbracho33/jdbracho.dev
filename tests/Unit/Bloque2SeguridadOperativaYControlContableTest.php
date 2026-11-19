<?php

namespace Tests\Unit;

use App\Livewire\Admin\GestionPeriodosFiscales;
use App\Livewire\Admin\GestionUsuarios;
use App\Livewire\Admin\VisorAuditoria;
use App\Livewire\Componentes\AutorizacionSupervisorModal;
use App\Models\AuditLog;
use App\Models\PeriodoFiscal;
use App\Models\Permiso;
use App\Models\PermisoUsuario;
use App\Models\Rol;
use App\Models\Usuario;
use App\Support\GlosarioTerminos;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use Tests\TestCase;

/**
 * Suite de Pruebas Unitarias para el Bloque 2:
 * - Modal Reutilizable de Autorización de Supervisor (Override en caliente).
 * - Matriz de Permisos Granulares y Gestión de PIN en GestionUsuarios.
 * - Módulo de Cierre de Períodos Fiscales (Reglas de Cierre y Reapertura Auditada).
 * - Visor Forense de Auditoría con Diffs Comparativos JSON.
 * - Registro de Rutas, Navegación y Glosario Pedagógico.
 */
class Bloque2SeguridadOperativaYControlContableTest extends TestCase
{
    /**
     * TEST 1: Componente AutorizacionSupervisorModal (Estructura y Teclado Táctil).
     */
    public function test_autorizacion_supervisor_modal_estructura_y_metodos(): void
    {
        $modal = new AutorizacionSupervisorModal();

        $this->assertFalse($modal->mostrarModal, 'El modal debe inicializarse oculto.');
        $this->assertSame('', $modal->pinIngresado);
        $this->assertFalse($modal->usarPassword);

        // Prueba de métodos del teclado numérico PIN
        $modal->presionarDigitoPin('5');
        $modal->presionarDigitoPin('8');
        $modal->presionarDigitoPin('2');
        $this->assertSame('582', $modal->pinIngresado);

        $modal->borrarDigitoPin();
        $this->assertSame('58', $modal->pinIngresado);

        $modal->presionarDigitoPin('1');
        $modal->presionarDigitoPin('9');
        $modal->presionarDigitoPin('3');
        $modal->presionarDigitoPin('7');
        // No debe exceder 6 dígitos
        $modal->presionarDigitoPin('0');
        $this->assertLessThanOrEqual(6, strlen($modal->pinIngresado));

        $modal->limpiarPin();
        $this->assertSame('', $modal->pinIngresado);

        // Prueba de apertura modal con parámetros
        $modal->abrirModal(
            'APLICAR_DESCUENTO_MAYOR',
            'Descuento especial del 20% al cliente mayorista',
            'descuento-autorizado',
            ['descuento' => 20],
            'Autorizar Descuento Especial'
        );

        $this->assertTrue($modal->mostrarModal);
        $this->assertSame('APLICAR_DESCUENTO_MAYOR', $modal->accion);
        $this->assertSame('descuento-autorizado', $modal->eventoExito);
        $this->assertSame(20, $modal->parametrosCallback['descuento']);

        // Alternancia de modo contraseña
        $modal->toggleModoCredencial();
        $this->assertTrue($modal->usarPassword);

        // Cerrar modal
        $modal->cerrarModal();
        $this->assertFalse($modal->mostrarModal);
        $this->assertSame('', $modal->pinIngresado);
        $this->assertFalse($modal->usarPassword);
    }

    /**
     * TEST 2: Gestión de Usuarios - Soporte de PIN y Matriz de Excepciones Granulares.
     */
    public function test_gestion_usuarios_soporte_pin_y_excepciones_permisos(): void
    {
        $componente = new GestionUsuarios();

        // Verificar propiedades del componente
        $this->assertFalse($componente->mostrarModalPermisos);
        $this->assertSame([], $componente->permisosExcepciones);
        $this->assertNull($componente->usuarioPermisosId);
        $this->assertSame('', $componente->pin_autorizacion);

        // Verificar métodos de control de permisos
        $this->assertTrue(method_exists($componente, 'abrirModalPermisos'));
        $this->assertTrue(method_exists($componente, 'cerrarModalPermisos'));
        $this->assertTrue(method_exists($componente, 'cambiarExcepcionPermiso'));
        $this->assertTrue(method_exists($componente, 'restablecerPermisosARol'));

        // Simular manipulación de excepciones individuales
        $componente->permisosExcepciones[10] = 'concedido';
        $this->assertSame('concedido', $componente->permisosExcepciones[10]);

        $componente->permisosExcepciones[10] = 'revocado';
        $this->assertSame('revocado', $componente->permisosExcepciones[10]);

        unset($componente->permisosExcepciones[10]);
        $this->assertArrayNotHasKey(10, $componente->permisosExcepciones);

        // Cerrar modal de permisos
        $componente->cerrarModalPermisos();
        $this->assertFalse($componente->mostrarModalPermisos);
        $this->assertNull($componente->usuarioPermisosId);
    }

    /**
     * TEST 3: Módulo GestionPeriodosFiscales - Reglas de Cierre y Reapertura.
     */
    public function test_gestion_periodos_fiscales_estructura_y_reglas(): void
    {
        $gestion = new GestionPeriodosFiscales();

        $this->assertIsInt($gestion->anioSeleccionado);
        $this->assertFalse($gestion->mostrarModalCierre);
        $this->assertFalse($gestion->mostrarModalReapertura);
        $this->assertSame('', $gestion->motivoReapertura);

        // Verificar métodos de ciclo contable
        $this->assertTrue(method_exists($gestion, 'abrirModalCierre'));
        $this->assertTrue(method_exists($gestion, 'cerrarModalCierre'));
        $this->assertTrue(method_exists($gestion, 'ejecutarCierre'));
        $this->assertTrue(method_exists($gestion, 'abrirModalReapertura'));
        $this->assertTrue(method_exists($gestion, 'cerrarModalReapertura'));
        $this->assertTrue(method_exists($gestion, 'ejecutarReapertura'));

        // Probar apertura y cierre de modal de cierre
        $gestion->abrirModalCierre(3);
        $this->assertTrue($gestion->mostrarModalCierre);
        $this->assertSame(3, $gestion->mesCierre);

        $gestion->cerrarModalCierre();
        $this->assertFalse($gestion->mostrarModalCierre);
        $this->assertNull($gestion->mesCierre);

        // Probar cierre de modal de reapertura
        $gestion->mostrarModalReapertura = true;
        $gestion->mesReapertura = 5;
        $gestion->motivoReapertura = 'Reapertura para ajuste auditado';
        $gestion->cerrarModalReapertura();

        $this->assertFalse($gestion->mostrarModalReapertura);
        $this->assertNull($gestion->mesReapertura);
        $this->assertSame('', $gestion->motivoReapertura);
    }

    /**
     * TEST 4: VisorAuditoria - Filtros Forenses e Inspección de Diffs.
     */
    public function test_visor_auditoria_filtros_e_inspeccion_diffs(): void
    {
        $visor = new VisorAuditoria();

        $this->assertSame('', $visor->busqueda);
        $this->assertSame('', $visor->accionFiltro);
        $this->assertSame('', $visor->modeloFiltro);
        $this->assertFalse($visor->mostrarModalDetalle);
        $this->assertNull($visor->logSeleccionadoId);

        // Métodos de navegación y consulta
        $this->assertTrue(method_exists($visor, 'inspeccionarLog'));
        $this->assertTrue(method_exists($visor, 'cerrarModalDetalle'));
        $this->assertTrue(method_exists($visor, 'limpiarFiltros'));

        // Probar inspección de log
        $visor->inspeccionarLog(88);
        $this->assertTrue($visor->mostrarModalDetalle);
        $this->assertSame(88, $visor->logSeleccionadoId);

        $visor->cerrarModalDetalle();
        $this->assertFalse($visor->mostrarModalDetalle);
        $this->assertNull($visor->logSeleccionadoId);

        // Probar restablecimiento de filtros
        $visor->busqueda = 'Eliminación sospechosa';
        $visor->accionFiltro = 'OVERRIDE_SUPERVISOR';
        $visor->modeloFiltro = 'Factura';
        $visor->limpiarFiltros();

        $this->assertSame('', $visor->busqueda);
        $this->assertSame('', $visor->accionFiltro);
        $this->assertSame('', $visor->modeloFiltro);
    }

    /**
     * TEST 5: Registro de Rutas Web para el Bloque 2.
     */
    public function test_registro_rutas_web_bloque_2(): void
    {
        $this->assertTrue(Route::has('admin.periodos_fiscales'), 'La ruta admin.periodos_fiscales debe estar registrada.');
        $this->assertTrue(Route::has('admin.auditoria'), 'La ruta admin.auditoria debe estar registrada.');

        $rutaPeriodos = Route::getRoutes()->getByName('admin.periodos_fiscales');
        $this->assertSame('admin/periodos-fiscales', $rutaPeriodos->uri());

        $rutaAuditoria = Route::getRoutes()->getByName('admin.auditoria');
        $this->assertSame('admin/auditoria', $rutaAuditoria->uri());
    }

    /**
     * TEST 6: Glosario Pedagógico - Módulos y Términos Incorporados.
     */
    public function test_glosario_pedagogico_terminos_bloque_2(): void
    {
        $modulos = GlosarioTerminos::modulos();
        $this->assertArrayHasKey('periodos', $modulos, 'El módulo periodos debe existir en el glosario.');
        $this->assertArrayHasKey('auditoria', $modulos, 'El módulo auditoria debe existir en el glosario.');

        $todos = GlosarioTerminos::todos();
        $claves = array_column($todos, 'clave');

        $this->assertContains('cierre_periodo_fiscal', $claves);
        $this->assertContains('auditoria_forense_diffs', $claves);
        $this->assertContains('autorizacion_supervisor_override', $claves);

        // Probar filtro por módulo
        $terminosPeriodos = GlosarioTerminos::obtenerPorModulo('periodos');
        $this->assertNotEmpty($terminosPeriodos);
        $this->assertSame('periodos', $terminosPeriodos[0]['modulo']);
    }
}
