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
    <x-barra-lateral moduloActivo="auditoria" />

    <!-- Área de Trabajo Principal -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <!-- Barra Superior -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div class="flex items-center space-x-3">
                <div class="p-2.5 bg-amber-500/20 text-amber-400 border border-amber-500/30 rounded-2xl text-xl">
                    🕵️‍♂️
                </div>
                <div>
                    <div class="flex items-center space-x-2">
                        <h1 class="text-lg font-black text-white">Visor de Auditoría Integral</h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 font-mono">
                            {{ $pestanaActiva === 'datos' ? 'audit_logs • Inmutable' : 'bitacoras_auditoria • Sistema' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">Trazabilidad inalterable de precios, costos, tasas, stock, eventos de sistema y autorizaciones</p>
                </div>
            </div>

            <div class="flex items-center space-x-3">
                <x-boton-glosario modulo="contabilidad" />
                <button type="button" 
                        wire:click="limpiarFiltros" 
                        class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold border border-slate-700 transition cursor-pointer flex items-center space-x-1.5">
                    <span>↺</span>
                    <span>Limpiar Filtros</span>
                </button>
            </div>
        </header>

        <!-- Selector de Pestañas Principales -->
        <div class="px-6 pt-4 border-b border-slate-800/80 bg-slate-900/50 flex space-x-2">
            <button type="button"
                    wire:click="cambiarPestana('datos')"
                    class="px-4 py-2.5 text-xs font-black uppercase tracking-wider rounded-t-xl transition border-b-2 flex items-center space-x-2 cursor-pointer {{ $pestanaActiva === 'datos' ? 'bg-slate-900 text-amber-400 border-amber-400 shadow-sm' : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-800/50' }}">
                <span>📋</span>
                <span>Cambios en Datos (Model Diffs)</span>
                <span class="px-1.5 py-0.5 rounded-md text-[9px] font-mono bg-amber-500/20 text-amber-300 border border-amber-500/30">audit_logs</span>
            </button>

            <button type="button"
                    wire:click="cambiarPestana('eventos')"
                    class="px-4 py-2.5 text-xs font-black uppercase tracking-wider rounded-t-xl transition border-b-2 flex items-center space-x-2 cursor-pointer {{ $pestanaActiva === 'eventos' ? 'bg-slate-900 text-sky-400 border-sky-400 shadow-sm' : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-800/50' }}">
                <span>⚡</span>
                <span>Eventos del Sistema (Bitácora)</span>
                <span class="px-1.5 py-0.5 rounded-md text-[9px] font-mono bg-sky-500/20 text-sky-300 border border-sky-500/30">bitacoras_auditoria</span>
            </button>
        </div>

        <!-- Contenido Principal -->
        <main class="flex-1 p-6 space-y-6">
            
            @if($pestanaActiva === 'datos')
                <!-- PESTAÑA 1: CAMBIOS EN DATOS (AUDIT LOGS) -->
                <!-- Barra de Filtros Avanzados -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-4 shadow-xl space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
                        
                        <!-- Búsqueda General -->
                        <div class="lg:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Buscar Término:</label>
                            <input type="text" 
                                   wire:model.live.debounce.300ms="busqueda"
                                   placeholder="Acción, modelo, IP, ID..."
                                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-amber-500">
                        </div>

                        <!-- Filtro por Usuario Operador -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Operador:</label>
                            <select wire:model.live="usuarioId" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-amber-500 cursor-pointer">
                                <option value="">Todos los Operadores</option>
                                @foreach($usuariosFiltro as $usr)
                                    <option value="{{ $usr->id }}">{{ $usr->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Filtro por Acción -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Acción Forense:</label>
                            <select wire:model.live="accionFiltro" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-amber-500 cursor-pointer">
                                <option value="">Todas las Acciones</option>
                                @foreach($accionesDisponibles as $acc)
                                    <option value="{{ $acc }}">{{ $acc }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Filtro por Modelo -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Modelo / Entidad:</label>
                            <select wire:model.live="modeloFiltro" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-amber-500 cursor-pointer">
                                <option value="">Todos los Modelos</option>
                                @foreach($modelosDisponibles as $mod)
                                    <option value="{{ $mod }}">{{ $mod }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Rango de Fechas -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Desde:</label>
                            <input type="date" wire:model.live="fechaDesde" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-amber-500 cursor-pointer">
                        </div>
                    </div>
                </div>

                <!-- Tabla de Registros Forenses (AuditLog) -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden flex flex-col">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-950/80 border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400 font-bold">
                                <tr>
                                    <th class="py-3.5 px-4"># ID</th>
                                    <th class="py-3.5 px-4">Fecha & Hora</th>
                                    <th class="py-3.5 px-4">Operador Solicitante</th>
                                    <th class="py-3.5 px-4">Supervisor Autorizador</th>
                                    <th class="py-3.5 px-4">Acción Forense</th>
                                    <th class="py-3.5 px-4">Entidad / Registro</th>
                                    <th class="py-3.5 px-4">Dirección IP</th>
                                    <th class="py-3.5 px-4 text-center">Inspección</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 font-medium">
                                @forelse($logs as $log)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono text-slate-500 text-[11px]">
                                            #{{ $log->id }}
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-300 whitespace-nowrap">
                                            {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="flex items-center space-x-1.5">
                                                <span class="text-slate-200 font-bold">{{ $log->usuario?->nombre ?? 'Sistema / Cron' }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4">
                                            @if($log->autorizadoPor)
                                                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 font-mono">
                                                    <span>🛡️</span>
                                                    <span>{{ $log->autorizadoPor->nombre }}</span>
                                                </span>
                                            @else
                                                <span class="text-slate-500 text-[11px] italic">Directo</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4">
                                            @php
                                                $colorPill = match($log->accion) {
                                                    'CREACION' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
                                                    'MODIFICACION' => 'bg-sky-500/20 text-sky-300 border-sky-500/30',
                                                    'ELIMINACION', 'ANULACION', 'ANULACION_COMPRA' => 'bg-rose-500/20 text-rose-300 border-rose-500/30',
                                                    'OVERRIDE_SUPERVISOR' => 'bg-amber-500/20 text-amber-300 border-amber-500/30',
                                                    'CIERRE_PERIODO_FISCAL' => 'bg-purple-500/20 text-purple-300 border-purple-500/30',
                                                    'REAPERTURA_PERIODO_FISCAL' => 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30',
                                                    default => 'bg-slate-800 text-slate-300 border-slate-700',
                                                };
                                            @endphp
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-mono font-black uppercase border {{ $colorPill }}">
                                                {{ $log->accion }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 font-mono text-[11px]">
                                            <span class="text-indigo-300 font-bold">{{ $log->modelo }}</span>
                                            @if($log->registro_id)
                                                <span class="text-slate-400">#{{ $log->registro_id }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-400 text-[11px]">
                                            {{ $log->ip ?? '127.0.0.1' }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="inspeccionarLog({{ $log->id }})"
                                                    class="px-2.5 py-1 bg-indigo-600/30 hover:bg-indigo-600 text-indigo-300 hover:text-white rounded-lg text-[11px] font-bold border border-indigo-500/40 transition cursor-pointer flex items-center space-x-1 mx-auto">
                                                <span>🔍</span>
                                                <span>Inspeccionar</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-12 text-center text-slate-500">
                                            <div class="flex flex-col items-center justify-center space-y-1">
                                                <span class="text-3xl">📭</span>
                                                <p class="font-bold text-slate-400">No se encontraron registros de auditoría forense</p>
                                                <p class="text-xs">Ajuste los filtros o el rango de fechas para consultar.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación -->
                    @if($logs)
                        <div class="p-4 bg-slate-950/80 border-t border-slate-800">
                            {{ $logs->links() }}
                        </div>
                    @endif
                </div>

            @else
                <!-- PESTAÑA 2: EVENTOS DEL SISTEMA (BITACORAS AUDITORIA) -->
                <!-- Barra de Filtros Avanzados para Bitácora -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-4 shadow-xl space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
                        
                        <!-- Búsqueda General -->
                        <div class="lg:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Buscar Término:</label>
                            <input type="text" 
                                   wire:model.live.debounce.300ms="busqueda"
                                   placeholder="Módulo, acción, tabla, IP, ID..."
                                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-sky-500">
                        </div>

                        <!-- Filtro por Usuario -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Usuario:</label>
                            <select wire:model.live="usuarioId" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-sky-500 cursor-pointer">
                                <option value="">Todos los Usuarios</option>
                                @foreach($usuariosFiltro as $usr)
                                    <option value="{{ $usr->id }}">{{ $usr->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Filtro por Módulo -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Módulo:</label>
                            <select wire:model.live="moduloFiltroBitacora" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-sky-500 cursor-pointer">
                                <option value="">Todos los Módulos</option>
                                @foreach($modulosBitacoraDisponibles as $mod)
                                    <option value="{{ $mod }}">{{ $mod }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Filtro por Acción -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Acción del Sistema:</label>
                            <select wire:model.live="accionFiltro" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-sky-500 cursor-pointer">
                                <option value="">Todas las Acciones</option>
                                @foreach($accionesBitacoraDisponibles as $acc)
                                    <option value="{{ $acc }}">{{ $acc }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Rango de Fechas -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Desde:</label>
                            <input type="date" wire:model.live="fechaDesde" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-2 focus:ring-sky-500 cursor-pointer">
                        </div>
                    </div>
                </div>

                <!-- Tabla de Eventos de Sistema (BitacoraAuditoria) -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden flex flex-col">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-950/80 border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400 font-bold">
                                <tr>
                                    <th class="py-3.5 px-4"># ID</th>
                                    <th class="py-3.5 px-4">Fecha & Hora</th>
                                    <th class="py-3.5 px-4">Usuario Operador</th>
                                    <th class="py-3.5 px-4">Módulo</th>
                                    <th class="py-3.5 px-4">Acción</th>
                                    <th class="py-3.5 px-4">Tabla / Registro</th>
                                    <th class="py-3.5 px-4">Dirección IP</th>
                                    <th class="py-3.5 px-4 text-center">Detalle</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 font-medium">
                                @forelse($bitacoras as $bit)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono text-slate-500 text-[11px]">
                                            #{{ $bit->id }}
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-300 whitespace-nowrap">
                                            {{ $bit->created_at?->format('d/m/Y H:i:s') }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="text-slate-200 font-bold">{{ $bit->usuario?->nombre ?? 'Sistema / Tarea' }}</span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-mono font-bold uppercase bg-sky-500/20 text-sky-300 border border-sky-500/30">
                                                {{ $bit->modulo }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 font-mono text-[11px]">
                                            <span class="text-amber-300 font-bold">{{ $bit->accion }}</span>
                                        </td>
                                        <td class="py-3 px-4 font-mono text-[11px] text-slate-300">
                                            <span>{{ $bit->tabla }}</span>
                                            @if($bit->registro_id)
                                                <span class="text-slate-500">#{{ $bit->registro_id }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-400 text-[11px]">
                                            {{ $bit->direccion_ip ?? '127.0.0.1' }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="inspeccionarBitacora({{ $bit->id }})"
                                                    class="px-2.5 py-1 bg-sky-600/30 hover:bg-sky-600 text-sky-300 hover:text-white rounded-lg text-[11px] font-bold border border-sky-500/40 transition cursor-pointer flex items-center space-x-1 mx-auto">
                                                <span>🔍</span>
                                                <span>Detalle</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-12 text-center text-slate-500">
                                            <div class="flex flex-col items-center justify-center space-y-1">
                                                <span class="text-3xl">📭</span>
                                                <p class="font-bold text-slate-400">No se encontraron eventos en la bitácora del sistema</p>
                                                <p class="text-xs">Ajuste los filtros para realizar una nueva búsqueda.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación Bitácora -->
                    @if($bitacoras)
                        <div class="p-4 bg-slate-950/80 border-t border-slate-800">
                            {{ $bitacoras->links() }}
                        </div>
                    @endif
                </div>
            @endif

        </main>

        <!-- MODAL DE INSPECCIÓN FORENSE: AUDIT LOG (MODEL DIFF) -->
        @if($mostrarModalDetalle && $logSeleccionado)
            <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
                 x-data
                 @keydown.window.escape="$wire.cerrarModalDetalle()">
                <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                    <!-- Header -->
                    <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-amber-950/40 to-slate-900 border-b border-slate-800 flex items-center justify-between flex-shrink-0">
                        <div class="flex items-center space-x-3">
                            <span class="p-2.5 bg-amber-500/20 text-amber-300 border border-amber-500/30 rounded-2xl text-xl">🕵️‍♂️</span>
                            <div>
                                <div class="flex items-center space-x-2">
                                    <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                        Inspección Forense • Registro #{{ $logSeleccionado->id }}
                                    </h3>
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-mono font-black uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                        {{ $logSeleccionado->accion }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-400">Comparación diferencial de atributos y metadatos técnicos (audit_logs)</p>
                            </div>
                        </div>
                        <button type="button" wire:click="cerrarModalDetalle" class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">&times;</button>
                    </div>

                    <!-- Metadatos Técnicos -->
                    <div class="px-6 py-3.5 bg-slate-950 border-b border-slate-800 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs flex-shrink-0">
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 uppercase block">Operador Solicitante:</span>
                            <strong class="text-white">{{ $logSeleccionado->usuario?->nombre ?? 'Sistema' }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 uppercase block">Supervisor que Autorizó:</span>
                            <strong class="{{ $logSeleccionado->autorizadoPor ? 'text-amber-400' : 'text-slate-400' }}">
                                {{ $logSeleccionado->autorizadoPor?->nombre ?? 'Directo (Sin Override)' }}
                            </strong>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 uppercase block">Entidad Afectada:</span>
                            <strong class="text-indigo-300 font-mono">{{ $logSeleccionado->modelo }} #{{ $logSeleccionado->registro_id ?? 'N/A' }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 uppercase block">Fecha y Sello:</span>
                            <strong class="text-slate-200 font-mono text-[11px]">{{ $logSeleccionado->created_at?->format('d/m/Y H:i:s') }}</strong>
                        </div>
                    </div>

                    <!-- Comparador Lado a Lado -->
                    <div class="p-6 overflow-y-auto flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Columna Izquierda: Valores Anteriores -->
                        <div class="bg-slate-950/90 border border-rose-900/50 rounded-2xl p-4 flex flex-col space-y-2">
                            <div class="flex items-center justify-between border-b border-rose-900/40 pb-2">
                                <h4 class="text-xs font-black uppercase tracking-wider text-rose-400 flex items-center space-x-1.5">
                                    <span>🔴</span>
                                    <span>Valores Anteriores</span>
                                </h4>
                                <span class="text-[10px] text-slate-500 font-mono">Estado Previo</span>
                            </div>
                            <div class="flex-1 overflow-x-auto text-[11px] font-mono text-slate-300">
                                @if(!empty($logSeleccionado->valores_anteriores))
                                    <pre class="p-3 bg-slate-900/80 rounded-xl border border-slate-800 text-rose-300/90 whitespace-pre-wrap break-words leading-relaxed">{{ json_encode($logSeleccionado->valores_anteriores, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @else
                                    <div class="py-12 text-center text-slate-500 italic text-xs">
                                        Sin valores anteriores (Registro nuevo o creación inicial)
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Columna Derecha: Valores Nuevos -->
                        <div class="bg-slate-950/90 border border-emerald-900/50 rounded-2xl p-4 flex flex-col space-y-2">
                            <div class="flex items-center justify-between border-b border-emerald-900/40 pb-2">
                                <h4 class="text-xs font-black uppercase tracking-wider text-emerald-400 flex items-center space-x-1.5">
                                    <span>🟢</span>
                                    <span>Valores Nuevos</span>
                                </h4>
                                <span class="text-[10px] text-slate-500 font-mono">Estado Aplicado</span>
                            </div>
                            <div class="flex-1 overflow-x-auto text-[11px] font-mono text-slate-300">
                                @if(!empty($logSeleccionado->valores_nuevos))
                                    <pre class="p-3 bg-slate-900/80 rounded-xl border border-slate-800 text-emerald-300/90 whitespace-pre-wrap break-words leading-relaxed">{{ json_encode($logSeleccionado->valores_nuevos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @else
                                    <div class="py-12 text-center text-slate-500 italic text-xs">
                                        Sin valores nuevos (Operación de eliminación o purga)
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Footer Metadatos de Red -->
                    <div class="px-6 py-3 bg-slate-950 border-t border-slate-800 flex flex-wrap items-center justify-between gap-3 text-[11px] text-slate-400 flex-shrink-0">
                        <div class="flex items-center space-x-4">
                            <span><strong>IP:</strong> {{ $logSeleccionado->ip ?? '127.0.0.1' }}</span>
                            <span class="truncate max-w-md" title="{{ $logSeleccionado->user_agent }}"><strong>Agente:</strong> {{ $logSeleccionado->user_agent ?? 'N/A' }}</span>
                        </div>
                        <button type="button" wire:click="cerrarModalDetalle" class="px-4 py-1.5 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs transition cursor-pointer">
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <!-- MODAL DE INSPECCIÓN DE BITÁCORA DEL SISTEMA -->
        @if($mostrarModalDetalle && $bitacoraSeleccionada)
            <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
                 x-data
                 @keydown.window.escape="$wire.cerrarModalDetalle()">
                <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                    <!-- Header -->
                    <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-sky-950/40 to-slate-900 border-b border-slate-800 flex items-center justify-between flex-shrink-0">
                        <div class="flex items-center space-x-3">
                            <span class="p-2.5 bg-sky-500/20 text-sky-300 border border-sky-500/30 rounded-2xl text-xl">⚡</span>
                            <div>
                                <div class="flex items-center space-x-2">
                                    <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                        Evento de Sistema • Bitácora #{{ $bitacoraSeleccionada->id }}
                                    </h3>
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-mono font-black uppercase bg-sky-500/20 text-sky-300 border border-sky-500/30">
                                        {{ $bitacoraSeleccionada->modulo }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-400">Detalle de ejecución y auditoría de eventos (bitacoras_auditoria)</p>
                            </div>
                        </div>
                        <button type="button" wire:click="cerrarModalDetalle" class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">&times;</button>
                    </div>

                    <!-- Metadatos Técnicos -->
                    <div class="px-6 py-3.5 bg-slate-950 border-b border-slate-800 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs flex-shrink-0">
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 uppercase block">Usuario:</span>
                            <strong class="text-white">{{ $bitacoraSeleccionada->usuario?->nombre ?? 'Sistema / Cron' }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 uppercase block">Acción:</span>
                            <strong class="text-amber-400 font-mono">{{ $bitacoraSeleccionada->accion }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 uppercase block">Tabla / Registro:</span>
                            <strong class="text-sky-300 font-mono">{{ $bitacoraSeleccionada->tabla }} #{{ $bitacoraSeleccionada->registro_id ?? 'N/A' }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-500 uppercase block">Fecha y Hora:</span>
                            <strong class="text-slate-200 font-mono text-[11px]">{{ $bitacoraSeleccionada->created_at?->format('d/m/Y H:i:s') }}</strong>
                        </div>
                    </div>

                    <!-- Datos Anteriores vs Nuevos -->
                    <div class="p-6 overflow-y-auto flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Columna Izquierda: Datos Anteriores -->
                        <div class="bg-slate-950/90 border border-slate-800 rounded-2xl p-4 flex flex-col space-y-2">
                            <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                                <h4 class="text-xs font-black uppercase tracking-wider text-rose-400 flex items-center space-x-1.5">
                                    <span>🔴</span>
                                    <span>Datos Anteriores</span>
                                </h4>
                                <span class="text-[10px] text-slate-500 font-mono">Payload Previo</span>
                            </div>
                            <div class="flex-1 overflow-x-auto text-[11px] font-mono text-slate-300">
                                @if(!empty($bitacoraSeleccionada->datos_anteriores))
                                    <pre class="p-3 bg-slate-900/80 rounded-xl border border-slate-800 text-rose-300/90 whitespace-pre-wrap break-words leading-relaxed">{{ json_encode($bitacoraSeleccionada->datos_anteriores, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @else
                                    <div class="py-12 text-center text-slate-500 italic text-xs">
                                        Sin datos anteriores registrados
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Columna Derecha: Datos Nuevos -->
                        <div class="bg-slate-950/90 border border-slate-800 rounded-2xl p-4 flex flex-col space-y-2">
                            <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                                <h4 class="text-xs font-black uppercase tracking-wider text-emerald-400 flex items-center space-x-1.5">
                                    <span>🟢</span>
                                    <span>Datos Nuevos</span>
                                </h4>
                                <span class="text-[10px] text-slate-500 font-mono">Payload Aplicado</span>
                            </div>
                            <div class="flex-1 overflow-x-auto text-[11px] font-mono text-slate-300">
                                @if(!empty($bitacoraSeleccionada->datos_nuevos))
                                    <pre class="p-3 bg-slate-900/80 rounded-xl border border-slate-800 text-emerald-300/90 whitespace-pre-wrap break-words leading-relaxed">{{ json_encode($bitacoraSeleccionada->datos_nuevos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @else
                                    <div class="py-12 text-center text-slate-500 italic text-xs">
                                        Sin datos nuevos registrados
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Footer Metadatos de Red -->
                    <div class="px-6 py-3 bg-slate-950 border-t border-slate-800 flex flex-wrap items-center justify-between gap-3 text-[11px] text-slate-400 flex-shrink-0">
                        <div class="flex items-center space-x-4">
                            <span><strong>IP:</strong> {{ $bitacoraSeleccionada->direccion_ip ?? '127.0.0.1' }}</span>
                            <span class="truncate max-w-md" title="{{ $bitacoraSeleccionada->agente_usuario }}"><strong>Agente:</strong> {{ $bitacoraSeleccionada->agente_usuario ?? 'N/A' }}</span>
                        </div>
                        <button type="button" wire:click="cerrarModalDetalle" class="px-4 py-1.5 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs transition cursor-pointer">
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>
