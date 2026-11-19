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
        
        <!-- HEADER PRINCIPAL -->
        <header class="bg-slate-900 border-b border-slate-800 px-6 py-3.5 flex flex-wrap items-center justify-between gap-4 flex-shrink-0 z-20 shadow-md">
            <div class="flex items-center space-x-4">
                @if($modoVista === 'comanda')
                    <button type="button" 
                            wire:click="volverAlSalon" 
                            class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold flex items-center space-x-2 transition cursor-pointer">
                        <span>⬅</span>
                        <span>Volver al Salón</span>
                    </button>
                @endif

                <div>
                    <h1 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>🍽️</span>
                        <span>{{ $modoVista === 'salon' ? 'Control de Salón y Mapa de Mesas' : 'Comanda en Curso: ' . ($comandaActiva?->mesa?->codigo_nombre ?? '') }}</span>
                    </h1>
                    <p class="text-xs text-slate-400">
                        {{ $modoVista === 'salon' ? 'Gestión táctil de comandas, mesoneros y rotación de salón' : 'Rondas de cocina, modificadores de preparación y cierre a factura' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center space-x-3 text-xs">
                <!-- Tasa BCV -->
                <div class="px-3 py-1.5 bg-slate-950 border border-slate-800 rounded-xl font-mono text-xs">
                    <span class="text-slate-400">BCV:</span>
                    <strong class="text-emerald-400">{{ number_format($tasaActual, 2) }} Bs.</strong>
                </div>

                <a href="{{ route('cocina.monitor') }}" 
                   class="px-3.5 py-2 bg-amber-600/80 hover:bg-amber-600 text-white font-bold rounded-xl transition flex items-center space-x-1.5 shadow-md">
                    <span>👨‍🍳</span>
                    <span>Monitor Cocina (KDS)</span>
                </a>
            </div>
        </header>

        <!-- CONTENIDO DINÁMICO: SALÓN O COMANDA -->
        @if($modoVista === 'salon')
            <!-- VISTA 1: SALÓN Y MAPA DE MESAS -->
            <div class="flex-1 flex flex-col overflow-hidden p-6 space-y-5">
                
                <!-- Pestañas de Zona -->
                <div class="flex items-center space-x-2 border-b border-slate-800 pb-3 overflow-x-auto flex-shrink-0">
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
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $colores['badge'] }}">
                                        {{ $colores['label'] }}
                                    </span>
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
                    
                    <!-- Barra de Búsqueda y Categorías -->
                    <div class="p-4 border-b border-slate-800 space-y-3 flex-shrink-0 bg-slate-900/60">
                        <div class="relative">
                            <input type="text" 
                                   wire:model.live.debounce.200ms="busquedaPlato" 
                                   placeholder="🔍 Buscar plato, bebida o combo por nombre o código..." 
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-400 focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div class="flex items-center space-x-2 overflow-x-auto pb-1 text-xs">
                            <button type="button" 
                                    wire:click="$set('categoriaSeleccionadaId', null)" 
                                    class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition cursor-pointer {{ is_null($categoriaSeleccionadaId) ? 'bg-indigo-600 text-white' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
                                Todos
                            </button>
                            @foreach($categorias as $cat)
                                <button type="button" 
                                        wire:click="$set('categoriaSeleccionadaId', {{ $cat->id }})" 
                                        class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition cursor-pointer {{ $categoriaSeleccionadaId === $cat->id ? 'bg-indigo-600 text-white' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
                                    {{ $cat->nombre }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Cuadrícula de Platos -->
                    <div class="flex-1 p-4 overflow-y-auto">
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5">
                            @foreach($platosDisponibles as $plato)
                                <div wire:click="prepararAdicionPlato({{ $plato->id }})" 
                                     class="p-3 bg-slate-900 border border-slate-800 hover:border-indigo-500 rounded-2xl shadow-md hover:scale-102 transition cursor-pointer flex flex-col justify-between min-h-[130px] group">
                                    
                                    <div>
                                        <div class="flex items-start justify-between mb-1">
                                            <span class="px-2 py-0.5 rounded-md text-[9px] font-bold uppercase {{ $plato->tipo_producto === 'RECETA' ? 'bg-amber-950 text-amber-300 border border-amber-800' : 'bg-slate-800 text-slate-400' }}">
                                                {{ $plato->tipo_producto === 'RECETA' ? 'Cocina' : 'Barra' }}
                                            </span>
                                            <span class="text-[10px] text-slate-500 font-mono">{{ $plato->codigo_interno }}</span>
                                        </div>
                                        <h4 class="font-bold text-white text-xs leading-snug group-hover:text-indigo-300 transition line-clamp-2">
                                            {{ $plato->nombre }}
                                        </h4>
                                    </div>

                                    <div class="mt-2 pt-2 border-t border-slate-800/80 flex items-center justify-between font-mono">
                                        <div>
                                            <span class="text-xs font-black text-emerald-400">${{ number_format($plato->precio_venta_base, 2) }}</span>
                                            <span class="text-[10px] text-slate-400 block">{{ number_format($plato->precio_venta_base * $tasaActual, 2) }} Bs.</span>
                                        </div>
                                        <span class="p-1.5 bg-indigo-600/30 text-indigo-400 rounded-lg group-hover:bg-indigo-600 group-hover:text-white transition text-xs">
                                            +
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
                    <div class="p-4 bg-slate-950 border-b border-slate-800 flex items-center justify-between flex-shrink-0">
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="text-base font-black text-white">
                                    {{ $comandaActiva?->mesa?->codigo_nombre }}
                                </h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-950 text-indigo-300 border border-indigo-800">
                                    #{{ $comandaActiva?->numero_comanda }}
                                </span>
                            </div>
                            <span class="text-xs text-slate-400 block mt-0.5">
                                Mesonero: <strong>{{ $comandaActiva?->mesonero?->nombre ?? 'N/A' }}</strong> | {{ $comandaActiva?->comensales }} pers.
                            </span>
                        </div>

                        <button type="button" 
                                wire:click="abrirModalTraslado" 
                                class="p-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs transition cursor-pointer" 
                                title="Trasladar a otra mesa">
                            🔄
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
                                                <span class="px-1.5 py-0.5 rounded font-mono uppercase {{ $item->estado_preparacion === 'PENDIENTE' ? 'bg-amber-950 text-amber-300' : ($item->estado_preparacion === 'LISTO' ? 'bg-emerald-950 text-emerald-300' : 'bg-slate-800 text-slate-400') }}">
                                                    {{ $item->estado_preparacion }}
                                                </span>
                                                <span class="text-slate-400 font-mono">Ronda {{ $item->ronda }}</span>
                                            </div>
                                        </div>

                                        <div class="text-right font-mono flex-shrink-0">
                                            <span class="text-xs font-bold text-emerald-400 block">${{ number_format($item->subtotal_usd, 2) }}</span>
                                            <span class="text-[10px] text-slate-500 block">${{ number_format($item->precio_unitario_usd, 2) }} c/u</span>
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
                                                    class="text-[11px] text-rose-400 hover:text-rose-300 cursor-pointer">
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

                    <!-- Panel de Totales y Acciones Operativas -->
                    <div class="p-4 bg-slate-950 border-t border-slate-800 space-y-3 flex-shrink-0 text-xs">
                        
                        <!-- Resumen Financiero -->
                        <div class="space-y-1.5 font-mono">
                            <div class="flex justify-between text-slate-400">
                                <span>Subtotal Alimentos:</span>
                                <span>${{ number_format($comandaActiva?->subtotal_usd ?? 0, 2) }}</span>
                            </div>

                            <div class="flex items-center justify-between text-slate-400">
                                <label class="flex items-center space-x-1.5 cursor-pointer">
                                    <input type="checkbox" wire:model.live="incluirServicio" class="rounded bg-slate-900 border-slate-700 text-amber-500">
                                    <span>Servicio / Propina ({{ $porcentajeServicio }}%):</span>
                                </label>
                                <span class="text-amber-400">${{ number_format($comandaActiva?->monto_servicio_usd ?? 0, 2) }}</span>
                            </div>

                            <div class="flex justify-between text-sm font-black text-white pt-1.5 border-t border-slate-800">
                                <span>TOTAL A CANCELAR:</span>
                                <div class="text-right">
                                    <span class="text-emerald-400 block">${{ number_format($comandaActiva?->total_usd ?? 0, 2) }}</span>
                                    <span class="text-[11px] text-slate-400 block font-normal">{{ number_format(($comandaActiva?->total_usd ?? 0) * $tasaActual, 2) }} Bs.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Botonera de Acciones Táctiles -->
                        <div class="grid grid-cols-2 gap-2 pt-2">
                            <!-- Enviar a Cocina -->
                            <button type="button" 
                                    wire:click="enviarComandaACocina" 
                                    class="col-span-2 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg shadow-indigo-600/30 flex items-center justify-center space-x-2 transition cursor-pointer">
                                <span>👨‍🍳</span>
                                <span>ENVIAR A COCINA / BARRA</span>
                            </button>

                            <!-- Precuenta -->
                            <button type="button" 
                                    wire:click="emitirPrecuenta" 
                                    class="py-2 bg-slate-800 hover:bg-slate-700 text-amber-300 font-bold rounded-xl transition cursor-pointer flex items-center justify-center space-x-1.5">
                                <span>🧾</span>
                                <span>Precuenta</span>
                            </button>

                            <!-- Dividir Cuenta -->
                            <button type="button" 
                                    wire:click="abrirModalDividir" 
                                    class="py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl transition cursor-pointer flex items-center justify-center space-x-1.5">
                                <span>➗</span>
                                <span>Dividir</span>
                            </button>

                            <!-- Cobrar y Facturar -->
                            <button type="button" 
                                    wire:click="abrirModalCobro" 
                                    class="col-span-2 py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-black text-sm rounded-xl shadow-lg shadow-emerald-600/30 flex items-center justify-center space-x-2 transition cursor-pointer">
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
                        <span>Abrir Mesa: {{ Mesa::find($mesaSeleccionadaId)?->codigo_nombre }}</span>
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
                            @foreach(Usuario::where('activo', true)->orderBy('nombre')->get() as $u)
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
                        <strong class="text-white block text-xs">{{ Empresa::obtenerDatos()->nombre_razon_social }}</strong>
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
                            <span>Subtotal:</span>
                            <span>${{ number_format($comandaActiva?->subtotal_usd ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-amber-400">
                            <span>Servicio ({{ $porcentajeServicio }}%):</span>
                            <span>${{ number_format($comandaActiva?->monto_servicio_usd ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-xs font-bold text-white pt-1 border-t border-slate-800">
                            <span>TOTAL USD:</span>
                            <span>${{ number_format($comandaActiva?->total_usd ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-xs font-bold text-emerald-400">
                            <span>TOTAL BS (BCV):</span>
                            <span>{{ number_format(($comandaActiva?->total_usd ?? 0) * $tasaActual, 2) }} Bs.</span>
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
    <!-- MODAL 5: COBRO Y FACTURACIÓN FISCAL            -->
    <!-- ============================================== -->
    @if($modalCobroVisible)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-lg shadow-2xl space-y-4 text-xs">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div>
                        <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                            <span>💳</span>
                            <span>Cobro de Comanda y Facturación Fiscal</span>
                        </h3>
                        <span class="text-[11px] text-slate-400">Mesa: {{ $comandaActiva?->mesa?->codigo_nombre }} | Total: ${{ number_format($comandaActiva?->total_usd ?? 0, 2) }}</span>
                    </div>
                    <button wire:click="$set('modalCobroVisible', false)" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                </div>

                <!-- Desglose de Pago Multimoneda -->
                <div class="space-y-3">
                    <div class="grid grid-cols-2 gap-3 p-3 bg-slate-950 rounded-2xl border border-slate-800 font-mono text-center">
                        <div>
                            <span class="text-[11px] text-slate-400 block">Total en Divisa (USD):</span>
                            <span class="text-base font-black text-emerald-400">${{ number_format($comandaActiva?->total_usd ?? 0, 2) }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block">Total en Bolívares (BCV):</span>
                            <span class="text-base font-black text-white">{{ number_format(($comandaActiva?->total_usd ?? 0) * $tasaActual, 2) }} Bs.</span>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block font-semibold text-emerald-400 mb-1">Efectivo Divisas ($ USD):</label>
                                <input type="number" step="0.01" wire:model.live="montoDivisasUsd" 
                                       class="w-full bg-slate-950 border border-emerald-700/60 rounded-xl px-3 py-2 text-emerald-300 font-mono font-bold text-right">
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Efectivo Bolívares (Bs.):</label>
                                <input type="number" step="0.01" wire:model.live="montoEfectivoBs" 
                                       class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono font-bold text-right">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Pago Móvil (Bs.):</label>
                                <input type="number" step="0.01" wire:model.live="montoPagoMovilBs" 
                                       class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono font-bold text-right">
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Punto de Venta / Tarjeta (Bs.):</label>
                                <input type="number" step="0.01" wire:model.live="montoPuntoVentaBs" 
                                       class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono font-bold text-right">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Referencia Bancaria / Nota de Pago:</label>
                            <input type="text" wire:model="referenciaPago" placeholder="Últimos 4 dígitos o número de comprobante" 
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-white">
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-800 flex justify-end space-x-2">
                    <button type="button" wire:click="$set('modalCobroVisible', false)" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl">Cancelar</button>
                    <button type="button" wire:click="ejecutarCobroYFacturacion" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-lg shadow-emerald-600/30">Confirmar Cobro y Emitir Factura</button>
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
</div>
