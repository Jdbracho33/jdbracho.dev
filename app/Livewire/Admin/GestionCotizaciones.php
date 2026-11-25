<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Cliente;
use App\Models\CorrelativoFiscal;
use App\Models\Cotizacion;
use App\Models\DetalleCotizacion;
use App\Models\Moneda;
use App\Models\Producto;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GestionCotizaciones extends Component
{
    use WithPagination;

    public string $pestanaActiva = 'listado'; // 'listado', 'nueva'

    public string $busqueda = '';
    public ?int $filtroClienteId = null;
    public string $filtroEstado = '';

    // Formulario de Nueva Cotización
    #[Locked]
    public ?int $cotizacionIdEdicion = null;
    public ?int $cliente_id = null;
    public string $fecha_emision = '';
    public int $dias_validez = 7;
    public float $tasa_cambio = 36.50;
    public ?string $notas = 'Precios sujetos a cambio sin previo aviso. Validez según días estipulados.';

    public array $items = [];

    // Modal de Impresión
    public bool $mostrarModalImpresion = false;
    public ?Cotizacion $cotizacionSeleccionada = null;

    protected function rules(): array
    {
        return [
            'cliente_id' => 'required|exists:clientes,id',
            'fecha_emision' => 'required|date',
            'dias_validez' => 'required|integer|min:1|max:90',
            'tasa_cambio' => 'required|numeric|min:0.0001',
            'notas' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.producto_id' => 'required|exists:productos,id',
            'items.*.cantidad' => 'required|numeric|min:0.0001',
            'items.*.precio_unitario' => 'required|numeric|min:0',
            'items.*.descuento' => 'nullable|numeric|min:0',
            'items.*.alicuota_iva' => 'required|numeric|min:0|max:100',
        ];
    }

    public function mount(): void
    {
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('ventas.revisar')) {
            $this->redirectRoute('pos', navigate: true);
        }

        $this->fecha_emision = now()->toDateString();

        $monedaRef = Moneda::where('es_moneda_base', false)->where('activo', true)->first();
        if ($monedaRef && $monedaRef->tasa_cambio > 0) {
            $this->tasa_cambio = (float) $monedaRef->tasa_cambio;
        }

        $primerCliente = Cliente::where('activo', true)->first();
        if ($primerCliente) {
            $this->cliente_id = $primerCliente->id;
        }

        $this->iniciarItems();
    }

    public function cambiarPestana(string $pestana): void
    {
        $this->pestanaActiva = in_array($pestana, ['listado', 'nueva']) ? $pestana : 'listado';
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
                    'precio_unitario' => (float) ($primerProducto?->precio_venta_base ?? 15.0),
                    'descuento' => 0.0,
                    'alicuota_iva' => 16.0,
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
            'precio_unitario' => (float) ($primerProducto?->precio_venta_base ?? 15.0),
            'descuento' => 0.0,
            'alicuota_iva' => 16.0,
        ];
    }

    public function eliminarItem(int $index): void
    {
        if (count($this->items) > 1) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function updatedItems($value, $key): void
    {
        // Si cambió el producto_id, actualizar precio unitario sugerido
        if (str_ends_with($key, '.producto_id')) {
            $parts = explode('.', $key);
            $idx = (int) $parts[0];
            $prod = Producto::find($value);
            if ($prod) {
                $this->items[$idx]['precio_unitario'] = (float) $prod->precio_venta_base;
                $this->items[$idx]['alicuota_iva'] = (float) $prod->alicuota_iva;
            }
        }
    }

    public function getTotalesCotizacionProperty(): array
    {
        $subtotal = 0.00;
        $descuentoTotal = 0.00;
        $ivaTotal = 0.00;

        foreach ($this->items as $item) {
            $cant = (float) ($item['cantidad'] ?? 0);
            $pu = (float) ($item['precio_unitario'] ?? 0);
            $desc = (float) ($item['descuento'] ?? 0);
            $alicuota = (float) ($item['alicuota_iva'] ?? 16);

            $lineaSub = round($cant * $pu, 2);
            $lineaDesc = min($lineaSub, $desc);
            $baseImponible = max(0.0, $lineaSub - $lineaDesc);
            $lineaIva = round($baseImponible * ($alicuota / 100), 2);

            $subtotal += $lineaSub;
            $descuentoTotal += $lineaDesc;
            $ivaTotal += $lineaIva;
        }

        $totalBs = round(($subtotal - $descuentoTotal) + $ivaTotal, 2);
        $tasa = max(0.0001, (float) $this->tasa_cambio);
        $totalUsd = round($totalBs / $tasa, 2);

        return [
            'subtotal' => round($subtotal, 2),
            'descuento' => round($descuentoTotal, 2),
            'iva' => round($ivaTotal, 2),
            'total_bs' => $totalBs,
            'total_usd' => $totalUsd,
        ];
    }

    public function guardarCotizacion(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('ventas.crear') && !$usuario->tienePermiso('ventas.modificar'))) {
            abort(403, 'No posee autorización para generar o modificar presupuestos.');
        }

        $this->validate();

        DB::transaction(function () {
            $fechaVenc = Carbon::parse($this->fecha_emision)->addDays($this->dias_validez)->toDateString();
            $totales = $this->totalesCotizacion;

            $datosCorrelativo = CorrelativoFiscal::obtenerSiguienteCorrelativo('COTIZACION');
            $numero = $datosCorrelativo['numero_documento'];

            $cotizacion = Cotizacion::create([
                'numero_cotizacion' => $numero,
                'cliente_id' => $this->cliente_id,
                'usuario_id' => Auth::id(),
                'fecha_emision' => $this->fecha_emision,
                'fecha_vencimiento' => $fechaVenc,
                'dias_validez' => $this->dias_validez,
                'tasa_cambio' => $this->tasa_cambio,
                'subtotal' => $totales['subtotal'],
                'descuento' => $totales['descuento'],
                'impuesto' => $totales['iva'],
                'total_bs' => $totales['total_bs'],
                'total_usd' => $totales['total_usd'],
                'estado' => 'PENDIENTE',
                'notas' => $this->notas,
            ]);

            foreach ($this->items as $item) {
                $cant = (float) $item['cantidad'];
                $pu = (float) $item['precio_unitario'];
                $desc = (float) ($item['descuento'] ?? 0);
                $alicuota = (float) ($item['alicuota_iva'] ?? 16);

                $lineaSub = round($cant * $pu, 2);
                $baseImp = max(0.0, $lineaSub - $desc);
                $lineaIva = round($baseImp * ($alicuota / 100), 2);
                $lineaTot = round($baseImp + $lineaIva, 2);

                DetalleCotizacion::create([
                    'cotizacion_id' => $cotizacion->id,
                    'producto_id' => (int) $item['producto_id'],
                    'cantidad' => $cant,
                    'precio_unitario' => $pu,
                    'descuento' => $desc,
                    'alicuota_iva' => $alicuota,
                    'monto_iva' => $lineaIva,
                    'total' => $lineaTot,
                ]);
            }

            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'COTIZACIONES',
                'accion' => 'CREAR_PRESUPUESTO',
                'tabla' => 'cotizaciones',
                'registro_id' => $cotizacion->id,
                'datos_nuevos' => [
                    'numero' => $cotizacion->numero_cotizacion,
                    'total_bs' => $cotizacion->total_bs,
                    'total_usd' => $cotizacion->total_usd,
                ],
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'CLI/System',
            ]);

            $this->items = [];
            $this->iniciarItems();
            $this->pestanaActiva = 'listado';

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Presupuesto {$cotizacion->numero_cotizacion} generado con éxito.",
            ]);
        });
    }

    public function abrirImpresion(int $cotizacionId): void
    {
        $this->cotizacionSeleccionada = Cotizacion::with(['cliente', 'usuario', 'detalles.producto.unidadMedida'])->findOrFail($cotizacionId);
        $this->mostrarModalImpresion = true;
    }

    public function cargarEnCaja(int $cotizacionId): void
    {
        $cotizacion = Cotizacion::findOrFail($cotizacionId);
        $this->redirectRoute('pos', ['cotizacion_id' => $cotizacion->id], navigate: true);
    }

    public function render()
    {
        $query = Cotizacion::select([
                'id', 'numero_cotizacion', 'cliente_id', 'usuario_id', 
                'fecha_emision', 'fecha_vencimiento', 'dias_validez', 
                'tasa_cambio', 'subtotal', 'descuento', 'impuesto', 
                'total_bs', 'total_usd', 'estado', 'notas', 'created_at'
            ])
            ->with([
                'cliente:id,nombre_razon_social,numero_documento,tipo_documento',
                'usuario:id,nombre',
            ]);

        if ($this->filtroClienteId) {
            $query->where('cliente_id', $this->filtroClienteId);
        }

        if ($this->filtroEstado) {
            $query->where('estado', $this->filtroEstado);
        }

        if (trim($this->busqueda) !== '') {
            $term = '%' . trim($this->busqueda) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereLike('numero_cotizacion', $term, caseSensitive: false)
                  ->orWhereHas('cliente', function ($qc) use ($term) {
                      $qc->whereLike('nombre_razon_social', $term, caseSensitive: false)
                         ->orWhereLike('numero_documento', $term, caseSensitive: false);
                  });
            });
        }

        return view('livewire.admin.gestion-cotizaciones', [
            'cotizaciones' => $this->pestanaActiva === 'listado' ? $query->latest('fecha_emision')->paginate(10) : collect(),
            'clientes' => Cliente::select(['id', 'nombre_razon_social', 'numero_documento', 'tipo_documento'])->where('activo', true)->orderBy('nombre_razon_social')->get(),
            'productos' => Producto::select(['id', 'nombre', 'codigo_barras', 'codigo_interno', 'precio_venta_base', 'alicuota_iva', 'unidad_medida_id'])->where('activo', true)->orderBy('nombre')->get(),
            'totalesCotizacion' => $this->totalesCotizacion,
        ]);
    }
}
