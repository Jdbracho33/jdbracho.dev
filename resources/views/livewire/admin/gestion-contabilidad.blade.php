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
    <x-barra-lateral moduloActivo="contabilidad" />

    <!-- Área de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>📊</span>
                    <span>Contabilidad Automatizada y Estados Financieros</span>
                </h1>
                <p class="text-xs text-slate-400">Catálogo de cuentas jerárquico, asientos manuales de diario, P&L, balance general y comprobación</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-boton-glosario modulo="contabilidad" />

                <!-- Selector de Pestañas -->
                <div class="flex flex-wrap items-center gap-1.5 bg-slate-950 p-1 rounded-xl border border-slate-800 text-xs">
                    <button type="button" 
                            wire:click="cambiarPestana('plan')"
                            class="px-3 py-1.5 rounded-lg font-bold transition {{ $pestanaActiva === 'plan' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                        📁 Cuentas
                    </button>
                    <button type="button" 
                            wire:click="cambiarPestana('diario')"
                            class="px-3 py-1.5 rounded-lg font-bold transition {{ $pestanaActiva === 'diario' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                        📜 Libro Diario
                    </button>
                    <button type="button" 
                            wire:click="cambiarPestana('nuevo_asiento')"
                            class="px-3 py-1.5 rounded-lg font-bold transition {{ $pestanaActiva === 'nuevo_asiento' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                        ➕ Asiento Manual
                    </button>
                    <button type="button" 
                            wire:click="cambiarPestana('estados')"
                            class="px-3 py-1.5 rounded-lg font-bold transition {{ $pestanaActiva === 'estados' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                        📈 Estados Financieros
                    </button>
                    <button type="button" 
                            wire:click="cambiarPestana('auditoria')"
                            class="px-3 py-1.5 rounded-lg font-bold transition {{ $pestanaActiva === 'auditoria' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                        🔍 Logs
                    </button>
                </div>
            </div>
        </header>

        <main class="p-6 max-w-7xl mx-auto w-full space-y-6">
            
            <!-- PESTAÑA 1: CATÁLOGO DE CUENTAS CONTABLES -->
            @if($pestanaActiva === 'plan')
                <div class="space-y-4">
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busquedaCuenta"
                               placeholder="Filtrar por código (ej: 1.1) o nombre de cuenta..."
                               class="w-full sm:w-96 bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        
                        <div class="flex items-center space-x-3">
                            <span class="text-xs text-slate-400">Total cuentas: <strong class="text-white">{{ $cuentas->count() }}</strong></span>
                            <button type="button" 
                                    wire:click="abrirModalCuenta" 
                                    class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center space-x-1 shadow transition">
                                <span>➕</span>
                                <span>Nueva Cuenta</span>
                            </button>
                        </div>
                    </div>

                    <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-x-auto shadow-xl">
                        <table class="w-full min-w-[700px] text-left border-collapse text-xs">
                            <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase font-semibold">
                                <tr>
                                    <th class="py-3 px-4">Código Contable</th>
                                    <th class="py-3 px-4">Nombre de la Cuenta</th>
                                    <th class="py-3 px-4">Tipo</th>
                                    <th class="py-3 px-4">Naturaleza</th>
                                    <th class="py-3 px-4 text-center">Nivel</th>
                                    <th class="py-3 px-4 text-center">Movimientos</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @foreach($cuentas as $cta)
                                    <tr class="hover:bg-slate-800/50 transition {{ $cta->nivel <= 2 ? 'bg-slate-950/40 font-bold' : '' }}">
                                        <td class="py-2.5 px-4 font-mono {{ $cta->nivel === 1 ? 'text-indigo-400 font-extrabold text-sm' : ($cta->nivel === 2 ? 'text-indigo-300' : 'text-slate-400 pl-' . min(12, $cta->nivel * 2)) }}">
                                            {{ $cta->codigo }}
                                        </td>
                                        <td class="py-2.5 px-4 text-white">
                                            <span style="margin-left: {{ ($cta->nivel - 1) * 12 }}px">
                                                {{ $cta->nombre }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-4">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded border 
                                                {{ $cta->tipo === 'ACTIVO' ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : 
                                                  ($cta->tipo === 'PASIVO' ? 'bg-rose-950 text-rose-300 border-rose-800' : 
                                                  ($cta->tipo === 'PATRIMONIO' ? 'bg-amber-950 text-amber-300 border-amber-800' : 
                                                  ($cta->tipo === 'INGRESO' ? 'bg-sky-950 text-sky-300 border-sky-800' : 'bg-purple-950 text-purple-300 border-purple-800'))) }}">
                                                {{ $cta->tipo }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-4 font-mono text-[10px] text-slate-400">{{ $cta->naturaleza }}</td>
                                        <td class="py-2.5 px-4 text-center font-mono text-slate-400">{{ $cta->nivel }}</td>
                                        <td class="py-2.5 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $cta->permite_movimiento ? 'bg-emerald-950 text-emerald-400 border border-emerald-800' : 'bg-slate-800 text-slate-500' }}">
                                                {{ $cta->permite_movimiento ? 'AUXILIAR (SÍ)' : 'MAYOR (NO)' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- PESTAÑA 2: LIBRO DIARIO (COMPROBANTES Y ASIENTOS) -->
            @elseif($pestanaActiva === 'diario')
                <div class="space-y-4">
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busquedaAsiento"
                               placeholder="Buscar asiento por número (ej: AS-0001), concepto o documento..."
                               class="w-full sm:w-96 bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <span class="text-xs text-slate-400">Total comprobantes: <strong class="text-white">{{ $comprobantes->total() }}</strong></span>
                    </div>

                    <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-x-auto shadow-xl">
                        <table class="w-full min-w-[700px] text-left border-collapse text-xs">
                            <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase font-semibold">
                                <tr>
                                    <th class="py-3 px-4">Nº Asiento</th>
                                    <th class="py-3 px-4">Fecha</th>
                                    <th class="py-3 px-4">Concepto / Glosa</th>
                                    <th class="py-3 px-4">Módulo Origen</th>
                                    <th class="py-3 px-4 text-right">Total Debe</th>
                                    <th class="py-3 px-4 text-right">Total Haber</th>
                                    <th class="py-3 px-4 text-center">Partida Doble</th>
                                    <th class="py-3 px-4 text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @forelse($comprobantes as $comp)
                                    <tr class="hover:bg-slate-800/50 transition">
                                        <td class="py-3 px-4 font-mono font-bold text-indigo-400">{{ $comp->numero_asiento }}</td>
                                        <td class="py-3 px-4 font-mono text-slate-300">{{ $comp->fecha->format('d/m/Y') }}</td>
                                        <td class="py-3 px-4 text-white font-medium">
                                            {{ $comp->concepto }}
                                            @if($comp->documento_referencia)
                                                <span class="text-[10px] text-slate-400 font-mono block">Doc: {{ $comp->documento_referencia }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">
                                                {{ $comp->modulo_origen }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-white">
                                            Bs. {{ number_format($comp->total_debe, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-white">
                                            Bs. {{ number_format($comp->total_haber, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-950 text-emerald-300 border border-emerald-800">
                                                CUADRADO ✓
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="verComprobante({{ $comp->id }})"
                                                    class="px-3 py-1 bg-slate-800 hover:bg-indigo-600 text-slate-300 hover:text-white rounded-lg text-xs font-semibold border border-slate-700 transition">
                                                Ver Detalle
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-12 text-center text-slate-500">No se han generado asientos de diario aún.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                            {{ $comprobantes->links() }}
                        </div>
                    </div>
                </div>

            <!-- PESTAÑA 3: ASIENTO MANUAL DE DIARIO -->
            @elseif($pestanaActiva === 'nuevo_asiento')
                <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-6">
                    <div class="border-b border-slate-800 pb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-white flex items-center space-x-2">
                                <span>➕</span>
                                <span>Registro de Asiento Manual de Diario</span>
                            </h2>
                            <p class="text-xs text-slate-400">Ingreso manual de partidas contables con validación estricta de partida doble (Debe == Haber)</p>
                        </div>
                    </div>

                    <form wire:submit="guardarAsientoManual" class="space-y-6 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-slate-950/60 p-4 rounded-2xl border border-slate-800">
                            <div>
                                <label class="block font-semibold text-slate-400 mb-1">Fecha Contable:</label>
                                <input type="date" wire:model="asientoFecha" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                                @error('asientoFecha') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-slate-400 mb-1">Concepto / Glosa:</label>
                                <input type="text" wire:model="asientoConcepto" placeholder="Ej: Ajuste de amortización de póliza de seguros..." class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                                @error('asientoConcepto') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Renglones de Cuentas -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                    <span>📑</span>
                                    <span>Líneas de Cuentas Contables</span>
                                </h3>

                                <button type="button" 
                                        wire:click="agregarLineaAsiento" 
                                        class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-indigo-400 font-bold rounded-xl text-xs flex items-center space-x-1 border border-slate-700 transition">
                                    <span>➕</span>
                                    <span>Agregar Línea</span>
                                </button>
                            </div>

                            <div class="bg-slate-950 rounded-2xl border border-slate-800 overflow-x-auto">
                                <table class="w-full min-w-[750px] text-left text-xs border-collapse">
                                    <thead class="bg-slate-900 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                        <tr>
                                            <th class="py-2.5 px-3">Cuenta Contable</th>
                                            <th class="py-2.5 px-3">Referencia / Glosa Individual</th>
                                            <th class="py-2.5 px-3 text-right w-36">Débito (Debe)</th>
                                            <th class="py-2.5 px-3 text-right w-36">Crédito (Haber)</th>
                                            <th class="py-2.5 px-3 text-center w-14">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800">
                                        @foreach($lineasAsiento as $idx => $linea)
                                            <tr>
                                                <td class="py-2 px-3">
                                                    <select wire:model.live="lineasAsiento.{{ $idx }}.cuenta_id" class="w-full bg-slate-900 border border-slate-800 rounded-lg px-2.5 py-1.5 text-xs text-white">
                                                        @foreach($cuentasAuxiliares as $ca)
                                                            <option value="{{ $ca->id }}">{{ $ca->codigo }} - {{ $ca->nombre }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td class="py-2 px-3">
                                                    <input type="text" wire:model="lineasAsiento.{{ $idx }}.referencia" placeholder="Ref opcional" class="w-full bg-slate-900 border border-slate-800 rounded-lg px-2 py-1.5 text-xs text-white">
                                                </td>
                                                <td class="py-2 px-3 text-right">
                                                    <input type="number" step="0.01" min="0" wire:model.live.debounce.300ms="lineasAsiento.{{ $idx }}.debito" class="w-full bg-slate-900 border border-slate-800 text-right rounded-lg py-1.5 px-2 text-xs text-emerald-400 font-mono font-bold">
                                                </td>
                                                <td class="py-2 px-3 text-right">
                                                    <input type="number" step="0.01" min="0" wire:model.live.debounce.300ms="lineasAsiento.{{ $idx }}.credito" class="w-full bg-slate-900 border border-slate-800 text-right rounded-lg py-1.5 px-2 text-xs text-rose-400 font-mono font-bold">
                                                </td>
                                                <td class="py-2 px-3 text-center">
                                                    <button type="button" 
                                                            wire:click="eliminarLineaAsiento({{ $idx }})" 
                                                            class="text-rose-400 hover:text-rose-300 text-base font-bold">&times;</button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Barra de Cuadre de Partida Doble -->
                        <div class="flex flex-col sm:flex-row justify-between items-center bg-slate-950 p-5 rounded-2xl border border-slate-800 gap-4">
                            <div class="flex items-center space-x-3">
                                @if($totalesAsiento['cuadrado'])
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-950 text-emerald-300 border border-emerald-800 flex items-center space-x-1">
                                        <span>✓</span>
                                        <span>Partida Doble Cuadrada Exactor</span>
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-950 text-rose-300 border border-rose-800 flex items-center space-x-1">
                                        <span>✕</span>
                                        <span>Descuadrado por: Bs. {{ number_format($totalesAsiento['diferencia'], 2) }}</span>
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center space-x-6">
                                <div class="text-right">
                                    <span class="text-[10px] text-slate-400 uppercase block font-bold">Total Debe</span>
                                    <div class="text-sm font-mono font-bold text-emerald-400">Bs. {{ number_format($totalesAsiento['total_debe'], 2) }}</div>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-slate-400 uppercase block font-bold">Total Haber</span>
                                    <div class="text-sm font-mono font-bold text-rose-400">Bs. {{ number_format($totalesAsiento['total_haber'], 2) }}</div>
                                </div>

                                <button type="submit" 
                                        @if(!$totalesAsiento['cuadrado']) disabled @endif
                                        class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-40 text-white font-bold rounded-xl text-xs transition shadow-lg shadow-indigo-600/30">
                                    Guardar Asiento
                                </button>
                            </div>
                        </div>

                    </form>
                </div>

            <!-- PESTAÑA 4: ESTADOS FINANCIEROS (BALANCE DE COMPROBACIÓN, P&L, BALANCE GENERAL) -->
            @elseif($pestanaActiva === 'estados')
                <div class="space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-800 gap-4">
                        <!-- Subpestañas de Estados Financieros -->
                        <div class="flex items-center space-x-2">
                            <button type="button" 
                                    wire:click="$set('subpestanaEstados', 'comprobacion')"
                                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $subpestanaEstados === 'comprobacion' ? 'bg-indigo-600 text-white shadow' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
                                Balance de Comprobación
                            </button>
                            <button type="button" 
                                    wire:click="$set('subpestanaEstados', 'resultados')"
                                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $subpestanaEstados === 'resultados' ? 'bg-indigo-600 text-white shadow' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
                                Estado de Resultados (P&L)
                            </button>
                            <button type="button" 
                                    wire:click="$set('subpestanaEstados', 'balance_general')"
                                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $subpestanaEstados === 'balance_general' ? 'bg-indigo-600 text-white shadow' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
                                Balance General
                            </button>
                        </div>

                        <!-- Botón Exportar CSV -->
                        <button type="button" 
                                wire:click="exportarCsv('{{ $subpestanaEstados }}')"
                                class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs flex items-center space-x-1.5 shadow transition">
                            <span>📥</span>
                            <span>EXPORTAR A CSV</span>
                        </button>
                    </div>

                    <!-- SUB-PESTAÑA: BALANCE DE COMPROBACIÓN -->
                    @if($subpestanaEstados === 'comprobacion')
                        @php $bc = $balanceComprobacion; @endphp
                        <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[850px] text-left text-xs border-collapse">
                                    <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                        <tr>
                                            <th class="py-3 px-4">Código</th>
                                            <th class="py-3 px-4">Cuenta Contable</th>
                                            <th class="py-3 px-4">Tipo</th>
                                            <th class="py-3 px-4 text-right">Total Débito</th>
                                            <th class="py-3 px-4 text-right">Total Crédito</th>
                                            <th class="py-3 px-4 text-right">Saldo Deudor</th>
                                            <th class="py-3 px-4 text-right">Saldo Acreedor</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800">
                                        @forelse($bc['filas'] ?? [] as $f)
                                            <tr class="hover:bg-slate-800/40 transition">
                                                <td class="py-2.5 px-4 font-mono font-bold text-indigo-400">{{ $f['codigo'] }}</td>
                                                <td class="py-2.5 px-4 font-medium text-white">{{ $f['nombre'] }}</td>
                                                <td class="py-2.5 px-4 text-slate-400">{{ $f['tipo'] }}</td>
                                                <td class="py-2.5 px-4 text-right font-mono text-slate-300">Bs. {{ number_format($f['debito'], 2) }}</td>
                                                <td class="py-2.5 px-4 text-right font-mono text-slate-300">Bs. {{ number_format($f['credito'], 2) }}</td>
                                                <td class="py-2.5 px-4 text-right font-mono text-emerald-400 font-bold">
                                                    {{ $f['saldo_deudor'] > 0 ? 'Bs. ' . number_format($f['saldo_deudor'], 2) : '-' }}
                                                </td>
                                                <td class="py-2.5 px-4 text-right font-mono text-rose-400 font-bold">
                                                    {{ $f['saldo_acreedor'] > 0 ? 'Bs. ' . number_format($f['saldo_acreedor'], 2) : '-' }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="py-8 text-center text-slate-500">No hay movimientos contables registrados en las cuentas auxiliares.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                    <tfoot class="bg-slate-950 border-t-2 border-slate-700 font-bold text-xs">
                                        <tr>
                                            <td colspan="3" class="py-3 px-4 text-slate-300 uppercase">SUMAS Y SALDOS TOTALES:</td>
                                            <td class="py-3 px-4 text-right font-mono text-white">Bs. {{ number_format($bc['total_debe'] ?? 0, 2) }}</td>
                                            <td class="py-3 px-4 text-right font-mono text-white">Bs. {{ number_format($bc['total_haber'] ?? 0, 2) }}</td>
                                            <td class="py-3 px-4 text-right font-mono text-emerald-400">Bs. {{ number_format($bc['total_saldo_deudor'] ?? 0, 2) }}</td>
                                            <td class="py-3 px-4 text-right font-mono text-rose-400">Bs. {{ number_format($bc['total_saldo_acreedor'] ?? 0, 2) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                    <!-- SUB-PESTAÑA: ESTADO DE RESULTADOS (P&L) -->
                    @elseif($subpestanaEstados === 'resultados')
                        @php $er = $estadoResultados; @endphp
                        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl max-w-2xl mx-auto space-y-5">
                            <div class="text-center border-b border-slate-800 pb-3">
                                <h3 class="text-base font-bold text-white">ESTADO DE RESULTADOS (GANANCIAS Y PÉRDIDAS)</h3>
                                <p class="text-xs text-slate-400">Acumulado del ejercicio contable vigente</p>
                            </div>

                            <div class="space-y-3 text-xs">
                                <div class="flex justify-between items-center bg-slate-950 p-3 rounded-xl border border-slate-800">
                                    <span class="font-bold text-emerald-400 uppercase">Ingresos Operacionales (Ventas):</span>
                                    <span class="font-mono font-bold text-sm text-white">Bs. {{ number_format($er['total_ingresos'] ?? 0, 2) }}</span>
                                </div>

                                <div class="flex justify-between items-center bg-slate-950 p-3 rounded-xl border border-slate-800">
                                    <span class="font-bold text-rose-400 uppercase">Costos y Gastos Operacionales:</span>
                                    <span class="font-mono font-bold text-sm text-rose-400">-Bs. {{ number_format($er['total_gastos'] ?? 0, 2) }}</span>
                                </div>

                                <div class="flex justify-between items-center p-4 rounded-2xl border-2 {{ ($er['es_ganancia'] ?? true) ? 'bg-emerald-950/40 border-emerald-600' : 'bg-rose-950/40 border-rose-600' }}">
                                    <span class="text-sm font-bold uppercase text-white">
                                        {{ ($er['es_ganancia'] ?? true) ? 'UTILIDAD NETA DEL EJERCICIO (GANANCIA):' : 'PÉRDIDA NETA DEL EJERCICIO:' }}
                                    </span>
                                    <span class="text-base font-mono font-black {{ ($er['es_ganancia'] ?? true) ? 'text-emerald-400' : 'text-rose-400' }}">
                                        Bs. {{ number_format($er['utilidad_neta'] ?? 0, 2) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                    <!-- SUB-PESTAÑA: BALANCE GENERAL -->
                    @elseif($subpestanaEstados === 'balance_general')
                        @php $bg = $balanceGeneral; @endphp
                        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl max-w-3xl mx-auto space-y-6">
                            <div class="text-center border-b border-slate-800 pb-3">
                                <h3 class="text-base font-bold text-white">BALANCE GENERAL CONSOLIDADO</h3>
                                <p class="text-xs text-slate-400">Ecuación Patrimonial Fundamental: Activo = Pasivo + Patrimonio</p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                                <!-- ACTIVOS -->
                                <div class="space-y-3">
                                    <h4 class="font-bold text-emerald-400 uppercase border-b border-slate-800 pb-1">Activos Totales</h4>
                                    <div class="flex justify-between bg-slate-950 p-3 rounded-xl border border-slate-800">
                                        <span>Total Activos (Bancos, Inventario, CxC):</span>
                                        <strong class="font-mono text-emerald-400">Bs. {{ number_format($bg['total_activos'] ?? 0, 2) }}</strong>
                                    </div>
                                </div>

                                <!-- PASIVO + PATRIMONIO -->
                                <div class="space-y-3">
                                    <h4 class="font-bold text-amber-400 uppercase border-b border-slate-800 pb-1">Pasivos y Patrimonio</h4>
                                    <div class="flex justify-between bg-slate-950 p-2.5 rounded-xl border border-slate-800">
                                        <span>Total Pasivos (CxP, Retenciones):</span>
                                        <strong class="font-mono text-rose-400">Bs. {{ number_format($bg['total_pasivos'] ?? 0, 2) }}</strong>
                                    </div>
                                    <div class="flex justify-between bg-slate-950 p-2.5 rounded-xl border border-slate-800">
                                        <span>Patrimonio Base:</span>
                                        <strong class="font-mono text-slate-300">Bs. {{ number_format($bg['patrimonio_base'] ?? 0, 2) }}</strong>
                                    </div>
                                    <div class="flex justify-between bg-slate-950 p-2.5 rounded-xl border border-slate-800">
                                        <span>Resultado del Ejercicio:</span>
                                        <strong class="font-mono {{ ($bg['utilidad_ejercicio'] ?? 0) >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                            Bs. {{ number_format($bg['utilidad_ejercicio'] ?? 0, 2) }}
                                        </strong>
                                    </div>
                                    <div class="flex justify-between bg-slate-950 p-3 rounded-xl border border-slate-700 font-bold">
                                        <span class="text-white">Total Pasivo + Patrimonio:</span>
                                        <strong class="font-mono text-amber-400">Bs. {{ number_format($bg['total_pasivo_mas_patrimonio'] ?? 0, 2) }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 rounded-xl border text-center text-xs font-bold {{ ($bg['cuadrado'] ?? false) ? 'bg-emerald-950/40 border-emerald-800 text-emerald-300' : 'bg-rose-950/40 border-rose-800 text-rose-300' }}">
                                {{ ($bg['cuadrado'] ?? false) ? '✓ Ecuación Patrimonial Cuadrada Perfectamente' : '✕ Diferencia Patrimonial: Bs. ' . number_format($bg['diferencia'] ?? 0, 2) }}
                            </div>
                        </div>
                    @endif
                </div>

            <!-- PESTAÑA 5: BITÁCORA FORENSE DE AUDITORÍA -->
            @elseif($pestanaActiva === 'auditoria')
                <div class="space-y-4">
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-x-auto shadow-xl">
                        <table class="w-full min-w-[700px] text-left border-collapse text-xs">
                            <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase font-semibold">
                                <tr>
                                    <th class="py-3 px-4">Fecha y Hora</th>
                                    <th class="py-3 px-4">Módulo</th>
                                    <th class="py-3 px-4">Acción Realizada</th>
                                    <th class="py-3 px-4">Tabla / ID</th>
                                    <th class="py-3 px-4">Usuario</th>
                                    <th class="py-3 px-4">Dirección IP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @forelse($bitacoras as $bit)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-2.5 px-4 font-mono text-slate-400">{{ $bit->created_at->format('d/m/Y H:i:s') }}</td>
                                        <td class="py-2.5 px-4 font-bold text-indigo-400">{{ $bit->modulo }}</td>
                                        <td class="py-2.5 px-4 text-white font-medium">{{ $bit->accion }}</td>
                                        <td class="py-2.5 px-4 font-mono text-slate-400">{{ $bit->tabla }} #{{ $bit->registro_id }}</td>
                                        <td class="py-2.5 px-4 text-slate-300">{{ $bit->usuario->nombre ?? 'Sistema' }}</td>
                                        <td class="py-2.5 px-4 font-mono text-slate-500">{{ $bit->direccion_ip }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center text-slate-500">No hay registros de auditoría aún.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                            {{ $bitacoras->links() }}
                        </div>
                    </div>
                </div>
            @endif

        </main>
    </div>

    <!-- Modal Detalle de Asiento Contable -->
    @if($comprobanteActual)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center space-x-2">
                            <span>📜</span>
                            <span>Asiento Contable Nº {{ $comprobanteActual->numero_asiento }}</span>
                        </h3>
                        <p class="text-xs text-slate-400">{{ $comprobanteActual->concepto }} | {{ $comprobanteActual->fecha->format('d/m/Y') }}</p>
                    </div>
                    <button wire:click="cerrarComprobante" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <div class="p-6 space-y-4 text-xs overflow-y-auto">
                    <div class="bg-slate-950 rounded-2xl border border-slate-800 overflow-hidden">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-900 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="py-2.5 px-3">Cuenta Contable</th>
                                    <th class="py-2.5 px-3">Glosa</th>
                                    <th class="py-2.5 px-3 text-right">Debe</th>
                                    <th class="py-2.5 px-3 text-right">Haber</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @foreach($comprobanteActual->detalles as $det)
                                    <tr>
                                        <td class="py-2 px-3">
                                            <span class="font-mono text-indigo-400 font-bold">{{ $det->cuenta->codigo ?? '' }}</span>
                                            <span class="text-white block">{{ $det->cuenta->nombre ?? 'Cuenta' }}</span>
                                        </td>
                                        <td class="py-2 px-3 text-slate-400">{{ $det->referencia_individual }}</td>
                                        <td class="py-2 px-3 text-right font-mono font-bold text-emerald-400">
                                            {{ $det->debito > 0 ? 'Bs. ' . number_format($det->debito, 2) : '-' }}
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono font-bold text-rose-400">
                                            {{ $det->credito > 0 ? 'Bs. ' . number_format($det->credito, 2) : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-slate-900 border-t border-slate-700 font-bold">
                                <tr>
                                    <td colspan="2" class="py-2.5 px-3 text-white uppercase">TOTALES CUADRADOS:</td>
                                    <td class="py-2.5 px-3 text-right font-mono text-emerald-400">Bs. {{ number_format($comprobanteActual->total_debe, 2) }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono text-rose-400">Bs. {{ number_format($comprobanteActual->total_haber, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="p-4 bg-slate-950 border-t border-slate-800 flex justify-end">
                    <button type="button" wire:click="cerrarComprobante" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Crear Nueva Cuenta Contable -->
    @if($mostrarModalCuenta)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-md max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>📁</span>
                        <span>Registrar Cuenta Contable</span>
                    </h3>
                    <button wire:click="$set('mostrarModalCuenta', false)" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="guardarCuenta" class="p-6 space-y-4 text-xs overflow-y-auto">
                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Código Jerárquico:</label>
                        <input type="text" wire:model="nuevaCuentaCodigo" placeholder="Ej: 1.1.01.01.002" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-indigo-400 font-mono font-bold">
                        @error('nuevaCuentaCodigo') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Nombre de la Cuenta:</label>
                        <input type="text" wire:model="nuevaCuentaNombre" placeholder="Ej: Banco Mercantil Cuenta Corriente" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                        @error('nuevaCuentaNombre') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Tipo de Cuenta:</label>
                            <select wire:model.live="nuevaCuentaTipo" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                                <option value="ACTIVO">ACTIVO (Clase 1)</option>
                                <option value="PASIVO">PASIVO (Clase 2)</option>
                                <option value="PATRIMONIO">PATRIMONIO (Clase 3)</option>
                                <option value="INGRESO">INGRESO (Clase 4)</option>
                                <option value="GASTO">GASTO (Clase 5)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Naturaleza:</label>
                            <select wire:model="nuevaCuentaNaturaleza" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                                <option value="DEUDORA">DEUDORA</option>
                                <option value="ACREEDORA">ACREEDORA</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Nivel Jerárquico:</label>
                            <input type="number" min="1" max="8" wire:model="nuevaCuentaNivel" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white text-center font-bold">
                        </div>

                        <div class="flex items-center pt-5">
                            <label class="flex items-center space-x-2 text-slate-300 font-medium cursor-pointer">
                                <input type="checkbox" wire:model="nuevaCuentaPermiteMovimiento" class="rounded border-slate-700 text-indigo-600 focus:ring-0">
                                <span>Auxiliar (Permite Asientos)</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t border-slate-800">
                        <button type="button" wire:click="$set('mostrarModalCuenta', false)" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl">Cancelar</button>
                        <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg shadow-indigo-600/30">Guardar Cuenta</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
