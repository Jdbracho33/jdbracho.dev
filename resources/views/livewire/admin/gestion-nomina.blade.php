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
    <x-barra-lateral moduloActivo="nomina" />

    <!-- Área de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>💼</span>
                    <span>Nómina, Recursos Humanos y Parafiscales</span>
                </h1>
                <p class="text-xs text-slate-400">Liquidación legal venezolana (SSO 4%, SPF 0.5%, FAOV 1%, Cestaticket), recibos y contabilidad</p>
            </div>

            <div class="flex items-center space-x-3">
                <x-boton-glosario modulo="nomina" />

                <button type="button" 
                        wire:click="abrirModalCrear" 
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-indigo-600/30 transition">
                    <span>➕</span>
                    <span>REGISTRAR EMPLEADO</span>
                </button>
            </div>
        </header>

        <main class="p-6 max-w-7xl mx-auto w-full space-y-6">
            
            <!-- Barra de Pestañas -->
            <div class="flex items-center space-x-2 border-b border-slate-800 pb-3">
                <button type="button" 
                        wire:click="cambiarPestana('empleados')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestana === 'empleados' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>👥</span>
                    <span>Fichas de Empleados</span>
                </button>
                <button type="button" 
                        wire:click="cambiarPestana('liquidar')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestana === 'liquidar' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>⚡</span>
                    <span>Liquidar Período de Nómina</span>
                </button>
                <button type="button" 
                        wire:click="cambiarPestana('historial')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestana === 'historial' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>📋</span>
                    <span>Historial de Nóminas</span>
                </button>
            </div>

            <!-- PESTAÑA 1: FICHAS DE EMPLEADOS -->
            @if($pestana === 'empleados')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
                    <div class="w-full sm:w-96">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busqueda"
                               placeholder="Buscar empleado por nombre, apellido o cédula..."
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div class="text-xs text-slate-400">
                        Total empleados: <strong class="text-white">{{ $empleados->total() }}</strong>
                    </div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[850px] text-left text-xs border-collapse">
                            <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">Cédula</th>
                                    <th class="py-3 px-4">Empleado</th>
                                    <th class="py-3 px-4">Cargo / Departamento</th>
                                    <th class="py-3 px-4 text-center">Frecuencia</th>
                                    <th class="py-3 px-4 text-right">Sueldo Base ($)</th>
                                    <th class="py-3 px-4 text-center">Estado</th>
                                    <th class="py-3 px-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @forelse($empleados as $emp)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono font-bold text-indigo-400">{{ $emp->numero_documento }}</td>
                                        <td class="py-3 px-4 font-semibold text-white">
                                            {{ $emp->nombre_completo }}
                                            <div class="text-[10px] text-slate-500">{{ $emp->email ?: ($emp->telefono ?: '') }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-slate-300">
                                            <div>{{ $emp->cargo->nombre ?? 'Sin cargo' }}</div>
                                            <div class="text-[10px] text-slate-500">{{ $emp->cargo->departamento->nombre ?? '' }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-950 text-slate-300 border border-slate-800">
                                                {{ $emp->frecuencia_pago }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-emerald-400">
                                            ${{ number_format($emp->salario_base, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $emp->estado === 'ACTIVO' ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : 'bg-rose-950 text-rose-300 border-rose-800' }}">
                                                {{ $emp->estado }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="abrirModalEditar({{ $emp->id }})"
                                                    class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg text-xs font-medium transition">
                                                ✏️ Editar
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-8 text-center text-slate-500">No se encontraron empleados registrados.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($empleados->hasPages())
                        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                            {{ $empleados->links() }}
                        </div>
                    @endif
                </div>

            <!-- PESTAÑA 2: LIQUIDACIÓN OPERATIVA DE NÓMINA -->
            @elseif($pestana === 'liquidar')
                <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-6">
                    <div class="border-b border-slate-800 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h2 class="text-base font-bold text-white flex items-center space-x-2">
                                <span>⚡</span>
                                <span>Liquidación Operativa de Período de Nómina</span>
                            </h2>
                            <p class="text-xs text-slate-400">Aplica automáticamente asignaciones, Cestaticket, horas extras y deducciones de ley (SSO 4%, SPF 0.5%, FAOV 1%).</p>
                        </div>

                        <button type="button" 
                                wire:click="liquidarNomina"
                                wire:confirm="¿Está seguro de liquidar la nómina de este período? Se generará el asiento contable consolidado."
                                class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-emerald-600/30 transition">
                            <span>💾</span>
                            <span>PROCESAR Y ASENTAR NÓMINA</span>
                        </button>
                    </div>

                    <!-- Datos del Período -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 bg-slate-950/60 p-4 rounded-2xl border border-slate-800">
                        <div>
                            <label class="block font-semibold text-slate-400 text-[11px] mb-1">Código Período:</label>
                            <input type="text" wire:model="codigo_periodo" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-indigo-400 font-mono font-bold">
                        </div>

                        <div class="lg:col-span-2">
                            <label class="block font-semibold text-slate-400 text-[11px] mb-1">Descripción del Período:</label>
                            <input type="text" wire:model="descripcion_periodo" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-400 text-[11px] mb-1">Fecha Inicio:</label>
                            <input type="date" wire:model="fecha_inicio_periodo" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-400 text-[11px] mb-1">Fecha Fin:</label>
                            <input type="date" wire:model="fecha_fin_periodo" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs pt-2">
                        <div class="flex items-center space-x-3">
                            <button type="button" wire:click="seleccionarTodos" class="text-indigo-400 hover:underline font-bold">
                                {{ count($empleadosSeleccionados) === count($empleadosParaLiquidar) ? 'Desmarcar Todos' : 'Marcar Todos los Empleados' }}
                            </button>
                            <span class="text-slate-500">|</span>
                            <span class="text-slate-300">Seleccionados: <strong class="text-white">{{ count($empleadosSeleccionados) }}</strong> de {{ count($empleadosParaLiquidar) }}</span>
                        </div>

                        <div class="flex items-center space-x-2">
                            <span class="text-slate-400 text-[11px]">Bono Cestaticket Mensual (Bs):</span>
                            <input type="number" step="10" wire:model="cestaticket_mensual" class="w-28 bg-slate-950 border border-slate-700 text-center rounded-xl py-1 px-2 text-xs text-amber-300 font-bold">
                        </div>
                    </div>

                    <!-- Tabla de Empleados a Liquidar -->
                    <div class="bg-slate-950 rounded-2xl border border-slate-800 overflow-x-auto">
                        <table class="w-full min-w-[850px] text-left text-xs border-collapse">
                            <thead class="bg-slate-900 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="py-2.5 px-4 w-12 text-center">✓</th>
                                    <th class="py-2.5 px-4">Empleado / Cargo</th>
                                    <th class="py-2.5 px-4 text-right">Salario Mensual</th>
                                    <th class="py-2.5 px-4 text-right">Sueldo Período</th>
                                    <th class="py-2.5 px-4 text-center w-32">Horas Extras</th>
                                    <th class="py-2.5 px-4 text-right">Deducciones Ley (5.5%)</th>
                                    <th class="py-2.5 px-4 text-right">Neto Estimado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @foreach($empleadosParaLiquidar as $emp)
                                    @php
                                        $seleccionado = in_array($emp->id, $empleadosSeleccionados);
                                        $salarioMes = (float) $emp->salario_base;
                                        $salarioPer = $salarioMes * 0.5; // Quincenal
                                        $he = (float) ($horasExtras[$emp->id] ?? 0);
                                        $deduccionesLey = $salarioPer * (0.04 + 0.005 + 0.01); // 5.5%
                                        $cestaticketQuincenal = $cestaticket_mensual * 0.5;
                                        $netoEst = ($salarioPer + $cestaticketQuincenal) - $deduccionesLey;
                                    @endphp
                                    <tr class="hover:bg-slate-900/50 transition {{ $seleccionado ? '' : 'opacity-40' }}">
                                        <td class="py-3 px-4 text-center">
                                            <input type="checkbox" 
                                                   value="{{ $emp->id }}" 
                                                   wire:model.live="empleadosSeleccionados" 
                                                   class="rounded border-slate-700 text-indigo-600 focus:ring-0">
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="font-bold text-white">{{ $emp->nombre_completo }}</div>
                                            <div class="text-[10px] text-slate-500 font-mono">{{ $emp->numero_documento }} | {{ $emp->cargo->nombre ?? '' }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-slate-300">${{ number_format($salarioMes, 2) }}</td>
                                        <td class="py-3 px-4 text-right font-mono text-emerald-400 font-bold">${{ number_format($salarioPer, 2) }}</td>
                                        <td class="py-3 px-4 text-center">
                                            <input type="number" 
                                                   step="0.5" 
                                                   min="0" 
                                                   wire:model.live="horasExtras.{{ $emp->id }}" 
                                                   placeholder="0"
                                                   class="w-20 bg-slate-900 border border-slate-700 text-center rounded-lg py-1 px-2 text-xs text-amber-300 font-bold">
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-rose-400 font-semibold">
                                            -${{ number_format($deduccionesLey, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-white">
                                            ${{ number_format($netoEst, 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- PESTAÑA 3: HISTORIAL DE NÓMINAS -->
            @elseif($pestana === 'historial')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[850px] text-left text-xs border-collapse">
                            <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">Código Período</th>
                                    <th class="py-3 px-4">Descripción</th>
                                    <th class="py-3 px-4">Lapso</th>
                                    <th class="py-3 px-4 text-right">Total Asignaciones</th>
                                    <th class="py-3 px-4 text-right">Total Deducciones</th>
                                    <th class="py-3 px-4 text-right">Neto Pagado</th>
                                    <th class="py-3 px-4 text-center">Estado</th>
                                    <th class="py-3 px-4 text-center">Recibos</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @forelse($nominas as $nom)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono font-bold text-indigo-400">{{ $nom->codigo_periodo }}</td>
                                        <td class="py-3 px-4 font-semibold text-white">{{ $nom->descripcion }}</td>
                                        <td class="py-3 px-4 text-slate-400 font-mono">{{ $nom->fecha_inicio->format('d/m/Y') }} al {{ $nom->fecha_fin->format('d/m/Y') }}</td>
                                        <td class="py-3 px-4 text-right font-mono text-emerald-400">Bs. {{ number_format($nom->total_asignaciones, 2) }}</td>
                                        <td class="py-3 px-4 text-right font-mono text-rose-400">Bs. {{ number_format($nom->total_deducciones, 2) }}</td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-slate-200">Bs. {{ number_format($nom->total_neto, 2) }}</td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border bg-emerald-950 text-emerald-300 border-emerald-800">
                                                {{ $nom->estado }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            @if($nom->detalles->isNotEmpty())
                                                @php $primerDet = $nom->detalles->first(); @endphp
                                                <button type="button" 
                                                        wire:click="verRecibo({{ $primerDet->empleado_id }}, {{ $nom->id }})"
                                                        class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-indigo-300 rounded-lg text-xs font-medium transition">
                                                    🖨️ Recibos
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-8 text-center text-slate-500">No se han liquidado nóminas todavía.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($nominas instanceof \Illuminate\Pagination\LengthAwarePaginator && $nominas->hasPages())
                        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                            {{ $nominas->links() }}
                        </div>
                    @endif
                </div>
            @endif

        </main>
    </div>

    <!-- Modal Recibo de Pago Individual -->
    @if($mostrarModalRecibo && !empty($datosRecibo))
        @php
            $nomR = $datosRecibo['nomina'] ?? null;
            $empR = $datosRecibo['empleado'] ?? null;
            $asigR = $datosRecibo['asignaciones'] ?? collect();
            $dedR = $datosRecibo['deducciones'] ?? collect();
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white text-slate-900 rounded-3xl shadow-2xl w-full max-w-xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-100 px-6 py-4 border-b flex justify-between items-center flex-shrink-0">
                    <span class="font-bold text-xs uppercase tracking-wider text-slate-600">Comprobante de Pago de Nómina</span>
                    <div class="flex items-center space-x-2">
                        <button type="button" onclick="window.print()" class="px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-lg transition shadow">
                            🖨️ Imprimir
                        </button>
                        <button wire:click="cerrarRecibo" class="text-slate-400 hover:text-slate-700 text-xl font-bold">&times;</button>
                    </div>
                </div>

                <div class="p-6 space-y-5 text-xs overflow-y-auto" id="seccion-recibo">
                    <!-- Cabecera -->
                    <div class="text-center border-b pb-3">
                        <h3 class="text-base font-black text-slate-900">RECIBO DE PAGO DE NÓMINA</h3>
                        <p class="text-[11px] text-slate-500">Período: {{ $datosRecibo['periodo'] ?? '' }} ({{ $datosRecibo['frecuencia'] ?? '' }})</p>
                    </div>

                    <!-- Datos Trabajador -->
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 grid grid-cols-2 gap-2 text-[11px]">
                        <div>
                            <span class="text-slate-500 block">Empleado:</span>
                            <strong class="text-slate-900 text-xs">{{ $empR?->nombre_completo }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Cédula de Identidad:</span>
                            <strong class="text-slate-900">{{ $empR?->numero_documento }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Cargo / Puesto:</span>
                            <span class="text-slate-800">{{ $datosRecibo['cargo'] ?? '' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Departamento:</span>
                            <span class="text-slate-800">{{ $datosRecibo['departamento'] ?? '' }}</span>
                        </div>
                    </div>

                    <!-- Desglose Asignaciones y Deducciones -->
                    <div class="grid grid-cols-2 gap-4">
                        <!-- Asignaciones -->
                        <div>
                            <h4 class="font-bold text-emerald-800 text-[11px] uppercase border-b border-emerald-200 pb-1 mb-2">Asignaciones</h4>
                            <div class="space-y-1.5 text-[11px]">
                                @foreach($asigR as $as)
                                    <div class="flex justify-between">
                                        <span class="text-slate-600">{{ $as->concepto->descripcion ?? 'Asignación' }}</span>
                                        <span class="font-mono font-bold text-slate-800">Bs. {{ number_format($as->monto, 2) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Deducciones -->
                        <div>
                            <h4 class="font-bold text-rose-800 text-[11px] uppercase border-b border-rose-200 pb-1 mb-2">Deducciones de Ley</h4>
                            <div class="space-y-1.5 text-[11px]">
                                @foreach($dedR as $dd)
                                    <div class="flex justify-between">
                                        <span class="text-slate-600">{{ $dd->concepto->descripcion ?? 'Deducción' }}</span>
                                        <span class="font-mono font-bold text-rose-700">-Bs. {{ number_format($dd->monto, 2) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Totales -->
                    <div class="border-t-2 border-slate-300 pt-3 flex justify-between items-center text-sm">
                        <div class="space-y-0.5 text-[11px] text-slate-500">
                            <div>Total Devengado: <strong class="text-slate-800">Bs. {{ number_format($datosRecibo['total_asignaciones'] ?? 0, 2) }}</strong></div>
                            <div>Total Deducido: <strong class="text-rose-700">Bs. {{ number_format($datosRecibo['total_deducciones'] ?? 0, 2) }}</strong></div>
                        </div>

                        <div class="text-right bg-slate-100 p-2.5 rounded-xl border border-slate-300">
                            <span class="text-[10px] text-slate-500 uppercase block font-bold">Neto a Cobrar</span>
                            <div class="text-base font-mono font-black text-indigo-700">Bs. {{ number_format($datosRecibo['neto_cobrar'] ?? 0, 2) }}</div>
                        </div>
                    </div>

                    <!-- Firmas -->
                    <div class="grid grid-cols-2 gap-8 pt-8 text-center text-[10px] text-slate-500">
                        <div class="border-t border-slate-400 pt-1">
                            Firma del Empleador
                        </div>
                        <div class="border-t border-slate-400 pt-1">
                            Firma del Trabajador (Conforme)
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Formulario Empleado -->
    @if($mostrarModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>👥</span>
                        <span>{{ $empleadoIdEdicion ? 'Editar Ficha de Empleado' : 'Registrar Nuevo Empleado' }}</span>
                    </h3>
                    <button wire:click="$set('mostrarModal', false)" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="guardarEmpleado" class="p-6 space-y-4 text-xs overflow-y-auto">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Nombres:</label>
                            <input type="text" wire:model="nombres" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            @error('nombres') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Apellidos:</label>
                            <input type="text" wire:model="apellidos" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            @error('apellidos') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Cédula / Documento:</label>
                            <input type="text" wire:model="numero_documento" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            @error('numero_documento') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Cargo / Puesto:</label>
                            <select wire:model="cargo_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                                @foreach($cargos as $cg)
                                    <option value="{{ $cg->id }}">{{ $cg->nombre }} ({{ $cg->departamento->nombre ?? '' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Salario Base Mensual ($):</label>
                            <input type="number" step="0.01" wire:model="salario_base" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-emerald-400 font-mono font-bold">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Frecuencia Pago:</label>
                            <select wire:model="frecuencia_pago" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                                <option value="QUINCENAL">Quincenal (15 y 30)</option>
                                <option value="MENSUAL">Mensual</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Teléfono:</label>
                            <input type="text" wire:model="telefono" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Estado Empleado:</label>
                            <select wire:model="estado" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                                <option value="ACTIVO">ACTIVO</option>
                                <option value="VACACIONES">VACACIONES</option>
                                <option value="SUSPENDIDO">SUSPENDIDO</option>
                                <option value="RETIRADO">RETIRADO</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t border-slate-800">
                        <button type="button" wire:click="$set('mostrarModal', false)" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl">Cancelar</button>
                        <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg shadow-indigo-600/30">Guardar Empleado</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
