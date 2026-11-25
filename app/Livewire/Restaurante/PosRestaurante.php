<?php

namespace App\Livewire\Restaurante;

use App\Models\Caja;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Comanda;
use App\Models\ConfiguracionSistema;
use App\Models\Deposito;
use App\Models\DetalleComanda;
use App\Models\Empresa;
use App\Models\Factura;
use App\Models\Mesa;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\Producto;
use App\Models\TasaCambio;
use App\Models\Usuario;
use App\Models\Vendedor;
use App\Models\ZonaSalon;
use App\Services\CalculadoraBimonedaService;
use App\Services\ServicioFacturacion;
use App\Services\ServicioRecetas;
use App\Services\ServicioTasaCambioApi;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class PosRestaurante extends Component
{
    // Vista actual: 'salon' o 'comanda'
    public string $modoVista = 'salon';

    // Multisucursal, Cajas y Vendedores
    public ?int $depositoId = null;
    public ?int $cajaId = null;
    public ?int $vendedorId = null;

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
    public bool $mostrarModalCobro = false;
    public bool $incluirServicio = true;
    public float $porcentajeServicio = 10.00;

    // Formulario de Pagos para Cierre a Factura (como POS Normal)
    public array $pagos = [];
    public array $pagosRegistrados = [];
    public ?int $metodoPagoId = null;
    public float $montoPagoIngresado = 0.0;
    public float $montoEfectivoBs = 0.0;
    public float $montoDivisasUsd = 0.0;
    public float $montoPagoMovilBs = 0.0;
    public float $montoPuntoVentaBs = 0.0;
    public string $referenciaPago = '';
    public string $bancoOrigen = '';
    public string $metodoCambio = 'EFECTIVO_BS';
    public string $tipoDocumento = 'FACTURA';

    // Registro Rápido de Clientes
    public bool $modalNuevoClienteVisible = false;
    public string $nuevoClienteTipoDoc = 'V';
    public string $nuevoClienteNumDoc = '';
    public string $nuevoClienteNombre = '';
    public string $nuevoClienteTelefono = '';
    public string $nuevoClienteDireccion = '';

    // Modal Factura Emitida para Impresión Fiscal Inmediata
    public bool $mostrarModalFacturaEmitida = false;
    public ?int $facturaRecienteId = null;
    public ?Factura $facturaReciente = null;
    public string $facturaRecienteNumero = '';

    // División de Cuenta
    public bool $modalDividirVisible = false;
    public int $cantidadPartes = 2;

    // Gestión de Salón y Mesas (Incluir y Eliminar Áreas y Mesas)
    public bool $modalGestionSalonVisible = false;
    public string $tabGestionSalon = 'mesas'; // 'mesas' o 'zonas'
    public string $nuevaMesaCodigo = '';
    public int $nuevaMesaCapacidad = 4;
    public ?int $nuevaMesaZonaId = null;
    public string $nuevaZonaNombre = '';
    #[Locked]
    public ?int $mesaEditandoId = null;
    public string $mesaEditandoCodigo = '';
    public int $mesaEditandoCapacidad = 4;
    #[Locked]
    public ?int $mesaEditandoZonaId = null;
    #[Locked]
    public ?int $zonaEditandoId = null;
    public string $zonaEditandoNombre = '';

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

        // Multisucursal
        if ($usuario) {
            $this->depositoId = $usuario->obtenerSucursalActualId();
        } else {
            $deposito = Deposito::where('es_principal', true)->first() ?? Deposito::first();
            if ($deposito) {
                $this->depositoId = $deposito->id;
            }
        }

        try {
            if (class_exists(Caja::class) && Schema::hasTable('cajas')) {
                $cajaUsuario = Schema::hasColumn('cajas', 'usuario_id') ? Caja::where('usuario_id', auth()->id())->where('activa', 1)->first() : null;
                $this->cajaId = $cajaUsuario ? $cajaUsuario->id : (Caja::obtenerCajaPorDefecto()?->id ?? Caja::where('activa', 1)->first()?->id);
            }
            if (class_exists(Vendedor::class) && Schema::hasTable('vendedores')) {
                $vendedorUsuario = Schema::hasColumn('vendedores', 'usuario_id') ? Vendedor::where('usuario_id', auth()->id())->where('activo', true)->first() : null;
                $this->vendedorId = $vendedorUsuario ? $vendedorUsuario->id : (Vendedor::obtenerVendedorPorDefecto()?->id ?? Vendedor::where('activo', true)->first()?->id);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Cajas o vendedores no inicializados en PosRestaurante: ' . $e->getMessage());
        }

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

    public function sincronizarTasaBcv(): void
    {
        $resultado = ServicioTasaCambioApi::sincronizarTasaBcv(Auth::id(), true);

        if ($resultado['exito'] && !empty($resultado['tasa'])) {
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Tasa BCV sincronizada en POS: 1 USD = {$resultado['tasa']} Bs.",
            ]);
            $this->limpiarCacheTotales();
        } else {
            $this->dispatch('alerta', [
                'tipo' => 'info',
                'mensaje' => $resultado['mensaje'] ?? 'Tasa ya actualizada.',
            ]);
        }
    }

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
            if ($usuario) {
                $usuario->actualizarSucursalActual($deposito->id);
            }
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Sucursal cambiada a: {$deposito->nombre}",
            ]);
        }
    }

    public function asignarClienteComanda(int $clienteId): void
    {
        $this->clienteId = $clienteId;
        if ($this->comandaActivaId) {
            $comanda = Comanda::find($this->comandaActivaId);
            if ($comanda) {
                $comanda->update(['cliente_id' => $clienteId]);
                $this->dispatch('alerta', [
                    'tipo' => 'success',
                    'mensaje' => 'Cliente asignado a la comanda exitosamente.',
                ]);
            }
        }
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

        DB::transaction(function () use ($productoId, $notas) {
            $comanda = Comanda::lockForUpdate()->findOrFail($this->comandaActivaId);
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
                ->lockForUpdate()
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
        });
    }

    public function incrementarCantidadItem(int $itemId): void
    {
        DB::transaction(function () use ($itemId) {
            $item = DetalleComanda::lockForUpdate()->findOrFail($itemId);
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
        });
    }

    public function decrementarCantidadItem(int $itemId): void
    {
        DB::transaction(function () use ($itemId) {
            $item = DetalleComanda::lockForUpdate()->findOrFail($itemId);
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
        });
    }

    public function eliminarItemComanda(int $itemId): void
    {
        DB::transaction(function () use ($itemId) {
            $item = DetalleComanda::lockForUpdate()->findOrFail($itemId);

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
        });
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
     * Modal de Cobro y Liquidación Multimoneda
     */
    public function abrirModalCobro(): void
    {
        if (!$this->comandaActivaId) {
            return;
        }

        $comanda = Comanda::with(['detalles.producto', 'cliente'])->findOrFail($this->comandaActivaId);
        $this->clienteId = $comanda->cliente_id ?: Cliente::obtenerClienteContado()->id;
        $this->pagosRegistrados = [];
        $this->referenciaPago = '';
        $this->bancoOrigen = '';
        $this->metodoCambio = 'EFECTIVO_BS';

        $this->limpiarCacheTotales();

        $primerMetodo = MetodoPago::with('moneda')->where('activo', true)
            ->where(function ($q) {
                $q->where('codigo', 'DIVISAS_USD')
                  ->orWhere('codigo', 'EFECTIVO_DIVISA')
                  ->orWhere('codigo', 'EFECTIVO_BS')
                  ->orWhere('codigo', 'PAGO_MOVIL')
                  ->orWhere('codigo', 'PUNTO_DE_VENTA');
            })->first() ?? MetodoPago::with('moneda')->where('activo', true)->first();

        if ($primerMetodo) {
            $this->seleccionarMetodo($primerMetodo->id);
        }

        $this->modalPrecuentaVisible = false;
        $this->modalCobroVisible = true;
        $this->mostrarModalCobro = true;
    }

    public function seleccionarMetodo(int $metodoId): void
    {
        $this->limpiarCacheTotales();
        $this->metodoPagoId = $metodoId;
        $metodo = MetodoPago::with('moneda')->find($metodoId);

        if (!$metodo) {
            $this->montoPagoIngresado = $this->restantePorPagarRef;
            return;
        }

        if ($metodo->moneda && ($metodo->moneda->es_referencia || $metodo->moneda->codigo === 'USD')) {
            $this->montoPagoIngresado = $this->restantePorPagarRef;
        } else {
            $this->montoPagoIngresado = $this->restantePorPagarBase;
        }
    }

    public function updatedMetodoPagoId($metodoId): void
    {
        if ($metodoId) {
            $this->seleccionarMetodo((int) $metodoId);
        }
    }

    public function setMontoRapido(float $monto): void
    {
        $this->montoPagoIngresado = round($monto, 2);
    }

    #[Computed]
    public function metodoSeleccionado(): ?MetodoPago
    {
        return $this->metodoPagoId ? MetodoPago::with('moneda')->find($this->metodoPagoId) : null;
    }

    #[Computed]
    public function tasaPagoActual(): float
    {
        $metodo = $this->metodoSeleccionado;
        if ($metodo && $metodo->moneda && ($metodo->moneda->es_referencia || $metodo->moneda->codigo === 'USD')) {
            return (float) TasaCambio::obtenerTasaOficial();
        }
        return 1.0;
    }

    #[Computed]
    public function equivalenteBaseIngresado(): float
    {
        $monto = (float) $this->montoPagoIngresado;
        $metodo = $this->metodoSeleccionado;
        if ($metodo && $metodo->moneda && ($metodo->moneda->es_referencia || $metodo->moneda->codigo === 'USD')) {
            return round($monto * $this->tasaPagoActual, 2);
        }
        return round($monto, 2);
    }

    #[Computed]
    public function totalesComanda(): array
    {
        $vacio = [
            'subtotal_base' => 0.0,
            'subtotal_ref' => 0.0,
            'exento_base' => 0.0,
            'base16' => 0.0,
            'iva16' => 0.0,
            'base8' => 0.0,
            'iva8' => 0.0,
            'monto_iva_base' => 0.0,
            'monto_iva_ref' => 0.0,
            'monto_servicio_usd' => 0.0,
            'monto_servicio_base' => 0.0,
            'monto_igtf_base' => 0.0,
            'monto_igtf_ref' => 0.0,
            'total_neto_base' => 0.0,
            'total_neto_ref' => 0.0,
            'gran_total_base' => 0.0,
            'gran_total_ref' => 0.0,
        ];

        if (!$this->comandaActivaId) {
            return $vacio;
        }

        $comanda = Comanda::with(['detalles.producto'])->find($this->comandaActivaId);
        if (!$comanda) {
            return $vacio;
        }

        $tasa = (float) TasaCambio::obtenerTasaOficial();
        if ($tasa <= 0) {
            $tasa = 1.0;
        }

        $itemsValidos = $comanda->detalles()
            ->where('estado_preparacion', '!=', DetalleComanda::ESTADO_ANULADO)
            ->get();

        $itemsParaCalculo = [];
        $subtotalBaseManual = 0.0;
        $subtotalRefManual = 0.0;

        foreach ($itemsValidos as $item) {
            $cant = (float) $item->cantidad;
            $precioRef = (float) ($item->precio_unitario_usd ?: $item->producto?->precio_venta_base);
            $itemsParaCalculo[] = [
                'cantidad' => $cant,
                'precio_unitario_ref' => $precioRef,
                'alicuota_iva' => (float) ($item->producto?->alicuota_iva ?? 16.0),
                'es_suntuario' => false,
            ];
            $subRef = round($cant * $precioRef, 2);
            $subBase = round($subRef * $tasa, 2);
            $subtotalBaseManual += $subBase;
            $subtotalRefManual += $subRef;
        }

        $calculadora = app(CalculadoraBimonedaService::class);
        $totales = $calculadora->consolidarTotales($itemsParaCalculo, $tasa, 0.0);

        // IGTF 3% sobre pagos registrados en divisas si la empresa lo aplica
        $empresa = Empresa::obtener();
        $calculoIgtf = $calculadora->calcularIgtfQuirurgico($this->pagosRegistrados, $tasa, (bool) ($empresa?->aplica_igtf_divisas ?? false));

        $montoIgtfBase = $calculoIgtf['monto_igtf_ves'];
        $montoIgtfRef = $calculoIgtf['monto_igtf_usd'];

        $granTotalBase = round($totales['total_neto_base'] + $montoIgtfBase, 2);
        $granTotalRef = $calculadora->convertirBaseARef($granTotalBase, $tasa, 2);

        $montoIvaBase = round($totales['impuesto_general'] + $totales['impuesto_reducido'] + $totales['impuesto_suntuario'], 2);
        $montoIvaRef = ($tasa > 0) ? round($montoIvaBase / $tasa, 2) : 0.0;

        return [
            'subtotal_base' => $totales['subtotal_base'],
            'subtotal_ref' => $totales['total_neto_ref'] > 0 ? round($subtotalRefManual, 2) : 0.0,
            'exento_base' => $totales['monto_exento_base'],
            'base16' => $totales['base_imponible_general'],
            'iva16' => $totales['impuesto_general'],
            'base8' => $totales['base_imponible_reducida'],
            'iva8' => $totales['impuesto_reducido'],
            'monto_iva_base' => $montoIvaBase,
            'monto_iva_ref' => $montoIvaRef,
            'monto_servicio_usd' => (float) ($comanda->monto_servicio_usd ?? 0.0),
            'monto_servicio_base' => round(((float) ($comanda->monto_servicio_usd ?? 0.0)) * $tasa, 2),
            'monto_igtf_base' => $montoIgtfBase,
            'monto_igtf_ref' => $montoIgtfRef,
            'total_neto_base' => $totales['total_neto_base'],
            'total_neto_ref' => $totales['total_neto_ref'],
            'gran_total_base' => $granTotalBase,
            'gran_total_ref' => $granTotalRef,
        ];
    }

    #[Computed]
    public function totalComandaRef(): float
    {
        return (float) ($this->totalesComanda['gran_total_ref'] ?? 0.0);
    }

    #[Computed]
    public function totalComandaBase(): float
    {
        return (float) ($this->totalesComanda['gran_total_base'] ?? 0.0);
    }

    #[Computed]
    public function totalPagadoBase(): float
    {
        return round((float) array_sum(array_column($this->pagosRegistrados, 'monto_equivalente_base')), 2);
    }

    #[Computed]
    public function totalPagadoRef(): float
    {
        $tasa = (float) TasaCambio::obtenerTasaOficial();
        return ($tasa > 0) ? round($this->totalPagadoBase / $tasa, 2) : 0.0;
    }

    #[Computed]
    public function restantePorPagarBase(): float
    {
        return max(0, round($this->totalComandaBase - $this->totalPagadoBase, 2));
    }

    #[Computed]
    public function restantePorPagarRef(): float
    {
        $tasa = (float) TasaCambio::obtenerTasaOficial();
        return ($tasa > 0) ? round($this->restantePorPagarBase / $tasa, 2) : 0.0;
    }

    #[Computed]
    public function cambioBase(): float
    {
        return max(0, round($this->totalPagadoBase - $this->totalComandaBase, 2));
    }

    /**
     * Limpia la memoización de propiedades computadas en Livewire 3
     * para asegurar reactividad inmediata en pagos y montos.
     */
    public function limpiarCacheTotales(): void
    {
        unset(
            $this->totalesComanda,
            $this->totalComandaBase,
            $this->totalComandaRef,
            $this->totalPagadoBase,
            $this->totalPagadoRef,
            $this->restantePorPagarBase,
            $this->restantePorPagarRef,
            $this->cambioBase,
            $this->cambioRef
        );
    }

    #[Computed]
    public function cambioRef(): float
    {
        $tasa = (float) TasaCambio::obtenerTasaOficial();
        return ($tasa > 0) ? round($this->cambioBase / $tasa, 2) : 0.0;
    }

    #[Computed]
    public function empresa(): Empresa
    {
        return Empresa::obtenerDatos();
    }

    /**
     * Fallback defensivo para evitar PropertyNotFoundException en Livewire
     */
    public function __get($property)
    {
        if ($property === 'empresa') {
            return Empresa::obtenerDatos();
        }
        return parent::__get($property);
    }

    public function agregarPago(): void
    {
        $metodo = MetodoPago::with('moneda')->findOrFail($this->metodoPagoId);
        $montoIngresado = (float) $this->montoPagoIngresado;

        if ($montoIngresado <= 0) {
            $this->dispatch('alerta', ['tipo' => 'error', 'mensaje' => 'Ingrese un monto mayor a cero']);
            return;
        }

        $tasa = (float) TasaCambio::obtenerTasaOficial();
        $esDivisa = ($metodo->moneda && ($metodo->moneda->es_referencia || $metodo->moneda->codigo === 'USD'));
        $tasaPago = $esDivisa ? $tasa : 1.0;
        $montoEquivalenteBase = $esDivisa ? round($montoIngresado * $tasa, 2) : $montoIngresado;

        if (abs($this->restantePorPagarBase - $montoEquivalenteBase) <= 0.05 && $this->restantePorPagarBase > 0) {
            $montoEquivalenteBase = $this->restantePorPagarBase;
        }

        $this->pagosRegistrados[] = [
            'metodo_pago_id' => $metodo->id,
            'metodo_codigo' => $metodo->codigo,
            'nombre_metodo' => $metodo->nombre,
            'moneda_id' => $metodo->moneda_id ?? ($esDivisa ? (Moneda::obtenerMonedaDivisa()?->id ?? 2) : (Moneda::obtenerMonedaBase()?->id ?? 1)),
            'simbolo_moneda' => $esDivisa ? '$' : 'Bs.',
            'codigo_moneda' => $esDivisa ? 'USD' : 'VES',
            'tasa_cambio_pago' => $tasaPago,
            'monto_en_moneda' => $montoIngresado,
            'monto_equivalente_base' => $montoEquivalenteBase,
            'referencia_operacion' => trim($this->referenciaPago),
            'banco_origen' => trim($this->bancoOrigen),
            'es_divisa' => $esDivisa,
        ];

        $this->referenciaPago = '';
        $this->bancoOrigen = '';
        $this->limpiarCacheTotales();
        $this->seleccionarMetodo($this->metodoPagoId);
    }

    public function eliminarPago(int $index): void
    {
        unset($this->pagosRegistrados[$index]);
        $this->pagosRegistrados = array_values($this->pagosRegistrados);
        $this->limpiarCacheTotales();
        if ($this->metodoPagoId) {
            $this->seleccionarMetodo($this->metodoPagoId);
        }
    }

    public function crearClienteRapido(): void
    {
        $this->validate([
            'nuevoClienteNumDoc' => 'required|string|min:4|max:20',
            'nuevoClienteNombre' => 'required|string|min:3|max:100',
        ]);

        $tipo = strtoupper(trim($this->nuevoClienteTipoDoc ?: 'V'));
        $numLimpio = ltrim(preg_replace('/[^0-9]/', '', $this->nuevoClienteNumDoc), '0');
        $docCompleto = $tipo . '-' . ($numLimpio ?: trim($this->nuevoClienteNumDoc));

        $cliente = Cliente::firstOrCreate(
            ['numero_documento' => $docCompleto],
            [
                'tipo_documento' => $tipo,
                'nombre_razon_social' => trim($this->nuevoClienteNombre),
                'telefono' => trim($this->nuevoClienteTelefono) ?: '0000-0000000',
                'direccion' => trim($this->nuevoClienteDireccion) ?: 'Ciudad',
                'activo' => true,
            ]
        );

        $this->clienteId = $cliente->id;
        if ($this->comandaActivaId) {
            Comanda::where('id', $this->comandaActivaId)->update(['cliente_id' => $cliente->id]);
        }

        $this->modalNuevoClienteVisible = false;
        $this->nuevoClienteNumDoc = '';
        $this->nuevoClienteNombre = '';
        $this->nuevoClienteTelefono = '';
        $this->nuevoClienteDireccion = '';

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Cliente '{$cliente->nombre_razon_social}' registrado y asignado.",
        ]);
    }

    /**
     * Cierre de Comanda y Conversión a Factura Fiscal Inmutable (como en POS normal)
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
        if ($tasaCambio <= 0) {
            $tasaCambio = 1.0;
        }

        $totalObjetivoBase = (float) $this->totalComandaBase;
        $totalObjetivoRef = (float) $this->totalComandaRef;

        // Resolución dinámica y fallback para compatibilidad completa de pruebas
        $metodoDivisa = MetodoPago::where('codigo', 'DIVISAS_USD')->first()
            ?? MetodoPago::where('codigo', 'EFECTIVO_DIVISA')->first()
            ?? MetodoPago::whereLike('nombre', '%DIVISA%', caseSensitive: false)->first()
            ?? MetodoPago::first();

        $metodoEfectivoBs = MetodoPago::where('codigo', 'EFECTIVO_BS')->first();
        $metodoPagoMovil = MetodoPago::where('codigo', 'PAGO_MOVIL')->first();
        $metodoPuntoVenta = MetodoPago::where('codigo', 'PUNTO_DE_VENTA')->first();

        $monedaBase = Moneda::obtenerMonedaBase();
        $monedaDivisa = Moneda::obtenerMonedaDivisa();

        // Si no se agregaron pagos divididos, autogenerar con el método seleccionado o divisa predeterminada
        if (empty($this->pagosRegistrados)) {
            $metodo = $this->metodoPagoId ? MetodoPago::with('moneda')->find($this->metodoPagoId) : $metodoDivisa;
            $esDiv = ($metodo?->moneda && ($metodo->moneda->es_referencia || $metodo->moneda->codigo === 'USD'));
            $monId = $metodo?->moneda_id ?? ($esDiv ? ($monedaDivisa?->id ?? 2) : ($monedaBase?->id ?? 1));

            $this->pagosRegistrados[] = [
                'metodo_pago_id' => $metodo?->id ?? 2,
                'nombre_metodo' => $metodo?->nombre ?? 'Divisas USD',
                'moneda_id' => $monId,
                'simbolo_moneda' => $esDiv ? '$' : 'Bs.',
                'codigo_moneda' => $esDiv ? 'USD' : 'VES',
                'tasa_cambio_pago' => $esDiv ? $tasaCambio : 1.0,
                'monto_en_moneda' => $esDiv ? $totalObjetivoRef : $totalObjetivoBase,
                'monto_equivalente_base' => $totalObjetivoBase,
                'referencia_operacion' => null,
                'banco_origen' => '',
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

        // Calibrar pagos contra el total fiscal objetivo considerando vuelto o microdiferencias
        $pagosAjustados = $this->pagosRegistrados;
        $totalObjetivoConIgtf = (float) $this->totalComandaBase;
        $exceso = round($this->totalPagadoBase - $totalObjetivoConIgtf, 2);

        if ($exceso > 0) {
            for ($i = count($pagosAjustados) - 1; $i >= 0 && $exceso > 0; $i--) {
                $montoActual = (float) $pagosAjustados[$i]['monto_equivalente_base'];
                $aDescontar = min($montoActual, $exceso);
                $nuevoMontoBase = round($montoActual - $aDescontar, 2);
                $tasa = (float) ($pagosAjustados[$i]['tasa_cambio_pago'] ?? 1.0);
                $pagosAjustados[$i]['monto_equivalente_base'] = $nuevoMontoBase;
                $pagosAjustados[$i]['monto_en_moneda'] = ($tasa > 0) ? round($nuevoMontoBase / $tasa, 2) : $nuevoMontoBase;
                $exceso = round($exceso - $aDescontar, 2);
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

        // Armar el payload estructurado de ítems para ServicioFacturacion
        $itemsPayload = [];
        foreach ($itemsValidos as $item) {
            $precioUnit = (float) ($item->precio_unitario_usd ?: $item->producto?->precio_venta_base);
            $itemsPayload[] = [
                'producto_id' => $item->producto_id,
                'cantidad' => (float) $item->cantidad,
                'precio_unitario' => $precioUnit,
                'precio_unitario_ref' => $precioUnit,
                'alicuota_iva' => (float) ($item->producto?->alicuota_iva ?? 16.0),
                'es_suntuario' => false,
                'alicuota_suntuario' => 0.0,
            ];
        }

        // Armar pagos registrados
        $pagosPayload = [];
        foreach ($pagosAjustados as $pr) {
            $metodo = MetodoPago::find($pr['metodo_pago_id'] ?? null);
            $esDiv = ($pr['codigo_moneda'] === 'USD' || $pr['simbolo_moneda'] === '$' || ($pr['es_divisa'] ?? false));
            $pagosPayload[] = [
                'metodo_pago_id' => $pr['metodo_pago_id'],
                'metodo_codigo' => $pr['metodo_codigo'] ?? $metodo?->codigo,
                'codigo' => $pr['metodo_codigo'] ?? $metodo?->codigo,
                'moneda_id' => $pr['moneda_id'],
                'monto_en_moneda' => (float) $pr['monto_en_moneda'],
                'monto_equivalente_base' => (float) $pr['monto_equivalente_base'],
                'tasa_cambio_pago' => (float) $pr['tasa_cambio_pago'],
                'referencia_operacion' => !empty($pr['referencia_operacion']) ? $pr['referencia_operacion'] : null,
                'banco_origen' => !empty($pr['banco_origen']) ? $pr['banco_origen'] : null,
                'es_divisa' => $esDiv,
                'genera_igtf' => $esDiv,
            ];
        }

        $clienteId = $this->clienteId ?: ($comanda->cliente_id ?: Cliente::obtenerClienteContado()->id);

        try {
            $factura = DB::transaction(function () use ($servicioFacturacion, $comanda, $clienteId, $tasaCambio, $itemsPayload, $pagosPayload, $monedaDivisa) {
                $depositoId = Auth::user()?->obtenerSucursalActualId()
                    ?? Deposito::where('activo', true)->first()?->id
                    ?? 1;

                // Crear factura fiscal a través de ServicioFacturacion
                $fac = $servicioFacturacion->crearFactura([
                    'cliente_id' => $clienteId,
                    'deposito_id' => $depositoId,
                    'usuario_id' => Auth::id(),
                    'moneda_id' => $monedaDivisa?->id ?? 2,
                    'tasa_cambio' => $tasaCambio,
                    'items' => $itemsPayload,
                    'pagos' => $pagosPayload,
                    'vendedor_id' => null,
                    'vendedor_nombre' => $comanda->mesonero?->nombre ?? 'Mesonero General',
                ]);

                // Actualizar y cerrar comanda
                $comanda->update([
                    'estado' => Comanda::ESTADO_FACTURADA,
                    'factura_id' => $fac->id,
                    'cerrada_at' => now(),
                ]);

                // Liberar la mesa
                $comanda->mesa->update(['estado' => Mesa::ESTADO_LIBRE]);

                return $fac;
            });

            // Guardar factura para visualización e impresión fiscal inmediata
            $this->facturaRecienteId = $factura->id;
            $this->facturaReciente = $factura;
            $this->facturaRecienteNumero = $factura->numero_factura;
            $this->modalCobroVisible = false;
            $this->mostrarModalCobro = false;
            $this->mostrarModalFacturaEmitida = true;

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Factura {$factura->numero_factura} emitida exitosamente. Mesa liberada.",
            ]);
        } catch (Exception $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al facturar la comanda: ' . $e->getMessage(),
            ]);
        }
    }

    public function cerrarModalFacturaEmitida(): void
    {
        $this->mostrarModalFacturaEmitida = false;
        $this->facturaRecienteId = null;
        $this->facturaReciente = null;
        $this->facturaRecienteNumero = '';
        $this->modoVista = 'salon';
        $this->comandaActivaId = null;
        $this->mesaSeleccionadaId = null;
    }

    /**
     * División de Cuenta (Por partes iguales)
     */
    public function abrirModalDividir(): void
    {
        $this->cantidadPartes = 2;
        $this->modalDividirVisible = true;
    }

    /**
     * ==============================================================
     * GESTIÓN DE SALÓN Y MESAS (INCLUIR Y ELIMINAR ÁREAS Y MESAS)
     * ==============================================================
     */
    public function abrirGestionSalon(string $tab = 'mesas'): void
    {
        $this->tabGestionSalon = $tab;
        $this->nuevaMesaZonaId = $this->zonaSeleccionadaId ?? ZonaSalon::where('activo', true)->first()?->id;
        $this->mesaEditandoId = null;
        $this->zonaEditandoId = null;
        $this->modalGestionSalonVisible = true;
    }

    public function cerrarGestionSalon(): void
    {
        $this->modalGestionSalonVisible = false;
        $this->mesaEditandoId = null;
        $this->zonaEditandoId = null;
    }

    public function crearMesa(): void
    {
        $this->validate([
            'nuevaMesaCodigo' => 'required|string|max:50',
            'nuevaMesaCapacidad' => 'required|integer|min:1|max:50',
            'nuevaMesaZonaId' => 'required|exists:zonas_salon,id',
        ]);

        $mesa = Mesa::create([
            'codigo_nombre' => trim($this->nuevaMesaCodigo),
            'capacidad' => $this->nuevaMesaCapacidad,
            'zona_id' => $this->nuevaMesaZonaId,
            'estado' => Mesa::ESTADO_LIBRE,
            'activo' => true,
        ]);

        $this->nuevaMesaCodigo = '';
        $this->nuevaMesaCapacidad = 4;

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Mesa '{$mesa->codigo_nombre}' creada correctamente.",
        ]);
    }

    public function eliminarMesa(int $mesaId): void
    {
        $mesa = Mesa::findOrFail($mesaId);

        if (!$mesa->estaLibre() || $mesa->comandaActiva()->exists()) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => "No se puede eliminar la mesa '{$mesa->codigo_nombre}' porque está ocupada o en servicio.",
            ]);
            return;
        }

        // Trazabilidad contable: si tiene comandas históricas, desactivación lógica segura
        if ($mesa->comandas()->exists()) {
            $mesa->update(['activo' => false]);
        } else {
            $mesa->delete();
        }

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Mesa '{$mesa->codigo_nombre}' eliminada con éxito.",
        ]);
    }

    public function iniciarEdicionMesa(int $mesaId): void
    {
        $mesa = Mesa::findOrFail($mesaId);
        $this->mesaEditandoId = $mesa->id;
        $this->mesaEditandoCodigo = $mesa->codigo_nombre;
        $this->mesaEditandoCapacidad = $mesa->capacidad;
        $this->mesaEditandoZonaId = $mesa->zona_id;
    }

    public function guardarEdicionMesa(): void
    {
        if (!$this->mesaEditandoId) {
            return;
        }

        $this->validate([
            'mesaEditandoCodigo' => 'required|string|max:50',
            'mesaEditandoCapacidad' => 'required|integer|min:1|max:50',
            'mesaEditandoZonaId' => 'required|exists:zonas_salon,id',
        ]);

        $mesa = Mesa::findOrFail($this->mesaEditandoId);
        $mesa->update([
            'codigo_nombre' => trim($this->mesaEditandoCodigo),
            'capacidad' => $this->mesaEditandoCapacidad,
            'zona_id' => $this->mesaEditandoZonaId,
        ]);

        $this->mesaEditandoId = null;

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Mesa '{$mesa->codigo_nombre}' actualizada.",
        ]);
    }

    public function cancelarEdicionMesa(): void
    {
        $this->mesaEditandoId = null;
        $this->mesaEditandoCodigo = '';
        $this->mesaEditandoCapacidad = 4;
        $this->mesaEditandoZonaId = null;
    }

    public function crearZona(): void
    {
        $this->validate([
            'nuevaZonaNombre' => 'required|string|min:2|max:60',
        ]);

        $maxOrden = (int) ZonaSalon::max('orden');
        $zona = ZonaSalon::create([
            'nombre' => trim($this->nuevaZonaNombre),
            'orden' => $maxOrden + 1,
            'activo' => true,
        ]);

        if (!$this->zonaSeleccionadaId) {
            $this->zonaSeleccionadaId = $zona->id;
        }

        $this->nuevaZonaNombre = '';

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Área '{$zona->nombre}' creada correctamente.",
        ]);
    }

    public function eliminarZona(int $zonaId): void
    {
        $zona = ZonaSalon::with('mesas')->findOrFail($zonaId);
        $mesasOcupadas = $zona->mesas->filter(fn ($m) => !$m->estaLibre() || $m->comandaActiva()->exists());

        if ($mesasOcupadas->isNotEmpty()) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => "No se puede eliminar el área '{$zona->nombre}' porque tiene mesas ocupadas o en servicio.",
            ]);
            return;
        }

        foreach ($zona->mesas as $m) {
            if ($m->comandas()->exists()) {
                $m->update(['activo' => false]);
            } else {
                $m->delete();
            }
        }

        $zona->delete();

        if ($this->zonaSeleccionadaId === $zonaId) {
            $otraZona = ZonaSalon::where('activo', true)->orderBy('orden')->first();
            $this->zonaSeleccionadaId = $otraZona?->id;
        }

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Área '{$zona->nombre}' eliminada con éxito.",
        ]);
    }

    public function iniciarEdicionZona(int $zonaId): void
    {
        $zona = ZonaSalon::findOrFail($zonaId);
        $this->zonaEditandoId = $zona->id;
        $this->zonaEditandoNombre = $zona->nombre;
    }

    public function guardarEdicionZona(): void
    {
        if (!$this->zonaEditandoId) {
            return;
        }

        $this->validate([
            'zonaEditandoNombre' => 'required|string|min:2|max:60',
        ]);

        $zona = ZonaSalon::findOrFail($this->zonaEditandoId);
        $zona->update(['nombre' => trim($this->zonaEditandoNombre)]);
        $this->zonaEditandoId = null;

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Área '{$zona->nombre}' actualizada.",
        ]);
    }

    public function cancelarEdicionZona(): void
    {
        $this->zonaEditandoId = null;
        $this->zonaEditandoNombre = '';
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
                $q->whereLike('nombre', "%{$term}%", caseSensitive: false)
                  ->orWhereLike('codigo_interno', "%{$term}%", caseSensitive: false);
            });
        }

        $platosDisponibles = $platosQuery->take(24)->get();
        $mesasLibres = Mesa::where('estado', Mesa::ESTADO_LIBRE)->where('activo', true)->get();
        $tasaActual = (float) TasaCambio::obtenerTasaOficial();

        $mesaSeleccionada = null;
        if ($this->mesaSeleccionadaId) {
            $mesaSeleccionada = Mesa::with(['comandaActiva.mesonero', 'comandaActiva.detalles.producto'])->find($this->mesaSeleccionadaId);
        }

        $mesoneros = Usuario::where('activo', true)->orderBy('nombre')->get();
        $empresa = Empresa::obtenerDatos();

        $depositos = Deposito::where('activo', true)->orderBy('es_principal', 'desc')->orderBy('nombre')->get();
        $cajas = collect();
        $vendedores = collect();
        try {
            if (class_exists(Caja::class) && Schema::hasTable('cajas')) {
                $cajas = Caja::where('activa', 1)->orderBy('nombre')->get();
            }
            if (class_exists(Vendedor::class) && Schema::hasTable('vendedores')) {
                $vendedores = Vendedor::where('activo', true)->orderBy('nombre')->get();
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error al listar cajas/vendedores en PosRestaurante: ' . $e->getMessage());
        }

        $todasLasZonas = ZonaSalon::where('activo', true)->orderBy('orden')->get();
        $todasLasMesas = Mesa::with('zona')->where('activo', true)->orderBy('zona_id')->orderBy('id')->get();
        $metodosPago = MetodoPago::with('moneda')->where('activo', true)->orderBy('id')->get();
        $facturaReciente = $this->facturaRecienteId ? Factura::with(['detalles.producto', 'pagos.metodoPago', 'cliente', 'vendedor'])->find($this->facturaRecienteId) : null;

        return view('livewire.restaurante.pos-restaurante', [
            'zonas' => $zonas,
            'mesas' => $mesas,
            'mesaSeleccionada' => $mesaSeleccionada,
            'comandaActiva' => $comandaActiva,
            'categorias' => $categorias,
            'platosDisponibles' => $platosDisponibles,
            'mesasLibres' => $mesasLibres,
            'tasaActual' => $tasaActual,
            'clientes' => Cliente::where('activo', true)->orderBy('nombre_razon_social')->take(50)->get(),
            'mesoneros' => $mesoneros,
            'depositos' => $depositos,
            'cajas' => $cajas,
            'vendedores' => $vendedores,
            'empresa' => $empresa,
            'todasLasZonas' => $todasLasZonas,
            'todasLasMesas' => $todasLasMesas,
            'metodosPago' => $metodosPago,
            'facturaReciente' => $facturaReciente,
        ]);
    }
}
