<div class="h-screen flex bg-slate-950 font-sans text-slate-100 overflow-hidden"
     x-data="{
        imprimirFactura() {
            window.print();
        }
     }">

    <!-- Estilos de Impresión Fiscal Específicos -->
    <style>
        @media print {
            body * {
                visibility: hidden !important;
            }
            #seccion-impresion-factura, #seccion-impresion-factura *,
            #seccion-impresion-retencion, #seccion-impresion-retencion *,
            #seccion-impresion-boleto, #seccion-impresion-boleto * {
                visibility: visible !important;
            }
            #seccion-impresion-factura, #seccion-impresion-retencion, #seccion-impresion-boleto {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 15px !important;
                background: white !important;
                color: black !important;
                font-family: monospace, sans-serif !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>

    <!-- Barra Lateral de Navegación ERP -->
    <x-barra-lateral moduloActivo="facturas" />

    <!-- Área de Trabajo Principal -->
    <div class="flex-1 flex flex-col overflow-y-auto">

        <!-- Barra Superior: Encabezado y Accesos Directos -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-3 flex flex-wrap items-center justify-between shadow-lg relative z-20">
            <div class="flex items-center space-x-3">
                <span class="p-2 bg-indigo-600 rounded-xl text-white font-black text-lg shadow-lg shadow-indigo-600/30">
                    🧾
                </span>
                <div>
                    <h1 class="text-sm font-bold text-white leading-tight">Control y Consulta de Facturas</h1>
                    <p class="text-[11px] text-slate-400">Facturas Realizadas en el Día • Previsualización Fiscal • Reimpresión</p>
                </div>
            </div>

            <div class="flex items-center space-x-3 mt-2 sm:mt-0">
                <!-- ¿Qué significa cada término? (Glosario Facturación Fiscal) -->
                <x-boton-glosario modulo="facturas" />

                <button type="button" 
                        wire:click="abrirLibroVentas" 
                        class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs font-bold flex items-center space-x-1.5 shadow-md shadow-indigo-600/30 transition">
                    <span>📊</span>
                    <span>Libro de Ventas Fiscal (SENIAT)</span>
                </button>

                <a href="{{ route('pos') }}" 
                   class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-semibold flex items-center space-x-1.5 shadow transition">
                    <span>🛒</span>
                    <span>Ir a Punto de Venta</span>
                </a>
            </div>
        </header>

        <!-- Contenedor de Contenido -->
        <main class="p-6 space-y-6">

            <!-- Pestañas de Documentos Fiscales (Facturas, Retenciones 14 Caracteres, Boletos Aéreos) -->
            <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-900 border border-slate-800 p-2.5 rounded-2xl shadow-lg">
                <div class="flex items-center space-x-2">
                    <button type="button" 
                            wire:click="cambiarPestana('facturas')"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'facturas' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-950 text-slate-400 hover:text-white border border-slate-800' }}">
                        <span>🧾</span>
                        <span>Facturas y Documentos Comerciales</span>
                    </button>
                    <button type="button" 
                            wire:click="cambiarPestana('retenciones')"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'retenciones' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-950 text-slate-400 hover:text-white border border-slate-800' }}">
                        <span>📋</span>
                        <span>Comprobantes de Retención IVA (14 Caracteres)</span>
                    </button>
                    @if(\App\Models\ConfiguracionSistema::moduloHabilitado('boletos'))
                    <button type="button" 
                            wire:click="cambiarPestana('boletos')"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'boletos' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-950 text-slate-400 hover:text-white border border-slate-800' }}">
                        <span>✈️</span>
                        <span>Boletos Aéreos / Transporte (14 Caracteres)</span>
                    </button>
                    @endif
                </div>

                @if($pestanaActiva === 'retenciones')
                    <button type="button" 
                            wire:click="abrirModalCrearRetencion"
                            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-md shadow-emerald-600/30 flex items-center space-x-1.5 transition">
                        <span>➕</span>
                        <span>Emitir Comprobante de Retención</span>
                    </button>
                @elseif($pestanaActiva === 'boletos' && \App\Models\ConfiguracionSistema::moduloHabilitado('boletos'))
                    <button type="button" 
                            wire:click="abrirModalCrearBoleto"
                            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-md shadow-emerald-600/30 flex items-center space-x-1.5 transition">
                        <span>➕</span>
                        <span>Emitir Boleto de Transporte</span>
                    </button>
                @endif
            </div>

            @if($pestanaActiva === 'facturas')
            <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl shadow-xl space-y-4">
                
                <!-- Botones de Selección Rápida de Período -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800/80 pb-3">
                    <div class="flex items-center space-x-2">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Período:</span>
                        <div class="inline-flex rounded-lg bg-slate-950 p-1 border border-slate-800">
                            <button type="button" 
                                    wire:click="setFiltroRapido('hoy')"
                                    class="px-3 py-1 rounded-md text-xs font-bold transition {{ $filtroRapido === 'hoy' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                                📅 Facturas de Hoy
                            </button>
                            <button type="button" 
                                    wire:click="setFiltroRapido('ayer')"
                                    class="px-3 py-1 rounded-md text-xs font-bold transition {{ $filtroRapido === 'ayer' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                                Ayer
                            </button>
                            <button type="button" 
                                    wire:click="setFiltroRapido('mes')"
                                    class="px-3 py-1 rounded-md text-xs font-bold transition {{ $filtroRapido === 'mes' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                                Este Mes
                            </button>
                            <button type="button" 
                                    wire:click="setFiltroRapido('todas')"
                                    class="px-3 py-1 rounded-md text-xs font-bold transition {{ $filtroRapido === 'todas' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                                Todas
                            </button>
                        </div>
                    </div>

                    <!-- Fechas Manuales (Rango Personalizado) -->
                    <div class="flex items-center space-x-2 text-xs">
                        <span class="text-slate-400 font-medium">Desde:</span>
                        <input type="date" 
                               wire:model.live="fechaInicio" 
                               class="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs focus:ring-1 focus:ring-indigo-500">
                        <span class="text-slate-400 font-medium">Hasta:</span>
                        <input type="date" 
                               wire:model.live="fechaFin" 
                               class="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1 text-white text-xs focus:ring-1 focus:ring-indigo-500">
                    </div>
                </div>

                <!-- Buscador y Selectores Secundarios -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3">
                    
                    <!-- Búsqueda por N° Factura, Control, Vendedor o Cliente -->
                    <div class="sm:col-span-2 md:col-span-2 relative">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busqueda"
                               placeholder="Buscar por N° Factura, Control, Vendedor, Caja o Cliente..."
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-xs text-white placeholder-slate-500 focus:ring-2 focus:ring-indigo-500">
                        <span class="absolute right-3 top-2.5 text-slate-500 text-xs">🔍</span>
                    </div>

                    <!-- Filtro por Estado -->
                    <div>
                        <select wire:model.live="filtroEstado"
                                class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            <option value="TODAS">Todos los Estados</option>
                            <option value="PAGADA">Solo Pagadas</option>
                            <option value="ANULADA">Solo Anuladas</option>
                        </select>
                    </div>

                    <!-- Filtro por Depósito -->
                    <div>
                        <select wire:model.live="filtroDepositoId"
                                class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            <option value="">Todos los Depósitos</option>
                            @foreach($depositos as $dep)
                                <option value="{{ $dep->id }}">{{ $dep->codigo }} - {{ $dep->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filtro por Vendedor -->
                    <div>
                        <select wire:model.live="filtroVendedorId"
                                class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            <option value="">Todos los Vendedores</option>
                            @foreach($vendedores as $vnd)
                                <option value="{{ $vnd->id }}">{{ $vnd->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filtro por Caja -->
                    <div>
                        <select wire:model.live="filtroCajaId"
                                class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            <option value="">Todas las Cajas</option>
                            @foreach($cajas as $cj)
                                <option value="{{ $cj->id }}">{{ $cj->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                </div>

            </div>

            <!-- TARJETAS DE TOTALES / RESUMEN DEL DÍA / PERÍODO -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                
                <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl shadow-lg">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Total Facturas</span>
                    <div class="mt-1 flex items-baseline justify-between">
                        <span class="text-2xl font-black text-white">{{ number_format($totalFacturasPeriodo) }}</span>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-indigo-500/20 text-indigo-400 font-bold">Emitidas</span>
                    </div>
                    <span class="text-[10px] text-slate-500 block mt-1">Período consultado</span>
                </div>

                <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl shadow-lg">
                    <span class="text-[11px] font-bold text-emerald-400 uppercase tracking-wider block">Total Facturado (Bs.)</span>
                    <div class="mt-1 flex items-baseline justify-between">
                        <span class="text-2xl font-black text-emerald-400">{{ number_format($totalBasePeriodo, 2) }}</span>
                        <span class="text-xs text-slate-400 font-mono">Bs.</span>
                    </div>
                    <span class="text-[10px] text-slate-500 block mt-1">Moneda Base (VES)</span>
                </div>

                <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl shadow-lg">
                    <span class="text-[11px] font-bold text-amber-400 uppercase tracking-wider block">Total Equivalente ($ Ref)</span>
                    <div class="mt-1 flex items-baseline justify-between">
                        <span class="text-2xl font-black text-amber-400">${{ number_format($totalRefPeriodo, 2) }}</span>
                        <span class="text-xs text-slate-400 font-mono">USD</span>
                    </div>
                    <span class="text-[10px] text-slate-500 block mt-1">Divisas / Moneda de Referencia</span>
                </div>

                <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl shadow-lg">
                    <span class="text-[11px] font-bold text-sky-400 uppercase tracking-wider block">IVA Fiscal Recaudado</span>
                    <div class="mt-1 flex items-baseline justify-between">
                        <span class="text-2xl font-black text-sky-400">{{ number_format($totalIvaPeriodo, 2) }}</span>
                        <span class="text-xs text-slate-400 font-mono">Bs.</span>
                    </div>
                    <span class="text-[10px] text-slate-500 block mt-1">Exento: {{ number_format($totalExentoPeriodo, 2) }} Bs.</span>
                </div>

            </div>

            <!-- PANEL DE CONCILIACIÓN POR CUENTA BANCARIA Y MÉTODO DE COBRO -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-xl space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-white flex items-center space-x-2">
                            <span>🏦</span>
                            <span>Conciliación de Cobros por Cuenta Bancaria y Caja</span>
                        </h2>
                        <p class="text-xs text-slate-400">Total cobrado discriminado por cuenta para saber con precisión en cuál banco o caja revisar los ingresos</p>
                    </div>
                    <span class="text-[11px] font-semibold text-indigo-400 bg-indigo-950/60 px-3 py-1 rounded-full border border-indigo-800/80">
                        {{ $conciliacionPagos->count() }} cuenta(s) con cobros registrados
                    </span>
                </div>

                @if($conciliacionPagos->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                        @foreach($conciliacionPagos as $pagoItem)
                            @php
                                $metodo = $pagoItem->metodoPago;
                                $moneda = $pagoItem->moneda ?? $metodo?->moneda;
                                $nombreMet = $metodo?->nombre ?? 'Método No Identificado';
                                $codigoMet = $metodo?->codigo ?? '';
                                $textoComp = strtoupper($codigoMet . ' ' . $nombreMet);
                                
                                $iconoCuenta = match(true) {
                                    str_contains($textoComp, 'DIVISA') || str_contains($textoComp, 'DOLAR') || str_contains($textoComp, 'USD') => '💵',
                                    str_contains($textoComp, 'EUR') || str_contains($textoComp, 'EURO') => '💶',
                                    str_contains($textoComp, 'PESO') || str_contains($textoComp, 'COP') => '🇨🇴',
                                    str_contains($textoComp, 'MOVIL') => '📱',
                                    str_contains($textoComp, 'PUNTO') || str_contains($textoComp, 'POS') => '💳',
                                    str_contains($textoComp, 'ZELLE') => '⚡',
                                    str_contains($textoComp, 'BANCO') || str_contains($textoComp, 'TRANSF') || str_contains($textoComp, 'BNC') || str_contains($textoComp, 'BDV') || str_contains($textoComp, 'VENEZUELA') || str_contains($textoComp, 'BANESCO') || str_contains($textoComp, 'MERCANTIL') || str_contains($textoComp, 'PROVINCIAL') => '🏦',
                                    str_contains($textoComp, 'CREDITO') => '📝',
                                    default => '💰',
                                };

                                $accionRevision = match(true) {
                                    str_contains($textoComp, 'VENEZUELA') || str_contains($textoComp, 'BDV') => 'Revisar en Banco de Venezuela',
                                    str_contains($textoComp, 'BNC') => 'Revisar en Banco BNC',
                                    str_contains($textoComp, 'BANESCO') => 'Revisar en Banesco',
                                    str_contains($textoComp, 'MERCANTIL') => 'Revisar en Banco Mercantil',
                                    str_contains($textoComp, 'PROVINCIAL') => 'Revisar en BBVA Provincial',
                                    str_contains($textoComp, 'ZELLE') => 'Revisar en cuenta Zelle',
                                    str_contains($textoComp, 'DIVISA') || str_contains($textoComp, 'DOLAR') || str_contains($textoComp, 'EUR') || str_contains($textoComp, 'EFECTIVO') => 'Efectivo en Caja Física',
                                    str_contains($textoComp, 'CREDITO') => 'Pendiente por Cobrar',
                                    default => 'Revisar en cuenta bancaria',
                                };
                            @endphp
                            
                            <div class="bg-slate-950 p-4 rounded-xl border border-slate-800 flex flex-col justify-between hover:border-slate-700 transition space-y-3">
                                <div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xl p-1.5 bg-slate-900 rounded-lg border border-slate-800">{{ $iconoCuenta }}</span>
                                        <span class="text-[10px] font-mono px-2 py-0.5 rounded-full font-bold bg-slate-900 text-slate-300 border border-slate-800">
                                            {{ $pagoItem->cantidad_transacciones }} {{ $pagoItem->cantidad_transacciones == 1 ? 'cobro' : 'cobros' }}
                                        </span>
                                    </div>

                                    <div class="mt-2.5">
                                        <h3 class="text-xs font-bold text-white leading-tight truncate" title="{{ $nombreMet }}">
                                            {{ $nombreMet }}
                                        </h3>
                                        @if($metodo?->cuenta_contable_codigo)
                                            <span class="text-[10px] text-amber-400 font-mono block mt-0.5">
                                                Cta: {{ $metodo->cuenta_contable_codigo }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="pt-2 border-t border-slate-800/80 space-y-1">
                                    <div class="flex items-baseline justify-between">
                                        <span class="text-[10px] text-slate-400">Total Recibido:</span>
                                        <span class="text-sm font-black text-emerald-400 font-mono">
                                            {{ number_format($pagoItem->total_moneda, 2) }} {{ $moneda?->simbolo ?? 'Bs.' }}
                                        </span>
                                    </div>
                                    @if($moneda && !$moneda->es_moneda_base)
                                        <div class="flex items-baseline justify-between text-[10px] text-slate-400">
                                            <span>Equivalente Bs.:</span>
                                            <span class="font-mono text-slate-300 font-semibold">
                                                {{ number_format($pagoItem->total_base, 2) }} Bs.
                                            </span>
                                        </div>
                                    @endif

                                    <div class="pt-1.5">
                                        <span class="inline-flex items-center text-[10px] font-bold text-indigo-300 bg-indigo-950/70 border border-indigo-900/80 px-2 py-0.5 rounded-md w-full justify-center">
                                            🔍 {{ $accionRevision }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-6 bg-slate-950 rounded-xl border border-slate-800/80 text-center text-xs text-slate-500">
                        No hay cobros registrados en el período seleccionado.
                    </div>
                @endif
            </div>

            <!-- TABLA DE FACTURAS EMITIDAS -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-white">Listado de Facturas Realizadas</h2>
                        <p class="text-xs text-slate-400">Haga clic en "Visualizar" para inspeccionar la factura y proceder con la impresión fiscal</p>
                    </div>
                    <span class="text-xs font-mono text-slate-400 bg-slate-950 px-2.5 py-1 rounded-lg border border-slate-800">
                        Mostrando {{ $facturas->count() }} de {{ $facturas->total() }} documentos
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-left text-xs text-slate-300">
                        <thead class="bg-slate-950 text-slate-400 uppercase font-semibold text-[10px] border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-4">N° Factura / Control</th>
                                <th class="py-3 px-4">Fecha y Hora</th>
                                <th class="py-3 px-4">Cliente (Razón Social / RIF)</th>
                                <th class="py-3 px-4">Atención (Vendedor / Caja)</th>
                                <th class="py-3 px-4 text-center">Depósito</th>
                                <th class="py-3 px-4 text-right">Total Base (Bs.)</th>
                                <th class="py-3 px-4 text-right">Total Ref ($)</th>
                                <th class="py-3 px-4">Formas de Pago</th>
                                <th class="py-3 px-4 text-center">Estado</th>
                                <th class="py-3 px-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60 font-medium">
                            @forelse($facturas as $factura)
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="py-3 px-4">
                                        <div class="flex flex-col">
                                            <span class="font-bold text-white font-mono text-xs">{{ $factura->numero_factura }}</span>
                                            <span class="text-[10px] text-slate-400 font-mono">Ctrl: {{ $factura->numero_control_fiscal }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="text-slate-300 font-medium">{{ $factura->created_at->format('d/m/Y') }}</span>
                                        <span class="text-[10px] text-slate-500 block font-mono">{{ $factura->created_at->format('h:i A') }}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="font-bold text-white block truncate max-w-xs" title="{{ $factura->cliente->nombre_razon_social ?? 'CONSUMIDOR FINAL' }}">
                                            {{ $factura->cliente->nombre_razon_social ?? 'CONSUMIDOR FINAL' }}
                                        </span>
                                        <span class="text-[10px] text-slate-400 font-mono">
                                            {{ $factura->cliente->numero_documento ?? 'V-99999999' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="flex flex-col space-y-0.5">
                                            <span class="inline-flex items-center space-x-1 text-[11px] font-bold text-amber-300">
                                                <span>👤</span>
                                                <span class="truncate max-w-[130px]" title="{{ $factura->nombre_vendedor }}">{{ $factura->nombre_vendedor }}</span>
                                            </span>
                                            <span class="inline-flex items-center space-x-1 text-[10px] text-sky-300">
                                                <span>🖥️</span>
                                                <span class="truncate max-w-[130px]" title="{{ $factura->nombre_caja }}">{{ $factura->nombre_caja }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded text-[10px] bg-slate-800 text-slate-300 font-semibold border border-slate-700">
                                            {{ $factura->deposito->codigo ?? 'ALM' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-emerald-400 font-mono whitespace-nowrap">
                                        {{ number_format($factura->total_neto_moneda_base, 2) }} Bs.
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-amber-400 font-mono whitespace-nowrap">
                                        ${{ number_format($factura->total_neto_moneda_referencia, 2) }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($factura->pagos as $pago)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20"
                                                      title="{{ $pago->metodoPago->nombre ?? 'Pago' }}: {{ number_format($pago->monto_en_moneda, 2) }}">
                                                    {{ $pago->metodoPago->nombre ?? 'Pago' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @if($factura->estado === 'PAGADA')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                                ✔ PAGADA
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                                                ✖ ANULADA
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center space-x-1.5">
                                            <button type="button" 
                                                    wire:click="visualizarFactura({{ $factura->id }})"
                                                    class="px-2.5 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs font-semibold flex items-center space-x-1 shadow transition"
                                                    title="Visualizar Factura antes de Imprimir">
                                                <span>👁️</span>
                                                <span>Visualizar</span>
                                            </button>

                                            @if($factura->estado === 'PAGADA' && (auth()->user()?->tienePermiso('ventas.auditar') || auth()->user()?->tienePermiso('ventas.modificar')))
                                                <button type="button" 
                                                        wire:click="abrirModalAnularFactura({{ $factura->id }})"
                                                        class="px-2.5 py-1.5 bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/40 rounded-lg text-xs font-semibold flex items-center space-x-1 shadow transition"
                                                        title="Anular Factura y Emitir Nota de Crédito Fiscal">
                                                    <span>✖</span>
                                                    <span>Anular</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-12 text-center text-slate-500">
                                        <span class="text-3xl block mb-2">🧾</span>
                                        <p class="text-sm font-semibold text-slate-400">No se encontraron facturas para el período seleccionado.</p>
                                        <p class="text-xs text-slate-500 mt-1">Pruebe ajustando el rango de fechas o los términos de búsqueda.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($facturas->hasPages())
                    <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                        {{ $facturas->links() }}
                    </div>
                @endif
            </div>

            @elseif($pestanaActiva === 'retenciones')
                <!-- MÓDULO DE COMPROBANTES DE RETENCIÓN DE IVA (Providencia SNAT/2015/0049) -->
                <div class="space-y-4">
                    <!-- Banner Informativo Legal SENIAT -->
                    <div class="bg-indigo-950/40 border border-indigo-800/60 p-4 rounded-2xl flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center space-x-3">
                            <span class="text-2xl">📋</span>
                            <div>
                                <h2 class="font-bold text-white text-sm">Comprobantes de Retención de I.V.A. (Norma SENIAT SNAT/2015/0049)</h2>
                                <p class="text-slate-300 text-[11px]">Numeración oficial obligatoria de 14 caracteres (AAAAMMSSSSSSSS), correo electrónico obligatorio del proveedor (sujeto retenido) y fecha y hora exacta con segundos.</p>
                            </div>
                        </div>
                        <button type="button" 
                                wire:click="abrirModalCrearRetencion"
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-lg transition">
                            ➕ Emitir Comprobante de Retención
                        </button>
                    </div>

                    <!-- Buscador -->
                    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busqueda" 
                               placeholder="Buscar por N° Comprobante (14 dígitos), Proveedor, RIF o N° Factura..."
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- Tabla de Comprobantes de Retención -->
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                        <div class="overflow-x-auto min-w-[800px] lg:min-w-full">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-950/60 text-slate-400 font-bold border-b border-slate-800">
                                    <tr>
                                        <th class="py-3 px-4">N° Comprobante (14 Dígitos)</th>
                                        <th class="py-3 px-4">Fecha y Hora de Emisión</th>
                                        <th class="py-3 px-4">Proveedor (Sujeto Retenido)</th>
                                        <th class="py-3 px-4">Correo Electrónico</th>
                                        <th class="py-3 px-4">Doc. Afectado</th>
                                        <th class="py-3 px-4 text-right">Base Imponible</th>
                                        <th class="py-3 px-4 text-center">% Ret.</th>
                                        <th class="py-3 px-4 text-right">Monto Retenido</th>
                                        <th class="py-3 px-4 text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800">
                                    @forelse($comprobantesRetencion as $ret)
                                        <tr class="hover:bg-slate-800/40 transition">
                                            <td class="py-3 px-4 font-mono font-bold text-indigo-400">
                                                {{ $ret->numero_comprobante }}
                                            </td>
                                            <td class="py-3 px-4 font-mono text-slate-300 text-[11px]">
                                                {{ $ret->fecha_emision->format('d/m/Y h:i:s A') }}
                                            </td>
                                            <td class="py-3 px-4">
                                                <strong class="text-white block">{{ $ret->proveedor_nombre }}</strong>
                                                <span class="text-[10px] text-slate-400 font-mono">RIF: {{ $ret->proveedor_rif }}</span>
                                            </td>
                                            <td class="py-3 px-4 text-slate-300 font-mono text-[11px]">
                                                {{ $ret->proveedor_email }}
                                            </td>
                                            <td class="py-3 px-4 font-mono text-xs">
                                                <span class="text-white block">{{ $ret->numero_factura_afectada }}</span>
                                                <span class="text-[10px] text-slate-400">Ctrl: {{ $ret->numero_control_afectada }}</span>
                                            </td>
                                            <td class="py-3 px-4 text-right font-mono text-slate-300">
                                                {{ number_format($ret->base_imponible, 2) }} Bs.
                                            </td>
                                            <td class="py-3 px-4 text-center">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-950 text-indigo-300 border border-indigo-800">
                                                    {{ number_format($ret->porcentaje_retencion, 0) }}%
                                                </span>
                                            </td>
                                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-400 text-sm">
                                                {{ number_format($ret->monto_retenido, 2) }} Bs.
                                            </td>
                                            <td class="py-3 px-4 text-center">
                                                <button type="button" 
                                                        wire:click="verRetencion({{ $ret->id }})"
                                                        class="px-2.5 py-1 bg-indigo-600/30 hover:bg-indigo-600 text-indigo-300 hover:text-white rounded-lg text-xs font-semibold transition flex items-center space-x-1 mx-auto">
                                                    <span>👁️</span>
                                                    <span>Ver / Imprimir</span>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="py-12 text-center text-slate-500">
                                                <span class="text-3xl block mb-2">📋</span>
                                                <p class="text-sm font-semibold text-slate-400">No hay comprobantes de retención registrados.</p>
                                                <button type="button" wire:click="abrirModalCrearRetencion" class="mt-2 text-indigo-400 hover:underline text-xs">
                                                    Haga clic aquí para emitir el primer comprobante de 14 dígitos
                                                </button>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($comprobantesRetencion->hasPages())
                            <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                                {{ $comprobantesRetencion->links() }}
                            </div>
                        @endif
                    </div>
                </div>

            @elseif($pestanaActiva === 'boletos' && \App\Models\ConfiguracionSistema::moduloHabilitado('boletos'))
                <!-- MÓDULO DE BOLETOS AÉREOS / TRANSPORTE DE PASAJEROS (Providencia SNAT/2011/00071 y PA 00093) -->
                <div class="space-y-4">
                    <!-- Banner Informativo Legal SENIAT -->
                    <div class="bg-sky-950/40 border border-sky-800/60 p-4 rounded-2xl flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center space-x-3">
                            <span class="text-2xl">✈️</span>
                            <div>
                                <h2 class="font-bold text-white text-sm">Boletos de Pasajeros y Transporte Aéreo (Norma SENIAT SNAT/2011/00071 y PA 00093)</h2>
                                <p class="text-slate-300 text-[11px]">Numeración única de 14 dígitos, datos completos del pasajero (correo electrónico, nacionalidad, documento), ruta, vuelo y desglose bimonetario.</p>
                            </div>
                        </div>
                        <button type="button" 
                                wire:click="abrirModalCrearBoleto"
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-lg transition">
                            ➕ Emitir Boleto de Transporte
                        </button>
                    </div>

                    <!-- Buscador -->
                    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busqueda" 
                               placeholder="Buscar por N° de Boleto (14 dígitos), Pasajero, Cédula o Vuelo..."
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- Tabla de Boletos Aéreos -->
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                        <div class="overflow-x-auto min-w-[800px] lg:min-w-full">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-950/60 text-slate-400 font-bold border-b border-slate-800">
                                    <tr>
                                        <th class="py-3 px-4">N° Boleto (14 Dígitos)</th>
                                        <th class="py-3 px-4">Fecha y Hora de Emisión</th>
                                        <th class="py-3 px-4">Pasajero</th>
                                        <th class="py-3 px-4">Correo Electrónico</th>
                                        <th class="py-3 px-4">Itinerario y Vuelo</th>
                                        <th class="py-3 px-4">Clase</th>
                                        <th class="py-3 px-4 text-right">Tarifa (Bs.)</th>
                                        <th class="py-3 px-4 text-right">Total ($ USD)</th>
                                        <th class="py-3 px-4 text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800">
                                    @forelse($boletosAereos as $bol)
                                        <tr class="hover:bg-slate-800/40 transition">
                                            <td class="py-3 px-4 font-mono font-bold text-sky-400">
                                                {{ $bol->numero_boleto }}
                                            </td>
                                            <td class="py-3 px-4 font-mono text-slate-300 text-[11px]">
                                                {{ $bol->fecha_hora_emision->format('d/m/Y h:i:s A') }}
                                            </td>
                                            <td class="py-3 px-4">
                                                <strong class="text-white block">{{ $bol->pasajero_nombre }}</strong>
                                                <span class="text-[10px] text-slate-400 font-mono">{{ $bol->pasajero_documento }} ({{ $bol->pasajero_nacionalidad }})</span>
                                            </td>
                                            <td class="py-3 px-4 text-slate-300 font-mono text-[11px]">
                                                {{ $bol->pasajero_email }}
                                            </td>
                                            <td class="py-3 px-4 text-xs">
                                                <span class="text-indigo-300 font-bold block">{{ $bol->origen }} ➔ {{ $bol->destino }}</span>
                                                <span class="text-[10px] text-slate-400 font-mono">Vuelo: {{ $bol->numero_vuelo }} • {{ $bol->fecha_hora_vuelo->format('d/m/Y h:i A') }}</span>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">
                                                    {{ $bol->clase }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-400">
                                                {{ number_format($bol->total_bolivares, 2) }} Bs.
                                            </td>
                                            <td class="py-3 px-4 text-right font-mono font-bold text-amber-400">
                                                ${{ number_format($bol->total_divisas, 2) }}
                                            </td>
                                            <td class="py-3 px-4 text-center">
                                                <button type="button" 
                                                        wire:click="verBoleto({{ $bol->id }})"
                                                        class="px-2.5 py-1 bg-sky-600/30 hover:bg-sky-600 text-sky-300 hover:text-white rounded-lg text-xs font-semibold transition flex items-center space-x-1 mx-auto">
                                                    <span>👁️</span>
                                                    <span>Ver / Imprimir</span>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="py-12 text-center text-slate-500">
                                                <span class="text-3xl block mb-2">✈️</span>
                                                <p class="text-sm font-semibold text-slate-400">No hay boletos de transporte registrados.</p>
                                                <button type="button" wire:click="abrirModalCrearBoleto" class="mt-2 text-sky-400 hover:underline text-xs">
                                                    Haga clic aquí para emitir el primer boleto aéreo
                                                </button>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($boletosAereos->hasPages())
                            <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                                {{ $boletosAereos->links() }}
                            </div>
                        @endif
                    </div>
                </div>
            @endif

        </main>

    </div>

    <!-- MODAL DE VISUALIZACIÓN PREVIA E IMPRESIÓN DE FACTURA FISCAL -->
    @if($mostrarModalVisualizar && $facturaSeleccionada)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white text-slate-900 rounded-2xl shadow-2xl border border-slate-300 w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Encabezado de la Ventana Modal (No se imprime) -->
                <div class="bg-slate-900 text-white px-6 py-3.5 flex justify-between items-center no-print flex-shrink-0">
                    <div class="flex items-center space-x-2">
                        <span class="text-lg">🧾</span>
                        <div>
                            <h3 class="text-sm font-bold">Previsualización de Factura Fiscal</h3>
                            <p class="text-[10px] text-slate-400">Verifique los datos del documento antes de proceder a imprimir</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center space-x-2">
                        <button type="button" 
                                @click="imprimirFactura()"
                                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold flex items-center space-x-1.5 shadow transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                            <span>Imprimir Factura</span>
                        </button>

                        <button type="button" 
                                wire:click="cerrarVisualizacion"
                                class="text-slate-400 hover:text-white p-1 rounded-lg text-lg font-bold">
                            &times;
                        </button>
                    </div>
                </div>

                <!-- CONTENIDO DEL DOCUMENTO FISCAL (SECTOR IMPRIMIBLE) -->
                <div id="seccion-impresion-factura" class="p-6 md:p-8 space-y-5 bg-white text-slate-900 text-xs font-sans max-h-[80vh] overflow-y-auto">
                    
                    <!-- Membrete Dinámico de la Empresa -->
                    <div class="text-center border-b border-slate-300 pb-4">
                        @if($empresa->logo_url)
                            <div class="mb-2 flex justify-center">
                                <img src="{{ $empresa->logo_url }}" alt="Logo" class="h-16 max-w-[220px] object-contain">
                            </div>
                        @endif

                        <h2 class="text-base font-black tracking-wider uppercase text-slate-900 leading-snug">
                            {{ $empresa->nombre_razon_social }}
                        </h2>

                        @if($empresa->nombre_comercial)
                            <p class="text-xs font-bold text-indigo-700">"{{ $empresa->nombre_comercial }}"</p>
                        @endif

                        <p class="text-[11px] font-bold text-slate-700 mt-0.5">
                            RIF: <span class="font-mono">{{ $empresa->identificacion_fiscal }}</span>
                            &bull; <span class="text-indigo-900 font-semibold">{{ $empresa->condicion_seniat }}</span>
                            @if($empresa->propietario_representante)
                                &bull; Propietario: {{ $empresa->propietario_representante }}
                            @endif
                        </p>

                        @if($empresa->direccion)
                            <p class="text-[10px] text-slate-600 leading-tight mt-0.5">
                                {{ $empresa->direccion }}
                                @if($empresa->ciudad) &bull; {{ $empresa->ciudad }} @endif
                            </p>
                        @endif

                        @if($empresa->telefono_principal || $empresa->telefono_secundario || $empresa->email)
                            <p class="text-[10px] text-slate-600 mt-0.5">
                                @if($empresa->telefono_principal || $empresa->telefono_secundario)
                                    Teléfonos: {{ $empresa->telefono_principal }} {{ $empresa->telefono_secundario ? '/ ' . $empresa->telefono_secundario : '' }}
                                @endif
                                @if($empresa->email)
                                    &bull; {{ $empresa->email }}
                                @endif
                            </p>
                        @endif

                        @if($empresa->slogan)
                            <p class="text-[9px] italic text-slate-500 font-medium mt-1">"{{ $empresa->slogan }}"</p>
                        @endif

                        <!-- Denominación del Documento y Condición Tributaria Especial -->
                        <div class="mt-2.5 flex flex-col items-center justify-center space-y-1">
                            <span class="px-4 py-1 bg-slate-900 text-white rounded-lg font-black text-xs uppercase tracking-widest border border-slate-700">
                                {{ $facturaSeleccionada->denominacion_documento }}
                            </span>
                            @if($empresa->es_contribuyente_formal)
                                <div class="py-1 px-3 bg-amber-50 border border-amber-300 rounded text-amber-900 font-black text-[10px] tracking-wide uppercase inline-block">
                                    CONTRIBUYENTE FORMAL DEL IVA - NO SUJETO AL COBRO NI RETENCIÓN DEL IMPUESTO AL VALOR AGREGADO (ART. 8 LEY DEL IVA)
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Datos del Documento y Control Fiscal -->
                    <div class="grid grid-cols-2 gap-4 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                        <div>
                            <div class="flex items-center space-x-1.5">
                                <span class="font-bold text-slate-700">{{ $facturaSeleccionada->denominacion_documento }} N°:</span>
                                <span class="font-black text-indigo-700 font-mono text-sm">{{ $facturaSeleccionada->numero_factura }}</span>
                            </div>
                            <div class="flex items-center space-x-1.5 mt-1">
                                <span class="font-bold text-slate-700">N° CONTROL FISCAL:</span>
                                <span class="font-mono text-slate-900 font-bold">{{ $facturaSeleccionada->numero_control_fiscal }}</span>
                            </div>
                            <div class="flex items-center space-x-1.5 mt-1">
                                <span class="font-bold text-slate-700">CÓDIGO OPERACIÓN:</span>
                                <span class="font-mono text-indigo-900 font-bold bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-200 text-[11px]">{{ $facturaSeleccionada->codigo_operacion }}</span>
                            </div>
                            <div class="flex items-center space-x-1.5 mt-1">
                                <span class="font-bold text-slate-700">DEPÓSITO / SUCURSAL:</span>
                                <span class="text-slate-800">{{ $facturaSeleccionada->deposito->nombre ?? 'Principal' }}</span>
                            </div>
                            <div class="flex items-center space-x-1.5 mt-1">
                                <span class="font-bold text-sky-900">CAJA DE ATENCIÓN:</span>
                                <span class="text-sky-800 font-bold bg-sky-100/80 px-1.5 py-0.5 rounded font-mono text-[11px]">{{ $facturaSeleccionada->nombre_caja }}</span>
                            </div>
                            @if($facturaSeleccionada->factura_origen_id)
                                <div class="mt-1 text-[11px] font-semibold text-rose-700">
                                    <span>DOCUMENTO AFECTADO: Factura N° {{ $facturaSeleccionada->facturaOrigen?->numero_factura }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="text-right">
                            <div class="flex items-center justify-end space-x-1.5">
                                <span class="font-bold text-slate-700">FECHA Y HORA (EXACTA):</span>
                                <span class="font-mono font-semibold text-slate-900">{{ $facturaSeleccionada->fecha_hora_emision_completa }}</span>
                            </div>
                            <div class="flex items-center justify-end space-x-1.5 mt-1">
                                <span class="font-bold text-slate-700">TASA OFICIAL BCV:</span>
                                <span class="font-mono font-bold text-slate-900">{{ number_format($facturaSeleccionada->tasa_cambio, 2) }} Bs./USD</span>
                            </div>
                            <div class="flex items-center justify-end space-x-1.5 mt-1">
                                <span class="font-bold text-amber-900">VENDEDOR / ASESOR:</span>
                                <span class="text-amber-800 font-bold bg-amber-100/80 px-1.5 py-0.5 rounded font-mono text-[11px]">{{ $facturaSeleccionada->nombre_vendedor }}</span>
                            </div>
                            <div class="flex items-center justify-end space-x-1.5 mt-1">
                                <span class="font-bold text-slate-700">CAJERO / OPERADOR:</span>
                                <span class="text-slate-800">{{ $facturaSeleccionada->usuario->nombre ?? 'Cajero' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Datos del Cliente -->
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <span class="text-[10px] font-bold text-slate-500 uppercase block">Razón Social / Nombre:</span>
                                <strong class="text-slate-900 text-xs block">{{ $facturaSeleccionada->cliente->nombre_razon_social ?? 'CONSUMIDOR FINAL' }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-slate-500 uppercase block">Cédula / RIF:</span>
                                <strong class="text-slate-900 text-xs font-mono block">{{ $facturaSeleccionada->cliente->numero_documento ?? 'V-99999999' }}</strong>
                            </div>
                            <div class="col-span-2 mt-1">
                                <span class="text-[10px] font-bold text-slate-500 uppercase block">Dirección Fiscal:</span>
                                <span class="text-slate-700 text-[11px] block">{{ $facturaSeleccionada->cliente->direccion ?? 'Ciudad' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla de Productos Facturados -->
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 text-slate-700 font-bold text-[10px] uppercase border-b border-slate-200">
                                <tr>
                                    <th class="py-2 px-3 text-center">#</th>
                                    <th class="py-2 px-3">Código</th>
                                    <th class="py-2 px-3">Descripción</th>
                                    <th class="py-2 px-3 text-center">Cant.</th>
                                    <th class="py-2 px-3 text-right">P. Unit ($)</th>
                                    <th class="py-2 px-3 text-right">P. Unit (Bs.)</th>
                                    <th class="py-2 px-3 text-center">Alic.</th>
                                    <th class="py-2 px-3 text-right">Total (Bs.)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($facturaSeleccionada->detalles as $idx => $det)
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-2 px-3 text-center text-slate-500">{{ $idx + 1 }}</td>
                                        <td class="py-2 px-3 font-mono text-[11px] text-slate-600">{{ $det->producto->codigo_interno ?? 'PROD' }}</td>
                                        <td class="py-2 px-3 font-bold text-slate-900">
                                            <span>{{ $det->producto->nombre ?? 'Artículo' }}</span>
                                            @if($det->es_venta_mayor && $det->presentacion)
                                                <span class="block text-[10px] text-emerald-700 font-semibold font-mono">
                                                    📦 Mayor: {{ $det->presentacion->nombre }} (Factor x{{ (float)$det->factor_conversion }})
                                                </span>
                                            @elseif($det->es_combo)
                                                <span class="block text-[10px] text-purple-700 font-semibold font-mono">
                                                    ✨ Combo / Kit Promocional
                                                </span>
                                            @endif
                                        </td>
                                        @php
                                            $esPes = $det->producto?->es_pesable ?? false;
                                            $dPrecio = $esPes ? 4 : 2;
                                            $dCant = $esPes ? 4 : 2;
                                        @endphp
                                        <td class="py-2 px-3 text-center font-bold font-mono">
                                            {{ (float) $det->cantidad == (int) $det->cantidad ? (int) $det->cantidad : number_format($det->cantidad, $dCant) }}
                                            <span class="text-[9px] text-slate-500">{{ $det->producto->unidadMedida->abreviatura ?? 'UND' }}</span>
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono text-slate-600">${{ number_format($det->precio_unitario_moneda_ref, $dPrecio) }}</td>
                                        <td class="py-2 px-3 text-right font-mono text-slate-800">{{ number_format($det->precio_unitario_moneda_base, $dPrecio) }}</td>
                                        <td class="py-2 px-3 text-center font-mono text-[10px]">
                                            @if((float) $det->alicuota_iva == 0)
                                                <span class="font-bold text-emerald-800 bg-emerald-50 px-1.5 py-0.5 rounded">(E) 0%</span>
                                            @elseif((float) $det->alicuota_iva == 16.00)
                                                <span class="font-bold text-slate-800 bg-slate-100 px-1.5 py-0.5 rounded">(G) 16%</span>
                                            @elseif((float) $det->alicuota_iva == 8.00)
                                                <span class="font-bold text-indigo-800 bg-indigo-50 px-1.5 py-0.5 rounded">(R) 8%</span>
                                            @else
                                                <span class="font-bold text-amber-800 bg-amber-50 px-1.5 py-0.5 rounded">{{ number_format($det->alicuota_iva, 0) }}%</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3 text-right font-bold font-mono text-slate-900">{{ number_format($det->total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Resumen Fiscal y Liquidación -->
                    <div class="grid grid-cols-2 gap-4 items-start">
                        
                        <!-- Formas de Pago Aplicadas (Split Payments) -->
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 space-y-2">
                            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Formas de Pago Aplicadas:</span>
                            <div class="space-y-1.5">
                                @foreach($facturaSeleccionada->pagos as $pago)
                                    <div class="flex justify-between items-center text-[11px] border-b border-slate-200/60 pb-1">
                                        <div>
                                            <span class="font-bold text-slate-800">{{ $pago->metodoPago->nombre ?? 'Método' }}</span>
                                            @if($pago->tasa_cambio_pago > 1)
                                                <span class="text-[9px] text-emerald-700 font-bold block">
                                                    💵 Tasa del dólar usada: {{ number_format($pago->tasa_cambio_pago, 2) }} Bs./$
                                                </span>
                                            @endif
                                            @if($pago->referencia_operacion)
                                                <span class="text-[9px] text-slate-500 block font-mono">
                                                    Ref: {{ $pago->referencia_operacion }} @if($pago->banco_origen) ({{ $pago->banco_origen }}) @endif
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-right font-mono">
                                            <span class="text-slate-900 font-bold">{{ number_format($pago->monto_equivalente_base, 2) }} Bs.</span>
                                            @if($pago->tasa_cambio_pago > 1)
                                                <span class="text-[10px] text-slate-500 block">(${{ number_format($pago->monto_en_moneda, 2) }} USD)</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if($facturaSeleccionada->comprobanteDiario)
                                <div class="pt-2 text-[10px] text-slate-500">
                                    <span>Asiento Contable: </span>
                                    <strong class="font-mono text-slate-700">{{ $facturaSeleccionada->comprobanteDiario->numero_asiento }}</strong>
                                </div>
                            @endif
                        </div>

                        <!-- Cuadro de Totales y Bases Imponibles -->
                        <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-1.5 text-[11px]">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal Neto:</span>
                                <span class="font-mono font-bold">{{ number_format($facturaSeleccionada->subtotal_neto, 2) }} Bs.</span>
                            </div>

                            @if($facturaSeleccionada->monto_exento > 0)
                                <div class="flex justify-between text-slate-600">
                                    <span>Monto Exento (E):</span>
                                    <span class="font-mono font-bold">{{ number_format($facturaSeleccionada->monto_exento, 2) }} Bs.</span>
                                </div>
                            @endif

                            @if($facturaSeleccionada->base_imponible_general > 0)
                                <div class="flex justify-between text-slate-600">
                                    <span>Base Imponible General (16%):</span>
                                    <span class="font-mono">{{ number_format($facturaSeleccionada->base_imponible_general, 2) }} Bs.</span>
                                </div>
                                <div class="flex justify-between text-slate-600">
                                    <span>IVA General (16%):</span>
                                    <span class="font-mono font-bold">{{ number_format($facturaSeleccionada->impuesto_general, 2) }} Bs.</span>
                                </div>
                            @endif

                            @if($facturaSeleccionada->base_imponible_reducida > 0)
                                <div class="flex justify-between text-slate-600">
                                    <span>Base Imponible Reducida (8%):</span>
                                    <span class="font-mono">{{ number_format($facturaSeleccionada->base_imponible_reducida, 2) }} Bs.</span>
                                </div>
                                <div class="flex justify-between text-slate-600">
                                    <span>IVA Reducido (8%):</span>
                                    <span class="font-mono font-bold">{{ number_format($facturaSeleccionada->impuesto_reducido, 2) }} Bs.</span>
                                </div>
                            @endif

                            @if($facturaSeleccionada->descuento_monto > 0)
                                <div class="flex justify-between text-rose-600 font-semibold">
                                    <span>Descuento ({{ number_format($facturaSeleccionada->descuento_porcentaje, 1) }}%):</span>
                                    <span class="font-mono">-{{ number_format($facturaSeleccionada->descuento_monto, 2) }} Bs.</span>
                                </div>
                            @endif

                            <div class="border-t border-slate-300 pt-2 flex justify-between items-baseline">
                                <strong class="text-sm text-slate-900 uppercase">Total a Pagar:</strong>
                                <strong class="text-base text-emerald-700 font-mono font-black">
                                    {{ number_format($facturaSeleccionada->total_neto_moneda_base, 2) }} Bs.
                                </strong>
                            </div>

                            <div class="flex justify-between items-baseline text-xs text-amber-700 font-bold border-t border-dashed border-slate-200 pt-1">
                                <span>Equivalente en Divisas:</span>
                                <span class="font-mono">${{ number_format($facturaSeleccionada->total_neto_moneda_referencia, 2) }} USD</span>
                            </div>
                        </div>

                    </div>

                    <!-- Frase de Conformidad y Cláusula de Recepción (Código de Comercio y Ley del IVA) -->
                    <div class="mt-4 pt-3 border-t border-slate-300 text-[10px] text-slate-700 space-y-2">
                        <p class="italic text-center leading-snug font-medium">
                            "Recibí conforme la cantidad y calidad de los bienes y/o servicios descritos en este documento a entera satisfacción, aceptando expresamente los términos mercantiles y constituyendo título ejecutivo y de crédito según las leyes vigentes."
                        </p>
                        <div class="grid grid-cols-2 gap-8 pt-4 text-center text-[9px] text-slate-600">
                            <div class="border-t border-slate-400 mx-3 pt-1">
                                <strong class="uppercase block font-bold text-slate-800">Firma del Cliente / Receptor</strong>
                                <span class="text-[8px] text-slate-500 font-mono">C.I. / RIF: {{ $facturaSeleccionada->cliente->numero_documento ?? 'V-________' }}</span>
                            </div>
                            <div class="border-t border-slate-400 mx-3 pt-1">
                                <strong class="uppercase block font-bold text-slate-800">Firma y Sello del Emisor</strong>
                                <span class="text-[8px] text-slate-500">Caja: {{ $facturaSeleccionada->nombre_caja }} &bull; Op: {{ $facturaSeleccionada->usuario->nombre ?? 'Cajero' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Pie Fiscal y Leyenda Legal Dinámica SENIAT -->
                    <div class="text-center pt-3 border-t border-slate-200 text-[9px] text-slate-500 space-y-0.5 leading-tight">
                        <p class="font-bold text-slate-700">DOCUMENTO EMITIDO CONFORME A LA PROVIDENCIA ADMINISTRATIVA N° {{ $empresa->numero_providencia_seniat ?: 'SNAT/2011/00071' }} DEL SENIAT</p>
                        @if($empresa->datos_imprenta_autorizada)
                            <p>{{ $empresa->datos_imprenta_autorizada }}</p>
                        @endif
                        @if($empresa->rango_control_asignado)
                            <p>{{ $empresa->rango_control_asignado }}</p>
                        @endif
                        <p>{{ $empresa->pie_factura ?: 'ESTE COMPROBANTE CONSTITUYE TÍTULO VALOR • GRACIAS POR SU COMPRA' }}</p>
                        <p class="font-bold text-slate-400 mt-1 uppercase text-[8px]">ORIGINAL: CLIENTE &bull; COPIA: CONTABILIDAD</p>
                    </div>

                </div>

                <!-- Footer del Modal (No se imprime) -->
                <div class="bg-slate-100 px-6 py-3 flex justify-between items-center border-t border-slate-200 no-print">
                    <button type="button" 
                            wire:click="cerrarVisualizacion"
                            class="px-4 py-2 text-slate-600 hover:text-slate-800 text-xs font-semibold">
                        Cerrar Previsualización
                    </button>

                    <div class="flex items-center space-x-2">
                        @if($facturaSeleccionada->estado === 'PAGADA' && (auth()->user()?->tienePermiso('ventas.auditar') || auth()->user()?->tienePermiso('ventas.modificar')))
                            <button type="button" 
                                    wire:click="abrirModalAnularFactura({{ $facturaSeleccionada->id }})"
                                    class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md shadow-rose-600/20 flex items-center space-x-1.5 transition">
                                <span>✖</span>
                                <span>Anular / Nota de Crédito</span>
                            </button>
                        @endif

                        <button type="button" 
                                @click="imprimirFactura()"
                                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-lg shadow-indigo-600/30 flex items-center space-x-2 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                            <span>Imprimir Documento</span>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    @endif

    <!-- ======================================================== -->
    <!-- MODAL DE ANULACIÓN FISCAL Y EMISIÓN DE NOTA DE CRÉDITO -->
    <!-- ======================================================== -->
    @if($mostrarModalAnulacion)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 text-slate-100 rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Encabezado Modal -->
                <div class="bg-rose-950/60 border-b border-rose-800/60 p-4 flex items-center justify-between">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-xl bg-rose-600/20 border border-rose-500/40 flex items-center justify-center text-rose-400">
                            <span class="text-base">⚠</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-white">Anulación Fiscal de Factura</h3>
                            <p class="text-[11px] text-rose-300 font-medium">Emisión obligatoria de Nota de Crédito (SENIAT)</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalAnulacion" class="text-slate-400 hover:text-white p-1 rounded-lg text-lg font-bold">
                        &times;
                    </button>
                </div>

                <!-- Formulario de Anulación -->
                <form wire:submit="procesarAnulacionFactura" class="p-5 space-y-4">
                    
                    <!-- Resumen de la Factura a Anular -->
                    <div class="bg-slate-950/60 border border-slate-800 rounded-xl p-3 space-y-1.5 text-xs">
                        <div class="flex justify-between items-center text-slate-400">
                            <span>Factura a Afectar:</span>
                            <span class="font-mono font-bold text-indigo-400">{{ $facturaParaAnularNumero }}</span>
                        </div>
                        <div class="flex justify-between items-center text-slate-400">
                            <span>Número de Control:</span>
                            <span class="font-mono text-slate-300">{{ $facturaParaAnularControl }}</span>
                        </div>
                        <div class="flex justify-between items-center text-slate-400">
                            <span>Cliente / Razón Social:</span>
                            <span class="font-medium text-slate-200 truncate max-w-[220px]">{{ $facturaParaAnularCliente }}</span>
                        </div>
                        <div class="flex justify-between items-center border-t border-slate-800 pt-1.5 text-slate-300">
                            <span>Monto Total:</span>
                            <div class="text-right">
                                <strong class="font-mono text-emerald-400 text-sm block">{{ number_format($facturaParaAnularTotalBs, 2) }} Bs.</strong>
                                <span class="font-mono text-[10px] text-amber-400">(${{ number_format($facturaParaAnularTotalUsd, 2) }} USD)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Advertencia Fiscal y de Inventario -->
                    <div class="p-3 bg-amber-500/10 border border-amber-500/20 rounded-xl text-amber-300 text-xs space-y-1 leading-relaxed">
                        <strong class="block font-bold">Aviso Legal y Contable:</strong>
                        <p>Esta acción emitirá una Nota de Crédito oficial con numeración correlativa fiscal, reincorporará el stock de mercancía a Kárdex y registrará el asiento de reversión contable.</p>
                    </div>

                    <!-- Motivo Legal de Anulación -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                            Motivo Fiscal de Anulación <span class="text-rose-400">*</span>
                        </label>
                        <textarea wire:model="motivoAnulacion" 
                                  rows="3" 
                                  placeholder="Ej: Devolución total por mercancía defectuosa autorizada por el cliente..."
                                  class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent transition"></textarea>
                        <div class="flex justify-between text-[10px] text-slate-500 mt-0.5">
                            <span>Mínimo 10 caracteres requeridos.</span>
                            <span>{{ strlen($motivoAnulacion) }} caracteres</span>
                        </div>
                        @error('motivoAnulacion')
                            <p class="mt-1 text-xs text-rose-400 font-medium">⚠ {{ $message }}</p>
                        @enderror
                    </div>

                    <!-- PIN / Contraseña de Supervisor -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                            PIN o Contraseña de Supervisor <span class="text-rose-400">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" 
                                   wire:model="pinSupervisorAnulacion" 
                                   placeholder="••••••••" 
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent transition">
                        </div>
                        <p class="text-[10px] text-slate-500 mt-1">Requiere credenciales con rol de Administrador o Super Administrador.</p>
                        @error('pinSupervisorAnulacion')
                            <p class="mt-1 text-xs text-rose-400 font-medium">⚠ {{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Botones de Acción -->
                    <div class="pt-2 flex items-center justify-between border-t border-slate-800">
                        <button type="button" 
                                wire:click="solicitarAutorizacionAnulacion"
                                class="px-3 py-2 bg-amber-600/20 hover:bg-amber-600 text-amber-300 hover:text-white border border-amber-500/40 rounded-xl text-xs font-bold transition flex items-center space-x-1 cursor-pointer">
                            <span>🛡️</span>
                            <span>Pedir PIN Supervisor</span>
                        </button>
                        <div class="flex items-center space-x-2">
                            <button type="button" 
                                    wire:click="cerrarModalAnulacion"
                                    class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-semibold transition cursor-pointer">
                                Cancelar
                            </button>
                            <button type="submit" 
                                    wire:loading.attr="disabled"
                                    class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-rose-600/30 flex items-center space-x-1.5 transition disabled:opacity-50 cursor-pointer">
                                <span wire:loading.remove wire:target="procesarAnulacionFactura">Confirmar Nota de Crédito</span>
                                <span wire:loading wire:target="procesarAnulacionFactura">Procesando...</span>
                            </button>
                        </div>
                    </div>

                </form>

            </div>
        </div>
    @endif

    <!-- ======================================================== -->
    <!-- MODAL LIBRO DE VENTAS FISCAL (SENIAT - REGLAMENTO LEY IVA) -->
    <!-- ======================================================== -->
    @if($mostrarModalLibroVentas)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-3">
            <div class="bg-white text-slate-900 rounded-2xl shadow-2xl border border-slate-300 w-full max-w-6xl overflow-hidden animate-in fade-in zoom-in-95 duration-200 flex flex-col max-h-[92vh]">
                
                <!-- Encabezado del Modal (No se imprime) -->
                <div class="bg-slate-900 text-white px-6 py-3.5 flex justify-between items-center no-print">
                    <div class="flex items-center space-x-2.5">
                        <span class="text-xl">📊</span>
                        <div>
                            <h3 class="text-sm font-bold text-white">Libro de Ventas Fiscal (Normativa SENIAT)</h3>
                            <p class="text-[11px] text-slate-400">Reglamento de la Ley del IVA • Providencia SNAT/2011/00071</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center space-x-3">
                        <button type="button" 
                                onclick="window.print()" 
                                class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-lg shadow flex items-center space-x-1.5 transition">
                            <span>🖨️</span>
                            <span>Imprimir Libro de Ventas</span>
                        </button>
                        <button wire:click="cerrarLibroVentas" class="text-slate-400 hover:text-white text-2xl font-bold leading-none">&times;</button>
                    </div>
                </div>

                <!-- Contenido Imprimible del Libro de Ventas -->
                <div class="p-6 overflow-y-auto space-y-4 font-sans text-xs">
                    
                    <!-- Membrete Fiscal -->
                    <div class="text-center border-b border-slate-300 pb-3 space-y-0.5">
                        <h2 class="text-sm font-black uppercase text-slate-900">{{ $empresa->nombre_razon_social }}</h2>
                        <p class="text-[11px] font-bold text-slate-700">RIF: {{ $empresa->identificacion_fiscal }} &bull; {{ $empresa->condicion_seniat }}</p>
                        <p class="text-[10px] text-slate-600">{{ $empresa->direccion }} &bull; {{ $empresa->ciudad }}</p>
                        <h3 class="text-xs font-black uppercase tracking-wider text-indigo-900 pt-1">LIBRO DE VENTAS FISCAL</h3>
                        <p class="text-[10px] font-mono text-slate-600 font-semibold">
                            PERÍODO: {{ $fechaInicio ? date('d/m/Y', strtotime($fechaInicio)) : 'Inicio' }} AL {{ $fechaFin ? date('d/m/Y', strtotime($fechaFin)) : 'Actualidad' }}
                        </p>
                    </div>

                    <!-- Tabla Oficial del Libro de Ventas -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-[9px] border-collapse border border-slate-300">
                            <thead class="bg-slate-100 text-slate-800 font-bold uppercase border-b border-slate-300">
                                <tr>
                                    <th class="py-1.5 px-2 border border-slate-300 text-center">Op.#</th>
                                    <th class="py-1.5 px-2 border border-slate-300">Fecha</th>
                                    <th class="py-1.5 px-2 border border-slate-300">RIF / C.I.</th>
                                    <th class="py-1.5 px-2 border border-slate-300">Nombre o Razón Social</th>
                                    <th class="py-1.5 px-2 border border-slate-300 text-center">N° Factura</th>
                                    <th class="py-1.5 px-2 border border-slate-300 text-center">N° Control</th>
                                    <th class="py-1.5 px-2 border border-slate-300 text-right">Total Ventas (Bs.)</th>
                                    <th class="py-1.5 px-2 border border-slate-300 text-right">Ventas Exentas</th>
                                    <th class="py-1.5 px-2 border border-slate-300 text-right">Base 16%</th>
                                    <th class="py-1.5 px-2 border border-slate-300 text-right">IVA 16%</th>
                                    <th class="py-1.5 px-2 border border-slate-300 text-right">Base 8%</th>
                                    <th class="py-1.5 px-2 border border-slate-300 text-right">IVA 8%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse($facturasLibro as $numOp => $fac)
                                    <tr class="{{ $fac->estado === 'ANULADA' ? 'bg-rose-50 text-rose-700' : 'hover:bg-slate-50' }}">
                                        <td class="py-1 px-2 border border-slate-200 text-center font-mono">{{ $numOp + 1 }}</td>
                                        <td class="py-1 px-2 border border-slate-200 font-mono">{{ date('d/m/Y', strtotime($fac->fecha_emision)) }}</td>
                                        <td class="py-1 px-2 border border-slate-200 font-mono font-bold">{{ $fac->cliente->numero_documento ?? 'V-00000000' }}</td>
                                        <td class="py-1 px-2 border border-slate-200 font-semibold truncate max-w-[150px]">{{ $fac->cliente->nombre_razon_social ?? 'CONSUMIDOR FINAL' }}</td>
                                        <td class="py-1 px-2 border border-slate-200 text-center font-mono font-bold">{{ $fac->numero_factura }}</td>
                                        <td class="py-1 px-2 border border-slate-200 text-center font-mono">{{ $fac->numero_control_fiscal }}</td>
                                        <td class="py-1 px-2 border border-slate-200 text-right font-mono font-bold">
                                            {{ $fac->estado === 'ANULADA' ? '0.00' : number_format($fac->total_neto_moneda_base, 2) }}
                                        </td>
                                        <td class="py-1 px-2 border border-slate-200 text-right font-mono">
                                            {{ $fac->estado === 'ANULADA' ? '0.00' : number_format($fac->monto_exento, 2) }}
                                        </td>
                                        <td class="py-1 px-2 border border-slate-200 text-right font-mono">
                                            {{ $fac->estado === 'ANULADA' ? '0.00' : number_format($fac->base_imponible_general, 2) }}
                                        </td>
                                        <td class="py-1 px-2 border border-slate-200 text-right font-mono font-semibold">
                                            {{ $fac->estado === 'ANULADA' ? '0.00' : number_format($fac->impuesto_general, 2) }}
                                        </td>
                                        <td class="py-1 px-2 border border-slate-200 text-right font-mono">
                                            {{ $fac->estado === 'ANULADA' ? '0.00' : number_format($fac->base_imponible_reducida, 2) }}
                                        </td>
                                        <td class="py-1 px-2 border border-slate-200 text-right font-mono font-semibold">
                                            {{ $fac->estado === 'ANULADA' ? '0.00' : number_format($fac->impuesto_reducido, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="12" class="p-4 text-center text-slate-500 text-xs">
                                            No se registran operaciones en el período consultado.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-slate-100 font-black border-t-2 border-slate-400">
                                <tr>
                                    <td colspan="6" class="py-2 px-2 text-right uppercase border border-slate-300">TOTALES GENERALES DEL PERÍODO:</td>
                                    <td class="py-2 px-2 text-right font-mono border border-slate-300 text-indigo-900">{{ number_format($totalBasePeriodo, 2) }}</td>
                                    <td class="py-2 px-2 text-right font-mono border border-slate-300">{{ number_format($totalExentoPeriodo, 2) }}</td>
                                    <td class="py-2 px-2 text-right font-mono border border-slate-300">{{ number_format($facturasLibro->where('estado', 'PAGADA')->sum('base_imponible_general'), 2) }}</td>
                                    <td class="py-2 px-2 text-right font-mono border border-slate-300 text-emerald-800">{{ number_format($facturasLibro->where('estado', 'PAGADA')->sum('impuesto_general'), 2) }}</td>
                                    <td class="py-2 px-2 text-right font-mono border border-slate-300">{{ number_format($facturasLibro->where('estado', 'PAGADA')->sum('base_imponible_reducida'), 2) }}</td>
                                    <td class="py-2 px-2 text-right font-mono border border-slate-300">{{ number_format($facturasLibro->where('estado', 'PAGADA')->sum('impuesto_reducido'), 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Resumen Tributario SENIAT -->
                    <div class="pt-3 border-t border-slate-300 text-[10px] text-slate-600 flex justify-between items-center">
                        <p>Total de Documentos Registrados: <strong>{{ $facturasLibro->count() }}</strong></p>
                        <p class="font-bold text-slate-700">DOCUMENTO DE CARÁCTER TRIBUTARIO OBLIGATORIO SEGÚN EL ART. 76 DEL REGLAMENTO DE LA LEY DEL IVA</p>
                    </div>
                </div>

                <!-- Footer del Modal -->
                <div class="bg-slate-100 px-6 py-2.5 flex justify-end border-t border-slate-200 no-print">
                    <button type="button" 
                            wire:click="cerrarLibroVentas" 
                            class="px-4 py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-semibold">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL 1: EMITIR COMPROBANTE DE RETENCIÓN DE IVA (14 CARACTERES) -->
    @if($mostrarModalCrearRetencion)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-indigo-900/60 p-4 border-b border-indigo-800 flex justify-between items-center text-white">
                    <div class="flex items-center space-x-2">
                        <span class="text-xl">📋</span>
                        <div>
                            <h3 class="font-bold text-sm">Emitir Comprobante de Retención de I.V.A.</h3>
                            <p class="text-[10px] text-indigo-300">Genera automáticamente la numeración fiscal reglamentaria de 14 dígitos (AAAAMMSSSSSSSS)</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalRetencion" class="text-indigo-300 hover:text-white font-bold text-lg">&times;</button>
                </div>

                <form wire:submit.prevent="guardarRetencion" class="p-5 space-y-4 text-xs text-slate-200">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">Proveedor / Sujeto Retenido:</label>
                            <select wire:model.live="retProveedorId" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                @foreach($proveedores as $prov)
                                    <option value="{{ $prov->id }}">{{ $prov->nombre_razon_social }} (RIF: {{ $prov->tipo_documento }}-{{ $prov->numero_documento }}) - {{ $prov->email ?: 'Sin correo' }}</option>
                                @endforeach
                            </select>
                            <span class="text-[10px] text-slate-500 mt-1 block">El correo del proveedor es exigido obligatoriamente por el SENIAT.</span>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">N° de Factura Afectada:</label>
                            <input type="text" wire:model="retNumeroFactura" placeholder="Ej: FAC-10293" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                            @error('retNumeroFactura') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">N° de Control Fiscal Afectado:</label>
                            <input type="text" wire:model="retNumeroControl" placeholder="Ej: 00-009182" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                            @error('retNumeroControl') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Fecha de la Factura:</label>
                            <input type="date" wire:model="retFechaFactura" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Porcentaje de Retención:</label>
                            <select wire:model.live="retPorcentaje" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                                <option value="75">75% (Retención General Sujetos Pasivos Especiales)</option>
                                <option value="100">100% (Retención Total / Proveedores sin RIF o casos especiales)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Base Imponible (Bs.):</label>
                            <input type="number" step="0.01" wire:model.live.debounce.300ms="retBaseImponible" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-emerald-400 font-bold font-mono">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Monto Exento (Bs.):</label>
                            <input type="number" step="0.01" wire:model.live.debounce.300ms="retMontoExento" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                        </div>
                    </div>

                    <!-- Cuadro de Cálculo Automático -->
                    <div class="p-3.5 bg-slate-950 rounded-xl border border-slate-800 grid grid-cols-3 gap-2 text-center text-xs">
                        <div>
                            <span class="text-slate-400 block text-[10px]">IVA Causado (16%):</span>
                            <strong class="text-white font-mono">{{ number_format(($retBaseImponible * 16) / 100, 2) }} Bs.</strong>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Total Factura:</span>
                            <strong class="text-indigo-400 font-mono">{{ number_format($retMontoTotal, 2) }} Bs.</strong>
                        </div>
                        <div class="bg-indigo-950/60 p-1.5 rounded-lg border border-indigo-800">
                            <span class="text-indigo-300 block text-[10px] font-bold">Monto a Retener ({{ number_format($retPorcentaje, 0) }}%):</span>
                            <strong class="text-emerald-400 text-sm font-mono">{{ number_format((($retBaseImponible * 16 / 100) * $retPorcentaje / 100), 2) }} Bs.</strong>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2 pt-3 border-t border-slate-800">
                        <button type="button" wire:click="cerrarModalRetencion" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 rounded-xl font-semibold text-slate-300">Cancelar</button>
                        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-lg shadow-emerald-600/30">Generar y Emitir Comprobante (14 Dígitos)</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL 2: VER / IMPRIMIR COMPROBANTE DE RETENCIÓN DE IVA (FORMATO OFICIAL SENIAT) -->
    @if($mostrarModalVerRetencion && $retencionSeleccionada)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white text-slate-900 rounded-2xl shadow-2xl border border-slate-300 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in duration-200">
                <div class="bg-slate-900 text-white px-6 py-3 flex justify-between items-center no-print">
                    <div class="flex items-center space-x-2">
                        <span class="text-lg">📋</span>
                        <h3 class="font-bold text-sm">Comprobante de Retención de I.V.A. (Norma Oficial)</h3>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button type="button" @click="imprimirFactura()" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold transition flex items-center space-x-1.5">
                            <span>🖨️</span>
                            <span>Imprimir Comprobante</span>
                        </button>
                        <button type="button" wire:click="cerrarModalRetencion" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                    </div>
                </div>

                <!-- SECCIÓN IMPRIMIBLE COMPROBANTE DE RETENCIÓN -->
                <div id="seccion-impresion-retencion" class="p-8 space-y-4 bg-white text-slate-900 text-xs font-sans max-h-[80vh] overflow-y-auto">
                    <!-- Membrete Agente de Retención -->
                    <div class="border-b border-slate-300 pb-3 text-center">
                        <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">{{ $empresa->nombre_razon_social }}</h2>
                        <p class="text-xs font-bold text-indigo-900">RIF: {{ $empresa->identificacion_fiscal }} &bull; {{ $empresa->condicion_seniat }}</p>
                        <p class="text-[10px] text-slate-600">{{ $empresa->direccion }} &bull; {{ $empresa->ciudad }}</p>
                        <p class="text-[10px] text-slate-600">Teléfonos: {{ $empresa->telefono_principal }} &bull; Correo: {{ $empresa->email }}</p>
                    </div>

                    <!-- Título y Número de 14 Caracteres -->
                    <div class="text-center py-2 bg-slate-50 border border-slate-200 rounded-xl">
                        <h3 class="text-base font-black uppercase text-slate-900 tracking-wide">COMPROBANTE DE RETENCIÓN DEL IMPUESTO AL VALOR AGREGADO (I.V.A.)</h3>
                        <p class="text-[10px] text-slate-600">(Ley que establece el Impuesto al Valor Agregado - Providencia Administrativa N° SNAT/2015/0049)</p>
                    </div>

                    <!-- Bloque de Datos del Comprobante y Sujetos -->
                    <div class="grid grid-cols-2 gap-4 text-xs">
                        <!-- Datos de Control -->
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                            <div><strong class="text-slate-700">N° COMPROBANTE (14 DÍGITOS):</strong> <span class="font-mono font-black text-indigo-900 text-sm">{{ $retencionSeleccionada->numero_comprobante }}</span></div>
                            <div><strong class="text-slate-700">FECHA Y HORA DE EMISIÓN:</strong> <span class="font-mono">{{ $retencionSeleccionada->fecha_emision->format('d/m/Y h:i:s A') }}</span></div>
                            <div><strong class="text-slate-700">PERÍODO FISCAL:</strong> <span class="font-mono font-bold">{{ $retencionSeleccionada->periodo_fiscal }}</span></div>
                        </div>

                        <!-- Datos del Proveedor / Sujeto Retenido -->
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                            <div><strong class="text-slate-700">SUJETO RETENIDO (PROVEEDOR):</strong> <span class="font-bold">{{ $retencionSeleccionada->proveedor_nombre }}</span></div>
                            <div><strong class="text-slate-700">RIF DEL PROVEEDOR:</strong> <span class="font-mono font-bold">{{ $retencionSeleccionada->proveedor_rif }}</span></div>
                            <div><strong class="text-slate-700">CORREO ELECTRÓNICO (OBLIGATORIO):</strong> <span class="font-mono text-indigo-800">{{ $retencionSeleccionada->proveedor_email }}</span></div>
                            <div><strong class="text-slate-700">DOMICILIO FISCAL:</strong> <span class="text-[10px] text-slate-600 block">{{ $retencionSeleccionada->proveedor_direccion }}</span></div>
                        </div>
                    </div>

                    <!-- Tabla de Operaciones y Facturas Retenidas -->
                    <div class="border border-slate-300 rounded-xl overflow-hidden mt-3">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 text-slate-700 font-bold text-[10px] uppercase border-b border-slate-300 text-center">
                                <tr>
                                    <th class="py-2 px-2 border-r border-slate-300">Oper.</th>
                                    <th class="py-2 px-2 border-r border-slate-300">Fecha Fac.</th>
                                    <th class="py-2 px-2 border-r border-slate-300">N° Factura</th>
                                    <th class="py-2 px-2 border-r border-slate-300">N° Control</th>
                                    <th class="py-2 px-2 border-r border-slate-300 text-right">Total Factura (Bs.)</th>
                                    <th class="py-2 px-2 border-r border-slate-300 text-right">Base Imponible (Bs.)</th>
                                    <th class="py-2 px-2 border-r border-slate-300 text-center">% Alic.</th>
                                    <th class="py-2 px-2 border-r border-slate-300 text-right">Impuesto IVA (Bs.)</th>
                                    <th class="py-2 px-2 border-r border-slate-300 text-center">% Ret.</th>
                                    <th class="py-2 px-2 text-right">IVA Retenido (Bs.)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <tr>
                                    <td class="py-2 px-2 text-center border-r border-slate-200 font-mono">1</td>
                                    <td class="py-2 px-2 text-center border-r border-slate-200 font-mono">{{ $retencionSeleccionada->fecha_factura_afectada?->format('d/m/Y') }}</td>
                                    <td class="py-2 px-2 text-center border-r border-slate-200 font-mono font-bold">{{ $retencionSeleccionada->numero_factura_afectada }}</td>
                                    <td class="py-2 px-2 text-center border-r border-slate-200 font-mono">{{ $retencionSeleccionada->numero_control_afectada }}</td>
                                    <td class="py-2 px-2 text-right border-r border-slate-200 font-mono">{{ number_format($retencionSeleccionada->monto_total_factura, 2) }}</td>
                                    <td class="py-2 px-2 text-right border-r border-slate-200 font-mono font-bold">{{ number_format($retencionSeleccionada->base_imponible, 2) }}</td>
                                    <td class="py-2 px-2 text-center border-r border-slate-200 font-mono">{{ number_format($retencionSeleccionada->alicuota_iva, 0) }}%</td>
                                    <td class="py-2 px-2 text-right border-r border-slate-200 font-mono">{{ number_format($retencionSeleccionada->impuesto_iva, 2) }}</td>
                                    <td class="py-2 px-2 text-center border-r border-slate-200 font-mono font-bold text-indigo-900">{{ number_format($retencionSeleccionada->porcentaje_retencion, 0) }}%</td>
                                    <td class="py-2 px-2 text-right font-mono font-black text-emerald-700 text-sm">{{ number_format($retencionSeleccionada->monto_retenido, 2) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-slate-100 font-black border-t-2 border-slate-300">
                                <tr>
                                    <td colspan="4" class="py-2 px-2 text-right uppercase">TOTALES:</td>
                                    <td class="py-2 px-2 text-right font-mono">{{ number_format($retencionSeleccionada->monto_total_factura, 2) }}</td>
                                    <td class="py-2 px-2 text-right font-mono">{{ number_format($retencionSeleccionada->base_imponible, 2) }}</td>
                                    <td class="py-2 px-2 text-center font-mono">-</td>
                                    <td class="py-2 px-2 text-right font-mono">{{ number_format($retencionSeleccionada->impuesto_iva, 2) }}</td>
                                    <td class="py-2 px-2 text-center font-mono">-</td>
                                    <td class="py-2 px-2 text-right font-mono text-emerald-800 text-sm">{{ number_format($retencionSeleccionada->monto_retenido, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Frase Legal de Conformidad y Firmas -->
                    <div class="mt-6 pt-4 border-t border-slate-300 text-[10px] space-y-4">
                        <p class="text-slate-600 text-center italic">
                            "Este comprobante se emite conforme a lo establecido en la Providencia Administrativa N° SNAT/2015/0049 del SENIAT. El impuesto retenido será enterado al Fisco Nacional en los plazos previstos por la normativa tributaria."
                        </p>
                        <div class="grid grid-cols-2 gap-12 pt-6 text-center text-slate-700">
                            <div class="border-t border-slate-400 pt-1">
                                <strong class="uppercase block font-bold">Firma y Sello del Agente de Retención</strong>
                                <span class="text-[9px] text-slate-500">{{ $empresa->nombre_razon_social }} &bull; RIF: {{ $empresa->identificacion_fiscal }}</span>
                            </div>
                            <div class="border-t border-slate-400 pt-1">
                                <strong class="uppercase block font-bold">Firma y Sello del Sujeto Retenido (Proveedor)</strong>
                                <span class="text-[9px] text-slate-500">Fecha y Hora de Recepción Conforme</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-100 px-6 py-2.5 flex justify-end border-t border-slate-200 no-print">
                    <button type="button" wire:click="cerrarModalRetencion" class="px-4 py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-semibold">Cerrar</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL 3: EMITIR BOLETO AÉREO / TRANSPORTE (14 CARACTERES) -->
    @if($mostrarModalCrearBoleto)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-sky-900/60 p-4 border-b border-sky-800 flex justify-between items-center text-white">
                    <div class="flex items-center space-x-2">
                        <span class="text-xl">✈️</span>
                        <div>
                            <h3 class="font-bold text-sm">Emitir Boleto de Transporte Aéreo / Pasajeros</h3>
                            <p class="text-[10px] text-sky-300">Genera la numeración reglamentaria de 14 dígitos (ej: 04400000000001) según Providencia SNAT/2011/00071</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalBoleto" class="text-sky-300 hover:text-white font-bold text-lg">&times;</button>
                </div>

                <form wire:submit.prevent="guardarBoleto" class="p-5 space-y-4 text-xs text-slate-200">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">Nombre Completo del Pasajero:</label>
                            <input type="text" wire:model="bolPasajeroNombre" placeholder="Ej: CARLOS ENRIQUE PÉREZ GÓMEZ" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white uppercase">
                            @error('bolPasajeroNombre') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Cédula o Pasaporte:</label>
                            <input type="text" wire:model="bolPasajeroDoc" placeholder="Ej: V-18456789 o PAS-992819" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                            @error('bolPasajeroDoc') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Correo Electrónico (Obligatorio SENIAT):</label>
                            <input type="email" wire:model="bolPasajeroEmail" placeholder="pasajero@correo.com" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                            @error('bolPasajeroEmail') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Origen:</label>
                            <input type="text" wire:model="bolOrigen" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Destino:</label>
                            <input type="text" wire:model="bolDestino" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Vuelo N°:</label>
                            <input type="text" wire:model="bolNumeroVuelo" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Fecha y Hora de Salida:</label>
                            <input type="datetime-local" wire:model="bolFechaVuelo" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Tarifa Neta ($ USD):</label>
                            <input type="number" step="0.01" wire:model.live="bolTarifaBase" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-emerald-400 font-bold font-mono">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Tasas Aeroportuarias ($ USD):</label>
                            <input type="number" step="0.01" wire:model.live="bolTasas" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2 pt-3 border-t border-slate-800">
                        <button type="button" wire:click="cerrarModalBoleto" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 rounded-xl font-semibold text-slate-300">Cancelar</button>
                        <button type="submit" class="px-5 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl shadow-lg shadow-sky-600/30">Emitir Boleto Oficial (14 Dígitos)</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL 4: VER / IMPRIMIR BOLETO AÉREO (FORMATO OFICIAL SENIAT) -->
    @if($mostrarModalVerBoleto && $boletoSeleccionado)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white text-slate-900 rounded-2xl shadow-2xl border border-slate-300 w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in duration-200">
                <div class="bg-slate-900 text-white px-6 py-3 flex justify-between items-center no-print">
                    <div class="flex items-center space-x-2">
                        <span class="text-lg">✈️</span>
                        <h3 class="font-bold text-sm">Boleto Aéreo de Pasajeros (Norma SENIAT)</h3>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button type="button" @click="imprimirFactura()" class="px-4 py-1.5 bg-sky-600 hover:bg-sky-500 text-white rounded-lg text-xs font-bold transition flex items-center space-x-1.5">
                            <span>🖨️</span>
                            <span>Imprimir Boleto</span>
                        </button>
                        <button type="button" wire:click="cerrarModalBoleto" class="text-slate-400 hover:text-white text-lg font-bold">&times;</button>
                    </div>
                </div>

                <!-- SECCIÓN IMPRIMIBLE BOLETO AÉREO -->
                <div id="seccion-impresion-boleto" class="p-8 space-y-4 bg-white text-slate-900 text-xs font-sans max-h-[80vh] overflow-y-auto">
                    <!-- Membrete Emisor -->
                    <div class="border-b border-slate-300 pb-3 text-center">
                        <h2 class="text-base font-black uppercase tracking-wider text-slate-900">{{ $boletoSeleccionado->aerolinea_nombre }}</h2>
                        <p class="text-xs font-bold text-sky-900">RIF: {{ $boletoSeleccionado->aerolinea_rif }} &bull; Correo: {{ $boletoSeleccionado->aerolinea_email }}</p>
                        <p class="text-[10px] text-slate-600">{{ $boletoSeleccionado->aerolinea_domicilio }}</p>
                    </div>

                    <!-- Título y Número de 14 Caracteres -->
                    <div class="text-center py-2 bg-sky-50 border border-sky-200 rounded-xl">
                        <h3 class="text-base font-black uppercase text-sky-950 tracking-wide">BOLETO DE TRANSPORTE AÉREO DE PASAJEROS</h3>
                        <p class="text-[10px] text-slate-600">(Providencia Administrativa N° SNAT/2011/00071 - PA 00093 del SENIAT)</p>
                    </div>

                    <!-- Bloque de Datos del Boleto -->
                    <div class="grid grid-cols-2 gap-4 text-xs">
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                            <div><strong class="text-slate-700">N° BOLETO (14 DÍGITOS):</strong> <span class="font-mono font-black text-sky-900 text-sm">{{ $boletoSeleccionado->numero_boleto }}</span></div>
                            <div><strong class="text-slate-700">CÓDIGO DE OPERACIÓN:</strong> <span class="font-mono font-bold bg-sky-100 text-sky-900 px-1 rounded">{{ $boletoSeleccionado->codigo_operacion }}</span></div>
                            <div><strong class="text-slate-700">FECHA Y HORA DE EMISIÓN:</strong> <span class="font-mono">{{ $boletoSeleccionado->fecha_hora_emision->format('d/m/Y h:i:s A') }}</span></div>
                        </div>

                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                            <div><strong class="text-slate-700">PASAJERO:</strong> <span class="font-bold uppercase">{{ $boletoSeleccionado->pasajero_nombre }}</span></div>
                            <div><strong class="text-slate-700">DOC. IDENTIFICACIÓN:</strong> <span class="font-mono font-bold">{{ $boletoSeleccionado->pasajero_documento }}</span></div>
                            <div><strong class="text-slate-700">CORREO ELECTRÓNICO (OBLIGATORIO):</strong> <span class="font-mono text-sky-800">{{ $boletoSeleccionado->pasajero_email }}</span></div>
                            <div><strong class="text-slate-700">NACIONALIDAD:</strong> <span>{{ $boletoSeleccionado->pasajero_nacionalidad }}</span></div>
                        </div>
                    </div>

                    <!-- Datos del Vuelo e Itinerario -->
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl">
                        <div class="grid grid-cols-4 gap-3 text-center">
                            <div>
                                <span class="text-[10px] text-slate-500 uppercase block font-bold">Origen</span>
                                <strong class="text-sm text-slate-900">{{ $boletoSeleccionado->origen }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-500 uppercase block font-bold">Destino</span>
                                <strong class="text-sm text-indigo-900">{{ $boletoSeleccionado->destino }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-500 uppercase block font-bold">Vuelo N° / Clase</span>
                                <strong class="text-xs text-slate-900 font-mono">{{ $boletoSeleccionado->numero_vuelo }} ({{ $boletoSeleccionado->clase }})</strong>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-500 uppercase block font-bold">Fecha / Hora de Salida</span>
                                <strong class="text-xs text-slate-900 font-mono">{{ $boletoSeleccionado->fecha_hora_vuelo->format('d/m/Y h:i A') }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Desglose Tarifario Fiscal -->
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5 text-xs">
                        <div class="flex justify-between text-slate-600">
                            <span>Tarifa Neta de Transporte:</span>
                            <span class="font-mono font-bold">{{ number_format($boletoSeleccionado->tarifa_base, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Tasas e Impuestos Aeroportuarios:</span>
                            <span class="font-mono">{{ number_format($boletoSeleccionado->tasas_aeroportuarias, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Impuesto al Valor Agregado (IVA 16%):</span>
                            <span class="font-mono">{{ number_format($boletoSeleccionado->impuesto_iva, 2) }} Bs.</span>
                        </div>
                        <div class="border-t border-slate-300 pt-2 flex justify-between items-baseline">
                            <strong class="text-sm uppercase text-slate-900">Total Facturado en Bolívares:</strong>
                            <strong class="text-base text-emerald-700 font-mono font-black">{{ number_format($boletoSeleccionado->total_bolivares, 2) }} Bs.</strong>
                        </div>
                        <div class="flex justify-between text-amber-700 text-xs font-bold pt-1 border-t border-dashed border-slate-200">
                            <span>Equivalente en Divisas (Tasa BCV {{ number_format($boletoSeleccionado->tasa_cambio, 2) }} Bs./$):</span>
                            <span class="font-mono">${{ number_format($boletoSeleccionado->total_divisas, 2) }} USD</span>
                        </div>
                    </div>

                    <!-- Frase de Conformidad del Pasajero y Firmas -->
                    <div class="mt-4 pt-3 border-t border-slate-300 text-[10px] space-y-3">
                        <p class="text-slate-600 text-center italic">
                            "El pasajero declara haber recibido y aceptado las condiciones de transporte aéreo, constituyendo este boleto contrato de transporte y título mercantil según las leyes aeronáuticas y tributarias de la República Bolivariana de Venezuela."
                        </p>
                        <div class="grid grid-cols-2 gap-12 pt-4 text-center text-slate-700">
                            <div class="border-t border-slate-400 pt-1">
                                <strong class="uppercase block font-bold">Firma del Pasajero</strong>
                                <span class="text-[9px] text-slate-500 font-mono">C.I. / Pasaporte: {{ $boletoSeleccionado->pasajero_documento }}</span>
                            </div>
                            <div class="border-t border-slate-400 pt-1">
                                <strong class="uppercase block font-bold">Firma y Sello del Emisor / Aerolínea</strong>
                                <span class="text-[9px] text-slate-500">Agente de Tráfico y Ventas</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-100 px-6 py-2.5 flex justify-end border-t border-slate-200 no-print">
                    <button type="button" wire:click="cerrarModalBoleto" class="px-4 py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-semibold">Cerrar</button>
                </div>
            </div>
        </div>
    @endif

</div>
