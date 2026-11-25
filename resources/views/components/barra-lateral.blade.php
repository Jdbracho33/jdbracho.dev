@props(['moduloActivo' => ''])

@php
    $usuario = auth()->user();
    $esAdmin = $usuario ? ($usuario->esSuperAdmin() || $usuario->tieneRol('Administrador')) : false;

    // Medición del Peso Total de la Base de Datos y Control de Hosting
    $infoBD = \App\Services\ServicioBaseDatos::obtenerTamanoFormateado();
    $empresaDatos = \App\Models\Empresa::obtenerDatos();
    $configSistema = \App\Models\ConfiguracionSistema::obtener();
    $soportaRestaurante = $configSistema ? $configSistema->soportaRestaurante() : false;

    // Elementos del Menú con verificación estricta de permisos
    $menuItems = [
        [
            'titulo' => 'Tablero / Dashboard',
            'ruta' => route('admin.dashboard'),
            'icono' => '📊',
            'clave' => 'dashboard',
            'permitido' => true,
            'subtexto' => 'Métricas & KPIs en Vivo',
        ],
        [
            'titulo' => 'Panel de Carpetas',
            'ruta' => route('admin.carpetas'),
            'icono' => '📂',
            'clave' => 'carpetas',
            'permitido' => $esAdmin,
            'subtexto' => 'Permisos & Seguridad',
        ],
        [
            'titulo' => 'Punto de Venta (POS)',
            'ruta' => route('pos'),
            'icono' => '🛒',
            'clave' => 'pos',
            'modulo_licencia' => 'pos',
            'permitido' => $esAdmin || $usuario->tienePermiso('ventas.revisar'),
            'subtexto' => 'Facturación Fiscal',
        ],
        [
            'titulo' => 'Salón & Mesas',
            'ruta' => \Illuminate\Support\Facades\Route::has('pos.restaurante') ? route('pos.restaurante') : route('pos'),
            'icono' => '🍽️',
            'clave' => 'restaurante_mesas',
            'permitido' => ($soportaRestaurante || $esAdmin || $usuario->tienePermiso('restaurante.mesas') || $usuario->tienePermiso('restaurante.revisar')) && ($esAdmin || $usuario->tienePermiso('restaurante.mesas') || $usuario->tienePermiso('restaurante.revisar') || $usuario->tieneRol('Mesonero') || $usuario->tieneRol('Cajero')),
            'subtexto' => 'Mapa de Salón & Comandas',
        ],
        [
            'titulo' => 'Monitor de Cocina (KDS)',
            'ruta' => \Illuminate\Support\Facades\Route::has('cocina.monitor') ? route('cocina.monitor') : route('pos'),
            'icono' => '👨‍🍳',
            'clave' => 'monitor_cocina',
            'permitido' => ($soportaRestaurante || $esAdmin || $usuario->tieneRol('Cocinero') || $usuario->tienePermiso('cocina.revisar') || $usuario->tienePermiso('restaurante.comandar') || $usuario->tienePermiso('restaurante.revisar')) && ($esAdmin || $usuario->tieneRol('Cocinero') || $usuario->tienePermiso('cocina.revisar') || $usuario->tienePermiso('restaurante.comandar') || $usuario->tienePermiso('restaurante.revisar') || $usuario->tieneRol('Mesonero') || $usuario->tieneRol('Cajero')),
            'subtexto' => 'Despacho & Barra',
        ],
        [
            'titulo' => 'Producción Cocina & Recetas',
            'ruta' => \Illuminate\Support\Facades\Route::has('cocina.produccion') ? route('cocina.produccion') : route('pos'),
            'icono' => '🍲',
            'clave' => 'produccion_cocina',
            'permitido' => ($soportaRestaurante || $esAdmin || $usuario->tieneRol('Cocinero') || $usuario->tienePermiso('cocina.revisar') || $usuario->tienePermiso('cocina.reportar') || $usuario->tienePermiso('cocina.recetas')) && ($esAdmin || $usuario->tieneRol('Cocinero') || $usuario->tienePermiso('cocina.revisar') || $usuario->tienePermiso('cocina.reportar') || $usuario->tienePermiso('cocina.recetas') || $usuario->tieneRol('Mesonero') || $usuario->tieneRol('Almacenista')),
            'subtexto' => 'Reporte & Escandallos',
        ],
        [
            'titulo' => 'Presupuestos & Cotizaciones',
            'ruta' => route('admin.cotizaciones'),
            'icono' => '📑',
            'clave' => 'cotizaciones',
            'modulo_licencia' => 'facturas',
            'permitido' => $esAdmin || $usuario->tienePermiso('ventas.revisar'),
            'subtexto' => 'Cotizaciones a Venta',
        ],
        [
            'titulo' => 'Cobranzas & CxC',
            'ruta' => route('admin.cobranzas'),
            'icono' => '💵',
            'clave' => 'cobranzas',
            'modulo_licencia' => 'facturas',
            'permitido' => $esAdmin || $usuario->tienePermiso('ventas.revisar'),
            'subtexto' => 'Cartera & Antigüedad',
        ],
        [
            'titulo' => 'Facturas del Día',
            'ruta' => route('admin.facturas'),
            'icono' => '🧾',
            'clave' => 'facturas',
            'modulo_licencia' => 'facturas',
            'permitido' => $esAdmin || $usuario->tienePermiso('ventas.revisar'),
            'subtexto' => 'Visualizar & Reimprimir',
        ],
        [
            'titulo' => 'Boletos Aéreos',
            'ruta' => route('admin.facturas', ['tab' => 'boletos']),
            'icono' => '✈️',
            'clave' => 'boletos',
            'modulo_licencia' => 'boletos',
            'permitido' => $esAdmin || $usuario->tienePermiso('ventas.revisar'),
            'subtexto' => 'Emisión & Pasajeros',
        ],
        [
            'titulo' => 'Libros Fiscales',
            'ruta' => route('admin.libros_fiscales'),
            'icono' => '🏛️',
            'clave' => 'libros_fiscales',
            'modulo_licencia' => 'libros_fiscales',
            'permitido' => $esAdmin || $usuario->tienePermiso('ventas.revisar') || $usuario->tienePermiso('contabilidad.revisar'),
            'subtexto' => 'SENIAT Ventas & Compras',
        ],
        [
            'titulo' => 'Vendedores y Cajas',
            'ruta' => route('admin.vendedores_cajas'),
            'icono' => '👥',
            'clave' => 'vendedores_cajas',
            'permitido' => $esAdmin || $usuario->tienePermiso('ventas.revisar'),
            'subtexto' => 'Asignación & Terminales',
        ],
        [
            'titulo' => 'Gestión de Usuarios',
            'ruta' => route('admin.usuarios'),
            'icono' => '👥',
            'clave' => 'usuarios',
            'permitido' => $esAdmin || $usuario->tienePermiso('usuarios.revisar'),
            'subtexto' => 'Cuentas & Roles',
        ],
        [
            'titulo' => 'Control de Inventario',
            'ruta' => route('admin.inventario'),
            'icono' => '📦',
            'clave' => 'inventario',
            'modulo_licencia' => 'inventario',
            'permitido' => $esAdmin || $usuario->tienePermiso('inventario.revisar'),
            'subtexto' => 'Depósitos & Kárdex',
        ],
        [
            'titulo' => 'Sucursales & Tiendas',
            'ruta' => route('admin.sucursales'),
            'icono' => '🏢',
            'clave' => 'sucursales',
            'modulo_licencia' => 'inventario',
            'permitido' => $esAdmin || $usuario->tienePermiso('inventario.revisar') || $usuario->tienePermiso('sistema.configurar'),
            'subtexto' => 'Red Multisucursal & Tienda',
        ],
        [
            'titulo' => 'Traslados de Mercancía',
            'ruta' => route('admin.traslados'),
            'icono' => '🚚',
            'clave' => 'traslados',
            'modulo_licencia' => 'inventario',
            'permitido' => $esAdmin || $usuario->tienePermiso('inventario.trasladar') || $usuario->tienePermiso('inventario.revisar'),
            'subtexto' => 'Entre Depósitos',
        ],
        [
            'titulo' => 'Tomas de Inventario',
            'ruta' => route('admin.tomas_inventario'),
            'icono' => '📋',
            'clave' => 'tomas_inventario',
            'modulo_licencia' => 'inventario',
            'permitido' => $esAdmin || $usuario->tienePermiso('inventario.conteo') || $usuario->tienePermiso('inventario.revisar'),
            'subtexto' => 'Conteo Físico & Ajustes',
        ],
        [
            'titulo' => 'Compras & CxP',
            'ruta' => route('admin.compras'),
            'icono' => '🛒',
            'clave' => 'compras',
            'modulo_licencia' => 'inventario',
            'permitido' => $esAdmin || $usuario->tienePermiso('compras.revisar') || $usuario->tienePermiso('inventario.revisar'),
            'subtexto' => 'Recepción & Cuentas por Pagar',
        ],
        [
            'titulo' => 'Proveedores',
            'ruta' => route('admin.proveedores'),
            'icono' => '🏢',
            'clave' => 'proveedores',
            'modulo_licencia' => 'inventario',
            'permitido' => $esAdmin || $usuario->tienePermiso('compras.revisar'),
            'subtexto' => 'Directorio & Retenciones',
        ],
        [
            'titulo' => 'Categorías',
            'ruta' => route('admin.categorias'),
            'icono' => '🏷️',
            'clave' => 'categorias',
            'modulo_licencia' => 'inventario',
            'permitido' => $esAdmin || $usuario->tienePermiso('categorias.revisar'),
            'subtexto' => 'Familias de Productos',
        ],
        [
            'titulo' => 'Catálogo de Productos',
            'ruta' => route('admin.productos'),
            'icono' => '🛍️',
            'clave' => 'productos',
            'modulo_licencia' => 'inventario',
            'permitido' => $esAdmin || $usuario->tienePermiso('productos.revisar'),
            'subtexto' => 'Artículos & Códigos',
        ],
        [
            'titulo' => 'Precios y Costos',
            'ruta' => route('admin.precios'),
            'icono' => '💲',
            'clave' => 'precios',
            'modulo_licencia' => 'inventario',
            'permitido' => $esAdmin || $usuario->tienePermiso('precios.revisar'),
            'subtexto' => 'Margen & Costeo CPP',
        ],
        [
            'titulo' => 'Monedas y Tasas',
            'ruta' => route('admin.monedas'),
            'icono' => '🪙',
            'clave' => 'monedas',
            'modulo_licencia' => 'multimoneda',
            'permitido' => $esAdmin || $usuario->tienePermiso('monedas.revisar'),
            'subtexto' => 'Cotización Dólar Oficial',
        ],
        [
            'titulo' => 'Tesorería & Bancos',
            'ruta' => route('admin.monedas', ['tab' => 'bancos']),
            'icono' => '🏦',
            'clave' => 'bancos',
            'modulo_licencia' => 'bancos',
            'permitido' => $esAdmin || $usuario->tienePermiso('monedas.revisar'),
            'subtexto' => 'Cuentas & Conciliación',
        ],
        [
            'titulo' => 'Contabilidad & Asientos',
            'ruta' => route('admin.contabilidad'),
            'icono' => '📊',
            'clave' => 'contabilidad',
            'modulo_licencia' => 'contabilidad',
            'permitido' => $esAdmin || $usuario->tienePermiso('contabilidad.revisar'),
            'subtexto' => 'Libro Diario & Mayor',
        ],
        [
            'titulo' => 'Períodos Fiscales',
            'ruta' => route('admin.periodos_fiscales'),
            'icono' => '🔒',
            'clave' => 'periodos_fiscales',
            'modulo_licencia' => 'contabilidad',
            'permitido' => $esAdmin || $usuario->tienePermiso('periodos.cerrar'),
            'subtexto' => 'Cierre Mensual & Anual',
        ],
        [
            'titulo' => 'Auditoría Forense',
            'ruta' => route('admin.auditoria'),
            'icono' => '🕵️‍♂️',
            'clave' => 'auditoria',
            'permitido' => $esAdmin || $usuario->tienePermiso('auditoria.revisar'),
            'subtexto' => 'Trazabilidad & Diffs',
        ],
        [
            'titulo' => 'Nómina & Personal',
            'ruta' => route('admin.nomina'),
            'icono' => '💼',
            'clave' => 'nomina',
            'modulo_licencia' => 'nomina',
            'permitido' => $esAdmin || $usuario->tienePermiso('nomina.revisar'),
            'subtexto' => 'Recibos & Retenciones',
        ],
        [
            'titulo' => 'Datos de Empresa',
            'ruta' => route('admin.empresa'),
            'icono' => '🏢',
            'clave' => 'empresa',
            'permitido' => $esAdmin || $usuario->tienePermiso('sistema.configurar'),
            'subtexto' => 'Logo, RIF & Membrete',
        ],
        [
            'titulo' => 'Guía de Instalación',
            'ruta' => route('welcome'),
            'icono' => '📖',
            'clave' => 'instalacion',
            'permitido' => true,
            'subtexto' => 'Windows / Mac / Linux',
        ],
    ];

    // Evaluar permisos y licencias para ordenar: los autorizados van en la parte superior
    $itemsAutorizados = [];
    $itemsRestringidos = [];

    foreach ($menuItems as $item) {
        $moduloLic = $item['modulo_licencia'] ?? null;
        $licenciaHabilitada = true;
        if ($moduloLic && !$usuario?->esSuperAdmin()) {
            $licenciaHabilitada = \App\Models\ConfiguracionSistema::moduloHabilitado($moduloLic);
        }
        $item['licencia_habilitada'] = $licenciaHabilitada;
        $item['acceso_concedido'] = ($item['permitido'] && $licenciaHabilitada);

        if ($item['acceso_concedido']) {
            $itemsAutorizados[] = $item;
        } else {
            $itemsRestringidos[] = $item;
        }
    }
