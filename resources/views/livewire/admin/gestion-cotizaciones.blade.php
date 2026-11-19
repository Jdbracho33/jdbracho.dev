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
    <x-barra-lateral moduloActivo="cotizaciones" />

    <!-- Área de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>📑</span>
                    <span>Presupuestos y Cotizaciones Comerciales</span>
                </h1>
                <p class="text-xs text-slate-400">Emisión de cotizaciones con vigencia en días, conversión a venta en POS y formato PDF</p>
            </div>

            <div class="flex items-center space-x-3">
                <button type="button" 
                        wire:click="cambiarPestana('nueva')"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-indigo-600/30 transition">
                    <span>➕</span>
                    <span>NUEVO PRESUPUESTO</span>
                </button>
            </div>
        </header>

        <main class="p-6 max-w-7xl mx-auto w-full space-y-6">
            
            <!-- Barra de Pestañas -->
            <div class="flex items-center space-x-2 border-b border-slate-800 pb-3">
                <button type="button" 
                        wire:click="cambiarPestana('listado')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'listado' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>📑</span>
                    <span>Listado de Presupuestos</span>
                </button>
                <button type="button" 
                        wire:click="cambiarPestana('nueva')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'nueva' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>➕</span>
                    <span>Crear Presupuesto</span>
                </button>
            </div>

            <!-- PESTAÑA 1: LISTADO DE COTIZACIONES -->
            @if($pestanaActiva === 'listado')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
                    <div class="flex-1 w-full flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busqueda"
                               placeholder="Buscar por número o cliente..."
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
                            <option value="APROBADA">APROBADA</option>
                            <option value="FACTURADA">FACTURADA</option>
                            <option value="VENCIDA">VENCIDA</option>
                        </select>
                    </div>

                    <div class="text-xs text-slate-400">
                        Presupuestos: <strong class="text-white">{{ $cotizaciones instanceof \Illuminate\Pagination\LengthAwarePaginator ? $cotizaciones->total() : 0 }}</strong>
                    </div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[850px] text-left text-xs border-collapse">
                            <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">Correlativo</th>
                                    <th class="py-3 px-4">Cliente</th>
                                    <th class="py-3 px-4">Emisión</th>
                                    <th class="py-3 px-4">Vencimiento</th>
                                    <th class="py-3 px-4 text-right">Total Bs</th>
                                    <th class="py-3 px-4 text-right">Total USD</th>
                                    <th class="py-3 px-4 text-center">Estado</th>
                                    <th class="py-3 px-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @forelse($cotizaciones as $cot)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono font-bold text-indigo-400">{{ $cot->numero_cotizacion }}</td>
                                        <td class="py-3 px-4 font-semibold text-white">
                                            {{ $cot->cliente->nombre_razon_social ?? 'Cliente General' }}
                                            <div class="text-[10px] text-slate-500">{{ $cot->cliente->tipo_documento ?? '' }}-{{ $cot->cliente->numero_documento ?? '' }}</div>
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-400">{{ $cot->fecha_emision->format('d/m/Y') }}</td>
                                        <td class="py-3 px-4 font-mono text-amber-400">{{ $cot->fecha_vencimiento->format('d/m/Y') }}</td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-slate-200">Bs. {{ number_format($cot->total_bs, 2) }}</td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-emerald-400">${{ number_format($cot->total_usd, 2) }}</td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $cot->estado === 'FACTURADA' ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : ($cot->estado === 'APROBADA' ? 'bg-indigo-950 text-indigo-300 border-indigo-800' : ($cot->estado === 'PENDIENTE' ? 'bg-amber-950 text-amber-300 border-amber-800' : 'bg-rose-950 text-rose-300 border-rose-800')) }}">
                                                {{ $cot->estado }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <div class="inline-flex items-center space-x-1.5">
                                                <button type="button" 
                                                        wire:click="abrirImpresion({{ $cot->id }})"
                                                        class="px-2 py-1 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg text-xs font-medium"
                                                        title="Ver / Imprimir">
                                                    🖨️ Ver
                                                </button>

                                                @if($cot->estado !== 'FACTURADA')
                                                    <button type="button" 
                                                            wire:click="cargarEnCaja({{ $cot->id }})"
                                                            class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold transition shadow"
                                                            title="Cargar ítems directamente en la caja de Punto de Venta">
                                                        🛒 Cargar en POS
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-8 text-center text-slate-500">
                                            No se han creado presupuestos todavía.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($cotizaciones instanceof \Illuminate\Pagination\LengthAwarePaginator && $cotizaciones->hasPages())
                        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                            {{ $cotizaciones->links() }}
                        </div>
                    @endif
                </div>

            <!-- PESTAÑA 2: NUEVO PRESUPUESTO -->
            @elseif($pestanaActiva === 'nueva')
                <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-6">
                    <div class="border-b border-slate-800 pb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-white flex items-center space-x-2">
                                <span>➕</span>
                                <span>Crear Nuevo Presupuesto / Cotización</span>
                            </h2>
                            <p class="text-xs text-slate-400">Emisión formal para clientes con vigencia de días y conversión automática a ticket de venta</p>
                        </div>

                        <div class="bg-slate-950 px-4 py-2 rounded-xl border border-slate-800 text-xs">
                            <span class="text-slate-400">Tasa de Cambio Referencial:</span>
                            <strong class="text-emerald-400 font-mono ml-1">Bs. {{ number_format($tasa_cambio, 4) }}</strong>
                        </div>
                    </div>

                    <form wire:submit="guardarCotizacion" class="space-y-6 text-xs">
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 bg-slate-950/60 p-4 rounded-2xl border border-slate-800/80">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Cliente:</label>
                                <select wire:model="cliente_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                                    @foreach($clientes as $cl)
                                        <option value="{{ $cl->id }}">{{ $cl->tipo_documento }}-{{ $cl->numero_documento }} {{ $cl->nombre_razon_social }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Fecha Emisión:</label>
                                <input type="date" wire:model="fecha_emision" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Días de Validez:</label>
                                <input type="number" min="1" max="90" wire:model="dias_validez" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-amber-300 font-bold text-center">
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Tasa Cambio ($):</label>
                                <input type="number" step="0.0001" min="0.0001" wire:model.live.debounce.300ms="tasa_cambio" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-emerald-400 font-mono font-bold">
                            </div>
                        </div>

                        <!-- Líneas de Detalle -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                    <span>📦</span>
                                    <span>Ítems Presupuestados</span>
                                </h3>

                                <button type="button" 
                                        wire:click="agregarItem"
                                        class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-indigo-400 font-bold rounded-xl text-xs flex items-center space-x-1 border border-slate-700 transition">
                                    <span>➕</span>
                                    <span>Agregar Producto</span>
                                </button>
                            </div>

                            <div class="bg-slate-950 rounded-2xl border border-slate-800 overflow-x-auto">
                                <table class="w-full min-w-[750px] text-left text-xs border-collapse">
                                    <thead class="bg-slate-900 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                        <tr>
                                            <th class="py-2.5 px-3">Producto</th>
                                            <th class="py-2.5 px-3 text-center w-28">Cantidad</th>
                                            <th class="py-2.5 px-3 text-right w-36">Precio Unit. ($)</th>
                                            <th class="py-2.5 px-3 text-center w-24">IVA (%)</th>
                                            <th class="py-2.5 px-3 text-right w-36">Total Línea ($)</th>
                                            <th class="py-2.5 px-3 text-center w-16">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800">
                                        @foreach($items as $idx => $it)
                                            @php
                                                $cantL = (float) ($it['cantidad'] ?? 0);
                                                $puL = (float) ($it['precio_unitario'] ?? 0);
                                                $ivaL = (float) ($it['alicuota_iva'] ?? 16);
                                                $subL = $cantL * $puL;
                                                $totL = $subL + ($subL * ($ivaL / 100));
                                            @endphp
                                            <tr>
                                                <td class="py-2 px-3">
                                                    <select wire:model.live="items.{{ $idx }}.producto_id" class="w-full bg-slate-900 border border-slate-800 rounded-lg px-2.5 py-1.5 text-xs text-white">
                                                        @foreach($productos as $p)
                                                            <option value="{{ $p->id }}">{{ $p->codigo_interno }} - {{ $p->nombre }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td class="py-2 px-3 text-center">
                                                    <input type="number" step="0.01" min="0.01" wire:model.live.debounce.300ms="items.{{ $idx }}.cantidad" class="w-full bg-slate-900 border border-slate-800 text-center rounded-lg py-1.5 px-2 text-xs text-white font-bold">
                                                </td>
                                                <td class="py-2 px-3 text-right">
                                                    <input type="number" step="0.01" min="0" wire:model.live.debounce.300ms="items.{{ $idx }}.precio_unitario" class="w-full bg-slate-900 border border-slate-800 text-right rounded-lg py-1.5 px-2 text-xs text-emerald-400 font-mono font-bold">
                                                </td>
                                                <td class="py-2 px-3 text-center">
                                                    <select wire:model.live="items.{{ $idx }}.alicuota_iva" class="w-full bg-slate-900 border border-slate-800 rounded-lg px-2 py-1.5 text-xs text-center text-amber-400 font-bold">
                                                        <option value="16">16%</option>
                                                        <option value="8">8%</option>
                                                        <option value="0">0% Exento</option>
                                                    </select>
                                                </td>
                                                <td class="py-2 px-3 text-right font-mono font-bold text-slate-200">
                                                    ${{ number_format($totL, 2) }}
                                                </td>
                                                <td class="py-2 px-3 text-center">
                                                    <button type="button" 
                                                            wire:click="eliminarItem({{ $idx }})"
                                                            class="text-rose-400 hover:text-rose-300 text-base font-bold">&times;</button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Notas Comerciales y Términos:</label>
                            <textarea wire:model="notas" rows="2" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white"></textarea>
                        </div>

                        <!-- Resumen y Guardado -->
                        <div class="flex flex-col sm:flex-row justify-between items-center bg-slate-950 p-5 rounded-2xl border border-slate-800 gap-4">
                            <div class="text-xs space-y-1 text-slate-400">
                                <div>Ítems a presupuestar: <strong class="text-white">{{ count($items) }}</strong></div>
                                <div>Validez: <strong class="text-amber-400">{{ $dias_validez }} días calendario</strong></div>
                            </div>

                            <div class="flex flex-wrap items-center gap-6">
                                <div class="text-right bg-slate-900 px-4 py-2 rounded-xl border border-slate-800">
                                    <span class="text-[10px] text-emerald-400 uppercase block font-bold">Total Presupuesto</span>
                                    <div class="text-base font-mono font-bold text-white">Bs. {{ number_format($totalesCotizacion['total_bs'], 2) }}</div>
                                    <div class="text-xs font-mono text-emerald-400 font-bold">${{ number_format($totalesCotizacion['total_usd'], 2) }} USD</div>
                                </div>

                                <button type="submit" 
                                        class="px-6 py-3 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-2xl shadow-xl shadow-indigo-600/30 text-xs flex items-center space-x-2 transition">
                                    <span>💾</span>
                                    <span>GUARDAR PRESUPUESTO</span>
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            @endif

        </main>
    </div>

    <!-- Modal de Impresión / Formato Prolijo PDF -->
    @if($mostrarModalImpresion && $cotizacionSeleccionada)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white text-slate-900 rounded-3xl shadow-2xl w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-100 px-6 py-4 border-b flex justify-between items-center flex-shrink-0">
                    <span class="font-bold text-xs uppercase tracking-wider text-slate-600">Presupuesto Comercial Oficial</span>
                    <div class="flex items-center space-x-2">
                        <button type="button" onclick="window.print()" class="px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-lg transition shadow">
                            🖨️ Imprimir / Guardar PDF
                        </button>
                        <button wire:click="$set('mostrarModalImpresion', false)" class="text-slate-400 hover:text-slate-700 text-xl font-bold">&times;</button>
                    </div>
                </div>

                <div class="p-8 space-y-6 text-xs overflow-y-auto" id="seccion-impresion">
                    <!-- Cabecera -->
                    <div class="flex justify-between items-start border-b pb-4">
                        <div>
                            <h2 class="text-xl font-black text-slate-900">PRESUPUESTO COMERCIAL</h2>
                            <span class="font-mono font-bold text-indigo-600 text-sm">{{ $cotizacionSeleccionada->numero_cotizacion }}</span>
                        </div>
                        <div class="text-right text-[11px] text-slate-600 space-y-0.5">
                            <div>Fecha Emisión: <strong>{{ $cotizacionSeleccionada->fecha_emision->format('d/m/Y') }}</strong></div>
                            <div>Válido Hasta: <strong class="text-amber-700">{{ $cotizacionSeleccionada->fecha_vencimiento->format('d/m/Y') }}</strong></div>
                            <div>Tasa Ref: <strong>Bs. {{ number_format($cotizacionSeleccionada->tasa_cambio, 2) }}</strong></div>
                        </div>
                    </div>

                    <!-- Datos del Cliente -->
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
                        <span class="text-[10px] text-slate-500 uppercase font-bold block mb-1">Cliente Solicitante:</span>
                        <div class="font-bold text-sm text-slate-900">{{ $cotizacionSeleccionada->cliente->nombre_razon_social ?? 'Cliente General' }}</div>
                        <div class="text-slate-600 text-[11px]">
                            RIF/C.I.: {{ $cotizacionSeleccionada->cliente->tipo_documento ?? '' }}-{{ $cotizacionSeleccionada->cliente->numero_documento ?? '' }} 
                            | Tel: {{ $cotizacionSeleccionada->cliente->telefono ?? '-' }}
                        </div>
                    </div>

                    <!-- Tabla de Productos -->
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b-2 border-slate-300 text-slate-600 uppercase text-[10px]">
                                <th class="py-2">Descripción</th>
                                <th class="py-2 text-center w-20">Cant.</th>
                                <th class="py-2 text-right w-24">Precio Unit.</th>
                                <th class="py-2 text-right w-24">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach($cotizacionSeleccionada->detalles as $det)
                                <tr>
                                    <td class="py-2.5 font-medium text-slate-800">
                                        {{ $det->producto->nombre ?? '-' }}
                                        <div class="text-[10px] text-slate-400 font-mono">{{ $det->producto->codigo_interno ?? '' }}</div>
                                    </td>
                                    <td class="py-2.5 text-center font-bold text-slate-700">{{ number_format($det->cantidad, 2) }}</td>
                                    <td class="py-2.5 text-right font-mono text-slate-700">${{ number_format($det->precio_unitario, 2) }}</td>
                                    <td class="py-2.5 text-right font-mono font-bold text-slate-900">${{ number_format($det->total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <!-- Totales -->
                    <div class="border-t pt-4 flex justify-between items-start">
                        <div class="max-w-xs text-[11px] text-slate-500">
                            <strong>Condiciones:</strong> {{ $cotizacionSeleccionada->notas ?: 'Validez sujeta a los días estipulados.' }}
                        </div>

                        <div class="w-56 space-y-1 text-right text-[11px]">
                            <div class="flex justify-between">
                                <span class="text-slate-500">Subtotal:</span>
                                <span class="font-mono text-slate-800">${{ number_format($cotizacionSeleccionada->subtotal, 2) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Impuestos (IVA):</span>
                                <span class="font-mono text-slate-800">${{ number_format($cotizacionSeleccionada->impuesto, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-sm font-bold border-t pt-1 text-slate-900">
                                <span>Total USD:</span>
                                <span class="font-mono text-indigo-700">${{ number_format($cotizacionSeleccionada->total_usd, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-xs font-bold text-slate-600">
                                <span>Total Bs:</span>
                                <span class="font-mono">Bs. {{ number_format($cotizacionSeleccionada->total_bs, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
