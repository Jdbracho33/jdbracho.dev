<div class="h-screen flex bg-slate-950 font-sans text-slate-100 overflow-hidden"
     x-data="{
        notificacion: null,
        tipoNotificacion: 'info',
        mostrarAlerta(mensaje, tipo = 'info') {
            this.notificacion = mensaje;
            this.tipoNotificacion = tipo;
            setTimeout(() => { this.notificacion = null }, 3500);
        },
        imprimirFacturaPos() {
            window.print();
        }
     }"
     @alerta.window="mostrarAlerta($event.detail.mensaje, $event.detail.tipo)">

    <!-- Notificación Flotante -->
    <div x-show="notificacion" 
         x-transition
         class="fixed top-5 right-5 z-50 max-w-md px-5 py-3 rounded-2xl shadow-2xl text-white font-medium flex items-center space-x-3 border"
         :class="{
            'bg-emerald-600 border-emerald-500': tipoNotificacion === 'success',
            'bg-rose-600 border-rose-500': tipoNotificacion === 'error',
            'bg-amber-500 border-amber-400': tipoNotificacion === 'warning',
            'bg-indigo-600 border-indigo-500': tipoNotificacion === 'info'
         }"
         style="display: none;">
        <span>🍽️</span>
        <span x-text="notificacion"></span>
    </div>

    <!-- Barra Lateral -->
    <x-barra-lateral moduloActivo="restaurante_mesas" />

    <!-- Área Principal -->
    <div class="flex-1 flex flex-col overflow-hidden">
        
        <!-- HEADER PRINCIPAL: Parámetros del POS Gastronómico, Tienda, Caja, Mesonero y Multimoneda -->
        <header class="bg-slate-900 text-white px-3 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-2.5 sm:py-3 flex flex-wrap items-center justify-between gap-2.5 shadow-md border-b border-slate-800 flex-shrink-0 z-20">
            <div class="flex flex-wrap items-center gap-2 sm:gap-4">
                @php
                    $empresaPOS = $empresa ?? \App\Models\Empresa::obtenerDatos();
                @endphp
                <div class="flex items-center space-x-2.5">
                    @if($empresaPOS?->logo_url)
                        <img src="{{ $empresaPOS->logo_url }}" alt="Logo" class="w-8 h-8 sm:w-9 sm:h-9 object-contain rounded-lg p-0.5 bg-white shadow flex-shrink-0">
                    @else
                        <span class="p-1.5 sm:p-2 bg-gradient-to-br from-indigo-600 to-amber-600 rounded-lg text-white font-black text-xs sm:text-sm tracking-wider flex-shrink-0">🍽️ POS</span>
                    @endif
                    <div>
                        <h1 class="text-xs sm:text-sm font-bold leading-tight text-white truncate max-w-[140px] sm:max-w-xs">{{ $empresaPOS->nombre_comercial ?: $empresaPOS->nombre_razon_social }}</h1>
                        <p class="text-[9px] sm:text-[10px] text-slate-400">
                            {{ $modoVista === 'salon' ? 'Control de Salón y Mapa de Mesas' : 'Comanda en Curso: ' . ($comandaActiva?->mesa?->codigo_nombre ?? '') }}
                        </p>
                    </div>
                </div>

                @if($modoVista === 'comanda')
                    <button type="button" 
                            wire:click="volverAlSalon" 
                            class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-amber-300 font-bold rounded-xl text-xs flex items-center space-x-1.5 border border-slate-700 transition cursor-pointer"
                            title="Regresar a la vista general del Salón y Mapa de Mesas">
                        <span>⬅</span>
                        <span>Volver al Salón</span>
                    </button>
                @endif

                <!-- Selector de Tienda / Sucursal Activa (Multisucursal) -->
                <div class="flex items-center space-x-2 bg-slate-800 px-3 py-1.5 rounded-xl border border-slate-700 shadow-sm" title="Sucursal / Restaurante activo">
                    <span class="text-sm">🏢</span>
                    <div>
                        <span class="text-[9px] text-slate-400 uppercase font-bold tracking-wider block">Tienda / Sucursal</span>
                        <select wire:change="cambiarSucursal($event.target.value)" class="bg-transparent text-xs sm:text-sm font-black text-emerald-400 focus:outline-none cursor-pointer">
                            @foreach($depositos as $dep)
                                <option value="{{ $dep->id }}" {{ $dep->id === $depositoId ? 'selected' : '' }} class="bg-slate-900 text-white font-medium">
                                    {{ $dep->nombre }} {{ $dep->es_principal ? '★ (Principal)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Selector de Caja / Terminal -->
                <div class="flex items-center space-x-1.5 bg-slate-800 px-2.5 py-1.5 rounded-lg border border-slate-700" title="Caja terminal de facturación">
                    <span class="text-xs text-slate-400 uppercase font-bold flex items-center space-x-1">
                        <span>🖥️</span>
                    </span>
                    <select wire:model.live="cajaId" class="bg-transparent text-xs font-semibold text-sky-400 focus:outline-none cursor-pointer max-w-[140px] truncate">
                        @forelse($cajas as $cj)
                            <option value="{{ $cj->id }}" class="bg-slate-800 text-white">
                                {{ $cj->nombre }} {{ $cj->usuario ? '('.$cj->usuario->nombre.')' : '(Libre)' }}
                            </option>
                        @empty
                            <option value="" class="bg-slate-800 text-white">Caja Principal</option>
                        @endforelse
                    </select>
                </div>

                <!-- Selector de Mesonero / Personal de Atención -->
                <div class="flex items-center space-x-1.5 bg-slate-800 px-2.5 py-1.5 rounded-lg border border-slate-700" title="Mesonero de Turno">
                    <span class="text-xs text-slate-400 uppercase font-bold flex items-center space-x-1">
                        <span>👤</span>
                    </span>
                    <select wire:model.live="mesoneroId" class="bg-transparent text-xs font-semibold text-amber-400 focus:outline-none cursor-pointer max-w-[140px] truncate">
                        @forelse($mesoneros as $msn)
                            <option value="{{ $msn->id }}" class="bg-slate-800 text-white">{{ $msn->nombre }}</option>
                        @empty
                            <option value="" class="bg-slate-800 text-white">Mesonero de Turno</option>
                        @endforelse
                    </select>
                </div>
            </div>

            <!-- Indicador de Tasa de Cambio y Accesos Rápidos de Restaurante -->
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <div class="bg-slate-800/80 px-3.5 py-1.5 rounded-xl border border-slate-700 text-right flex items-center space-x-2.5 shadow-sm">
                    <span class="p-1.5 bg-slate-900 rounded-lg text-xs" title="Tasa cambiaria oficial fijada para operaciones comerciales">💵</span>
                    <div>
                        <span class="text-[9px] text-slate-400 block uppercase font-bold tracking-wider">Tasa Oficial USD / VES</span>
                        <div class="flex items-center space-x-1.5 justify-end">
                            <span class="text-xs font-bold text-amber-400">1 USD =</span>
                            <span class="text-sm font-black text-emerald-400 font-mono">{{ number_format($tasaActual, 4) }}</span>
                            <span class="text-xs text-slate-300 font-bold">Bs.</span>
                        </div>
                    </div>
                    <button type="button" 
                            wire:click="sincronizarTasaBcv" 
                            wire:loading.attr="disabled"
                            class="p-1.5 text-slate-400 hover:text-emerald-400 active:scale-90 transition rounded-lg hover:bg-slate-700/60 ml-0.5 cursor-pointer"
                            title="Sincronizar cotización oficial del BCV en vivo vía API">
                        <span wire:loading.remove wire:target="sincronizarTasaBcv">🔄</span>
                        <span wire:loading wire:target="sincronizarTasaBcv" class="inline-block animate-spin text-xs">⏳</span>
                    </button>
                </div>

                <!-- Botón Configuración de Salón y Mesas -->
                <button type="button" 
                        wire:click="abrirGestionSalon('mesas')"
                        class="px-3.5 py-1.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white font-bold rounded-xl text-xs transition flex items-center space-x-1.5 shadow-lg shadow-indigo-600/25 cursor-pointer">
                    <span>⚙️</span>
                    <span>Salón & Mesas</span>
                </button>

                <!-- Acceso al Monitor Cocina (KDS) -->
                <a href="{{ route('cocina.monitor') }}" 
                   class="px-3.5 py-1.5 bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 text-white font-bold rounded-xl text-xs transition flex items-center space-x-1.5 shadow-lg shadow-amber-600/25">
                    <span>👨‍🍳</span>
                    <span>Monitor Cocina (KDS)</span>
                </a>

                <!-- Acceso al POS Retail / General -->
                <a href="{{ route('pos') }}" 
                   class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold rounded-xl text-xs transition flex items-center space-x-1.5 border border-slate-700 cursor-pointer"
                   title="Ir al Punto de Venta Retail / General">
                    <span>🛒</span>
                    <span class="hidden sm:inline">POS Retail</span>
                </a>

                <!-- Glosario Términos Gastronómicos / Fiscales -->
                <x-boton-glosario modulo="facturas" />
            </div>
        </header>

        <!-- CONTENIDO DINÁMICO: SALÓN O COMANDA -->
        @if($modoVista === 'salon')
            <!-- VISTA 1: SALÓN Y MAPA DE MESAS -->
            <div class="flex-1 flex flex-col overflow-hidden p-6 space-y-5">
                
                <!-- Pestañas de Zona y Botones Rápidos -->
                <div class="flex items-center justify-between border-b border-slate-800 pb-3 flex-shrink-0 gap-3">
                    <div class="flex items-center space-x-2 overflow-x-auto">
                        @foreach($zonas as $z)
                            <button type="button" 
                                    wire:click="cambiarZona({{ $z->id }})" 
                                    class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 cursor-pointer whitespace-nowrap {{ $zonaSeleccionadaId === $z->id ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                                <span>🏛️</span>
                                <span>{{ $z->nombre }}</span>
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $zonaSeleccionadaId === $z->id ? 'bg-indigo-950 text-indigo-200' : 'bg-slate-800 text-slate-400' }}">
                                    {{ $z->mesas->count() }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <div class="flex items-center space-x-2 flex-shrink-0">
                        <button type="button" 
                                wire:click="abrirGestionSalon('mesas')" 
                                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl transition flex items-center space-x-1 shadow-sm cursor-pointer">
                            <span>➕</span>
                            <span>Nueva Mesa</span>
                        </button>
                        <button type="button" 
                                wire:click="abrirGestionSalon('zonas')" 
                                class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold rounded-xl transition flex items-center space-x-1 cursor-pointer">
                            <span>➕</span>
                            <span>Nueva Área</span>
                        </button>
                    </div>
                </div>

                <!-- Leyenda de Estados -->
                <div class="flex flex-wrap items-center gap-4 text-xs flex-shrink-0 px-1 text-slate-400">
                    <div class="flex items-center space-x-1.5">
                        <span class="w-3 h-3 rounded-full bg-emerald-500 inline-block"></span>
                        <span>Libre</span>
                    </div>
                    <div class="flex items-center space-x-1.5">
                        <span class="w-3 h-3 rounded-full bg-rose-500 inline-block"></span>
                        <span>Ocupada</span>
                    </div>
                    <div class="flex items-center space-x-1.5">
                        <span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span>
                        <span>Por Cobrar (Precuenta)</span>
                    </div>
                    <div class="flex items-center space-x-1.5">
                        <span class="w-3 h-3 rounded-full bg-blue-500 inline-block"></span>
                        <span>Reservada</span>
                    </div>
                </div>

                <!-- Cuadrícula de Mesas -->
                <div class="flex-1 overflow-y-auto">
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                        @forelse($mesas as $m)
                            @php
                                $colores = $m->colorEstadoTailwind();
                                $comanda = $m->comandaActiva;
                            @endphp
                            <div wire:click="seleccionarMesa({{ $m->id }})" 
                                 class="p-4 rounded-3xl border-2 {{ $colores['bg'] }} {{ $colores['border'] }} hover:scale-102 transition shadow-xl cursor-pointer flex flex-col justify-between min-h-[160px] group relative overflow-hidden">
                                
                                <div class="flex items-start justify-between">
                                    <div>
                                        <h3 class="text-base font-black text-white group-hover:text-indigo-300 transition">
                                            {{ $m->codigo_nombre }}
                                        </h3>
                                        <span class="text-[10px] text-slate-400 block">
                                            Cap: {{ $m->capacidad }} personas
                                        </span>
                                    </div>
                                    <div class="flex items-center space-x-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $colores['badge'] }}">
                                            {{ $colores['label'] }}
                                        </span>
                                        @if($m->estaLibre())
                                            <button type="button" 
                                                    wire:click.stop="eliminarMesa({{ $m->id }})" 
                                                    wire:confirm="¿Desea eliminar la mesa '{{ $m->codigo_nombre }}' del salón?"
                                                    title="Eliminar mesa libre"
                                                    class="p-1 rounded-lg text-slate-500 hover:text-rose-400 hover:bg-rose-950/60 transition cursor-pointer">
                                                🗑️
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                @if($comanda)
                                    <div class="my-2 pt-2 border-t border-slate-800/80 space-y-1 text-xs">
                                        <div class="flex items-center justify-between text-[11px] text-slate-300">
                                            <span>👤 {{ $comanda->mesonero?->nombre ?? 'Mesonero' }}</span>
                                            <span class="font-mono text-slate-400">⏱ {{ $comanda->duracionEnMinutos() }}m</span>
                                        </div>
                                        <div class="text-right font-mono font-bold">
                                            <span class="text-sm text-emerald-400 block">${{ number_format($comanda->total_usd, 2) }}</span>
                                            <span class="text-[10px] text-slate-400 block">{{ number_format($comanda->total_usd * $tasaActual, 2) }} Bs.</span>
                                        </div>
                                    </div>
                                @else
                                    <div class="text-center py-4 text-emerald-400/80 text-xs font-semibold">
                                        + Tocar para Abrir
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="col-span-full py-16 text-center text-slate-500 text-sm">
                                No hay mesas registradas en esta zona del salón.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

        @else
            <!-- VISTA 2: GESTIÓN DE COMANDA ACTIVA -->
            <div class="flex-1 flex overflow-hidden">
                
                <!-- COLUMNA IZQUIERDA: CATÁLOGO TÁCTIL DE PLATOS (65%) -->
                <div class="flex-1 flex flex-col border-r border-slate-800 bg-slate-950 overflow-hidden">
                    
                    <!-- Barra de Búsqueda y Categorías (Diseño Homologado con POS) -->
                    <div class="p-4 border-b border-slate-800 space-y-3 flex-shrink-0 bg-slate-900/60">
                        <div class="relative">
                            <input type="text" 
                                   wire:model.live.debounce.200ms="busquedaPlato" 
                                   placeholder="🔍 Buscar plato, bebida, ingrediente o código..." 
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-4 pr-10 py-2.5 text-xs text-white placeholder-slate-400 focus:ring-2 focus:ring-indigo-500 font-medium">
                            @if($busquedaPlato)
                                <button type="button" 
                                        wire:click="$set('busquedaPlato', '')" 
                                        class="absolute right-3 top-2.5 text-slate-400 hover:text-white text-sm font-bold">
                                    &times;
                                </button>
                            @endif
                        </div>

                        <!-- Selector de Categorías con Píldoras y Conteo -->
                        <div class="flex items-center space-x-2 overflow-x-auto pb-1 text-xs">
                            <button type="button" 
                                    wire:click="$set('categoriaSeleccionadaId', null)" 
                                    class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition cursor-pointer {{ is_null($categoriaSeleccionadaId) ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white border border-slate-800' }}">
                                <span>🍽️ Todos</span>
                            </button>
                            @foreach($categorias as $cat)
                                <button type="button" 
                                        wire:click="$set('categoriaSeleccionadaId', {{ $cat->id }})" 
                                        class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition cursor-pointer {{ $categoriaSeleccionadaId === $cat->id ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white border border-slate-800' }}">
                                    <span>{{ $cat->nombre }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Cuadrícula de Platos / Catálogo Táctil -->
                    <div class="flex-1 p-4 overflow-y-auto">
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5">
                            @foreach($platosDisponibles as $plato)
                                @php
                                    $esReceta = $plato->tipo_producto === 'RECETA';
                                    $alicuotaIva = (float)($plato->alicuota_iva ?? 16.0);
                                @endphp
                                <div wire:click="prepararAdicionPlato({{ $plato->id }})" 
                                     class="p-3.5 bg-slate-900 border border-slate-800 hover:border-indigo-500 rounded-2xl shadow-lg hover:shadow-indigo-500/10 hover:scale-[1.02] transition cursor-pointer flex flex-col justify-between min-h-[145px] group relative overflow-hidden">
                                    
                                    <div>
                                        <div class="flex items-start justify-between mb-1.5 gap-1">
                                            <span class="px-2 py-0.5 rounded-md text-[9px] font-bold uppercase tracking-wider {{ $esReceta ? 'bg-amber-950/80 text-amber-300 border border-amber-800/80' : 'bg-sky-950/80 text-sky-300 border border-sky-800/80' }}">
                                                {{ $esReceta ? '👨‍🍳 Cocina' : '🍸 Barra' }}
                                            </span>
                                            
                                            <div class="flex items-center space-x-1">
                                                @if($alicuotaIva > 0)
                                                    <span class="text-[9px] font-bold text-slate-400 bg-slate-800 px-1.5 py-0.2 rounded font-mono">
                                                        IVA {{ (int)$alicuotaIva }}%
                                                    </span>
                                                @else
                                                    <span class="text-[9px] font-bold text-emerald-400 bg-emerald-950/80 px-1.5 py-0.2 rounded font-mono border border-emerald-800/60">
                                                        Exento
                                                    </span>
                                                @endif
                                                <span class="text-[10px] text-slate-500 font-mono">{{ $plato->codigo_interno }}</span>
                                            </div>
                                        </div>

                                        <h4 class="font-bold text-white text-xs leading-snug group-hover:text-indigo-300 transition line-clamp-2">
                                            {{ $plato->nombre }}
                                        </h4>

                                        @if($plato->maneja_inventario)
                                            <span class="inline-block mt-1 text-[9px] font-semibold {{ $plato->stock_actual > 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                                ● {{ $plato->stock_actual > 0 ? "Stock: {$plato->stock_actual}" : 'Agotado' }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-2.5 pt-2 border-t border-slate-800/80 flex items-center justify-between font-mono">
                                        <div>
                                            <span class="text-sm font-black text-emerald-400 block">${{ number_format($plato->precio_venta_base, 2) }}</span>
                                            <span class="text-[10px] text-slate-400 block font-normal">{{ number_format($plato->precio_venta_base * $tasaActual, 2) }} Bs.</span>
                                        </div>
                                        <span class="px-2.5 py-1 bg-indigo-600/30 text-indigo-300 rounded-xl group-hover:bg-indigo-600 group-hover:text-white transition text-xs font-bold flex items-center space-x-1 shadow-sm">
                                            <span>+</span>
                                            <span class="text-[10px]">PEDIR</span>
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- COLUMNA DERECHA: TICKET / COMANDA EN CURSO (35%) -->
                <div class="w-full sm:w-96 flex flex-col bg-slate-900 border-l border-slate-800 flex-shrink-0 overflow-hidden">
                    
                    <!-- Encabezado de Mesa y Comanda -->
                    <div class="p-3.5 bg-slate-950 border-b border-slate-800 flex items-center justify-between flex-shrink-0">
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="text-base font-black text-white">
                                    {{ $comandaActiva?->mesa?->codigo_nombre }}
                                </h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-950 text-indigo-300 border border-indigo-800 font-mono">
                                    #{{ $comandaActiva?->numero_comanda }}
                                </span>
                            </div>
                            <span class="text-xs text-slate-400 block mt-0.5">
                                Mesonero: <strong>{{ $comandaActiva?->mesonero?->nombre ?? 'N/A' }}</strong> | {{ $comandaActiva?->comensales }} pers.
                            </span>
                        </div>

                        <button type="button" 
                                wire:click="abrirModalTraslado" 
                                class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold transition cursor-pointer flex items-center space-x-1 border border-slate-700" 
                                title="Trasladar comanda a otra mesa">
                            <span>🔄</span>
                            <span class="text-[10px]">Mover</span>
                        </button>
                    </div>

                    <!-- Banner de Identificación del Cliente (como en POS General) -->
                    <div class="px-3.5 py-2 bg-slate-950/70 border-b border-slate-800 flex items-center justify-between text-xs">
                        <div class="flex items-center space-x-2 truncate">
                            <span class="text-slate-400 font-bold uppercase text-[10px]">👤 Cliente:</span>
                            <span class="font-bold text-white truncate max-w-[170px]" title="{{ $comandaActiva?->cliente?->nombre_razon_social ?? 'CONSUMIDOR FINAL' }}">
                                {{ $comandaActiva?->cliente?->nombre_razon_social ?? 'CONSUMIDOR FINAL' }}
                            </span>
                            <span class="text-[10px] text-indigo-400 font-mono bg-indigo-950/80 px-1.5 py-0.2 rounded border border-indigo-800/60">
                                {{ $comandaActiva?->cliente?->numero_documento ?? 'V-00000000' }}
                            </span>
                        </div>
                        <button type="button" 
                                wire:click="$set('modalNuevoClienteVisible', true)" 
                                class="px-2 py-1 bg-slate-800 hover:bg-slate-700 text-indigo-300 hover:text-white rounded-lg text-[10px] font-bold border border-slate-700 transition flex items-center space-x-1 cursor-pointer"
                                title="Asignar o Registrar Nuevo Cliente para esta comanda">
                            <span>+</span>
                            <span>Cliente</span>
                        </button>
                    </div>

                    <!-- Lista de Ítems de la Comanda -->
                    <div class="flex-1 p-3 overflow-y-auto space-y-2">
                        @if($comandaActiva && $comandaActiva->detalles->isNotEmpty())
                            @foreach($comandaActiva->detalles as $item)
                                <div class="p-2.5 rounded-xl border transition {{ $item->estado_preparacion === 'PENDIENTE' ? 'bg-slate-950/90 border-slate-700' : ($item->estado_preparacion === 'ANULADO' ? 'bg-rose-950/30 border-rose-900 text-slate-500' : 'bg-slate-900 border-slate-800') }}">
                                    
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1 min-w-0 pr-2">
                                            <span class="font-bold text-xs text-white block truncate {{ $item->estado_preparacion === 'ANULADO' ? 'line-through' : '' }}">
                                                {{ $item->producto->nombre }}
                                            </span>
                                            
                                            @if($item->notas_cocina)
                                                <span class="text-[11px] text-amber-400 font-semibold block mt-0.5 italic">
                                                    💬 {{ $item->notas_cocina }}
                                                </span>
                                            @endif

                                            <div class="flex items-center space-x-2 mt-1 text-[10px]">
                                                <span class="px-1.5 py-0.5 rounded font-mono uppercase {{ $item->estado_preparacion === 'PENDIENTE' ? 'bg-amber-950 text-amber-300 border border-amber-800/80' : ($item->estado_preparacion === 'LISTO' ? 'bg-emerald-950 text-emerald-300 border border-emerald-800/80' : ($item->estado_preparacion === 'EN_PREPARACION' ? 'bg-blue-950 text-blue-300 border border-blue-800/80' : 'bg-slate-800 text-slate-400')) }}">
                                                    {{ $item->estado_preparacion }}
                                                </span>
                                                <span class="text-slate-400 font-mono">Ronda {{ $item->ronda }}</span>
                                            </div>
                                        </div>

                                        <div class="text-right font-mono flex-shrink-0">
                                            <span class="text-xs font-bold text-emerald-400 block">${{ number_format($item->subtotal_usd, 2) }}</span>
                                            <span class="text-[10px] text-slate-400 block">{{ number_format($item->subtotal_usd * $tasaActual, 2) }} Bs.</span>
                                        </div>
                                    </div>

                                    @if($item->estado_preparacion === 'PENDIENTE')
                                        <div class="mt-2 pt-2 border-t border-slate-800 flex items-center justify-between text-xs">
                                            <div class="flex items-center space-x-2">
                                                <button type="button" 
                                                        wire:click="decrementarCantidadItem({{ $item->id }})" 
                                                        class="w-6 h-6 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-bold flex items-center justify-center cursor-pointer">
                                                    -
                                                </button>
                                                <span class="font-mono font-bold text-white">{{ (float) $item->cantidad }}</span>
                                                <button type="button" 
                                                        wire:click="incrementarCantidadItem({{ $item->id }})" 
                                                        class="w-6 h-6 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-bold flex items-center justify-center cursor-pointer">
                                                    +
                                                </button>
                                            </div>

                                            <button type="button" 
                                                    wire:click="eliminarItemComanda({{ $item->id }})" 
                                                    class="text-[11px] text-rose-400 hover:text-rose-300 font-semibold cursor-pointer">
                                                Quitar
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        @else
                            <div class="py-16 text-center text-slate-500 text-xs">
                                🍽️ Comanda vacía. Selecciona platos del catálogo a la izquierda.
                            </div>
                        @endif
                    </div>

                    <!-- Panel de Totales y Acciones Operativas (Desglose Fiscal Idéntico a Punto de Venta) -->
                    <div class="p-4 bg-slate-950 border-t border-slate-800 space-y-3 flex-shrink-0 text-xs">
                        
                        <!-- Resumen Financiero y Fiscal Exhaustivo -->
                        <div class="space-y-1.5 font-mono text-xs">
                            <div class="flex justify-between text-slate-400">
                                <span>Subtotal Base:</span>
                                <div class="text-right">
                                    <span class="text-white">${{ number_format($this->totalesComanda['subtotal_ref'], 2) }}</span>
                                    <span class="text-[10px] text-slate-400 block">{{ number_format($this->totalesComanda['subtotal_base'], 2) }} Bs.</span>
                                </div>
                            </div>

                            @if($this->totalesComanda['exento_base'] > 0)
                                <div class="flex justify-between text-slate-400">
                                    <span>Monto Exento:</span>
                                    <span class="text-slate-300">{{ number_format($this->totalesComanda['exento_base'], 2) }} Bs.</span>
                                </div>
                            @endif

                            <div class="flex justify-between text-slate-400">
                                <span>Base Imponible (16%):</span>
                                <span class="text-slate-300">{{ number_format($this->totalesComanda['base16'], 2) }} Bs.</span>
                            </div>

                            <div class="flex justify-between text-slate-400">
                                <span>IVA (16%):</span>
                                <div class="text-right">
                                    <span class="text-white">${{ number_format($this->totalesComanda['monto_iva_ref'], 2) }}</span>
                                    <span class="text-[10px] text-slate-400 block">{{ number_format($this->totalesComanda['monto_iva_base'], 2) }} Bs.</span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-slate-400 pt-1 border-t border-slate-800/80">
                                <label class="flex items-center space-x-1.5 cursor-pointer">
                                    <input type="checkbox" wire:model.live="incluirServicio" class="rounded bg-slate-900 border-slate-700 text-amber-500 focus:ring-amber-500">
                                    <span class="text-slate-300">Servicio / Propina ({{ $porcentajeServicio }}%):</span>
                                </label>
                                <div class="text-right">
                                    <span class="text-amber-400 font-bold">${{ number_format($comandaActiva?->monto_servicio_usd ?? 0, 2) }}</span>
                                    <span class="text-[10px] text-slate-400 block">{{ number_format(($comandaActiva?->monto_servicio_usd ?? 0) * $tasaActual, 2) }} Bs.</span>
                                </div>
                            </div>

                            <div class="flex justify-between items-baseline text-sm font-black text-white pt-2 border-t-2 border-slate-800">
                                <span class="uppercase tracking-wider">Total a Facturar:</span>
                                <div class="text-right">
                                    <span class="text-lg text-emerald-400 font-black block font-mono">
                                        ${{ number_format($this->totalComandaRef, 2) }}
                                    </span>
                                    <span class="text-xs text-slate-300 font-bold block font-mono">
                                        {{ number_format($this->totalComandaBase, 2) }} Bs.
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Botonera de Acciones Táctiles -->
                        <div class="grid grid-cols-2 gap-2 pt-2">
                            <!-- Enviar a Cocina -->
                            <button type="button" 
                                    wire:click="enviarComandaACocina" 
                                    class="col-span-2 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white font-bold rounded-xl shadow-lg shadow-indigo-600/30 flex items-center justify-center space-x-2 transition cursor-pointer">
                                <span>👨‍🍳</span>
                                <span>ENVIAR A COCINA / BARRA</span>
                            </button>

                            <!-- Precuenta -->
                            <button type="button" 
                                    wire:click="emitirPrecuenta" 
                                    class="py-2 bg-slate-800 hover:bg-slate-700 text-amber-300 font-bold rounded-xl transition cursor-pointer flex items-center justify-center space-x-1.5 border border-slate-700">
                                <span>🧾</span>
                                <span>Precuenta</span>
                            </button>

                            <!-- Dividir Cuenta -->
                            <button type="button" 
                                    wire:click="abrirModalDividir" 
                                    class="py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl transition cursor-pointer flex items-center justify-center space-x-1.5 border border-slate-700">
                                <span>➗</span>
                                <span>Dividir</span>
                            </button>

                            <!-- Cobrar y Facturar -->
                            <button type="button" 
                                    wire:click="abrirModalCobro" 
                                    class="col-span-2 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black text-sm rounded-xl shadow-lg shadow-emerald-600/30 flex items-center justify-center space-x-2 transition cursor-pointer">
                                <span>💳</span>
                                <span>COBRAR Y FACTURAR</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- ============================================== -->
    <!-- MODAL 1: ABRIR MESA                            -->
    <!-- ============================================== -->
    @if($modalAbrirMesaVisible)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-md shadow-2xl space-y-4 text-xs">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                        <span>🍽️</span>
                        <span>Abrir Mesa: {{ $mesaSeleccionada?->codigo_nombre ?? \App\Models\Mesa::find($mesaSeleccionadaId)?->codigo_nombre }}</span>
                    </h3>
                    <button wire:click="$set('modalAbrirMesaVisible', false)" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                </div>

                <div class="space-y-3.5">
                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Número de Comensales (Personas):</label>
                        <input type="number" min="1" max="30" wire:model="comensales" 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-white font-mono font-bold text-center text-sm">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Mesonero Asignado:</label>
                        <select wire:model="mesoneroId" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                            @foreach($mesoneros ?? \App\Models\Usuario::where('activo', true)->orderBy('nombre')->get() as $u)
                                <option value="{{ $u->id }}">{{ $u->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Cliente (Opcional):</label>
                        <select wire:model="clienteId" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                            <option value="">Cliente Ocasional / Consumidor Final</option>
                            @foreach($clientes as $cl)
                                <option value="{{ $cl->id }}">{{ $cl->nombre_razon_social }} ({{ $cl->identificacion_fiscal }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Observaciones / Nota Inicial:</label>
                        <input type="text" wire:model="observacionesApertura" placeholder="Ej: Cumpleaños, mesa pegada a la ventana" 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-800 flex justify-end space-x-2">
                    <button type="button" wire:click="$set('modalAbrirMesaVisible', false)" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl">Cancelar</button>
                    <button type="button" wire:click="confirmarAperturaMesa" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-lg">Abrir Mesa e Iniciar Comanda</button>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================== -->
    <!-- MODAL 2: NOTAS / MODIFICADORES DE COCINA       -->
    <!-- ============================================== -->
    @if($modalNotasVisible)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-md shadow-2xl space-y-4 text-xs">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                        <span>💬</span>
                        <span>Modificadores de Preparación</span>
                    </h3>
                    <button wire:click="$set('modalNotasVisible', false)" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                </div>

                <div class="space-y-3">
                    <label class="block font-semibold text-slate-300">Modificadores Rápidos:</label>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($notasRapidas as $nr)
                            <button type="button" 
                                    wire:click="agregarNotaRapida('{{ $nr }}')" 
                                    class="px-2.5 py-1 rounded-lg bg-slate-950 hover:bg-amber-950/80 text-amber-300 border border-slate-800 hover:border-amber-700 text-[11px] transition cursor-pointer">
                                + {{ $nr }}
                            </button>
                        @endforeach
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Nota Específica para Cocina / Barra:</label>
                        <input type="text" wire:model="notaCocina" placeholder="Ej: Sin cebolla, extra crujiente..." 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-white">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-800 flex justify-end space-x-2">
                    <button type="button" wire:click="confirmarAdicionConNota" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg">Agregar Plato a la Comanda</button>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================== -->
    <!-- MODAL 3: TRASLADO DE MESA                      -->
    <!-- ============================================== -->
    @if($modalTrasladoVisible)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-sm shadow-2xl space-y-4 text-xs">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                        <span>🔄</span>
                        <span>Trasladar Comanda a Otra Mesa</span>
                    </h3>
                    <button wire:click="$set('modalTrasladoVisible', false)" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                </div>

                <div class="space-y-3">
                    <label class="block font-semibold text-slate-300">Seleccione la Mesa Libre Destino:</label>
                    <select wire:model="mesaDestinoId" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                        <option value="">Seleccione una mesa libre...</option>
                        @foreach($mesasLibres as $ml)
                            <option value="{{ $ml->id }}">{{ $ml->codigo_nombre }} ({{ $ml->zona->nombre }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-3 border-t border-slate-800 flex justify-end space-x-2">
                    <button type="button" wire:click="$set('modalTrasladoVisible', false)" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl">Cancelar</button>
                    <button type="button" wire:click="ejecutarTrasladoMesa" class="px-5 py-2 bg-amber-600 hover:bg-amber-500 text-white font-bold rounded-xl shadow-lg">Confirmar Traslado</button>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================== -->
    <!-- MODAL 4: PRECUENTA TÉRMICA                     -->
    <!-- ============================================== -->
    @if($modalPrecuentaVisible)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-md shadow-2xl space-y-4 text-xs font-mono">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                        <span>🧾</span>
                        <span>Precuenta - Mesa: {{ $comandaActiva?->mesa?->codigo_nombre }}</span>
                    </h3>
                    <button wire:click="$set('modalPrecuentaVisible', false)" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                </div>

                <!-- Ticket Simulado -->
                <div class="p-4 bg-slate-950 rounded-2xl border border-slate-800 space-y-3 text-[11px]">
                    <div class="text-center border-b border-dashed border-slate-800 pb-2">
                        <strong class="text-white block text-xs">{{ ($empresa ?? \App\Models\Empresa::obtenerDatos())->nombre_razon_social }}</strong>
                        <span class="text-slate-400 block">*** PRECUENTA (NO FISCAL) ***</span>
                        <span class="text-slate-500 block">Comanda: #{{ $comandaActiva?->numero_comanda }} | Mesonero: {{ $comandaActiva?->mesonero?->nombre }}</span>
                    </div>

                    <div class="space-y-1">
                        @foreach($comandaActiva?->detalles ?? [] as $det)
                            @if($det->estado_preparacion !== 'ANULADO')
                                <div class="flex justify-between">
                                    <span class="truncate pr-2">{{ (float)$det->cantidad }}x {{ $det->producto->nombre }}</span>
                                    <span>${{ number_format($det->subtotal_usd, 2) }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <div class="border-t border-dashed border-slate-800 pt-2 space-y-1">
                        <div class="flex justify-between text-slate-400">
                            <span>Subtotal Base Imponible:</span>
                            <span>${{ number_format($this->totalesComanda['subtotal_ref'], 2) }} ({{ number_format($this->totalesComanda['subtotal_base'], 2) }} Bs.)</span>
                        </div>
                        <div class="flex justify-between text-slate-400">
                            <span>IVA (16%):</span>
                            <span>${{ number_format($this->totalesComanda['monto_iva_ref'], 2) }} ({{ number_format($this->totalesComanda['monto_iva_base'], 2) }} Bs.)</span>
                        </div>
                        @if($this->totalesComanda['monto_servicio_usd'] > 0)
                            <div class="flex justify-between text-amber-400">
                                <span>Servicio Sugerido ({{ $porcentajeServicio }}%):</span>
                                <span>${{ number_format($this->totalesComanda['monto_servicio_usd'], 2) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between text-xs font-bold text-white pt-1 border-t border-slate-800">
                            <span>TOTAL FISCAL FACTURA (USD):</span>
                            <span>${{ number_format($this->totalComandaRef, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-xs font-bold text-emerald-400">
                            <span>TOTAL FISCAL FACTURA (BCV):</span>
                            <span>{{ number_format($this->totalComandaBase, 2) }} Bs.</span>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" wire:click="$set('modalPrecuentaVisible', false)" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl">Cerrar</button>
                    <button type="button" wire:click="abrirModalCobro" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-lg">Pasar al Cobro</button>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================== -->
    <!-- MODAL 5: COBRO Y FACTURACIÓN FISCAL COMPLETA   -->
    <!-- ============================================== -->
    @if($modalCobroVisible || $mostrarModalCobro)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5 animate-in fade-in duration-200">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-3xl overflow-hidden text-slate-900">
                
                <!-- Encabezado del Modal -->
                <div class="bg-slate-900 text-white px-6 py-4 flex justify-between items-center">
                    <div>
                        <h3 class="text-base font-black flex items-center space-x-2">
                            <span>💳</span>
                            <span>Liquidación y Facturación de Comanda</span>
                        </h3>
                        <p class="text-xs text-slate-400">
                            Mesa: <strong class="text-emerald-400">{{ $comandaActiva?->mesa?->codigo_nombre }}</strong> 
                            &bull; Mesonero: <strong class="text-white">{{ $comandaActiva?->mesonero?->nombre ?? 'General' }}</strong>
                            &bull; Comensales: {{ $comandaActiva?->comensales ?? 1 }}
                        </p>
                    </div>
                    <button wire:click="$set('modalCobroVisible', false); $set('mostrarModalCobro', false)" class="text-slate-400 hover:text-white text-2xl font-bold">&times;</button>
                </div>

                <div class="p-6 space-y-5 text-xs max-h-[80vh] overflow-y-auto">
                    
                    <!-- Resumen Multimoneda: Facturado, Abonado y Restante -->
                    <div class="grid grid-cols-3 gap-3 bg-slate-900 p-3.5 rounded-2xl text-center text-white border border-slate-800 shadow-md">
                        <!-- FACTURADO -->
                        <div class="p-2.5 bg-slate-800/80 rounded-xl border border-slate-700">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Total Factura (con IVA e IGTF)</span>
                            <span class="text-base sm:text-lg font-black text-white block mt-0.5 font-mono">
                                {{ number_format($this->totalComandaBase, 2) }} Bs.
                            </span>
                            <span class="text-xs font-bold text-amber-400 block font-mono">
                                ${{ number_format($this->totalComandaRef, 2) }} USD
                            </span>
                            <div class="text-[9px] text-slate-400 font-mono mt-1 pt-1 border-t border-slate-700 flex flex-wrap justify-center gap-x-2">
                                <span>Base: {{ number_format($this->totalesComanda['subtotal_base'], 2) }}</span>
                                <span>IVA: {{ number_format($this->totalesComanda['monto_iva_base'], 2) }}</span>
                                @if($this->totalesComanda['monto_igtf_base'] > 0)
                                    <span class="text-amber-400 font-bold">IGTF: {{ number_format($this->totalesComanda['monto_igtf_base'], 2) }}</span>
                                @endif
                            </div>
                        </div>

                        <!-- ABONADO -->
                        <div class="p-2.5 bg-slate-800/80 rounded-xl border border-slate-700">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Abonado (Pagado)</span>
                            <span class="text-base sm:text-lg font-black text-emerald-400 block mt-0.5 font-mono">
                                {{ number_format($this->totalPagadoBase, 2) }} Bs.
                            </span>
                            <span class="text-xs font-bold text-emerald-300 block font-mono">
                                ${{ number_format($this->totalPagadoRef, 2) }} USD
                            </span>
                        </div>

                        <!-- RESTANTE -->
                        <div class="p-2.5 bg-slate-800/80 rounded-xl border border-slate-700">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Resta (Por Pagar)</span>
                            <span class="text-base sm:text-lg font-black {{ $this->restantePorPagarBase > 0.05 ? 'text-rose-400' : 'text-emerald-400' }} block mt-0.5 font-mono">
                                {{ number_format($this->restantePorPagarBase, 2) }} Bs.
                            </span>
                            <span class="text-xs font-bold {{ $this->restantePorPagarRef > 0.01 ? 'text-rose-300' : 'text-emerald-300' }} block font-mono">
                                ${{ number_format($this->restantePorPagarRef, 2) }} USD
                            </span>
                        </div>
                    </div>

                    <!-- Banner de Vuelto / Cambio a Devolver en Bs. y Dólares -->
                    @if($this->cambioBase > 0)
                        <div class="bg-amber-50 border-2 border-amber-400 p-4 rounded-2xl text-amber-950 shadow-md space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-2.5">
                                    <span class="text-2xl">💵</span>
                                    <div>
                                        <span class="text-xs font-black uppercase tracking-wider text-amber-950 block">Vuelto / Cambio a Entregar al Cliente:</span>
                                        <span class="text-[11px] text-amber-800">Verifique el dinero a entregar antes de confirmar la factura</span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="text-xl font-black text-amber-950 block font-mono">{{ number_format($this->cambioBase, 2) }} Bs.</span>
                                    @if($this->cambioRef > 0)
                                        <span class="text-xs font-bold text-amber-800 block font-mono">≈ ${{ number_format($this->cambioRef, 2) }} USD</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Selector de Modalidad de Entrega de Vuelto -->
                            <div class="pt-2.5 border-t border-amber-200 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-amber-900">Modalidad en que entrega el vuelto:</span>
                                <div class="flex items-center space-x-2 text-xs font-bold">
                                    <label class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg border cursor-pointer transition {{ $metodoCambio === 'EFECTIVO_BS' ? 'bg-amber-600 text-white border-amber-700 shadow-sm' : 'bg-white text-slate-700 border-amber-300 hover:bg-amber-100' }}">
                                        <input type="radio" wire:model.live="metodoCambio" value="EFECTIVO_BS" class="hidden">
                                        <span>💵 Efectivo Bs.</span>
                                    </label>
                                    <label class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg border cursor-pointer transition {{ $metodoCambio === 'EFECTIVO_USD' ? 'bg-amber-600 text-white border-amber-700 shadow-sm' : 'bg-white text-slate-700 border-amber-300 hover:bg-amber-100' }}">
                                        <input type="radio" wire:model.live="metodoCambio" value="EFECTIVO_USD" class="hidden">
                                        <span>💲 Divisa $ USD</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- SELECCIÓN DE CLIENTE Y TIPO DE DOCUMENTO FISCAL -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-slate-50 p-3.5 rounded-2xl border border-slate-200">
                        <!-- Cliente Receptor -->
                        <div class="sm:col-span-2">
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] font-bold text-slate-700 uppercase tracking-wide flex items-center space-x-1">
                                    <span>👤</span>
                                    <span>Cliente / Razón Social:</span>
                                </label>
                                <button type="button" 
                                        wire:click="$set('modalNuevoClienteVisible', true)" 
                                        class="text-[10px] text-indigo-600 hover:text-indigo-800 font-bold flex items-center space-x-0.5 cursor-pointer">
                                    <span>+</span>
                                    <span>Registrar Nuevo</span>
                                </button>
                            </div>
                            <select wire:model.live="clienteId" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-900 focus:ring-2 focus:ring-indigo-500 shadow-sm">
                                <option value="">Consumidor Final (Contado)</option>
                                @foreach($clientes as $cli)
                                    <option value="{{ $cli->id }}">
                                        {{ $cli->nombre_razon_social }} ({{ $cli->identificacion_fiscal }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Tipo de Documento -->
                        <div>
                            <label class="text-[11px] font-bold text-slate-700 uppercase tracking-wide block mb-1">
                                Documento:
                            </label>
                            <select wire:model.live="tipoDocumento" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-900 focus:ring-2 focus:ring-indigo-500 shadow-sm">
                                <option value="FACTURA">🧾 Factura Fiscal SENIAT</option>
                                <option value="NOTA_ENTREGA">📋 Nota de Entrega</option>
                            </select>
                        </div>
                    </div>

                    <!-- MÉTODOS DE PAGO DISPONIBLES (SOPORTE MULTIMONEDA) -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-200">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center space-x-1.5">
                                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px] font-black">1</span>
                                <span>Seleccione Método de Pago:</span>
                            </span>
                            <span class="text-[11px] text-slate-500">Tasa Oficial: 1 USD = {{ number_format($tasaActual, 2) }} Bs.</span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach($metodosPago as $met)
                                @php
                                    $esSeleccionado = ($metodoPagoId == $met->id);
                                    $textoBusqueda = strtoupper($met->codigo . ' ' . $met->nombre);
                                    $iconoMet = match(true) {
                                        str_contains($textoBusqueda, 'DIVISA') || str_contains($textoBusqueda, 'DOLAR') || str_contains($textoBusqueda, 'USD') => '💵',
                                        str_contains($textoBusqueda, 'EUR') || str_contains($textoBusqueda, 'EURO') => '💶',
                                        str_contains($textoBusqueda, 'MOVIL') || str_contains($textoBusqueda, 'PAGO_MOVIL') => '📱',
                                        str_contains($textoBusqueda, 'PUNTO') || str_contains($textoBusqueda, 'POS') || str_contains($textoBusqueda, 'TARJETA') => '💳',
                                        str_contains($textoBusqueda, 'ZELLE') => '⚡',
                                        str_contains($textoBusqueda, 'BIOPAGO') => '👆',
                                        str_contains($textoBusqueda, 'BANCO') || str_contains($textoBusqueda, 'TRANSF') => '🏦',
                                        default => '💰',
                                    };
                                @endphp
                                <button type="button" 
                                        wire:click="seleccionarMetodo({{ $met->id }})"
                                        class="p-2.5 rounded-xl border text-left text-xs transition flex items-center space-x-2 {{ $esSeleccionado ? 'bg-indigo-600 text-white border-indigo-600 shadow-md shadow-indigo-600/30' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100 hover:border-slate-300' }}">
                                    <span class="text-lg flex-shrink-0">{{ $iconoMet }}</span>
                                    <div class="overflow-hidden min-w-0">
                                        <strong class="block truncate leading-tight text-[11px]">{{ $met->nombre }}</strong>
                                        <span class="text-[10px] block truncate font-mono {{ $esSeleccionado ? 'text-indigo-200' : 'text-slate-400' }}">
                                            {{ $met->moneda ? $met->moneda->codigo : 'Bs.' }}
                                        </span>
                                    </div>
                                </button>
                            @endforeach
                        </div>

                        <!-- INGRESO DEL MONTO Y DETALLES -->
                        <div class="pt-3 border-t border-slate-200 space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-start">
                                <div>
                                    <label class="text-[11px] text-slate-600 font-semibold block mb-1">
                                        Monto en {{ $this->metodoSeleccionado?->moneda?->nombre ?? 'Moneda' }} ({{ $this->metodoSeleccionado?->moneda?->simbolo ?? 'Bs.' }}):
                                    </label>
                                    <div class="relative">
                                        <input type="number" 
                                               step="0.01" 
                                               wire:model.live="montoPagoIngresado" 
                                               wire:keydown.enter.prevent="agregarPago"
                                               class="w-full bg-white border-2 border-indigo-200 focus:border-indigo-600 rounded-xl px-3 py-2 text-base font-black text-slate-900 focus:ring-2 focus:ring-indigo-500 font-mono">
                                        <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">
                                            {{ $this->metodoSeleccionado?->moneda?->codigo ?? 'VES' }}
                                        </span>
                                    </div>

                                    <!-- Atajos de Billetes -->
                                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                        <span class="text-[10px] text-slate-400 font-bold uppercase">Atajos:</span>
                                        @if($this->metodoSeleccionado?->moneda?->es_referencia || $this->metodoSeleccionado?->moneda?->codigo === 'USD')
                                            <button type="button" wire:click="setMontoRapido(5)" class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-bold rounded">$5</button>
                                            <button type="button" wire:click="setMontoRapido(10)" class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-bold rounded">$10</button>
                                            <button type="button" wire:click="setMontoRapido(20)" class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-bold rounded">$20</button>
                                            <button type="button" wire:click="setMontoRapido(50)" class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-bold rounded">$50</button>
                                            <button type="button" wire:click="setMontoRapido(100)" class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-bold rounded">$100</button>
                                        @endif
                                        <button type="button" wire:click="seleccionarMetodo({{ $this->metodoPagoId }})" class="px-2 py-0.5 bg-indigo-100 hover:bg-indigo-200 text-indigo-700 text-[10px] font-bold rounded">
                                            Restante Exacto
                                        </button>
                                    </div>
                                </div>

                                <!-- Previsualización de Equivalencia y Referencia -->
                                <div class="bg-white p-3 rounded-xl border border-slate-200 space-y-2">
                                    <div>
                                        <span class="text-[10px] text-slate-500 font-bold uppercase block">Equivalencia Fiscal (Bs.):</span>
                                        <div class="mt-0.5">
                                            <span class="text-base font-black text-indigo-900 block font-mono">
                                                {{ number_format($this->equivalenteBaseIngresado, 2) }} Bs.
                                            </span>
                                            @if($this->tasaPagoActual > 1)
                                                <span class="text-[10px] text-slate-500 font-medium block">
                                                    Tasa aplicada: {{ number_format($this->tasaPagoActual, 2) }} Bs. por 1 {{ $this->metodoSeleccionado?->moneda?->codigo ?? 'USD' }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100">
                                        <input type="text" 
                                               wire:model="referenciaPago" 
                                               placeholder="N° Referencia / Lote" 
                                               class="w-full bg-slate-50 border border-slate-300 rounded-lg p-1.5 text-xs">
                                        <input type="text" 
                                               wire:model="bancoOrigen" 
                                               placeholder="Banco Origen" 
                                               class="w-full bg-slate-50 border border-slate-300 rounded-lg p-1.5 text-xs">
                                    </div>
                                </div>
                            </div>

                            <button type="button" 
                                    wire:click="agregarPago"
                                    class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-bold rounded-xl text-xs shadow-md shadow-indigo-600/30 transition flex items-center justify-center space-x-2 cursor-pointer">
                                <span>+</span>
                                <span>REGISTRAR ABONO / PAGO A LA COMANDA</span>
                            </button>

                            <!-- Aviso de Estado del Pago -->
                            <div class="p-3 rounded-2xl border text-center transition-all duration-200 {{ $this->restantePorPagarBase > 0.05 ? 'bg-rose-50 border-rose-300 text-rose-950 shadow-sm' : ($this->cambioBase > 0 ? 'bg-amber-50 border-amber-300 text-amber-950 shadow-sm' : 'bg-emerald-50 border-emerald-300 text-emerald-950 shadow-sm') }}">
                                @if($this->restantePorPagarBase > 0.05)
                                    <div class="flex items-center justify-between">
                                        <div class="text-left">
                                            <span class="text-[10px] text-rose-600 font-black uppercase tracking-wider block flex items-center gap-1">
                                                <span>⚠️</span>
                                                <span>RESTANTE POR PAGAR (PENDIENTE)</span>
                                            </span>
                                            <span class="text-[11px] text-rose-700 font-medium">Falta por cubrir para completar la factura:</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-base sm:text-lg font-black text-rose-600 font-mono block leading-tight">
                                                {{ number_format($this->restantePorPagarBase, 2) }} Bs.
                                            </span>
                                            <span class="text-xs font-bold text-rose-500 font-mono block">
                                                ≈ ${{ number_format($this->restantePorPagarRef, 2) }} USD
                                            </span>
                                        </div>
                                    </div>
                                @elseif($this->cambioBase > 0)
                                    <div class="flex items-center justify-between">
                                        <div class="text-left">
                                            <span class="text-[10px] text-amber-800 font-black uppercase tracking-wider block flex items-center gap-1">
                                                <span>💵</span>
                                                <span>VUELTO / CAMBIO A ENTREGAR</span>
                                            </span>
                                            <span class="text-[11px] text-amber-700 font-medium">Entregar en efectivo al cliente:</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-base sm:text-lg font-black text-amber-900 font-mono block leading-tight">
                                                {{ number_format($this->cambioBase, 2) }} Bs.
                                            </span>
                                            <span class="text-xs font-bold text-amber-700 font-mono block">
                                                ≈ ${{ number_format($this->cambioRef, 2) }} USD
                                            </span>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-center justify-center space-x-2 text-emerald-800 py-0.5">
                                        <span class="text-base font-black">✓</span>
                                        <span class="text-xs font-black uppercase tracking-wider">¡TOTAL DE LA COMANDA CUBIERTO! LISTO PARA FACTURAR</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- LISTA DE PAGOS REGISTRADOS -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Pagos Registrados para esta Factura</h4>
                            <span class="text-xs text-slate-500 font-mono">{{ count($pagosRegistrados) }} abono(s)</span>
                        </div>

                        <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden max-h-48 overflow-y-auto bg-slate-50">
                            @forelse($pagosRegistrados as $idx => $p)
                                <div class="p-3 bg-white flex justify-between items-center text-xs hover:bg-slate-50 transition">
                                    <div class="space-y-0.5">
                                        <p class="font-bold text-slate-900 text-sm flex items-center space-x-1.5">
                                            <span>{{ $p['nombre_metodo'] }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-indigo-100 text-indigo-700">
                                                {{ $p['simbolo_moneda'] ?? '' }}{{ number_format($p['monto_en_moneda'], 2) }} {{ $p['codigo_moneda'] ?? '' }}
                                            </span>
                                        </p>
                                        <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-2">
                                            @if($p['tasa_cambio_pago'] > 1)
                                                <span class="inline-flex items-center text-emerald-700 font-bold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                                    💵 Tasa: {{ number_format($p['tasa_cambio_pago'], 2) }} Bs./$
                                                </span>
                                            @endif
                                            @if(!empty($p['referencia_operacion']))
                                                <span>Ref: <strong class="text-slate-700 font-mono">{{ $p['referencia_operacion'] }}</strong></span>
                                            @endif
                                            @if(!empty($p['banco_origen']))
                                                <span>• Banco: <strong class="text-slate-700">{{ $p['banco_origen'] }}</strong></span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center space-x-3 text-right">
                                        <div>
                                            <span class="font-black text-slate-900 block text-sm font-mono">
                                                {{ number_format($p['monto_equivalente_base'], 2) }} Bs.
                                            </span>
                                            <span class="text-[10px] text-slate-400 block font-mono">Equivalente Fiscal</span>
                                        </div>
                                        <button type="button" 
                                                wire:click="eliminarPago({{ $idx }})" 
                                                class="p-1 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded font-bold text-base cursor-pointer" 
                                                title="Eliminar este abono">&times;</button>
                                    </div>
                                </div>
                            @empty
                                <div class="p-5 text-center text-xs text-slate-400 bg-white">
                                    <span class="text-2xl block mb-1">💳</span>
                                    No hay pagos registrados aún. Seleccione el método arriba y haga clic en "REGISTRAR ABONO / PAGO A LA COMANDA".
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Footer del Modal -->
                <div class="bg-slate-100 px-6 py-4 flex justify-between items-center border-t border-slate-200">
                    <button type="button" wire:click="$set('modalCobroVisible', false); $set('mostrarModalCobro', false)" class="px-4 py-2 text-slate-600 hover:text-slate-800 text-sm font-semibold cursor-pointer">
                        Cancelar
                    </button>

                    <button type="button" 
                            wire:click="ejecutarCobroYFacturacion"
                            wire:loading.attr="disabled"
                            @disabled(!empty($pagosRegistrados) && $this->restantePorPagarBase > 0.05)
                            class="px-6 py-3 bg-emerald-600 hover:bg-emerald-500 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold rounded-xl shadow-lg transition flex items-center space-x-2 cursor-pointer">
                        <span wire:loading.remove wire:target="ejecutarCobroYFacturacion">💳 CONFIRMAR COBRO Y EMITIR FACTURA</span>
                        <span wire:loading wire:target="ejecutarCobroYFacturacion" class="flex items-center space-x-2">
                            <svg class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span>EMITIENDO FACTURA Y LIBERANDO MESA...</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================== -->
    <!-- MODAL 6: DIVIDIR CUENTA                        -->
    <!-- ============================================== -->
    @if($modalDividirVisible)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-sm shadow-2xl space-y-4 text-xs">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                        <span>➗</span>
                        <span>Dividir Cuenta en Partes Iguales</span>
                    </h3>
                    <button wire:click="$set('modalDividirVisible', false)" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                </div>

                <div class="space-y-3">
                    <label class="block font-semibold text-slate-300">Cantidad de personas a dividir:</label>
                    <div class="flex items-center space-x-3">
                        <button type="button" wire:click="$set('cantidadPartes', max(2, $cantidadPartes - 1))" class="w-10 h-10 rounded-xl bg-slate-800 text-white font-bold text-lg">-</button>
                        <span class="flex-1 text-center font-mono font-black text-xl text-white">{{ $cantidadPartes }}</span>
                        <button type="button" wire:click="$set('cantidadPartes', $cantidadPartes + 1)" class="w-10 h-10 rounded-xl bg-slate-800 text-white font-bold text-lg">+</button>
                    </div>

                    @php
                        $totUsd = (float) ($comandaActiva?->total_usd ?? 0);
                        $cuotaUsd = $cantidadPartes > 0 ? round($totUsd / $cantidadPartes, 2) : 0;
                        $cuotaBs = round($cuotaUsd * $tasaActual, 2);
                    @endphp

                    <div class="p-3 bg-slate-950 rounded-2xl border border-slate-800 text-center font-mono space-y-1">
                        <span class="text-slate-400 block text-[11px]">Cada comensal paga:</span>
                        <span class="text-base font-black text-emerald-400">${{ number_format($cuotaUsd, 2) }}</span>
                        <span class="text-xs text-slate-400 block">({{ number_format($cuotaBs, 2) }} Bs.)</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-800 flex justify-end">
                    <button type="button" wire:click="$set('modalDividirVisible', false)" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg">Entendido</button>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================== -->
    <!-- MODAL 7: FACTURA EMITIDA / IMPRESIÓN FISCAL    -->
    <!-- ============================================== -->
    @if($mostrarModalFacturaEmitida && ($this->facturaReciente || $facturaReciente))
        @php
            $facturaPOS = $this->facturaReciente ?? $facturaReciente;
            $empresaDatos = $empresa ?? ($this->empresa ?? \App\Models\Empresa::obtenerDatos());
        @endphp

        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5 animate-in fade-in duration-200">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-3xl overflow-hidden flex flex-col max-h-[92vh]">
                
                <!-- Barra Superior de Acciones Rápidas (No Imprimible) -->
                <div class="no-print bg-slate-900 text-white p-4 sm:p-5 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-xl text-emerald-400 shadow-inner">
                            ✓
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="text-xs font-black uppercase tracking-wider text-emerald-400 bg-emerald-950/80 px-2 py-0.5 rounded-md border border-emerald-500/30">
                                    ¡Comanda Facturada y Mesa Liberada!
                                </span>
                            </div>
                            <h3 class="text-base sm:text-lg font-black text-white font-mono mt-0.5">
                                Factura N°: {{ $facturaRecienteNumero }}
                            </h3>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2 sm:space-x-3">
                        <button type="button" 
                                @click="imprimirFacturaPos()"
                                class="py-2.5 px-4 sm:px-6 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-xl text-xs sm:text-sm font-black shadow-lg shadow-emerald-600/30 transition flex items-center space-x-2 cursor-pointer transform active:scale-95">
                            <span class="text-base">🖨️</span>
                            <span>IMPRIMIR FACTURA AHORA</span>
                        </button>

                        <button type="button" 
                                wire:click="cerrarModalFacturaEmitida"
                                class="py-2.5 px-3 sm:px-4 bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white rounded-xl text-xs font-bold transition flex items-center space-x-1.5 cursor-pointer">
                            <span>🍽️</span>
                            <span>Volver al Salón</span>
                        </button>
                    </div>
                </div>

                <!-- Sub-barra informativa -->
                <div class="no-print bg-slate-50 px-5 py-2.5 border-b border-slate-200 flex flex-wrap items-center justify-between text-xs text-slate-600 gap-2">
                    <div class="flex items-center space-x-2">
                        <span class="text-emerald-700 font-bold">✓ Inventario de ingredientes rebajado</span>
                        <span>&bull;</span>
                        <span class="text-indigo-700 font-bold">✓ Asiento contable registrado</span>
                    </div>
                    <div>
                        <a href="{{ route('admin.facturas') }}" class="text-indigo-600 hover:text-indigo-800 font-bold underline flex items-center space-x-1">
                            <span>🧾</span>
                            <span>Ver Historial de Facturas</span>
                        </a>
                    </div>
                </div>

                <!-- SECCIÓN IMPRIMIBLE / TICKET FISCAL (ID: seccion-impresion-pos) -->
                <div id="seccion-impresion-pos" class="p-6 md:p-8 space-y-5 bg-white text-slate-900 text-xs font-sans max-h-[70vh] overflow-y-auto">
                    @if($facturaPOS)
                        <!-- Membrete de la Empresa -->
                        <div class="text-center border-b border-slate-300 pb-4">
                            @if($empresaDatos?->logo_url)
                                <div class="mb-2 flex justify-center">
                                    <img src="{{ $empresaDatos->logo_url }}" alt="Logo" class="h-16 max-w-[220px] object-contain">
                                </div>
                            @endif

                            <h2 class="text-base font-black tracking-wider uppercase text-slate-900 leading-snug">
                                {{ $empresaDatos?->nombre_razon_social }}
                            </h2>

                            @if($empresaDatos?->nombre_comercial)
                                <p class="text-xs font-bold text-indigo-700">"{{ $empresaDatos->nombre_comercial }}"</p>
                            @endif

                            <p class="text-[11px] font-bold text-slate-700 mt-0.5">
                                RIF: <span class="font-mono">{{ $empresaDatos?->identificacion_fiscal }}</span>
                                &bull; <span class="text-indigo-900 font-semibold">{{ $empresaDatos?->condicion_seniat }}</span>
                            </p>

                            @if($empresaDatos?->direccion)
                                <p class="text-[10px] text-slate-600 leading-tight mt-0.5">
                                    {{ $empresaDatos->direccion }}
                                    @if($empresaDatos->ciudad) &bull; {{ $empresaDatos->ciudad }} @endif
                                </p>
                            @endif

                            <div class="mt-2.5 flex flex-col items-center justify-center space-y-1">
                                <span class="px-4 py-1 bg-slate-900 text-white rounded-lg font-black text-xs uppercase tracking-widest border border-slate-700">
                                    {{ $facturaPOS->denominacion_documento }}
                                </span>
                            </div>
                        </div>

                        <!-- Datos del Documento y Control Fiscal -->
                        <div class="grid grid-cols-2 gap-4 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                            <div>
                                <div class="flex items-center space-x-1.5">
                                    <span class="font-bold text-slate-700">{{ $facturaPOS->denominacion_documento }} N°:</span>
                                    <span class="font-black text-indigo-700 font-mono text-sm">{{ $facturaPOS->numero_factura }}</span>
                                </div>
                                <div class="flex items-center space-x-1.5 mt-1">
                                    <span class="font-bold text-slate-700">N° CONTROL FISCAL:</span>
                                    <span class="font-mono text-slate-900 font-bold">{{ $facturaPOS->numero_control_fiscal }}</span>
                                </div>
                                <div class="flex items-center space-x-1.5 mt-1">
                                    <span class="font-bold text-slate-700">DEPÓSITO / SUCURSAL:</span>
                                    <span class="text-slate-800">{{ $facturaPOS->deposito->nombre ?? 'Principal' }}</span>
                                </div>
                            </div>

                            <div class="text-right">
                                <div class="flex items-center justify-end space-x-1.5">
                                    <span class="font-bold text-slate-700">FECHA Y HORA:</span>
                                    <span class="font-mono font-semibold text-slate-900">{{ $facturaPOS->fecha_hora_emision_completa }}</span>
                                </div>
                                <div class="flex items-center justify-end space-x-1.5 mt-1">
                                    <span class="font-bold text-slate-700">TASA OFICIAL BCV:</span>
                                    <span class="font-mono font-bold text-slate-900">{{ number_format($facturaPOS->tasa_cambio, 2) }} Bs./USD</span>
                                </div>
                                <div class="flex items-center justify-end space-x-1.5 mt-1">
                                    <span class="font-bold text-amber-900">MESONERO / VENDEDOR:</span>
                                    <span class="text-amber-800 font-bold font-mono">{{ $facturaPOS->nombre_vendedor }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Datos del Cliente -->
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <span class="text-[10px] font-bold text-slate-500 uppercase block">Razón Social / Nombre:</span>
                                    <strong class="text-slate-900 text-xs block">{{ $facturaPOS->cliente->nombre_razon_social ?? 'CONSUMIDOR FINAL' }}</strong>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold text-slate-500 uppercase block">Cédula / RIF:</span>
                                    <strong class="text-slate-900 text-xs font-mono block">{{ $facturaPOS->cliente->numero_documento ?? 'V-99999999' }}</strong>
                                </div>
                                @if($facturaPOS->cliente?->telefono)
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-500 uppercase block">Teléfono:</span>
                                        <span class="text-slate-800 text-[11px] font-mono block">{{ $facturaPOS->cliente->telefono }}</span>
                                    </div>
                                @endif
                                <div class="{{ $facturaPOS->cliente?->telefono ? '' : 'col-span-2' }}">
                                    <span class="text-[10px] font-bold text-slate-500 uppercase block">Dirección Fiscal:</span>
                                    <span class="text-slate-700 text-[11px] block">{{ $facturaPOS->cliente->direccion ?? 'Ciudad' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Detalle de Renglones / Platos Facturados -->
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                                        <th class="p-2.5 text-center w-12">Cant.</th>
                                        <th class="p-2.5">Descripción de Plato / Producto</th>
                                        <th class="p-2.5 text-right w-24">Precio Unit.</th>
                                        <th class="p-2.5 text-right w-24">Total (Bs.)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($facturaPOS->detalles as $det)
                                        <tr class="hover:bg-slate-50">
                                            <td class="p-2.5 text-center font-mono font-bold">{{ $det->cantidad }}</td>
                                            <td class="p-2.5">
                                                <span class="font-bold text-slate-900 block">{{ $det->nombre_producto }}</span>
                                                @if($det->observaciones)
                                                    <span class="text-[10px] text-slate-500 italic block">{{ $det->observaciones }}</span>
                                                @endif
                                            </td>
                                            <td class="p-2.5 text-right font-mono">{{ number_format($det->precio_unitario, 2) }}</td>
                                            <td class="p-2.5 text-right font-mono font-bold">{{ number_format($det->subtotal, 2) }} Bs.</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Resumen y Totales Fiscales -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                            <!-- Métodos de Pago Aplicados -->
                            <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 space-y-1.5">
                                <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider block">Métodos de Pago Utilizados:</span>
                                @foreach($facturaPOS->pagos as $pago)
                                    <div class="flex justify-between items-center text-[11px] py-1 border-b border-slate-100 last:border-0">
                                        <div>
                                            <strong class="text-slate-800">{{ $pago->metodoPago?->nombre ?? 'Pago' }}</strong>
                                            @if($pago->referencia_operacion)
                                                <span class="text-[10px] text-slate-500 font-mono block">Ref: {{ $pago->referencia_operacion }}</span>
                                            @endif
                                        </div>
                                        <div class="text-right font-mono">
                                            <span class="font-bold text-slate-900 block">{{ number_format($pago->monto_equivalente_base, 2) }} Bs.</span>
                                            @if($pago->es_divisa)
                                                <span class="text-[10px] text-emerald-700 font-bold block">${{ number_format($pago->monto_en_moneda, 2) }} USD</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Totales de Factura -->
                            <div class="space-y-1.5 bg-slate-50 p-3 rounded-xl border border-slate-200 font-mono text-xs">
                                <div class="flex justify-between text-slate-600">
                                    <span>Base Imponible:</span>
                                    <span>{{ number_format($facturaPOS->monto_base_imponible, 2) }} Bs.</span>
                                </div>
                                <div class="flex justify-between text-slate-600">
                                    <span>Exento:</span>
                                    <span>{{ number_format($facturaPOS->monto_exento, 2) }} Bs.</span>
                                </div>
                                <div class="flex justify-between text-slate-600">
                                    <span>IVA ({{ number_format($facturaPOS->alicuota_iva, 2) }}%):</span>
                                    <span>{{ number_format($facturaPOS->monto_iva, 2) }} Bs.</span>
                                </div>
                                @if($facturaPOS->monto_igtf > 0)
                                    <div class="flex justify-between text-slate-600">
                                        <span>IGTF (3%):</span>
                                        <span>{{ number_format($facturaPOS->monto_igtf, 2) }} Bs.</span>
                                    </div>
                                @endif
                                <div class="flex justify-between text-sm font-black text-slate-900 pt-1.5 border-t border-slate-300">
                                    <span>TOTAL FACTURA (BS.):</span>
                                    <span class="text-base text-emerald-700">{{ number_format($facturaPOS->monto_total, 2) }} Bs.</span>
                                </div>
                                <div class="flex justify-between text-xs font-bold text-amber-700">
                                    <span>TOTAL FACTURA (USD):</span>
                                    <span>${{ number_format($facturaPOS->total_usd, 2) }} USD</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Footer modal impresión -->
                <div class="no-print bg-slate-100 px-6 py-3 flex justify-end border-t border-slate-200">
                    <button type="button" wire:click="cerrarModalFacturaEmitida" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs cursor-pointer">
                        Listo, Continuar en Salón
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================== -->
    <!-- MODAL 8: GESTIÓN DE SALÓN, ÁREAS Y MESAS       -->
    <!-- ============================================== -->
    @if($modalGestionSalonVisible)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5 animate-in fade-in duration-200">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-4xl overflow-hidden text-slate-900 flex flex-col max-h-[90vh]">
                
                <!-- Encabezado con Tabs -->
                <div class="bg-slate-900 text-white px-6 py-4 flex flex-wrap justify-between items-center gap-3">
                    <div class="flex items-center space-x-3">
                        <span class="text-2xl">⚙️</span>
                        <div>
                            <h3 class="text-base font-black">Gestión de Salón, Áreas y Mesas</h3>
                            <p class="text-xs text-slate-400">Incluir, configurar y eliminar mesas y áreas del restaurante</p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2">
                        <!-- Selector de Tab -->
                        <div class="flex bg-slate-800 p-1 rounded-xl text-xs font-bold">
                            <button type="button" 
                                    wire:click="$set('tabGestionSalon', 'mesas')" 
                                    class="px-4 py-1.5 rounded-lg transition {{ $tabGestionSalon === 'mesas' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                                🪑 Mesas ({{ count($todasLasMesas) }})
                            </button>
                            <button type="button" 
                                    wire:click="$set('tabGestionSalon', 'zonas')" 
                                    class="px-4 py-1.5 rounded-lg transition {{ $tabGestionSalon === 'zonas' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                                🏢 Áreas / Zonas ({{ count($todasLasZonas) }})
                            </button>
                        </div>

                        <button wire:click="cerrarGestionSalon" class="text-slate-400 hover:text-white text-2xl font-bold ml-2">&times;</button>
                    </div>
                </div>

                <div class="p-6 space-y-5 text-xs overflow-y-auto flex-1">
                    <!-- ======================================= -->
                    <!-- TAB 1: GESTIÓN DE MESAS                 -->
                    <!-- ======================================= -->
                    @if($tabGestionSalon === 'mesas')
                        <!-- Formulario de Creación / Edición de Mesa -->
                        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-3">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 flex items-center space-x-2">
                                <span>{{ $mesaEditandoId ? '✏️ Editar Mesa' : '➕ Incluir Nueva Mesa al Restaurante' }}</span>
                            </h4>

                            @if($mesaEditandoId)
                                <!-- Edición de Mesa -->
                                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Código / Nombre:</label>
                                        <input type="text" wire:model="mesaEditandoCodigo" placeholder="Ej: M-12" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Capacidad (Personas):</label>
                                        <input type="number" min="1" max="50" wire:model="mesaEditandoCapacidad" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Área / Zona:</label>
                                        <select wire:model="mesaEditandoZonaId" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold">
                                            @foreach($todasLasZonas as $z)
                                                <option value="{{ $z->id }}">{{ $z->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="flex items-end space-x-2">
                                        <button type="button" wire:click="guardarEdicionMesa" class="flex-1 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs cursor-pointer">
                                            Guardar
                                        </button>
                                        <button type="button" wire:click="cancelarEdicionMesa" class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                                            Cancelar
                                        </button>
                                    </div>
                                </div>
                            @else
                                <!-- Creación de Mesa -->
                                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Código / Nombre:</label>
                                        <input type="text" wire:model="nuevaMesaCodigo" placeholder="Ej: M-15 o VIP-1" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Capacidad (Personas):</label>
                                        <input type="number" min="1" max="50" wire:model="nuevaMesaCapacidad" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Área / Zona:</label>
                                        <select wire:model="nuevaMesaZonaId" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold">
                                            <option value="">Seleccione un Área...</option>
                                            @foreach($todasLasZonas as $z)
                                                <option value="{{ $z->id }}">{{ $z->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="flex items-end">
                                        <button type="button" wire:click="crearMesa" class="w-full py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs cursor-pointer shadow-md shadow-indigo-600/30">
                                            ➕ Agregar Mesa
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Tabla de Mesas Existentes -->
                        <div class="border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                                        <th class="p-3">Código</th>
                                        <th class="p-3">Área / Zona</th>
                                        <th class="p-3 text-center">Capacidad</th>
                                        <th class="p-3 text-center">Estado Actual</th>
                                        <th class="p-3 text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($todasLasMesas as $m)
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="p-3 font-black text-slate-900 font-mono text-sm">
                                                {{ $m->codigo_nombre }}
                                            </td>
                                            <td class="p-3 font-semibold text-slate-700">
                                                {{ $m->zona?->nombre ?? 'Sin Zona' }}
                                            </td>
                                            <td class="p-3 text-center font-bold text-slate-600">
                                                👥 {{ $m->capacidad }} personas
                                            </td>
                                            <td class="p-3 text-center">
                                                @if($m->estado === \App\Models\Mesa::ESTADO_LIBRE)
                                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Libre</span>
                                                @elseif($m->estado === \App\Models\Mesa::ESTADO_OCUPADA)
                                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Ocupada</span>
                                                @elseif($m->estado === \App\Models\Mesa::ESTADO_POR_COBRAR)
                                                    <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-bold">Por Cobrar</span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">{{ $m->estado }}</span>
                                                @endif
                                            </td>
                                            <td class="p-3 text-right space-x-1">
                                                <button type="button" 
                                                        wire:click="iniciarEdicionMesa({{ $m->id }})" 
                                                        class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg text-xs cursor-pointer">
                                                    ✏️ Editar
                                                </button>
                                                <button type="button" 
                                                        wire:click="eliminarMesa({{ $m->id }})"
                                                        wire:confirm="¿Seguro que deseas eliminar o retirar la mesa {{ $m->codigo_nombre }}?"
                                                        class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold rounded-lg text-xs cursor-pointer">
                                                    🗑️ Eliminar
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="p-8 text-center text-slate-400">
                                                No hay mesas registradas. Utilice el formulario superior para crear la primera mesa.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <!-- ======================================= -->
                    <!-- TAB 2: GESTIÓN DE ÁREAS / ZONAS         -->
                    <!-- ======================================= -->
                    @if($tabGestionSalon === 'zonas')
                        <!-- Formulario de Creación / Edición de Zona -->
                        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-3">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 flex items-center space-x-2">
                                <span>{{ $zonaEditandoId ? '✏️ Editar Área / Zona' : '➕ Crear Nueva Área / Zona del Restaurante' }}</span>
                            </h4>

                            @if($zonaEditandoId)
                                <!-- Edición de Zona -->
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nombre del Área:</label>
                                        <input type="text" wire:model="zonaEditandoNombre" placeholder="Ej: Terraza VIP, Barra, Patio" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold">
                                    </div>
                                    <div class="flex items-end space-x-2">
                                        <button type="button" wire:click="guardarEdicionZona" class="flex-1 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs cursor-pointer">
                                            Guardar
                                        </button>
                                        <button type="button" wire:click="cancelarEdicionZona" class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                                            Cancelar
                                        </button>
                                    </div>
                                </div>
                            @else
                                <!-- Creación de Zona -->
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nombre del Área / Zona:</label>
                                        <input type="text" wire:model="nuevaZonaNombre" placeholder="Ej: Terraza VIP, Balcón, Mezzanina, Jardín" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold">
                                    </div>
                                    <div class="flex items-end">
                                        <button type="button" wire:click="crearZona" class="w-full py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs cursor-pointer shadow-md shadow-indigo-600/30">
                                            ➕ Crear Área
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Tabla de Áreas Existentes -->
                        <div class="border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                                        <th class="p-3">Nombre del Área / Zona</th>
                                        <th class="p-3 text-center">Mesas Asociadas</th>
                                        <th class="p-3 text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($todasLasZonas as $z)
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="p-3 font-black text-slate-900 text-sm">
                                                🏢 {{ $z->nombre }}
                                            </td>
                                            <td class="p-3 text-center font-bold text-slate-600">
                                                {{ $z->mesas_count ?? $z->mesas()->count() }} mesas
                                            </td>
                                            <td class="p-3 text-right space-x-1">
                                                <button type="button" 
                                                        wire:click="iniciarEdicionZona({{ $z->id }})" 
                                                        class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg text-xs cursor-pointer">
                                                    ✏️ Editar
                                                </button>
                                                <button type="button" 
                                                        wire:click="eliminarZona({{ $z->id }})"
                                                        wire:confirm="¿Seguro que deseas eliminar el área '{{ $z->nombre }}'? (Solo se permite si no tiene mesas activas)"
                                                        class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold rounded-lg text-xs cursor-pointer">
                                                    🗑️ Eliminar
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="p-8 text-center text-slate-400">
                                                No hay áreas creadas aún. Utilice el formulario superior para añadir la primera zona.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <!-- Footer modal salon -->
                <div class="bg-slate-100 px-6 py-3 flex justify-end border-t border-slate-200">
                    <button type="button" wire:click="cerrarGestionSalon" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs cursor-pointer">
                        Cerrar y Volver al Salón
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================== -->
    <!-- MODAL 9: REGISTRO RÁPIDO DE CLIENTE            -->
    <!-- ============================================== -->
    @if($modalNuevoClienteVisible)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-200">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 p-6 w-full max-w-md space-y-4 text-xs text-slate-900">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <h3 class="text-sm font-black text-slate-900 flex items-center space-x-2">
                        <span>👤</span>
                        <span>Registro Rápido de Cliente</span>
                    </h3>
                    <button wire:click="$set('modalNuevoClienteVisible', false)" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <div class="space-y-3">
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tipo Doc:</label>
                            <select wire:model="nuevoClienteTipoDoc" class="w-full bg-white border border-slate-300 rounded-xl px-2 py-2 text-xs font-bold">
                                <option value="V">V - Venezolano</option>
                                <option value="J">J - Jurídico / Empresa</option>
                                <option value="E">E - Extranjero</option>
                                <option value="G">G - Gubernamental</option>
                            </select>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Cédula / RIF (Solo números):</label>
                            <input type="text" wire:model="nuevoClienteNumDoc" placeholder="Ej: 12345678" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono font-bold">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nombre Completo / Razón Social:</label>
                        <input type="text" wire:model="nuevoClienteNombre" placeholder="Ej: María Pérez o Inversiones XYZ" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Teléfono:</label>
                        <input type="text" wire:model="nuevoClienteTelefono" placeholder="Ej: 0414-1234567" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Dirección Fiscal:</label>
                        <input type="text" wire:model="nuevoClienteDireccion" placeholder="Ej: Calle Principal #12, Centro" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 flex justify-end space-x-2">
                    <button type="button" wire:click="$set('modalNuevoClienteVisible', false)" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold rounded-xl">
                        Cancelar
                    </button>
                    <button type="button" wire:click="crearClienteRapido" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-md shadow-emerald-600/30">
                        Guardar y Asignar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
