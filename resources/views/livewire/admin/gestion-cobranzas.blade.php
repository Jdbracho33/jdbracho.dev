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
    <x-barra-lateral moduloActivo="cobranzas" />

    <!-- Área de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>💵</span>
                    <span>Gestión de Cobranzas y Cuentas por Cobrar (CxC)</span>
                </h1>
                <p class="text-xs text-slate-400">Control de cartera, vencimientos, abonos multi-moneda y diferencial cambiario automático</p>
            </div>

            <div class="bg-slate-950 px-4 py-2 rounded-xl border border-slate-800 text-xs flex items-center space-x-2">
                <span class="text-slate-400">Tasa de Cambio Vigente:</span>
                <strong class="text-emerald-400 font-mono">Bs. {{ number_format($tasaCambioActual, 4) }}</strong>
            </div>
        </header>

        <main class="p-6 max-w-7xl mx-auto w-full space-y-6">
            
            <!-- Barra de Pestañas -->
            <div class="flex items-center space-x-2 border-b border-slate-800 pb-3">
                <button type="button" 
                        wire:click="cambiarPestana('cxc')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'cxc' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>💳</span>
                    <span>Cuentas por Cobrar</span>
                </button>
                <button type="button" 
                        wire:click="cambiarPestana('antiguedad')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'antiguedad' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>📊</span>
                    <span>Antigüedad de Saldos</span>
                </button>
                @if($clienteEstadoCuentaId)
                    <button type="button" 
                            wire:click="cambiarPestana('estado_cuenta')"
                            class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'estado_cuenta' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>👤</span>
                        <span>Estado de Cuenta (Cliente)</span>
                    </button>
                @endif
            </div>

            <!-- PESTAÑA 1: LISTADO DE CUENTAS POR COBRAR -->
            @if($pestanaActiva === 'cxc')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
                    <div class="flex-1 w-full flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busqueda"
                               placeholder="Buscar por cliente, cédula/RIF o factura..."
                               class="w-full sm:w-80 bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">

                        <select wire:model.live="filtroClienteId" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            <option value="">-- Todos los Clientes --</option>
                            @foreach($clientes as $cl)
                                <option value="{{ $cl->id }}">{{ $cl->nombre_razon_social }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="filtroEstado" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            <option value="">-- Todos los Estados --</option>
                            <option value="PENDIENTE">PENDIENTE</option>
                            <option value="PARCIAL">PARCIAL</option>
                            <option value="VENCIDA">VENCIDA</option>
                            <option value="PAGADA">PAGADA</option>
                        </select>
                    </div>

                    <div class="text-xs text-slate-400">
                        Cuentas en cartera: <strong class="text-white">{{ $cuentasPorCobrar instanceof \Illuminate\Pagination\LengthAwarePaginator ? $cuentasPorCobrar->total() : 0 }}</strong>
                    </div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px] text-left text-xs border-collapse">
                            <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">Cliente</th>
                                    <th class="py-3 px-4">Factura Origen</th>
                                    <th class="py-3 px-4">Emisión</th>
                                    <th class="py-3 px-4">Vencimiento</th>
                                    <th class="py-3 px-4 text-right">Monto Original</th>
                                    <th class="py-3 px-4 text-right">Abonado</th>
                                    <th class="py-3 px-4 text-right">Saldo Restante</th>
                                    <th class="py-3 px-4 text-center">Estado</th>
                                    <th class="py-3 px-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @forelse($cuentasPorCobrar as $cxc)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-semibold text-white">
                                            {{ $cxc->cliente->nombre_razon_social ?? 'Cliente Desconocido' }}
                                            <div class="text-[10px] text-slate-500">{{ $cxc->cliente->tipo_documento ?? '' }}-{{ $cxc->cliente->numero_documento ?? '' }}</div>
                                        </td>
                                        <td class="py-3 px-4 font-mono font-bold text-indigo-400">
                                            {{ $cxc->factura->numero_factura ?? "CXC-{$cxc->id}" }}
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-400">{{ $cxc->fecha_emision->format('d/m/Y') }}</td>
                                        <td class="py-3 px-4 font-mono text-amber-400 font-bold">{{ $cxc->fecha_vencimiento->format('d/m/Y') }}</td>
                                        <td class="py-3 px-4 text-right font-mono text-slate-300">
                                            Bs. {{ number_format($cxc->monto_total, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-emerald-400">
                                            Bs. {{ number_format($cxc->monto_abonado, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-rose-400">
                                            Bs. {{ number_format($cxc->monto_restante, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $cxc->estado === 'PAGADA' ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : ($cxc->estado === 'PARCIAL' ? 'bg-amber-950 text-amber-300 border-amber-800' : 'bg-rose-950 text-rose-300 border-rose-800') }}">
                                                {{ $cxc->estado }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <div class="inline-flex items-center space-x-1">
                                                @if($cxc->estado !== 'PAGADA')
                                                    <button type="button" 
                                                            wire:click="abrirModalCobro({{ $cxc->id }})"
                                                            class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg font-bold text-[11px] transition shadow">
                                                        💵 Cobrar
                                                    </button>
                                                @endif

                                                <button type="button" 
                                                        wire:click="verEstadoCuenta({{ $cxc->cliente_id }})"
                                                        class="px-2 py-1 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg text-[11px] transition">
                                                    📄 Estado
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="py-8 text-center text-slate-500">
                                            No se encontraron cuentas por cobrar con los filtros especificados.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($cuentasPorCobrar instanceof \Illuminate\Pagination\LengthAwarePaginator && $cuentasPorCobrar->hasPages())
                        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                            {{ $cuentasPorCobrar->links() }}
                        </div>
                    @endif
                </div>

            <!-- PESTAÑA 2: REPORTE DE ANTIGÜEDAD DE SALDOS -->
            @elseif($pestanaActiva === 'antiguedad')
                @php
                    $totales = $reporteAntiguedad['totales'] ?? [
                        'vigente' => 0, 'de_1_a_15' => 0, 'de_16_a_30' => 0, 'mas_de_30' => 0, 'total_general' => 0
                    ];
                    $clientesDetalle = $reporteAntiguedad['detalle_clientes'] ?? [];
                @endphp

                <!-- Tarjetas KPI de Rangos de Vencimiento -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-sm">
                        <span class="text-[10px] text-emerald-400 font-bold uppercase block">Corriente / Vigente</span>
                        <div class="text-lg font-mono font-bold text-white mt-1">Bs. {{ number_format($totales['vigente'], 2) }}</div>
                        <span class="text-[10px] text-slate-500">Dentro del plazo</span>
                    </div>

                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-sm">
                        <span class="text-[10px] text-amber-400 font-bold uppercase block">Vencido 1 a 15 Días</span>
                        <div class="text-lg font-mono font-bold text-amber-300 mt-1">Bs. {{ number_format($totales['de_1_a_15'], 2) }}</div>
                        <span class="text-[10px] text-slate-500">Mora temprana</span>
                    </div>

                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-sm">
                        <span class="text-[10px] text-orange-400 font-bold uppercase block">Vencido 16 a 30 Días</span>
                        <div class="text-lg font-mono font-bold text-orange-300 mt-1">Bs. {{ number_format($totales['de_16_a_30'], 2) }}</div>
                        <span class="text-[10px] text-slate-500">Mora intermedia</span>
                    </div>

                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-sm">
                        <span class="text-[10px] text-rose-400 font-bold uppercase block">Vencido +30 Días</span>
                        <div class="text-lg font-mono font-bold text-rose-300 mt-1">Bs. {{ number_format($totales['mas_de_30'], 2) }}</div>
                        <span class="text-[10px] text-slate-500">Mora crítica</span>
                    </div>

                    <div class="bg-indigo-950/40 border border-indigo-800/60 rounded-2xl p-4 shadow-sm">
                        <span class="text-[10px] text-indigo-300 font-bold uppercase block">Total Cartera Pendiente</span>
                        <div class="text-lg font-mono font-bold text-indigo-200 mt-1">Bs. {{ number_format($totales['total_general'], 2) }}</div>
                        <span class="text-[10px] text-indigo-400">Total exigible</span>
                    </div>
                </div>

                <!-- Tabla de Detalle por Cliente -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[850px] text-left text-xs border-collapse">
                            <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">Cliente / RIF</th>
                                    <th class="py-3 px-4 text-right">Vigente</th>
                                    <th class="py-3 px-4 text-right">1 - 15 Días</th>
                                    <th class="py-3 px-4 text-right">16 - 30 Días</th>
                                    <th class="py-3 px-4 text-right">+30 Días</th>
                                    <th class="py-3 px-4 text-right">Total Deuda</th>
                                    <th class="py-3 px-4 text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @forelse($clientesDetalle as $cd)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-semibold text-white">
                                            {{ $cd['nombre'] }}
                                            <div class="text-[10px] text-slate-500">{{ $cd['documento'] }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-emerald-400">
                                            {{ $cd['vigente'] > 0 ? 'Bs. ' . number_format($cd['vigente'], 2) : '-' }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-amber-400">
                                            {{ $cd['de_1_a_15'] > 0 ? 'Bs. ' . number_format($cd['de_1_a_15'], 2) : '-' }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-orange-400">
                                            {{ $cd['de_16_a_30'] > 0 ? 'Bs. ' . number_format($cd['de_16_a_30'], 2) : '-' }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-rose-400 font-bold">
                                            {{ $cd['mas_de_30'] > 0 ? 'Bs. ' . number_format($cd['mas_de_30'], 2) : '-' }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-slate-200">
                                            Bs. {{ number_format($cd['total_deuda'], 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="verEstadoCuenta({{ $cd['cliente_id'] }})"
                                                    class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-indigo-300 rounded-lg text-xs font-medium">
                                                Ver Detalle
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-8 text-center text-slate-500">
                                            No hay saldos pendientes en cartera actualmente.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- PESTAÑA 3: ESTADO DE CUENTA INDIVIDUAL DE CLIENTE -->
            @elseif($pestanaActiva === 'estado_cuenta' && !empty($datosEstadoCuenta))
                @php
                    $cl = $datosEstadoCuenta['cliente'] ?? null;
                    $cuentasCli = $datosEstadoCuenta['cuentas'] ?? [];
                @endphp
                <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-800 gap-4">
                        <div>
                            <span class="text-xs text-indigo-400 uppercase font-bold tracking-wider">Estado de Cuenta Oficial</span>
                            <h2 class="text-base font-bold text-white mt-1">{{ $cl?->nombre_razon_social }}</h2>
                            <p class="text-xs text-slate-400">{{ $cl?->tipo_documento }}-{{ $cl?->numero_documento }} | {{ $cl?->telefono }} | {{ $cl?->email }}</p>
                        </div>

                        <div class="flex items-center space-x-4">
                            <div class="text-right">
                                <span class="text-[10px] text-slate-400 uppercase block">Saldo Total Pendiente</span>
                                <span class="text-base font-mono font-bold text-rose-400">Bs. {{ number_format($datosEstadoCuenta['total_pendiente'] ?? 0, 2) }}</span>
                            </div>
                            <button type="button" onclick="window.print()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-medium">
                                🖨️ Imprimir
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="py-2.5 px-4">Factura</th>
                                    <th class="py-2.5 px-4">Emisión</th>
                                    <th class="py-2.5 px-4">Vencimiento</th>
                                    <th class="py-2.5 px-4 text-right">Total Facturado</th>
                                    <th class="py-2.5 px-4 text-right">Total Cobrado</th>
                                    <th class="py-2.5 px-4 text-right">Saldo Restante</th>
                                    <th class="py-2.5 px-4 text-center">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @forelse($cuentasCli as $cx)
                                    <tr>
                                        <td class="py-2.5 px-4 font-mono font-bold text-indigo-400">{{ $cx->factura->numero_factura ?? "CXC-{$cx->id}" }}</td>
                                        <td class="py-2.5 px-4 text-slate-400">{{ $cx->fecha_emision->format('d/m/Y') }}</td>
                                        <td class="py-2.5 px-4 text-amber-400">{{ $cx->fecha_vencimiento->format('d/m/Y') }}</td>
                                        <td class="py-2.5 px-4 text-right font-mono text-slate-300">Bs. {{ number_format($cx->monto_total, 2) }}</td>
                                        <td class="py-2.5 px-4 text-right font-mono text-emerald-400">Bs. {{ number_format($cx->monto_abonado, 2) }}</td>
                                        <td class="py-2.5 px-4 text-right font-mono font-bold text-rose-400">Bs. {{ number_format($cx->monto_restante, 2) }}</td>
                                        <td class="py-2.5 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $cx->estado === 'PAGADA' ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : 'bg-rose-950 text-rose-300 border-rose-800' }}">
                                                {{ $cx->estado }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-6 text-center text-slate-500">No hay movimientos a crédito para este cliente.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

        </main>
    </div>

    <!-- Modal para Cobro / Abono de Cliente con Diferencial Cambiario -->
    @if($mostrarModalCobro)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>💵</span>
                        <span>Registrar Cobro / Abono de Cliente</span>
                    </h3>
                    <button wire:click="$set('mostrarModalCobro', false)" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="procesarCobro" class="p-6 space-y-4 text-xs overflow-y-auto">
                    
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Moneda del Abono:</label>
                            <select wire:model.live="monedaAbono" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white font-bold">
                                <option value="USD">💵 Dólares (USD)</option>
                                <option value="BS">🇻🇪 Bolívares (Bs)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Tasa de Cambio Cobro:</label>
                            <input type="number" step="0.0001" min="0.0001" wire:model.live.debounce.300ms="tasaCambioActual" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-emerald-400 font-mono font-bold">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Monto a Cobrar (en {{ $monedaAbono }}):</label>
                        <input type="number" step="0.01" min="0.01" wire:model.live.debounce.300ms="montoAbono" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-base text-emerald-400 font-mono font-bold">
                        @error('montoAbono') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <!-- Cuadro Explicativo de Diferencial Cambiario -->
                    @if($monedaAbono === 'USD')
                        <div class="bg-slate-950 p-4 rounded-2xl border border-slate-800 space-y-2">
                            <div class="flex justify-between text-[11px]">
                                <span class="text-slate-400">Equivalente ingresado en Bolívares:</span>
                                <strong class="text-white font-mono">Bs. {{ number_format($calculoDiferencial['monto_bs'] ?? 0, 2) }}</strong>
                            </div>
                            <div class="flex justify-between text-[11px]">
                                <span class="text-slate-400">Tasa al emitir la factura original:</span>
                                <span class="text-slate-300 font-mono">Bs. {{ number_format($calculoDiferencial['tasa_factura'] ?? 0, 4) }}</span>
                            </div>
                            <div class="flex justify-between text-[11px] pt-1 border-t border-slate-800">
                                <span class="text-slate-400">Impacto por Diferencial Cambiario:</span>
                                @if(($calculoDiferencial['tipo'] ?? '') === 'ganancia')
                                    <strong class="text-emerald-400 font-mono">+Bs. {{ number_format($calculoDiferencial['diferencial'], 2) }} (Ganancia)</strong>
                                @elseif(($calculoDiferencial['tipo'] ?? '') === 'perdida')
                                    <strong class="text-rose-400 font-mono">-Bs. {{ number_format(abs($calculoDiferencial['diferencial']), 2) }} (Pérdida)</strong>
                                @else
                                    <span class="text-slate-400 font-mono">Bs. 0.00</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Método de Pago:</label>
                        <select wire:model="metodoPagoCobroId" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            @foreach($metodosPago as $mp)
                                <option value="{{ $mp->id }}">{{ $mp->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Referencia Bancaria / Comprobante:</label>
                        <input type="text" wire:model="referenciaCobro" placeholder="Ej: PAGO-MOVIL-849204" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Notas / Observaciones:</label>
                        <textarea wire:model="notasCobro" rows="2" placeholder="Detalles de la cobranza o cliente..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white"></textarea>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t border-slate-800">
                        <button type="button" wire:click="$set('mostrarModalCobro', false)" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl">Cancelar</button>
                        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-lg shadow-emerald-600/30">Procesar Cobranza</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
