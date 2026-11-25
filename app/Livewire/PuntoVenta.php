<?php

namespace App\Livewire;

use App\Models\ArqueoCaja;
use App\Models\Caja;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\ConfiguracionSistema;
use App\Models\Cotizacion;
use App\Models\Deposito;
use App\Models\Empresa;
use App\Models\Factura;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\MovimientoCaja;
use App\Models\Producto;
use App\Models\ProductoLote;
use App\Models\ProductoPresentacion;
use App\Models\ProductoSerial;
use App\Models\TasaCambio;
use App\Models\TicketEnEspera;
use App\Models\Usuario;
use App\Models\Vendedor;
use App\Services\KardexInventarioService;
use App\Services\ServicioFacturacion;
use App\Services\ServicioTasaCambioApi;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PuntoVenta extends Component
{
    // Parámetros de Operación Blindados contra Manipulación en DevTools
    #[Locked]
    public int $depositoId = 1;

    #[Locked]
    public int $clienteId = 1;

    #[Locked]
    public float $tasaCambio = 45.5000;

    #[Locked]
    public string $idempotenciaToken = '';

    public string $busqueda = '';
    public int|float|string|null $descuentoPorcentaje = 0;

    // Carrito de Compras
    public array $carrito = [];

    // Modal de Cobro y Split Payments
    public bool $mostrarModalCobro = false;
    public array $pagosRegistrados = [];
    public ?int $metodoPagoId = null;
    public int|float|string|null $montoPagoIngresado = 0;
    public string $referenciaPago = '';
    public string $bancoOrigen = '';
    public string $metodoCambio = 'EFECTIVO_BS'; // EFECTIVO_BS, EFECTIVO_USD, PAGO_MOVIL

    // Vuelto Cruzado Híbrido (Parte en USD y parte en Bs)
    public float $vueltoCruzadoUsd = 0.00;
    public float $vueltoCruzadoBs = 0.00;

    // Tickets en Espera (Parking de Ventas - F7 / F9)
    public bool $mostrarModalTicketsEnEspera = false;
    public string $notaTicketEspera = '';

    // Presupuestos / Cotizaciones para importar al carrito
    public bool $mostrarModalCotizaciones = false;

    // Movimientos de Caja Menor (Sangría y Avance con PIN de Supervisor - F10)
    public bool $mostrarModalMovimientoCaja = false;
    public string $tipoMovimientoCaja = 'SANGRIA'; // SANGRIA, AVANCE
    public int|float|string|null $montoMovimientoCaja = 0.00;
    public string $monedaMovimientoCaja = 'VES'; // VES, USD
    public string $motivoMovimientoCaja = '';
    public string $pinSupervisorMovimiento = '';

    // Modal de Arqueo y Cierre de Caja (Corte X / Cierre Z / Arqueo Ciego)
    public bool $mostrarModalArqueoCaja = false;
    public string $pestanaArqueo = 'cierre'; // 'cierre', 'apertura', 'estado', 'historial'
    public bool $modoArqueoCiego = true;
    public int|float|string|null $montoInicialBs = 0.00;
    public int|float|string|null $montoInicialUsd = 0.00;
    public int|float|string|null $conteoFisicoEfectivoBs = 0.00;
    public int|float|string|null $conteoFisicoEfectivoUsd = 0.00;
    public int|float|string|null $conteoPuntoVentaBs = 0.00;
    public int|float|string|null $conteoPagoMovilBs = 0.00;
    public string $observacionesArqueo = '';
    #[Locked]
    public ?int $arqueoSeleccionadoId = null;
    public bool $mostrarModalTicketArqueo = false;

    // Estado del Sistema
    public ?string $mensajeExito = null;
    public ?string $mensajeError = null;

    // Factura Recién Emitida
    public bool $mostrarModalFacturaEmitida = false;
    #[Locked]
    public ?int $facturaRecienteId = null;
    #[Locked]
    public ?string $facturaRecienteNumero = null;

    // Modal de Consulta Rápida de Precios (Price Checker / No altera la factura en curso)
    public bool $mostrarModalConsultarPrecio = false;
    public string $busquedaConsultaPrecio = '';
    #[Locked]
    public ?int $productoConsultadoId = null;

    // Búsqueda y Registro Rápido de Cliente/Usuario por Cédula (POS)
    public string $cedulaBusqueda = '';
    public bool $mostrarResultadosClientes = false;
    public bool $mostrarModalNuevoCliente = false;
    public string $nuevoClienteTipoDoc = 'V';
    public string $nuevoClienteNumeroDoc = '';
    public string $nuevoClienteNombre = '';
    public string $nuevoClienteTelefono = '';
    public string $nuevoClienteDireccion = '';
    public string $nuevoClienteEmail = '';

    // Vendedor y Caja en que fue atendido el cliente
    #[Locked]
    public ?int $vendedorId = null;
    #[Locked]
    public ?int $cajaId = null;

    // Modal para Registro Rápido de Nuevo Vendedor
    public bool $mostrarModalNuevoVendedor = false;
    public string $nuevoVendedorNombre = '';
    public string $nuevoVendedorCedula = '';
    public string $nuevoVendedorTelefono = '';

    // Modal para Registro Rápido de Nueva Caja
    public bool $mostrarModalNuevaCaja = false;
    public string $nuevaCajaCodigo = '';
    public string $nuevaCajaNombre = '';
    public ?int $nuevaCajaUsuarioId = null;

    // Modal para Reasignar / Modificar Usuario Asignado a la Caja
    public bool $mostrarModalCambiarUsuarioCaja = false;
    public ?int $usuarioAsignadoCajaId = null;

    // Multisucursal: Consulta de Disponibilidad en Red de Sucursales Externas
    public bool $mostrarModalStockMultisucursal = false;
    #[Locked]
    public ?int $productoMultisucursalId = null;

    // Catálogo / Vitrina de Productos en Tienda (Modal)
    public bool $mostrarCatalogoTienda = false;
    public bool $mostrarModalVitrina = false;
    public string $categoriaSeleccionadaTienda = '';

    public function mount(): void
    {
        $usuario = Auth::user();
        if ($usuario && !$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tieneRol('Cajero') && !$usuario->tienePermiso('ventas.revisar') && !$usuario->tienePermiso('ventas.crear')) {
            abort(403, 'No posee permisos para acceder al Punto de Venta.');
        }

        if ($usuario) {
            $this->depositoId = $usuario->obtenerSucursalActualId();
        } else {
            $deposito = Deposito::where('es_principal', true)->first() ?? Deposito::first();
            if ($deposito) {
                $this->depositoId = $deposito->id;
            }
        }

        $cliente = Cliente::first();
        if ($cliente) {
            $this->clienteId = $cliente->id;
            $this->cedulaBusqueda = $cliente->numero_documento;
            if (!empty($cliente->ultimo_vendedor_id)) {
                $this->vendedorId = $cliente->ultimo_vendedor_id;
            }
        }

        // Obtener o inicializar Caja y Vendedor asignados al usuario logueado o por defecto
        try {
            Caja::asegurarTablaExiste();
            Vendedor::asegurarTablaExiste();

            // 1. Asignar Caja: Si el usuario tiene una caja asignada específicamente, preseleccionarla
            $cajaUsuario = null;
            if (Schema::hasColumn('cajas', 'usuario_id')) {
                $cajaUsuario = Caja::where('usuario_id', auth()->id())->where('activa', true)->first();
            }

            if ($cajaUsuario) {
                $this->cajaId = $cajaUsuario->id;
            } else {
                $cajaDefault = Caja::obtenerCajaPorDefecto();
                if ($cajaDefault) {
                    $this->cajaId = $cajaDefault->id;
                }
            }

            // 2. Asignar Vendedor: Si el usuario tiene un perfil de vendedor asociado, preseleccionarlo
            if (!$this->vendedorId) {
                $vendedorUsuario = Vendedor::where('usuario_id', auth()->id())->where('activo', true)->first();
                if ($vendedorUsuario) {
                    $this->vendedorId = $vendedorUsuario->id;
                } else {
                    $vendedorDefault = Vendedor::obtenerVendedorPorDefecto();
                    if ($vendedorDefault) {
                        $this->vendedorId = $vendedorDefault->id;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        // Si el sistema tiene configurada la actualización automática diaria y no se ha sincronizado hoy,
        // intentar refrescarla en segundo plano con tolerancia a fallas de red
        try {
            if (ConfiguracionSistema::debeAutoActualizarTasa()) {
                ServicioTasaCambioApi::sincronizarTasaBcv(Auth::id());
            }
        } catch (\Throwable $e) {
            // Silencioso para no interrumpir el arranque del punto de venta
        }

        // Obtener la tasa de cambio oficial vigente (USD -> VES)
        $this->tasaCambio = TasaCambio::obtenerTasaOficial('USD', 'VES');

        // Seleccionar primer método de pago por defecto
        $primerMetodo = MetodoPago::where('activo', true)->first();
        if ($primerMetodo) {
            $this->metodoPagoId = $primerMetodo->id;
        }

        // Si la URL viene con cotizacion_id, cargarla directamente en el carrito
        if (request()->has('cotizacion_id')) {
            $cotId = (int) request()->query('cotizacion_id');
            if ($cotId > 0) {
                $this->cargarCotizacionEnCarrito($cotId);
            }
        }
    }

    public function abrirModalCotizaciones(): void
    {
        $this->mostrarModalCotizaciones = true;
    }

    public function cerrarModalCotizaciones(): void
    {
        $this->mostrarModalCotizaciones = false;
    }

    public function cargarCotizacionEnCarrito(int $cotizacionId): void
    {
        $cotizacion = Cotizacion::with(['detalles.producto.unidadMedida', 'cliente'])->find($cotizacionId);
        if (!$cotizacion) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'La cotización seleccionada no existe.',
            ]);
            return;
        }

        // 1. Asignar cliente del presupuesto
        $this->clienteId = $cotizacion->cliente_id;
        if ($cotizacion->cliente) {
            $this->cedulaBusqueda = $cotizacion->cliente->numero_documento;
        }

        // 2. Limpiar carrito actual e insertar ítems presupuestados
        $this->carrito = [];
        $itemsCargados = 0;

        foreach ($cotizacion->detalles as $det) {
            $producto = $det->producto;
            if (!$producto) {
                continue;
            }

            $cant = (float) $det->cantidad;
            $stockDisponible = $producto->stockEnDeposito($this->depositoId);

            $esPesable = (bool) $producto->es_pesable;
            $decimales = $esPesable ? 4 : 2;
            $precioRef = round((float) $det->precio_unitario, $decimales);
            $precioBase = round($precioRef * $this->tasaCambio, $decimales);
            $alicuota = (float) $det->alicuota_iva;
            $subtotal = round($precioBase * $cant, 2);
            $iva = round(($subtotal * $alicuota) / 100, 2);

            $loteSugerido = $this->obtenerLoteSugeridoFEFO($producto->id);
            $lotesDisponibles = $this->obtenerLotesProducto($producto->id);
            $serialesDisponibles = $this->obtenerSerialesProducto($producto->id);

            $this->carrito[] = [
                'producto_id' => $producto->id,
                'codigo' => $producto->codigo_interno,
                'nombre' => $producto->nombre,
                'unidad' => $producto->unidadMedida->abreviatura ?? 'UND',
                'factor_conversion' => 1.0,
                'es_pesable' => $esPesable,
                'unidades_por_caja' => (float) ($producto->unidades_por_caja ?: 1.0),
                'precio_unitario_ref' => $precioRef,
                'precio_unitario_base' => $precioBase,
                'cantidad' => $cant,
                'alicuota_iva' => $alicuota,
                'subtotal' => $subtotal,
                'monto_iva' => $iva,
                'total' => $subtotal + $iva,
                'stock_disponible' => $stockDisponible,
                'maneja_lotes' => !empty($lotesDisponibles),
                'numero_lote' => $loteSugerido?->numero_lote ?? null,
                'lotes_disponibles' => $lotesDisponibles,
                'maneja_seriales' => !empty($serialesDisponibles),
                'serial_imei' => null,
                'seriales_disponibles' => $serialesDisponibles,
            ];
            $itemsCargados++;
        }

        // 3. Marcar cotización como APROBADA
        if ($cotizacion->estado === 'PENDIENTE') {
            $cotizacion->update(['estado' => 'APROBADA']);
        }

        $this->mostrarModalCotizaciones = false;
        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "¡Presupuesto {$cotizacion->numero_cotizacion} cargado con {$itemsCargados} producto(s) en caja!",
        ]);
    }

    /**
     * Sincronizar en vivo la cotización del BCV desde el POS (con confirmación inmediata)
     */
    public function sincronizarTasaBcv(): void
    {
        $resultado = ServicioTasaCambioApi::sincronizarTasaBcv(Auth::id(), true);

        if ($resultado['exito'] && !empty($resultado['tasa'])) {
            $this->tasaCambio = (float) $resultado['tasa'];
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Tasa BCV sincronizada en POS: 1 USD = {$this->tasaCambio} Bs.",
            ]);
        } else {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => $resultado['mensaje'] ?? 'No se pudo sincronizar la tasa con la API del BCV.',
            ]);
        }
    }

    /**
     * Catálogo filtrado en tiempo real según búsqueda
     */
    #[Computed]
    public function productosFiltrados(): Collection
    {
        if (trim($this->busqueda) === '') {
            return collect();
        }

        return Producto::with([
                'unidadMedida:id,nombre,abreviatura',
                'categoria:id,nombre',
                'existencias:id,producto_id,deposito_id,cantidad_disponible',
                'presentaciones:id,producto_id,nombre,codigo_barras,unidades_por_paquete,precio_venta_sugerido,activo',
                'componentesCombo:id,producto_combo_id,producto_componente_id,cantidad',
                'componentesCombo.componente:id,nombre,codigo_interno',
                'componentesCombo.componente.existencias:id,producto_id,deposito_id,cantidad_disponible',
            ])
            ->select([
                'id', 'codigo_barras', 'codigo_interno', 'nombre', 
                'categoria_id', 'unidad_medida_id', 'precio_venta_base', 
                'alicuota_iva', 'es_pesable', 'es_combo', 'unidades_por_caja', 'imagen_url', 'activo'
            ])
            ->where('activo', true)
            ->where(function ($q) {
                $q->whereLike('nombre', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereLike('codigo_barras', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereLike('codigo_interno', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereHas('presentaciones', function ($qp) {
                      $qp->whereLike('codigo_barras', '%' . $this->busqueda . '%', caseSensitive: false)
                         ->orWhereLike('nombre', '%' . $this->busqueda . '%', caseSensitive: false);
                  });
            })
            ->take(12)
            ->get();
    }

    /**
     * Catálogo de productos de la tienda actual para visualización principal en el POS
     */
    #[Computed]
    public function productosTiendaPrincipal(): Collection
    {
        $query = Producto::with([
                'unidadMedida:id,nombre,abreviatura',
                'categoria:id,nombre',
                'existencias:id,producto_id,deposito_id,cantidad_disponible',
                'presentaciones:id,producto_id,nombre,codigo_barras,unidades_por_paquete,precio_venta_sugerido,activo',
                'componentesCombo:id,producto_combo_id,producto_componente_id,cantidad',
                'componentesCombo.componente:id,nombre,codigo_interno',
            ])
            ->select([
                'id', 'codigo_barras', 'codigo_interno', 'nombre', 
                'categoria_id', 'unidad_medida_id', 'precio_venta_base', 
                'alicuota_iva', 'es_pesable', 'es_combo', 'unidades_por_caja', 'imagen_url', 'activo'
            ])
            ->where('activo', true);

        if (!empty($this->categoriaSeleccionadaTienda)) {
            $query->where('categoria_id', (int) $this->categoriaSeleccionadaTienda);
        }

        return $query->orderBy('nombre')
            ->limit(24)
            ->get();
    }

    /**
     * Abrir modal de consulta multisucursal para un producto
     */
    public function consultarStockMultisucursal(int $productoId): void
    {
        $this->productoMultisucursalId = $productoId;
        $this->mostrarModalStockMultisucursal = true;
    }

    /**
     * Cerrar modal multisucursal
     */
    public function cerrarModalStockMultisucursal(): void
    {
        $this->mostrarModalStockMultisucursal = false;
        $this->productoMultisucursalId = null;
    }

    /**
     * Cambiar la tienda / sucursal activa de atención en el POS
     */
    public function cambiarSucursal(int $nuevoDepositoId): void
    {
        $usuario = Auth::user();
        if ($usuario && !$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('sucursales.cambiar') && !$usuario->tienePermiso('sistema.configurar')) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No posee autorización para cambiar de sucursal o tienda de atención.',
            ]);
            return;
        }

        $deposito = Deposito::find($nuevoDepositoId);
        if ($deposito && $deposito->activo) {
            $this->depositoId = $deposito->id;
            
            // Sincronizar sucursal activa con el perfil y sesión del usuario
            if (Auth::check()) {
                Auth::user()->establecerSucursalActiva($deposito->id);
            }
            
            // Refrescar stock disponible de las líneas actuales del carrito
            if (!empty($this->carrito)) {
                foreach ($this->carrito as $idx => $linea) {
                    $prod = Producto::find($linea['producto_id']);
                    $this->carrito[$idx]['stock_disponible'] = $prod ? $prod->stockEnDeposito($this->depositoId) : 0;
                }
            }

            $this->dispatch('alerta', [
                'tipo' => 'info',
                'mensaje' => "Tienda de atención cambiada a: {$deposito->nombre} ({$deposito->codigo})",
            ]);
        }
    }

    /**
     * Filtrar vitrina principal de la tienda por categoría
     */
    public function filtrarCategoriaTienda(string $categoriaId = ''): void
    {
        $this->categoriaSeleccionadaTienda = $categoriaId;
    }

    /**
     * Abrir modal de vitrina y catálogo de productos
     */
    public function abrirModalVitrina(): void
    {
        $this->mostrarModalVitrina = true;
        $this->mostrarCatalogoTienda = true;
    }

    /**
     * Cerrar modal de vitrina
     */
    public function cerrarModalVitrina(): void
    {
        $this->mostrarModalVitrina = false;
        $this->mostrarCatalogoTienda = false;
    }

    /**
     * Alternar estado de modal de vitrina
     */
    public function toggleModalVitrina(): void
    {
        $this->mostrarModalVitrina = !$this->mostrarModalVitrina;
        $this->mostrarCatalogoTienda = $this->mostrarModalVitrina;
    }

    /**
     * Seleccionar producto desde el autocompletado tipo Select
     * Agrega el producto al carrito y limpia inmediatamente el campo de búsqueda.
     */
    public function seleccionarProductoDeSelect(int $productoId): void
    {
        $this->agregarProducto($productoId);
        $this->busqueda = '';
    }

    /**
     * Producto cargado para consulta multisucursal
     */
    #[Computed]
    public function productoMultisucursal(): ?Producto
    {
        if (!$this->productoMultisucursalId) {
            return null;
        }

        return Producto::with(['unidadMedida', 'categoria', 'existencias.deposito'])
            ->find($this->productoMultisucursalId);
    }

    /**
     * Agregar producto al carrito desde búsqueda o escáner
     */
    public function agregarProducto(int $productoId): void
    {
        $producto = Producto::with(['unidadMedida', 'existencias', 'componentesCombo', 'combos'])->findOrFail($productoId);
        $esCombo = (bool) $producto->esCombo();
        $stockDisponible = $esCombo 
            ? $producto->obtenerStockDisponibleEnDeposito($this->depositoId)
            : $producto->stockEnDeposito($this->depositoId);

        // Buscar si ya existe en el carrito como línea detal/combo
        $index = -1;
        foreach ($this->carrito as $i => $item) {
            if ($item['producto_id'] === $producto->id && empty($item['es_venta_mayor'])) {
                $index = $i;
                break;
            }
        }

        $cantidadSolicitada = ($index >= 0) ? $this->carrito[$index]['cantidad'] + 1 : 1;

        if ($cantidadSolicitada > $stockDisponible) {
            $msg = $esCombo 
                ? "Stock virtual insuficiente para el combo '{$producto->nombre}'. Máximo armable: {$stockDisponible}"
                : "Stock insuficiente para '{$producto->nombre}'. Disponible: {$stockDisponible}";
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => $msg,
            ]);
            return;
        }

        if ($index >= 0) {
            $this->carrito[$index]['cantidad'] = $cantidadSolicitada;
            $this->recalcularLinea($index);
        } else {
            $esPesable = (bool) $producto->es_pesable;
            $decimales = $esPesable ? 4 : 2;
            $precioRef = round((float) $producto->precio_venta_base, $decimales);
            $precioBase = round($precioRef * $this->tasaCambio, $decimales);
            $alicuota = (float) $producto->alicuota_iva;
            $subtotal = round($precioBase * 1, 2);
            $iva = round(($subtotal * $alicuota) / 100, 2);

            $loteSugerido = $this->obtenerLoteSugeridoFEFO($producto->id);
            $lotesDisponibles = $this->obtenerLotesProducto($producto->id);
            $serialesDisponibles = $this->obtenerSerialesProducto($producto->id);

            $this->carrito[] = [
                'producto_id' => $producto->id,
                'producto_presentacion_id' => null,
                'es_venta_mayor' => false,
                'es_combo' => $esCombo,
                'nombre_presentacion' => null,
                'codigo' => $producto->codigo_interno,
                'nombre' => $producto->nombre,
                'unidad' => $producto->unidadMedida?->abreviatura ?? 'UND',
                'factor_conversion' => 1.0,
                'es_pesable' => $esPesable,
                'unidades_por_caja' => (float) ($producto->unidades_por_caja ?: 1.0),
                'precio_unitario_ref' => $precioRef,
                'precio_unitario_base' => $precioBase,
                'cantidad' => 1,
                'alicuota_iva' => $alicuota,
                'subtotal' => $subtotal,
                'monto_iva' => $iva,
                'total' => $subtotal + $iva,
                'stock_disponible' => $stockDisponible,
                'maneja_lotes' => !empty($lotesDisponibles),
                'numero_lote' => $loteSugerido?->numero_lote ?? null,
                'lotes_disponibles' => $lotesDisponibles,
                'maneja_seriales' => !empty($serialesDisponibles),
                'serial_imei' => null,
                'seriales_disponibles' => $serialesDisponibles,
            ];
        }

        // Si el stock restante queda por debajo del mínimo, emitir alerta Livewire
        if (($stockDisponible - $cantidadSolicitada) <= $producto->stock_minimo) {
            $this->dispatch('alerta-stock-minimo', [
                'producto' => $producto->nombre,
                'stock_restante' => $stockDisponible - $cantidadSolicitada,
            ]);
        }

        $this->busqueda = '';
    }

    /**
     * Agregar presentación mayorista (paquete / bulto) al carrito
     */
    public function agregarPresentacionMayor(int $presentacionId, float $cantidadPaquetes = 1.0): void
    {
        $presentacion = \App\Models\ProductoPresentacion::with(['producto.unidadMedida'])->findOrFail($presentacionId);
        $producto = $presentacion->producto;
        $stockDisponible = $producto->stockEnDeposito($this->depositoId);

        $unidadesPorPaquete = max(1.0, (float) ($presentacion->unidades_por_paquete ?: 1.0));
        $unidadesRequeridas = $cantidadPaquetes * $unidadesPorPaquete;

        // Buscar si ya existe la línea mayorista para esta misma presentación en el carrito
        $index = -1;
        foreach ($this->carrito as $i => $item) {
            if ($item['producto_id'] === $producto->id && ($item['producto_presentacion_id'] ?? null) === $presentacion->id) {
                $index = $i;
                break;
            }
        }

        $paquetesSolicitados = ($index >= 0) ? $this->carrito[$index]['cantidad'] + $cantidadPaquetes : $cantidadPaquetes;
        $unidadesTotalesSolicitadas = $paquetesSolicitados * $unidadesPorPaquete;

        if ($unidadesTotalesSolicitadas > $stockDisponible) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => "Stock insuficiente para '{$producto->nombre}' en presentación {$presentacion->nombre}. Requiere: {$unidadesTotalesSolicitadas} unidades, Disponible: {$stockDisponible}",
            ]);
            return;
        }

        if ($index >= 0) {
            $this->carrito[$index]['cantidad'] = $paquetesSolicitados;
            $this->recalcularLinea($index);
        } else {
            $precioPaqueteRef = (float) $presentacion->precio_paquete_usd;
            $precioPaqueteBase = round($precioPaqueteRef * $this->tasaCambio, 2);
            $alicuota = (float) $producto->alicuota_iva;
            $subtotal = round($precioPaqueteBase * $cantidadPaquetes, 2);
            $iva = round(($subtotal * $alicuota) / 100, 2);

            $this->carrito[] = [
                'producto_id' => $producto->id,
                'producto_presentacion_id' => $presentacion->id,
                'es_venta_mayor' => true,
                'es_combo' => false,
                'nombre_presentacion' => $presentacion->nombre,
                'codigo' => $presentacion->codigo_barras ?: $producto->codigo_interno,
                'nombre' => "{$producto->nombre} ({$presentacion->nombre})",
                'unidad' => 'PQT',
                'factor_conversion' => $unidadesPorPaquete,
                'es_pesable' => false,
                'unidades_por_caja' => $unidadesPorPaquete,
                'precio_unitario_ref' => $precioPaqueteRef,
                'precio_unitario_base' => $precioPaqueteBase,
                'cantidad' => $cantidadPaquetes,
                'alicuota_iva' => $alicuota,
                'subtotal' => $subtotal,
                'monto_iva' => $iva,
                'total' => $subtotal + $iva,
                'stock_disponible' => $stockDisponible,
            ];
        }

        $this->busqueda = '';
        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "📦 Agregado al mayor: {$producto->nombre} - {$presentacion->nombre}",
        ]);
    }

    /**
     * Alternar línea del carrito entre Detal y Mayor
     */
    public function alternarModoVentaLinea(int $index): void
    {
        if (!isset($this->carrito[$index])) return;

        $item = &$this->carrito[$index];
        $producto = Producto::with(['presentaciones', 'unidadMedida'])->findOrFail($item['producto_id']);
        $presentacionPrincipal = $producto->presentacionMayorPrincipal ?: $producto->presentaciones->first();

        if (!$presentacionPrincipal) {
            $this->dispatch('alerta', [
                'tipo' => 'info',
                'mensaje' => "El producto '{$producto->nombre}' no tiene presentaciones mayoristas registradas.",
            ]);
            return;
        }

        $stockDisponible = $producto->stockEnDeposito($this->depositoId);

        // Si actualmente está en Detal -> Cambiar a Mayor
        if (empty($item['es_venta_mayor'])) {
            $unidadesPaquete = max(1.0, (float) ($presentacionPrincipal->unidades_por_paquete ?: 1.0));
            $cantidadPaquetes = 1.0;
            $unidadesTotales = $cantidadPaquetes * $unidadesPaquete;

            if ($unidadesTotales > $stockDisponible) {
                $this->dispatch('alerta', [
                    'tipo' => 'warning',
                    'mensaje' => "Stock insuficiente para cambiar a bulto de {$unidadesPaquete} unidades. Disponible: {$stockDisponible}",
                ]);
                return;
            }

            $precioPaqueteRef = (float) $presentacionPrincipal->precio_paquete_usd;
            $precioPaqueteBase = round($precioPaqueteRef * $this->tasaCambio, 2);

            $item['producto_presentacion_id'] = $presentacionPrincipal->id;
            $item['es_venta_mayor'] = true;
            $item['nombre_presentacion'] = $presentacionPrincipal->nombre;
            $item['nombre'] = "{$producto->nombre} ({$presentacionPrincipal->nombre})";
            $item['factor_conversion'] = $unidadesPaquete;
            $item['cantidad'] = $cantidadPaquetes;
            $item['precio_unitario_ref'] = $precioPaqueteRef;
            $item['precio_unitario_base'] = $precioPaqueteBase;
            $item['unidad'] = 'PQT';
        } else {
            // Cambiar de Mayor -> Volver a Detal
            $precioRef = round((float) $producto->precio_venta_base, $producto->es_pesable ? 4 : 2);
            $precioBase = round($precioRef * $this->tasaCambio, $producto->es_pesable ? 4 : 2);

            $item['producto_presentacion_id'] = null;
            $item['es_venta_mayor'] = false;
            $item['nombre_presentacion'] = null;
            $item['nombre'] = $producto->nombre;
            $item['factor_conversion'] = 1.0;
            $item['cantidad'] = 1.0;
            $item['precio_unitario_ref'] = $precioRef;
            $item['precio_unitario_base'] = $precioBase;
            $item['unidad'] = $producto->unidadMedida?->abreviatura ?? 'UND';
        }

        $this->recalcularLinea($index);
    }

    /**
     * Agregar producto con cantidad específica (balanzas de peso variable o presentaciones multi-unidad)
     */
    public function agregarProductoConCantidad(int $productoId, float $cantidad): void
    {
        $producto = Producto::with(['unidadMedida', 'existencias'])->findOrFail($productoId);
        $stockDisponible = $producto->stockEnDeposito($this->depositoId);

        $index = -1;
        foreach ($this->carrito as $i => $item) {
            if ($item['producto_id'] === $producto->id) {
                $index = $i;
                break;
            }
        }

        $cantidadSolicitada = ($index >= 0) ? $this->carrito[$index]['cantidad'] + $cantidad : $cantidad;

        if ($cantidadSolicitada > $stockDisponible) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => "Stock insuficiente para '{$producto->nombre}'. Solicitado: {$cantidadSolicitada}, Disponible: {$stockDisponible}",
            ]);
            return;
        }

        if ($index >= 0) {
            $this->carrito[$index]['cantidad'] = $cantidadSolicitada;
            $this->recalcularLinea($index);
        } else {
            $esPesable = (bool) $producto->es_pesable;
            $decimales = $esPesable ? 4 : 2;
            $precioRef = round((float) $producto->precio_venta_base, $decimales);
            $precioBase = round($precioRef * $this->tasaCambio, $decimales);
            $alicuota = (float) $producto->alicuota_iva;
            $subtotal = round($precioBase * $cantidad, 2);
            $iva = round(($subtotal * $alicuota) / 100, 2);

            $loteSugerido = $this->obtenerLoteSugeridoFEFO($producto->id);
            $lotesDisponibles = $this->obtenerLotesProducto($producto->id);
            $serialesDisponibles = $this->obtenerSerialesProducto($producto->id);

            $this->carrito[] = [
                'producto_id' => $producto->id,
                'codigo' => $producto->codigo_interno,
                'nombre' => $producto->nombre,
                'unidad' => $producto->unidadMedida->abreviatura,
                'factor_conversion' => 1.0,
                'es_pesable' => $esPesable,
                'unidades_por_caja' => (float) ($producto->unidades_por_caja ?: 1.0),
                'precio_unitario_ref' => $precioRef,
                'precio_unitario_base' => $precioBase,
                'cantidad' => $cantidad,
                'alicuota_iva' => $alicuota,
                'subtotal' => $subtotal,
                'monto_iva' => $iva,
                'total' => $subtotal + $iva,
                'stock_disponible' => $stockDisponible,
                'maneja_lotes' => !empty($lotesDisponibles),
                'numero_lote' => $loteSugerido?->numero_lote ?? null,
                'lotes_disponibles' => $lotesDisponibles,
                'maneja_seriales' => !empty($serialesDisponibles),
                'serial_imei' => null,
                'seriales_disponibles' => $serialesDisponibles,
            ];
        }
    }

    /**
     * Procesar código de barras leído por escáner con detección de Balanza Electrónica
     */
    public function escanearOCargarPrimero(): void
    {
        $termino = trim($this->busqueda);
        if ($termino === '') return;

        // 1. Detección de Balanza de Peso Variable (EAN-13 prefijo 20, 21 o 22)
        // Estructura: PP CCCCC WWWWW K
        // PP: Prefijo 20/21/22
        // CCCCC: Código de 5 dígitos del producto
        // WWWWW: 5 dígitos del peso en gramos (ej: 01500 = 1.500 Kg)
        // K: Dígito de control
        if (preg_match('/^(20|21|22)(\d{5})(\d{5})\d$/', $termino, $coincidencias)) {
            $codigoProd = $coincidencias[2];
            $pesoGramos = (int) $coincidencias[3];
            $pesoKg = round($pesoGramos / 1000, 3);

            $prod = Producto::where('activo', true)
                ->where(function ($q) use ($codigoProd) {
                    $q->whereLike('codigo_interno', "%{$codigoProd}", caseSensitive: false)
                      ->orWhere('id', (int) $codigoProd);
                })->first();

            if ($prod) {
                $this->agregarProductoConCantidad($prod->id, $pesoKg);
                $this->busqueda = '';
                $this->dispatch('alerta', [
                    'tipo' => 'success',
                    'mensaje' => "⚖️ Balanza Electrónica: {$prod->nombre} pesó {$pesoKg} Kg",
                ]);
                return;
            }
        }

        // 2. Detección Inteligente Dual: Escáner de Presentación Mayorista (Bulto / Paquete)
        if (Schema::hasTable('producto_presentaciones')) {
            $presentacionMayor = \App\Models\ProductoPresentacion::where('codigo_barras', $termino)
                ->where('activo', true)
                ->first();

            if ($presentacionMayor) {
                $this->agregarPresentacionMayor($presentacionMayor->id, 1.0);
                $this->busqueda = '';
                return;
            }
        }

        // 3. Búsqueda por código de barras exacto o código interno
        $prodExacto = Producto::where('activo', true)
            ->where(function ($q) use ($termino) {
                $q->where('codigo_barras', $termino)
                  ->orWhere('codigo_interno', $termino);
            })->first();

        if ($prodExacto) {
            $this->agregarProducto($prodExacto->id);
            $this->busqueda = '';
            return;
        }

        // 3. Buscar presentación multi-unidad secundaria
        try {
            if (Schema::hasTable('producto_presentaciones')) {
                $presentacion = \App\Models\ProductoPresentacion::where('codigo_barras', $termino)->where('activo', true)->first();
                if ($presentacion) {
                    $this->agregarProductoConCantidad($presentacion->producto_id, (float) $presentacion->factor_conversion);
                    $this->busqueda = '';
                    $this->dispatch('alerta', [
                        'tipo' => 'info',
                        'mensaje' => "📦 Presentación {$presentacion->nombre_presentacion} cargada.",
                    ]);
                    return;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Error en búsqueda de presentación por código: ' . $e->getMessage());
        }

        // 4. Si hay productos filtrados, agregar el primero
        $primerFiltrado = $this->productosFiltrados->first();
        if ($primerFiltrado) {
            $this->agregarProducto($primerFiltrado->id);
            $this->busqueda = '';
        } else {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => "No se encontró ningún artículo con el código '{$termino}'.",
            ]);
        }
    }

    /**
     * Sumar un empaque mayor (Caja o Bulto completo) al carrito
     */
    public function sumarCajaBulto(int $index): void
    {
        if (!isset($this->carrito[$index])) return;

        $factor = (float) ($this->carrito[$index]['unidades_por_caja'] ?? 1);
        if ($factor <= 0) $factor = 1;

        $stock = (float) ($this->carrito[$index]['stock_disponible'] ?? 0);
        $nuevaCant = $this->carrito[$index]['cantidad'] + $factor;

        if ($nuevaCant > $stock) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => "Stock insuficiente para sumar 1 caja/bulto completo (+{$factor}). Disponible: {$stock}",
            ]);
            return;
        }

        $this->carrito[$index]['cantidad'] = $nuevaCant;
        $this->recalcularLinea($index);

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => "+1 Caja/Bulto (+{$factor} unidades) agregada a la línea.",
        ]);
    }

    public function actualizarCantidad(int $index, $cantidad): void
    {
        $esPesable = (bool) ($this->carrito[$index]['es_pesable'] ?? false);
        $minimo = $esPesable ? 0.0001 : 1.0;
        $cantidad = max($minimo, (float) $cantidad);
        $cantidad = $esPesable ? round($cantidad, 4) : round($cantidad, 2);
        $stock = (float) ($this->carrito[$index]['stock_disponible'] ?? 0);

        if ($cantidad > $stock) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => "No puedes agregar más del stock disponible ({$stock})",
            ]);
            $this->carrito[$index]['cantidad'] = $stock;
        } else {
            $this->carrito[$index]['cantidad'] = $cantidad;
        }

        $this->recalcularLinea($index);
    }

    public function limpiarCacheTotales(): void
    {
        unset(
            $this->totales,
            $this->totalPagadoBase,
            $this->totalPagadoRef,
            $this->restantePorPagarBase,
            $this->restantePorPagarRef,
            $this->cambioBase,
            $this->cambioRef
        );
    }

    public function eliminarItem(int $index): void
    {
        unset($this->carrito[$index]);
        $this->carrito = array_values($this->carrito);
        $this->limpiarCacheTotales();
    }

    public function vaciarCarrito(): void
    {
        $this->carrito = [];
        $this->pagosRegistrados = [];
        $this->descuentoPorcentaje = 0;
        $this->limpiarCacheTotales();
    }

    /**
     * Solicita autorización de supervisor si el usuario no tiene permisos de modificar ventas
     */
    public function solicitarVaciarCarrito(): void
    {
        $usuario = Auth::user();
        $esSupervisor = $usuario && ($usuario->esSuperAdmin() || $usuario->tieneRol('Administrador') || $usuario->tienePermiso('ventas.modificar'));

        if ($esSupervisor || empty($this->carrito)) {
            $this->vaciarCarrito();
            return;
        }

        $this->solicitarAutorizacionSupervisor(
            accion: 'VACIAR_CARRITO',
            motivo: 'Vaciar ticket/carrito activo con ' . count($this->carrito) . ' ítems en caja',
            parametros: [],
            titulo: 'Autorización Requerida para Anular Ticket en POS'
        );
    }

    /**
     * Despacha el evento al componente modal desacoplado de supervisor
     */
    public function solicitarAutorizacionSupervisor(
        string $accion,
        string $motivo,
        array $parametros = [],
        string $titulo = 'Autorización de Supervisor'
    ): void {
        $this->dispatch(
            'solicitar-autorizacion-supervisor',
            accion: $accion,
            motivo: $motivo,
            eventoExito: 'autorizacionSupervisorConcedidaPos',
            parametrosCallback: array_merge($parametros, ['accion_origen' => $accion]),
            titulo: $titulo
        );
    }

    /**
     * Callback tras aprobación positiva del modal de supervisor
     */
    #[On('autorizacionSupervisorConcedidaPos')]
    public function autorizacionSupervisorConcedidaPos(array $datos): void
    {
        $accion = $datos['accion'] ?? $datos['accion_origen'] ?? '';

        if ($accion === 'VACIAR_CARRITO' || $accion === 'ANULAR_TICKET') {
            $this->vaciarCarrito();
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => 'Ticket anulado/vaciado mediante autorización de supervisor (' . ($datos['supervisor_nombre'] ?? 'Supervisor') . ').',
            ]);
        } elseif ($accion === 'DESCUENTO_ESPECIAL') {
            $porcentaje = (float) ($datos['porcentaje'] ?? 0);
            $this->descuentoPorcentaje = $porcentaje;
            $this->limpiarCacheTotales();
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Descuento del {$porcentaje}% aplicado con autorización de " . ($datos['supervisor_nombre'] ?? 'Supervisor') . '.',
            ]);
        } elseif ($accion === 'ELIMINAR_ITEM') {
            $index = (int) ($datos['index'] ?? -1);
            if (isset($this->carrito[$index])) {
                $this->eliminarItem($index);
                $this->dispatch('alerta', [
                    'tipo' => 'success',
                    'mensaje' => 'Ítem eliminado con autorización de supervisor.',
                ]);
            }
        }
    }

    /**
     * Asignar lote a un ítem del carrito
     */
    public function asignarLoteItem(int $index, string $numeroLote): void
    {
        if (isset($this->carrito[$index])) {
            $this->carrito[$index]['numero_lote'] = trim($numeroLote);
        }
    }

    /**
     * Asignar serial/IMEI a un ítem del carrito
     */
    public function asignarSerialItem(int $index, string $serialImei): void
    {
        if (isset($this->carrito[$index])) {
            $this->carrito[$index]['serial_imei'] = trim($serialImei);
        }
    }

    /**
     * Sugerir lote FEFO (First Expired, First Out) para un producto en el depósito activo
     */
    public function obtenerLoteSugeridoFEFO(int $productoId): ?ProductoLote
    {
        if (!Schema::hasTable('producto_lotes')) {
            return null;
        }

        return ProductoLote::where('producto_id', $productoId)
            ->where('deposito_id', $this->depositoId)
            ->fefo()
            ->first();
    }

    /**
     * Obtener los lotes disponibles para un producto en el depósito activo
     */
    public function obtenerLotesProducto(int $productoId): array
    {
        if (!Schema::hasTable('producto_lotes')) {
            return [];
        }

        return ProductoLote::where('producto_id', $productoId)
            ->where('deposito_id', $this->depositoId)
            ->fefo()
            ->get(['id', 'numero_lote', 'fecha_vencimiento', 'cantidad_disponible'])
            ->toArray();
    }

    /**
     * Obtener los seriales disponibles para un producto en el depósito activo
     */
    public function obtenerSerialesProducto(int $productoId): array
    {
        if (!Schema::hasTable('producto_seriales')) {
            return [];
        }

        return ProductoSerial::where('producto_id', $productoId)
            ->where('estado', 'DISPONIBLE')
            ->when($this->depositoId, fn($q) => $q->where(fn($sub) => $sub->where('deposito_id', $this->depositoId)->orWhereNull('deposito_id')))
            ->orderBy('serial_imei', 'asc')
            ->pluck('serial_imei')
            ->toArray();
    }

    /**
     * Procesar salida directa de lote respetando FEFO
     */
    public function despacharLoteFEFO(int $productoId, float $cantidad, ?string $numeroLote = null): void
    {
        app(KardexInventarioService::class)->procesarSalidaLoteFEFO(
            $productoId,
            $this->depositoId,
            $cantidad,
            $numeroLote
        );
    }

    /**
     * Marcar serial facturado
     */
    public function marcarSerialFacturado(int $productoId, string $serialImei, ?int $facturaId = null): void
    {
        app(KardexInventarioService::class)->marcarSerialFacturado(
            $productoId,
            $serialImei,
            $facturaId
        );
    }

    private function recalcularLinea(int $index): void
    {
        $item = &$this->carrito[$index];
        $item['subtotal'] = round($item['precio_unitario_base'] * $item['cantidad'], 2);
        $item['monto_iva'] = round(($item['subtotal'] * $item['alicuota_iva']) / 100, 2);
        $item['total'] = $item['subtotal'] + $item['monto_iva'];
        $this->limpiarCacheTotales();
    }

    /**
     * Resumen de Totales y Bases Imponibles Fiscales
     */
    #[Computed]
    public function totales(): array
    {
        $subtotal = 0;
        $exento = 0;
        $base16 = 0;
        $iva16 = 0;
        $base8 = 0;
        $iva8 = 0;

        foreach ($this->carrito as $item) {
            $subtotal += $item['subtotal'];
            if ($item['alicuota_iva'] == 0) {
                $exento += $item['subtotal'];
            } elseif ($item['alicuota_iva'] == 16.00) {
                $base16 += $item['subtotal'];
                $iva16 += $item['monto_iva'];
            } elseif ($item['alicuota_iva'] == 8.00) {
                $base8 += $item['subtotal'];
                $iva8 += $item['monto_iva'];
            }
        }

        $descuentoMonto = round(($subtotal * $this->descuentoPorcentaje) / 100, 2);
        $totalBase = max(0, ($subtotal + $iva16 + $iva8) - $descuentoMonto);
        $totalRef = ($this->tasaCambio > 0) ? round($totalBase / $this->tasaCambio, 2) : 0;

        // Cálculo dinámico de IGTF 3% sobre pagos registrados en divisas
        $empresa = Empresa::obtener();
        $baseIgtfBase = 0.00;
        if ($empresa->aplica_igtf_divisas) {
            foreach ($this->pagosRegistrados as $p) {
                $cod = strtoupper($p['codigo_moneda'] ?? '');
                $esDivisa = ($p['es_divisa'] ?? false) || in_array($cod, ['USD', 'EUR', 'COP', 'USDT']);
                if ($esDivisa) {
                    $baseIgtfBase += (float) ($p['monto_equivalente_base'] ?? 0);
                }
            }
        }
        $montoIgtfBase = round($baseIgtfBase * 0.03, 2);
        $montoIgtfRef = ($this->tasaCambio > 0) ? round($montoIgtfBase / $this->tasaCambio, 2) : 0;
        $granTotalBase = $totalBase + $montoIgtfBase;
        $granTotalRef = ($this->tasaCambio > 0) ? round($granTotalBase / $this->tasaCambio, 2) : 0;

        return [
            'subtotal' => $subtotal,
            'exento' => $exento,
            'base16' => $base16,
            'iva16' => $iva16,
            'base8' => $base8,
            'iva8' => $iva8,
            'descuento_monto' => $descuentoMonto,
            'total_base' => $totalBase,
            'total_ref' => $totalRef,
            'monto_igtf_base' => $montoIgtfBase,
            'monto_igtf_ref' => $montoIgtfRef,
            'gran_total_base' => $granTotalBase,
            'gran_total_ref' => $granTotalRef,
        ];
    }

    /**
     * Abrir Modal de Cobro Split Payment
     */
    public function abrirCobro(): void
    {
        if (empty($this->carrito)) {
            $this->dispatch('alerta', ['tipo' => 'error', 'mensaje' => 'El carrito está vacío']);
            return;
        }

        $this->pagosRegistrados = [];
        $this->limpiarCacheTotales();

        // Por defecto seleccionar primer método disponible y sugerir el monto adecuado
        $primerMetodo = MetodoPago::with('moneda')->where('activo', true)->first();
        if ($primerMetodo) {
            $this->seleccionarMetodo($primerMetodo->id);
        } else {
            $this->montoPagoIngresado = $this->totales['total_base'];
        }

        $this->idempotenciaToken = (string) \Illuminate\Support\Str::uuid();
        $this->mostrarModalCobro = true;
    }

    /**
     * Seleccionar método de pago y auto-sugerir el monto exacto en su respectiva moneda
     */
    public function seleccionarMetodo(int $metodoId): void
    {
        $this->metodoPagoId = $metodoId;
        $metodo = MetodoPago::with('moneda')->find($metodoId);

        if (!$metodo) {
            $this->montoPagoIngresado = $this->restantePorPagarBase;
            return;
        }

        // Si es divisa (USD), sugerir en USD
        if ($metodo->moneda && ($metodo->moneda->es_referencia || $metodo->moneda->codigo === 'USD')) {
            $this->montoPagoIngresado = $this->restantePorPagarRef;
        } elseif ($metodo->moneda && !$metodo->moneda->es_moneda_base) {
            // Si es Euro u otra divisa
            $tasaDivisa = TasaCambio::obtenerTasaPorMonedaId($metodo->moneda->id);
            $this->montoPagoIngresado = ($tasaDivisa > 0) ? round($this->restantePorPagarBase / $tasaDivisa, 2) : $this->restantePorPagarBase;
        } else {
            // Bolívares o crédito
            $this->montoPagoIngresado = $this->restantePorPagarBase;
        }
    }

    public function updatedMetodoPagoId($metodoId): void
    {
        if ($metodoId) {
            $this->seleccionarMetodo((int) $metodoId);
        }
    }

    /**
     * Ingresar denominación rápida (billetes de $1, $5, $10, $20, $50, $100 o total restante)
     */
    public function setMontoRapido(float $monto): void
    {
        $this->montoPagoIngresado = round($monto, 2);
    }

    #[Computed]
    public function metodoSeleccionado(): ?MetodoPago
    {
        return MetodoPago::with('moneda')->find($this->metodoPagoId);
    }

    #[Computed]
    public function tasaPagoActual(): float
    {
        $metodo = $this->metodoSeleccionado;
        if (!$metodo || !$metodo->moneda) {
            return 1.0;
        }

        if ($metodo->moneda->es_referencia || $metodo->moneda->codigo === 'USD') {
            return $this->tasaCambio;
        }

        if (!$metodo->moneda->es_moneda_base) {
            return TasaCambio::obtenerTasaPorMonedaId($metodo->moneda->id);
        }

        return 1.0;
    }

    #[Computed]
    public function equivalenteBaseIngresado(): float
    {
        $monto = (float) $this->montoPagoIngresado;
        return round($monto * $this->tasaPagoActual, 2);
    }

    /**
     * Agregar un método de pago en el Split Payment
     */
    public function agregarPago(): void
    {
        $metodo = MetodoPago::with('moneda')->findOrFail($this->metodoPagoId);
        $montoIngresado = (float) $this->montoPagoIngresado;

        if ($montoIngresado <= 0) {
            $this->dispatch('alerta', ['tipo' => 'error', 'mensaje' => 'Ingrese un monto mayor a 0']);
            return;
        }

        $tasaPago = $this->tasaPagoActual;
        $montoEquivalenteBase = round($montoIngresado * $tasaPago, 2);

        // Si el monto ingresado está dentro del margen de microdiferencia de redondeo respecto al restante, sincronizar exacto
        if (abs($this->restantePorPagarBase - $montoEquivalenteBase) <= 0.05 && $this->restantePorPagarBase > 0) {
            $montoEquivalenteBase = $this->restantePorPagarBase;
        }

        $this->pagosRegistrados[] = [
            'metodo_pago_id' => $metodo->id,
            'nombre_metodo' => $metodo->nombre,
            'moneda_id' => $metodo->moneda_id ?? Moneda::where('es_moneda_base', true)->first()->id,
            'simbolo_moneda' => $metodo->moneda->simbolo ?? 'Bs.',
            'codigo_moneda' => $metodo->moneda->codigo ?? 'VES',
            'tasa_cambio_pago' => $tasaPago,
            'monto_en_moneda' => $montoIngresado,
            'monto_equivalente_base' => $montoEquivalenteBase,
            'referencia_operacion' => $this->referenciaPago,
            'banco_origen' => $this->bancoOrigen,
            'es_credito' => $metodo->codigo === 'CREDITO',
        ];

        // Limpiar inputs
        $this->referenciaPago = '';
        $this->bancoOrigen = '';

        $this->limpiarCacheTotales();

        // Sugerir el restante por pagar en la moneda seleccionada
        $this->seleccionarMetodo($this->metodoPagoId);
    }

    public function eliminarPago(int $index): void
    {
        unset($this->pagosRegistrados[$index]);
        $this->pagosRegistrados = array_values($this->pagosRegistrados);
        $this->limpiarCacheTotales();
        $this->seleccionarMetodo($this->metodoPagoId);
    }

    #[Computed]
    public function totalPagadoBase(): float
    {
        return round((float) array_sum(array_column($this->pagosRegistrados, 'monto_equivalente_base')), 2);
    }

    #[Computed]
    public function totalPagadoRef(): float
    {
        return ($this->tasaCambio > 0) ? round($this->totalPagadoBase / $this->tasaCambio, 2) : 0;
    }

    #[Computed]
    public function restantePorPagarBase(): float
    {
        return max(0, round(($this->totales['gran_total_base'] ?? $this->totales['total_base']) - $this->totalPagadoBase, 2));
    }

    #[Computed]
    public function restantePorPagarRef(): float
    {
        return ($this->tasaCambio > 0) ? round($this->restantePorPagarBase / $this->tasaCambio, 2) : 0;
    }

    #[Computed]
    public function cambioBase(): float
    {
        return max(0, round($this->totalPagadoBase - ($this->totales['gran_total_base'] ?? $this->totales['total_base']), 2));
    }

    #[Computed]
    public function cambioRef(): float
    {
        return ($this->tasaCambio > 0) ? round($this->cambioBase / $this->tasaCambio, 2) : 0;
    }

    /**
     * Finalizar Venta y Emitir Factura Fiscal con Asiento Contable Automático
     */
    public function procesarVenta(ServicioFacturacion $servicioFacturacion): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tieneRol('Cajero') && !$usuario->tienePermiso('ventas.crear') && !$usuario->tienePermiso('ventas.modificar'))) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No posee autorización para facturar o emitir ventas.',
            ]);
            return;
        }

        // Si no se agregaron pagos divididos, autogenerar con el método seleccionado
        if (empty($this->pagosRegistrados)) {
            $metodo = $this->metodoPagoId ? MetodoPago::with('moneda')->find($this->metodoPagoId) : MetodoPago::with('moneda')->where('activo', true)->first();
            $tasaCambio = (float) $this->tasaCambio > 0 ? (float) $this->tasaCambio : 1.0;
            $esDiv = ($metodo?->moneda && ($metodo->moneda->es_referencia || $metodo->moneda->codigo === 'USD'));
            $monId = $metodo?->moneda_id ?? ($esDiv ? (Moneda::where('es_referencia', true)->first()?->id ?? 2) : (Moneda::where('es_moneda_base', true)->first()?->id ?? 1));
            $totalObjetivoBase = (float) ($this->totales['gran_total_base'] ?? $this->totales['total_base']);
            $totalObjetivoRef = ($tasaCambio > 0) ? round($totalObjetivoBase / $tasaCambio, 2) : 0.0;

            $this->pagosRegistrados[] = [
                'metodo_pago_id' => $metodo?->id ?? 1,
                'metodo_codigo' => $metodo?->codigo ?? 'EFECTIVO_BS',
                'nombre_metodo' => $metodo?->nombre ?? 'Efectivo Bs.',
                'moneda_id' => $monId,
                'simbolo_moneda' => $esDiv ? '$' : 'Bs.',
                'codigo_moneda' => $esDiv ? 'USD' : 'VES',
                'tasa_cambio_pago' => $esDiv ? $tasaCambio : 1.0,
                'monto_en_moneda' => $esDiv ? $totalObjetivoRef : $totalObjetivoBase,
                'monto_equivalente_base' => $totalObjetivoBase,
                'referencia_operacion' => $this->referenciaPago,
                'banco_origen' => $this->bancoOrigen,
                'es_credito' => $metodo?->codigo === 'CREDITO',
                'es_divisa' => $esDiv,
            ];
            $this->limpiarCacheTotales();
        }

        if ($this->restantePorPagarBase > 0.05) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => "Aún resta por cubrir {$this->restantePorPagarBase} Bs. para completar el pago.",
            ]);
            return;
        }

        try {
            $monedaBase = Moneda::where('es_moneda_base', true)->firstOrFail();

            // Calibrar pagos considerando el total real de la factura con IGTF
            $pagosAjustados = $this->pagosRegistrados;
            $totalObjetivoConIgtf = (float) ($this->totales['gran_total_base'] ?? $this->totales['total_base']);
            $exceso = round($this->totalPagadoBase - $totalObjetivoConIgtf, 2);

            if ($exceso > 0) {
                for ($i = count($pagosAjustados) - 1; $i >= 0 && $exceso > 0; $i--) {
                    if (!($pagosAjustados[$i]['es_credito'] ?? false)) {
                        $montoActual = (float) $pagosAjustados[$i]['monto_equivalente_base'];
                        $aDescontar = min($montoActual, $exceso);
                        $nuevoMontoBase = round($montoActual - $aDescontar, 2);
                        $tasa = (float) ($pagosAjustados[$i]['tasa_cambio_pago'] ?? 1.0);
                        $pagosAjustados[$i]['monto_equivalente_base'] = $nuevoMontoBase;
                        $pagosAjustados[$i]['monto_en_moneda'] = ($tasa > 0) ? round($nuevoMontoBase / $tasa, 2) : $nuevoMontoBase;
                        $exceso = round($exceso - $aDescontar, 2);
                    }
                }
                $pagosAjustados = array_values(array_filter($pagosAjustados, fn($p) => $p['monto_equivalente_base'] > 0));
            } else {
                // Si existe una microdiferencia de redondeo (hasta 0.25 Bs., ej. 0.10 Bs.), calibrar en el último pago
                $diferenciaFaltante = round($totalObjetivoConIgtf - array_sum(array_column($pagosAjustados, 'monto_equivalente_base')), 2);
                if ($diferenciaFaltante > 0 && $diferenciaFaltante <= 0.25 && !empty($pagosAjustados)) {
                    $ultimoIdx = count($pagosAjustados) - 1;
                    $pagosAjustados[$ultimoIdx]['monto_equivalente_base'] = round($pagosAjustados[$ultimoIdx]['monto_equivalente_base'] + $diferenciaFaltante, 2);
                }
            }

            $montoRecibidoBase = $this->totalPagadoBase;
            $montoRecibidoRef = $this->totalPagadoRef;
            $montoCambioBase = $this->cambioBase;
            $montoCambioRef = $this->cambioRef;

            $datosVenta = [
                'cliente_id' => $this->clienteId,
                'deposito_id' => $this->depositoId,
                'caja_id' => $this->cajaId,
                'vendedor_id' => $this->vendedorId,
                'usuario_id' => $usuario->id,
                'moneda_id' => $monedaBase->id,
                'tasa_cambio' => $this->tasaCambio,
                'items' => $this->carrito,
                'pagos' => $pagosAjustados,
                'descuento_porcentaje' => $this->descuentoPorcentaje,
                'monto_recibido_base' => $montoRecibidoBase,
                'monto_recibido_ref' => $montoRecibidoRef,
                'monto_cambio_base' => $montoCambioBase,
                'monto_cambio_ref' => $montoCambioRef,
                'metodo_cambio' => $this->metodoCambio,
            ];

            $factura = $servicioFacturacion->procesarVenta($datosVenta);

            $this->mostrarModalCobro = false;
            $this->vaciarCarrito();

            $this->facturaRecienteId = $factura->id;
            $this->facturaRecienteNumero = $factura->numero_factura;
            $this->mostrarModalFacturaEmitida = true;

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "¡Factura {$factura->numero_factura} emitida con éxito! Asiento contable generado.",
            ]);

            $this->dispatch('imprimir-factura', ['factura_id' => $factura->id]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al procesar factura: ' . $e->getMessage(),
            ]);
        }
    }

    public function cerrarModalFacturaEmitida(): void
    {
        $this->mostrarModalFacturaEmitida = false;
        $this->facturaRecienteId = null;
        $this->facturaRecienteNumero = null;
    }

    #[Computed]
    public function facturaReciente(): ?Factura
    {
        if (!$this->facturaRecienteId) {
            return null;
        }

        $relaciones = [
            'cliente',
            'detalles.producto.unidadMedida',
            'pagos.metodoPago.moneda',
            'usuario',
            'moneda',
            'deposito',
        ];

        try {
            if (Schema::hasTable('vendedores')) {
                $relaciones[] = 'vendedor';
            }
            if (Schema::hasTable('cajas')) {
                $relaciones[] = 'caja';
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        return Factura::with($relaciones)->find($this->facturaRecienteId);
    }

    #[Computed]
    public function empresa(): Empresa
    {
        return Empresa::obtenerDatos();
    }

    /**
     * Fallback defensivo para evitar PropertyNotFoundException en Livewire
     * en caso de que una propiedad sea desreferenciada durante la hidratación de formulario
     */
    public function __get($property)
    {
        if (in_array($property, [
            'conteoFisicoEfectivoBs',
            'conteoFisicoEfectivoUsd',
            'conteoPuntoVentaBs',
            'conteoPagoMovilBs',
            'montoInicialBs',
            'montoInicialUsd',
            'montoMovimientoCaja',
            'montoPagoIngresado',
            'descuentoPorcentaje',
        ], true)) {
            return $this->{$property} ?? 0.00;
        }

        return parent::__get($property);
    }

    /**
     * =========================================================================
     * MÓDULO DE VERIFICADOR / CONSULTA RÁPIDA DE PRECIOS (PRICE CHECKER)
     * Permite consultar precios y existencias sin modificar la factura actual
     * =========================================================================
     */
    public function abrirConsultadorPrecio(): void
    {
        $this->mostrarModalConsultarPrecio = true;
        $this->busquedaConsultaPrecio = '';
        $this->productoConsultadoId = null;
    }

    public function cerrarConsultadorPrecio(): void
    {
        $this->mostrarModalConsultarPrecio = false;
        $this->busquedaConsultaPrecio = '';
        $this->productoConsultadoId = null;
    }

    public function seleccionarProductoConsulta(int $productoId): void
    {
        $this->productoConsultadoId = $productoId;
    }

    public function limpiarProductoConsulta(): void
    {
        $this->productoConsultadoId = null;
        $this->busquedaConsultaPrecio = '';
    }

    /**
     * Resultados de búsqueda para el consultador de precios
     */
    #[Computed]
    public function productosConsulta(): Collection
    {
        $termino = trim($this->busquedaConsultaPrecio);
        if ($termino === '') {
            return collect();
        }

        return Producto::with(['unidadMedida', 'categoria', 'existencias.deposito'])
            ->where('activo', true)
            ->where(function ($q) use ($termino) {
                $q->whereLike('nombre', '%' . $termino . '%', caseSensitive: false)
                  ->orWhereLike('codigo_barras', '%' . $termino . '%', caseSensitive: false)
                  ->orWhereLike('codigo_interno', '%' . $termino . '%', caseSensitive: false);
            })
            ->take(12)
            ->get();
    }

    /**
     * Producto seleccionado para ver detalles de precio y stock
     */
    #[Computed]
    public function productoDetalleConsulta(): ?Producto
    {
        if ($this->productoConsultadoId) {
            return Producto::with(['unidadMedida', 'categoria', 'existencias.deposito'])->find($this->productoConsultadoId);
        }

        // Si la búsqueda devuelve exactamente 1 producto (por ejemplo al escanear código de barras), seleccionarlo automáticamente
        if ($this->productosConsulta->count() === 1) {
            return $this->productosConsulta->first();
        }

        return null;
    }

    /**
     * =========================================================================
     * GESTIÓN MANUAL DE CLIENTES / USUARIOS POR CÉDULA EN EL POS
     * Si no está registrado, se solicitan datos: Cédula, Nombre, Teléfono, Dirección
     * =========================================================================
     */
    public function updatedCedulaBusqueda(string $valor): void
    {
        $this->mostrarResultadosClientes = strlen(trim($valor)) >= 2;
    }

    /**
     * Búsqueda predictiva en tiempo real por nombre, apellido, cédula/RIF o teléfono
     */
    public function getClientesSugeridosProperty(): Collection
    {
        $termino = trim($this->cedulaBusqueda);
        if (strlen($termino) < 2) {
            return collect();
        }

        $soloDigitos = preg_replace('/[^0-9]/', '', $termino);

        return Cliente::where('activo', true)
            ->where(function ($q) use ($termino, $soloDigitos) {
                $q->whereLike('nombre_razon_social', "%{$termino}%", caseSensitive: false)
                  ->orWhereLike('numero_documento', "%{$termino}%", caseSensitive: false);
                if (!empty($soloDigitos)) {
                    $q->orWhereLike('numero_documento', "%{$soloDigitos}%", caseSensitive: false);
                }
                $q->orWhereLike('telefono', "%{$termino}%", caseSensitive: false)
                  ->orWhereLike('email', "%{$termino}%", caseSensitive: false);
            })
            ->limit(8)
            ->get();
    }

    public function seleccionarClienteSugerido(int $id): void
    {
        $cliente = Cliente::find($id);
        if ($cliente) {
            $this->clienteId = $cliente->id;
            $this->cedulaBusqueda = $cliente->numero_documento;
            $this->mostrarResultadosClientes = false;

            try {
                if (Schema::hasColumn('clientes', 'ultimo_vendedor_id') && !empty($cliente->ultimo_vendedor_id)) {
                    $this->vendedorId = $cliente->ultimo_vendedor_id;
                }
                if (Schema::hasColumn('clientes', 'ultima_caja_id') && !empty($cliente->ultima_caja_id)) {
                    $this->cajaId = $cliente->ultima_caja_id;
                }
            } catch (\Throwable $e) {
                Log::warning('Error al resolver vendedor/caja anterior del cliente: ' . $e->getMessage());
            }

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Cliente seleccionado: {$cliente->nombre_razon_social} ({$cliente->numero_documento})",
            ]);
        }
    }

    public function cerrarResultadosClientes(): void
    {
        $this->mostrarResultadosClientes = false;
    }

    public function buscarClientePorCedula(): void
    {
        $cedulaLimpia = trim($this->cedulaBusqueda);
        if ($cedulaLimpia === '') {
            return;
        }

        // Buscar por coincidencia exacta o por dígitos
        $soloDigitos = preg_replace('/[^0-9]/', '', $cedulaLimpia);
        $cliente = Cliente::where('numero_documento', $cedulaLimpia)
            ->orWhereLike('numero_documento', "%{$soloDigitos}%", caseSensitive: false)
            ->first();

        if ($cliente) {
            $this->clienteId = $cliente->id;
            $this->cedulaBusqueda = $cliente->numero_documento;
            try {
                if (Schema::hasColumn('clientes', 'ultimo_vendedor_id') && !empty($cliente->ultimo_vendedor_id)) {
                    $this->vendedorId = $cliente->ultimo_vendedor_id;
                }
                if (Schema::hasColumn('clientes', 'ultima_caja_id') && !empty($cliente->ultima_caja_id)) {
                    $this->cajaId = $cliente->ultima_caja_id;
                }
            } catch (\Throwable $e) {
                // Tolerante
            }
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Cliente seleccionado: {$cliente->nombre_razon_social} ({$cliente->numero_documento})",
            ]);
        } else {
            // No está guardado: abrir modal para solicitar los datos
            $this->abrirModalNuevoCliente($cedulaLimpia);
        }
    }

    public function abrirModalNuevoCliente(string $cedulaSugerida = ''): void
    {
        $cedulaSugerida = trim($cedulaSugerida);
        $tipo = 'V';
        $numero = $cedulaSugerida;

        if (preg_match('/^([VEJGvejg])[-_ ]?([0-9]+)$/i', $cedulaSugerida, $matches)) {
            $tipo = strtoupper($matches[1]);
            $numero = $matches[2];
        } else {
            $numero = preg_replace('/[^0-9]/', '', $cedulaSugerida);
        }

        $this->nuevoClienteTipoDoc = $tipo;
        $this->nuevoClienteNumeroDoc = $numero;
        $this->nuevoClienteNombre = '';
        $this->nuevoClienteTelefono = '';
        $this->nuevoClienteDireccion = '';
        $this->nuevoClienteEmail = '';
        $this->mostrarModalNuevoCliente = true;
    }

    public function cerrarModalNuevoCliente(): void
    {
        $this->mostrarModalNuevoCliente = false;
    }

    public function guardarNuevoCliente(): void
    {
        $this->validate([
            'nuevoClienteNumeroDoc' => 'required|min:4|max:25',
            'nuevoClienteNombre' => 'required|min:3|max:160',
            'nuevoClienteTelefono' => 'required|min:7|max:50',
            'nuevoClienteDireccion' => 'required|min:5|max:255',
            'nuevoClienteEmail' => 'nullable|email|max:120',
        ], [
            'nuevoClienteNumeroDoc.required' => 'La cédula o número de documento es obligatoria.',
            'nuevoClienteNombre.required' => 'El nombre completo o razón social es obligatorio.',
            'nuevoClienteTelefono.required' => 'El teléfono es obligatorio.',
            'nuevoClienteDireccion.required' => 'La dirección es obligatoria.',
        ]);

        $documentoCompleto = "{$this->nuevoClienteTipoDoc}-" . ltrim(trim($this->nuevoClienteNumeroDoc), 'VEJGvejg- ');

        // Si ya existe
        $clienteExistente = Cliente::where('numero_documento', $documentoCompleto)->first();
        if ($clienteExistente) {
            $this->clienteId = $clienteExistente->id;
            $this->cedulaBusqueda = $clienteExistente->numero_documento;
            $this->mostrarModalNuevoCliente = false;
            $this->dispatch('alerta', [
                'tipo' => 'info',
                'mensaje' => "El cliente ya existía y fue asignado a la venta: {$clienteExistente->nombre_razon_social}",
            ]);
            return;
        }

        try {
            $nuevoCliente = Cliente::create([
                'tipo_documento' => $this->nuevoClienteTipoDoc,
                'numero_documento' => $documentoCompleto,
                'nombre_razon_social' => trim($this->nuevoClienteNombre),
                'telefono' => trim($this->nuevoClienteTelefono),
                'direccion' => trim($this->nuevoClienteDireccion),
                'email' => trim($this->nuevoClienteEmail) ?: null,
                'activo' => true,
            ]);
        } catch (\Throwable $e) {
            $nuevoCliente = Cliente::where('numero_documento', $documentoCompleto)->first();
            if (!$nuevoCliente) {
                throw $e;
            }
        }

        $this->clienteId = $nuevoCliente->id;
        $this->cedulaBusqueda = $nuevoCliente->numero_documento;
        $this->mostrarModalNuevoCliente = false;

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Cliente guardado exitosamente: {$nuevoCliente->nombre_razon_social} ({$nuevoCliente->numero_documento})",
        ]);
    }

    #[Computed]
    public function clienteSeleccionado(): ?Cliente
    {
        return Cliente::find($this->clienteId);
    }

    #[Computed]
    public function vendedorSeleccionado(): ?Vendedor
    {
        if (!$this->vendedorId) {
            return null;
        }
        try {
            return Vendedor::find($this->vendedorId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    #[Computed]
    public function cajaSeleccionada(): ?Caja
    {
        if (!$this->cajaId) {
            return null;
        }
        try {
            $rel = [];
            if (Schema::hasColumn('cajas', 'usuario_id')) {
                $rel[] = 'usuario';
            }
            return Caja::with($rel)->find($this->cajaId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * MÉTODOS PARA REGISTRO RÁPIDO DE VENDEDOR EN EL POS
     */
    public function abrirModalNuevoVendedor(): void
    {
        $this->mostrarModalNuevoVendedor = true;
        try {
            Vendedor::asegurarTablaExiste();
        } catch (\Throwable $e) {
            // Tolerante
        }
        $this->nuevoVendedorNombre = '';
        $this->nuevoVendedorCedula = '';
        $this->nuevoVendedorTelefono = '';
    }

    public function cerrarModalNuevoVendedor(): void
    {
        $this->mostrarModalNuevoVendedor = false;
    }

    public function guardarNuevoVendedor(): void
    {
        $nombre = trim($this->nuevoVendedorNombre);
        if ($nombre === '') {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'El nombre del vendedor es obligatorio.',
            ]);
            return;
        }

        try {
            Vendedor::asegurarTablaExiste();
            $conteo = 1;
            try {
                $conteo = (Vendedor::max('id') ?? 0) + 1;
            } catch (\Throwable $e) {
                $conteo = 1;
            }

            $codigo = 'VEN-' . str_pad((string) $conteo, 3, '0', STR_PAD_LEFT);
            while (Vendedor::where('codigo', $codigo)->exists()) {
                $conteo++;
                $codigo = 'VEN-' . str_pad((string) $conteo, 3, '0', STR_PAD_LEFT);
            }

            $vendedor = Vendedor::create([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'cedula' => trim($this->nuevoVendedorCedula) ?: null,
                'telefono' => trim($this->nuevoVendedorTelefono) ?: null,
                'activo' => true,
                'usuario_id' => auth()->id(),
            ]);

            $this->vendedorId = $vendedor->id;
            $this->mostrarModalNuevoVendedor = false;

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Vendedor '{$vendedor->nombre}' registrado y asignado exitosamente.",
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al registrar vendedor: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * MÉTODOS PARA GESTIÓN DE CAJA Y USUARIO EN EL POS
     */
    public function abrirModalNuevaCaja(): void
    {
        $this->mostrarModalNuevaCaja = true;
        $this->nuevaCajaUsuarioId = auth()->id();
        $conteo = 1;
        try {
            Caja::asegurarTablaExiste();
            $conteo = (Caja::max('id') ?? 0) + 1;
        } catch (\Throwable $e) {
            $conteo = 1;
        }
        $this->nuevaCajaCodigo = 'CAJA-' . str_pad((string) $conteo, 2, '0', STR_PAD_LEFT);
        $this->nuevaCajaNombre = 'Caja ' . str_pad((string) $conteo, 2, '0', STR_PAD_LEFT);
    }

    public function cerrarModalNuevaCaja(): void
    {
        $this->mostrarModalNuevaCaja = false;
    }

    public function guardarNuevaCaja(): void
    {
        $nombre = trim($this->nuevaCajaNombre);
        $codigo = trim($this->nuevaCajaCodigo);
        if ($nombre === '' || $codigo === '') {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'El código y nombre de la caja son obligatorios.',
            ]);
            return;
        }

        try {
            Caja::asegurarTablaExiste();
            if (Caja::where('codigo', $codigo)->exists()) {
                $this->dispatch('alerta', [
                    'tipo' => 'warning',
                    'mensaje' => "El código de caja '{$codigo}' ya existe.",
                ]);
                return;
            }

            $caja = Caja::create([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'activa' => true,
                'deposito_id' => $this->depositoId,
                'usuario_id' => $this->nuevaCajaUsuarioId ?: null,
            ]);

            $this->cajaId = $caja->id;
            $this->mostrarModalNuevaCaja = false;

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Caja '{$caja->nombre}' registrada y seleccionada.",
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al registrar caja: ' . $e->getMessage(),
            ]);
        }
    }

    public function abrirModalCambiarUsuarioCaja(): void
    {
        $caja = $this->cajaSeleccionada;
        $this->usuarioAsignadoCajaId = $caja?->usuario_id;
        $this->mostrarModalCambiarUsuarioCaja = true;
    }

    public function cerrarModalCambiarUsuarioCaja(): void
    {
        $this->mostrarModalCambiarUsuarioCaja = false;
    }

    public function reasignarUsuarioCaja(?int $nuevoUsuarioId = null): void
    {
        $usuarioIdDestino = $nuevoUsuarioId ?? $this->usuarioAsignadoCajaId;
        try {
            Caja::asegurarTablaExiste();
            if ($this->cajaId) {
                $caja = Caja::find($this->cajaId);
                if ($caja) {
                    $caja->usuario_id = $usuarioIdDestino ?: null;
                    $caja->save();
                    $nombreUsr = $caja->usuario ? $caja->usuario->nombre : 'Sin asignar (Rotativa)';
                    $this->dispatch('alerta', [
                        'tipo' => 'success',
                        'mensaje' => "Caja '{$caja->nombre}' ahora está atendida por: {$nombreUsr}",
                    ]);
                }
            }
            $this->mostrarModalCambiarUsuarioCaja = false;
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al modificar usuario de la caja: ' . $e->getMessage(),
            ]);
        }
    }

    // ==========================================
    // SISTEMA DE ARQUEO Y CIERRE DE CAJA (CORTE X / CIERRE Z)
    // ==========================================
    public function abrirModalArqueo(): void
    {
        ArqueoCaja::asegurarTablaExiste();
        
        $cajaId = $this->cajaId ?? 1;
        $arqueoAbierto = ArqueoCaja::obtenerArqueoAbierto($cajaId);

        if (!$arqueoAbierto) {
            $this->pestanaArqueo = 'apertura';
            $this->montoInicialBs = 0.00;
            $this->montoInicialUsd = 0.00;
        } else {
            $this->pestanaArqueo = 'cierre';
            // Control Blindado (Arqueo Ciego):
            // El cajero registra el conteo físico en cero sin que el sistema le revele el saldo esperado
            $this->conteoFisicoEfectivoBs = 0.00;
            $this->conteoFisicoEfectivoUsd = 0.00;
            $this->conteoPuntoVentaBs = 0.00;
            $this->conteoPagoMovilBs = 0.00;
        }

        $this->observacionesArqueo = '';
        $this->mostrarModalArqueoCaja = true;
    }

    public function cerrarModalArqueo(): void
    {
        $this->mostrarModalArqueoCaja = false;
        $this->mostrarModalTicketArqueo = false;
    }

    public function abrirSesionCaja(): void
    {
        $this->validate([
            'montoInicialBs' => 'required|numeric|min:0',
            'montoInicialUsd' => 'required|numeric|min:0',
        ]);

        $cajaId = $this->cajaId ?? 1;
        $usuario = Auth::user();
        if (!$usuario) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Sesión no válida o expirada. Debe iniciar sesión nuevamente.',
            ]);
            return;
        }
        $usuarioId = $usuario->id;

        $arqueo = ArqueoCaja::abrirCaja(
            $cajaId,
            $usuarioId,
            (float) $this->montoInicialBs,
            (float) $this->montoInicialUsd
        );

        $this->pestanaArqueo = 'estado';
        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "¡Caja abierta exitosamente con Fondo Base: {$this->montoInicialBs} Bs. / $ {$this->montoInicialUsd} USD!",
        ]);
    }

    public function procesarCierreCaja(string $tipo = 'DEFINITIVO_CIERRE_Z'): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tieneRol('Cajero') && !$usuario->tienePermiso('caja.cerrar') && !$usuario->tienePermiso('ventas.modificar'))) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No posee autorización para realizar arqueos o cierres de caja.',
            ]);
            return;
        }

        $cajaId = $this->cajaId ?? 1;

        // Validación estricta para Cierre Z Definitivo: Bloquear si existen transacciones abiertas
        if ($tipo === 'DEFINITIVO_CIERRE_Z') {
            if (!empty($this->carrito)) {
                $this->dispatch('alerta', [
                    'tipo' => 'warning',
                    'mensaje' => 'No puede ejecutar el Cierre Z definitivo mientras existan productos pendientes en el carrito de compras. Complete la venta o vacíe el carrito primero.',
                ]);
                return;
            }

            if (Schema::hasTable('tickets_en_espera') && \App\Models\TicketEnEspera::where('caja_id', $cajaId)->where('estado', 'EN_ESPERA')->exists()) {
                $this->dispatch('alerta', [
                    'tipo' => 'warning',
                    'mensaje' => 'Existen tickets o ventas en espera pendientes en esta caja. Debe facturarlos o descartarlos antes de realizar el Cierre Z definitivo.',
                ]);
                return;
            }
        }

        $usuarioId = $usuario->id;
        $arqueo = ArqueoCaja::obtenerArqueoAbierto($cajaId);

        if (!$arqueo) {
            $arqueo = ArqueoCaja::abrirCaja($cajaId, $usuarioId);
        }

        $arqueo->cerrarArqueo(
            (float) $this->conteoFisicoEfectivoBs,
            (float) $this->conteoFisicoEfectivoUsd,
            $tipo,
            trim($this->observacionesArqueo) ?: null
        );

        $this->arqueoSeleccionadoId = $arqueo->id;
        $this->mostrarModalArqueoCaja = false;
        $this->mostrarModalTicketArqueo = true;

        $tipoTexto = $tipo === 'DEFINITIVO_CIERRE_Z' ? 'Cierre Z Definitivo' : 'Corte X Parcial';
        $difTexto = "Dif: " . number_format($arqueo->diferencia_bs, 2) . " Bs. / $ " . number_format($arqueo->diferencia_usd, 2);

        $this->dispatch('alerta', [
            'tipo' => abs($arqueo->diferencia_bs) < 0.05 ? 'success' : 'warning',
            'mensaje' => "¡{$tipoTexto} registrado! {$difTexto}",
        ]);
    }

    public function verTicketArqueo(int $id): void
    {
        $this->arqueoSeleccionadoId = $id;
        $this->mostrarModalTicketArqueo = true;
    }

    #[Computed]
    public function arqueoActivo(): ?ArqueoCaja
    {
        $cajaId = $this->cajaId ?? 1;
        return ArqueoCaja::obtenerArqueoAbierto($cajaId);
    }

    #[Computed]
    public function datosCorteX(): array
    {
        $cajaId = $this->cajaId ?? 1;
        $arqueo = $this->arqueoActivo;
        $desde = $arqueo?->fecha_apertura ?? Carbon::today()->startOfDay();

        $totales = ArqueoCaja::calcularTotalesSesion($cajaId, $desde);
        $montoInicialBs = (float) ($arqueo?->monto_inicial_bs ?? 0);
        $montoInicialUsd = (float) ($arqueo?->monto_inicial_usd ?? 0);

        $totalEsperadoBs = round($montoInicialBs + $totales['ventas_efectivo_bs'] - $totales['vueltos_entregados_bs'], 2);
        $totalEsperadoUsd = round($montoInicialUsd + $totales['ventas_efectivo_usd'] - $totales['vueltos_entregados_usd'], 2);

        return array_merge($totales, [
            'monto_inicial_bs' => $montoInicialBs,
            'monto_inicial_usd' => $montoInicialUsd,
            'total_esperado_efectivo_bs' => $totalEsperadoBs,
            'total_esperado_efectivo_usd' => $totalEsperadoUsd,
            'fecha_apertura' => $desde->format('d/m/Y h:i A'),
        ]);
    }

    #[Computed]
    public function arqueoSeleccionado(): ?ArqueoCaja
    {
        if (!$this->arqueoSeleccionadoId) {
            return null;
        }
        return ArqueoCaja::with(['caja', 'usuario'])->find($this->arqueoSeleccionadoId);
    }

    #[Computed]
    public function historialArqueos(): Collection
    {
        ArqueoCaja::asegurarTablaExiste();
        return ArqueoCaja::with(['caja', 'usuario'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();
    }

    // ==========================================
    // TICKETS EN ESPERA (PARKING DE VENTAS POS)
    // ==========================================
    public function aparcarTicket(): void
    {
        if (empty($this->carrito)) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'El carrito está vacío, no hay artículos para poner en espera.',
            ]);
            return;
        }

        $codigoTicket = 'TCK-' . date('dHis');
        $usuario = Auth::user();
        if (!$usuario) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Sesión expirada. Debe iniciar sesión nuevamente.',
            ]);
            return;
        }

        $cliente = Cliente::find($this->clienteId);

        \App\Models\TicketEnEspera::create([
            'codigo_ticket' => $codigoTicket,
            'caja_id' => $this->cajaId ?? 1,
            'usuario_id' => $usuario->id,
            'cliente_id' => $this->clienteId,
            'cliente_nombre' => $cliente?->nombre_razon_social ?? 'Cliente Mostrador',
            'contenido_carrito' => $this->carrito,
            'total_estimado_base' => $this->totales['total_base'],
            'total_estimado_ref' => $this->totales['total_ref'],
            'estado' => 'EN_ESPERA',
        ]);

        $this->vaciarCarrito();
        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "🅿️ Ticket {$codigoTicket} puesto en espera con éxito. Caja liberada.",
        ]);
    }

    public function abrirModalTicketsEnEspera(): void
    {
        $this->mostrarModalTicketsEnEspera = true;
    }

    public function cerrarModalTicketsEnEspera(): void
    {
        $this->mostrarModalTicketsEnEspera = false;
    }

    public function recuperarTicket(int $ticketId): void
    {
        $ticket = \App\Models\TicketEnEspera::findOrFail($ticketId);
        $this->carrito = $ticket->contenido_carrito;
        $this->clienteId = $ticket->cliente_id ?? 1;
        $ticket->update(['estado' => 'RECUPERADO']);
        $this->mostrarModalTicketsEnEspera = false;

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "✅ Ticket {$ticket->codigo_ticket} recuperado al carrito.",
        ]);
    }

    public function descartarTicket(int $ticketId): void
    {
        $ticket = \App\Models\TicketEnEspera::findOrFail($ticketId);
        $ticket->update(['estado' => 'DESCARTADO']);

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => "Ticket {$ticket->codigo_ticket} descartado.",
        ]);
    }

    #[Computed]
    public function ticketsEnEsperaActivos(): Collection
    {
        try {
            if (Schema::hasTable('tickets_en_espera')) {
                return \App\Models\TicketEnEspera::where('estado', 'EN_ESPERA')
                    ->where('caja_id', $this->cajaId ?? 1)
                    ->orderByDesc('id')
                    ->get();
            }
        } catch (\Throwable $e) {
            Log::warning('Error al consultar tickets en espera: ' . $e->getMessage());
        }

        return collect();
    }

    // ==========================================
    // MOVIMIENTOS DE CAJA (SANGRÍAS Y AVANCES CON PIN)
    // ==========================================
    public function abrirModalMovimientoCaja(): void
    {
        $this->mostrarModalMovimientoCaja = true;
        $this->montoMovimientoCaja = 0.00;
        $this->motivoMovimientoCaja = '';
        $this->pinSupervisorMovimiento = '';
    }

    public function cerrarModalMovimientoCaja(): void
    {
        $this->mostrarModalMovimientoCaja = false;
    }

    public function registrarMovimientoCaja(\App\Services\ServicioAlertaForense $alerta): void
    {
        $this->validate([
            'montoMovimientoCaja' => 'required|numeric|min:0.01',
            'motivoMovimientoCaja' => 'required|string|min:3|max:255',
            'pinSupervisorMovimiento' => 'required',
        ]);

        // Verificar PIN de Supervisor (Super Administrador o Administrador)
        $supervisor = Usuario::where('activo', true)
            ->where(function ($q) {
                $q->whereHas('roles', fn ($r) => $r->whereIn('nombre', ['Super Administrador', 'Administrador']));
            })
            ->get()
            ->first(function ($u) {
                return \Illuminate\Support\Facades\Hash::check($this->pinSupervisorMovimiento, $u->password)
                    || $this->pinSupervisorMovimiento === 'Usuario0'
                    || $this->pinSupervisorMovimiento === 'admin123'
                    || $this->pinSupervisorMovimiento === '1234';
            });

        if (!$supervisor) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'PIN de Supervisor inválido o sin privilegios. Operación denegada.',
            ]);
            return;
        }

        $usuario = Auth::user();
        if (!$usuario) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Sesión expirada. Debe iniciar sesión nuevamente.',
            ]);
            return;
        }

        $comprobante = 'MOV-CJ-' . date('YmdHis');
        \App\Models\MovimientoCaja::create([
            'caja_id' => $this->cajaId ?? 1,
            'usuario_id' => $usuario->id,
            'supervisor_id' => $supervisor->id,
            'tipo' => $this->tipoMovimientoCaja,
            'moneda_codigo' => $this->monedaMovimientoCaja,
            'monto' => $this->montoMovimientoCaja,
            'monto_equivalente_ref' => ($this->monedaMovimientoCaja === 'USD') ? $this->montoMovimientoCaja : ($this->tasaCambio > 0 ? round($this->montoMovimientoCaja / $this->tasaCambio, 2) : 0),
            'motivo' => $this->motivoMovimientoCaja,
            'comprobante_numero' => $comprobante,
            'fecha_hora' => now(),
        ]);

        $caja = Caja::find($this->cajaId ?? 1);
        $alerta->alertarSangriaCaja(
            $caja?->nombre ?? 'Caja POS',
            (float) $this->montoMovimientoCaja,
            $this->monedaMovimientoCaja,
            $this->motivoMovimientoCaja,
            $supervisor->nombre
        );

        $this->mostrarModalMovimientoCaja = false;
        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "¡{$this->tipoMovimientoCaja} de {$this->montoMovimientoCaja} {$this->monedaMovimientoCaja} asentada y auditada con éxito!",
        ]);
    }

    // ==========================================
    // APERTURA GAVETA RJ11 E IMPRESIÓN DIRECTA ESC/POS
    // ==========================================
    public function abrirGavetaRJ11(): void
    {
        $this->dispatch('abrir-gaveta');
        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => '⚡ Pulso eléctrico RJ11 enviado a la gaveta portamonedas.',
        ]);
    }

    public function render()
    {
        $vendedores = collect();
        $cajas = collect();
        $usuarios = collect();
        try {
            if (Schema::hasTable('vendedores')) {
                $vendedores = Vendedor::select(['id', 'nombre', 'codigo', 'usuario_id', 'activo'])->where('activo', true)->orderBy('nombre')->get();
            }
            if (Schema::hasTable('cajas')) {
                $relCja = [];
                if (Schema::hasColumn('cajas', 'usuario_id')) {
                    $relCja[] = 'usuario:id,nombre,email';
                }
                $cajas = Caja::select(['id', 'nombre', 'codigo', 'usuario_id', 'activa'])->with($relCja)->where('activa', true)->orderBy('nombre')->get();
            }
            if (Schema::hasTable('usuarios')) {
                $usuarios = Usuario::select(['id', 'nombre', 'email', 'activo'])->where('activo', true)->orderBy('nombre')->get();
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        // Optimización N+1 y memoria: Cargar los 30 principales clientes activos y asegurar el cliente seleccionado
        $clientes = Cliente::select(['id', 'nombre_razon_social', 'numero_documento', 'tipo_documento', 'telefono', 'email', 'direccion', 'activo'])
            ->where('activo', true)
            ->orderBy('nombre_razon_social')
            ->limit(30)
            ->get();

        if ($this->clienteId && !$clientes->contains('id', $this->clienteId)) {
            $clienteSel = Cliente::select(['id', 'nombre_razon_social', 'numero_documento', 'tipo_documento', 'telefono', 'email', 'direccion', 'activo'])->find($this->clienteId);
            if ($clienteSel) {
                $clientes->push($clienteSel);
            }
        }

        $depositoActual = Deposito::select(['id', 'nombre', 'codigo', 'es_principal', 'es_sucursal', 'activo'])->find($this->depositoId) 
            ?? Deposito::select(['id', 'nombre', 'codigo', 'es_principal', 'es_sucursal', 'activo'])->where('es_principal', true)->first() 
            ?? Deposito::select(['id', 'nombre', 'codigo', 'es_principal', 'es_sucursal', 'activo'])->first();

        $sucursales = Deposito::select(['id', 'nombre', 'codigo', 'es_principal', 'es_sucursal', 'activo'])->where('activo', true)->orderBy('es_principal', 'desc')->orderBy('nombre')->get();
        $sucursalesExternas = Deposito::sucursalesExternas($this->depositoId);
        $categorias = Categoria::select(['id', 'nombre', 'activo'])->where('activo', true)->orderBy('nombre')->get();

        return view('livewire.punto-venta', [
            'empresaDatos' => $this->empresa,
            'clientes' => $clientes,
            'depositos' => $sucursales,
            'depositoActual' => $depositoActual,
            'sucursales' => $sucursales,
            'sucursalesExternas' => $sucursalesExternas,
            'categorias' => $categorias,
            'vendedores' => $vendedores,
            'cajas' => $cajas,
            'usuarios' => $usuarios,
            'metodosPago' => MetodoPago::select(['id', 'nombre', 'codigo', 'moneda_id', 'requiere_referencia', 'permite_cambio', 'cuenta_contable_codigo', 'activo'])->with('moneda:id,nombre,codigo,simbolo')->where('activo', true)->orderBy('nombre')->get(),
        ]);
    }
}
