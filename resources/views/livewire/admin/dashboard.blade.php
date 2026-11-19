<div class="min-h-screen bg-slate-950 font-sans text-slate-100 flex flex-col lg:flex-row overflow-x-hidden"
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
         class="fixed top-5 right-5 z-50 max-w-md px-5 py-3 rounded-2xl shadow-2xl text-white font-medium flex items-center space-x-3 border backdrop-blur-md"
         :class="{
            'bg-emerald-600/90 border-emerald-500': tipoNotificacion === 'success',
            'bg-rose-600/90 border-rose-500': tipoNotificacion === 'error',
            'bg-amber-500/90 border-amber-400': tipoNotificacion === 'warning',
            'bg-blue-600/90 border-blue-500': tipoNotificacion === 'info'
         }"
         style="display: none;">
        <span class="text-xl">⚡</span>
        <span x-text="notificacion"></span>
    </div>

    <!-- Barra Lateral de Navegación Reutilizable y Responsive -->
    <x-barra-lateral moduloActivo="dashboard" />

    <!-- Área Principal del Dashboard -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">

        <!-- Encabezado Superior Ejecutivo -->
        <header class="bg-slate-900/90 backdrop-blur-md border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20">
            <div class="flex items-center space-x-3 sm:space-x-4">
                <span class="p-2.5 sm:p-3 bg-gradient-to-tr from-blue-600 to-indigo-600 rounded-2xl text-white font-black text-xl shadow-lg shadow-blue-600/30">
                    📊
                </span>
                <div>
                    <div class="flex items-center space-x-2">
                        <h1 class="text-lg sm:text-xl font-black text-white tracking-tight">Tablero Principal</h1>
                        <span class="px-2.5 py-0.5 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-semibold rounded-full flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            En Vivo
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">Métricas de Negocio • Ventas Bimonetarias (Bs. y USD) • Control de Inventario</p>
                </div>
            </div>

            <!-- Accesos Rápidos de Cabecera -->
            <div class="flex items-center flex-wrap gap-2.5">
                <!-- Selector de Período -->
                <div class="bg-slate-800/80 p-1 rounded-xl border border-slate-700/60 flex items-center text-xs font-medium">
                    <button wire:click="cambiarPeriodo('hoy')" 
                            class="px-3 py-1.5 rounded-lg transition {{ $periodo === 'hoy' ? 'bg-blue-600 text-white shadow-md' : 'text-slate-400 hover:text-white' }}">
                        Hoy
                    </button>
                    <button wire:click="cambiarPeriodo('7dias')" 
                            class="px-3 py-1.5 rounded-lg transition {{ $periodo === '7dias' ? 'bg-blue-600 text-white shadow-md' : 'text-slate-400 hover:text-white' }}">
                        7 Días
                    </button>
                    <button wire:click="cambiarPeriodo('mes')" 
                            class="px-3 py-1.5 rounded-lg transition {{ $periodo === 'mes' ? 'bg-blue-600 text-white shadow-md' : 'text-slate-400 hover:text-white' }}">
                        Mes
                    </button>
                </div>

                <!-- ¿Qué significa cada término? (Glosario Pedagógico Dashboard) -->
                <x-boton-glosario modulo="dashboard" />

                <!-- Botón Directo al POS -->
                <a href="{{ route('pos') }}" 
                   class="px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs font-bold rounded-xl flex items-center space-x-2 shadow-lg shadow-emerald-600/25 transition transform active:scale-95">
                    <span>🛒</span>
                    <span class="hidden sm:inline">PUNTO DE VENTA (POS)</span>
                    <span class="sm:hidden">POS</span>
                </a>
            </div>
        </header>

        <!-- Contenido Central Scrollable -->
        <main class="p-4 sm:p-6 lg:p-8 space-y-6 sm:space-y-8 flex-1">

            <!-- Banner Informativo de Tasa Oficial y Estado General -->
            <div class="bg-gradient-to-r from-slate-900 via-indigo-950/40 to-slate-900 border border-slate-800/80 rounded-2xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4 shadow-xl">
                <div class="flex items-center space-x-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-2xl shadow-inner">
                        🇻🇪
                    </div>
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="text-xs uppercase tracking-wider font-semibold text-slate-400">Tasa de Cambio Oficial (BCV)</span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                VIGENTE
                            </span>
                        </div>
                        <div class="flex items-baseline space-x-2 mt-0.5">
                            <span class="text-xl sm:text-2xl font-black text-white tracking-tight">
                                1 USD = {{ number_format($tasaBcv, 4, ',', '.') }} Bs.
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            Última actualización: <strong class="text-slate-300">{{ $fechaTasa }}</strong> • {{ $fuenteTasa }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center space-x-2">
                    <a href="{{ route('admin.monedas') }}" 
                       class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white rounded-xl text-xs font-semibold border border-slate-700 transition flex items-center space-x-1.5">
                        <span>💵</span>
                        <span>Ajustar Tasa</span>
                    </a>
                    <a href="{{ route('admin.facturas') }}" 
                       class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white rounded-xl text-xs font-semibold border border-slate-700 transition flex items-center space-x-1.5">
                        <span>🧾</span>
                        <span>Libro Fiscal</span>
                    </a>
                </div>
            </div>

            <!-- Grilla Principal de Indicadores Clave (KPIs) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">

                <!-- KPI 1: Ventas del Día -->
                <div class="bg-slate-900/90 border border-slate-800 hover:border-slate-700 rounded-2xl p-5 shadow-lg relative overflow-hidden transition group">
                    <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-blue-500/5 rounded-full blur-2xl group-hover:bg-blue-500/10 transition"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Ventas de Hoy</span>
                        <span class="p-2 bg-blue-500/10 text-blue-400 rounded-xl text-lg">💰</span>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-black text-white tracking-tight">
                            Bs. {{ number_format($ventasHoyBs, 2, ',', '.') }}
                        </div>
                        <div class="text-sm font-bold text-emerald-400 mt-0.5">
                            $ {{ number_format($ventasHoyUsd, 2, ',', '.') }} USD
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
                        <span>{{ $facturasHoyCant }} {{ $facturasHoyCant === 1 ? 'Factura emitida' : 'Facturas emitidas' }}</span>
                        @if($diferenciaAyerPorcentaje > 0)
                            <span class="text-emerald-400 font-semibold flex items-center gap-0.5">
                                ▲ +{{ $diferenciaAyerPorcentaje }}% vs ayer
                            </span>
                        @elseif($diferenciaAyerPorcentaje < 0)
                            <span class="text-rose-400 font-semibold flex items-center gap-0.5">
                                ▼ {{ $diferenciaAyerPorcentaje }}% vs ayer
                            </span>
                        @else
                            <span class="text-slate-400 font-semibold">0% vs ayer</span>
                        @endif
                    </div>
                </div>

                <!-- KPI 2: Ventas del Mes en Curso -->
                <div class="bg-slate-900/90 border border-slate-800 hover:border-slate-700 rounded-2xl p-5 shadow-lg relative overflow-hidden transition group">
                    <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-indigo-500/5 rounded-full blur-2xl group-hover:bg-indigo-500/10 transition"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Ventas del Mes</span>
                        <span class="p-2 bg-indigo-500/10 text-indigo-400 rounded-xl text-lg">📅</span>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-black text-white tracking-tight">
                            Bs. {{ number_format($ventasMesBs, 2, ',', '.') }}
                        </div>
                        <div class="text-sm font-bold text-indigo-400 mt-0.5">
                            $ {{ number_format($ventasMesUsd, 2, ',', '.') }} USD
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
                        <span>{{ $facturasMesCant }} transacciones</span>
                        <span class="text-slate-300 font-medium">
                            Prom: ${{ number_format($ticketPromedioUsd, 2, ',', '.') }}
                        </span>
                    </div>
                </div>

                <!-- KPI 3: Inventario Valorizado -->
                <div class="bg-slate-900/90 border border-slate-800 hover:border-slate-700 rounded-2xl p-5 shadow-lg relative overflow-hidden transition group">
                    <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-emerald-500/5 rounded-full blur-2xl group-hover:bg-emerald-500/10 transition"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Inventario (Costo)</span>
                        <span class="p-2 bg-emerald-500/10 text-emerald-400 rounded-xl text-lg">📦</span>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-black text-white tracking-tight">
                            $ {{ number_format($valorCostoUsd, 2, ',', '.') }}
                        </div>
                        <div class="text-xs font-medium text-slate-400 mt-0.5">
                            Bs. {{ number_format($valorCostoBs, 2, ',', '.') }}
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
                        <span>{{ number_format($totalStockUnidades, 0, ',', '.') }} unid. físicas</span>
                        <span class="text-slate-300 font-medium">{{ $totalProductosActivos }} productos</span>
                    </div>
                </div>

                <!-- KPI 4: Cuentas por Cobrar & Alertas -->
                <div class="bg-slate-900/90 border border-slate-800 hover:border-slate-700 rounded-2xl p-5 shadow-lg relative overflow-hidden transition group">
                    <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-amber-500/5 rounded-full blur-2xl group-hover:bg-amber-500/10 transition"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Créditos por Cobrar</span>
                        <span class="p-2 bg-amber-500/10 text-amber-400 rounded-xl text-lg">📑</span>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-black text-white tracking-tight">
                            Bs. {{ number_format($cuentasPorCobrarBs, 2, ',', '.') }}
                        </div>
                        <div class="text-sm font-bold text-amber-400 mt-0.5">
                            $ {{ number_format($cuentasPorCobrarUsd, 2, ',', '.') }} USD
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
                        <span>{{ $totalCuentasPendientes }} {{ $totalCuentasPendientes === 1 ? 'cuenta activa' : 'cuentas activas' }}</span>
                        @if($totalAlertasStock > 0)
                            <a href="{{ route('admin.inventario') }}" class="text-rose-400 hover:underline font-bold flex items-center gap-1">
                                ⚠️ {{ $totalAlertasStock }} stock bajo
                            </a>
                        @else
                            <span class="text-emerald-400 font-semibold">Stock óptimo</span>
                        @endif
                    </div>
                </div>

            </div>

            <!-- Sección Media: Gráficos de Tendencia y Métodos de Pago -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Gráfico de Ventas de los Últimos 7 Días (2 Columnas) -->
                <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-2xl p-5 sm:p-6 shadow-xl flex flex-col justify-between">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                        <div>
                            <h2 class="text-base font-bold text-white flex items-center gap-2">
                                <span>📈</span> Tendencia de Ventas (Últimos 7 Días)
                            </h2>
                            <p class="text-xs text-slate-400">Ingresos diarios consolidados en Dólares ($) y Bolívares (Bs.)</p>
                        </div>
                        <div class="flex items-center space-x-2 text-xs">
                            <span class="flex items-center gap-1.5 text-slate-300">
                                <span class="w-2.5 h-2.5 rounded bg-blue-500"></span> Total USD ($)
                            </span>
                        </div>
                    </div>

                    <!-- Visualización de Barras de Ventas con Interacción -->
                    <div class="h-56 sm:h-64 flex items-end justify-between gap-2 sm:gap-4 pt-8 pb-2 px-2 border-b border-slate-800">
                        @foreach($grafico7Dias as $dia)
                            <div class="flex-1 flex flex-col items-center h-full justify-end group relative cursor-pointer">
                                
                                <!-- Tooltip Flotante al pasar el mouse -->
                                <div class="absolute -top-16 opacity-0 group-hover:opacity-100 transition-all duration-200 pointer-events-none z-30 bg-slate-800 text-white text-[11px] rounded-xl px-3 py-1.5 shadow-2xl border border-slate-700 whitespace-nowrap flex flex-col items-center">
                                    <span class="font-bold text-blue-400">${{ number_format($dia['total_usd'], 2, ',', '.') }} USD</span>
                                    <span class="text-slate-300">Bs. {{ number_format($dia['total_bs'], 2, ',', '.') }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $dia['cantidad'] }} {{ $dia['cantidad'] === 1 ? 'factura' : 'facturas' }}</span>
                                    <div class="w-2 h-2 bg-slate-800 rotate-45 border-r border-b border-slate-700 -mb-1 mt-0.5"></div>
                                </div>

                                <!-- Barra Gráfica -->
                                <div class="w-full max-w-[48px] rounded-t-xl transition-all duration-300 relative {{ $dia['total_usd'] > 0 ? 'bg-gradient-to-t from-blue-700 to-indigo-500 group-hover:from-blue-600 group-hover:to-indigo-400 shadow-lg shadow-blue-500/20' : 'bg-slate-800/60' }}"
                                     style="height: {{ $dia['porcentaje_altura'] }}%;">
                                    @if($dia['total_usd'] > 0)
                                        <div class="absolute -top-6 inset-x-0 text-center text-[10px] font-bold text-white hidden sm:block">
                                            ${{ number_format($dia['total_usd'], 0, ',', '.') }}
                                        </div>
                                    @endif
                                </div>

                                <!-- Etiqueta Inferior -->
                                <div class="text-center mt-3">
                                    <div class="text-xs font-semibold text-slate-300 group-hover:text-blue-400 transition">
                                        {{ $dia['etiqueta'] }}
                                    </div>
                                    <div class="text-[10px] text-slate-500">
                                        {{ $dia['fecha_corta'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between text-xs text-slate-400 pt-2">
                        <span>Pico semanal: <strong class="text-slate-200">${{ number_format($maxVentaSemanaUsd, 2, ',', '.') }} USD</strong></span>
                        <a href="{{ route('admin.facturas') }}" class="text-blue-400 hover:text-blue-300 font-semibold hover:underline">
                            Ver reporte detallado de facturas &rarr;
                        </a>
                    </div>
                </div>

                <!-- Desglose de Métodos de Pago (1 Columna) -->
                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-5 sm:p-6 shadow-xl flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-base font-bold text-white flex items-center gap-2">
                                <span>💳</span> Formas de Pago
                            </h2>
                            <span class="text-xs text-slate-400">Histórico de Cobranza</span>
                        </div>
                        <p class="text-xs text-slate-400 mb-5">Distribución porcentual de recaudación por canales y divisas.</p>

                        <!-- Lista de Canales de Pago con Barra de Progreso -->
                        <div class="space-y-4">
                            @forelse($desgloseMetodosPago as $metodo)
                                <div class="bg-slate-800/40 p-3 rounded-xl border border-slate-800">
                                    <div class="flex items-center justify-between text-xs mb-1.5">
                                        <span class="font-bold text-slate-200 flex items-center gap-1.5">
                                            <span>{{ $metodo['icono'] }}</span>
                                            <span>{{ $metodo['nombre'] }}</span>
                                        </span>
                                        <span class="font-black text-white">
                                            {{ $metodo['porcentaje'] }}%
                                        </span>
                                    </div>
                                    
                                    <!-- Barra de Progreso -->
                                    <div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden">
                                        <div class="h-full bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full transition-all duration-500"
                                             style="width: {{ $metodo['porcentaje'] }}%"></div>
                                    </div>

                                    <div class="flex items-center justify-between text-[11px] text-slate-400 mt-1.5">
                                        <span>Bs. {{ number_format($metodo['monto_bs'], 2, ',', '.') }}</span>
                                        <span class="text-emerald-400 font-medium">${{ number_format($metodo['monto_usd'], 2, ',', '.') }}</span>
                                    </div>
                                </div>
                            @empty
                                <div class="py-10 text-center text-slate-500 text-xs">
                                    <span class="text-3xl block mb-2 opacity-50">🪙</span>
                                    Aún no hay cobros registrados.<br>Empieza a facturar en el Punto de Venta.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Estado de Cajas y Vendedores -->
                    <div class="mt-6 pt-4 border-t border-slate-800 flex items-center justify-between text-xs">
                        <span class="text-slate-400">Terminales operativas:</span>
                        <span class="font-bold text-emerald-400 flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            {{ $cajasActivas }} de {{ $totalCajas }} Cajas
                        </span>
                    </div>
                </div>

            </div>

            <!-- Sección Inferior: Facturas Recientes, Top Productos y Alertas de Stock -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Columna Izquierda: Últimas Facturas Emitidas (2 Columnas) -->
                <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="p-5 sm:p-6 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-white flex items-center gap-2">
                                <span>🧾</span> Facturas y Documentos Recientes
                            </h2>
                            <p class="text-xs text-slate-400">Emisión fiscal continua con denominación, fecha/hora exacta y bimoneda</p>
                        </div>
                        <a href="{{ route('admin.facturas') }}" 
                           class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white rounded-xl text-xs font-semibold border border-slate-700 transition flex items-center gap-1">
                            <span>Ver Todas</span>
                            <span>&rarr;</span>
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-300">
                            <thead class="bg-slate-950/60 text-[11px] uppercase tracking-wider text-slate-400 border-b border-slate-800">
                                <tr>
                                    <th class="px-4 py-3">Documento / OP</th>
                                    <th class="px-4 py-3">Fecha y Hora</th>
                                    <th class="px-4 py-3">Cliente / RIF</th>
                                    <th class="px-4 py-3">Caja / Vendedor</th>
                                    <th class="px-4 py-3 text-right">Total Bs.</th>
                                    <th class="px-4 py-3 text-right">Total USD</th>
                                    <th class="px-4 py-3 text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60">
                                @forelse($ultimasFacturas as $fac)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="px-4 py-3 font-semibold text-white whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-blue-400">#{{ $fac->numero_factura ?? 'FAC-'.$fac->id }}</span>
                                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700">
                                                    {{ $fac->denominacion_documento }}
                                                </span>
                                            </div>
                                            <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                                {{ $fac->codigo_operacion }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-400">
                                            <div>{{ $fac->created_at ? $fac->created_at->format('d/m/Y') : '' }}</div>
                                            <div class="text-[10px] text-slate-400">{{ $fac->created_at ? $fac->created_at->format('h:i:s A') : '' }}</div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="font-medium text-slate-200">
                                                {{ $fac->cliente?->razon_social ?? 'Cliente de Contado' }}
                                            </div>
                                            <div class="text-[10px] text-slate-400">
                                                {{ $fac->cliente?->rif_cedula ?? 'V-00000000' }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-400">
                                            <div>{{ $fac->nombre_caja }}</div>
                                            <div class="text-[10px] text-slate-400">{{ $fac->nombre_vendedor }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-right font-bold text-white whitespace-nowrap">
                                            Bs. {{ number_format($fac->total_neto_moneda_base, 2, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-bold text-emerald-400 whitespace-nowrap">
                                            ${{ number_format($fac->total_neto_moneda_referencia, 2, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            <button wire:click="verFactura({{ $fac->id }})" 
                                                    class="p-1.5 bg-slate-800 hover:bg-blue-600 text-slate-300 hover:text-white rounded-lg transition"
                                                    title="Ver Detalle Completo">
                                                👁️
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-12 text-center text-slate-500">
                                            <span class="text-3xl block mb-2 opacity-50">🧾</span>
                                            No se han emitido facturas en el sistema todavía.<br>
                                            <a href="{{ route('pos') }}" class="text-blue-400 hover:underline font-bold mt-2 inline-block">
                                                Abrir Punto de Venta y Realizar Primera Venta
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Columna Derecha: Alertas de Stock & Top Productos (1 Columna) -->
                <div class="space-y-6">

                    <!-- Alertas de Stock Bajo / Reposición Inmediata -->
                    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-xl">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-sm font-bold text-white flex items-center gap-2">
                                <span class="text-amber-400">⚠️</span> Alertas de Reposición
                            </h2>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $totalAlertasStock > 0 ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' }}">
                                {{ $totalAlertasStock }} {{ $totalAlertasStock === 1 ? 'producto' : 'productos' }}
                            </span>
                        </div>

                        <div class="space-y-3">
                            @forelse($topStockCritico as $critico)
                                <div class="bg-slate-800/40 p-3 rounded-xl border border-slate-800 flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <h3 class="font-bold text-xs text-white truncate">{{ $critico['nombre'] }}</h3>
                                        <div class="text-[11px] text-slate-400 flex items-center gap-2 mt-0.5">
                                            <span>Mín: {{ $critico['stock_minimo'] }}</span>
                                            <span class="text-slate-600">•</span>
                                            <span class="font-bold {{ $critico['stock_actual'] <= 0 ? 'text-rose-400' : 'text-amber-400' }}">
                                                Actual: {{ $critico['stock_actual'] }}
                                            </span>
                                        </div>
                                    </div>

                                    <a href="{{ route('admin.inventario') }}" 
                                       class="px-2.5 py-1.5 bg-blue-600/80 hover:bg-blue-600 text-white rounded-lg text-[11px] font-bold shadow transition flex items-center gap-1 shrink-0"
                                       title="Añadir stock con la calculadora">
                                        <span>+ Stock</span>
                                    </a>
                                </div>
                            @empty
                                <div class="py-6 text-center text-slate-500 text-xs">
                                    <span class="text-2xl block mb-1">✅</span>
                                    Todos los productos se encuentran por encima de su nivel de stock mínimo.
                                </div>
                            @endforelse
                        </div>

                        @if($totalAlertasStock > 5)
                            <div class="mt-4 text-center">
                                <a href="{{ route('admin.inventario') }}" class="text-xs text-blue-400 hover:underline font-semibold">
                                    Ver todos los {{ $totalAlertasStock }} productos en inventario &rarr;
                                </a>
                            </div>
                        @endif
                    </div>

                    <!-- Top 5 Productos Más Vendidos -->
                    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-xl">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-sm font-bold text-white flex items-center gap-2">
                                <span>🏆</span> Productos Más Vendidos
                            </h2>
                            <span class="text-xs text-slate-400">Ránking</span>
                        </div>

                        <div class="space-y-3">
                            @forelse($topProductos as $idx => $prod)
                                <div class="flex items-center space-x-3 bg-slate-800/30 p-2.5 rounded-xl border border-slate-800">
                                    <span class="w-6 h-6 rounded-lg bg-blue-500/20 text-blue-400 font-black text-xs flex items-center justify-center shrink-0">
                                        {{ $idx + 1 }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="font-bold text-xs text-white truncate">{{ $prod['nombre'] }}</h3>
                                        <div class="text-[10px] text-slate-400 flex items-center gap-2">
                                            <span>{{ $prod['unidades'] }} unid.</span>
                                            <span>•</span>
                                            <span class="text-emerald-400 font-semibold">${{ number_format($prod['monto_usd'], 2, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="py-6 text-center text-slate-500 text-xs">
                                    <span class="text-2xl block mb-1 opacity-50">📦</span>
                                    Aún no hay ventas registradas para generar el ránking.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Accesos Rápidos de Administración -->
                    <div class="bg-gradient-to-br from-slate-900 to-slate-950 border border-slate-800 rounded-2xl p-5 shadow-xl">
                        <h2 class="text-sm font-bold text-white mb-3 flex items-center gap-2">
                            <span>⚡</span> Módulos del Sistema
                        </h2>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <a href="{{ route('admin.precios') }}" class="p-2.5 bg-slate-800/60 hover:bg-slate-800 rounded-xl border border-slate-700/60 text-slate-300 hover:text-white transition flex items-center gap-2">
                                <span>🏷️</span>
                                <span class="font-semibold truncate">Precios</span>
                            </a>
                            <a href="{{ route('admin.productos') }}" class="p-2.5 bg-slate-800/60 hover:bg-slate-800 rounded-xl border border-slate-700/60 text-slate-300 hover:text-white transition flex items-center gap-2">
                                <span>📦</span>
                                <span class="font-semibold truncate">Catálogo</span>
                            </a>
                            <a href="{{ route('admin.usuarios') }}" class="p-2.5 bg-slate-800/60 hover:bg-slate-800 rounded-xl border border-slate-700/60 text-slate-300 hover:text-white transition flex items-center gap-2">
                                <span>👥</span>
                                <span class="font-semibold truncate">Usuarios</span>
                            </a>
                            <a href="{{ route('admin.carpetas') }}" class="p-2.5 bg-slate-800/60 hover:bg-slate-800 rounded-xl border border-slate-700/60 text-slate-300 hover:text-white transition flex items-center gap-2">
                                <span>📂</span>
                                <span class="font-semibold truncate">Carpetas</span>
                            </a>
                        </div>
                    </div>

                </div>

            </div>

        </main>

    </div>

    <!-- Modal Emergente de Previsualización de Factura Fiscal -->
    @if($mostrarModalFactura && $facturaSeleccionada)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Cabecera del Modal -->
                <div class="bg-slate-950 p-4 sm:p-5 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="p-2 bg-blue-600/20 text-blue-400 rounded-xl text-lg">🧾</span>
                        <div>
                            <h3 class="text-base font-bold text-white">
                                {{ $facturaSeleccionada->denominacion_documento }} #{{ $facturaSeleccionada->numero_factura ?? $facturaSeleccionada->id }}
                            </h3>
                            <p class="text-xs text-slate-400 font-mono">
                                Código de Operación: {{ $facturaSeleccionada->codigo_operacion }}
                            </p>
                        </div>
                    </div>
                    <button wire:click="cerrarModalFactura" 
                            class="p-2 text-slate-400 hover:text-white bg-slate-800 hover:bg-slate-700 rounded-xl transition">
                        ✕
                    </button>
                </div>

                <!-- Cuerpo del Modal -->
                <div class="p-5 overflow-y-auto space-y-5 text-xs text-slate-300">
                    
                    <!-- Datos Fiscales del Documento -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 bg-slate-950/60 p-3.5 rounded-xl border border-slate-800">
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Fecha y Hora Exacta</span>
                            <span class="text-white font-medium">{{ $facturaSeleccionada->fecha_hora_emision_completa }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Cliente</span>
                            <span class="text-white font-medium">{{ $facturaSeleccionada->cliente?->razon_social ?? 'Contado General' }}</span>
                            <span class="text-slate-400 block text-[10px]">{{ $facturaSeleccionada->cliente?->rif_cedula ?? 'V-00000000' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Caja y Vendedor</span>
                            <span class="text-white font-medium">{{ $facturaSeleccionada->nombre_caja }}</span>
                            <span class="text-slate-400 block text-[10px]">{{ $facturaSeleccionada->nombre_vendedor }}</span>
                        </div>
                    </div>

                    <!-- Tabla de Productos -->
                    <div class="border border-slate-800 rounded-xl overflow-hidden">
                        <table class="w-full text-left">
                            <thead class="bg-slate-950 text-[10px] uppercase tracking-wider text-slate-400 border-b border-slate-800">
                                <tr>
                                    <th class="px-3 py-2">Descripción</th>
                                    <th class="px-3 py-2 text-center">Cant.</th>
                                    <th class="px-3 py-2 text-right">Precio ($)</th>
                                    <th class="px-3 py-2 text-right">Subtotal ($)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60">
                                @foreach($facturaSeleccionada->detalles as $det)
                                    <tr>
                                        <td class="px-3 py-2 text-white font-medium">
                                            {{ $det->producto?->nombre ?? 'Producto' }}
                                        </td>
                                        <td class="px-3 py-2 text-center text-slate-300">
                                            {{ number_format($det->cantidad, 2) }}
                                        </td>
                                        <td class="px-3 py-2 text-right text-slate-300">
                                            ${{ number_format($det->precio_unitario_moneda_ref, 2) }}
                                        </td>
                                        <td class="px-3 py-2 text-right text-white font-bold">
                                            ${{ number_format($det->subtotal, 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Totales Bimonetarios -->
                    <div class="bg-slate-950 p-4 rounded-xl border border-slate-800 space-y-2">
                        <div class="flex justify-between text-slate-400 text-xs">
                            <span>Base Imponible:</span>
                            <span class="font-mono">${{ number_format($facturaSeleccionada->base_imponible_general, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-400 text-xs">
                            <span>Impuesto (IVA 16%):</span>
                            <span class="font-mono">${{ number_format($facturaSeleccionada->impuesto_general, 2) }}</span>
                        </div>
                        <div class="pt-2 border-t border-slate-800 flex justify-between items-baseline">
                            <span class="text-sm font-bold text-white">TOTAL A PAGAR:</span>
                            <div class="text-right">
                                <div class="text-lg font-black text-white">
                                    Bs. {{ number_format($facturaSeleccionada->total_neto_moneda_base, 2, ',', '.') }}
                                </div>
                                <div class="text-xs font-bold text-emerald-400">
                                    $ {{ number_format($facturaSeleccionada->total_neto_moneda_referencia, 2, ',', '.') }} USD
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Frase de Conformidad Fiscal -->
                    <div class="text-[10px] text-slate-400 italic text-center border border-dashed border-slate-800 p-2.5 rounded-lg">
                        "Recibí conforme la cantidad de bienes y servicios especificados en este documento fiscal."
                    </div>

                </div>

                <!-- Pie del Modal -->
                <div class="bg-slate-950 p-4 border-t border-slate-800 flex items-center justify-between">
                    <a href="{{ route('admin.facturas') }}" 
                       class="text-xs text-blue-400 hover:underline font-semibold">
                        Ir al Módulo Completo de Facturas &rarr;
                    </a>
                    <button wire:click="cerrarModalFactura" 
                            class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition">
                        Cerrar
                    </button>
                </div>

            </div>
        </div>
    @endif

</div>
