<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\TasaCambio;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GestionPrecios extends Component
{
    use WithPagination;

    // Filtros y Búsqueda
    public string $busqueda = '';
    public string $filtroCategoria = '';
    public string $filtroMargen = 'todos'; // todos, critico, moderado, optimo

    // Tasa oficial en Bolívares (VES / USD)
    public float $tasaCambio = 45.5000;

    // Modal de Edición Individual de Precio y Costo
    public bool $mostrarModalEdicion = false;
    #[Locked]
    public ?int $productoIdEdicion = null;
    public string $productoNombre = '';
    public string $productoCodigo = '';
    public string $categoriaNombre = '';
    public bool $es_pesable = false;

    #[Rule('required|numeric|min:0', message: 'El costo promedio debe ser un número válido.')]
    public float $costo_promedio = 0.0000;

    #[Rule('required|numeric', message: 'El margen de ganancia debe ser un número válido.')]
    public float $margen_ganancia = 30.00;

    #[Rule('required|numeric|min:0.0001', message: 'El precio de venta base debe ser mayor a 0.')]
    public float $precio_venta_base = 0.0000;

    #[Rule('required|numeric|in:0,8,16', message: 'La alícuota de IVA debe ser 0%, 8% o 16%.')]
    public float $alicuota_iva = 16.00;

    public float $precio_con_iva = 0.0000;
    public float $precio_ves_sin_iva = 0.00;
    public float $precio_ves_con_iva = 0.00;
    public float $utilidad_unitaria = 0.0000;

    // Presentaciones Mayoristas del Producto en Edición
    public array $presentaciones = [];

    // Modal de Ajuste Masivo de Precios (Nivel Saint / A2)
    public bool $mostrarModalAjusteMasivo = false;
    public string $tipoAjuste = 'porcentaje'; // 'porcentaje' o 'margen_fijo'
    public string $campoAfectar = 'precio_venta_base'; // 'precio_venta_base' o 'costo_promedio'
    public float $porcentajeAjuste = 5.0; // Ej: +5% o -5%
    public string $categoriaAfectadaId = ''; // Vacío para todas las categorías
    public float $nuevoMargenFijo = 35.0;

    public function mount(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('precios.revisar'))) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        // Cargar tasa de cambio oficial vigente
        $this->tasaCambio = TasaCambio::obtenerTasaOficial('USD', 'VES');
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroCategoria(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroMargen(): void
    {
        $this->resetPage();
    }

    /**
     * Abrir modal para editar precios y estructura de costos de un producto
     */
    public function abrirModalEdicion(int $id): void
    {
        $usuario = Auth::user();
        if (!$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('precios.modificar')) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'No tiene permisos para modificar precios o costos.',
            ]);
            return;
        }

        $producto = Producto::with(['categoria', 'presentaciones'])->findOrFail($id);

        $this->productoIdEdicion = $producto->id;
        $this->productoNombre = $producto->nombre;
        $this->productoCodigo = $producto->codigo_interno . ($producto->codigo_barras ? " / {$producto->codigo_barras}" : '');
        $this->categoriaNombre = $producto->categoria?->nombre ?? 'Sin Categoría';

        $this->costo_promedio = (float) $producto->costo_promedio;
        $this->precio_venta_base = (float) $producto->precio_venta_base;
        $this->alicuota_iva = (float) $producto->alicuota_iva;
        $this->es_pesable = (bool) $producto->es_pesable;

        // Cargar presentaciones mayoristas asociadas
        $this->presentaciones = [];
        foreach ($producto->presentaciones as $pres) {
            $this->presentaciones[] = [
                'id' => $pres->id,
                'nombre' => $pres->nombre,
                'unidades_por_paquete' => (float) $pres->unidades_por_paquete,
                'precio_paquete_usd' => (float) $pres->precio_paquete_usd,
                'precio_unitario_usd' => (float) $pres->precio_unitario_usd,
                'es_principal' => (bool) $pres->es_principal,
            ];
        }

        // Calcular margen inicial
        $this->recalcularMargenDesdePrecio();
        $this->recalcularValoresFinales();

        $this->mostrarModalEdicion = true;
    }

    public function actualizarPrecioPaquetePresentacion(int $index, float $precioPaquete): void
    {
        if (isset($this->presentaciones[$index])) {
            $unids = max(1.0, (float) ($this->presentaciones[$index]['unidades_por_paquete'] ?? 1.0));
            $this->presentaciones[$index]['precio_paquete_usd'] = max(0, $precioPaquete);
            $this->presentaciones[$index]['precio_unitario_usd'] = round(max(0, $precioPaquete) / $unids, 4);
        }
    }

    public function actualizarPrecioUnitarioPresentacion(int $index, float $precioUnitario): void
    {
        if (isset($this->presentaciones[$index])) {
            $unids = max(1.0, (float) ($this->presentaciones[$index]['unidades_por_paquete'] ?? 1.0));
            $this->presentaciones[$index]['precio_unitario_usd'] = max(0, $precioUnitario);
            $this->presentaciones[$index]['precio_paquete_usd'] = round(max(0, $precioUnitario) * $unids, 4);
        }
    }

    public function cerrarModalEdicion(): void
    {
        $this->mostrarModalEdicion = false;
        $this->resetValidation();
    }

    /**
     * Cuando se modifica el Costo o el Margen % -> Recalcular Precio Base
     */
    public function updatedCostoPromedio(): void
    {
        $this->recalcularPrecioDesdeMargen();
        $this->recalcularValoresFinales();
    }

    public function updatedMargenGanancia(): void
    {
        $this->recalcularPrecioDesdeMargen();
        $this->recalcularValoresFinales();
    }

    /**
     * Cuando se modifica manualmente el Precio Base -> Recalcular Margen %
     */
    public function updatedPrecioVentaBase(): void
    {
        $this->recalcularMargenDesdePrecio();
        $this->recalcularValoresFinales();
    }

    public function updatedAlicuotaIva(): void
    {
        $this->recalcularValoresFinales();
    }

    private function recalcularPrecioDesdeMargen(): void
    {
        $costo = max(0, (float) $this->costo_promedio);
        $margen = (float) $this->margen_ganancia;
        $decimales = $this->es_pesable ? 4 : 2;

        if ($costo > 0) {
            $this->precio_venta_base = round($costo * (1 + ($margen / 100)), $decimales);
        }
    }

    private function recalcularMargenDesdePrecio(): void
    {
        $costo = (float) $this->costo_promedio;
        $precio = (float) $this->precio_venta_base;

        if ($costo > 0) {
            $this->margen_ganancia = round((($precio - $costo) / $costo) * 100, 2);
        } else {
            $this->margen_ganancia = 100.0;
        }
    }

    private function recalcularValoresFinales(): void
    {
        $precioBase = (float) $this->precio_venta_base;
        $iva = (float) $this->alicuota_iva;
        $costo = (float) $this->costo_promedio;
        $decimales = $this->es_pesable ? 4 : 2;

        $this->utilidad_unitaria = round($precioBase - $costo, $decimales);
        $this->precio_con_iva = round($precioBase * (1 + ($iva / 100)), $decimales);
        $this->precio_ves_sin_iva = round($precioBase * $this->tasaCambio, $decimales);
        $this->precio_ves_con_iva = round($this->precio_con_iva * $this->tasaCambio, $decimales);
    }

    /**
     * Guardar cambios individuales de precio y costo
     */
    public function guardarPrecio(): void
    {
        $usuario = Auth::user();
        if (!$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('precios.modificar')) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Acción denegada: no posee permiso de modificación de precios.',
            ]);
            return;
        }

        $this->validate();

        $producto = Producto::findOrFail($this->productoIdEdicion);

        DB::transaction(function () use ($producto, $usuario) {
            $precioAnterior = $producto->precio_venta_base;
            $costoAnterior = $producto->costo_promedio;

            $producto->update([
                'costo_promedio' => $this->costo_promedio,
                'ultimo_costo' => $this->costo_promedio,
                'precio_venta_base' => $this->precio_venta_base,
                'alicuota_iva' => $this->alicuota_iva,
            ]);

            // Actualizar precios de presentaciones mayoristas si existen
            foreach ($this->presentaciones as $pRow) {
                if (!empty($pRow['id'])) {
                    $pModel = \App\Models\ProductoPresentacion::where('producto_id', $producto->id)->find($pRow['id']);
                    if ($pModel) {
                        $pModel->update([
                            'precio_paquete_usd' => max(0, (float) $pRow['precio_paquete_usd']),
                            'precio_unitario_usd' => max(0, (float) $pRow['precio_unitario_usd']),
                            'precio_venta_sugerido' => max(0, (float) $pRow['precio_paquete_usd']),
                        ]);
                    }
                }
            }

            // Registrar auditoría forense
            BitacoraAuditoria::create([
                'usuario_id' => $usuario->id,
                'modulo' => 'PRECIOS',
                'accion' => 'ACTUALIZAR_PRECIO_PRODUCTO',
                'tabla' => 'productos',
                'registro_id' => $producto->id,
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'Sistema ERP',
                'datos_anteriores' => [
                    'precio_anterior' => $precioAnterior,
                    'costo_anterior' => $costoAnterior,
                ],
                'datos_nuevos' => [
                    'precio_nuevo' => $this->precio_venta_base,
                    'costo_nuevo' => $this->costo_promedio,
                    'margen_calculado' => $this->margen_ganancia,
                    'alicuota_iva' => $this->alicuota_iva,
                ],
            ]);
        });

        $this->mostrarModalEdicion = false;

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Precios de '{$producto->nombre}' actualizados correctamente.",
        ]);
    }

    /**
     * Abrir herramienta de Ajuste Masivo de Precios (Nivel Saint / A2)
     */
    public function abrirModalAjusteMasivo(): void
    {
        $usuario = Auth::user();
        if (!$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('precios.modificar')) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'No tiene permisos para ejecutar ajustes masivos de precios.',
            ]);
            return;
        }

        $this->mostrarModalAjusteMasivo = true;
    }

    public function cerrarModalAjusteMasivo(): void
    {
        $this->mostrarModalAjusteMasivo = false;
    }

    /**
     * Aplicar ajuste masivo de precios o márgenes
     */
    public function aplicarAjusteMasivo(): void
    {
        $usuario = Auth::user();
        if (!$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('precios.modificar')) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Acción denegada: permisos insuficientes.',
            ]);
            return;
        }

        DB::beginTransaction();
        try {
            $query = Producto::query();

            if (!empty($this->categoriaAfectadaId)) {
                $query->where('categoria_id', (int) $this->categoriaAfectadaId);
            }

            $productos = $query->get();
            $afectados = 0;

            foreach ($productos as $prod) {
                if ($this->tipoAjuste === 'porcentaje') {
                    $factor = 1 + ($this->porcentajeAjuste / 100);

                    if ($this->campoAfectar === 'precio_venta_base') {
                        $nuevoPrecio = max(0.01, round((float) $prod->precio_venta_base * $factor, 4));
                        $prod->update(['precio_venta_base' => $nuevoPrecio]);
                    } else {
                        $nuevoCosto = max(0, round((float) $prod->costo_promedio * $factor, 4));
                        $prod->update([
                            'costo_promedio' => $nuevoCosto,
                            'ultimo_costo' => $nuevoCosto,
                        ]);
                    }
                    $afectados++;
                } elseif ($this->tipoAjuste === 'margen_fijo') {
                    $costo = (float) $prod->costo_promedio;
                    if ($costo > 0) {
                        $nuevoPrecio = round($costo * (1 + ($this->nuevoMargenFijo / 100)), 4);
                        $prod->update(['precio_venta_base' => $nuevoPrecio]);
                        $afectados++;
                    }
                }
            }

            // Registrar en Bitácora Forense
            BitacoraAuditoria::create([
                'usuario_id' => $usuario->id,
                'modulo' => 'PRECIOS',
                'accion' => 'AJUSTE_MASIVO_PRECIOS',
                'tabla' => 'productos',
                'registro_id' => null,
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'Sistema ERP',
                'datos_anteriores' => null,
                'datos_nuevos' => [
                    'tipo_ajuste' => $this->tipoAjuste,
                    'campo_afectado' => $this->campoAfectar,
                    'porcentaje' => $this->porcentajeAjuste,
                    'margen_fijo' => $this->nuevoMargenFijo,
                    'categoria_id' => $this->categoriaAfectadaId ?: 'TODAS',
                    'total_productos_actualizados' => $afectados,
                ],
            ]);

            DB::commit();

            $this->mostrarModalAjusteMasivo = false;

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Ajuste masivo completado con éxito: {$afectados} productos actualizados.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => "Error al ejecutar el ajuste masivo: " . $e->getMessage(),
            ]);
        }
    }

    public function render()
    {
        $query = Producto::with(['categoria', 'unidadMedida', 'presentaciones', 'componentesCombo']);

        // Filtro de búsqueda
        if (!empty($this->busqueda)) {
            $termino = '%' . $this->busqueda . '%';
            $query->where(function ($q) use ($termino) {
                $q->whereLike('nombre', $termino, caseSensitive: false)
                  ->orWhereLike('codigo_interno', $termino, caseSensitive: false)
                  ->orWhereLike('codigo_barras', $termino, caseSensitive: false);
            });
        }

        // Filtro de categoría
        if (!empty($this->filtroCategoria)) {
            $query->where('categoria_id', (int) $this->filtroCategoria);
        }

        // Filtro por margen de ganancia
        if ($this->filtroMargen === 'critico') {
            // Margen < 15% o sin ganancia
            $query->whereRaw('precio_venta_base <= (costo_promedio * 1.15)');
        } elseif ($this->filtroMargen === 'moderado') {
            // Margen entre 15% y 30%
            $query->whereRaw('precio_venta_base > (costo_promedio * 1.15) AND precio_venta_base <= (costo_promedio * 1.30)');
        } elseif ($this->filtroMargen === 'optimo') {
            // Margen > 30%
            $query->whereRaw('precio_venta_base > (costo_promedio * 1.30)');
        }

        $productos = $query->orderBy('nombre', 'asc')->paginate(12);

        // Métricas e Indicadores Generales
        $totalProductos = Producto::count();
        $productosCriticos = Producto::whereRaw('precio_venta_base <= (costo_promedio * 1.15)')->count();
        $promedioMargen = Producto::where('costo_promedio', '>', 0)
            ->selectRaw('AVG(((precio_venta_base - costo_promedio) / NULLIF(costo_promedio, 0)) * 100) as margen_promedio')
            ->value('margen_promedio') ?? 0;

        return view('livewire.admin.gestion-precios', [
            'productos' => $productos,
            'categorias' => Categoria::where('activo', true)->orderBy('nombre')->get(),
            'totalProductos' => $totalProductos,
            'productosCriticos' => $productosCriticos,
            'promedioMargen' => round((float) $promedioMargen, 1),
            'esAdmin' => Auth::user()?->esSuperAdmin() || Auth::user()?->tieneRol('Administrador'),
            'puedeModificar' => Auth::user()?->esSuperAdmin() || Auth::user()?->tieneRol('Administrador') || Auth::user()?->tienePermiso('precios.modificar'),
            'puedeAuditar' => Auth::user()?->esSuperAdmin() || Auth::user()?->tieneRol('Administrador') || Auth::user()?->tienePermiso('precios.auditar'),
        ]);
    }
}
