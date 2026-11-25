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
    <x-barra-lateral moduloActivo="traslados" />

    <!-- Área de Trabajo Principal -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <!-- Barra Superior -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div class="flex items-center space-x-3">
                <div class="p-2.5 bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 rounded-2xl text-xl">
                    🚚
                </div>
                <div>
                    <div class="flex items-center space-x-2">
                        <h1 class="text-lg font-black text-white">Traslados entre Depósitos</h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 font-mono">
                            Multisucursal • Kárdex
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">Guías de despacho, recepción atómica con bloqueo pesimista y reversión de stock</p>
                </div>
            </div>

            <div class="flex items-center space-x-3">
                <x-boton-glosario modulo="inventario" />
                <button type="button" 
                        wire:click="abrirModalCrear" 
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold transition flex items-center space-x-1.5 shadow-lg shadow-indigo-600/30 cursor-pointer">
                    <span>➕</span>
                    <span>Nuevo Traslado</span>
                </button>
            </div>
        </header>

        <!-- Contenido Principal -->
        <main class="flex-1 p-6 space-y-6">
            
            <!-- Barra de Filtros -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-4 shadow-xl grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Buscar Guía o Motivo:</label>
                    <input type="text" 
                           wire:model.live.debounce.300ms="busqueda"
                           placeholder="Guía, motivo, depósito..."
                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Estado:</label>
                    <select wire:model.live="estadoFiltro" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                        <option value="">Todos los Estados</option>
                        <option value="EN_TRANSITO">En Tránsito</option>
                        <option value="RECIBIDO">Recibido</option>
                        <option value="DISCREPANCIA">Discrepancia</option>
                        <option value="ANULADO">Anulado</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Depósito Origen:</label>
                    <select wire:model.live="depositoOrigenFiltro" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                        <option value="">Todos los Orígenes</option>
                        @foreach($depositosDisponibles as $dep)
                            <option value="{{ $dep->id }}">{{ $dep->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Depósito Destino:</label>
                    <select wire:model.live="depositoDestinoFiltro" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                        <option value="">Todos los Destinos</option>
                        @foreach($depositosDisponibles as $dep)
                            <option value="{{ $dep->id }}">{{ $dep->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Tabla de Traslados -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden flex flex-col">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-950/80 border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400 font-bold">
                            <tr>
                                <th class="py-3.5 px-4">N° Guía</th>
                                <th class="py-3.5 px-4">Fecha Despacho</th>
                                <th class="py-3.5 px-4">Origen ➔ Destino</th>
                                <th class="py-3.5 px-4">Despachado Por</th>
                                <th class="py-3.5 px-4 text-center">Ítems</th>
                                <th class="py-3.5 px-4 text-center">Estado</th>
                                <th class="py-3.5 px-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60 font-medium">
                            @forelse($traslados as $trf)
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="py-3 px-4 font-mono font-bold text-indigo-300">
                                        {{ $trf->numero_guia }}
                                    </td>
                                    <td class="py-3 px-4 font-mono text-slate-300 whitespace-nowrap">
                                        {{ $trf->fecha_despacho?->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center space-x-1.5 text-xs">
                                            <span class="text-slate-300 font-bold">{{ $trf->depositoOrigen?->nombre ?? 'N/A' }}</span>
                                            <span class="text-indigo-400">➔</span>
                                            <span class="text-emerald-300 font-bold">{{ $trf->depositoDestino?->nombre ?? 'N/A' }}</span>
                                        </div>
                                        @if($trf->motivo)
                                            <p class="text-[11px] text-slate-500 truncate max-w-xs">{{ $trf->motivo }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-slate-300">
                                        {{ $trf->usuarioDespacho?->nombre ?? 'Sistema' }}
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono font-bold text-slate-200">
                                        {{ $trf->detalles->count() }}
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @php
                                            $badgeClass = match($trf->estado) {
                                                'EN_TRANSITO' => 'bg-amber-500/20 text-amber-300 border-amber-500/30 animate-pulse',
                                                'RECIBIDO' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
                                                'DISCREPANCIA' => 'bg-purple-500/20 text-purple-300 border-purple-500/30',
                                                'ANULADO' => 'bg-rose-500/20 text-rose-300 border-rose-500/30',
                                                default => 'bg-slate-800 text-slate-300 border-slate-700',
                                            };
                                        @endphp
                                        <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-mono font-black uppercase border {{ $badgeClass }}">
                                            {{ $trf->estado }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <div class="flex items-center justify-center space-x-1.5">
                                            <button type="button" 
                                                    wire:click="verDetalle({{ $trf->id }})" 
                                                    class="p-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg text-xs font-bold transition cursor-pointer"
                                                    title="Ver Detalle de Guía">
                                                👁️
                                            </button>

                                            @if($trf->estado === 'EN_TRANSITO')
                                                <button type="button" 
                                                        wire:click="abrirModalRecepcion({{ $trf->id }})" 
                                                        class="px-2 py-1 bg-emerald-600/30 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/40 rounded-lg text-[11px] font-bold transition cursor-pointer flex items-center space-x-1"
                                                        title="Confirmar Recepción de Mercancía">
                                                    <span>📥</span>
                                                    <span>Recibir</span>
                                                </button>

                                                <button type="button" 
                                                        wire:click="anularTraslado({{ $trf->id }})"
                                                        wire:confirm="¿Está seguro de anular este traslado en tránsito? La mercancía será reintegrada de inmediato al depósito de origen."
                                                        class="px-2 py-1 bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/30 rounded-lg text-[11px] font-bold transition cursor-pointer"
                                                        title="Anular Traslado">
                                                    ✕
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-slate-500">
                                        <div class="flex flex-col items-center justify-center space-y-1">
                                            <span class="text-3xl">📭</span>
                                            <p class="font-bold text-slate-400">No se encontraron traslados de mercancía registrados</p>
                                            <p class="text-xs">Haga clic en "+ Nuevo Traslado" para emitir una nueva guía.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <div class="p-4 bg-slate-950/80 border-t border-slate-800">
                    {{ $traslados->links() }}
                </div>
            </div>

        </main>

        <!-- MODAL CREAR TRASLADO -->
        @if($mostrarModalCrear)
            <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
                 x-data
                 @keydown.window.escape="$wire.cerrarModalCrear()">
                <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                    <!-- Header -->
                    <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 border-b border-slate-800 flex items-center justify-between flex-shrink-0">
                        <div class="flex items-center space-x-3">
                            <span class="p-2.5 bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 rounded-2xl text-xl">🚚</span>
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                    Nuevo Despacho de Traslado entre Depósitos
                                </h3>
                                <p class="text-[11px] text-slate-400">Descuenta stock de origen y genera guía en tránsito</p>
                            </div>
                        </div>
                        <button type="button" wire:click="cerrarModalCrear" class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">&times;</button>
                    </div>

                    <!-- Formulario -->
                    <div class="p-6 overflow-y-auto flex-1 space-y-4 text-xs">
                        <!-- Selección de Depósitos -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 bg-slate-950/80 rounded-2xl border border-slate-800">
                            <div>
                                <label class="block font-bold text-amber-400 uppercase text-[11px] mb-1">Depósito Origen (Despacho):</label>
                                <select wire:model.live="depositoOrigenId" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                                    <option value="">Seleccione Origen...</option>
                                    @foreach($depositosDisponibles as $d)
                                        <option value="{{ $d->id }}">{{ $d->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('depositoOrigenId') <span class="text-rose-400 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block font-bold text-emerald-400 uppercase text-[11px] mb-1">Depósito Destino (Recepción):</label>
                                <select wire:model.live="depositoDestinoId" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                                    <option value="">Seleccione Destino...</option>
                                    @foreach($depositosDisponibles as $d)
                                        <option value="{{ $d->id }}">{{ $d->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('depositoDestinoId') <span class="text-rose-400 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block font-bold text-slate-400 uppercase text-[11px] mb-1">Motivo / Justificación del Traslado:</label>
                                <input type="text" wire:model="motivo" placeholder="Ej. Reabastecimiento de sucursal centro, transferencia de stock..." class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>

                        <!-- Selector Predictivo de Productos -->
                        <div class="p-4 bg-slate-950/80 rounded-2xl border border-slate-800 space-y-3">
                            <span class="font-black text-slate-300 uppercase tracking-wider text-[11px] block">
                                Agregar Producto a la Guía
                            </span>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                <div class="sm:col-span-7">
                                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Buscar Producto:</label>
                                    <input type="text" 
                                           wire:model.live.debounce.300ms="busquedaProducto" 
                                           placeholder="Nombre, código interno o barra..."
                                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">

                                    @if($productosBuscados->isNotEmpty())
                                        <div class="mt-1 max-h-36 overflow-y-auto bg-slate-900 border border-slate-700 rounded-xl divide-y divide-slate-800">
                                            @foreach($productosBuscados as $p)
                                                <button type="button" 
                                                        wire:click="$set('productoSeleccionadoId', {{ $p->id }}); $set('busquedaProducto', '{{ addslashes($p->nombre) }}')" 
                                                        class="w-full p-2 text-left hover:bg-indigo-950/60 text-xs flex justify-between items-center transition cursor-pointer">
                                                    <span class="font-bold text-white">{{ $p->nombre }}</span>
                                                    <span class="text-[10px] font-mono text-slate-400">#{{ $p->codigo_interno }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="sm:col-span-3">
                                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Cantidad a Trasladar:</label>
                                    <input type="number" step="0.01" min="0.01" wire:model="cantidadDespacho" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono font-bold text-amber-400 focus:ring-2 focus:ring-indigo-500">
                                </div>

                                <div class="sm:col-span-2">
                                    <button type="button" 
                                            wire:click="agregarProducto" 
                                            class="w-full py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer">
                                        <span>➕</span>
                                        <span>Agregar</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Lista de Ítems en la Guía -->
                        <div class="bg-slate-950/60 rounded-2xl border border-slate-800 overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-950 border-b border-slate-800 text-[10px] uppercase font-bold text-slate-400">
                                    <tr>
                                        <th class="py-2.5 px-3">Código</th>
                                        <th class="py-2.5 px-3">Producto</th>
                                        <th class="py-2.5 px-3 text-right">Disponible Origen</th>
                                        <th class="py-2.5 px-3 text-right">A Despachar</th>
                                        <th class="py-2.5 px-3 text-center">Quitar</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800/60 font-medium">
                                    @forelse($items as $i => $item)
                                        <tr class="hover:bg-slate-900/40">
                                            <td class="py-2 px-3 font-mono text-[11px] text-slate-400">{{ $item['codigo'] }}</td>
                                            <td class="py-2 px-3 font-bold text-white">{{ $item['nombre'] }}</td>
                                            <td class="py-2 px-3 font-mono text-right text-slate-300">{{ number_format($item['stock_disponible'], 2) }} {{ $item['unidad'] }}</td>
                                            <td class="py-2 px-3 font-mono font-bold text-right text-amber-400">{{ number_format($item['cantidad'], 2) }} {{ $item['unidad'] }}</td>
                                            <td class="py-2 px-3 text-center">
                                                <button type="button" wire:click="eliminarItem({{ $i }})" class="text-rose-400 hover:text-rose-300 font-bold p-1 cursor-pointer">&times;</button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-6 text-center text-slate-500 italic">
                                                No se han agregado productos a la guía de traslado todavía.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="px-6 py-4 bg-slate-950 border-t border-slate-800 flex items-center justify-between flex-shrink-0">
                        <span class="text-xs text-slate-400">Total ítems en guía: <strong class="text-white">{{ count($items) }}</strong></span>
                        <div class="flex items-center space-x-2">
                            <button type="button" wire:click="cerrarModalCrear" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl text-xs transition cursor-pointer">
                                Cancelar
                            </button>
                            <button type="button" 
                                    wire:click="despacharTraslado" 
                                    wire:loading.attr="disabled"
                                    class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-indigo-600/30 transition flex items-center space-x-1.5 cursor-pointer disabled:opacity-50">
                                <span wire:loading.remove wire:target="despacharTraslado">🚚 Despachar Traslado</span>
                                <span wire:loading wire:target="despacharTraslado">Procesando Despacho...</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- MODAL RECEPCIÓN DE TRASLADO -->
        @if($mostrarModalRecepcion && $trasladoParaRecibir)
            <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
                 x-data
                 @keydown.window.escape="$wire.cerrarModalRecepcion()">
                <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                    <!-- Header -->
                    <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-900 border-b border-slate-800 flex items-center justify-between flex-shrink-0">
                        <div class="flex items-center space-x-3">
                            <span class="p-2.5 bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 rounded-2xl text-xl">📥</span>
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                    Recepción de Traslado Guía #{{ $trasladoParaRecibir->numero_guia }}
                                </h3>
                                <p class="text-[11px] text-slate-400">
                                    Origen: {{ $trasladoParaRecibir->depositoOrigen?->nombre }} ➔ Destino: {{ $trasladoParaRecibir->depositoDestino?->nombre }}
                                </p>
                            </div>
                        </div>
                        <button type="button" wire:click="cerrarModalRecepcion" class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">&times;</button>
                    </div>

                    <!-- Contenido -->
                    <div class="p-6 overflow-y-auto flex-1 space-y-4 text-xs">
                        <p class="text-slate-300 text-xs">Verifique las cantidades recibidas físicamente en el depósito de destino:</p>

                        <div class="bg-slate-950 rounded-2xl border border-slate-800 overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-950 border-b border-slate-800 text-[10px] uppercase font-bold text-slate-400">
                                    <tr>
                                        <th class="py-2.5 px-3">Producto</th>
                                        <th class="py-2.5 px-3 text-right">Cant. Despachada</th>
                                        <th class="py-2.5 px-3 text-right w-40">Cant. Recibida Real</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800/60 font-medium">
                                    @foreach($trasladoParaRecibir->detalles as $det)
                                        <tr class="hover:bg-slate-900/40">
                                            <td class="py-2.5 px-3">
                                                <span class="font-bold text-white block">{{ $det->producto?->nombre }}</span>
                                                <span class="text-[10px] font-mono text-slate-400">#{{ $det->producto?->codigo_interno }}</span>
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-mono font-bold text-amber-400">
                                                {{ number_format($det->cantidad_despachada, 2) }} {{ $det->producto?->unidadMedida?->abreviatura ?? 'UND' }}
                                            </td>
                                            <td class="py-2.5 px-3 text-right">
                                                <input type="number" 
                                                       step="0.01" 
                                                       min="0"
                                                       wire:model="cantidadesRecibidas.{{ $det->id }}" 
                                                       class="w-28 bg-slate-900 border border-slate-700 rounded-xl px-2.5 py-1 text-xs font-mono font-bold text-emerald-400 text-right focus:ring-2 focus:ring-emerald-500">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-400 uppercase text-[11px] mb-1">Observaciones de Recepción / Discrepancias:</label>
                            <textarea wire:model="observacionesRecepcion" rows="2" placeholder="Notas sobre empaque, cajas abiertas, diferencias de cantidad..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-emerald-500"></textarea>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="px-6 py-4 bg-slate-950 border-t border-slate-800 flex items-center justify-end space-x-2 flex-shrink-0">
                        <button type="button" wire:click="cerrarModalRecepcion" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl text-xs transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="button" 
                                wire:click="confirmarRecepcion" 
                                wire:loading.attr="disabled"
                                class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-emerald-600/30 transition flex items-center space-x-1.5 cursor-pointer disabled:opacity-50">
                            <span wire:loading.remove wire:target="confirmarRecepcion">📥 Confirmar Recepción en Destino</span>
                            <span wire:loading wire:target="confirmarRecepcion">Registrando Kárdex...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <!-- MODAL DETALLE DE TRASLADO -->
        @if($mostrarModalDetalle && $trasladoSeleccionado)
            <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
                 x-data
                 @keydown.window.escape="$wire.cerrarModalDetalle()">
                <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-3xl overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                    <!-- Header -->
                    <div class="px-6 py-4 bg-slate-950 border-b border-slate-800 flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <span class="p-2.5 bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 rounded-2xl text-xl">📋</span>
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                    Detalle de Traslado • Guía #{{ $trasladoSeleccionado->numero_guia }}
                                </h3>
                                <p class="text-[11px] text-slate-400">Trazabilidad completa de despacho y recepción</p>
                            </div>
                        </div>
                        <button type="button" wire:click="cerrarModalDetalle" class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">&times;</button>
                    </div>

                    <div class="p-6 space-y-4 text-xs">
                        <!-- Metadatos -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-4 bg-slate-950 rounded-2xl border border-slate-800">
                            <div>
                                <span class="text-[10px] font-bold text-slate-500 uppercase block">Origen:</span>
                                <strong class="text-amber-400">{{ $trasladoSeleccionado->depositoOrigen?->nombre }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-slate-500 uppercase block">Destino:</span>
                                <strong class="text-emerald-400">{{ $trasladoSeleccionado->depositoDestino?->nombre }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-slate-500 uppercase block">Estado:</span>
                                <strong class="text-white">{{ $trasladoSeleccionado->estado }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-slate-500 uppercase block">Despachado:</span>
                                <span class="text-slate-300 font-mono">{{ $trasladoSeleccionado->fecha_despacho?->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>

                        <!-- Ítems -->
                        <div class="bg-slate-950 rounded-2xl border border-slate-800 overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-950 border-b border-slate-800 text-[10px] uppercase font-bold text-slate-400">
                                    <tr>
                                        <th class="py-2.5 px-3">Producto</th>
                                        <th class="py-2.5 px-3 text-right">Cant. Despachada</th>
                                        <th class="py-2.5 px-3 text-right">Cant. Recibida</th>
                                        <th class="py-2.5 px-3 text-right">Costo Unit.</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800/60 font-medium">
                                    @foreach($trasladoSeleccionado->detalles as $det)
                                        <tr>
                                            <td class="py-2 px-3 font-bold text-white">{{ $det->producto?->nombre }}</td>
                                            <td class="py-2 px-3 text-right font-mono text-amber-400">{{ number_format($det->cantidad_despachada, 2) }}</td>
                                            <td class="py-2 px-3 text-right font-mono text-emerald-400">{{ number_format($det->cantidad_recibida, 2) }}</td>
                                            <td class="py-2 px-3 text-right font-mono text-slate-300">{{ number_format($det->costo_unitario, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if($trasladoSeleccionado->observaciones_recepcion)
                            <div class="p-3 bg-slate-950 rounded-xl border border-slate-800 text-xs">
                                <span class="font-bold text-slate-400 block mb-0.5">Observaciones de Recepción:</span>
                                <p class="text-slate-300">{{ $trasladoSeleccionado->observaciones_recepcion }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="px-6 py-3.5 bg-slate-950 border-t border-slate-800 flex justify-end">
                        <button type="button" wire:click="cerrarModalDetalle" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs transition cursor-pointer">
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>