@endphp

<aside x-data="{ 
            colapsado: true, 
            movilAbierto: false, 
            modalAlmacenamiento: false, 
            cuotaMb: {{ $infoBD['cuota_hosting_mb'] }}, 
            busquedaCarpeta: '',
            modalVisualizacion: false,
            temaActual: 'sistema',
            tamanoActual: 'md',
            contrasteActual: 'normal',
            densidadActual: 'normal',
            animacionesActual: 'activas',
            cambiarTema(t) {
                this.temaActual = t;
                localStorage.setItem('erp_tema', t);
                window.aplicarPreferenciasVisuales();
            },
            cambiarTamano(s) {
                this.tamanoActual = s;
                localStorage.setItem('erp_tamano_letra', s);
                window.aplicarPreferenciasVisuales();
            },
            cambiarContraste(c) {
                this.contrasteActual = c;
                localStorage.setItem('erp_contraste', c);
                window.aplicarPreferenciasVisuales();
            },
            cambiarDensidad(d) {
                this.densidadActual = d;
                localStorage.setItem('erp_densidad', d);
                window.aplicarPreferenciasVisuales();
            },
            cambiarAnimaciones(a) {
                this.animacionesActual = a;
                localStorage.setItem('erp_animaciones', a);
                window.aplicarPreferenciasVisuales();
            },
            restablecerPorDefecto() {
                this.cambiarTema('sistema');
                this.cambiarTamano('md');
                this.cambiarContraste('normal');
                this.cambiarDensidad('normal');
                this.cambiarAnimaciones('activas');
            },
            centrarItemActivo() {
                this.$nextTick(() => {
                    const nav = this.$refs.menuNav;
                    const activo = this.$refs.itemActivo || document.getElementById('item-menu-activo');
                    if (nav && activo) {
                        const scrollDestino = activo.offsetTop - (nav.clientHeight / 2) + (activo.offsetHeight / 2);
                        nav.scrollTo({
                            top: Math.max(0, scrollDestino),
                            behavior: 'smooth'
                        });
                    }
                });
            },
            scrollAlMedio(elemento) {
                const nav = this.$refs.menuNav;
                if (nav && elemento) {
                    const scrollDestino = elemento.offsetTop - (nav.clientHeight / 2) + (elemento.offsetHeight / 2);
                    nav.scrollTo({
                        top: Math.max(0, scrollDestino),
                        behavior: 'smooth'
                    });
                }
            }
       }" 
       x-init="
            temaActual = localStorage.getItem('erp_tema') || 'sistema';
            tamanoActual = localStorage.getItem('erp_tamano_letra') || 'md';
            contrasteActual = localStorage.getItem('erp_contraste') || 'normal';
            densidadActual = localStorage.getItem('erp_densidad') || 'normal';
            animacionesActual = localStorage.getItem('erp_animaciones') || 'activas';
            centrarItemActivo();
            setTimeout(() => centrarItemActivo(), 150);
            if (!window.__sidebarCentradoListener) {
                window.__sidebarCentradoListener = true;
                document.addEventListener('livewire:navigated', () => {
                    setTimeout(() => {
                        const nav = document.querySelector('[x-ref=\'menuNav\']');
                        const activo = document.getElementById('item-menu-activo');
                        if (nav && activo) {
                            const scrollDestino = activo.offsetTop - (nav.clientHeight / 2) + (activo.offsetHeight / 2);
                            nav.scrollTo({ top: Math.max(0, scrollDestino), behavior: 'smooth' });
                        }
                    }, 80);
                });
            }
       "
       @abrir-modal-visualizacion.window="modalVisualizacion = true" 
       @abrir-menu-movil.window="movilAbierto = true"
       @cerrar-menu-movil.window="movilAbierto = false"
       @toggle-menu-movil.window="movilAbierto = !movilAbierto"
       class="flex-shrink-0 z-30 transition-all duration-300">
    
    <!-- 1. Botón Flotante Principal para Teléfonos y Uso Vertical (Thumb Zone) -->
    <div class="lg:hidden fixed bottom-20 left-4 z-40" 
         x-show="!movilAbierto"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-75 -translate-x-4"
         x-transition:enter-end="opacity-100 scale-100 translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-75 -translate-x-4"
         style="display: none;">
        <button type="button" 
                @click="movilAbierto = true" 
                class="group flex items-center space-x-2.5 bg-slate-900/95 hover:bg-slate-800 text-white pl-3 pr-4 py-2.5 rounded-full shadow-2xl border-2 border-indigo-500/80 active:scale-95 transition-all cursor-pointer backdrop-blur-md shadow-indigo-950/60 ring-4 ring-indigo-500/20"
                title="Abrir Menú de Navegación">
            <span class="flex items-center justify-center w-7 h-7 rounded-full bg-indigo-600 text-white shadow-md group-hover:bg-indigo-500 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </span>
            <div class="text-left">
                <span class="text-xs font-black tracking-wider text-white uppercase block leading-none">Menú</span>
                <span class="text-[9px] font-bold text-indigo-400 block leading-none mt-0.5">Barra Lateral</span>
            </div>
        </button>
    </div>

    <!-- 2. Botón Superior Fijo para Móviles (Header Zone) -->
    <button type="button" 
            x-show="!movilAbierto"
            @click="movilAbierto = true" 
            class="lg:hidden fixed top-3 left-3 z-30 p-2 bg-slate-900/90 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl border border-slate-700 shadow-xl active:scale-95 transition cursor-pointer backdrop-blur-sm"
            title="Abrir Menú de Navegación">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path>
        </svg>
    </button>

    <!-- Backdrop oscuro para móviles -->
    <div x-show="movilAbierto" 
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="movilAbierto = false"
         class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-40 lg:hidden"
         style="display: none;"></div>

    <!-- Barra Lateral Principal -->
    <div :class="{
            'w-72 sm:w-80 lg:w-64': !colapsado || movilAbierto, 
            'lg:w-20': colapsado && !movilAbierto,
            'translate-x-0': movilAbierto,
            '-translate-x-full lg:translate-x-0': !movilAbierto
         }"
         class="fixed lg:static inset-y-0 left-0 bg-slate-900 border-r border-slate-800 flex flex-col justify-between shadow-2xl transition-all duration-300 z-50 lg:z-30 h-full">
        
        <!-- Encabezado de la Barra Lateral con Control de Peso de Base de Datos y Hosting -->
        <div class="p-2.5 border-b border-slate-800">
            <div class="flex items-center justify-between" :class="{ 'justify-center': colapsado && !movilAbierto }">
                <div class="flex items-center space-x-2 overflow-hidden flex-1 mr-1.5" x-show="!colapsado || movilAbierto">
                    @if($empresaDatos?->logo_url)
                        <img src="{{ $empresaDatos->logo_url }}" alt="Logo" class="w-7 h-7 object-contain rounded-lg p-0.5 bg-white flex-shrink-0 shadow">
                    @else
                        <div class="p-1.5 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-lg text-white font-black text-[10px] shadow-md shadow-indigo-600/30 flex-shrink-0">
                            ERP
                        </div>
                    @endif
                    
                    <!-- Indicador de Peso de la Base de Datos al Lado del Logo -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center space-x-1">
                            <span class="inline-flex items-center px-1 py-0.5 rounded text-[9px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20" title="Peso total ocupado por tablas e índices">
                                💾 {{ $infoBD['formateado'] }}
                            </span>
                            <button type="button" 
                                    @click="modalAlmacenamiento = true" 
                                    class="text-[9px] text-slate-400 hover:text-indigo-400 font-semibold truncate flex items-center gap-0.5 group transition cursor-pointer" 
                                    title="Haga clic para editar manualmente la cuota de hosting (MB)">
                                <span>/ {{ $infoBD['cuota_hosting_mb'] }}MB</span>
                                <svg class="w-2.5 h-2.5 opacity-60 group-hover:opacity-100 group-hover:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                                </svg>
                            </button>
                        </div>
                        <p class="text-[8px] text-slate-400 font-medium truncate mt-0.5">
                            Motor: {{ $infoBD['motor'] }} &bull; {{ $infoBD['porcentaje_uso'] }}% usado
                        </p>
                    </div>
                </div>

                <div class="flex items-center space-x-1">
                    <!-- Botón Flecha para Colapsar / Expandir Barra Lateral Completa (Desktop) -->
                    <button @click="colapsado = !colapsado; setTimeout(() => centrarItemActivo(), 320)" 
                            :title="colapsado ? 'Presione la flecha para ver la barra lateral completa' : 'Presione la flecha para retraer la barra lateral'"
                            class="hidden lg:flex p-1.5 rounded-xl text-slate-300 hover:text-white bg-slate-800/90 hover:bg-indigo-600 transition items-center justify-center flex-shrink-0 shadow border border-slate-700/60 group">
                        <svg class="w-4 h-4 transform transition-transform duration-300 text-indigo-400 group-hover:text-white" 
                             :class="{ 'rotate-180': colapsado }" 
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
                        </svg>
                    </button>

                    <!-- Botón Cerrar en Móviles -->
                    <button @click="movilAbierto = false" 
                            class="lg:hidden p-1 text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg text-sm font-bold"
                            title="Cerrar Menú">
                        ✕
                    </button>
                </div>
            </div>

            <!-- Barra Visual del Espacio de Hosting y Espacio Libre Restante -->
            <div x-show="!colapsado || movilAbierto" class="mt-2 pt-1.5 border-t border-slate-800/60">
                <div class="flex items-center justify-between text-[9px] font-medium mb-0.5">
                    <span class="text-slate-400 flex items-center gap-1">
                        <svg class="w-2.5 h-2.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7zm0 5h16"></path>
                        </svg>
                        Espacio:
                    </span>
                    <span class="{{ $infoBD['porcentaje_uso'] > 85 ? 'text-rose-400 font-bold' : ($infoBD['porcentaje_uso'] > 60 ? 'text-amber-400 font-semibold' : 'text-emerald-400 font-semibold') }}">
                        {{ $infoBD['espacio_libre_mb'] }} MB libres
                    </span>
                </div>
                <div class="w-full bg-slate-800 rounded-full h-1 overflow-hidden">
                    <div class="h-1 rounded-full transition-all duration-500 {{ $infoBD['porcentaje_uso'] > 85 ? 'bg-rose-500' : ($infoBD['porcentaje_uso'] > 60 ? 'bg-amber-500' : 'bg-gradient-to-r from-emerald-500 to-indigo-500') }}"
                         style="width: {{ max(4, $infoBD['porcentaje_uso']) }}%"></div>
                </div>
            </div>

            <!-- Miniatura cuando el menú está colapsado en desktop -->
            <div x-show="colapsado && !movilAbierto" 
                 class="hidden lg:flex flex-col items-center justify-center mt-2 space-y-1.5 cursor-pointer" 
                 @click="colapsado = false"
                 title="Presione para ver la barra lateral completa (Base de Datos: {{ $infoBD['formateado'] }})">
                @if($empresaDatos?->logo_url)
                    <img src="{{ $empresaDatos->logo_url }}" alt="Logo" class="w-7 h-7 object-contain rounded-lg p-0.5 bg-white shadow">
                @else
                    <div class="p-1 bg-indigo-600 rounded-md text-white font-black text-[10px]">
                        ERP
                    </div>
                @endif
                <span class="px-1 py-0.5 rounded text-[7px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">
                    {{ $infoBD['formateado'] }}
                </span>
            </div>
        </div>

        <!-- Buscador de Carpetas / Módulos en Barra Lateral -->
        <div class="px-2 pt-2 pb-1 border-b border-slate-800/80" x-show="!colapsado || movilAbierto">
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none text-slate-500 text-xs">
                    🔍
                </span>
                <input type="text" 
                       x-ref="inputBusquedaCarpeta"
                       x-model="busquedaCarpeta" 
                       placeholder="Buscar carpetas..." 
                       class="w-full bg-slate-950/80 border border-slate-800 rounded-lg pl-6 pr-6 py-1 text-[11px] text-slate-200 placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                <button type="button" 
                        x-show="busquedaCarpeta.length > 0" 
                        @click="busquedaCarpeta = ''" 
                        class="absolute inset-y-0 right-0 pr-2 flex items-center text-slate-500 hover:text-white text-xs cursor-pointer">
                    ✕
                </button>
            </div>
        </div>

        <!-- Botón Lupa cuando está colapsado en desktop -->
        <div class="p-1 justify-center border-b border-slate-800/60 hidden lg:flex" x-show="colapsado && !movilAbierto">
            <button type="button" 
                    @click="colapsado = false; $nextTick(() => $refs.inputBusquedaCarpeta?.focus())" 
                    title="Buscar carpetas o módulos"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-400 hover:bg-slate-800 transition">
                🔍
            </button>
        </div>

        <!-- Lista de Navegación con Letras Más Pequeñas y Compactas (Módulos Autorizados arriba, centrado automático) -->
        <nav class="relative flex-1 overflow-y-auto p-2 space-y-0.5 scroll-smooth" x-ref="menuNav">
            <div class="text-[9px] font-bold text-slate-500 uppercase tracking-wider px-2.5 mb-1" x-show="!colapsado || movilAbierto">
                <span x-show="!busquedaCarpeta">Módulos Disponibles</span>
                <span x-show="busquedaCarpeta" class="text-indigo-400">Resultados de búsqueda:</span>
            </div>

            <!-- Módulos con Permiso Concedido (Prioridad Superior) -->
            @foreach($itemsAutorizados as $item)
                @php
                    $textoBusqueda = strtolower($item['titulo'] . ' ' . $item['subtexto'] . ' ' . $item['clave']);
                    $esActivo = ($moduloActivo === $item['clave']);
                @endphp
                <a href="{{ $item['ruta'] }}" 
                   @if($esActivo) x-ref="itemActivo" id="item-menu-activo" data-activo="true" @endif
                   @click="movilAbierto = false; scrollAlMedio($el)"
                   x-show="!busquedaCarpeta || '{{ $textoBusqueda }}'.includes(busquedaCarpeta.toLowerCase())"
                   :title="colapsado && !movilAbierto ? '{{ $item['titulo'] }}' : ''"
                   :class="{ 'justify-center !px-1.5': colapsado && !movilAbierto, 'space-x-2.5 px-2.5': !colapsado || movilAbierto }"
                   class="flex items-center py-2 rounded-lg text-[11px] font-medium transition group {{ $esActivo ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/20 ring-1 ring-white/20' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-sm flex-shrink-0">{{ $item['icono'] }}</span>
                    
                    <div class="overflow-hidden" x-show="!colapsado || movilAbierto">
                        <span class="block truncate leading-tight text-[11px] font-semibold">{{ $item['titulo'] }}</span>
                        <span class="text-[8px] text-slate-400 block truncate group-hover:text-slate-300 font-normal leading-none mt-0.5">
                            {{ $item['subtexto'] }}
                        </span>
                    </div>
                </a>
            @endforeach

            <!-- Módulos Restringidos o Sin Licencia (Al final de la lista) -->
            @if(count($itemsRestringidos) > 0)
                <div class="pt-3 pb-1 px-2.5" x-show="!busquedaCarpeta && (!colapsado || movilAbierto)">
                    <div class="border-t border-slate-800/80 mb-2"></div>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1">
                        <span>🔒</span>
                        <span>Restringidos / Sin Acceso</span>
                    </span>
                </div>
                <div class="my-1 border-t border-slate-800/80 lg:hidden" x-show="busquedaCarpeta || (colapsado && !movilAbierto)"></div>

                @foreach($itemsRestringidos as $item)
                    @php
                        $textoBusqueda = strtolower($item['titulo'] . ' ' . $item['subtexto'] . ' ' . $item['clave']);
                        $esActivo = ($moduloActivo === $item['clave']);
                    @endphp
                    @if(!$item['licencia_habilitada'])
                        <!-- Bloqueado por Licencia del Distribuidor -->
                        <div @if($esActivo) x-ref="itemActivo" id="item-menu-activo" data-activo="true" @endif
                             class="flex items-center py-2 rounded-lg text-[11px] text-slate-600 cursor-not-allowed opacity-50"
                             x-show="!busquedaCarpeta || '{{ $textoBusqueda }}'.includes(busquedaCarpeta.toLowerCase())"
                             :class="{ 'justify-center !px-1.5': colapsado && !movilAbierto, 'space-x-2.5 px-2.5': !colapsado || movilAbierto }"
                             title="Módulo no habilitado en su plan de licencia. Contacte a su distribuidor.">
                            <span class="text-sm flex-shrink-0 grayscale">{{ $item['icono'] }}</span>
                            <div class="overflow-hidden" x-show="!colapsado || movilAbierto">
                                <span class="block truncate leading-tight text-[11px] flex items-center space-x-1">
                                    <span>{{ $item['titulo'] }}</span>
                                    <span class="text-[8px] text-amber-500 font-bold">🔒</span>
                                </span>
                                <span class="text-[8px] text-amber-500/70 block truncate font-normal leading-none mt-0.5">Plan de Licencia</span>
                            </div>
                        </div>
                    @else
                        <!-- Ítem Bloqueado por Falta de Permiso -->
                        <div @if($esActivo) x-ref="itemActivo" id="item-menu-activo" data-activo="true" @endif
                             class="flex items-center py-2 rounded-lg text-[11px] text-slate-600 cursor-not-allowed opacity-50"
                             x-show="!busquedaCarpeta || '{{ $textoBusqueda }}'.includes(busquedaCarpeta.toLowerCase())"
                             :class="{ 'justify-center !px-1.5': colapsado && !movilAbierto, 'space-x-2.5 px-2.5': !colapsado || movilAbierto }"
                             title="Acceso restringido: requiere permiso de {{ $item['titulo'] }}">
                            <span class="text-sm flex-shrink-0 grayscale">{{ $item['icono'] }}</span>
                            <div class="overflow-hidden" x-show="!colapsado || movilAbierto">
                                <span class="block truncate leading-tight text-[11px] flex items-center space-x-1">
                                    <span>{{ $item['titulo'] }}</span>
                                    <span class="text-[8px] text-rose-500 font-bold">🔒</span>
                                </span>
                                <span class="text-[8px] text-slate-600 block truncate font-normal leading-none mt-0.5">Sin permiso</span>
                            </div>
                        </div>
                    @endif
                @endforeach
            @endif

            <!-- Separador visual -->
            <div class="my-1.5 border-t border-slate-800/80 mx-1"></div>

            <!-- Botón Global: ¿Qué significa cada término? -->
            <button type="button" 
                    @click="$dispatch('abrir-glosario', { modulo: '{{ $moduloActivo ?: 'todos' }}' }); movilAbierto = false"
                    x-show="!busquedaCarpeta || 'glosario terminos significado ayuda seniat bcv leyes conceptos'.includes(busquedaCarpeta.toLowerCase())"
                    :title="colapsado && !movilAbierto ? '¿Qué significa cada término?' : ''"
                    :class="{ 'justify-center !px-1.5': colapsado && !movilAbierto, 'space-x-2.5 px-2.5': !colapsado || movilAbierto }"
                    class="w-full flex items-center py-2 rounded-lg text-[11px] font-medium transition group bg-slate-900/60 hover:bg-slate-800 text-indigo-300 hover:text-white border border-indigo-500/20 hover:border-indigo-500/40 cursor-pointer">
                <span class="text-sm flex-shrink-0 group-hover:scale-110 transition-transform">🔍</span>
                
                <div class="overflow-hidden text-left" x-show="!colapsado || movilAbierto">
                    <span class="block truncate leading-tight text-[11px] font-semibold text-indigo-300 group-hover:text-white">Glosario de Términos</span>
                    <span class="text-[8px] text-slate-400 block truncate group-hover:text-slate-300 font-normal leading-none mt-0.5">
                        ¿Qué significa cada término?
                    </span>
                </div>
            </button>

            <!-- Botón de Modificación de Visualización y Apariencia -->
            <button type="button" 
                    @click="modalVisualizacion = true; movilAbierto = false"
                    x-show="!busquedaCarpeta || 'visualizacion modo oscuro claro tema letra tamano fuente apariencia accesibilidad pantalla'.includes(busquedaCarpeta.toLowerCase())"
                    :title="colapsado && !movilAbierto ? 'Modificar Visualización' : ''"
                    :class="{ 'justify-center !px-1.5': colapsado && !movilAbierto, 'space-x-2.5 px-2.5': !colapsado || movilAbierto }"
                    class="w-full flex items-center py-2 rounded-lg text-[11px] font-medium transition group bg-slate-900/60 hover:bg-slate-800 text-amber-300 hover:text-white border border-amber-500/20 hover:border-amber-500/40 cursor-pointer">
                <span class="text-sm flex-shrink-0 group-hover:scale-110 transition-transform">🎨</span>
                
                <div class="overflow-hidden text-left" x-show="!colapsado || movilAbierto">
                    <span class="block truncate leading-tight text-[11px] font-semibold text-amber-300 group-hover:text-amber-200">Visualización</span>
                    <span class="text-[8px] text-slate-400 block truncate group-hover:text-slate-300 font-normal leading-none mt-0.5">
                        Modo, Letra, Ergonomía
                    </span>
                </div>
            </button>
        </nav>

        <!-- Pie de Usuario Autenticado con Letras Compactas -->
        <div class="p-2.5 border-t border-slate-800 bg-slate-950/70">
            <div class="flex items-center justify-between" :class="{ 'justify-center flex-col space-y-2': colapsado && !movilAbierto }">
                <div class="flex items-center space-x-2 overflow-hidden flex-1 mr-1" x-show="!colapsado || movilAbierto">
                    <div class="w-6 h-6 rounded-full bg-gradient-to-tr from-indigo-600 to-emerald-500 flex items-center justify-center text-white font-bold text-[10px] flex-shrink-0">
                        {{ substr($usuario->nombre ?? 'U', 0, 1) }}
                    </div>
                    <div class="overflow-hidden flex-1 min-w-0">
                        <strong class="block text-[11px] text-white truncate leading-tight">{{ $usuario->nombre ?? 'Usuario' }}</strong>
                        <span class="text-[8.5px] text-emerald-400 block font-mono truncate uppercase leading-none mt-0.5">
                            {{ $usuario->roles->first()?->nombre ?? 'Rol' }}
                        </span>
                    </div>
                </div>

                <div x-show="colapsado && !movilAbierto" class="hidden lg:flex w-6 h-6 rounded-full bg-gradient-to-tr from-indigo-600 to-emerald-500 items-center justify-center text-white font-bold text-[10px]" title="{{ $usuario->nombre ?? 'Usuario' }} ({{ $usuario->roles->first()?->nombre ?? 'Rol' }})">
                    {{ substr($usuario->nombre ?? 'U', 0, 1) }}
                </div>

                <div class="flex items-center space-x-1">
                    <!-- Acceso directo rápido a Visualización -->
                    <button type="button" 
                            @click="modalVisualizacion = true"
                            title="Modificar Visualización (Tema, Tamaño de Letra)" 
                            class="p-1.5 text-slate-400 hover:text-amber-300 hover:bg-slate-800 rounded-lg transition flex-shrink-0 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </button>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" 
                                title="Cerrar Sesión" 
                                class="p-1.5 text-slate-400 hover:text-rose-400 hover:bg-slate-800 rounded-lg transition flex-shrink-0 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <!-- Acceso exclusivo para Super Administrador si está logueado -->
        @if($usuario && $usuario->esSuperAdmin())
            <div class="px-2.5 py-1.5 bg-red-950/40 border-t border-red-500/30">
                <a href="{{ route('admin.super_root') }}" 
                   class="flex items-center justify-between text-[10px] text-red-300 hover:text-white transition font-bold">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span>
                        Consola Maestra
                    </span>
                    <span class="bg-red-500/20 px-1 py-0.5 rounded text-[8px] font-mono border border-red-500/40">Usuario0</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Modal para Ajuste Manual de Almacenamiento -->
    <div x-show="modalAlmacenamiento" 
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4"
         @keydown.escape.window="modalAlmacenamiento = false">
        <div class="bg-slate-900 border border-slate-700/80 rounded-2xl max-w-md w-full p-6 shadow-2xl relative text-left"
             @click.away="modalAlmacenamiento = false">
            
            <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-500/10 border border-indigo-500/30 flex items-center justify-center text-indigo-400 text-lg">
                        💾
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-white">Espacio de Almacenamiento</h3>
                        <p class="text-xs text-slate-400">Ingreso manual de la cuota de hosting</p>
                    </div>
                </div>
                <button @click="modalAlmacenamiento = false" class="text-slate-400 hover:text-white text-lg font-bold p-1">
                    ✕
                </button>
            </div>

            <form action="{{ route('admin.ajustar_almacenamiento') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">
                        Capacidad Total Asignada (en Megabytes - MB):
                    </label>
                    <div class="relative">
                        <input type="number" 
                               name="cuota_mb" 
                               x-model="cuotaMb"
                               min="10" 
                               max="1048576" 
                               step="1" 
                               required
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white font-mono focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <span class="absolute right-3.5 top-2.5 text-xs text-slate-400 font-bold">MB</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1.5">
                        Ocupación actual de la base de datos: <strong class="text-emerald-400 font-mono">{{ $infoBD['formateado'] }}</strong>.
                    </p>
                </div>

                <!-- Botones de selección rápida -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-400 mb-1.5">Valores de referencia rápida:</label>
                    <div class="grid grid-cols-4 gap-1.5 text-xs">
                        <button type="button" @click="cuotaMb = 500" class="py-1 px-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 font-mono text-[11px] text-center transition">
                            500 MB
                        </button>
                        <button type="button" @click="cuotaMb = 1024" class="py-1 px-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-indigo-300 border border-indigo-500/30 font-mono text-[11px] text-center transition">
                            1 GB (1024)
                        </button>
                        <button type="button" @click="cuotaMb = 2048" class="py-1 px-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 font-mono text-[11px] text-center transition">
                            2 GB (2048)
                        </button>
                        <button type="button" @click="cuotaMb = 5120" class="py-1 px-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 font-mono text-[11px] text-center transition">
                            5 GB (5120)
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-800">
                    <button type="button" 
                            @click="modalAlmacenamiento = false" 
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white hover:bg-slate-800 transition">
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-500 text-white shadow-lg shadow-indigo-600/30 transition flex items-center space-x-1.5">
                        <span>Guardar Cuota Manual</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para Modificar Visualización y Ergonomía del Sistema -->
    <div x-show="modalVisualizacion" 
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4 overflow-y-auto"
         @keydown.escape.window="modalVisualizacion = false">
        
        <div class="bg-slate-900 border border-slate-700/80 rounded-2xl max-w-lg w-full p-6 shadow-2xl relative text-left my-8"
             @click.away="modalVisualizacion = false">
            
            <!-- Cabecera del Modal -->
            <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/30 flex items-center justify-center text-amber-400 text-xl shadow-inner">
                        🎨
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span>Modificar Visualización</span>
                            <span class="text-[10px] bg-amber-500/20 text-amber-300 font-mono px-2 py-0.5 rounded-full border border-amber-500/30">
                                Personalización
                            </span>
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Ajuste el tema visual, tamaño de letra y ergonomía para su comodidad
                        </p>
                    </div>
                </div>
                <button type="button" @click="modalVisualizacion = false" class="text-slate-400 hover:text-white text-lg font-bold p-1.5 rounded-lg hover:bg-slate-800 transition cursor-pointer">
                    ✕
                </button>
            </div>

            <!-- Contenido del Modal -->
            <div class="mt-5 space-y-6 max-h-[70vh] overflow-y-auto pr-1">
                
                <!-- 1. TEMA DE PANTALLA (Modo Oscuro, Modo Claro, Sistema) -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-bold text-slate-200 uppercase tracking-wider flex items-center gap-1.5">
                            <span>🌓 Modo de Pantalla (Tema)</span>
                        </label>
                        <span class="text-[11px] text-slate-400 font-mono" x-text="temaActual === 'dark' ? 'Oscuro' : (temaActual === 'light' ? 'Claro' : 'Automático (Sistema)')"></span>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <!-- Modo Oscuro -->
                        <button type="button" 
                                @click="cambiarTema('dark')"
                                :class="temaActual === 'dark' ? 'border-indigo-500 bg-indigo-950/40 text-white ring-2 ring-indigo-500/50' : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:text-slate-200 hover:border-slate-700'"
                                class="p-3 rounded-xl border flex flex-col items-center justify-center text-center transition cursor-pointer group">
                            <span class="text-2xl mb-1 group-hover:scale-110 transition-transform">🌙</span>
                            <span class="text-xs font-bold">Oscuro</span>
                            <span class="text-[9px] text-slate-400 mt-0.5">Reduce fatiga</span>
                        </button>

                        <!-- Modo Claro -->
                        <button type="button" 
                                @click="cambiarTema('light')"
                                :class="temaActual === 'light' ? 'border-amber-500 bg-amber-950/30 text-white ring-2 ring-amber-500/50' : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:text-slate-200 hover:border-slate-700'"
                                class="p-3 rounded-xl border flex flex-col items-center justify-center text-center transition cursor-pointer group">
                            <span class="text-2xl mb-1 group-hover:scale-110 transition-transform">☀️</span>
                            <span class="text-xs font-bold">Claro</span>
                            <span class="text-[9px] text-slate-400 mt-0.5">Alta luminosidad</span>
                        </button>

                        <!-- Modo Sistema -->
                        <button type="button" 
                                @click="cambiarTema('sistema')"
                                :class="temaActual === 'sistema' ? 'border-emerald-500 bg-emerald-950/30 text-white ring-2 ring-emerald-500/50' : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:text-slate-200 hover:border-slate-700'"
                                class="p-3 rounded-xl border flex flex-col items-center justify-center text-center transition cursor-pointer group">
                            <span class="text-2xl mb-1 group-hover:scale-110 transition-transform">💻</span>
                            <span class="text-xs font-bold">Sistema</span>
                            <span class="text-[9px] text-slate-400 mt-0.5">Según su equipo</span>
                        </button>
                    </div>
                </div>

                <!-- 2. TAMAÑO DE LETRA (Escala Tipográfica) -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-bold text-slate-200 uppercase tracking-wider flex items-center gap-1.5">
                            <span>🔍 Tamaño de Letra (Escala de Interfaz)</span>
                        </label>
                        <span class="text-[11px] text-indigo-400 font-mono font-bold" 
                              x-text="tamanoActual === 'sm' ? 'Pequeña (90%)' : (tamanoActual === 'md' ? 'Estándar (100%)' : (tamanoActual === 'lg' ? 'Grande (115%)' : 'Extra Grande (130%)'))"></span>
                    </div>

                    <div class="grid grid-cols-4 gap-2">
                        <!-- Pequeña -->
                        <button type="button" 
                                @click="cambiarTamano('sm')"
                                :class="tamanoActual === 'sm' ? 'border-indigo-500 bg-indigo-950/40 text-white ring-2 ring-indigo-500/50 font-bold' : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:text-slate-200 hover:border-slate-700'"
                                class="py-2.5 px-2 rounded-xl border flex flex-col items-center justify-center text-center transition cursor-pointer">
                            <span class="text-xs font-mono font-semibold">90%</span>
                            <span class="text-[10px] mt-0.5">Pequeña</span>
                        </button>

                        <!-- Estándar -->
                        <button type="button" 
                                @click="cambiarTamano('md')"
                                :class="tamanoActual === 'md' ? 'border-indigo-500 bg-indigo-950/40 text-white ring-2 ring-indigo-500/50 font-bold' : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:text-slate-200 hover:border-slate-700'"
                                class="py-2.5 px-2 rounded-xl border flex flex-col items-center justify-center text-center transition cursor-pointer">
                            <span class="text-sm font-mono font-semibold">100%</span>
                            <span class="text-[10px] mt-0.5">Estándar</span>
                        </button>

                        <!-- Grande -->
                        <button type="button" 
                                @click="cambiarTamano('lg')"
                                :class="tamanoActual === 'lg' ? 'border-indigo-500 bg-indigo-950/40 text-white ring-2 ring-indigo-500/50 font-bold' : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:text-slate-200 hover:border-slate-700'"
                                class="py-2.5 px-2 rounded-xl border flex flex-col items-center justify-center text-center transition cursor-pointer">
                            <span class="text-base font-mono font-bold">115%</span>
                            <span class="text-[10px] mt-0.5">Grande</span>
                        </button>

                        <!-- Extra Grande -->
                        <button type="button" 
                                @click="cambiarTamano('xl')"
                                :class="tamanoActual === 'xl' ? 'border-indigo-500 bg-indigo-950/40 text-white ring-2 ring-indigo-500/50 font-bold' : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:text-slate-200 hover:border-slate-700'"
                                class="py-2.5 px-2 rounded-xl border flex flex-col items-center justify-center text-center transition cursor-pointer">
                            <span class="text-lg font-mono font-extrabold">130%</span>
                            <span class="text-[10px] mt-0.5">Extra</span>
                        </button>
                    </div>

                    <!-- Cuadro de Vista Previa de Texto -->
                    <div class="mt-2.5 p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                        <div class="text-[10px] uppercase font-bold text-slate-500 tracking-wider mb-1">Vista Previa de Lectura:</div>
                        <div class="text-xs text-slate-300 leading-relaxed">
                            <span class="font-bold text-white">Factura #00452</span> &bull; 
                            Cliente: <span class="text-indigo-300 font-semibold">Distribuidora Central</span> &bull; 
                            Total: <span class="text-emerald-400 font-mono font-bold">$125.50</span> (Bs. 7,906.50)
                        </div>
                    </div>
                </div>

                <!-- 3. OPCIONES ERGONÓMICAS ADICIONALES -->
                <div class="space-y-3 pt-2 border-t border-slate-800">
                    <label class="text-xs font-bold text-slate-200 uppercase tracking-wider block">
                        ⚙️ Opciones Ergonómicas y Rendimiento
                    </label>

                    <!-- Alto Contraste -->
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/40 border border-slate-800">
                        <div>
                            <div class="text-xs font-bold text-white flex items-center gap-1.5">
                                <span>Contraste Visual</span>
                                <span x-show="contrasteActual === 'alto'" class="text-[9px] bg-amber-500/20 text-amber-300 px-1.5 py-0.5 rounded font-mono">Alto Contraste</span>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-0.5">Bordes más marcados para pantallas con reflejos o poca luz</p>
                        </div>
                        <div class="flex items-center space-x-1">
                            <button type="button" 
                                    @click="cambiarContraste('normal')"
                                    :class="contrasteActual === 'normal' ? 'bg-indigo-600 text-white font-bold' : 'bg-slate-800 text-slate-400 hover:text-white'"
                                    class="px-2.5 py-1 text-xs rounded-lg transition cursor-pointer">
                                Normal
                            </button>
                            <button type="button" 
                                    @click="cambiarContraste('alto')"
                                    :class="contrasteActual === 'alto' ? 'bg-amber-600 text-white font-bold' : 'bg-slate-800 text-slate-400 hover:text-white'"
                                    class="px-2.5 py-1 text-xs rounded-lg transition cursor-pointer">
                                Alto
                            </button>
                        </div>
                    </div>

                    <!-- Densidad de Tablas y Listas -->
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/40 border border-slate-800">
                        <div>
                            <div class="text-xs font-bold text-white flex items-center gap-1.5">
                                <span>Densidad de Tablas</span>
                                <span x-show="densidadActual === 'compacta'" class="text-[9px] bg-indigo-500/20 text-indigo-300 px-1.5 py-0.5 rounded font-mono">Compacta</span>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-0.5">Espaciado reducido para visualizar más datos sin hacer tanto scroll</p>
                        </div>
                        <div class="flex items-center space-x-1">
                            <button type="button" 
                                    @click="cambiarDensidad('normal')"
                                    :class="densidadActual === 'normal' ? 'bg-indigo-600 text-white font-bold' : 'bg-slate-800 text-slate-400 hover:text-white'"
                                    class="px-2.5 py-1 text-xs rounded-lg transition cursor-pointer">
                                Normal
                            </button>
                            <button type="button" 
                                    @click="cambiarDensidad('compacta')"
                                    :class="densidadActual === 'compacta' ? 'bg-indigo-600 text-white font-bold' : 'bg-slate-800 text-slate-400 hover:text-white'"
                                    class="px-2.5 py-1 text-xs rounded-lg transition cursor-pointer">
                                Compacta
                            </button>
                        </div>
                    </div>

                    <!-- Animaciones de Interfaz -->
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/40 border border-slate-800">
                        <div>
                            <div class="text-xs font-bold text-white flex items-center gap-1.5">
                                <span>Animaciones de Interfaz</span>
                                <span x-show="animacionesActual === 'reducidas'" class="text-[9px] bg-slate-600 text-slate-200 px-1.5 py-0.5 rounded font-mono">Rápido</span>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-0.5">Respuesta instantánea sin transiciones para terminales de venta o equipos rápidos</p>
                        </div>
                        <div class="flex items-center space-x-1">
                            <button type="button" 
                                    @click="cambiarAnimaciones('activas')"
                                    :class="animacionesActual === 'activas' ? 'bg-indigo-600 text-white font-bold' : 'bg-slate-800 text-slate-400 hover:text-white'"
                                    class="px-2.5 py-1 text-xs rounded-lg transition cursor-pointer">
                                Fluidas
                            </button>
                            <button type="button" 
                                    @click="cambiarAnimaciones('reducidas')"
                                    :class="animacionesActual === 'reducidas' ? 'bg-indigo-600 text-white font-bold' : 'bg-slate-800 text-slate-400 hover:text-white'"
                                    class="px-2.5 py-1 text-xs rounded-lg transition cursor-pointer">
                                Rápidas
                            </button>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Pie del Modal -->
            <div class="flex items-center justify-between pt-4 mt-5 border-t border-slate-800">
                <button type="button" 
                        @click="restablecerPorDefecto()" 
                        class="text-[11px] text-slate-400 hover:text-amber-400 flex items-center space-x-1 transition cursor-pointer underline">
                    <span>↺ Restablecer a valores por defecto</span>
                </button>

                <button type="button" 
                        @click="modalVisualizacion = false" 
                        class="px-5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-500 text-white shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    Listo
                </button>
            </div>
        </div>
    </div>
</aside>
