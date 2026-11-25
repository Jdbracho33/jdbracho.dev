<?php

namespace App\Livewire\Admin;

use App\Models\BoletoAereo;
use App\Models\Caja;
use App\Models\ComprobanteRetencion;
use App\Models\Deposito;
use App\Models\Empresa;
use App\Models\Factura;
use App\Models\PagoFactura;
use App\Models\Proveedor;
use App\Models\TasaCambio;
use App\Models\Usuario;
use App\Models\Vendedor;
use App\Services\ServicioFacturacion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GestionFacturas extends Component
{
    use WithPagination;

    // Selector de Pestaña Principal: Facturas, Retenciones, Boletos Aéreos
    public string $pestanaActiva = 'facturas'; // facturas, retenciones, boletos

    // Filtros de fecha y estado
    public string $filtroRapido = 'hoy'; // hoy, ayer, mes, todas, personalizado
    public string $fechaInicio = '';
    public string $fechaFin = '';
    public string $busqueda = '';
    public string $filtroEstado = 'TODAS'; // TODAS, PAGADA, ANULADA
    public ?int $filtroDepositoId = null;
    public ?int $filtroVendedorId = null;
    public ?int $filtroCajaId = null;

    // Factura seleccionada para visualización e impresión previa
    #[Locked]
    public ?int $facturaSeleccionadaId = null;
    public bool $mostrarModalVisualizar = false;

    // Modal Libro de Ventas Fiscal (SENIAT)
    public bool $mostrarModalLibroVentas = false;

    // Modal de Anulación de Factura / Nota de Crédito Fiscal
    public bool $mostrarModalAnulacion = false;
    #[Locked]
    public ?int $facturaParaAnularId = null;
    #[Locked]
    public string $facturaParaAnularNumero = '';
    #[Locked]
    public string $facturaParaAnularControl = '';
    #[Locked]
    public float $facturaParaAnularTotalBs = 0.00;
    #[Locked]
    public float $facturaParaAnularTotalUsd = 0.00;
    #[Locked]
    public string $facturaParaAnularCliente = '';
    public string $motivoAnulacion = '';
    public string $pinSupervisorAnulacion = '';

    // --- Módulo Especial: Comprobantes de Retención de IVA (14 caracteres) ---
    public bool $mostrarModalCrearRetencion = false;
    public bool $mostrarModalVerRetencion = false;
    #[Locked]
    public ?int $retencionSeleccionadaId = null;

    public ?int $retProveedorId = null;
    public string $retNumeroFactura = '';
    public string $retNumeroControl = '';
    public string $retFechaFactura = '';
    public float $retMontoTotal = 0.00;
    public float $retMontoExento = 0.00;
    public float $retBaseImponible = 0.00;
    public float $retAlicuota = 16.00;
    public float $retPorcentaje = 75.00; // 75% o 100%

    // --- Módulo Especial: Boletos Aéreos / Transporte (14 caracteres) ---
    public bool $mostrarModalCrearBoleto = false;
    public bool $mostrarModalVerBoleto = false;
    #[Locked]
    public ?int $boletoSeleccionadoId = null;

    public string $bolPrefijoAerolinea = '044'; // 3 dígitos
    public string $bolPasajeroNombre = '';
    public string $bolPasajeroDoc = '';
    public string $bolPasajeroNacionalidad = 'Venezolana';
    public string $bolPasajeroEmail = '';
    public string $bolPasajeroTel = '';
    public string $bolOrigen = 'Caracas - Maiquetía (CCS)';
    public string $bolDestino = 'Porlamar - Margarita (PMV)';
    public string $bolNumeroVuelo = 'V0-1020';
    public string $bolFechaVuelo = '';
    public string $bolClase = 'Económica';
    public float $bolTarifaBase = 0.00;
    public float $bolTasas = 0.00;
    public float $bolTasaCambio = 0.00;

    public function mount(): void
    {
        $usuario = Auth::user();
        if (!$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('ventas.revisar')) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        // Por defecto: Facturas realizadas en el día de hoy
        $this->fechaInicio = now()->toDateString();
        $this->fechaFin = now()->toDateString();
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroEstado(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroDepositoId(): void
    {
        $this->resetPage();
    }

    /**
     * Aplicar filtros rápidos de período
     */
    public function setFiltroRapido(string $filtro): void
    {
        $this->filtroRapido = $filtro;

        if ($filtro === 'hoy') {
            $this->fechaInicio = now()->toDateString();
            $this->fechaFin = now()->toDateString();
        } elseif ($filtro === 'ayer') {
            $this->fechaInicio = now()->subDay()->toDateString();
            $this->fechaFin = now()->subDay()->toDateString();
        } elseif ($filtro === 'mes') {
            $this->fechaInicio = now()->startOfMonth()->toDateString();
            $this->fechaFin = now()->toDateString();
        } elseif ($filtro === 'todas') {
            $this->fechaInicio = '';
            $this->fechaFin = '';
        }

        $this->resetPage();
    }

    /**
     * Abrir modal para previsualizar la factura completa antes de imprimirla
     */
    public function visualizarFactura(int $facturaId): void
    {
        $this->facturaSeleccionadaId = $facturaId;
        $this->mostrarModalVisualizar = true;
    }

    /**
     * Cerrar modal de visualización
     */
    public function cerrarVisualizacion(): void
    {
        $this->mostrarModalVisualizar = false;
        $this->facturaSeleccionadaId = null;
    }

    public function abrirLibroVentas(): void
    {
        $this->mostrarModalLibroVentas = true;
    }

    public function cerrarLibroVentas(): void
    {
        $this->mostrarModalLibroVentas = false;
    }

    /**
     * Abrir modal para anulación fiscal de una factura pagada y emisión de nota de crédito
     */
    public function abrirModalAnularFactura(int $facturaId): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->tienePermiso('ventas.auditar') && !$usuario->tienePermiso('ventas.modificar'))) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No posee los privilegios necesarios (ventas.auditar o ventas.modificar) para anular facturas.',
            ]);
            return;
        }

        $factura = Factura::with('cliente')->findOrFail($facturaId);

        if ($factura->estado !== 'PAGADA') {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => "La factura {$factura->numero_factura} no puede anularse porque se encuentra en estado '{$factura->estado}'. Solo se pueden anular facturas en estado PAGADA.",
            ]);
            return;
        }

        $this->facturaParaAnularId = $factura->id;
        $this->facturaParaAnularNumero = $factura->numero_factura;
        $this->facturaParaAnularControl = $factura->numero_control ?: 'S/N';
        $this->facturaParaAnularTotalBs = (float) $factura->total_neto_moneda_base;
        $this->facturaParaAnularTotalUsd = (float) $factura->total_neto_moneda_referencia;
        $this->facturaParaAnularCliente = $factura->cliente->nombre_razon_social ?? 'CONSUMIDOR FINAL';
        $this->motivoAnulacion = '';
        $this->pinSupervisorAnulacion = '';
        $this->resetErrorBag();

        $this->mostrarModalAnulacion = true;
    }

    /**
     * Cerrar modal de anulación
     */
    public function cerrarModalAnulacion(): void
    {
        $this->mostrarModalAnulacion = false;
        $this->facturaParaAnularId = null;
        $this->facturaParaAnularNumero = '';
        $this->facturaParaAnularControl = '';
        $this->facturaParaAnularTotalBs = 0.00;
        $this->facturaParaAnularTotalUsd = 0.00;
        $this->facturaParaAnularCliente = '';
        $this->motivoAnulacion = '';
        $this->pinSupervisorAnulacion = '';
        $this->resetErrorBag();
    }

    /**
     * Procesar la anulación formal bajo DB::transaction con emisión de Nota de Crédito SENIAT
     */
    public function procesarAnulacionFactura(ServicioFacturacion $servicioFacturacion): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->tienePermiso('ventas.auditar') && !$usuario->tienePermiso('ventas.modificar'))) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Operación rechazada: se requieren permisos de auditoría o modificación de ventas.',
            ]);
            return;
        }

        $this->validate([
            'motivoAnulacion' => 'required|string|min:10|max:500',
            'pinSupervisorAnulacion' => 'required|string',
        ], [
            'motivoAnulacion.required' => 'Debe ingresar el motivo fiscal explícito de la anulación.',
            'motivoAnulacion.min' => 'El motivo fiscal debe contener al menos 10 caracteres de justificación.',
            'pinSupervisorAnulacion.required' => 'Debe ingresar la contraseña o PIN de autorización del supervisor.',
        ]);

        // Verificar credenciales del supervisor (Super Administrador o Administrador)
        $supervisor = null;
        if ($usuario->esSuperAdmin() || $usuario->tieneRol('Administrador')) {
            if ((!empty($usuario->pin_autorizacion) && $usuario->verificarPinAutorizacion($this->pinSupervisorAnulacion))
                || Hash::check($this->pinSupervisorAnulacion, $usuario->password)) {
                $supervisor = $usuario;
            }
        }

        if (!$supervisor) {
            $supervisores = Usuario::where('activo', true)
                ->where(function ($q) {
                    $q->whereHas('roles', fn ($r) => $r->whereIn('nombre', ['Super Administrador', 'Administrador']));
                })
                ->get();

            foreach ($supervisores as $u) {
                if (!empty($u->pin_autorizacion) && $u->verificarPinAutorizacion($this->pinSupervisorAnulacion)) {
                    $supervisor = $u;
                    break;
                }
                if (Hash::check($this->pinSupervisorAnulacion, $u->password)) {
                    $supervisor = $u;
                    break;
                }
            }
        }

        if (!$supervisor) {
            $this->addError('pinSupervisorAnulacion', 'PIN o contraseña de supervisor inválida o sin privilegios de administración.');
            return;
        }

        try {
            $facturaAnular = Factura::findOrFail($this->facturaParaAnularId);
            $numeroAnulada = $facturaAnular->numero_factura;

            $notaCredito = $servicioFacturacion->anularFactura(
                $facturaAnular->id,
                trim($this->motivoAnulacion),
                $supervisor->id ?? $usuario->id
            );

            $this->cerrarModalAnulacion();

            if ($this->mostrarModalVisualizar) {
                $this->mostrarModalVisualizar = false;
                $this->facturaSeleccionadaId = null;
            }

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Factura {$numeroAnulada} anulada exitosamente. Se emitió la Nota de Crédito N° {$notaCredito->numero_factura} y se reintegró el inventario a Kárdex.",
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al anular la factura: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Invoca el modal desacoplado de autorización en caliente por supervisor
     */
    public function solicitarAutorizacionAnulacion(?int $facturaId = null): void
    {
        $id = $facturaId ?: $this->facturaParaAnularId;
        if (!$id) {
            return;
        }

        $factura = Factura::findOrFail($id);
        $motivo = trim($this->motivoAnulacion) ?: "Anulación de factura fiscal #{$factura->numero_factura}";

        $this->dispatch(
            'solicitar-autorizacion-supervisor',
            accion: 'ANULAR_FACTURA',
            motivo: $motivo,
            eventoExito: 'autorizacionAnulacionSupervisorConcedida',
            parametrosCallback: ['facturaId' => $factura->id, 'motivo' => $motivo],
            titulo: "Autorización de Supervisor: Anular Factura #{$factura->numero_factura}"
        );
    }

    /**
     * Listener invocado tras aprobación exitosa del modal de supervisor
     */
    #[On('autorizacionAnulacionSupervisorConcedida')]
    public function autorizacionAnulacionSupervisorConcedida(array $datos, ServicioFacturacion $servicioFacturacion): void
    {
        $facturaId = $datos['facturaId'] ?? $datos['id'] ?? $this->facturaParaAnularId;
        $supervisorId = $datos['supervisor_id'] ?? Auth::id();
        $motivo = $datos['motivo'] ?? $this->motivoAnulacion ?: 'Anulación autorizada por supervisor';

        if (!$facturaId) {
            return;
        }

        try {
            $factura = Factura::findOrFail($facturaId);
            $numeroAnulada = $factura->numero_factura;

            $notaCredito = $servicioFacturacion->anularFactura(
                $factura->id,
                $motivo,
                $supervisorId
            );

            $this->cerrarModalAnulacion();

            if ($this->mostrarModalVisualizar) {
                $this->mostrarModalVisualizar = false;
                $this->facturaSeleccionadaId = null;
            }

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Factura {$numeroAnulada} anulada exitosamente mediante autorización de supervisor (Nota de Crédito #{$notaCredito->numero_factura}).",
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al anular la factura con autorización: ' . $e->getMessage(),
            ]);
        }
    }

    public function cambiarPestana(string $pestana): void
    {
        $this->pestanaActiva = $pestana;
        $this->resetPage();
    }

    // --- ACCIONES DE COMPROBANTES DE RETENCIÓN DE IVA ---

    public function abrirModalCrearRetencion(): void
    {
        ComprobanteRetencion::asegurarTablaExiste();

        $this->retProveedorId = Proveedor::first()?->id;
        $this->retNumeroFactura = 'FAC-' . rand(10000, 99999);
        $this->retNumeroControl = '00-' . rand(10000, 99999);
        $this->retFechaFactura = now()->toDateString();
        $this->retMontoExento = 0.00;
        $this->retBaseImponible = 1000.00;
        $this->retAlicuota = 16.00;
        $this->retPorcentaje = 75.00;
        $this->recalcularTotalesRetencion();

        $this->mostrarModalCrearRetencion = true;
    }

    public function recalcularTotalesRetencion(): void
    {
        $iva = round(($this->retBaseImponible * $this->retAlicuota) / 100, 2);
        $this->retMontoTotal = round($this->retMontoExento + $this->retBaseImponible + $iva, 2);
    }

    public function updatedRetBaseImponible(): void
    {
        $this->recalcularTotalesRetencion();
    }

    public function updatedRetMontoExento(): void
    {
        $this->recalcularTotalesRetencion();
    }

    public function updatedRetAlicuota(): void
    {
        $this->recalcularTotalesRetencion();
    }

    public function guardarRetencion(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('ventas.modificar') && !$usuario->tienePermiso('ventas.auditar'))) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No posee autorización para emitir comprobantes de retención.',
            ]);
            return;
        }

        ComprobanteRetencion::asegurarTablaExiste();

        $this->validate([
            'retProveedorId' => 'required|exists:proveedores,id',
            'retNumeroFactura' => 'required|string|max:50',
            'retNumeroControl' => 'required|string|max:50',
            'retFechaFactura' => 'required|date',
            'retBaseImponible' => 'required|numeric|min:0',
            'retPorcentaje' => 'required|numeric|in:75,100',
        ]);

        $proveedor = Proveedor::findOrFail($this->retProveedorId);
        if (empty($proveedor->email)) {
            $proveedor->email = 'contacto@proveedor.com';
            $proveedor->save();
        }

        $numeroComprobante = ComprobanteRetencion::generarNumeroComprobante();
        $periodoFiscal = now()->format('Y-m');

        $ivaCausado = round(($this->retBaseImponible * $this->retAlicuota) / 100, 2);
        $montoRetenido = round(($ivaCausado * $this->retPorcentaje) / 100, 2);

        $retencion = ComprobanteRetencion::create([
            'numero_comprobante' => $numeroComprobante,
            'periodo_fiscal' => $periodoFiscal,
            'fecha_emision' => now(),
            'proveedor_id' => $proveedor->id,
            'proveedor_rif' => $proveedor->tipo_documento . '-' . $proveedor->numero_documento,
            'proveedor_nombre' => $proveedor->nombre_razon_social,
            'proveedor_direccion' => $proveedor->direccion ?: 'Domicilio Fiscal Registrado',
            'proveedor_email' => $proveedor->email,
            'numero_factura_afectada' => $this->retNumeroFactura,
            'numero_control_afectada' => $this->retNumeroControl,
            'fecha_factura_afectada' => $this->retFechaFactura,
            'monto_total_factura' => $this->retMontoTotal,
            'monto_exento' => $this->retMontoExento,
            'base_imponible' => $this->retBaseImponible,
            'alicuota_iva' => $this->retAlicuota,
            'impuesto_iva' => $ivaCausado,
            'porcentaje_retencion' => $this->retPorcentaje,
            'monto_retenido' => $montoRetenido,
            'estado' => 'EMITIDO',
            'usuario_id' => Auth::id(),
        ]);

        $this->mostrarModalCrearRetencion = false;
        $this->retencionSeleccionadaId = $retencion->id;
        $this->mostrarModalVerRetencion = true;

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "¡Comprobante de Retención N° {$numeroComprobante} emitido con éxito!",
        ]);
    }

    public function verRetencion(int $id): void
    {
        $this->retencionSeleccionadaId = $id;
        $this->mostrarModalVerRetencion = true;
    }

    public function cerrarModalRetencion(): void
    {
        $this->mostrarModalCrearRetencion = false;
        $this->mostrarModalVerRetencion = false;
        $this->retencionSeleccionadaId = null;
    }

    // --- ACCIONES DE BOLETOS AÉREOS / TRANSPORTE ---

    protected function verificarModuloBoletosActivo(): void
    {
        if (!\App\Models\ConfiguracionSistema::moduloHabilitado('boletos')) {
            abort(403, 'El módulo de boletos aéreos y transporte no está habilitado en su licencia actual.');
        }
    }

    public function abrirModalCrearBoleto(): void
    {
        $this->verificarModuloBoletosActivo();
        BoletoAereo::asegurarTablaExiste();

        $this->bolPrefijoAerolinea = '044';
        $this->bolPasajeroNombre = '';
        $this->bolPasajeroDoc = 'V-' . rand(15000000, 32000000);
        $this->bolPasajeroNacionalidad = 'Venezolana';
        $this->bolPasajeroEmail = '';
        $this->bolPasajeroTel = '(0414) 555-1234';
        $this->bolOrigen = 'Caracas - Maiquetía (CCS)';
        $this->bolDestino = 'Porlamar - Margarita (PMV)';
        $this->bolNumeroVuelo = 'V0-' . rand(1000, 9999);
        $this->bolFechaVuelo = now()->addDays(3)->format('Y-m-d\TH:i');
        $this->bolClase = 'Económica';
        $this->bolTarifaBase = 120.00;
        $this->bolTasas = 25.00;
        $this->bolTasaCambio = TasaCambio::obtenerTasaOficial('USD', 'VES');

        $this->mostrarModalCrearBoleto = true;
    }

    public function guardarBoleto(): void
    {
        $this->verificarModuloBoletosActivo();
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('ventas.modificar') && !$usuario->tienePermiso('ventas.auditar'))) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No posee autorización para emitir boletos aéreos o de transporte.',
            ]);
            return;
        }

        BoletoAereo::asegurarTablaExiste();

        $this->validate([
            'bolPasajeroNombre' => 'required|string|min:3|max:150',
            'bolPasajeroDoc' => 'required|string|max:30',
            'bolPasajeroEmail' => 'required|email|max:150',
            'bolOrigen' => 'required|string|max:100',
            'bolDestino' => 'required|string|max:100',
            'bolNumeroVuelo' => 'required|string|max:30',
            'bolFechaVuelo' => 'required',
            'bolTarifaBase' => 'required|numeric|min:0',
        ]);

        $numeroBoleto = BoletoAereo::generarNumeroBoleto($this->bolPrefijoAerolinea);
        $codigoOperacion = 'OP-AIR-' . strtoupper(substr(hash('crc32b', $numeroBoleto . '-' . now()), 0, 8));

        $tasa = $this->bolTasaCambio ?: TasaCambio::obtenerTasaOficial('USD', 'VES');
        $tarifaBaseBs = round($this->bolTarifaBase * $tasa, 2);
        $tasasBs = round($this->bolTasas * $tasa, 2);
        $ivaBs = round(($tarifaBaseBs * 16) / 100, 2);
        $totalBs = round($tarifaBaseBs + $tasasBs + $ivaBs, 2);
        $totalUsd = round($totalBs / $tasa, 2);

        $empresa = Empresa::obtenerDatos();

        $boleto = BoletoAereo::create([
            'numero_boleto' => $numeroBoleto,
            'codigo_operacion' => $codigoOperacion,
            'aerolinea_nombre' => $empresa->nombre_razon_social,
            'aerolinea_rif' => $empresa->identificacion_fiscal,
            'aerolinea_domicilio' => $empresa->direccion,
            'aerolinea_email' => $empresa->email,
            'fecha_hora_emision' => now(),
            'pasajero_nombre' => strtoupper(trim($this->bolPasajeroNombre)),
            'pasajero_documento' => strtoupper(trim($this->bolPasajeroDoc)),
            'pasajero_nacionalidad' => $this->bolPasajeroNacionalidad,
            'pasajero_email' => trim($this->bolPasajeroEmail),
            'pasajero_telefono' => $this->bolPasajeroTel,
            'origen' => $this->bolOrigen,
            'destino' => $this->bolDestino,
            'numero_vuelo' => strtoupper(trim($this->bolNumeroVuelo)),
            'fecha_hora_vuelo' => $this->bolFechaVuelo,
            'clase' => $this->bolClase,
            'tarifa_base' => $tarifaBaseBs,
            'tasas_aeroportuarias' => $tasasBs,
            'impuesto_iva' => $ivaBs,
            'total_bolivares' => $totalBs,
            'total_divisas' => $totalUsd,
            'tasa_cambio' => $tasa,
            'estado' => 'EMITIDO',
            'usuario_id' => Auth::id(),
        ]);

        $this->mostrarModalCrearBoleto = false;
        $this->boletoSeleccionadoId = $boleto->id;
        $this->mostrarModalVerBoleto = true;

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "¡Boleto Aéreo N° {$numeroBoleto} emitido con éxito!",
        ]);
    }

    public function verBoleto(int $id): void
    {
        $this->verificarModuloBoletosActivo();
        $this->boletoSeleccionadoId = $id;
        $this->mostrarModalVerBoleto = true;
    }

    public function cerrarModalBoleto(): void
    {
        $this->mostrarModalCrearBoleto = false;
        $this->mostrarModalVerBoleto = false;
        $this->boletoSeleccionadoId = null;
    }

    public function render()
    {
        // 1. Construir consulta con filtros aplicados y proyecciones explícitas
        $relaciones = [
            'cliente:id,nombre_razon_social,numero_documento,tipo_documento',
            'deposito:id,nombre',
            'usuario:id,nombre',
            'pagos:id,factura_id,metodo_pago_id,moneda_id,monto_en_moneda,monto_equivalente_base,referencia_operacion',
            'pagos.metodoPago:id,nombre',
            'detalles:id,factura_id,producto_id,unidad_medida_id,cantidad,precio_unitario_moneda_base,alicuota_iva,total',
            'detalles.producto:id,nombre,codigo_interno',
        ];
        try {
            if (Schema::hasTable('vendedores')) {
                $relaciones[] = 'vendedor:id,nombre';
            }
            if (Schema::hasTable('cajas')) {
                $relaciones[] = 'caja:id,nombre';
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        $query = Factura::select([
                'id', 'numero_factura', 'numero_control_fiscal', 'tipo_documento', 
                'cliente_id', 'vendedor_id', 'deposito_id', 'caja_id', 'moneda_id', 
                'tasa_cambio', 'fecha_emision', 'subtotal_neto', 'monto_exento', 
                'base_imponible_general', 'impuesto_general', 'total_neto_moneda_base', 
                'total_neto_moneda_referencia', 'estado', 'estado_id', 'condicion_pago_id', 
                'usuario_id', 'created_at'
            ])
            ->with($relaciones)
            ->latest('id');

        if (!empty($this->fechaInicio)) {
            $query->whereDate('fecha_emision', '>=', $this->fechaInicio);
        }
        if (!empty($this->fechaFin)) {
            $query->whereDate('fecha_emision', '<=', $this->fechaFin);
        }

        if ($this->filtroEstado !== 'TODAS') {
            $query->where('estado', $this->filtroEstado);
        }

        if (!empty($this->filtroDepositoId)) {
            $query->where('deposito_id', $this->filtroDepositoId);
        }

        try {
            if (!empty($this->filtroVendedorId) && Schema::hasColumn('facturas', 'vendedor_id')) {
                $query->where('vendedor_id', $this->filtroVendedorId);
            }
            if (!empty($this->filtroCajaId) && Schema::hasColumn('facturas', 'caja_id')) {
                $query->where('caja_id', $this->filtroCajaId);
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        if (trim($this->busqueda) !== '') {
            $busc = trim($this->busqueda);
            $query->where(function ($q) use ($busc) {
                $q->whereLike('numero_factura', "%{$busc}%", caseSensitive: false)
                  ->orWhereLike('numero_control_fiscal', "%{$busc}%", caseSensitive: false)
                  ->orWhereHas('cliente', function ($c) use ($busc) {
                      $c->whereLike('nombre_razon_social', "%{$busc}%", caseSensitive: false)
                        ->orWhereLike('numero_documento', "%{$busc}%", caseSensitive: false);
                  });

                try {
                    if (Schema::hasColumn('facturas', 'vendedor_nombre')) {
                        $q->orWhereLike('vendedor_nombre', "%{$busc}%", caseSensitive: false);
                    }
                    if (Schema::hasColumn('facturas', 'caja_nombre')) {
                        $q->orWhereLike('caja_nombre', "%{$busc}%", caseSensitive: false);
                    }
                } catch (\Throwable $e) {
                    // Tolerante
                }
            });
        }

        // 2. Facturas paginadas para la tabla
        $facturas = $query->paginate(15);

        // 3. Totales / Estadísticas del período seleccionado
        $statsQuery = Factura::query();
        if (!empty($this->fechaInicio)) {
            $statsQuery->whereDate('fecha_emision', '>=', $this->fechaInicio);
        }
        if (!empty($this->fechaFin)) {
            $statsQuery->whereDate('fecha_emision', '<=', $this->fechaFin);
        }
        if (!empty($this->filtroDepositoId)) {
            $statsQuery->where('deposito_id', $this->filtroDepositoId);
        }
        try {
            if (!empty($this->filtroVendedorId) && Schema::hasColumn('facturas', 'vendedor_id')) {
                $statsQuery->where('vendedor_id', $this->filtroVendedorId);
            }
            if (!empty($this->filtroCajaId) && Schema::hasColumn('facturas', 'caja_id')) {
                $statsQuery->where('caja_id', $this->filtroCajaId);
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        $totalFacturasPeriodo = (clone $statsQuery)->count();
        $totalBasePeriodo = (float) (clone $statsQuery)->where('estado', 'PAGADA')->sum('total_neto_moneda_base');
        $totalRefPeriodo = (float) (clone $statsQuery)->where('estado', 'PAGADA')->sum('total_neto_moneda_referencia');
        $totalExentoPeriodo = (float) (clone $statsQuery)->where('estado', 'PAGADA')->sum('monto_exento');
        $totalIvaPeriodo = (float) (clone $statsQuery)->where('estado', 'PAGADA')->sum('impuesto_general') +
                           (float) (clone $statsQuery)->where('estado', 'PAGADA')->sum('impuesto_reducido');

        // 4. Factura cargada en el modal de visualización
        $facturaSeleccionada = null;
        if ($this->facturaSeleccionadaId) {
            $relacionesSel = [
                'cliente',
                'deposito',
                'moneda',
                'usuario',
                'detalles.producto.unidadMedida',
                'detalles.presentacion',
                'pagos.metodoPago.moneda',
                'comprobanteDiario',
            ];
            try {
                if (Schema::hasTable('vendedores')) {
                    $relacionesSel[] = 'vendedor';
                }
                if (Schema::hasTable('cajas')) {
                    $relacionesSel[] = 'caja';
                }
            } catch (\Throwable $e) {
                // Tolerante
            }

            $facturaSeleccionada = Factura::with($relacionesSel)->find($this->facturaSeleccionadaId);
        }

        // 5. Conciliación y arqueo por Cuenta Bancaria / Método de Cobro
        $conciliacionPagos = PagoFactura::with(['metodoPago.moneda', 'moneda'])
            ->whereHas('factura', function ($q) {
                if (!empty($this->fechaInicio)) {
                    $q->whereDate('fecha_emision', '>=', $this->fechaInicio);
                }
                if (!empty($this->fechaFin)) {
                    $q->whereDate('fecha_emision', '<=', $this->fechaFin);
                }
                if (!empty($this->filtroDepositoId)) {
                    $q->where('deposito_id', $this->filtroDepositoId);
                }
                try {
                    if (!empty($this->filtroVendedorId) && Schema::hasColumn('facturas', 'vendedor_id')) {
                        $q->where('vendedor_id', $this->filtroVendedorId);
                    }
                    if (!empty($this->filtroCajaId) && Schema::hasColumn('facturas', 'caja_id')) {
                        $q->where('caja_id', $this->filtroCajaId);
                    }
                } catch (\Throwable $e) {
                    // Tolerante
                }
                $q->where('estado', 'PAGADA');
            })
            ->selectRaw('metodo_pago_id, moneda_id, SUM(monto_en_moneda) as total_moneda, SUM(monto_equivalente_base) as total_base, COUNT(*) as cantidad_transacciones')
            ->groupBy('metodo_pago_id', 'moneda_id')
            ->get();

        $facturasLibro = collect();
        if ($this->mostrarModalLibroVentas) {
            $facturasLibro = (clone $query)->orderBy('numero_factura')->get();
        }

        $vendedores = collect();
        $cajas = collect();
        try {
            if (Schema::hasTable('vendedores')) {
                $vendedores = Vendedor::select(['id', 'nombre', 'codigo', 'activo'])->where('activo', true)->orderBy('nombre')->get();
            }
            if (Schema::hasTable('cajas')) {
                $cajas = Caja::select(['id', 'nombre', 'codigo', 'activa'])->where('activa', true)->orderBy('nombre')->get();
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        // 6. Consultas para Documentos Especiales (Retenciones y Boletos)
        ComprobanteRetencion::asegurarTablaExiste();
        BoletoAereo::asegurarTablaExiste();

        $queryRetenciones = ComprobanteRetencion::with('proveedor:id,nombre_razon_social,numero_documento')->latest('id');
        if (!empty($this->busqueda)) {
            $b = trim($this->busqueda);
            $queryRetenciones->where(function($q) use ($b) {
                $q->whereLike('numero_comprobante', "%{$b}%", caseSensitive: false)
                  ->orWhereLike('numero_factura_afectada', "%{$b}%", caseSensitive: false)
                  ->orWhereLike('proveedor_nombre', "%{$b}%", caseSensitive: false)
                  ->orWhereLike('proveedor_rif', "%{$b}%", caseSensitive: false);
            });
        }
        $comprobantesRetencion = $queryRetenciones->paginate(15, ['*'], 'pag_ret');

        $retencionSeleccionada = null;
        if ($this->retencionSeleccionadaId) {
            $retencionSeleccionada = ComprobanteRetencion::with(['proveedor:id,nombre_razon_social,numero_documento', 'usuario:id,nombre'])->find($this->retencionSeleccionadaId);
        }

        $queryBoletos = BoletoAereo::latest('id');
        if (!empty($this->busqueda)) {
            $b = trim($this->busqueda);
            $queryBoletos->where(function($q) use ($b) {
                $q->whereLike('numero_boleto', "%{$b}%", caseSensitive: false)
                  ->orWhereLike('pasajero_nombre', "%{$b}%", caseSensitive: false)
                  ->orWhereLike('pasajero_documento', "%{$b}%", caseSensitive: false)
                  ->orWhereLike('numero_vuelo', "%{$b}%", caseSensitive: false);
            });
        }
        $boletosAereos = $queryBoletos->paginate(15, ['*'], 'pag_bol');

        $boletoSeleccionado = null;
        if ($this->boletoSeleccionadoId) {
            $boletoSeleccionado = BoletoAereo::with('usuario:id,nombre')->find($this->boletoSeleccionadoId);
        }

        $proveedores = collect();
        try {
            $proveedores = Proveedor::select(['id', 'nombre_razon_social', 'numero_documento', 'activo'])->where('activo', true)->orderBy('nombre_razon_social')->get();
        } catch (\Throwable $e) {
            Log::warning('Error al cargar proveedores en GestionFacturas: ' . $e->getMessage());
        }

        return view('livewire.admin.gestion-facturas', [
            'facturas' => $facturas,
            'facturaSeleccionada' => $facturaSeleccionada,
            'depositos' => Deposito::select(['id', 'nombre', 'codigo', 'es_principal', 'activo'])->where('activo', true)->orderBy('nombre')->get(),
            'vendedores' => $vendedores,
            'cajas' => $cajas,
            'totalFacturasPeriodo' => $totalFacturasPeriodo,
            'totalBasePeriodo' => $totalBasePeriodo,
            'totalRefPeriodo' => $totalRefPeriodo,
            'totalExentoPeriodo' => $totalExentoPeriodo,
            'totalIvaPeriodo' => $totalIvaPeriodo,
            'conciliacionPagos' => $conciliacionPagos,
            'empresa' => Empresa::obtenerDatos(),
            'facturasLibro' => $facturasLibro,
            'comprobantesRetencion' => $comprobantesRetencion,
            'retencionSeleccionada' => $retencionSeleccionada,
            'boletosAereos' => $boletosAereos,
            'boletoSeleccionado' => $boletoSeleccionado,
            'proveedores' => $proveedores,
        ]);
    }
}
