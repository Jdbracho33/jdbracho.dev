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
    <x-barra-lateral moduloActivo="periodos_fiscales" />

    <!-- Área de Trabajo Principal -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <!-- Barra Superior -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div class="flex items-center space-x-3">
                <div class="p-2.5 bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 rounded-2xl text-xl">
                    🔒
                </div>
                <div>
                    <div class="flex items-center space-x-2">
                        <h1 class="text-lg font-black text-white">Control y Cierre de Períodos Fiscales</h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 font-mono">
                            VEN-NIF • SENIAT
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">Bloqueo duro mensual contra inserción, modificación o anulación de documentos fiscales</p>
                </div>
            </div>

        <!-- Selector de Año y Glosario -->
        <div class="flex items-center space-x-3">
            <x-boton-glosario modulo="contabilidad" />

            <div class="flex items-center space-x-2 bg-slate-800 border border-slate-700 rounded-xl px-3 py-1.5 shadow-sm">
                <span class="text-xs text-slate-400 font-bold uppercase">Año Fiscal:</span>
                <select wire:change="cambiarAnio($event.target.value)" class="bg-transparent text-sm font-black text-amber-400 focus:outline-none cursor-pointer">
                    @foreach($aniosDisponibles as $a)
                        <option value="{{ $a }}" {{ $a === $anioSeleccionado ? 'selected' : '' }} class="bg-slate-900 text-white font-medium">
                            {{ $a }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </header>

    <!-- Contenido Principal -->
    <main class="flex-1 p-6 space-y-6">
        
        <!-- Banner Informativo Pedagógico -->
        <div class="bg-gradient-to-r from-slate-900 via-indigo-950/40 to-slate-900 border border-indigo-900/40 rounded-3xl p-5 shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-indigo-400 flex items-center space-x-1.5">
                    <span>🛡️</span>
                    <span>Principio de Intangibilidad Contable</span>
                </span>
                <h3 class="text-sm font-bold text-white">
                    Los períodos cerrados congelan de forma irreversible las ventas, compras, kardex e impuestos.
                </h3>
                <p class="text-xs text-slate-400 max-w-3xl">
                    Al cerrar un mes, ningún cajero ni administrador podrá emitir facturas con fecha anterior, anular documentos ni alterar costos. Únicamente el <strong>Super Administrador</strong> posee autorización técnica para ejecutar reaperturas con bitácora forense.
                </p>
            </div>

            @if($esSuperAdmin)
                <div class="px-3 py-1.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs font-bold flex items-center space-x-2 flex-shrink-0">
                    <span>👑</span>
                    <span>Modo Super Administrador Activo</span>
                </div>
            @endif
        </div>

        <!-- Grilla de los 12 Meses Fiscales -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach($meses as $numMes => $m)
                <div class="bg-slate-900 border {{ $m['es_cerrado'] ? 'border-rose-900/50 bg-gradient-to-b from-slate-900 to-rose-950/20' : 'border-slate-800 hover:border-slate-700' }} rounded-2xl p-4 shadow-lg flex flex-col justify-between transition group space-y-3">
                    
                    <!-- Encabezado del Mes -->
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="text-[10px] font-mono text-slate-500 block uppercase font-bold">Mes #{{ str_pad($numMes, 2, '0', STR_PAD_LEFT) }}</span>
                            <h4 class="text-base font-black text-white group-hover:text-indigo-400 transition">{{ $m['nombre'] }} {{ $anioSeleccionado }}</h4>
                        </div>
                        <span class="px-2.5 py-1 rounded-xl text-[10px] font-black tracking-wider uppercase border {{ $m['es_cerrado'] ? 'bg-rose-500/20 text-rose-300 border-rose-500/40' : 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' }}">
                            {{ $m['estado'] }}
                        </span>
                    </div>

                    <!-- Detalles del Cierre si aplica -->
                    <div class="text-xs space-y-1.5 border-t border-slate-800/80 pt-2 text-slate-400">
                        @if($m['es_cerrado'])
                            <div class="flex justify-between items-center text-[11px]">
                                <span>Cerrado por:</span>
                                <strong class="text-slate-200 truncate max-w-[120px]">{{ $m['cerrado_por'] ?? 'Sistema' }}</strong>
                            </div>
                            <div class="flex justify-between items-center text-[10px] font-mono text-slate-500">
                                <span>Fecha Cierre:</span>
                                <span>{{ $m['fecha_cierre'] ? \Carbon\Carbon::parse($m['fecha_cierre'])->format('d/m/Y H:i') : 'N/A' }}</span>
                            </div>
                            @if($m['observaciones'])
                                <p class="text-[10px] text-slate-400 italic line-clamp-2 mt-1 bg-slate-950/60 p-1.5 rounded-lg border border-slate-800/60">
                                    "{{ $m['observaciones'] }}"
                                </p>
                            @endif
                        @else
                            <p class="text-[11px] text-emerald-400/80 font-medium flex items-center space-x-1.5">
                                <span>✔</span>
                                <span>Período operativo. Permite facturación e inventario.</span>
                            </p>
                        @endif
                    </div>

                    <!-- Botones de Acción -->
                    <div class="pt-2 border-t border-slate-800 flex items-center justify-end space-x-2">
                        @if(!$m['es_cerrado'])
                            <button type="button" 
                                    wire:click="abrirModalCierre({{ $numMes }})"
                                    class="w-full py-2 bg-rose-950/70 hover:bg-rose-900 text-rose-300 hover:text-white rounded-xl text-xs font-black border border-rose-800/60 transition shadow-sm cursor-pointer flex items-center justify-center space-x-1.5">
                                <span>🔒</span>
                                <span>Cerrar Período</span>
                            </button>
                        @else
                            @if($esSuperAdmin)
                                <button type="button" 
                                        wire:click="abrirModalReapertura({{ $numMes }})"
                                        class="w-full py-2 bg-indigo-950/70 hover:bg-indigo-600 text-indigo-300 hover:text-white rounded-xl text-xs font-black border border-indigo-700/60 transition shadow-sm cursor-pointer flex items-center justify-center space-x-1.5">
                                    <span>🔓</span>
                                    <span>Reabrir (SuperAdmin)</span>
                                </button>
                            @else
                                <span class="w-full py-1.5 text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider block bg-slate-950/60 rounded-lg border border-slate-800">
                                    Bloqueado
                                </span>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </main>

    <!-- MODAL DE CIERRE DE PERÍODO -->
    @if($mostrarModalCierre)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
             x-data
             @keydown.window.escape="$wire.cerrarModalCierre()">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                <!-- Header -->
                <div class="px-6 py-4 bg-gradient-to-r from-rose-950 via-slate-900 to-slate-900 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="p-2.5 bg-rose-500/20 text-rose-400 border border-rose-500/30 rounded-2xl text-xl">🔒</span>
                        <div>
                            <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                Cerrar Período Fiscal: Mes {{ $mesCierre }} / {{ $anioSeleccionado }}
                            </h3>
                            <p class="text-[11px] text-slate-400">Bloqueo duro contra nuevas transacciones contables</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalCierre" class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">&times;</button>
                </div>

                <!-- Form -->
                <div class="p-6 space-y-4">
                    <div class="p-3 bg-amber-500/10 border border-amber-500/30 rounded-xl text-amber-300 text-xs space-y-1">
                        <p class="font-bold flex items-center space-x-1.5">
                            <span>⚠</span>
                            <span>Atención: Acción de Alto Impacto Contable</span>
                        </p>
                        <p class="text-[11px] text-slate-300">
                            Una vez cerrado este mes, ningún operador ni administrador podrá emitir facturas, notas de crédito, registrar compras ni ajustar inventarios con fecha de este período.
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">
                            Observaciones de Cierre (Opcional):
                        </label>
                        <textarea wire:model="observacionesCierre" 
                                  rows="3" 
                                  placeholder="Ej: Cierre mensual verificado. Libros de compra y venta SENIAT conciliados al 100%..."
                                  class="w-full bg-slate-950 border border-slate-700 rounded-xl p-3 text-xs text-white focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-6 py-4 bg-slate-950 border-t border-slate-800 flex justify-end space-x-3">
                    <button type="button" wire:click="cerrarModalCierre" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition cursor-pointer">
                        Cancelar
                    </button>
                    <button type="button" wire:click="ejecutarCierre" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-500 text-white text-xs font-black rounded-xl shadow-lg shadow-rose-600/30 transition cursor-pointer flex items-center space-x-2">
                        <span>🔒</span>
                        <span>Confirmar Cierre Fiscal</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL DE REAPERTURA EXCEPCIONAL (SUPER ADMINISTRADOR) -->
    @if($mostrarModalReapertura)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
             x-data
             @keydown.window.escape="$wire.cerrarModalReapertura()">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                <!-- Header -->
                <div class="px-6 py-4 bg-gradient-to-r from-indigo-950 via-slate-900 to-slate-900 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="p-2.5 bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 rounded-2xl text-xl">🔓</span>
                        <div>
                            <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                Reapertura Excepcional: Mes {{ $mesReapertura }} / {{ $anioSeleccionado }}
                            </h3>
                            <p class="text-[11px] text-amber-400 font-bold">Autorización Exclusiva de Super Administrador</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalReapertura" class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">&times;</button>
                </div>

                <!-- Form -->
                <div class="p-6 space-y-4">
                    <div class="p-3 bg-indigo-500/10 border border-indigo-500/30 rounded-xl text-indigo-300 text-xs space-y-1">
                        <p class="font-bold flex items-center space-x-1.5">
                            <span>🛡️</span>
                            <span>Registro Forense Inalterable</span>
                        </p>
                        <p class="text-[11px] text-slate-300">
                            Esta operación quedará registrada permanentemente en la bitácora <code>audit_logs</code> indicando la identidad del Super Administrador, la IP, el sello de tiempo y el motivo obligatorio ingresado.
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">
                            Motivo Justificado de Reapertura: <span class="text-rose-400">*</span>
                        </label>
                        <textarea wire:model="motivoReapertura" 
                                  rows="3" 
                                  placeholder="Indique detalladamente el motivo fiscal, auditoría o corrección que justifica la reapertura..."
                                  class="w-full bg-slate-950 border border-slate-700 rounded-xl p-3 text-xs text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-6 py-4 bg-slate-950 border-t border-slate-800 flex justify-end space-x-3">
                    <button type="button" wire:click="cerrarModalReapertura" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition cursor-pointer">
                        Cancelar
                    </button>
                    <button type="button" wire:click="ejecutarReapertura" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black rounded-xl shadow-lg shadow-indigo-600/30 transition cursor-pointer flex items-center space-x-2">
                        <span>🔓</span>
                        <span>Confirmar Reapertura</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
    </div>
</div>
