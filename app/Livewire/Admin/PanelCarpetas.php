<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Categoria;
use App\Models\Factura;
use App\Models\Moneda;
use App\Models\Permiso;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\TasaCambio;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class PanelCarpetas extends Component
{
    // Rol y Usuario seleccionado para gestionar permisos
    public int $rolSeleccionadoId = 2; // Por defecto: Cajero
    #[Locked]
    public ?int $usuarioSeleccionadoId = null;

    // Carpeta abierta en el explorador
    public ?string $carpetaAbierta = null;

    // Búsqueda y Filtros
    public string $busquedaCarpeta = '';

    // Edición rápida de tasa de cambio desde la carpeta de monedas
    public float $nuevaTasaDolar = 45.5000;

    public function boot(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador'))) {
            abort(403, 'Acción denegada: no posee permisos de acceso a la gestión de carpetas.');
        }
    }

    public function mount(): void
    {
        // Verificar que el usuario tenga rol de Administrador o Super Administrador
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador'))) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        // Ejecutar sincronización de permisos inicial únicamente si no existen permisos registrados
        if (Permiso::count() === 0) {
            $this->sincronizarPermisosCarpetas();
        }

        // Obtener primer rol para edición de permisos (incluyendo Super Administrador y Administrador)
        $primerRol = Rol::orderBy('id')->first();
        if ($primerRol) {
            $this->rolSeleccionadoId = $primerRol->id;
        }

        // Cargar tasa actual oficial
        $this->nuevaTasaDolar = TasaCambio::obtenerTasaOficial('USD', 'VES');
    }

    /**
     * Definición de Carpetas / Módulos del Sistema
     */
    public function getCarpetasProperty(): array
    {
        return [
            [
                'clave' => 'usuarios',
                'nombre' => 'Usuarios y Seguridad',
                'icono' => '👥',
                'color' => 'indigo',
                'descripcion' => 'Cuentas de acceso, roles, sesiones activas y contraseñas.',
                'conteo' => Usuario::count() . ' Usuarios',
                'ruta' => route('admin.usuarios'),
            ],
            [
                'clave' => 'inventario',
                'nombre' => 'Control de Inventario',
                'icono' => '📦',
                'color' => 'emerald',
                'descripcion' => 'Depósitos, transferencias, ajustes de stock y Kárdex.',
                'conteo' => '2 Depósitos',
                'ruta' => route('admin.inventario'),
            ],
            [
                'clave' => 'categorias',
                'nombre' => 'Categorías de Productos',
                'icono' => '🏷️',
                'color' => 'amber',
                'descripcion' => 'Familias, grupos y clasificación de mercancías.',
                'conteo' => Categoria::count() . ' Categorías',
                'ruta' => route('admin.categorias'),
            ],
            [
                'clave' => 'productos',
                'nombre' => 'Catálogo de Productos',
                'icono' => '🛍️',
                'color' => 'blue',
                'descripcion' => 'Artículos, códigos de barra EAN-13, fotos y descripciones.',
                'conteo' => Producto::count() . ' Productos',
                'ruta' => route('admin.productos'),
            ],
            [
                'clave' => 'precios',
                'nombre' => 'Lista de Precios y Costos',
                'icono' => '💲',
                'color' => 'rose',
                'descripcion' => 'Precios base, margen de ganancia y costos promedio (CPP).',
                'conteo' => 'Márgenes & Costos',
                'ruta' => route('admin.precios'),
            ],
            [
                'clave' => 'monedas',
                'nombre' => 'Monedas y Tasas de Cambio',
                'icono' => '🪙',
                'color' => 'yellow',
                'descripcion' => 'Bolívares (VES), Dólares (USD), Euros y cotizaciones oficiales.',
                'conteo' => Moneda::count() . ' Monedas',
                'ruta' => route('admin.monedas'),
            ],
            [
                'clave' => 'ventas',
                'nombre' => 'Facturación y Ventas (POS)',
                'icono' => '🧾',
                'color' => 'purple',
                'descripcion' => 'Punto de venta, control fiscal, facturas del día y créditos.',
                'conteo' => Factura::count() . ' Facturas',
                'ruta' => route('admin.facturas'),
            ],
            [
                'clave' => 'vendedores_cajas',
                'nombre' => 'Vendedores y Cajas',
                'icono' => '👥',
                'color' => 'orange',
                'descripcion' => 'Vendedores que atienden clientes y terminales de cobro (cajas físicas).',
                'conteo' => (\Illuminate\Support\Facades\Schema::hasTable('vendedores') ? \App\Models\Vendedor::count() : 0) . ' Vendedores',
                'ruta' => route('admin.vendedores_cajas'),
            ],
            [
                'clave' => 'contabilidad',
                'nombre' => 'Contabilidad y Auditoría',
                'icono' => '📊',
                'color' => 'sky',
                'descripcion' => 'Plan de cuentas, comprobantes de diario y bitácora forense.',
                'conteo' => 'Libro Mayor & Balances',
                'ruta' => route('admin.contabilidad'),
            ],
            [
                'clave' => 'nomina',
                'nombre' => 'Nómina y Recursos Humanos',
                'icono' => '💼',
                'color' => 'teal',
                'descripcion' => 'Fichas de empleados, cargos, conceptos y retenciones de ley.',
                'conteo' => 'Recibos Quincenales',
                'ruta' => route('admin.nomina'),
            ],
            [
                'clave' => 'empresa',
                'nombre' => 'Datos de la Empresa y Local',
                'icono' => '🏢',
                'color' => 'orange',
                'descripcion' => 'Razón social, RIF, dueño, dirección, teléfonos y logotipo para facturas.',
                'conteo' => 'Membrete & Logo',
                'ruta' => route('admin.empresa'),
            ],
            [
                'clave' => 'restaurante',
                'nombre' => 'Salón, Mesas y Restaurante',
                'icono' => '🍽️',
                'color' => 'amber',
                'descripcion' => 'Mesas de salón, comandas a cocina y monitor de despacho KDS.',
                'conteo' => (\Illuminate\Support\Facades\Schema::hasTable('mesas') ? \App\Models\Mesa::count() : 0) . ' Mesas',
                'ruta' => route('pos.restaurante'),
            ],
        ];
    }

    /**
     * Alternar permiso en tiempo real para el rol seleccionado
     */
    public function alternarPermiso(string $carpetaClave, string $accion): void
    {
        $rol = Rol::findOrFail($this->rolSeleccionadoId);
        $operador = Auth::user();
        if ($rol->nombre === 'Super Administrador' && !$operador->esSuperAdmin()) {
            abort(403, 'Solo un Super Administrador puede modificar los permisos del rol Super Administrador.');
        }

        $clavePermiso = "{$carpetaClave}.{$accion}";

        $permiso = Permiso::firstOrCreate(
            ['clave' => $clavePermiso],
            [
                'nombre' => ucfirst($accion) . ' ' . ucfirst($carpetaClave),
                'modulo' => strtoupper($carpetaClave),
                'descripcion' => "Permite {$accion} en la carpeta de {$carpetaClave}",
            ]
        );

        // Si ya lo tiene, se remueve. Si no, se agrega de forma segura sin duplicar
        if ($rol->permisos()->where('permisos.id', $permiso->id)->exists()) {
            $rol->permisos()->detach($permiso->id);
            $estado = 'Revocado';
        } else {
            $rol->permisos()->syncWithoutDetaching([$permiso->id]);
            $estado = 'Concedido';
        }

        // Registrar en la Bitácora de Auditoría
        BitacoraAuditoria::create([
            'usuario_id' => Auth::id(),
            'modulo' => 'SEGURIDAD',
            'accion' => 'MODIFICAR_PERMISOS',
            'tabla' => 'permiso_rol',
            'registro_id' => $rol->id,
            'datos_nuevos' => [
                'rol' => $rol->nombre,
                'permiso' => $clavePermiso,
                'accion_aplicada' => $estado,
            ],
            'direccion_ip' => request()->ip(),
            'agente_usuario' => request()->userAgent(),
        ]);

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Permiso '{$accion}' para '{$rol->nombre}' en carpeta {$carpetaClave}: {$estado}",
        ]);
    }

    /**
     * Verificar si el rol tiene un permiso particular
     */
    public function rolTienePermiso(string $carpetaClave, string $accion): bool
    {
        $rol = Rol::with('permisos')->find($this->rolSeleccionadoId);
        if (!$rol) {
            return false;
        }

        $clave = "{$carpetaClave}.{$accion}";
        return $rol->permisos->contains('clave', $clave);
    }

    /**
     * Abrir vista de explorador de la carpeta seleccionada
     */
    public function abrirCarpeta(string $clave): void
    {
        $this->carpetaAbierta = $clave;
    }

    public function cerrarCarpeta(): void
    {
        $this->carpetaAbierta = null;
    }

    /**
     * Guardar actualización rápida de tasa de cambio
     */
    public function actualizarTasaCambio(): void
    {
        $operador = Auth::user();
        if (!$operador || (!$operador->esSuperAdmin() && !$operador->tieneRol('Administrador') && !$operador->tienePermiso('monedas.modificar'))) {
            abort(403, 'Acción denegada: no posee permisos para modificar la tasa cambiaria.');
        }

        if ($this->nuevaTasaDolar > 0) {
            TasaCambio::actualizarTasaOficial(
                (float) $this->nuevaTasaDolar,
                'Ajuste Manual Administrador (Carpetas)',
                now()->toDateString(),
                'USD',
                'VES',
                auth()->id()
            );

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Tasa cambiaria actualizada a: {$this->nuevaTasaDolar} Bs.",
            ]);
        }
    }

    /**
     * Consultar cotización oficial del BCV vía API y cargarla en el formulario
     */
    public function consultarTasaBcv(): void
    {
        $resultado = \App\Services\ServicioTasaCambioApi::consultarTasaBcv();

        if ($resultado['exito'] && !empty($resultado['tasa'])) {
            $this->nuevaTasaDolar = (float) $resultado['tasa'];
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Cotización BCV consultada: {$resultado['tasa']} Bs. por 1 USD.",
            ]);
        } else {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => $resultado['mensaje'] ?? 'No se pudo consultar la cotización oficial del BCV.',
            ]);
        }
    }

    /**
     * Asegurar que existan los permisos granulares para cada carpeta
     */
    private function sincronizarPermisosCarpetas(): void
    {
        $acciones = ['revisar', 'modificar', 'auditar'];

        foreach ($this->carpetas as $carpeta) {
            foreach ($acciones as $acc) {
                $clave = "{$carpeta['clave']}.{$acc}";
                Permiso::firstOrCreate(
                    ['clave' => $clave],
                    [
                        'nombre' => ucfirst($acc) . ' ' . $carpeta['nombre'],
                        'modulo' => strtoupper($carpeta['clave']),
                        'descripcion' => "Permite {$acc} en la carpeta de {$carpeta['nombre']}",
                    ]
                );
            }
        }
    }

    public function render()
    {
        $roles = Rol::orderBy('id')
            ->with(['usuarios' => function ($q) {
                $q->with('caja')->orderBy('nombre');
            }])
            ->get();

        $rolActual = Rol::with(['usuarios' => function ($q) {
            $q->with('caja')->orderBy('nombre');
        }])->find($this->rolSeleccionadoId);

        if (!$rolActual && $roles->isNotEmpty()) {
            $rolActual = $roles->first();
            $this->rolSeleccionadoId = $rolActual->id;
        }

        return view('livewire.admin.panel-carpetas', [
            'roles' => $roles,
            'rolActual' => $rolActual,
            'usuariosDelRol' => $rolActual ? $rolActual->usuarios : collect(),
            'ultimosUsuarios' => Usuario::with('roles')->latest()->take(6)->get(),
            'ultimosProductos' => Producto::with(['categoria', 'unidadMedida'])->latest()->take(6)->get(),
            'ultimasMonedas' => Moneda::with('tasasOrigen')->get(),
            'ultimasFacturas' => Factura::with('cliente')->latest('id')->take(6)->get(),
            'ultimasBitacoras' => BitacoraAuditoria::with('usuario')->latest()->take(6)->get(),
        ]);
    }
}
