<?php

namespace App\Livewire\Restaurante;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Comanda;
use App\Models\ConfiguracionSistema;
use App\Models\DetalleComanda;
use App\Models\Empresa;
use App\Models\Factura;
use App\Models\Mesa;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\Producto;
use App\Models\TasaCambio;
use App\Models\Usuario;
use App\Models\ZonaSalon;
use App\Services\CalculadoraBimonedaService;
use App\Services\ServicioFacturacion;
use App\Services\ServicioRecetas;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class PosRestaurante extends Component
{
    // Vista actual: 'salon' o 'comanda'
    public string $modoVista = 'salon';

    // Salón y Mesas
    #[Locked]
    public ?int $zonaSeleccionadaId = null;
    #[Locked]
    public ?int $mesaSeleccionadaId = null;
    #[Locked]
    public ?int $comandaActivaId = null;

    // Catálogo y Búsqueda de Platos en Comanda
    public string $busquedaPlato = '';
    public ?int $categoriaSeleccionadaId = null;

    // Apertura de Comanda
    public bool $modalAbrirMesaVisible = false;
    public int $comensales = 2;
    public ?int $mesoneroId = null;
    public ?int $clienteId = null;
    public string $observacionesApertura = '';

    // Modificadores / Notas de Cocina
    public bool $modalNotasVisible = false;
    public ?int $productoSeleccionadoId = null;
    public string $notaCocina = '';
    public array $notasRapidas = [
        'Sin cebolla',
        'Término medio',
        'Bien cocido',
        'Poco picante',
        'Para llevar',
        'Sin sal',
        'Extra salsa',
        'Con hielo',
        'Sin hielo',
    ];

    // Traslado de Mesa
    public bool $modalTrasladoVisible = false;
    public ?int $mesaDestinoId = null;

    // Precuenta y Cobro
    public bool $modalPrecuentaVisible = false;
    public bool $modalCobroVisible = false;
    public bool $incluirServicio = true;
    public float $porcentajeServicio = 10.00;

    // Formulario de Pagos para Cierre a Factura
    public array $pagos = [];
    public float $montoEfectivoBs = 0.0;
    public float $montoDivisasUsd = 0.0;
    public float $montoPagoMovilBs = 0.0;
    public float $montoPuntoVentaBs = 0.0;
    public string $referenciaPago = '';

    // División de Cuenta
    public bool $modalDividirVisible = false;
    public int $cantidadPartes = 2;

    public function mount(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();

        // Control de permisos de restaurante
        $puedeAcceder = $usuario && (
            $usuario->esSuperAdmin()
            || $usuario->tieneRol('Administrador')
            || $usuario->tieneRol('Mesonero')
            || $usuario->tieneRol('Cajero')
            || $usuario->tienePermiso('restaurante.mesas')
            || $usuario->tienePermiso('restaurante.revisar')
            || $usuario->tienePermiso('restaurante.modificar')
            || $usuario->tienePermiso('ventas.revisar')
        );

        if (!$puedeAcceder) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        $this->mesoneroId = $usuario->id;

        // Cargar primera zona disponible
        $primeraZona = ZonaSalon::where('activo', true)->orderBy('orden')->first();
        if ($primeraZona) {
            $this->zonaSeleccionadaId = $primeraZona->id;
        }

        // Cargar porcentaje de servicio configurado
        $config = ConfiguracionSistema::obtener();
        $this->porcentajeServicio = (float) ($config->porcentaje_servicio ?? 10.00);
        $this->incluirServicio = (bool) ($config->cobrar_servicio_por_defecto ?? true);
    }

    public function cambiarZona(int $zonaId): void
    {
        $this->zonaSeleccionadaId = $zonaId;
    }

    /**
     * Selección de Mesa en el Salón
     */
    public function seleccionarMesa(int $mesaId): void
    {
        $mesa = Mesa::with(['comandaActiva.detalles.producto', 'comandaActiva.mesonero'])->findOrFail($mesaId);
        $this->mesaSeleccionadaId = $mesa->id;

        if ($mesa->estaLibre()) {
            $this->comensales = max(1, $mesa->capacidad);
            $this->clienteId = null;
            $this->observacionesApertura = '';
            $this->modalAbrirMesaVisible = true;
        } else {
            // Mesa ocupada o por cobrar: cargar su comanda activa
            $comanda = $mesa->comandaActiva;
            if ($comanda) {
                $this->comandaActivaId = $comanda->id;
                $this->modoVista = 'comanda';
            } else {
                // Si la mesa estaba marcada ocupada pero sin comanda, repararla a LIBRE
                $mesa->update(['estado' => Mesa::ESTADO_LIBRE]);
                $this->comensales = max(1, $mesa->capacidad);
                $this->modalAbrirMesaVisible = true;
            }
        }
    }

    /**
     * Abrir formalmente una nueva comanda en la mesa seleccionada
     */
    public function confirmarAperturaMesa(): void
    {
        if (!$this->mesaSeleccionadaId) {
            return;
        }

        $mesa = Mesa::findOrFail($this->mesaSeleccionadaId);

        DB::transaction(function () use ($mesa) {
            do {
                $numComanda = 'CMD-' . str_pad((string) rand(1, 999999), 6, '0', STR_PAD_LEFT);
            } while (Comanda::where('numero_comanda', $numComanda)->exists());

            $comanda = Comanda::create([
                'numero_comanda' => $numComanda,
                'mesa_id' => $mesa->id,
                'mesonero_id' => $this->mesoneroId ?: Auth::id(),
                'cliente_id' => $this->clienteId,
                'comensales' => max(1, $this->comensales),
                'estado' => Comanda::ESTADO_ABIERTA,
                'subtotal_usd' => 0.0000,
                'monto_servicio_usd' => 0.0000,
                'total_usd' => 0.0000,
                'observaciones' => $this->observacionesApertura,
                'abierta_at' => now(),
            ]);

            $mesa->update(['estado' => Mesa::ESTADO_OCUPADA]);

            $this->comandaActivaId = $comanda->id;
            $this->modalAbrirMesaVisible = false;
            $this->modoVista = 'comanda';
        });

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Mesa '{$mesa->codigo_nombre}' abierta exitosamente.",
        ]);
    }

    public function volverAlSalon(): void
    {
        $this->modoVista = 'salon';
        $this->comandaActivaId = null;
        $this->mesaSeleccionadaId = null;
    }

    /**
     * Modal rápido de modificadores/notas de cocina antes o después de agregar el plato
     */
    public function prepararAdicionPlato(int $productoId): void
    {
        $this->productoSeleccionadoId = $productoId;
        $this->notaCocina = '';
        $this->modalNotasVisible = true;
    }

    public function agregarNotaRapida(string $nota): void
    {
        if ($this->notaCocina !== '') {
            $this->notaCocina .= ', ' . $nota;
        } else {
            $this->notaCocina = $nota;
        }
    }

    public function confirmarAdicionConNota(): void
    {
        if ($this->productoSeleccionadoId) {
            $this->agregarPlatoAComanda($this->productoSeleccionadoId, $this->notaCocina);
        }
        $this->modalNotasVisible = false;
        $this->productoSeleccionadoId = null;
        $this->notaCocina = '';
    }

    /**
     * Agrega un plato a la comanda activa en la ronda actual
     */
    public function agregarPlatoAComanda(int $productoId, string $notas = ''): void
    {
        if (!$this->comandaActivaId) {
            return;
        }

        $comanda = Comanda::findOrFail($this->comandaActivaId);
        $producto = Producto::findOrFail($productoId);

        // Estación sugerida
        $estacion = $producto->estacion_preparacion ?? 'COCINA';
        if ($estacion === 'NINGUNA') {
            $estacion = 'COCINA';
        }

        // Determinar ronda actual
        $rondaMaxima = DetalleComanda::where('comanda_id', $comanda->id)->max('ronda') ?: 1;

        // Si ya hay ítems pendientes del mismo producto y con la misma nota en la ronda activa, acumular
        $itemExistente = DetalleComanda::where('comanda_id', $comanda->id)
            ->where('producto_id', $producto->id)
            ->where('estado_preparacion', DetalleComanda::ESTADO_PENDIENTE)
            ->where('notas_cocina', $notas)
            ->first();

        if ($itemExistente) {
            $nuevaCant = $itemExistente->cantidad + 1;
            $itemExistente->update([
                'cantidad' => $nuevaCant,
                'subtotal_usd' => round($nuevaCant * (float) $itemExistente->precio_unitario_usd, 4),
            ]);
        } else {
            $precio = (float) $producto->precio_venta_base;
            DetalleComanda::create([
                'comanda_id' => $comanda->id,
                'producto_id' => $producto->id,
                'ronda' => $rondaMaxima,
                'cantidad' => 1.0,
                'precio_unitario_usd' => $precio,
                'subtotal_usd' => $precio,
                'notas_cocina' => $notas ?: null,
                'estacion' => $estacion,
                'estado_preparacion' => DetalleComanda::ESTADO_PENDIENTE,
            ]);
        }

        $comanda->recalcularTotales($this->incluirServicio ? $this->porcentajeServicio : 0.0);
    }

    public function incrementarCantidadItem(int $itemId): void
    {
        $item = DetalleComanda::findOrFail($itemId);
        if ($item->estado_preparacion !== DetalleComanda::ESTADO_PENDIENTE) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'Este plato ya fue enviado a cocina. Para agregar unidades adicionales debe añadir una nueva línea a la comanda.',
            ]);
            return;
        }

        $nuevaCant = $item->cantidad + 1;
        $item->update([
            'cantidad' => $nuevaCant,
            'subtotal_usd' => round($nuevaCant * (float) $item->precio_unitario_usd, 4),
        ]);

        $item->comanda->recalcularTotales($this->incluirServicio ? $this->porcentajeServicio : 0.0);
    }

    public function decrementarCantidadItem(int $itemId): void
    {
        $item = DetalleComanda::findOrFail($itemId);
        if ($item->estado_preparacion !== DetalleComanda::ESTADO_PENDIENTE) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No es posible reducir ítems que ya están en cocina sin autorización de supervisor.',
            ]);
            return;
        }

        if ($item->cantidad > 1) {
            $nuevaCant = $item->cantidad - 1;
            $item->update([
                'cantidad' => $nuevaCant,
                'subtotal_usd' => round($nuevaCant * (float) $item->precio_unitario_usd, 4),
            ]);
        } else {
            $item->delete();
        }

        $item->comanda->recalcularTotales($this->incluirServicio ? $this->porcentajeServicio : 0.0);
    }

    public function eliminarItemComanda(int $itemId): void
    {
        $item = DetalleComanda::findOrFail($itemId);

        // Si ya está en cocina, exigir anulación controlada
        if ($item->estado_preparacion !== DetalleComanda::ESTADO_PENDIENTE) {
            $item->update(['estado_preparacion' => DetalleComanda::ESTADO_ANULADO]);
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => "El plato '{$item->producto->nombre}' fue cancelado en cocina.",
            ]);
        } else {
            $item->delete();
        }

        $item->comanda->recalcularTotales($this->incluirServicio ? $this->porcentajeServicio : 0.0);
    }

    /**
     * Enviar Comanda a Cocina / Barra (Avanzar ronda)
     */
    public function enviarComandaACocina(): void
    {
        if (!$this->comandaActivaId) {
            return;
        }

        $comanda = Comanda::with('detalles.producto')->findOrFail($this->comandaActivaId);
        $pendientes = $comanda->detalles()->where('estado_preparacion', DetalleComanda::ESTADO_PENDIENTE)->get();

        if ($pendientes->isEmpty()) {
            $this->dispatch('alerta', [
                'tipo' => 'info',
                'mensaje' => 'No hay ítems nuevos pendientes para enviar a cocina.',
            ]);
            return;
        }

        DB::transaction(function () use ($pendientes) {
            foreach ($pendientes as $p) {
                $p->update([
                    'estado_preparacion' => DetalleComanda::ESTADO_PREPARANDO,
                    'enviado_cocina_at' => now(),
                ]);
            }
        });

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Comanda #{$comanda->numero_comanda} enviada a Cocina y Barra. ¡Preparación iniciada!",
        ]);
    }

    /**
     * Traslado de Mesa
     */
    public function abrirModalTraslado(): void
    {
        $this->mesaDestinoId = null;
        $this->modalTrasladoVisible = true;
    }

    public function ejecutarTrasladoMesa(): void
    {
        if (!$this->mesaDestinoId || !$this->comandaActivaId) {
            return;
        }

        $mesaOrigen = Mesa::findOrFail($this->mesaSeleccionadaId);
        $mesaDestino = Mesa::findOrFail($this->mesaDestinoId);
        $comanda = Comanda::findOrFail($this->comandaActivaId);

        if (!$mesaDestino->estaLibre()) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => "La mesa destino '{$mesaDestino->codigo_nombre}' no se encuentra libre.",
            ]);
            return;
        }

        DB::transaction(function () use ($comanda, $mesaOrigen, $mesaDestino) {
            $comanda->update(['mesa_id' => $mesaDestino->id]);
            $mesaOrigen->update(['estado' => Mesa::ESTADO_LIBRE]);
            $mesaDestino->update(['estado' => Mesa::ESTADO_OCUPADA]);
        });

        $this->mesaSeleccionadaId = $mesaDestino->id;
        $this->modalTrasladoVisible = false;

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Comanda trasladada con éxito a '{$mesaDestino->codigo_nombre}'.",
        ]);
    }

    /**
     * Emisión de Precuenta (Pasa a estado POR_COBRAR)
     */
    public function emitirPrecuenta(): void
    {
        if (!$this->comandaActivaId) {
            return;
        }

        $comanda = Comanda::findOrFail($this->comandaActivaId);
        $comanda->update(['estado' => Comanda::ESTADO_PRECUENTA]);
        $comanda->mesa->update(['estado' => Mesa::ESTADO_POR_COBRAR]);

        $comanda->recalcularTotales($this->incluirServicio ? $this->porcentajeServicio : 0.0);

        $this->modalPrecuentaVisible = true;
    }

    /**
     * Modal de Cobro y Facturación Definitiva
     */
    public function abrirModalCobro(): void
    {
        if (!$this->comandaActivaId) {
            return;
        }

        $comanda = Comanda::findOrFail($this->comandaActivaId);
        $tasa = (float) TasaCambio::obtenerTasaOficial();
        $totalUsd = (float) $comanda->total_usd;

        $this->montoDivisasUsd = $totalUsd;
        $this->montoEfectivoBs = 0.0;
        $this->montoPagoMovilBs = 0.0;
        $this->montoPuntoVentaBs = 0.0;
        $this->referenciaPago = '';

        $this->modalPrecuentaVisible = false;
        $this->modalCobroVisible = true;
    }

    /**
     * Cierre de Comanda y Conversión a Factura Fiscal Inmutable
     */
    public function ejecutarCobroYFacturacion(ServicioFacturacion $servicioFacturacion): void
    {
        if (!$this->comandaActivaId) {
            return;
        }

        $comanda = Comanda::with(['detalles.producto', 'mesa'])->findOrFail($this->comandaActivaId);
        $itemsValidos = $comanda->detalles()->where('estado_preparacion', '!=', DetalleComanda::ESTADO_ANULADO)->get();

        if ($itemsValidos->isEmpty()) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'La comanda no posee platos ni productos activos para facturar.',
            ]);
            return;
        }

        $tasaCambio = (float) TasaCambio::obtenerTasaOficial();
        $totalUsd = (float) $comanda->total_usd;
        $totalBs = round($totalUsd * $tasaCambio, 2);

        // Armar el payload estructurado de ítems para ServicioFacturacion
        $itemsPayload = [];
        foreach ($itemsValidos as $item) {
            $itemsPayload[] = [
                'producto_id' => $item->producto_id,
                'cantidad' => (float) $item->cantidad,
                'precio_unitario' => (float) $item->precio_unitario_usd,
                'alicuota_iva' => (float) ($item->producto->alicuota_iva ?? 16.0),
                'es_suntuario' => false,
                'alicuota_suntuario' => 0.0,
            ];
        }

        // Armar pagos registrados
        $pagosPayload = [];
        $monedaBase = Moneda::obtenerMonedaBase();
        $monedaDivisa = Moneda::obtenerMonedaDivisa();

        $metodoDivisa = MetodoPago::where('codigo', 'DIVISAS_USD')
            ->orWhere('codigo', 'EFECTIVO_DIVISA')
            ->orWhere('nombre', 'like', '%DIVISA%')
            ->first() ?? MetodoPago::first();

        $metodoEfectivoBs = MetodoPago::where('codigo', 'EFECTIVO_BS')
            ->orWhere('codigo', 'EFECTIVO_LOCAL')
            ->orWhere('nombre', 'like', '%EFECTIVO%BS%')
            ->first() ?? MetodoPago::first();

        $metodoPagoMovil = MetodoPago::where('codigo', 'PAGO_MOVIL')
            ->orWhere('nombre', 'like', '%PAGO%MOVIL%')
            ->first() ?? MetodoPago::first();

        $metodoPuntoVenta = MetodoPago::where('codigo', 'PUNTO_DE_VENTA')
            ->orWhere('codigo', 'PUNTO_VENTA')
            ->orWhere('nombre', 'like', '%PUNTO%')
            ->first() ?? MetodoPago::first();

        if ($this->montoDivisasUsd > 0) {
            $pagosPayload[] = [
                'metodo_pago_id' => $metodoDivisa?->id ?? 2,
                'moneda_id' => $monedaDivisa?->id ?? 2,
                'monto_en_moneda' => $this->montoDivisasUsd,
                'monto_equivalente_base' => round($this->montoDivisasUsd * $tasaCambio, 2),
                'tasa_cambio_pago' => $tasaCambio,
                'referencia_operacion' => $this->referenciaPago ?: 'Efectivo Divisas Restaurante',
                'es_divisa' => true,
                'genera_igtf' => false,
            ];
        }

        if ($this->montoEfectivoBs > 0) {
            $pagosPayload[] = [
                'metodo_pago_id' => $metodoEfectivoBs?->id ?? 1,
                'moneda_id' => $monedaBase?->id ?? 1,
                'monto_en_moneda' => $this->montoEfectivoBs,
                'monto_equivalente_base' => $this->montoEfectivoBs,
                'tasa_cambio_pago' => 1.0,
                'referencia_operacion' => 'Efectivo Bs',
                'es_divisa' => false,
                'genera_igtf' => false,
            ];
        }

        if ($this->montoPagoMovilBs > 0) {
            $pagosPayload[] = [
                'metodo_pago_id' => $metodoPagoMovil?->id ?? 3,
                'moneda_id' => $monedaBase?->id ?? 1,
                'monto_en_moneda' => $this->montoPagoMovilBs,
                'monto_equivalente_base' => $this->montoPagoMovilBs,
                'tasa_cambio_pago' => 1.0,
                'referencia_operacion' => $this->referenciaPago ?: 'Pago Móvil Rest.',
                'es_divisa' => false,
                'genera_igtf' => false,
            ];
        }

        if ($this->montoPuntoVentaBs > 0) {
            $pagosPayload[] = [
                'metodo_pago_id' => $metodoPuntoVenta?->id ?? 4,
                'moneda_id' => $monedaBase?->id ?? 1,
                'monto_en_moneda' => $this->montoPuntoVentaBs,
                'monto_equivalente_base' => $this->montoPuntoVentaBs,
                'tasa_cambio_pago' => 1.0,
                'referencia_operacion' => $this->referenciaPago ?: 'Punto de Venta Rest.',
                'es_divisa' => false,
                'genera_igtf' => false,
            ];
        }

        // Si no ingresó ningún monto específico, pagar 100% en divisa
        if (empty($pagosPayload)) {
            $pagosPayload[] = [
                'metodo_pago_id' => $metodoDivisa?->id ?? 2,
                'moneda_id' => $monedaDivisa?->id ?? 2,
                'monto_en_moneda' => $totalUsd,
                'monto_equivalente_base' => $totalBs,
                'tasa_cambio_pago' => $tasaCambio,
                'referencia_operacion' => 'Cobro Total Mesas',
                'es_divisa' => true,
                'genera_igtf' => false,
            ];
        }

        $clienteId = $comanda->cliente_id ?: Cliente::obtenerClienteContado()->id;

        try {
            DB::transaction(function () use ($servicioFacturacion, $comanda, $clienteId, $tasaCambio, $itemsPayload, $pagosPayload) {
                // Crear factura fiscal
                $factura = $servicioFacturacion->crearFactura([
                    'cliente_id' => $clienteId,
                    'deposito_id' => 1,
                    'usuario_id' => Auth::id(),
                    'moneda_id' => 2, // USD
                    'tasa_cambio' => $tasaCambio,
                    'items' => $itemsPayload,
                    'pagos' => $pagosPayload,
                    'vendedor_id' => null,
                    'vendedor_nombre' => $comanda->mesonero?->nombre ?? 'Mesonero General',
                ]);

                // Actualizar y cerrar comanda
                $comanda->update([
                    'estado' => Comanda::ESTADO_FACTURADA,
                    'factura_id' => $factura->id,
                    'cerrada_at' => now(),
                ]);

                // Liberar la mesa
                $comanda->mesa->update(['estado' => Mesa::ESTADO_LIBRE]);
            });

            $this->modalCobroVisible = false;
            $this->modoVista = 'salon';
            $this->comandaActivaId = null;
            $this->mesaSeleccionadaId = null;

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Comanda cobrada y Factura Fiscal emitida con éxito.",
            ]);
        } catch (Exception $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al facturar la comanda: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * División de Cuenta (Por partes iguales)
     */
    public function abrirModalDividir(): void
    {
        $this->cantidadPartes = 2;
        $this->modalDividirVisible = true;
    }

    public function render()
    {
        $zonas = ZonaSalon::where('activo', true)->orderBy('orden')->get();

        $mesas = collect();
        if ($this->zonaSeleccionadaId) {
            $mesas = Mesa::with(['comandaActiva.mesonero', 'comandaActiva.detalles.producto'])
                ->where('zona_id', $this->zonaSeleccionadaId)
                ->where('activo', true)
                ->orderBy('id')
                ->get();
        }

        $comandaActiva = null;
        if ($this->comandaActivaId) {
            $comandaActiva = Comanda::with(['detalles.producto', 'mesa', 'mesonero', 'cliente'])->find($this->comandaActivaId);
        }

        $categorias = Categoria::where('activo', true)->orderBy('nombre')->get();

        $platosQuery = Producto::where('activo', true)
            ->whereIn('tipo_producto', [Producto::TIPO_RECETA, Producto::TIPO_SIMPLE, Producto::TIPO_COMBO]);

        if ($this->categoriaSeleccionadaId) {
            $platosQuery->where('categoria_id', $this->categoriaSeleccionadaId);
        }

        if (trim($this->busquedaPlato) !== '') {
            $term = trim($this->busquedaPlato);
            $platosQuery->where(function ($q) use ($term) {
                $q->where('nombre', 'like', "%{$term}%")
                  ->orWhere('codigo_interno', 'like', "%{$term}%");
            });
        }

        $platosDisponibles = $platosQuery->take(24)->get();
        $mesasLibres = Mesa::where('estado', Mesa::ESTADO_LIBRE)->where('activo', true)->get();
        $tasaActual = (float) TasaCambio::obtenerTasaOficial();

        return view('livewire.restaurante.pos-restaurante', [
            'zonas' => $zonas,
            'mesas' => $mesas,
            'comandaActiva' => $comandaActiva,
            'categorias' => $categorias,
            'platosDisponibles' => $platosDisponibles,
            'mesasLibres' => $mesasLibres,
            'tasaActual' => $tasaActual,
            'clientes' => Cliente::where('activo', true)->orderBy('nombre_razon_social')->take(50)->get(),
        ]);
    }
}
