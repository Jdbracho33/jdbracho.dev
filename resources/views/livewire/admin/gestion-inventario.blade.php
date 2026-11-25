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
        <span>⚡</span>
        <span x-text="notificacion"></span>
    </div>

    <!-- Barra Lateral -->
    <x-barra-lateral moduloActivo="inventario" />

    <!-- Área de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>📦</span>
                    <span>Control de Inventario, Depósitos y Historial</span>
                </h1>
                <p class="text-xs text-slate-400">Existencias físicas por almacén, transferencias y trazabilidad de mercancía</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- ¿Qué significa cada término? (Glosario Inventario & Almacén) -->
                <x-boton-glosario modulo="inventario" />

                <button type="button" 
                        wire:click="abrirModalMovimiento"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-indigo-600/30 transition">
                    <span>⚡</span>
                    <span>REGISTRAR MOVIMIENTO / TRASLADO</span>
                </button>
            </div>
        </header>

        <main class="p-6 space-y-6">
            
            <!-- Barra de Pestañas del Módulo -->
            <div class="flex items-center space-x-2 border-b border-slate-800 pb-3">
                <button type="button" 
                        wire:click="cambiarPestana('existencias')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'existencias' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>📦</span>
                    <span>Existencias en Depósitos</span>
                </button>
                <button type="button" 
                        wire:click="cambiarPestana('kardex')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'kardex' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>📜</span>
                    <span>Kárdex por Producto</span>
                </button>
                <button type="button" 
                        wire:click="cambiarPestana('auditoria')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'auditoria' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>📋</span>
                    <span>Toma Física / Auditoría</span>
                </button>
            </div>

            @if($pestanaActiva === 'existencias')
            <!-- Selector de Depósito y Filtro de Búsqueda -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col md:flex-row items-center justify-between gap-4 shadow-sm">
                <div class="flex-1 w-full flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <div class="flex items-center space-x-2 bg-slate-950 px-3 py-1.5 rounded-xl border border-slate-800">
                        <span class="text-xs text-slate-400 font-bold uppercase">Depósito:</span>
                        <select wire:model.live="depositoSeleccionadoId" class="bg-transparent text-xs font-bold text-emerald-400 focus:outline-none cursor-pointer">
                            @foreach($depositos as $dep)
                                <option value="{{ $dep->id }}" class="bg-slate-900 text-white">{{ $dep->codigo }} - {{ $dep->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <input type="text" 
                           wire:model.live.debounce.300ms="busqueda"
                           placeholder="Buscar producto por nombre o código en este depósito..."
                           class="flex-1 bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="text-xs text-slate-400">
                    Artículos en este depósito: <strong class="text-white">{{ $existencias->total() }}</strong>
                </div>
            </div>

            <!-- Tabla de Existencias en el Depósito Seleccionado -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-x-auto shadow-xl">
                <table class="w-full min-w-[750px] text-left border-collapse text-xs">
                    <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase font-semibold">
                        <tr>
                            <th class="py-3 px-4">Producto</th>
                            <th class="py-3 px-4">Categoría</th>
                            <th class="py-3 px-4 text-center">
                                <div class="inline-flex items-center space-x-1">
                                    <span>Cómo se Vende</span>
                                    <button type="button" @click="$dispatch('abrir-glosario', { termino: 'unidad_medida', modulo: 'productos' })" class="text-indigo-400 hover:text-white cursor-pointer" title="¿Qué significa Cómo se Vende?">🔍</button>
                                </div>
                            </th>
                            <th class="py-3 px-4 text-right">
                                <div class="inline-flex items-center justify-end space-x-1">
                                    <span>Precio Compra (Costo)</span>
                                    <button type="button" @click="$dispatch('abrir-glosario', { termino: 'costo_cpp', modulo: 'inventario' })" class="text-indigo-400 hover:text-white cursor-pointer" title="¿Qué significa Precio Compra / Costo CPP?">🔍</button>
                                </div>
                            </th>
                            <th class="py-3 px-4 text-right">
                                <div class="inline-flex items-center justify-end space-x-1">
                                    <span>Precio de Venta</span>
                                    <button type="button" @click="$dispatch('abrir-glosario', { termino: 'margen_comercial', modulo: 'productos' })" class="text-indigo-400 hover:text-white cursor-pointer" title="¿Qué significa Precio de Venta?">🔍</button>
                                </div>
                            </th>
                            <th class="py-3 px-4 text-center">
                                <div class="inline-flex items-center space-x-1">
                                    <span>Cantidad Disponible</span>
                                    <button type="button" @click="$dispatch('abrir-glosario', { termino: 'stock_disponible', modulo: 'inventario' })" class="text-indigo-400 hover:text-white cursor-pointer" title="¿Qué significa Cantidad Disponible?">🔍</button>
                                </div>
                            </th>
                            <th class="py-3 px-4 text-center">Estado</th>
                            <th class="py-3 px-4 text-center">Reposición</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse($existencias as $ex)
                            @php $prod = $ex->producto; @endphp
                            <tr class="hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4">
                                    <strong class="text-white block">{{ $prod->nombre }}</strong>
                                    <span class="text-[10px] text-slate-400 font-mono">Cód: {{ $prod->codigo_interno }}</span>
                                </td>
                                <td class="py-3 px-4 text-indigo-400">{{ $prod->categoria->nombre ?? 'N/A' }}</td>
                                <td class="py-3 px-4 text-center font-mono">{{ $prod->unidadMedida->abreviatura ?? 'UND' }}</td>
                                <td class="py-3 px-4 text-right font-mono text-slate-400">${{ number_format($prod->costo_promedio, 2) }}</td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-amber-400">${{ number_format($prod->precio_venta_base, 2) }}</td>
                                <td class="py-3 px-4 text-center font-bold text-sm text-white">
                                    {{ $ex->cantidad_disponible }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($ex->cantidad_disponible <= 0)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-950 text-rose-300 border border-rose-800">AGOTADO</span>
                                    @elseif($ex->cantidad_disponible <= $prod->stock_minimo)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-950 text-amber-300 border border-amber-800 animate-pulse">STOCK BAJO</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-950 text-emerald-300 border border-emerald-800">ÓPTIMO</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="flex items-center justify-center space-x-1.5">
                                        <button type="button" 
                                                wire:click="consultarStockMultisucursal({{ $prod->id }})"
                                                class="px-2 py-1 bg-indigo-950/80 hover:bg-indigo-800 text-indigo-300 hover:text-white rounded-lg text-[11px] font-bold border border-indigo-700 transition flex items-center space-x-1 cursor-pointer shadow-sm"
                                                title="Consultar existencias de este producto en toda la red de sucursales">
                                            <span>🏢</span>
                                            <span>Sucursales</span>
                                        </button>
                                        <button type="button" 
                                                wire:click="abrirCalculadoraStock({{ $prod->id }})"
                                                class="px-2.5 py-1 bg-emerald-600/20 hover:bg-emerald-600 text-emerald-300 hover:text-white rounded-lg text-[11px] font-bold border border-emerald-500/30 transition flex items-center justify-center space-x-1 cursor-pointer shadow-sm">
                                            <span>🧮</span>
                                            <span>+ Sumar Stock</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-500">
                                    No hay existencias registradas con este filtro.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                    {{ $existencias->links() }}
                </div>
            </div>

            <!-- HISTÓRICO DE KÁRDEX / ÚLTIMOS MOVIMIENTOS -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg space-y-4">
                <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                    <span>📜</span>
                    <span>Trazabilidad de Movimientos Físicos (Kárdex Reciente)</span>
                </h3>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-left text-xs border-collapse">
                        <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                            <tr>
                                <th class="py-2.5 px-4">Correlativo</th>
                                <th class="py-2.5 px-4 text-center">Tipo</th>
                                <th class="py-2.5 px-4">Depósito Origen</th>
                                <th class="py-2.5 px-4">Depósito Destino</th>
                                <th class="py-2.5 px-4">Motivo / Documento</th>
                                <th class="py-2.5 px-4">Usuario</th>
                                <th class="py-2.5 px-4 text-right">Fecha</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @foreach($ultimosMovimientos as $m)
                                <tr>
                                    <td class="py-2.5 px-4 font-mono font-bold text-indigo-400">{{ $m->correlativo }}</td>
                                    <td class="py-2.5 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $m->tipo_movimiento === 'ENTRADA' ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : ($m->tipo_movimiento === 'SALIDA' ? 'bg-rose-950 text-rose-300 border-rose-800' : 'bg-indigo-950 text-indigo-300 border-indigo-800') }}">
                                            {{ $m->tipo_movimiento }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-4 text-slate-300">{{ $m->origen->nombre ?? 'N/A' }}</td>
                                    <td class="py-2.5 px-4 text-slate-400">{{ $m->destino->nombre ?? '-' }}</td>
                                    <td class="py-2.5 px-4 text-slate-300">{{ $m->motivo }}</td>
                                    <td class="py-2.5 px-4 text-slate-400">{{ $m->usuario->nombre ?? 'Sistema' }}</td>
                                    <td class="py-2.5 px-4 text-right text-slate-500 font-mono">{{ $m->fecha->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @elseif($pestanaActiva === 'kardex')
            <!-- Filtros Avanzados de Kárdex -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                        <span>📜</span>
                        <span>Filtro de Kárdex Cronológico Continuo</span>
                    </h3>
                    <span class="text-xs text-slate-400">Trazabilidad por lote de movimientos</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Producto:</label>
                        <div class="space-y-1.5">
                            <input type="text" wire:model.live.debounce.300ms="busquedaProductoKardex" placeholder="🔍 Filtrar producto..." class="w-full bg-slate-950/80 border border-slate-800 rounded-lg px-2.5 py-1 text-[11px] text-white placeholder-slate-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                            <select wire:model.live="kardexProductoId" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                <option value="">-- Todos los Productos --</option>
                                @foreach($productosKardex as $p)
                                    <option value="{{ $p->id }}">{{ $p->codigo_interno }} - {{ $p->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Depósito / Almacén:</label>
                        <select wire:model.live="kardexDepositoId" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:ring-1 focus:ring-indigo-500">
                            <option value="">-- Todos los Depósitos --</option>
                            @foreach($depositos as $d)
                                <option value="{{ $d->id }}">{{ $d->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Fecha Desde:</label>
                        <input type="date" wire:model.live="kardexFechaInicio" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:ring-1 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Fecha Hasta:</label>
                        <input type="date" wire:model.live="kardexFechaFin" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:ring-1 focus:ring-indigo-500">
                    </div>
                </div>
            </div>

            <!-- Tabla de Kárdex Detallado -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-xs border-collapse">
                        <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-4">Fecha / Hora</th>
                                <th class="py-3 px-4">Correlativo / Doc</th>
                                <th class="py-3 px-4">Producto</th>
                                <th class="py-3 px-4 text-center">Tipo</th>
                                <th class="py-3 px-4">Depósitos</th>
                                <th class="py-3 px-4 text-right">Entrada</th>
                                <th class="py-3 px-4 text-right">Salida</th>
                                <th class="py-3 px-4 text-right">Costo Unit. Ref</th>
                                <th class="py-3 px-4">Usuario</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @forelse($movimientosKardex as $k)
                                @php
                                    $mov = $k->movimientoInventario;
                                    $esEntrada = in_array($mov?->tipo_movimiento, ['ENTRADA']);
                                    $esSalida = in_array($mov?->tipo_movimiento, ['SALIDA']);
                                @endphp
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="py-3 px-4 font-mono text-slate-400">{{ $mov?->fecha?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td class="py-3 px-4">
                                        <div class="font-mono font-bold text-indigo-400">{{ $mov?->correlativo }}</div>
                                        <div class="text-[10px] text-slate-500">{{ $mov?->documento_tipo }} {{ $mov?->motivo }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-white">{{ $k->producto->nombre ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $k->producto->codigo_interno ?? '' }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $mov?->tipo_movimiento === 'ENTRADA' ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : ($mov?->tipo_movimiento === 'SALIDA' ? 'bg-rose-950 text-rose-300 border-rose-800' : 'bg-amber-950 text-amber-300 border-amber-800') }}">
                                            {{ $mov?->tipo_movimiento }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-[11px] text-slate-400">
                                        <div><span class="text-slate-500">De:</span> {{ $mov?->origen?->nombre ?? 'Exterior' }}</div>
                                        <div><span class="text-slate-500">A:</span> {{ $mov?->destino?->nombre ?? 'Exterior' }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-emerald-400">
                                        {{ $esEntrada ? number_format($k->cantidad, 2) : '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-rose-400">
                                        {{ $esSalida ? number_format($k->cantidad, 2) : '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-slate-300">
                                        ${{ number_format($k->costo_unitario, 2) }}
                                    </td>
                                    <td class="py-3 px-4 text-slate-400">{{ $mov?->usuario->nombre ?? 'Sistema' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-8 text-center text-slate-500">
                                        No se encontraron registros de kárdex para los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($movimientosKardex instanceof \Illuminate\Pagination\LengthAwarePaginator && $movimientosKardex->hasPages())
                    <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                        {{ $movimientosKardex->links() }}
                    </div>
                @endif
            </div>

            @elseif($pestanaActiva === 'auditoria')
            <!-- Toma Física de Inventario / Auditoría -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                            <span>📋</span>
                            <span>Toma de Inventario Físico y Conciliación Automática</span>
                        </h3>
                        <p class="text-xs text-slate-400">Ingresa los conteos físicos reales. El sistema calculará las mermas o sobrantes y aplicará los ajustes.</p>
                    </div>

                    <div class="flex items-center space-x-3">
                        <div class="flex items-center space-x-2 bg-slate-950 px-3 py-1.5 rounded-xl border border-slate-800">
                            <span class="text-xs text-slate-400 font-bold uppercase">Depósito:</span>
                            <select wire:model.live="auditoriaDepositoId" class="bg-transparent text-xs font-bold text-amber-400 focus:outline-none cursor-pointer">
                                @foreach($depositos as $dep)
                                    <option value="{{ $dep->id }}" class="bg-slate-900 text-white">{{ $dep->codigo }} - {{ $dep->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="button" 
                                wire:click="procesarAjusteAuditoria"
                                wire:confirm="¿Está seguro de procesar los ajustes de auditoría física? Se modificarán las existencias actuales."
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl transition shadow-lg shadow-emerald-600/30 flex items-center space-x-2">
                            <span>💾</span>
                            <span>PROCESAR AJUSTES DE AUDITORÍA</span>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Motivo / Acta de Auditoría:</label>
                    <input type="text" wire:model="motivoAuditoria" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:ring-1 focus:ring-indigo-500" placeholder="Ej: Auditoría física de cierre quincenal...">
                </div>
            </div>

            <!-- Tabla de Conteo Físico -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[800px] text-left text-xs border-collapse">
                        <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-4">Código</th>
                                <th class="py-3 px-4">Producto</th>
                                <th class="py-3 px-4 text-center">Unidad</th>
                                <th class="py-3 px-4 text-right">Stock en Sistema</th>
                                <th class="py-3 px-4 text-center w-48">Conteo Físico Real</th>
                                <th class="py-3 px-4 text-right">Diferencia</th>
                                <th class="py-3 px-4 text-center">Impacto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @forelse($productosAuditoria as $item)
                                @php
                                    $pId = $item->producto_id;
                                    $stockSis = (float) $item->cantidad_disponible;
                                    $conteo = isset($conteosFisicos[$pId]) && is_numeric($conteosFisicos[$pId]) ? (float) $conteosFisicos[$pId] : null;
                                    $dif = $conteo !== null ? round($conteo - $stockSis, 4) : 0;
                                @endphp
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="py-3 px-4 font-mono font-bold text-slate-300">{{ $item->producto->codigo_interno ?? '-' }}</td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-white">{{ $item->producto->nombre ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-500">{{ $item->producto->categoria->nombre ?? 'Sin Categoría' }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-center font-bold text-slate-400">{{ $item->producto->unidadMedida->abreviatura ?? 'UND' }}</td>
                                    <td class="py-3 px-4 text-right font-mono text-sm font-bold text-slate-200">{{ number_format($stockSis, 2) }}</td>
                                    <td class="py-3 px-4 text-center">
                                        <input type="number" 
                                               step="0.01" 
                                               min="0"
                                               wire:model.live.debounce.300ms="conteosFisicos.{{ $pId }}" 
                                               placeholder="{{ $stockSis }}"
                                               class="w-32 bg-slate-950 border border-slate-700 focus:border-amber-500 text-center rounded-xl py-1 px-2 text-xs font-bold text-amber-300 focus:outline-none">
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-sm">
                                        @if($conteo === null)
                                            <span class="text-slate-600">-</span>
                                        @elseif(abs($dif) < 0.0001)
                                            <span class="text-slate-400">0.00</span>
                                        @elseif($dif > 0)
                                            <span class="text-emerald-400">+{{ number_format($dif, 2) }}</span>
                                        @else
                                            <span class="text-rose-400">{{ number_format($dif, 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @if($conteo === null)
                                            <span class="px-2 py-0.5 rounded text-[10px] text-slate-500 bg-slate-950 border border-slate-800">Pendiente</span>
                                        @elseif(abs($dif) < 0.0001)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold text-slate-300 bg-slate-800">Cuadrado</span>
                                        @elseif($dif > 0)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold text-emerald-300 bg-emerald-950 border border-emerald-800">Sobrante</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold text-rose-300 bg-rose-950 border border-rose-800">Faltante</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-slate-500">
                                        No hay productos registrados en este depósito.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

        </main>
    </div>

    <!-- MODAL DE REGISTRO DE MOVIMIENTO / AJUSTE DE STOCK -->
    @if($mostrarModalMovimiento)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-base font-bold text-white">
                        Registrar Movimiento de Inventario
                    </h3>
                    <button wire:click="$set('mostrarModalMovimiento', false)" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="procesarMovimiento" class="p-6 space-y-4 text-xs overflow-y-auto">
                    
                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">Tipo de Movimiento:</label>
                            <select wire:model.live="tipoMovimiento" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white font-bold">
                                <option value="ENTRADA">📥 ENTRADA (Ajuste Positivo / Compra)</option>
                                <option value="SALIDA">📤 SALIDA (Ajuste Negativo / Merma)</option>
                                <option value="TRASLADO">🔄 TRASLADO (Entre Almacenes)</option>
                            </select>
                        </div>

                        <div class="col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">Producto a Mover:</label>
                            <div class="space-y-1.5">
                                <input type="text" wire:model.live.debounce.300ms="busquedaProductoMovimiento" placeholder="🔍 Buscar por código o nombre..." class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                <select wire:model="productoIdMovimiento" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white">
                                    @foreach($productosMovimiento as $p)
                                        <option value="{{ $p->id }}">{{ $p->codigo_interno }} - {{ $p->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Cantidad a Mover:</label>
                            <input type="number" step="0.01" wire:model="cantidadMovimiento" 
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-emerald-400 font-bold">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Depósito Origen:</label>
                            <select wire:model="depositoSeleccionadoId" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white">
                                @foreach($depositos as $d)
                                    <option value="{{ $d->id }}">{{ $d->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if($tipoMovimiento === 'TRASLADO')
                            <div class="col-span-2">
                                <label class="block font-semibold text-amber-400 mb-1">Depósito Destino del Traslado:</label>
                                <select wire:model="depositoDestinoId" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-amber-300 font-bold">
                                    @foreach($depositos as $d)
                                        @if($d->id !== (int)$depositoSeleccionadoId)
                                            <option value="{{ $d->id }}">{{ $d->nombre }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">Motivo o Justificación del Movimiento:</label>
                            <input type="text" wire:model="motivoMovimiento" placeholder="Ej: Conteo físico mensual, reposición de góndola..."
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-800 flex justify-end space-x-3">
                        <button type="button" wire:click="$set('mostrarModalMovimiento', false)"
                                class="px-4 py-2 bg-slate-800 text-slate-300 hover:text-white rounded-xl font-semibold">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-600/30">
                            Procesar Movimiento
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- ========================================== -->
    <!-- MODAL CALCULADORA DE REPOSICIÓN DE STOCK   -->
    <!-- ========================================== -->
    @if($mostrarCalculadoraStock)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-emerald-500/30 rounded-3xl p-6 w-full max-w-xl max-h-[92vh] overflow-y-auto shadow-2xl text-xs space-y-5 animate-in fade-in zoom-in-95 duration-200">
                <!-- Encabezado -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <div class="p-2.5 bg-emerald-500/10 text-emerald-400 rounded-2xl text-xl">
                            🧮
                        </div>
                        <div>
                            <h3 class="text-base font-black text-white">Calculadora para Sumar Mercancía</h3>
                            <p class="text-[11px] text-slate-400">Suma la cantidad que te acaba de llegar a la que ya tienes guardada</p>
                        </div>
                    </div>
                    <button type="button" wire:click="$set('mostrarCalculadoraStock', false)" 
                            class="text-slate-400 hover:text-white text-lg font-bold p-1">&times;</button>
                </div>

                <!-- Detalle del Producto -->
                <div class="bg-slate-950 p-4 rounded-2xl border border-slate-800 space-y-2">
                    <div class="flex justify-between items-start">
                        <div>
                            <span class="text-[10px] text-emerald-400 font-bold uppercase tracking-wider">Producto Seleccionado:</span>
                            <h4 class="text-sm font-black text-white">{{ $productoStockNombre }}</h4>
                            <span class="text-[11px] text-slate-400 font-mono">Código: {{ $productoStockCodigo ?: 'N/A' }} | Medida: {{ $productoStockUnidad }}</span>
                        </div>
                    </div>
                    <!-- Depósito de destino -->
                    <div class="pt-2 border-t border-slate-900">
                        <label class="block font-semibold text-slate-300 mb-1">Depósito / Almacén donde entrará la mercancía:</label>
                        <select wire:model.live="depositoStockId" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                            @foreach($depositos as $dep)
                                <option value="{{ $dep->id }}">{{ $dep->nombre }} ({{ $dep->codigo }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Pizarra de la Suma (Existente + Llegó = Total) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-center bg-slate-950/80 p-4 rounded-2xl border border-slate-800">
                    <div class="p-3 bg-slate-900/80 rounded-xl border border-slate-800">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">1. Tienes Actualmente</span>
                        <span class="text-xl font-black text-amber-400 block mt-1">{{ number_format($stockActualExistente, 2) }}</span>
                        <span class="text-[10px] text-slate-500">{{ $productoStockUnidad }}</span>
                    </div>
                    <div class="p-3 bg-emerald-950/40 rounded-xl border border-emerald-800/40">
                        <span class="text-[10px] font-bold text-emerald-300 block uppercase">2. Te Llegó (+)</span>
                        <span class="text-xl font-black text-emerald-400 block mt-1">+{{ number_format((float)($cantidadLlegada ?: 0), 2) }}</span>
                        <span class="text-[10px] text-emerald-500/80">{{ $productoStockUnidad }}</span>
                    </div>
                    <div class="p-3 bg-indigo-950/40 rounded-xl border border-indigo-800/40">
                        <span class="text-[10px] font-bold text-indigo-300 block uppercase">3. Total Resultante (=)</span>
                        <span class="text-xl font-black text-white block mt-1">
                            {{ number_format((float)$stockActualExistente + (float)($cantidadLlegada ?: 0), 2) }}
                        </span>
                        <span class="text-[10px] text-indigo-400">Nuevo inventario</span>
                    </div>
                </div>

                <!-- Campo de Entrada Directa de lo que Llegó -->
                <div class="space-y-3">
                    <div>
                        <label class="block font-semibold text-white mb-1.5 flex items-center justify-between">
                            <span>¿Cuántas unidades llegaron exactamente?</span>
                            <button type="button" wire:click="limpiarCantidadLlegada" class="text-[10px] text-red-400 hover:text-red-300 underline font-semibold">
                                Borrar / Poner en 0
                            </button>
                        </label>
                        <div class="relative">
                            <input type="number" step="any" min="0.01" wire:model.live="cantidadLlegada"
                                   placeholder="Escribe el número aquí o usa los botones rápidos"
                                   class="w-full bg-slate-950 border-2 border-emerald-500/50 focus:border-emerald-400 rounded-2xl px-4 py-3 text-lg font-black text-emerald-300 text-center tracking-wider">
                        </div>
                    </div>

                    <!-- Botones Rápidos de Suma -->
                    <div>
                        <span class="text-[10px] font-semibold text-slate-400 block mb-1.5">Sumar cantidades frecuentes:</span>
                        <div class="grid grid-cols-7 gap-1.5">
                            <button type="button" wire:click="agregarRapidoCantidad(1)" class="py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs cursor-pointer">+1</button>
                            <button type="button" wire:click="agregarRapidoCantidad(5)" class="py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs cursor-pointer">+5</button>
                            <button type="button" wire:click="agregarRapidoCantidad(10)" class="py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs cursor-pointer">+10</button>
                            <button type="button" wire:click="agregarRapidoCantidad(12)" class="py-2 bg-indigo-900/60 hover:bg-indigo-800 text-indigo-200 font-bold rounded-xl text-xs cursor-pointer" title="1 Docena">+12</button>
                            <button type="button" wire:click="agregarRapidoCantidad(24)" class="py-2 bg-indigo-900/60 hover:bg-indigo-800 text-indigo-200 font-bold rounded-xl text-xs cursor-pointer" title="2 Docenas / Bulto chico">+24</button>
                            <button type="button" wire:click="agregarRapidoCantidad(50)" class="py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs cursor-pointer">+50</button>
                            <button type="button" wire:click="agregarRapidoCantidad(100)" class="py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs cursor-pointer">+100</button>
                        </div>
                    </div>

                    <!-- Multiplicador por Bultos o Cajas -->
                    <div class="p-4 bg-slate-950/80 rounded-2xl border border-indigo-900/40 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-indigo-400 uppercase tracking-wide flex items-center space-x-1.5">
                                <span>📦</span>
                                <span>Ingreso por Cajas o Bultos Cerrados</span>
                            </span>
                            @if($unidadesPorBulto > 0 && $bultosEmpaque > 0)
                                <span class="text-emerald-400 font-mono font-bold text-xs bg-emerald-950/60 border border-emerald-800/60 px-2 py-0.5 rounded-lg">
                                    Subtotal: +{{ (float)($bultosEmpaque * $unidadesPorBulto) }} {{ $productoStockUnidad }}
                                </span>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-400">
                            Indique cuántas cajas o bultos llegaron y cuánto contiene cada uno en total:
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                            <div class="sm:col-span-5">
                                <label class="text-[10px] font-semibold text-slate-300 block mb-1">Cantidad de Cajas / Bultos:</label>
                                <input type="number" step="1" min="1" wire:model.live="bultosEmpaque" placeholder="Ej: 5"
                                       class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white text-center font-bold focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div class="sm:col-span-1 text-center font-bold text-slate-500 text-sm hidden sm:block pb-2">
                                ×
                            </div>
                            <div class="sm:col-span-6">
                                <label class="text-[10px] font-semibold text-slate-300 block mb-1">Total que trae cada Caja/Bulto ({{ $productoStockUnidad }}):</label>
                                <input type="number" step="any" min="0.0001" wire:model.live="unidadesPorBulto" placeholder="Ej: 12, 20, 24..."
                                       class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-amber-300 text-center font-bold font-mono focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-800/60">
                            <span class="text-[11px] text-slate-400">
                                @if($bultosEmpaque > 0 && $unidadesPorBulto > 0)
                                    Cálculo: <strong class="text-white">{{ (float)$bultosEmpaque }} empaques</strong> × <strong class="text-amber-300">{{ (float)$unidadesPorBulto }} {{ $productoStockUnidad }}</strong> = <strong class="text-emerald-400">+{{ (float)($bultosEmpaque * $unidadesPorBulto) }} {{ $productoStockUnidad }}</strong>
                                @else
                                    Escriba la cantidad de empaques y el contenido total de cada uno.
                                @endif
                            </span>
                            <button type="button" wire:click="sumarBultosACantidad"
                                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-md shadow-emerald-600/30 transition flex items-center space-x-1.5 cursor-pointer">
                                <span>➕</span>
                                <span>Añadir al Stock Llegado</span>
                            </button>
                        </div>
                    </div>

                    <!-- Nota o Motivo -->
                    <div>
                        <label class="block font-semibold text-slate-400 mb-1">Nota o Motivo (Opcional):</label>
                        <input type="text" wire:model="motivoSumaStock" placeholder="Ej: Factura de proveedor #9482, compra de contado..."
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                    </div>
                </div>

                <!-- Botones de Acción -->
                <div class="pt-3 border-t border-slate-800 flex justify-end space-x-3">
                    <button type="button" wire:click="$set('mostrarCalculadoraStock', false)"
                            class="px-4 py-2 bg-slate-800 text-slate-300 hover:text-white rounded-xl font-semibold cursor-pointer">
                        Cancelar
                    </button>
                    <button type="button" wire:click="procesarSumaStock"
                            class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold shadow-lg shadow-emerald-600/30 flex items-center space-x-2 cursor-pointer">
                        <span>✅</span>
                        <span>Confirmar y Guardar Nuevo Stock</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ========================================== -->
    <!-- MODAL GLOSARIO / LUPA EXPLICATIVA          -->
    <!-- ========================================== -->
    @if($mostrarModalGlosario)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-indigo-500/30 rounded-3xl p-6 w-full max-w-2xl shadow-2xl text-xs space-y-5 animate-in fade-in zoom-in-95 duration-200">
                <!-- Encabezado -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <div class="p-2.5 bg-indigo-500/10 text-indigo-400 rounded-2xl text-xl">
                            🔍
                        </div>
                        <div>
                            <h3 class="text-base font-black text-white">Guía de Términos del Sistema</h3>
                            <p class="text-[11px] text-slate-400">Explicación en palabras sencillas de cada concepto del negocio</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarGlosario" 
                            class="text-slate-400 hover:text-white text-lg font-bold p-1">&times;</button>
                </div>

                <!-- Botones para filtrar términos rápidamente -->
                <div class="flex flex-wrap gap-1.5 pb-2 border-b border-slate-800/80">
                    <button type="button" wire:click="$set('terminoGlosario', 'todos')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'todos' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Ver Todos
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'costo_cpp')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'costo_cpp' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Precio de Compra (Costo)
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'margen')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'margen' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Ganancia Deseada (%)
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'precio_base')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'precio_base' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Precio de Venta
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'unidad')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'unidad' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Cómo se Vende (Medida)
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'iva')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'iva' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Impuesto IVA
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'stock')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'stock' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Cantidad Disponible (Stock)
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'kardex')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'kardex' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Historial (Kárdex)
                    </button>
                </div>

                <!-- Lista de Explicaciones -->
                <div class="space-y-3.5 max-h-[60vh] overflow-y-auto pr-2">
                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'costo_cpp')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-emerald-500/20 text-emerald-400 font-bold rounded text-[11px]">PRECIO DE COMPRA AL PROVEEDOR (Costo CPP)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es la cantidad de dinero que tu negocio paga al proveedor por cada unidad de producto.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                <strong>¿Por qué se llama CPP?</strong> Significa <em>Costo Promedio Ponderado</em>. Si compraste 10 refrescos a $1.00 hoy y mañana compraste 10 a $1.20, el sistema calcula automáticamente que en promedio te costaron $1.10 cada uno, evitando pérdidas.
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'margen')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-amber-500/20 text-amber-400 font-bold rounded text-[11px]">GANANCIA DESEADA (% MARGEN)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es el porcentaje de beneficio o ganancia que quieres ganarle al producto sobre lo que te costó.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                <strong>Ejemplo:</strong> Si el producto te costó <strong>$10.00</strong> y pones <strong>30% de ganancia</strong>, el sistema sumará $3.00 y colocará automáticamente tu precio de venta en <strong>$13.00</strong>.
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'precio_base')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-indigo-500/20 text-indigo-400 font-bold rounded text-[11px]">PRECIO DE VENTA AL CLIENTE (Precio Base)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es el monto que le vas a cobrar al cliente en caja antes de agregarle el impuesto de ley (IVA).
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                <strong>¿Cómo funciona?</strong> Puedes dejar que el sistema lo calcule con tu ganancia deseada, o puedes escribirlo directamente si quieres poner un precio redondo (ej: $15.00). El sistema automáticamente ajustará tu porcentaje de ganancia.
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'unidad')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-sky-500/20 text-sky-400 font-bold rounded text-[11px]">CÓMO SE VENDE (Unidad de Medida / Unidad Unitaria)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es la forma en que despachas o cobras la mercancía en el mostrador.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                <strong>Opciones:</strong>
                                <br>• <strong>UND / Pieza:</strong> Se vende por unidades enteras (ej: un cuaderno, una camisa, un repuesto).
                                <br>• <strong>KG / Kilo:</strong> Se pesa en balanza y admite decimales (ej: 1.350 kg de carne, queso, jamón).
                                <br>• <strong>LT / Litro:</strong> Se despacha por volumen (ej: aceites a granel, pinturas).
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'iva')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-purple-500/20 text-purple-400 font-bold rounded text-[11px]">IMPUESTO AL VALOR AGREGADO (Alícuota IVA)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es el tributo obligatorio establecido por las leyes del SENIAT que se añade al precio final de venta.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                <strong>Valores legales en Venezuela:</strong>
                                <br>• <strong>General (16%):</strong> La mayoría de productos y servicios comerciales.
                                <br>• <strong>Exento (0%):</strong> Alimentos esenciales de la cesta básica (harina, leche, huevos), medicinas y libros.
                                <br>• <strong>Reducido (8%):</strong> Bienes y servicios con tasa especial según decreto oficial.
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'stock')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-teal-500/20 text-teal-400 font-bold rounded text-[11px]">CANTIDAD DISPONIBLE (Stock / Existencias)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es el número de unidades físicas que tienes en tus anaqueles o almacenes listas para vender.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                Cada vez que realizas una venta en el Punto de Venta (POS), esta cantidad disminuye automáticamente. Con la <strong>Calculadora de Reposición (🧮)</strong> puedes sumarle inmediatamente cuando recibas pedidos de proveedores.
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'kardex')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-rose-500/20 text-rose-400 font-bold rounded text-[11px]">HISTORIAL DE ENTRADAS Y SALIDAS (Kárdex de Inventario)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es la bitácora o libro de registros que anota cada movimiento de mercancía: compras recibidas, ventas realizadas, devoluciones de clientes o ajustes por pérdida/conteo.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                Te dice exactamente la fecha, hora, usuario responsable y motivo de por qué aumentó o disminuyó el inventario.
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Botón de Cerrar -->
                <div class="pt-3 border-t border-slate-800 flex justify-end">
                    <button type="button" wire:click="cerrarGlosario"
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-600/30">
                        Entendido / Cerrar Guía
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ======================================================== -->
    <!-- MODAL DE CONSULTA DE STOCK MULTISUCURSAL                 -->
    <!-- ======================================================== -->
    @if($mostrarModalStockMultisucursal && $this->productoMultisucursal)
        @php
            $prodMulti = $this->productoMultisucursal;
            $sucursalesRed = $prodMulti->stockEnSucursales($depositoSeleccionadoId);
            $totalRed = $prodMulti->stockTotal;
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Encabezado del Modal -->
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 flex items-center justify-center font-bold text-lg">
                            🏢
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>Disponibilidad en Red Multisucursal</span>
                                <span class="px-2 py-0.5 rounded text-[10px] bg-indigo-950 text-indigo-300 border border-indigo-800 font-mono">
                                    Multisucursal
                                </span>
                            </h3>
                            <p class="text-[11px] text-slate-400">Existencias discriminadas por cada sucursal o almacén de la empresa</p>
                        </div>
                    </div>
                    <button wire:click="cerrarModalStockMultisucursal" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <div class="p-6 space-y-4 text-xs overflow-y-auto flex-1">
                    <!-- Ficha del Producto -->
                    <div class="bg-slate-950 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-indigo-950 text-indigo-300 border border-indigo-800">
                                    {{ $prodMulti->codigo_interno }}
                                </span>
                                <span class="text-slate-400 text-[11px]">{{ $prodMulti->categoria->nombre ?? 'General' }}</span>
                            </div>
                            <h4 class="text-base font-bold text-white mt-1">{{ $prodMulti->nombre }}</h4>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="text-xs text-slate-400 block font-semibold">Stock Total en Red:</span>
                            <span class="text-xl font-mono font-black text-emerald-400">
                                {{ $totalRed }} {{ $prodMulti->unidadMedida?->abreviatura ?? 'UND' }}
                            </span>
                        </div>
                    </div>

                    <!-- Lista de Sucursales y Cantidades -->
                    <div class="space-y-2">
                        <span class="text-[11px] font-bold text-slate-300 uppercase tracking-wider block">
                            Detalle de Stock por Cada Sucursal / Tienda:
                        </span>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @forelse($sucursalesRed as $suc)
                                <div class="p-3.5 rounded-2xl border {{ $suc['cantidad_disponible'] > 0 ? 'bg-slate-950/80 border-slate-800' : 'bg-slate-950/40 border-slate-800/60 opacity-60' }} space-y-2">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <div class="flex items-center space-x-1.5">
                                                <span class="text-xs font-bold text-white">{{ $suc['nombre'] }}</span>
                                                @if($suc['es_principal'])
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-950 text-amber-300 border border-amber-800">Principal</span>
                                                @endif
                                            </div>
                                            <span class="text-[10px] text-slate-500 font-mono block">Cód: {{ $suc['codigo'] }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-lg font-black font-mono block {{ $suc['cantidad_disponible'] > 0 ? 'text-emerald-400' : 'text-slate-500' }}">
                                                {{ $suc['cantidad_disponible'] }}
                                            </span>
                                            <span class="text-[9px] text-slate-500 font-mono block">{{ $prodMulti->unidadMedida?->abreviatura ?? 'UND' }}</span>
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-slate-900 text-[11px] text-slate-400 space-y-0.5">
                                        @if(!empty($suc['ubicacion']) || !empty($suc['direccion']))
                                            <p class="truncate">📍 {{ $suc['direccion'] ?: $suc['ubicacion'] }}</p>
                                        @endif
                                        @if(!empty($suc['telefono']))
                                            <p class="text-indigo-400">📞 {{ $suc['telefono'] }}</p>
                                        @endif
                                    </div>

                                    <div class="pt-1 flex items-center justify-between text-[10px]">
                                        <span class="px-2 py-0.5 rounded-full font-bold {{ $suc['cantidad_disponible'] > 0 ? 'bg-emerald-950 text-emerald-300 border border-emerald-800' : 'bg-slate-900 text-slate-500 border border-slate-800' }}">
                                            {{ $suc['cantidad_disponible'] > 0 ? '✓ ' . $suc['cantidad_disponible'] . ' disponibles' : '✕ Sin existencia' }}
                                        </span>
                                        @if($suc['cantidad_reservada'] > 0)
                                            <span class="text-amber-400 font-mono">({{ $suc['cantidad_reservada'] }} reservadas)</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="sm:col-span-2 text-center py-6 text-slate-500 text-xs">
                                    No hay sucursales registradas en el sistema.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="p-4 bg-slate-950 border-t border-slate-800 flex justify-end">
                    <button type="button" wire:click="cerrarModalStockMultisucursal" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition">
                        Cerrar Consulta
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
