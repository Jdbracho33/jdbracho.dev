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
    <x-barra-lateral moduloActivo="tomas_inventario" />

    <!-- Área de Trabajo Principal -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <!-- Barra Superior -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div class="flex items-center space-x-3">
                <div class="p-2.5 bg-sky-500/20 text-sky-400 border border-sky-500/30 rounded-2xl text-xl">
                    📋
                </div>
                <div>
                    <div class="flex items-center space-x-2">
                        <h1 class="text-lg font-black text-white">Tomas de Inventario Físico</h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-500/20 text-sky-300 border border-sky-500/30 font-mono">
                            Conteo Cíclico • Ajustes Kárdex
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">Auditoría de existencias físicas, conteos a ciegas, acta de discrepancias y calibración contable</p>
                </div>
            </div>

            <div class="flex items-center space-x-3">
                <x-boton-glosario modulo="inventario" />
                @if(!$tomaActiva)
                    <button type="button" 
                            wire:click="abrirModalIniciar" 
                            class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold transition flex items-center space-x-1.5 shadow-lg shadow-sky-600/30 cursor-pointer">
                        <span>➕</span>
                        <span>Iniciar Toma Física</span>
                    </button>
                @else
                    <button type="button" 
                            wire:click="volverALista" 
                            class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 cursor-pointer">
                        <span>⬅</span>
                        <span>Volver a la Lista</span>
                    </button>
                    @if($tomaActiva->estado === 'EN_PROCESO')
                        <button type="button" 
                                wire:click="abrirModalAjustar" 
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold transition flex items-center space-x-1.5 shadow-lg shadow-emerald-600/30 cursor-pointer">
                            <span>⚖️</span>
                            <span>Cerrar y Aplicar Ajustes</span>
                        </button>
                    @endif
                @endif
            </div>
        </header>

        <!-- Contenido Principal -->
        <main class="flex-1 p-6 space-y-6">

            @if($tomaActiva)
                <!-- ======================================================== -->
                <!-- VISTA DE HOJA DE TRABAJO DE LA TOMA ACTIVA -->
                <!-- ======================================================== -->

                <!-- Resumen de Métricas de la Toma -->
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                    <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block mb-1">Código Toma:</span>
                        <strong class="text-sm font-mono text-sky-400 block">{{ $tomaActiva->codigo_conteo }}</strong>
                        <span class="text-[10px] text-slate-500">{{ $tomaActiva->deposito?->nombre }}</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block mb-1">Estado:</span>
                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-mono font-black uppercase {{ $tomaActiva->estado === 'EN_PROCESO' ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30 animate-pulse' : ($tomaActiva->estado === 'AJUSTADO' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border border-rose-500/30') }}">
                            {{ $tomaActiva->estado }}
                        </span>
                        <span class="text-[10px] text-slate-500 block mt-1">{{ $tomaActiva->fecha_inicio?->format('d/m/Y H:i') }}</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800 text-center">
                        <span class="text-[10px] text-emerald-400 uppercase font-bold block mb-1">Sobrantes (+)</span>
                        <strong class="text-xl font-mono text-emerald-300">{{ $totalSobrante }}</strong>
                        <span class="text-[10px] text-slate-500 block">Productos</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800 text-center">
                        <span class="text-[10px] text-rose-400 uppercase font-bold block mb-1">Faltantes (-)</span>
                        <strong class="text-xl font-mono text-rose-300">{{ $totalFaltante }}</strong>
                        <span class="text-[10px] text-slate-500 block">Productos</span>
                    </div>

                    <div class="col-span-2 sm:col-span-1 p-4 rounded-2xl bg-slate-900 border border-slate-800 text-center">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block mb-1">Impacto Financiero:</span>
                        <strong class="text-sm font-mono {{ $impactoNeto >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ number_format($impactoNeto, 2) }} Bs.
                        </strong>
                        <span class="text-[10px] text-slate-500 block">Neto en CPP</span>
                    </div>
                </div>

                <!-- Buscador de Producto en Hoja de Trabajo -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-4 shadow-xl flex items-center justify-between gap-4 text-xs">
                    <div class="flex-1 max-w-md">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busquedaProductoDetalle"
                               placeholder="Buscar producto por nombre o código en la toma..."
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-sky-500">
                    </div>

                    @if($esConteoACiegas)
                        <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 flex items-center space-x-1">
                            <span>🙈</span>
                            <span>Modalidad: Conteo a Ciegas (Stock Teórico Oculto)</span>
                        </span>
                    @endif
                </div>

                <!-- Tabla de Conteo Físico -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden flex flex-col">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-950/80 border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400 font-bold">
                                <tr>
                                    <th class="py-3.5 px-4">Producto</th>
                                    <th class="py-3.5 px-4 text-right">Stock Teórico</th>
                                    <th class="py-3.5 px-4 text-right w-40">Conteo Físico Real</th>
                                    <th class="py-3.5 px-4 text-right">Diferencia</th>
                                    <th class="py-3.5 px-4 text-right">Costo CPP</th>
                                    <th class="py-3.5 px-4 text-right">Impacto Financiero</th>
                                    <th class="py-3.5 px-4 text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 font-medium">
                                @forelse($detalles as $det)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4">
                                            <span class="font-bold text-white block">{{ $det->producto?->nombre }}</span>
                                            <span class="text-[10px] font-mono text-slate-400">#{{ $det->producto?->codigo_interno ?: $det->producto?->codigo_barras }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono">
                                            @if($esConteoACiegas && $tomaActiva->estado === 'EN_PROCESO')
                                                <span class="text-slate-600 font-bold tracking-widest text-[11px]">••••</span>
                                            @else
                                                <span class="text-slate-300">{{ number_format($det->stock_teorico, 2) }} {{ $det->producto?->unidadMedida?->abreviatura ?? 'UND' }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            @if($tomaActiva->estado === 'EN_PROCESO')
                                                <input type="number" 
                                                       step="0.01" 
                                                       min="0"
                                                       wire:model="conteoEnEdicion.{{ $det->id }}"
                                                       wire:keydown.enter="guardarConteoItem({{ $det->id }})"
                                                       class="w-28 bg-slate-950 border border-slate-700 rounded-xl px-2.5 py-1 text-xs font-mono font-bold text-sky-400 text-right focus:ring-2 focus:ring-sky-500">
                                            @else
                                                <span class="font-mono font-bold text-white">{{ number_format($det->conteo_fisico, 2) }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-black">
                                            @if($det->diferencia > 0)
                                                <span class="text-emerald-400">+{{ number_format($det->diferencia, 2) }}</span>
                                            @elseif($det->diferencia < 0)
                                                <span class="text-rose-400">{{ number_format($det->diferencia, 2) }}</span>
                                            @else
                                                <span class="text-slate-500">0.00</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-slate-400 text-[11px]">
                                            {{ number_format($det->costo_unitario, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-bold">
                                            @if($det->impacto_financiero > 0)
                                                <span class="text-emerald-400">+{{ number_format($det->impacto_financiero, 2) }} Bs.</span>
                                            @elseif($det->impacto_financiero < 0)
                                                <span class="text-rose-400">{{ number_format($det->impacto_financiero, 2) }} Bs.</span>
                                            @else
                                                <span class="text-slate-500">0.00 Bs.</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            @if($tomaActiva->estado === 'EN_PROCESO')
                                                <button type="button" 
                                                        wire:click="guardarConteoItem({{ $det->id }})" 
                                                        class="p-1.5 bg-sky-600/30 hover:bg-sky-600 text-sky-300 hover:text-white rounded-lg text-xs font-bold transition cursor-pointer"
                                                        title="Guardar Conteo">
                                                    💾
                                                </button>
                                            @else
                                                <span class="text-slate-600">✓</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-12 text-center text-slate-500">
                                            No se encontraron productos en esta toma de inventario con el filtro actual.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación -->
                    <div class="p-4 bg-slate-950/80 border-t border-slate-800">
                        {{ $detalles->links() }}
                    </div>
                </div>

            @else
                <!-- ======================================================== -->
                <!-- VISTA DE LISTA GENERAL DE TOMAS DE INVENTARIO -->
                <!-- ======================================================== -->

                <!-- Barra de Filtros -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-4 shadow-xl grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Buscar Código o Descripción:</label>
                        <input type="text" 
                               wire:model.live.debounce.300ms="busqueda"
                               placeholder="Código toma, descripción, depósito..."
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-sky-500">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Estado:</label>
                        <select wire:model.live="estadoFiltro" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-sky-500 cursor-pointer">
                            <option value="">Todos los Estados</option>
                            <option value="EN_PROCESO">En Proceso</option>
                            <option value="AJUSTADO">Ajustado</option>
                            <option value="CANCELADO">Cancelado</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Depósito Auditado:</label>
                        <select wire:model.live="depositoFiltro" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-sky-500 cursor-pointer">
                            <option value="">Todos los Depósitos</option>
                            @foreach($depositosDisponibles as $dep)
                                <option value="{{ $dep->id }}">{{ $dep->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Tabla de Tomas -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden flex flex-col">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-950/80 border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400 font-bold">
                                <tr>
                                    <th class="py-3.5 px-4">Código Toma</th>
                                    <th class="py-3.5 px-4">Fecha Inicio</th>
                                    <th class="py-3.5 px-4">Depósito</th>
                                    <th class="py-3.5 px-4">Descripción / Motivo</th>
                                    <th class="py-3.5 px-4">Responsable</th>
                                    <th class="py-3.5 px-4 text-center">Estado</th>
                                    <th class="py-3.5 px-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 font-medium">
                                @forelse($tomas as $toma)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono font-bold text-sky-400">
                                            {{ $toma->codigo_conteo }}
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-300 whitespace-nowrap">
                                            {{ $toma->fecha_inicio?->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="py-3 px-4 font-bold text-slate-200">
                                            {{ $toma->deposito?->nombre ?? 'N/A' }}
                                        </td>
                                        <td class="py-3 px-4 text-slate-300">
                                            <span>{{ $toma->descripcion }}</span>
                                            @if(str_contains((string)$toma->observaciones, 'Conteo a Ciegas'))
                                                <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-mono bg-amber-500/20 text-amber-300 border border-amber-500/30 ml-1">Ciegas</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-slate-400">
                                            {{ $toma->usuario?->nombre ?? 'Sistema' }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            @php
                                                $pillColor = match($toma->estado) {
                                                    'EN_PROCESO' => 'bg-amber-500/20 text-amber-300 border-amber-500/30 animate-pulse',
                                                    'AJUSTADO' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
                                                    'CANCELADO' => 'bg-rose-500/20 text-rose-300 border-rose-500/30',
                                                    default => 'bg-slate-800 text-slate-300 border-slate-700',
                                                };
                                            @endphp
                                            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-mono font-black uppercase border {{ $pillColor }}">
                                                {{ $toma->estado }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <div class="flex items-center justify-center space-x-1.5">
                                                <button type="button" 
                                                        wire:click="seleccionarToma({{ $toma->id }})" 
                                                        class="px-2.5 py-1 bg-sky-600/30 hover:bg-sky-600 text-sky-300 hover:text-white border border-sky-500/40 rounded-lg text-[11px] font-bold transition cursor-pointer flex items-center space-x-1"
                                                        title="Abrir Hoja de Conteo">
                                                    <span>📝</span>
                                                    <span>{{ $toma->estado === 'EN_PROCESO' ? 'Contar' : 'Ver' }}</span>
                                                </button>

                                                @if($toma->estado === 'EN_PROCESO')
                                                    <button type="button" 
                                                            wire:click="cancelarToma({{ $toma->id }})"
                                                            wire:confirm="¿Desea cancelar esta toma de inventario? Ningún ajuste será aplicado."
                                                            class="px-2 py-1 bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/30 rounded-lg text-[11px] font-bold transition cursor-pointer"
                                                            title="Cancelar Toma">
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
                                                <p class="font-bold text-slate-400">No se encontraron tomas de inventario registradas</p>
                                                <p class="text-xs">Haga clic en "+ Iniciar Toma Física" para crear una nueva auditoría.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación -->
                    @if($tomas)
                        <div class="p-4 bg-slate-950/80 border-t border-slate-800">
                            {{ $tomas->links() }}
                        </div>
                    @endif
                </div>
            @endif

        </main>

        <!-- MODAL INICIAR NUEVA TOMA DE INVENTARIO -->
        @if($mostrarModalIniciar)
            <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
                 x-data
                 @keydown.window.escape="$wire.cerrarModalIniciar()">
                <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-xl overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                    <!-- Header -->
                    <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-sky-950 to-slate-900 border-b border-slate-800 flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <span class="p-2.5 bg-sky-500/20 text-sky-300 border border-sky-500/30 rounded-2xl text-xl">📋</span>
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                    Iniciar Nueva Toma Física de Inventario
                                </h3>
                                <p class="text-[11px] text-slate-400">Captura de existencias físicas para ajuste de discrepancias</p>
                            </div>
                        </div>
                        <button type="button" wire:click="cerrarModalIniciar" class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">&times;</button>
                    </div>

                    <div class="p-6 space-y-4 text-xs">
                        <div>
                            <label class="block font-bold text-slate-300 uppercase text-[11px] mb-1">Depósito a Auditar:</label>
                            <select wire:model="nuevoDepositoId" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-sky-500 cursor-pointer">
                                @foreach($depositosDisponibles as $d)
                                    <option value="{{ $d->id }}">{{ $d->nombre }}</option>
                                @endforeach
                            </select>
                            @error('nuevoDepositoId') <span class="text-rose-400 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-bold text-slate-300 uppercase text-[11px] mb-1">Descripción / Título de la Toma:</label>
                            <input type="text" wire:model="nuevaDescripcion" placeholder="Ej. Conteo cíclico fin de mes, auditoría fiscal..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-sky-500">
                            @error('nuevaDescripcion') <span class="text-rose-400 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-bold text-slate-300 uppercase text-[11px] mb-1">Notas u Observaciones Iniciales:</label>
                            <textarea wire:model="nuevasObservaciones" rows="2" placeholder="Observaciones de equipo auditor, turnos..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-sky-500"></textarea>
                        </div>

                        <!-- Checkbox Conteo a Ciegas -->
                        <div class="p-3.5 bg-slate-950 rounded-xl border border-amber-900/40">
                            <label class="flex items-start space-x-2.5 cursor-pointer">
                                <input type="checkbox" wire:model="conteoACiegas" class="rounded border-slate-700 text-sky-500 bg-slate-900 mt-0.5">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-white block">Modalidad de "Conteo a Ciegas"</span>
                                    <p class="text-[11px] text-slate-400 leading-relaxed">
                                        Oculta el stock teórico a los operadores durante la captura física. Evita sesgos y garantiza una auditoría 100% fidedigna.
                                    </p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-950 border-t border-slate-800 flex justify-end space-x-2">
                        <button type="button" wire:click="cerrarModalIniciar" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl text-xs transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="button" 
                                wire:click="iniciarToma" 
                                class="px-5 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-sky-600/30 transition flex items-center space-x-1.5 cursor-pointer">
                            <span>🚀</span>
                            <span>Iniciar Auditoría</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <!-- MODAL CONFIRMACIÓN Y CIERRE DE AJUSTES -->
        @if($mostrarModalAjustar)
            <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
                 x-data
                 @keydown.window.escape="$wire.cerrarModalAjustar()">
                <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                    <!-- Header -->
                    <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-900 border-b border-slate-800 flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <span class="p-2.5 bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 rounded-2xl text-xl">⚖️</span>
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                    Cerrar Toma y Aplicar Ajustes en Kárdex
                                </h3>
                                <p class="text-[11px] text-slate-400">Actualiza existencias reales y asienta movimientos</p>
                            </div>
                        </div>
                        <button type="button" wire:click="cerrarModalAjustar" class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">&times;</button>
                    </div>

                    <div class="p-6 space-y-4 text-xs">
                        <div class="p-3 bg-amber-500/10 border border-amber-500/20 rounded-xl text-amber-300 text-xs space-y-1">
                            <strong class="font-bold block">Aviso Importante:</strong>
                            <p>Esta acción validará el período fiscal abierto, generará movimientos de ENTRADA por sobrantes y SALIDA por faltantes en Kárdex, e igualará las existencias de 'inventario_depositos' con los conteos físicos registrados.</p>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-300 uppercase text-[11px] mb-1">Motivo Contable / Justificación:</label>
                            <input type="text" wire:model="motivoAjuste" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-950 border-t border-slate-800 flex justify-end space-x-2">
                        <button type="button" wire:click="cerrarModalAjustar" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl text-xs transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="button" 
                                wire:click="aplicarAjustes" 
                                wire:loading.attr="disabled"
                                class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-emerald-600/30 transition flex items-center space-x-1.5 cursor-pointer disabled:opacity-50">
                            <span wire:loading.remove wire:target="aplicarAjustes">✓ Confirmar y Aplicar Ajustes</span>
                            <span wire:loading wire:target="aplicarAjustes">Asentando en Kárdex...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>
