<?php

namespace App\Livewire\Admin;

use App\Models\Compra;
use App\Models\CuentaPorPagar;
use App\Models\Deposito;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\ServicioCompras;
use Exception;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GestionCompras extends Component
{
    use WithPagination;

    public string $pestanaActiva = 'facturas'; // 'facturas', 'nueva', 'cxp'

    // Filtros
    public string $busqueda = '';
    public ?int $filtroProveedorId = null;
    public string $filtroEstado = '';

    // Formulario de Nueva Compra
    public ?int $proveedor_id = null;
    public string $numero_factura_proveedor = '';
    public string $numero_control_proveedor = '';
    public int $deposito_id = 1;
    public int $moneda_id = 1;
    public float $tasa_cambio = 36.50;
    public string $fecha_emision = '';
    public string $fecha_registro = '';
    public string $condicion_pago = 'CONTADO'; // 'CONTADO' o 'CREDITO'
    public int $dias_credito = 15;

    public array $items = [];

    // Modal de Abono a Proveedor (CxP)
    public bool $mostrarModalAbono = false;
    #[Locked]
    public ?int $cxpSeleccionadaId = null;
    public float $montoAbono = 0.0;
    public int $metodoPagoAbonoId = 1;
    public string $referenciaAbono = '';
    public string $monedaAbono = 'BS';
    public ?string $notasAbono = null;

    protected function rules(): array
    {
        return [
            'proveedor_id' => 'required|exists:proveedores,id',
            'numero_factura_proveedor' => 'required|string|max:50',
            'numero_control_proveedor' => 'nullable|string|max:50',
            'deposito_id' => 'required|exists:depositos,id',
            'moneda_id' => 'required|exists:monedas,id',
            'tasa_cambio' => 'required|numeric|min:0.0001',
            'fecha_emision' => 'required|date',
            'condicion_pago' => 'required|in:CONTADO,CREDITO',
            'dias_credito' => 'required_if:condicion_pago,CREDITO|integer|min:0',
            'items' => 'required|array|min:1',
            'items.*.producto_id' => 'required|exists:productos,id',
            'items.*.cantidad' => 'required|numeric|min:0.0001',
            'items.*.precio_unitario' => 'required|numeric|min:0',
            'items.*.alicuota_iva' => 'required|numeric|min:0|max:100',
        ];
    }

    public function mount(): void
    {
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('compras.revisar')) {
            $this->redirectRoute('pos', navigate: true);
        }

        $this->fecha_emision = now()->toDateString();
        $this->fecha_registro = now()->toDateString();

        $monedaRef = Moneda::where('es_moneda_base', false)->where('activo', true)->first();
        if ($monedaRef && $monedaRef->tasa_cambio > 0) {
            $this->tasa_cambio = (float) $monedaRef->tasa_cambio;
        }

        $depPrincipal = Deposito::where('es_principal', true)->first() ?? Deposito::first();
        if ($depPrincipal) {
            $this->deposito_id = $depPrincipal->id;
        }

        $primerMetodo = MetodoPago::where('activo', true)->first();
        if ($primerMetodo) {
            $this->metodoPagoAbonoId = $primerMetodo->id;
        }

        $this->iniciarItems();
    }

    public function cambiarPestana(string $pestana): void
    {
        $this->pestanaActiva = in_array($pestana, ['facturas', 'nueva', 'cxp']) ? $pestana : 'facturas';
        $this->resetPage();
    }

    public function iniciarItems(): void
    {
        if (empty($this->items)) {
            $primerProducto = Producto::where('activo', true)->first();
            $this->items = [
                [
                    'producto_id' => $primerProducto?->id ?? 1,
                    'cantidad' => 1.0,
                    'precio_unitario' => (float) ($primerProducto?->costo_promedio ?? 10.0),
                    'alicuota_iva' => 16.0,
                    'numero_lote' => '',
                    'fecha_vencimiento' => '',
                    'seriales' => '',
                ],
            ];
        }
    }

    public function agregarItem(): void
    {
        $primerProducto = Producto::where('activo', true)->first();
        $this->items[] = [
            'producto_id' => $primerProducto?->id ?? 1,
            'cantidad' => 1.0,
            'precio_unitario' => (float) ($primerProducto?->costo_promedio ?? 10.0),
            'alicuota_iva' => 16.0,
            'numero_lote' => '',
            'fecha_vencimiento' => '',
            'seriales' => '',
        ];
    }

    public function eliminarItem(int $index): void
    {
        if (count($this->items) > 1) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function updatedProveedorId($value): void
    {
        if ($value) {
            $prov = Proveedor::find($value);
            if ($prov) {
                $this->dias_credito = (int) $prov->dias_credito;
            }
        }
    }

    public function getTotalesCompraProperty(): array
    {
        $subtotal = 0.00;
        $iva = 0.00;

        foreach ($this->items as $item) {
            $cant = (float) ($item['cantidad'] ?? 0);
            $pu = (float) ($item['precio_unitario'] ?? 0);
            $alicuota = (float) ($item['alicuota_iva'] ?? 16);

            $lineaSub = round($cant * $pu, 2);
            $lineaIva = round($lineaSub * ($alicuota / 100), 2);

            $subtotal += $lineaSub;
            $iva += $lineaIva;
        }

        $totalBs = round($subtotal + $iva, 2);
        $tasa = max(0.0001, (float) $this->tasa_cambio);
        $totalUsd = round($totalBs / $tasa, 2);

        return [
            'subtotal' => round($subtotal, 2),
            'iva' => round($iva, 2),
            'total_bs' => $totalBs,
            'total_usd' => $totalUsd,
        ];
    }

    public function procesarCompra(ServicioCompras $servicioCompras): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('compras.crear') && !$usuario->tienePermiso('compras.modificar'))) {
            abort(403, 'No posee autorización para registrar facturas de compra.');
        }

        $this->validate();

        try {
            $datosCompra = [
                'proveedor_id' => $this->proveedor_id,
                'numero_factura_proveedor' => trim($this->numero_factura_proveedor),
                'numero_control_proveedor' => trim($this->numero_control_proveedor) ?: null,
                'deposito_id' => $this->deposito_id,
                'moneda_id' => $this->moneda_id,
                'tasa_cambio' => $this->tasa_cambio,
                'fecha_emision' => $this->fecha_emision,
                'fecha_registro' => $this->fecha_registro,
                'condicion_pago' => $this->condicion_pago,
                'dias_credito' => $this->dias_credito,
            ];

            $compra = $servicioCompras->procesarFacturaCompra($datosCompra, $this->items, Auth::id());

            $this->reset([
                'numero_factura_proveedor',
                'numero_control_proveedor',
            ]);
            $this->items = [];
            $this->iniciarItems();
            $this->pestanaActiva = 'facturas';

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "¡Factura de compra #{$compra->numero_factura_proveedor} procesada y asentada exitosamente!",
            ]);
        } catch (Exception $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al procesar la compra: ' . $e->getMessage(),
            ]);
        }
    }

    public function abrirModalAbono(int $cxpId): void
    {
        $cxp = CuentaPorPagar::findOrFail($cxpId);
        $this->cxpSeleccionadaId = $cxp->id;
        $this->montoAbono = (float) $cxp->monto_restante;
        $this->referenciaAbono = '';
        $this->monedaAbono = 'BS';
        $this->notasAbono = null;
        $this->mostrarModalAbono = true;
    }

    public function procesarAbono(ServicioCompras $servicioCompras): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('compras.modificar') && !$usuario->tienePermiso('compras.revisar'))) {
            abort(403, 'No posee autorización para registrar abonos a proveedores.');
        }

        $this->validate([
            'cxpSeleccionadaId' => 'required|exists:cuentas_por_pagar,id',
            'montoAbono' => 'required|numeric|min:0.01',
            'metodoPagoAbonoId' => 'required|exists:metodos_pago,id',
            'referenciaAbono' => 'nullable|string|max:80',
        ]);

        try {
            $servicioCompras->registrarAbonoProveedor(
                $this->cxpSeleccionadaId,
                $this->montoAbono,
                $this->metodoPagoAbonoId,
                $this->referenciaAbono ?: 'PAGO-DIRECTO',
                Auth::id(),
                $this->notasAbono,
                $this->monedaAbono,
                $this->tasa_cambio
            );

            $this->mostrarModalAbono = false;
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => 'Abono a cuenta por pagar procesado correctamente.',
            ]);
        } catch (Exception $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al registrar abono: ' . $e->getMessage(),
            ]);
        }
    }

    public function render()
    {
        // 1. Facturas de Compra con proyecciones explícitas
        $queryCompras = Compra::select([
                'id', 'numero_factura_proveedor', 'numero_control_proveedor', 
                'proveedor_id', 'deposito_id', 'moneda_id', 'tasa_cambio', 
                'fecha_emision', 'fecha_registro', 'subtotal_neto', 'monto_exento', 
                'base_imponible_general', 'impuesto_general', 'total_neto_moneda_base', 
                'total_neto_moneda_referencia', 'estado', 'estado_id', 'usuario_id'
            ])
            ->with([
                'proveedor:id,nombre_razon_social,numero_documento',
                'deposito:id,nombre',
                'usuario:id,nombre',
            ]);
        if ($this->filtroProveedorId) {
            $queryCompras->where('proveedor_id', $this->filtroProveedorId);
        }
        if ($this->filtroEstado) {
            $queryCompras->where('estado', $this->filtroEstado);
        }
        if (trim($this->busqueda) !== '') {
            $term = '%' . trim($this->busqueda) . '%';
            $queryCompras->where(function ($q) use ($term) {
                $q->whereLike('numero_factura_proveedor', $term, caseSensitive: false)
                  ->orWhereLike('numero_control_proveedor', $term, caseSensitive: false)
                  ->orWhereHas('proveedor', function ($qp) use ($term) {
                      $qp->whereLike('nombre_razon_social', $term, caseSensitive: false);
                  });
            });
        }

        // 2. Cuentas por Pagar (CxP)
        $queryCxP = CuentaPorPagar::select([
                'id', 'proveedor_id', 'compra_id', 'monto_total', 
                'monto_abonado', 'monto_restante', 'fecha_emision', 
                'fecha_vencimiento', 'estado_id', 'estado'
            ])
            ->with([
                'proveedor:id,nombre_razon_social,numero_documento,dias_credito',
                'compra:id,numero_factura_proveedor,fecha_emision',
                'abonos:id,cuenta_por_pagar_id,metodo_pago_id,monto,fecha,referencia',
                'abonos.metodoPago:id,nombre',
            ]);
        if ($this->filtroProveedorId) {
            $queryCxP->where('proveedor_id', $this->filtroProveedorId);
        }

        return view('livewire.admin.gestion-compras', [
            'compras' => $this->pestanaActiva === 'facturas' ? $queryCompras->latest('fecha_registro')->paginate(10) : collect(),
            'cuentasPorPagar' => $this->pestanaActiva === 'cxp' ? $queryCxP->latest('fecha_vencimiento')->paginate(10) : collect(),
            'proveedores' => Proveedor::select(['id', 'nombre_razon_social', 'numero_documento', 'activo'])->where('activo', true)->orderBy('nombre_razon_social')->get(),
            'depositos' => Deposito::select(['id', 'nombre', 'codigo', 'es_principal', 'activo'])->where('activo', true)->orderBy('nombre')->get(),
            'productos' => Producto::select(['id', 'nombre', 'codigo_interno', 'codigo_barras', 'costo_promedio', 'ultimo_costo', 'activo'])->where('activo', true)->orderBy('nombre')->get(),
            'metodosPago' => MetodoPago::select(['id', 'nombre', 'codigo', 'activo'])->where('activo', true)->get(),
            'monedas' => Moneda::select(['id', 'nombre', 'codigo', 'simbolo', 'activo'])->where('activo', true)->get(),
            'totalesCompra' => $this->totalesCompra,
        ]);
    }
}
