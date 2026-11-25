<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Caja;
use App\Models\ComprobanteDiario;
use App\Models\ConfiguracionSistema;
use App\Models\CuentaContable;
use App\Models\Deposito;
use App\Models\Factura;
use App\Models\InventarioDeposito;
use App\Models\Usuario;
use App\Services\ServicioBaseDatos;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class ConsolaSuperAdmin extends Component
{
    // 1. Estado Maestro y Acceso de Emergencia
    public bool $sistemaActivo = true;
    public string $mensajeBloqueo = '';
    public string $codigoSecretoAcceso = 'root0';
    public float $almacenamientoMaximoMb = 1024.0;
    public string $telefonoSoporteLicencia = '';

    // 2. Parámetros Master de Distribución y Licenciamiento
    public int $limiteUsuarios = 5;
    public int $limiteCajas = 2;
    public int $limiteSucursales = 1;
    public int $limiteFacturasMes = 0; // 0 = Ilimitado
    public string $tipoLicencia = 'PROFESIONAL'; // DEMO, ESTANDAR, PROFESIONAL, ENTERPRISE, VITALICIA
    public ?string $fechaEmisionLicencia = '';
    public ?string $fechaVencimientoLicencia = '';
    public string $llaveLicencia = '';
    public string $estadoLicencia = 'ACTIVA';

    // 3. Marca Blanca / Datos del Distribuidor Autorizado
    public string $distribuidorNombre = '';
    public string $distribuidorRif = '';
    public string $distribuidorTelefono = '';
    public string $distribuidorEmail = '';
    public string $distribuidorWhatsapp = '';
    public string $distribuidorWeb = '';

    // 4. Feature Flags: Módulos Habilitados en la Licencia
    public bool $moduloPosActivo = true;
    public bool $moduloFacturacionFiscalActivo = true;
    public bool $moduloInventarioActivo = true;
    public bool $moduloContabilidadActivo = true;
    public bool $moduloNominaActivo = true;
    public bool $moduloBancosActivo = true;
    public bool $moduloCreditoActivo = true;
    public bool $moduloBoletosActivo = true;

    // 5. Credenciales Maestras de Usuario0
    public string $emailUsuario0 = '';
    public string $nuevoPasswordUsuario0 = '';

    // 6. Reporte Forense de Integridad del ERP
    public array $reporteAuditoria = [];
    public bool $mostrarReporteAuditoria = false;

    public function boot(): void
    {
        $usuario = Auth::user();
        if (!$usuario || !$usuario->esSuperAdmin()) {
            abort(403, 'Acceso denegado: Se requieren privilegios estrictos de Super Administrador.');
        }
    }

    public function mount(): void
    {
        $usuario = Auth::user();
        if (!$usuario || !$usuario->esSuperAdmin()) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        Cache::forget('tamano_bd_hosting');

        $config = ConfiguracionSistema::obtener();

        $this->sistemaActivo = (bool) $config->sistema_activo;
        $this->mensajeBloqueo = $config->mensaje_bloqueo ?? '';
        $this->codigoSecretoAcceso = $config->codigo_secreto_acceso ?: 'root0';
        $this->almacenamientoMaximoMb = (float) $config->almacenamiento_maximo_mb;
        $this->telefonoSoporteLicencia = $config->telefono_soporte_licencia ?? '';

        // Límites y Licencia
        $this->limiteUsuarios = (int) ($config->limite_usuarios ?? 5);
        $this->limiteCajas = (int) ($config->limite_cajas ?? 2);
        $this->limiteSucursales = (int) ($config->limite_sucursales ?? 1);
        $this->limiteFacturasMes = (int) ($config->limite_facturas_mes ?? 0);
        $this->tipoLicencia = $config->tipo_licencia ?: 'PROFESIONAL';
        $this->fechaEmisionLicencia = $config->fecha_emision_licencia ? Carbon::parse($config->fecha_emision_licencia)->format('Y-m-d') : now()->toDateString();
        $this->fechaVencimientoLicencia = $config->fecha_vencimiento_licencia ? Carbon::parse($config->fecha_vencimiento_licencia)->format('Y-m-d') : '';
        $this->llaveLicencia = $config->llave_licencia ?: ConfiguracionSistema::generarLlaveLicencia('J-00000000-0', $this->fechaVencimientoLicencia ?: '2030-12-31', $this->limiteUsuarios);
        $this->estadoLicencia = $config->estado_licencia ?: 'ACTIVA';

        // Datos del Distribuidor
        $this->distribuidorNombre = $config->distribuidor_nombre ?: 'Distribuidor Master Autorizado';
        $this->distribuidorRif = $config->distribuidor_rif ?: 'J-40123456-7';
        $this->distribuidorTelefono = $config->distribuidor_telefono ?: '+58 414-1234567';
        $this->distribuidorEmail = $config->distribuidor_email ?: 'soporte@distribuidor-erp.com';
        $this->distribuidorWhatsapp = $config->distribuidor_whatsapp ?: '+584141234567';
        $this->distribuidorWeb = $config->distribuidor_web ?: 'https://distribuidor-erp.com';

        // Módulos
        $this->moduloPosActivo = (bool) $config->modulo_pos_activo;
        $this->moduloFacturacionFiscalActivo = (bool) $config->modulo_facturacion_fiscal_activo;
        $this->moduloInventarioActivo = (bool) $config->modulo_inventario_activo;
        $this->moduloContabilidadActivo = (bool) $config->modulo_contabilidad_activo;
        $this->moduloNominaActivo = (bool) $config->modulo_nomina_activo;
        $this->moduloBancosActivo = (bool) $config->modulo_bancos_activo;
        $this->moduloCreditoActivo = (bool) $config->modulo_credito_activo;
        $this->moduloBoletosActivo = (bool) $config->modulo_boletos_activo;

        $this->emailUsuario0 = $usuario->email;
    }

    /**
     * Interruptor Maestro de Operación: Permitir o Bloquear el funcionamiento del software
     */
    public function alternarEstadoSistema(): void
    {
        $config = ConfiguracionSistema::obtener();
        $config->sistema_activo = !$config->sistema_activo;
        if (!$config->sistema_activo) {
            $config->ultimo_bloqueo_en = now();
        }
        $config->save();

        $this->sistemaActivo = $config->sistema_activo;

        BitacoraAuditoria::create([
            'usuario_id' => Auth::id(),
            'modulo' => 'SUPERADMIN',
            'accion' => $config->sistema_activo ? 'DESBLOQUEAR_SISTEMA' : 'BLOQUEAR_SISTEMA',
            'tabla' => 'configuracion_sistema',
            'registro_id' => $config->id,
            'datos_nuevos' => ['sistema_activo' => $config->sistema_activo],
            'direccion_ip' => request()->ip(),
            'agente_usuario' => request()->userAgent(),
        ]);

        $this->dispatch('alerta', [
            'tipo' => $config->sistema_activo ? 'success' : 'error',
            'mensaje' => $config->sistema_activo 
                ? 'El software ha sido ACTIVADO. Todos los usuarios pueden operar con normalidad.' 
                : 'El software ha sido SUSPENDIDO/BLOQUEADO. Ningún usuario podrá facturar ni operar hasta que sea reactivado.',
        ]);
    }

    /**
     * Guardar toda la configuración del Distribuidor y Parámetros de Licencia
     */
    public function guardarConfiguracionDistribuidor(): void
    {
        $this->validate([
            'limiteUsuarios' => 'required|integer|min:0|max:10000',
            'limiteCajas' => 'required|integer|min:0|max:100',
            'limiteSucursales' => 'required|integer|min:0|max:100',
            'limiteFacturasMes' => 'required|integer|min:0|max:1000000',
            'tipoLicencia' => 'required|string|max:40',
            'codigoSecretoAcceso' => 'required|min:3|max:40|regex:/^[a-zA-Z0-9_\-]+$/',
            'almacenamientoMaximoMb' => 'required|numeric|min:10|max:1048576',
            'distribuidorNombre' => 'required|string|max:150',
            'distribuidorRif' => 'nullable|string|max:30',
            'distribuidorTelefono' => 'nullable|string|max:60',
            'distribuidorEmail' => 'nullable|email|max:100',
            'distribuidorWhatsapp' => 'nullable|string|max:60',
            'distribuidorWeb' => 'nullable|string|max:150',
            'llaveLicencia' => 'nullable|string|max:255',
            'fechaVencimientoLicencia' => 'nullable|date',
            'mensajeBloqueo' => 'nullable|string|max:1000',
        ]);

        $config = ConfiguracionSistema::obtener();

        // 1. Cupos y Límites
        $config->limite_usuarios = $this->limiteUsuarios;
        $config->limite_cajas = $this->limiteCajas;
        $config->limite_sucursales = $this->limiteSucursales;
        $config->limite_facturas_mes = $this->limiteFacturasMes;
        $config->tipo_licencia = $this->tipoLicencia;
        $config->fecha_emision_licencia = $this->fechaEmisionLicencia ?: now()->toDateString();
        $config->fecha_vencimiento_licencia = $this->fechaVencimientoLicencia ?: null;
        $config->llave_licencia = $this->llaveLicencia;
        $config->estado_licencia = $this->estadoLicencia;

        // 2. Parámetros Técnicos
        $config->codigo_secreto_acceso = trim($this->codigoSecretoAcceso);
        $config->almacenamiento_maximo_mb = (float) $this->almacenamientoMaximoMb;
        $config->mensaje_bloqueo = trim($this->mensajeBloqueo);
        $config->telefono_soporte_licencia = trim($this->distribuidorTelefono) ?: $this->telefonoSoporteLicencia;

        // 3. Identidad del Distribuidor
        $config->distribuidor_nombre = trim($this->distribuidorNombre);
        $config->distribuidor_rif = trim($this->distribuidorRif);
        $config->distribuidor_telefono = trim($this->distribuidorTelefono);
        $config->distribuidor_email = trim($this->distribuidorEmail);
        $config->distribuidor_whatsapp = trim($this->distribuidorWhatsapp);
        $config->distribuidor_web = trim($this->distribuidorWeb);

        // 4. Feature Flags
        $config->modulo_pos_activo = $this->moduloPosActivo;
        $config->modulo_facturacion_fiscal_activo = $this->moduloFacturacionFiscalActivo;
        $config->modulo_inventario_activo = $this->moduloInventarioActivo;
        $config->modulo_contabilidad_activo = $this->moduloContabilidadActivo;
        $config->modulo_nomina_activo = $this->moduloNominaActivo;
        $config->modulo_bancos_activo = $this->moduloBancosActivo;
        $config->modulo_credito_activo = $this->moduloCreditoActivo;
        $config->modulo_boletos_activo = $this->moduloBoletosActivo;

        $config->save();

        Cache::forget('tamano_bd_hosting');

        BitacoraAuditoria::create([
            'usuario_id' => Auth::id(),
            'modulo' => 'SUPERADMIN',
            'accion' => 'ACTUALIZAR_LICENCIA',
            'tabla' => 'configuracion_sistema',
            'registro_id' => $config->id,
            'datos_nuevos' => [
                'limite_usuarios' => $this->limiteUsuarios,
                'tipo_licencia' => $this->tipoLicencia,
                'fecha_vencimiento' => $this->fechaVencimientoLicencia,
                'distribuidor' => $this->distribuidorNombre,
            ],
            'direccion_ip' => request()->ip(),
            'agente_usuario' => request()->userAgent(),
        ]);

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => 'Configuración de Distribuidor Master, límites de usuarios y módulos guardados con éxito.',
        ]);
    }

    /**
     * Generar Llave de Activación Criptográfica Oficial del Distribuidor
     */
    public function generarNuevaLlave(): void
    {
        $rif = $this->distribuidorRif ?: 'J-00000000-0';
        $vence = $this->fechaVencimientoLicencia ?: '2030-12-31';
        $this->llaveLicencia = ConfiguracionSistema::generarLlaveLicencia($rif, $vence, $this->limiteUsuarios);

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Nueva Llave Criptográfica generada: {$this->llaveLicencia}",
        ]);
    }

    /**
     * Extensión rápida de vigencia de la licencia
     */
    public function extenderLicencia(int $dias): void
    {
        if ($dias === 0) {
            $this->fechaVencimientoLicencia = null; // Vitalicia
            $this->tipoLicencia = 'VITALICIA';
            $mensaje = 'Licencia establecida como VITALICIA (Sin fecha de caducidad).';
        } else {
            $base = !empty($this->fechaVencimientoLicencia) && Carbon::parse($this->fechaVencimientoLicencia)->isFuture()
                ? Carbon::parse($this->fechaVencimientoLicencia)
                : now();
            $this->fechaVencimientoLicencia = $base->addDays($dias)->format('Y-m-d');
            $mensaje = "Licencia extendida por +{$dias} días (Vence el {$this->fechaVencimientoLicencia}).";
        }

        $this->guardarConfiguracionDistribuidor();

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => $mensaje,
        ]);
    }

    /**
     * Selección rápida de planes autorizados con límites de usuarios activos predefinidos:
     * Mono (5), Básico (10), Pyme (20), Comercial (30), Corporativo (50) e Ilimitado (0).
     */
    public function seleccionarPlan(string $plan): void
    {
        $plan = strtoupper(trim($plan));
        if (array_key_exists($plan, ConfiguracionSistema::PLANES_USUARIOS)) {
            $this->tipoLicencia = $plan;
            $this->limiteUsuarios = ConfiguracionSistema::PLANES_USUARIOS[$plan];

            $limiteTexto = $this->limiteUsuarios > 0 ? "{$this->limiteUsuarios} usuarios activos" : "usuarios ilimitados";
            $this->dispatch('alerta', [
                'tipo' => 'info',
                'mensaje' => "Plan {$plan} seleccionado ({$limiteTexto}). Recuerde guardar la configuración para emitir la licencia.",
            ]);
        }
    }

    /**
     * Limpieza y Optimización Integral de Caché y Rendimiento de Laravel
     */
    public function limpiarCacheSistema(): void
    {
        try {
            Artisan::call('cache:clear');
            Artisan::call('view:clear');
            Artisan::call('route:clear');
            Artisan::call('config:clear');

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => '✔ Caché de aplicación, rutas, vistas y configuración optimizadas y vaciadas con éxito.',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al limpiar caché: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Expulsar y cerrar forzosamente todas las sesiones de cajeros y administradores
     */
    public function desconectarTodasLasSesiones(): void
    {
        DB::table('sessions')->where('user_id', '!=', Auth::id())->delete();

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => 'Todas las sesiones activas de usuarios comerciales han sido cerradas forzosamente.',
        ]);
    }

    /**
     * Actualizar credenciales maestras de Usuario0
     */
    public function actualizarCredencialesUsuario0(): void
    {
        $this->validate([
            'emailUsuario0' => 'required|email',
            'nuevoPasswordUsuario0' => 'nullable|min:6',
        ]);

        $user = Auth::user();
        $user->email = trim($this->emailUsuario0);
        if (!empty($this->nuevoPasswordUsuario0)) {
            $user->password = Hash::make($this->nuevoPasswordUsuario0);
            $this->nuevoPasswordUsuario0 = '';
        }
        $user->save();

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => 'Credenciales maestras de Usuario0 actualizadas exitosamente.',
        ]);
    }

    /**
     * Ejecuta la auditoría integral de consistencia del ERP y despliega el reporte en pantalla
     */
    public function ejecutarAuditoriaIntegridad(): void
    {
        $reporte = [];
        $errores = 0;
        $advertencias = 0;

        // 0. Base de datos
        try {
            DB::connection()->getPdo();
            $driver = DB::connection()->getDriverName();
            $reporte[] = ['tipo' => 'success', 'titulo' => 'Base de Datos', 'mensaje' => "Conexión activa con motor {$driver}."];
        } catch (\Throwable $e) {
            $reporte[] = ['tipo' => 'error', 'titulo' => 'Base de Datos', 'mensaje' => 'Error de conexión: ' . $e->getMessage()];
            $errores++;
        }

        // 1. Usuario Maestro
        $usuarioMaestro = Usuario::where('email', 'Usuario0@usuario0.com')->first();
        if ($usuarioMaestro) {
            $reporte[] = ['tipo' => 'success', 'titulo' => 'Usuario Maestro', 'mensaje' => "Usuario 'Usuario0@usuario0.com' presente y activo."];
        } else {
            $reporte[] = ['tipo' => 'error', 'titulo' => 'Usuario Maestro', 'mensaje' => "Usuario 'Usuario0@usuario0.com' no encontrado."];
            $errores++;
        }

        // 2. Licencia
        $licenciaActiva = ConfiguracionSistema::estaActivo();
        if ($licenciaActiva) {
            $reporte[] = ['tipo' => 'success', 'titulo' => 'Licenciamiento', 'mensaje' => 'Sistema con licencia vigente y activo.'];
        } else {
            $reporte[] = ['tipo' => 'warning', 'titulo' => 'Licenciamiento', 'mensaje' => 'Licencia inactiva o sistema suspendido.'];
            $advertencias++;
        }

        // 3. Partida Doble en Comprobantes Contables
        if (Schema::hasTable('comprobantes_diario')) {
            $descuadrados = ComprobanteDiario::whereRaw('ABS(total_debe - total_haber) > 0.001')->count();
            if ($descuadrados === 0) {
                $totalAsientos = ComprobanteDiario::count();
                $reporte[] = ['tipo' => 'success', 'titulo' => 'Partida Doble Contable', 'mensaje' => "{$totalAsientos} comprobantes contables auditados: 100% cuadrados (Debe == Haber)."];
            } else {
                $reporte[] = ['tipo' => 'error', 'titulo' => 'Partida Doble Contable', 'mensaje' => "Se encontraron {$descuadrados} comprobantes contables descuadrados."];
                $errores++;
            }
        }

        // 4. Plan de Cuentas VEN-NIF
        if (Schema::hasTable('cuentas_contables')) {
            $codigosClave = ['1.1.01.01.001', '1.1.02.01.001', '1.1.03.01.001', '2.1.01.01.001', '4.2.01.01.001'];
            $existentes = CuentaContable::whereIn('codigo', $codigosClave)->count();
            $reporte[] = ['tipo' => 'success', 'titulo' => 'Plan de Cuentas VEN-NIF', 'mensaje' => "Cuentas estratégicas verificadas ({$existentes}/" . count($codigosClave) . ")."];
        }

        // 5. Inventario Depósitos
        if (Schema::hasTable('inventario_depositos')) {
            $stockNegativo = InventarioDeposito::where('stock_actual', '<', 0)->count();
            if ($stockNegativo === 0) {
                $reporte[] = ['tipo' => 'success', 'titulo' => 'Integridad de Stock', 'mensaje' => 'Cero existencias negativas en depósitos.'];
            } else {
                $reporte[] = ['tipo' => 'warning', 'titulo' => 'Integridad de Stock', 'mensaje' => "Existen {$stockNegativo} registros con existencia negativa en depósitos."];
                $advertencias++;
            }
        }

        $this->reporteAuditoria = [
            'fecha' => now()->format('d/m/Y H:i:s'),
            'errores' => $errores,
            'advertencias' => $advertencias,
            'detalles' => $reporte,
        ];
        $this->mostrarReporteAuditoria = true;

        $this->dispatch('alerta', [
            'tipo' => $errores > 0 ? 'error' : ($advertencias > 0 ? 'warning' : 'success'),
            'mensaje' => "Auditoría de integridad completada: {$errores} errores, {$advertencias} advertencias.",
        ]);
    }

    public function cerrarReporteAuditoria(): void
    {
        $this->mostrarReporteAuditoria = false;
    }

    public function render()
    {
        $totalUsuarios = Usuario::count();
        $usuariosComerciales = ConfiguracionSistema::totalUsuariosRegistrados();
        $totalCajas = 0;
        $totalDepositos = 0;
        $totalFacturas = 0;

        try {
            if (Schema::hasTable('cajas')) {
                $totalCajas = Caja::count();
            }
            if (Schema::hasTable('depositos')) {
                $totalDepositos = Deposito::count();
            }
            if (Schema::hasTable('facturas')) {
                $totalFacturas = Factura::count();
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error al obtener conteo de tablas en ConsolaSuperAdmin: ' . $e->getMessage());
        }

        $config = ConfiguracionSistema::obtener();
        $diasRestantes = $config->diasRestantes();

        return view('livewire.admin.consola-super-admin', [
            'infoBD' => ServicioBaseDatos::obtenerTamanoFormateado(),
            'totalUsuarios' => $totalUsuarios,
            'usuariosComerciales' => $usuariosComerciales,
            'usuariosActivos' => ConfiguracionSistema::totalUsuariosActivos(),
            'usuariosInactivos' => ConfiguracionSistema::totalUsuariosInactivos(),
            'usuariosEnfriamiento' => ConfiguracionSistema::totalUsuariosEnEnfriamiento(),
            'planesDisponibles' => ConfiguracionSistema::PLANES_USUARIOS,
            'totalCajas' => $totalCajas,
            'totalDepositos' => $totalDepositos,
            'totalFacturas' => $totalFacturas,
            'diasRestantes' => $diasRestantes,
            'porcentajeUsuarios' => ConfiguracionSistema::porcentajeUsoUsuarios(),
            'config' => $config,
        ]);
    }
}
