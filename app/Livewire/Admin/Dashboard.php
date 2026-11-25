<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Caja;
use App\Models\CuentaPorCobrar;
use App\Models\DetalleFactura;
use App\Models\Factura;
use App\Models\InventarioDeposito;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\PagoFactura;
use App\Models\Producto;
use App\Models\TasaCambio;
use App\Models\Vendedor;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Dashboard extends Component
{
    // Filtro interactivo de período: 'hoy', '7dias', 'mes', 'historico'
    public string $periodo = 'hoy';

    // Modal de previsualización rápida de factura
    #[Locked]
    public ?int $facturaDetalleId = null;
    public bool $mostrarModalFactura = false;

    public function mount(): void
    {
        // Verificar autenticación: todos los usuarios autenticados tienen acceso al Tablero Principal
        if (!Auth::check()) {
            $this->redirectRoute('login', navigate: true);
        }
    }

    public function cambiarPeriodo(string $nuevoPeriodo): void
    {
        if (in_array($nuevoPeriodo, ['hoy', '7dias', 'mes', 'historico'], true)) {
            $this->periodo = $nuevoPeriodo;
        }
    }

    public function verFactura(int $facturaId): void
    {
        $this->facturaDetalleId = $facturaId;
        $this->mostrarModalFactura = true;
    }

    public function cerrarModalFactura(): void
    {
        $this->facturaDetalleId = null;
        $this->mostrarModalFactura = false;
    }

    public function render()
    {
        // 1. Tasa de Cambio Oficial (BCV)
        $tasaBcv = TasaCambio::obtenerTasaOficial('USD', 'VES');
        $registroTasa = TasaCambio::where('activa', true)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first();

        $fechaTasa = $registroTasa ? $registroTasa->created_at?->format('d/m/Y h:i A') : now()->format('d/m/Y');
        $fuenteTasa = $registroTasa->fuente ?? 'Banco Central de Venezuela (BCV)';

        // 2. Métricas de Ventas de Hoy (Filtro por fecha fiscal y creación)
        $queryHoy = Factura::where('estado', '!=', 'ANULADA')
            ->where(function ($q) {
                $q->whereDate('fecha_emision', Carbon::today())
                  ->orWhereDate('created_at', Carbon::today());
            });
        $ventasHoyBs = (float) (clone $queryHoy)->sum('total_neto_moneda_base');
        $ventasHoyUsd = (float) (clone $queryHoy)->sum('total_neto_moneda_referencia');
        $facturasHoyCant = (int) (clone $queryHoy)->count();

        // Ventas de Ayer para comparativa
        $queryAyer = Factura::where('estado', '!=', 'ANULADA')
            ->where(function ($q) {
                $q->whereDate('fecha_emision', Carbon::yesterday())
                  ->orWhereDate('created_at', Carbon::yesterday());
            });
        $ventasAyerUsd = (float) (clone $queryAyer)->sum('total_neto_moneda_referencia');
        $diferenciaAyerPorcentaje = $ventasAyerUsd > 0
            ? round((($ventasHoyUsd - $ventasAyerUsd) / $ventasAyerUsd) * 100, 1)
            : ($ventasHoyUsd > 0 ? 100 : 0);

        // 3. Métricas del Mes en Curso
        $queryMes = Factura::where('estado', '!=', 'ANULADA')
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereYear('fecha_emision', Carbon::now()->year)
                        ->whereMonth('fecha_emision', Carbon::now()->month);
                })->orWhere(function ($sub) {
                    $sub->whereYear('created_at', Carbon::now()->year)
                        ->whereMonth('created_at', Carbon::now()->month);
                });
            });
        $ventasMesBs = (float) (clone $queryMes)->sum('total_neto_moneda_base');
        $ventasMesUsd = (float) (clone $queryMes)->sum('total_neto_moneda_referencia');
        $facturasMesCant = (int) (clone $queryMes)->count();

        // Ticket promedio según período activo
        $ticketPromedioBs = 0.0;
        $ticketPromedioUsd = 0.0;
        if ($this->periodo === 'hoy' && $facturasHoyCant > 0) {
            $ticketPromedioBs = $ventasHoyBs / $facturasHoyCant;
            $ticketPromedioUsd = $ventasHoyUsd / $facturasHoyCant;
        } elseif ($this->periodo === 'mes' && $facturasMesCant > 0) {
            $ticketPromedioBs = $ventasMesBs / $facturasMesCant;
            $ticketPromedioUsd = $ventasMesUsd / $facturasMesCant;
        } elseif ($facturasHoyCant > 0) {
            $ticketPromedioBs = $ventasHoyBs / $facturasHoyCant;
            $ticketPromedioUsd = $ventasHoyUsd / $facturasHoyCant;
        }

        // 4. Inventario & Stock Valorizado (Optimizado con agregación SQL directa sin cargar catálogo en RAM)
        $totalProductosActivos = (int) DB::table('productos')->where('activo', true)->count();

        $agregadosInventario = DB::table('productos')
            ->join('inventario_depositos', 'productos.id', '=', 'inventario_depositos.producto_id')
            ->where('productos.activo', true)
            ->selectRaw('
                COALESCE(SUM(inventario_depositos.cantidad_disponible), 0) as total_stock,
                COALESCE(SUM(inventario_depositos.cantidad_disponible * CASE WHEN productos.costo_promedio > 0 THEN productos.costo_promedio ELSE productos.ultimo_costo END), 0) as total_costo_usd,
                COALESCE(SUM(inventario_depositos.cantidad_disponible * productos.precio_venta_base), 0) as total_venta_usd
            ')
            ->first();

        $totalStockUnidades = (float) ($agregadosInventario->total_stock ?? 0);
        $valorCostoUsd = (float) ($agregadosInventario->total_costo_usd ?? 0);
        $valorVentaUsd = (float) ($agregadosInventario->total_venta_usd ?? 0);

        // Alertas de stock crítico: Agrupación SQL directa de productos donde stock_actual <= stock_minimo
        $productosCriticos = DB::table('productos')
            ->leftJoin('inventario_depositos', 'productos.id', '=', 'inventario_depositos.producto_id')
            ->leftJoin('categorias', 'productos.categoria_id', '=', 'categorias.id')
            ->where('productos.activo', true)
            ->groupBy('productos.id', 'productos.nombre', 'productos.codigo_interno', 'productos.codigo_barras', 'productos.imagen_url', 'productos.stock_minimo', 'categorias.nombre')
            ->havingRaw('COALESCE(SUM(inventario_depositos.cantidad_disponible), 0) <= productos.stock_minimo')
            ->selectRaw('
                productos.id,
                productos.nombre,
                productos.codigo_interno,
                productos.codigo_barras,
                productos.imagen_url,
                COALESCE(categorias.nombre, \'General\') as categoria,
                COALESCE(SUM(inventario_depositos.cantidad_disponible), 0) as stock_actual,
                productos.stock_minimo,
                CASE WHEN productos.stock_minimo > COALESCE(SUM(inventario_depositos.cantidad_disponible), 0) THEN (productos.stock_minimo - COALESCE(SUM(inventario_depositos.cantidad_disponible), 0)) ELSE 0 END as deficit
            ')
            ->orderBy('stock_actual', 'asc')
            ->get();

        $totalAlertasStock = $productosCriticos->count();
        $topStockCritico = $productosCriticos->take(5)->map(fn ($p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'codigo_interno' => $p->codigo_interno,
            'codigo_barras' => $p->codigo_barras,
            'imagen_url' => $p->imagen_url,
            'categoria' => $p->categoria,
            'stock_actual' => (float) $p->stock_actual,
            'stock_minimo' => (float) $p->stock_minimo,
            'déficit' => (float) $p->deficit,
        ]);

        $valorCostoBs = $valorCostoUsd * $tasaBcv;
        $valorVentaBs = $valorVentaUsd * $tasaBcv;

        // 5. Cuentas por Cobrar (Créditos a Clientes)
        $cuentasPorCobrarBs = 0.0;
        $cuentasPorCobrarUsd = 0.0;
        $totalCuentasPendientes = 0;
        if (Schema::hasTable('cuentas_por_cobrar')) {
            $cuentasPorCobrarBs = (float) CuentaPorCobrar::where('monto_restante', '>', 0)->sum('monto_restante');
            $totalCuentasPendientes = (int) CuentaPorCobrar::where('monto_restante', '>', 0)->count();
            $cuentasPorCobrarUsd = $tasaBcv > 0 ? ($cuentasPorCobrarBs / $tasaBcv) : 0.0;
        }

        // 6. Cajas y Vendedores
        $cajasActivas = 0;
        $totalCajas = 0;
        $vendedoresActivos = 0;
        $cajasListado = collect();
        if (Schema::hasTable('cajas')) {
            $cajasListado = Caja::select(['id', 'nombre', 'codigo', 'usuario_id', 'activa'])
                ->with('usuario:id,nombre,email')
                ->get();
            $cajasActivas = $cajasListado->where('activa', true)->count();
            $totalCajas = $cajasListado->count();
        }
        if (Schema::hasTable('vendedores')) {
            $vendedoresActivos = Vendedor::where('activo', true)->count();
        }

        // 7. Gráfico de Ventas de los Últimos 7 Días (Consulta única indexada por rango con whereBetween)
        $inicio7Dias = Carbon::today()->subDays(6)->startOfDay();
        $fin7Dias = Carbon::today()->endOfDay();

        $driver = DB::getDriverName();
        $fechaSql = ($driver === 'pgsql') ? 'CAST(created_at AS DATE)' : 'DATE(created_at)';

        $ventas7Dias = DB::table('facturas')
            ->where('estado', '!=', 'ANULADA')
            ->whereBetween('created_at', [$inicio7Dias, $fin7Dias])
            ->selectRaw("{$fechaSql} as fecha, SUM(total_neto_moneda_base) as total_bs, SUM(total_neto_moneda_referencia) as total_usd, COUNT(*) as cantidad")
            ->groupBy(DB::raw($fechaSql))
            ->get()
            ->keyBy('fecha');

        $grafico7Dias = [];
        $maxVentaSemanaUsd = 0.0;

        for ($i = 6; $i >= 0; $i--) {
            $fechaDia = Carbon::today()->subDays($i);
            $fechaDiaStr = $fechaDia->format('Y-m-d');
            $diaSemana = $fechaDia->isoFormat('ddd D');
            if ($i === 0) {
                $labelDia = 'Hoy';
            } elseif ($i === 1) {
                $labelDia = 'Ayer';
            } else {
                $labelDia = ucfirst($diaSemana);
            }

            $datosDia = $ventas7Dias->get($fechaDiaStr);
            $totalBs = (float) ($datosDia->total_bs ?? 0);
            $totalUsd = (float) ($datosDia->total_usd ?? 0);
            $cantFacturas = (int) ($datosDia->cantidad ?? 0);

            if ($totalUsd > $maxVentaSemanaUsd) {
                $maxVentaSemanaUsd = $totalUsd;
            }

            $grafico7Dias[] = [
                'etiqueta' => $labelDia,
                'fecha_corta' => $fechaDia->format('d/m'),
                'total_bs' => $totalBs,
                'total_usd' => $totalUsd,
                'cantidad' => $cantFacturas,
                'porcentaje_altura' => 0, // se calcula en el paso siguiente
            ];
        }

        // Normalizar alturas para barras SVG/HTML
        foreach ($grafico7Dias as &$itemDia) {
            if ($maxVentaSemanaUsd > 0 && $itemDia['total_usd'] > 0) {
                $porcentaje = round(($itemDia['total_usd'] / $maxVentaSemanaUsd) * 100);
                $itemDia['porcentaje_altura'] = max(10, min(100, $porcentaje));
            } else {
                $itemDia['porcentaje_altura'] = 4; // barra base mínima estética
            }
        }
        unset($itemDia);

        // 8. Desglose de Métodos de Pago (Optimizado con agregación SQL directa y filtrado por período)
        $desgloseMetodosPago = [];
        if (Schema::hasTable('pagos_factura') && Schema::hasTable('metodos_pago')) {
            $pagosQuery = PagoFactura::join('facturas', 'facturas.id', '=', 'pagos_factura.factura_id')
                ->join('metodos_pago', 'metodos_pago.id', '=', 'pagos_factura.metodo_pago_id')
                ->where('facturas.estado', '!=', 'ANULADA');

            if ($this->periodo === 'hoy') {
                $pagosQuery->where(function ($q) {
                    $q->whereDate('facturas.fecha_emision', Carbon::today())
                      ->orWhereDate('facturas.created_at', Carbon::today());
                });
            } elseif ($this->periodo === '7dias') {
                $pagosQuery->where(function ($q) {
                    $q->where('facturas.fecha_emision', '>=', Carbon::today()->subDays(6)->toDateString())
                      ->orWhere('facturas.created_at', '>=', Carbon::today()->subDays(6));
                });
            } elseif ($this->periodo === 'mes') {
                $pagosQuery->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereYear('facturas.fecha_emision', Carbon::now()->year)
                            ->whereMonth('facturas.fecha_emision', Carbon::now()->month);
                    })->orWhere(function ($sub) {
                        $sub->whereYear('facturas.created_at', Carbon::now()->year)
                            ->whereMonth('facturas.created_at', Carbon::now()->month);
                    });
                });
            }

            $pagosAgrupados = $pagosQuery->selectRaw('
                metodos_pago.id as metodo_id,
                metodos_pago.nombre as metodo_nombre,
                metodos_pago.codigo as metodo_codigo,
                SUM(pagos_factura.monto_equivalente_base) as monto_base_total,
                COUNT(pagos_factura.id) as total_transacciones
            ')
            ->groupBy('metodos_pago.id', 'metodos_pago.nombre', 'metodos_pago.codigo')
            ->orderByDesc('monto_base_total')
            ->get();

            $totalRecaudadoGeneralBase = (float) $pagosAgrupados->sum('monto_base_total');

            foreach ($pagosAgrupados as $item) {
                $montoBaseTotal = (float) $item->monto_base_total;
                $montoUsdEquiv = $tasaBcv > 0 ? round($montoBaseTotal / $tasaBcv, 2) : 0.0;
                $porcentajeTotal = $totalRecaudadoGeneralBase > 0
                    ? round(($montoBaseTotal / $totalRecaudadoGeneralBase) * 100, 1)
                    : 0;

                $icono = match (strtoupper($item->metodo_codigo)) {
                    'EFECTIVO_BS', 'EFECTIVO' => '💵',
                    'EFECTIVO_USD', 'DIVISA' => '💲',
                    'PAGO_MOVIL' => '📱',
                    'PUNTO_VENTA', 'TARJETA_DEBITO', 'TARJETA_CREDITO' => '💳',
                    'TRANSFERENCIA' => '🏦',
                    'BIOPAGO' => '👆',
                    default => '🪙',
                };

                $desgloseMetodosPago[] = [
                    'nombre' => $item->metodo_nombre,
                    'codigo' => $item->metodo_codigo,
                    'icono' => $icono,
                    'monto_bs' => $montoBaseTotal,
                    'monto_usd' => $montoUsdEquiv,
                    'porcentaje' => $porcentajeTotal,
                    'conteo_transacciones' => (int) $item->total_transacciones,
                ];
            }
        }

        // 9. Top 5 Productos Más Vendidos (Corregido: subtotal en Bs convertido limpiamente a USD)
        $topProductos = [];
        if (Schema::hasTable('detalles_factura')) {
            $topDetalles = DetalleFactura::selectRaw('producto_id, SUM(cantidad) as total_unidades, SUM(subtotal) as total_monto')
                ->whereHas('factura', function ($q) {
                    $q->where('estado', '!=', 'ANULADA');
                })
                ->groupBy('producto_id')
                ->orderByDesc('total_unidades')
                ->limit(5)
                ->with([
                    'producto:id,nombre,codigo_interno,codigo_barras,categoria_id,precio_venta_base,imagen_url',
                    'producto.categoria:id,nombre',
                ])
                ->get();

            foreach ($topDetalles as $det) {
                if ($det->producto) {
                    $montoBs = (float) $det->total_monto;
                    $montoUsd = $tasaBcv > 0 ? round($montoBs / $tasaBcv, 2) : 0.0;

                    $topProductos[] = [
                        'id' => $det->producto->id,
                        'nombre' => $det->producto->nombre,
                        'codigo' => $det->producto->codigo_barras ?: $det->producto->codigo_interno,
                        'categoria' => $det->producto->categoria?->nombre ?? 'General',
                        'unidades' => (float) $det->total_unidades,
                        'monto_usd' => $montoUsd,
                        'monto_bs' => $montoBs,
                        'imagen_url' => $det->producto->imagen_url,
                    ];
                }
            }
        }

        // 10. Últimas 8 Facturas Emitidas
        $ultimasFacturas = Factura::select([
                'id', 'numero_factura', 'numero_control_fiscal', 'cliente_id', 
                'moneda_id', 'tasa_cambio', 'fecha_emision', 'total_neto_moneda_base', 
                'total_neto_moneda_referencia', 'estado', 'vendedor_id', 'caja_id', 'created_at'
            ])
            ->with([
                'cliente:id,nombre_razon_social,numero_documento',
                'vendedor:id,nombre',
                'caja:id,nombre',
                'pagos:id,factura_id,metodo_pago_id,monto_en_moneda,moneda_id',
                'pagos.metodoPago:id,nombre',
            ])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        // 11. Factura Seleccionada para el Modal
        $facturaSeleccionada = null;
        if ($this->mostrarModalFactura && $this->facturaDetalleId) {
            $facturaSeleccionada = Factura::select([
                'id', 'numero_factura', 'numero_control_fiscal', 'cliente_id', 'deposito_id', 
                'vendedor_id', 'caja_id', 'moneda_id', 'tasa_cambio', 'fecha_emision', 
                'subtotal_neto', 'monto_exento', 'base_imponible_general', 'impuesto_general', 
                'total_neto_moneda_base', 'total_neto_moneda_referencia', 'estado', 'estado_id', 
                'condicion_pago_id', 'usuario_id', 'created_at'
            ])->with([
                'cliente:id,nombre_razon_social,numero_documento,direccion,telefono',
                'deposito:id,nombre',
                'vendedor:id,nombre',
                'caja:id,nombre',
                'detalles:id,factura_id,producto_id,unidad_medida_id,cantidad,precio_unitario_moneda_base,precio_unitario_moneda_ref,alicuota_iva,total',
                'detalles.producto:id,nombre,codigo_interno',
                'pagos:id,factura_id,metodo_pago_id,moneda_id,monto_en_moneda,monto_equivalente_base,referencia_operacion',
                'pagos.metodoPago:id,nombre',
            ])->find($this->facturaDetalleId);
        }

        // 12. Actividad de Auditoría Reciente
        $auditoriaReciente = collect();
        if (Schema::hasTable('bitacoras_auditoria')) {
            $auditoriaReciente = BitacoraAuditoria::select(['id', 'usuario_id', 'modulo', 'modulo_id', 'accion', 'tabla', 'registro_id', 'created_at'])
                ->with('usuario:id,nombre,email')
                ->orderByDesc('id')
                ->limit(5)
                ->get();
        }

        return view('livewire.admin.dashboard', [
            'periodo' => $this->periodo,
            'mostrarModalFactura' => $this->mostrarModalFactura,
            'tasaBcv' => $tasaBcv,
            'fechaTasa' => $fechaTasa,
            'fuenteTasa' => $fuenteTasa,
            'ventasHoyBs' => $ventasHoyBs,
            'ventasHoyUsd' => $ventasHoyUsd,
            'facturasHoyCant' => $facturasHoyCant,
            'diferenciaAyerPorcentaje' => $diferenciaAyerPorcentaje,
            'ventasMesBs' => $ventasMesBs,
            'ventasMesUsd' => $ventasMesUsd,
            'facturasMesCant' => $facturasMesCant,
            'ticketPromedioBs' => $ticketPromedioBs,
            'ticketPromedioUsd' => $ticketPromedioUsd,
            'totalProductosActivos' => $totalProductosActivos,
            'totalStockUnidades' => $totalStockUnidades,
            'valorCostoUsd' => $valorCostoUsd,
            'valorCostoBs' => $valorCostoBs,
            'valorVentaUsd' => $valorVentaUsd,
            'valorVentaBs' => $valorVentaBs,
            'totalAlertasStock' => $totalAlertasStock,
            'topStockCritico' => $topStockCritico,
            'cuentasPorCobrarBs' => $cuentasPorCobrarBs,
            'cuentasPorCobrarUsd' => $cuentasPorCobrarUsd,
            'totalCuentasPendientes' => $totalCuentasPendientes,
            'cajasActivas' => $cajasActivas,
            'totalCajas' => $totalCajas,
            'cajasListado' => $cajasListado,
            'vendedoresActivos' => $vendedoresActivos,
            'grafico7Dias' => $grafico7Dias,
            'maxVentaSemanaUsd' => $maxVentaSemanaUsd,
            'desgloseMetodosPago' => $desgloseMetodosPago,
            'topProductos' => $topProductos,
            'ultimasFacturas' => $ultimasFacturas,
            'facturaSeleccionada' => $facturaSeleccionada,
            'auditoriaReciente' => $auditoriaReciente,
        ]);
    }
}
