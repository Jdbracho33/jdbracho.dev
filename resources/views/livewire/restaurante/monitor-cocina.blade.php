<div class="h-screen flex bg-slate-950 font-sans text-slate-100 overflow-hidden"
     wire:poll.5s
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
        <span>👨‍🍳</span>
        <span x-text="notificacion"></span>
    </div>

    <!-- Barra Lateral -->
    <x-barra-lateral moduloActivo="monitor_cocina" />

    <!-- Área Principal de Pantalla KDS -->
    <div class="flex-1 flex flex-col overflow-hidden">
        
        <!-- HEADER KDS -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-3.5 flex flex-wrap items-center justify-between gap-4 flex-shrink-0 z-20 shadow-md">
            <div class="flex items-center space-x-4">
                <a href="{{ route('pos.restaurante') }}" 
                   class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold flex items-center space-x-2 transition cursor-pointer">
                    <span>⬅</span>
                    <span>Salón & Mesas</span>
                </a>

                <div>
                    <h1 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>👨‍🍳</span>
                        <span>Monitor de Cocina y Despacho (KDS en Tiempo Real)</span>
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping inline-block"></span>
                    </h1>
                    <p class="text-xs text-slate-400">Despacho cronológico FIFO con semáforo de tiempo de espera y notas de preparación</p>
                </div>
            </div>

            <!-- Filtros de Estación -->
            <div class="flex items-center space-x-2 text-xs">
                <button type="button" 
                        wire:click="cambiarEstacion('TODAS')" 
                        class="px-3.5 py-2 rounded-xl font-bold transition cursor-pointer {{ $estacionFiltro === 'TODAS' ? 'bg-indigo-600 text-white shadow-lg' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                    Todas ({{ $comandasEnCocina->count() }})
                </button>

                <button type="button" 
                        wire:click="cambiarEstacion('COCINA')" 
                        class="px-3.5 py-2 rounded-xl font-bold transition cursor-pointer {{ $estacionFiltro === 'COCINA' ? 'bg-amber-600 text-white shadow-lg' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                    🍳 Cocina
                </button>

                <button type="button" 
                        wire:click="cambiarEstacion('BARRA')" 
                        class="px-3.5 py-2 rounded-xl font-bold transition cursor-pointer {{ $estacionFiltro === 'BARRA' ? 'bg-emerald-600 text-white shadow-lg' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                    🍹 Barra
                </button>
            </div>
        </header>

        <!-- PANEL DE TARJETAS DE PEDIDOS (KDS) -->
        <main class="flex-1 p-6 overflow-y-auto">
            @if($comandasEnCocina->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 items-start">
                    @foreach($comandasEnCocina as $cmd)
                        @php
                            $minutosEspera = $cmd->duracionEnMinutos();
                            // Alerta visual de tiempo de espera
                            $colorTimer = 'bg-emerald-950 text-emerald-300 border-emerald-700/80';
                            $bordeCard = 'border-slate-800';
                            if ($minutosEspera >= 20) {
                                $colorTimer = 'bg-rose-950 text-rose-300 border-rose-600 animate-pulse';
                                $bordeCard = 'border-rose-600/70 shadow-lg shadow-rose-950/40';
                            } elseif ($minutosEspera >= 10) {
                                $colorTimer = 'bg-amber-950 text-amber-300 border-amber-600';
                                $bordeCard = 'border-amber-600/70';
                            }

                            $detallesFiltrados = $cmd->detalles()
                                ->whereIn('estado_preparacion', [
                                    \App\Models\DetalleComanda::ESTADO_PENDIENTE,
                                    \App\Models\DetalleComanda::ESTADO_PREPARANDO,
                                ])
                                ->when($estacionFiltro !== 'TODAS', fn($q) => $q->where('estacion', $estacionFiltro))
                                ->get();
                        @endphp

                        <div class="bg-slate-900 border-2 {{ $bordeCard }} rounded-3xl p-4 shadow-xl space-y-3.5 flex flex-col justify-between transition">
                            
                            <!-- Cabecera de Tarjeta -->
                            <div class="border-b border-slate-800 pb-3 flex items-start justify-between">
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <h3 class="text-base font-black text-white">
                                            {{ $cmd->mesa->codigo_nombre }}
                                        </h3>
                                        <span class="text-xs text-slate-400 font-mono">
                                            ({{ $cmd->mesa->zona->nombre }})
                                        </span>
                                    </div>
                                    <span class="text-[11px] text-slate-400 block mt-0.5">
                                        Comanda #{{ $cmd->numero_comanda }} | Mesonero: <strong>{{ $cmd->mesonero?->nombre ?? 'N/A' }}</strong>
                                    </span>
                                </div>

                                <div class="text-right">
                                    <span class="px-2.5 py-1 rounded-xl text-xs font-mono font-black border {{ $colorTimer }}">
                                        ⏱ {{ $minutosEspera }}m
                                    </span>
                                </div>
                            </div>

                            <!-- Lista de Platos por Preparar -->
                            <div class="space-y-2.5 flex-1 min-h-[140px]">
                                @foreach($detallesFiltrados as $item)
                                    <div class="p-2.5 rounded-2xl border transition {{ $item->estado_preparacion === 'PREPARANDO' ? 'bg-amber-950/40 border-amber-800/80' : 'bg-slate-950/80 border-slate-800' }}">
                                        
                                        <div class="flex items-start justify-between">
                                            <div class="flex-1 pr-2">
                                                <div class="flex items-center space-x-2">
                                                    <span class="font-mono font-black text-base text-amber-400">
                                                        {{ (int)$item->cantidad }}x
                                                    </span>
                                                    <span class="font-bold text-xs text-white leading-snug">
                                                        {{ $item->producto->nombre }}
                                                    </span>
                                                </div>

                                                <!-- Notas de Preparación Destacadas -->
                                                @if($item->notas_cocina)
                                                    <div class="mt-1.5 p-1.5 bg-rose-950/80 border border-rose-800 text-rose-200 rounded-lg text-[11px] font-bold flex items-center space-x-1.5">
                                                        <span>⚠️</span>
                                                        <span>{{ $item->notas_cocina }}</span>
                                                    </div>
                                                @endif

                                                <div class="flex items-center space-x-2 mt-1.5 text-[10px] font-mono text-slate-400">
                                                    <span>Ronda {{ $item->ronda }}</span>
                                                    <span>•</span>
                                                    <span class="uppercase font-bold {{ $item->estacion === 'COCINA' ? 'text-amber-400' : 'text-emerald-400' }}">
                                                        {{ $item->estacion }}
                                                    </span>
                                                </div>
                                            </div>

                                            <!-- Botones Táctiles de Acción de 1 Toque -->
                                            <div class="flex flex-col space-y-1.5 items-end flex-shrink-0">
                                                @if($item->estado_preparacion === 'PENDIENTE')
                                                    <button type="button" 
                                                            wire:click="iniciarPreparacion({{ $item->id }})" 
                                                            class="px-3 py-1.5 bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs rounded-xl shadow-md transition cursor-pointer">
                                                        Iniciar
                                                    </button>
                                                @elseif($item->estado_preparacion === 'PREPARANDO')
                                                    <button type="button" 
                                                            wire:click="marcarListo({{ $item->id }})" 
                                                            class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl shadow-md transition cursor-pointer flex items-center space-x-1">
                                                        <span>✓</span>
                                                        <span>Listo</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Botonera de Tarjeta -->
                            <div class="pt-3 border-t border-slate-800 flex items-center justify-between gap-2 text-xs">
                                <button type="button" 
                                        wire:click="abrirTicketImpresion({{ $cmd->id }})" 
                                        class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl transition cursor-pointer flex items-center space-x-1.5"
                                        title="Imprimir ticket térmico">
                                    <span>🖨️</span>
                                    <span>Comanda</span>
                                </button>

                                <button type="button" 
                                        wire:click="marcarTodaComandaLista({{ $cmd->id }})" 
                                        class="flex-1 py-2 bg-emerald-700 hover:bg-emerald-600 text-white font-bold rounded-xl shadow-md transition cursor-pointer flex items-center justify-center space-x-1.5">
                                    <span>✓✓</span>
                                    <span>Marcar Todo Listo</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="h-full flex flex-col items-center justify-center text-center space-y-3 py-24">
                    <span class="text-6xl animate-bounce">👨‍🍳</span>
                    <h2 class="text-lg font-bold text-white">¡Cocina al día! Sin comandas pendientes</h2>
                    <p class="text-xs text-slate-400 max-w-sm">
                        Todas las órdenes de platos y bebidas han sido despachadas a sus respectivas mesas.
                    </p>
                </div>
            @endif
        </main>
    </div>

    <!-- ============================================== -->
    <!-- MODAL: VISTA DE IMPRESIÓN TÉRMICA (SIN PRECIOS) -->
    <!-- ============================================== -->
    @if($modalImpresionVisible && $comandaImpresion)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-sm shadow-2xl space-y-4 text-xs font-mono">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                        <span>🖨️</span>
                        <span>Ticket Térmico de Cocina ({{ $formatoTicket }})</span>
                    </h3>
                    <button wire:click="cerrarTicketImpresion" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                </div>

                <!-- Formato Ticket Térmico -->
                <div class="p-4 bg-slate-950 border border-slate-800 rounded-2xl text-[11px] space-y-3 text-slate-200">
                    <div class="text-center border-b border-dashed border-slate-700 pb-2">
                        <strong class="text-white block text-sm">*** COMANDA DE COCINA ***</strong>
                        <span class="text-base font-black text-amber-400 block mt-1">MESA: {{ $comandaImpresion->mesa->codigo_nombre }}</span>
                        <span class="text-slate-400 block">Comanda #{{ $comandaImpresion->numero_comanda }}</span>
                        <span class="text-slate-400 block">Mesonero: {{ $comandaImpresion->mesonero?->nombre }} | Hora: {{ now()->format('h:i A') }}</span>
                    </div>

                    <div class="space-y-2 border-b border-dashed border-slate-700 pb-2">
                        @foreach($comandaImpresion->detalles as $det)
                            @if($det->estado_preparacion !== 'ANULADO')
                                <div>
                                    <div class="flex justify-between font-bold text-white text-xs">
                                        <span>[{{ (int)$det->cantidad }}] {{ $det->producto->nombre }}</span>
                                        <span class="text-[10px] text-slate-400">R{{ $det->ronda }}</span>
                                    </div>
                                    @if($det->notas_cocina)
                                        <span class="text-rose-400 font-bold block text-[11px] pl-4">
                                            >> NOTA: {{ $det->notas_cocina }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <div class="text-center text-[10px] text-slate-500 pt-1">
                        Orden de preparación sin valores monetarios
                    </div>
                </div>

                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" wire:click="cerrarTicketImpresion" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl font-bold">Cerrar</button>
                    <button type="button" onclick="window.print()" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg">Imprimir Ticket</button>
                </div>
            </div>
        </div>
    @endif
</div>
