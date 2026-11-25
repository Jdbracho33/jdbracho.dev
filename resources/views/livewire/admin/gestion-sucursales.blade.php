<div class="h-screen flex bg-slate-950 font-sans text-slate-100 overflow-hidden"
     x-data="{
        notificacion: null,
        tipoNotificacion: 'info',
        mostrarAlerta(mensaje, tipo = 'info') {
            this.notificacion = mensaje;
            this.tipoNotificacion = tipo;
            setTimeout(() => { this.notificacion = null }, 3500);
        }
     }"
     @alerta.window="mostrarAlerta($event.detail.mensaje, $event.detail.tipo)">

    <!-- Notificación Toast Flotante -->
    <div x-show="notificacion" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 transform translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed top-5 right-5 z-50 max-w-md px-5 py-3 rounded-xl shadow-2xl text-white font-medium flex items-center space-x-3 border"
         :class="{
            'bg-emerald-600 border-emerald-500': tipoNotificacion === 'success',
            'bg-rose-600 border-rose-500': tipoNotificacion === 'error',
            'bg-amber-500 border-amber-400': tipoNotificacion === 'warning',
            'bg-blue-600 border-blue-500': tipoNotificacion === 'info'
         }"
         style="display: none;">
        <span class="text-lg">⚡</span>
        <span x-text="notificacion"></span>
    </div>

    <!-- Barra Lateral de Navegación ERP -->
    <x-barra-lateral moduloActivo="sucursales" />

    <!-- Área Principal de Trabajo -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <!-- Encabezado de la Vista -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-indigo-500/20 border border-indigo-500/40 flex items-center justify-center text-xl text-indigo-400 shadow-inner">
                    🏢
                </div>
                <div>
                    <h1 class="text-lg font-black text-white flex items-center space-x-2">
                        <span>Manejo de Sucursales & Tiendas</span>
                        <span class="text-xs bg-indigo-500/20 text-indigo-400 px-2 py-0.5 rounded-full border border-indigo-500/30 font-bold uppercase tracking-wider">
                            Multisucursal
                        </span>
                    </h1>
                    <p class="text-xs text-slate-400">
                        Administración de sedes comerciales, depósitos y selección de la sucursal activa de atención
                    </p>
                </div>
            </div>

            <div class="flex items-center space-x-3">
                <button type="button" 
                        wire:click="abrirModalCrear"
                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-emerald-600/30 transition flex items-center space-x-2 cursor-pointer">
                    <span>➕</span>
                    <span>Nueva Sucursal</span>
                </button>

                <a href="{{ route('pos') }}" 
                   class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-indigo-600/30 transition flex items-center space-x-2 cursor-pointer">
                    <span>🛒</span>
                    <span>Ir al POS</span>
                </a>

                <a href="{{ route('admin.inventario') }}" 
                   class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl text-xs font-semibold border border-slate-700 transition flex items-center space-x-1.5 cursor-pointer">
                    <span>📦</span>
                    <span>Kárdex Inventario</span>
                </a>
            </div>
        </header>

        <!-- Mensajes Flash y Alertas -->
        @if ($mensajeExito)
            <div class="bg-emerald-600 text-white px-6 py-2.5 text-xs font-bold flex items-center justify-between shadow-lg">
                <div class="flex items-center space-x-2">
                    <span>✓</span>
                    <span>{{ $mensajeExito }}</span>
                </div>
                <button type="button" wire:click="$set('mensajeExito', null)" class="text-white hover:text-slate-200 text-base">&times;</button>
            </div>
        @endif

        @if ($mensajeError)
            <div class="bg-rose-600 text-white px-6 py-2.5 text-xs font-bold flex items-center justify-between shadow-lg">
                <div class="flex items-center space-x-2">
                    <span>⚠️</span>
                    <span>{{ $mensajeError }}</span>
                </div>
                <button type="button" wire:click="$set('mensajeError', null)" class="text-white hover:text-slate-200 text-base">&times;</button>
            </div>
        @endif

        <!-- Contenedor con Scroll -->
        <div class="flex-1 overflow-y-auto p-6 space-y-6">

            <!-- KPIs Globales -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                
                <!-- KPI 1: Sucursal del Usuario -->
                <div class="bg-gradient-to-br from-indigo-950/60 to-slate-900 border border-indigo-500/30 rounded-2xl p-4 shadow-lg flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-indigo-400 uppercase tracking-wider block">Mi Sucursal Activa</span>
                        <h3 class="text-base font-extrabold text-white mt-1 truncate max-w-[200px]" title="{{ $sucursalActual?->nombre }}">
                            {{ $sucursalActual?->nombre ?? 'Principal' }}
                        </h3>
                        <p class="text-[11px] text-slate-400 font-mono mt-0.5">
                            Cód: {{ $sucursalActual?->codigo ?? 'SUC-001' }}
                        </p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-indigo-500/20 border border-indigo-500/40 flex items-center justify-center text-xl text-indigo-300">
                        📍
                    </div>
                </div>

                <!-- KPI 2: Total Sucursales -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-lg flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Total de Sucursales</span>
                        <h3 class="text-2xl font-black text-white mt-1">{{ $totalSucursales }}</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Registradas en el ERP</p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-xl text-blue-400">
                        🏢
                    </div>
                </div>

                <!-- KPI 3: Sucursales Activas -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-lg flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-emerald-400 uppercase tracking-wider block">Sucursales Activas</span>
                        <h3 class="text-2xl font-black text-emerald-400 mt-1">{{ $totalActivas }}</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Disponibles para venta</p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-xl text-emerald-400">
                        ✓
                    </div>
                </div>

                <!-- KPI 4: Total Cajas Vinculadas -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-lg flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-amber-400 uppercase tracking-wider block">Cajas / Puntos de Cobro</span>
                        <h3 class="text-2xl font-black text-amber-400 mt-1">{{ $totalCajas }}</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Terminales físicas POS</p>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-amber-500/10 border border-amber-500/30 flex items-center justify-center text-xl text-amber-400">
                        🖥️
                    </div>
                </div>
            </div>

            <!-- ========================================================================================= -->
            <!-- PRIMERA OPCIÓN DESTACADA: SUCURSAL DONDE ESTÁ SELECCIONADO EL USUARIO (HERO BANNER)       -->
            <!-- ========================================================================================= -->
            @if ($sucursalActual)
                <div class="relative overflow-hidden bg-gradient-to-r from-slate-900 via-indigo-950/40 to-slate-900 border-2 border-indigo-500/60 rounded-3xl p-5 sm:p-6 shadow-2xl">
                    <div class="absolute -right-10 -bottom-10 w-44 h-44 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative z-10">
                        <div class="flex items-start space-x-4">
                            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-indigo-600 to-emerald-500 flex items-center justify-center text-2xl text-white shadow-lg shadow-indigo-500/30 shrink-0">
                                📍
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                    <span class="bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 text-[11px] font-black uppercase px-2.5 py-0.5 rounded-full tracking-wider animate-pulse flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                        Opción 1: Tu Sucursal Actual Seleccionada
                                    </span>

                                    @if ($sucursalActual->es_principal)
                                        <span class="bg-amber-500/20 text-amber-300 border border-amber-500/40 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full">
                                            ⭐ Tienda Principal
                                        </span>
                                    @endif

                                    <span class="bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full">
                                        Cód: {{ $sucursalActual->codigo }}
                                    </span>
                                </div>

                                <h2 class="text-xl sm:text-2xl font-black text-white flex items-center gap-2">
                                    {{ $sucursalActual->nombre }}
                                </h2>

                                <p class="text-xs text-slate-300 mt-1 max-w-2xl flex items-center gap-1.5 flex-wrap">
                                    <span>📍 {{ $sucursalActual->direccion_formateada }}</span>
                                    @if ($sucursalActual->telefono)
                                        <span class="text-slate-500">•</span>
                                        <span>📞 {{ $sucursalActual->telefono }}</span>
                                    @endif
                                </p>

                                <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-slate-400">
                                    <div class="bg-slate-950/70 border border-slate-800 px-3 py-1.5 rounded-xl flex items-center gap-2">
                                        <span class="text-indigo-400 font-bold">📦 SKUs con Stock:</span>
                                        <span class="text-white font-mono font-bold">{{ $sucursalActual->existencias_count ?? 0 }}</span>
                                    </div>

                                    <div class="bg-slate-950/70 border border-slate-800 px-3 py-1.5 rounded-xl flex items-center gap-2">
                                        <span class="text-amber-400 font-bold">🖥️ Cajas POS:</span>
                                        <span class="text-white font-mono font-bold">{{ $sucursalActual->cajas_count ?? 0 }}</span>
                                    </div>

                                    <div class="bg-slate-950/70 border border-slate-800 px-3 py-1.5 rounded-xl flex items-center gap-2">
                                        <span class="text-cyan-400 font-bold">👥 Personal Asignado:</span>
                                        <span class="text-white font-mono font-bold">{{ $sucursalActual->usuarios_count ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Acciones sobre la Sucursal Actual -->
                        <div class="flex flex-wrap lg:flex-col items-stretch sm:items-end gap-2 shrink-0">
                            <span class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 rounded-xl text-xs font-bold">
                                <span>✓</span>
                                <span>Sucursal Activa para Ventas y POS</span>
                            </span>

                            <div class="flex items-center gap-2">
                                <button type="button" 
                                        wire:click="verDetalleSucursal({{ $sucursalActual->id }})"
                                        class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl text-xs font-semibold border border-slate-700 transition flex items-center gap-1.5 cursor-pointer">
                                    <span>🔍</span>
                                    <span>Ver Ficha Técnica</span>
                                </button>

                                <button type="button" 
                                        wire:click="abrirModalEditar({{ $sucursalActual->id }})"
                                        class="px-3 py-2 bg-indigo-600/80 hover:bg-indigo-600 text-white rounded-xl text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer">
                                    <span>✏️</span>
                                    <span>Editar</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Barra de Búsqueda y Filtros de Sucursales -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-lg">
                <div class="w-full sm:w-96 relative">
                    <input type="text" 
                           wire:model.live.debounce.300ms="busqueda"
                           placeholder="Buscar por código, nombre, ciudad, teléfono..." 
                           class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition pl-10" />
                    <span class="absolute left-3.5 top-3 text-slate-500 text-xs">🔍</span>
                    @if ($busqueda)
                        <button type="button" wire:click="$set('busqueda', '')" class="absolute right-3 top-2.5 text-slate-400 hover:text-white text-xs">
                            &times;
                        </button>
                    @endif
                </div>

                <div class="text-xs text-slate-400 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>Mostrando sucursales ordenadas por <strong>tu sucursal seleccionada en primer lugar</strong></span>
                </div>
            </div>

            <!-- Listado en Cuadrícula de Sucursales -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                @forelse ($sucursales as $sucursal)
                    @php
                        $esMiSucursal = ($sucursal->id === $sucursalUsuarioId);
                    @endphp

                    <div class="relative rounded-2xl p-5 transition duration-200 flex flex-col justify-between shadow-xl {{ $esMiSucursal ? 'bg-gradient-to-b from-slate-900 to-indigo-950/40 border-2 border-emerald-500 shadow-emerald-950/30' : 'bg-slate-900 border border-slate-800 hover:border-slate-700' }}">

                        <!-- Badge Superior de Orden y Estado -->
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($esMiSucursal)
                                    <span class="bg-emerald-500 text-slate-950 text-[10px] font-black uppercase px-2 py-0.5 rounded-md flex items-center gap-1 shadow">
                                        <span>📍</span>
                                        <span>Opción 1: Tu Sucursal</span>
                                    </span>
                                @endif

                                @if ($sucursal->es_principal)
                                    <span class="bg-amber-500/20 text-amber-300 border border-amber-500/30 text-[10px] font-bold uppercase px-2 py-0.5 rounded-md">
                                        Principal
                                    </span>
                                @endif

                                <span class="bg-slate-800 text-slate-300 border border-slate-700 text-[10px] font-mono font-bold px-2 py-0.5 rounded-md">
                                    {{ $sucursal->codigo }}
                                </span>
                            </div>

                            <!-- Estado Activo / Inactivo -->
                            <div>
                                @if ($sucursal->activo)
                                    <span class="bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                        Activa
                                    </span>
                                @else
                                    <span class="bg-rose-500/10 text-rose-400 border border-rose-500/30 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                                        Inactiva
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Información Principal de la Sucursal -->
                        <div class="space-y-2 mb-4">
                            <h3 class="text-base font-extrabold text-white flex items-center justify-between">
                                <span class="truncate">{{ $sucursal->nombre }}</span>
                                @if ($esMiSucursal)
                                    <span class="text-emerald-400 text-sm" title="Sucursal Activa">⭐</span>
                                @endif
                            </h3>

                            <p class="text-xs text-slate-400 flex items-start gap-1.5 min-h-[32px]">
                                <span class="text-slate-500 mt-0.5">📍</span>
                                <span class="line-clamp-2">{{ $sucursal->direccion_formateada }}</span>
                            </p>

                            @if ($sucursal->telefono)
                                <p class="text-xs text-slate-400 flex items-center gap-1.5">
                                    <span class="text-slate-500">📞</span>
                                    <span>{{ $sucursal->telefono }}</span>
                                </p>
                            @endif

                            @if ($sucursal->ciudad)
                                <p class="text-xs text-slate-400 flex items-center gap-1.5">
                                    <span class="text-slate-500">🏙️</span>
                                    <span>Ciudad: <strong class="text-slate-300">{{ $sucursal->ciudad }}</strong></span>
                                </p>
                            @endif
                        </div>

                        <!-- Métricas de Existencia y Terminales -->
                        <div class="grid grid-cols-3 gap-2 bg-slate-950/60 border border-slate-800/80 rounded-xl p-2.5 mb-4 text-center">
                            <div>
                                <span class="text-[10px] text-slate-500 uppercase font-bold block">SKUs</span>
                                <span class="text-xs font-mono font-black text-indigo-400">{{ $sucursal->existencias_count ?? 0 }}</span>
                            </div>
                            <div class="border-x border-slate-800">
                                <span class="text-[10px] text-slate-500 uppercase font-bold block">Cajas</span>
                                <span class="text-xs font-mono font-black text-amber-400">{{ $sucursal->cajas_count ?? 0 }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-500 uppercase font-bold block">Usuarios</span>
                                <span class="text-xs font-mono font-black text-cyan-400">{{ $sucursal->usuarios_count ?? 0 }}</span>
                            </div>
                        </div>

                        <!-- Botones de Acción y Selección -->
                        <div class="space-y-2 pt-2 border-t border-slate-800/80">
                            
                            <!-- Botón de Selección como Sucursal Activa -->
                            @if ($esMiSucursal)
                                <div class="w-full py-2 bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 rounded-xl text-xs font-extrabold text-center flex items-center justify-center gap-1.5">
                                    <span>✓</span>
                                    <span>Tu Sucursal Seleccionada</span>
                                </div>
                            @else
                                <button type="button" 
                                        wire:click="seleccionarComoMiSucursal({{ $sucursal->id }})"
                                        class="w-full py-2 bg-indigo-600/90 hover:bg-indigo-600 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-600/20 transition flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span>📍</span>
                                    <span>Seleccionar como Mi Sucursal</span>
                                </button>
                            @endif

                            <div class="flex items-center gap-2">
                                <button type="button" 
                                        wire:click="verDetalleSucursal({{ $sucursal->id }})"
                                        class="flex-1 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl text-xs font-semibold border border-slate-700 transition flex items-center justify-center gap-1 cursor-pointer">
                                    <span>🔍 Detalle</span>
                                </button>

                                <button type="button" 
                                        wire:click="abrirModalEditar({{ $sucursal->id }})"
                                        class="flex-1 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl text-xs font-semibold border border-slate-700 transition flex items-center justify-center gap-1 cursor-pointer">
                                    <span>✏️ Editar</span>
                                </button>

                                <button type="button" 
                                        wire:click="alternarEstado({{ $sucursal->id }})"
                                        class="px-2.5 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $sucursal->activo ? 'border-rose-500/30 text-rose-400 hover:bg-rose-500/20' : 'border-emerald-500/30 text-emerald-400 hover:bg-emerald-500/20' }}"
                                        title="{{ $sucursal->activo ? 'Desactivar sucursal' : 'Activar sucursal' }}">
                                    {{ $sucursal->activo ? '⏸️' : '▶️' }}
                                </button>
                            </div>
                        </div>

                    </div>
                @empty
                    <div class="col-span-full bg-slate-900 border border-slate-800 rounded-2xl p-8 text-center">
                        <div class="text-3xl mb-2">🏢</div>
                        <h4 class="text-sm font-bold text-white">No se encontraron sucursales</h4>
                        <p class="text-xs text-slate-400 mt-1">Intenta con otro término de búsqueda o crea una nueva sucursal.</p>
                        <button type="button" 
                                wire:click="abrirModalCrear"
                                class="mt-4 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold transition inline-flex items-center gap-2">
                            <span>➕</span>
                            <span>Crear Primera Sucursal</span>
                        </button>
                    </div>
                @endforelse
            </div>

            <!-- Paginación -->
            <div class="pt-2">
                {{ $sucursales->links() }}
            </div>

        </div>

    </div>

    <!-- ========================================================================================= -->
    <!-- MODAL DE CREACIÓN / EDICIÓN DE SUCURSAL                                                  -->
    <!-- ========================================================================================= -->
    @if ($mostrarModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm animate-fadeIn">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-xl overflow-hidden shadow-2xl animate-scaleUp">
                
                <!-- Encabezado del Modal -->
                <div class="px-6 py-4 bg-slate-950/80 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-2.5">
                        <span class="text-xl">{{ $sucursalIdEdicion ? '✏️' : '➕' }}</span>
                        <div>
                            <h3 class="text-base font-extrabold text-white">
                                {{ $sucursalIdEdicion ? 'Editar Sucursal / Tienda' : 'Crear Nueva Sucursal o Tienda' }}
                            </h3>
                            <p class="text-[11px] text-slate-400">
                                Ingrese los datos de identificación, contacto y estado de la sede
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModal" class="text-slate-400 hover:text-white text-lg">&times;</button>
                </div>

                <!-- Formulario -->
                <form wire:submit="guardarSucursal" class="p-6 space-y-4">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        
                        <!-- Código -->
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">Código de Sucursal *</label>
                            <input type="text" 
                                   wire:model="codigo" 
                                   placeholder="Ej: SUC-001"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white uppercase font-mono focus:border-indigo-500 focus:outline-none" />
                            @error('codigo') <span class="text-rose-400 text-[10px] mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Nombre -->
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">Nombre Comercial de la Sede *</label>
                            <input type="text" 
                                   wire:model="nombre" 
                                   placeholder="Ej: Tienda Sambil Valencia"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:border-indigo-500 focus:outline-none" />
                            @error('nombre') <span class="text-rose-400 text-[10px] mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Ciudad -->
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">Ciudad</label>
                            <input type="text" 
                                   wire:model="ciudad" 
                                   placeholder="Ej: Valencia, Caracas, Barquisimeto..."
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:border-indigo-500 focus:outline-none" />
                            @error('ciudad') <span class="text-rose-400 text-[10px] mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Teléfono -->
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">Teléfono de Contacto</label>
                            <input type="text" 
                                   wire:model="telefono" 
                                   placeholder="Ej: +58 241-8255555"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:border-indigo-500 focus:outline-none" />
                            @error('telefono') <span class="text-rose-400 text-[10px] mt-0.5 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Dirección -->
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Dirección Completa</label>
                        <textarea wire:model="direccion" 
                                  rows="2"
                                  placeholder="Ej: Av. Bolívar Norte, C.C. Sambil, Nivel Autopista, Local L-102"
                                  class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:border-indigo-500 focus:outline-none"></textarea>
                        @error('direccion') <span class="text-rose-400 text-[10px] mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Ubicación / Referencia Interna -->
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Ubicación / Referencia Interna</label>
                        <input type="text" 
                               wire:model="ubicacion" 
                               placeholder="Ej: Sector Galpón 4, Depósito Central, Pasillo Principal"
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:border-indigo-500 focus:outline-none" />
                        @error('ubicacion') <span class="text-rose-400 text-[10px] mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Casillas de Verificación -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-800">
                        
                        <label class="flex items-center space-x-2 text-xs text-slate-300 cursor-pointer bg-slate-950 p-2.5 rounded-xl border border-slate-800">
                            <input type="checkbox" wire:model="es_principal" class="rounded bg-slate-900 border-slate-700 text-amber-500 focus:ring-amber-500" />
                            <span>⭐ ¿Es Tienda Principal?</span>
                        </label>

                        <label class="flex items-center space-x-2 text-xs text-slate-300 cursor-pointer bg-slate-950 p-2.5 rounded-xl border border-slate-800">
                            <input type="checkbox" wire:model="activo" class="rounded bg-slate-900 border-slate-700 text-emerald-500 focus:ring-emerald-500" />
                            <span>✓ Sucursal Activa</span>
                        </label>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-800">
                        <button type="button" 
                                wire:click="cerrarModal"
                                class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-semibold transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                            {{ $sucursalIdEdicion ? 'Actualizar Sucursal' : 'Guardar Sucursal' }}
                        </button>
                    </div>

                </form>

            </div>
        </div>
    @endif

    <!-- ========================================================================================= -->
    <!-- MODAL DE DETALLE / FICHA TÉCNICA DE SUCURSAL                                             -->
    <!-- ========================================================================================= -->
    @if ($mostrarModalDetalle && $sucursalDetalle)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm animate-fadeIn">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-2xl overflow-hidden shadow-2xl animate-scaleUp">
                
                <!-- Encabezado -->
                <div class="px-6 py-4 bg-slate-950/80 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="text-2xl">🏢</span>
                        <div>
                            <h3 class="text-base font-extrabold text-white flex items-center gap-2">
                                <span>{{ $sucursalDetalle->nombre }}</span>
                                <span class="text-xs font-mono font-bold bg-slate-800 text-slate-300 px-2 py-0.5 rounded">
                                    {{ $sucursalDetalle->codigo }}
                                </span>
                            </h3>
                            <p class="text-[11px] text-slate-400">
                                Ficha técnica, terminales de cobro y existencia consolidada
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModal" class="text-slate-400 hover:text-white text-lg">&times;</button>
                </div>

                <!-- Contenido -->
                <div class="p-6 space-y-5">
                    
                    <!-- Resumen Numérico -->
                    <div class="grid grid-cols-3 gap-3">
                        <div class="bg-slate-950 p-3.5 rounded-2xl border border-slate-800 text-center">
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">SKUs con Stock</span>
                            <span class="text-xl font-black text-indigo-400 mt-1 block font-mono">{{ $totalSkusDetalle }}</span>
                        </div>
                        <div class="bg-slate-950 p-3.5 rounded-2xl border border-slate-800 text-center">
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Unidades Físicas</span>
                            <span class="text-xl font-black text-emerald-400 mt-1 block font-mono">{{ number_format($totalUnidadesDetalle, 2, ',', '.') }}</span>
                        </div>
                        <div class="bg-slate-950 p-3.5 rounded-2xl border border-slate-800 text-center">
                            <span class="text-[11px] text-slate-400 block font-bold uppercase">Cajas POS</span>
                            <span class="text-xl font-black text-amber-400 mt-1 block font-mono">{{ $sucursalDetalle->cajas->count() }}</span>
                        </div>
                    </div>

                    <!-- Datos Generales -->
                    <div class="bg-slate-950/70 p-4 rounded-2xl border border-slate-800/80 space-y-2 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-800/50">
                            <span class="text-slate-400 font-bold">Tipo de Sede:</span>
                            <span class="text-white font-semibold">{{ $sucursalDetalle->es_principal ? 'Tienda Principal' : 'Sucursal Externa' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-800/50">
                            <span class="text-slate-400 font-bold">Ciudad:</span>
                            <span class="text-white font-semibold">{{ $sucursalDetalle->ciudad ?: 'No especificada' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-800/50">
                            <span class="text-slate-400 font-bold">Dirección:</span>
                            <span class="text-white font-semibold text-right max-w-sm">{{ $sucursalDetalle->direccion ?: 'No especificada' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-800/50">
                            <span class="text-slate-400 font-bold">Teléfono:</span>
                            <span class="text-white font-semibold">{{ $sucursalDetalle->telefono ?: 'No especificado' }}</span>
                        </div>
                        <div class="flex justify-between py-1">
                            <span class="text-slate-400 font-bold">Estado Operativo:</span>
                            <span class="{{ $sucursalDetalle->activo ? 'text-emerald-400 font-bold' : 'text-rose-400 font-bold' }}">
                                {{ $sucursalDetalle->activo ? '✓ Activa para Ventas' : '⏸️ Inactiva' }}
                            </span>
                        </div>
                    </div>

                    <!-- Cajas Asignadas a esta Sucursal -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                            <span>🖥️ Cajas y Terminales POS Asociadas</span>
                            <span class="text-[10px] bg-slate-800 px-2 py-0.5 rounded text-slate-400 font-mono">{{ $sucursalDetalle->cajas->count() }}</span>
                        </h4>

                        <div class="max-h-36 overflow-y-auto space-y-1.5 bg-slate-950 p-2 rounded-xl border border-slate-800">
                            @forelse ($sucursalDetalle->cajas as $caja)
                                <div class="flex items-center justify-between text-xs px-2.5 py-1.5 bg-slate-900 rounded-lg border border-slate-800">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-indigo-400">{{ $caja->codigo }}</span>
                                        <span class="text-white">{{ $caja->nombre }}</span>
                                    </div>
                                    <span class="text-[10px] {{ $caja->activa ? 'text-emerald-400' : 'text-slate-500' }}">
                                        {{ $caja->activa ? 'Activa' : 'Inactiva' }}
                                    </span>
                                </div>
                            @empty
                                <div class="text-center text-xs text-slate-500 py-2">
                                    No hay cajas asignadas directamente a esta sucursal.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex items-center justify-between pt-3 border-t border-slate-800">
                        <div>
                            @if ($sucursalDetalle->id !== $sucursalUsuarioId && $sucursalDetalle->activo)
                                <button type="button" 
                                        wire:click="seleccionarComoMiSucursal({{ $sucursalDetalle->id }})"
                                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                                    <span>📍</span>
                                    <span>Establecer como Mi Sucursal</span>
                                </button>
                            @else
                                <span class="text-xs text-emerald-400 font-bold flex items-center gap-1">
                                    <span>✓</span>
                                    <span>Es tu sucursal activa actual</span>
                                </span>
                            @endif
                        </div>

                        <button type="button" 
                                wire:click="cerrarModal"
                                class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-semibold transition cursor-pointer">
                            Cerrar
                        </button>
                    </div>

                </div>

            </div>
        </div>
    @endif

</div>
