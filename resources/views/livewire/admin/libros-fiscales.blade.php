<div class="h-screen flex bg-slate-950 font-sans text-slate-100 overflow-hidden"
     x-data="{
        imprimirLibro() {
            window.print();
        }
     }">

    <style>
        @media print {
            body * {
                visibility: hidden !important;
            }
            #seccion-impresion-libro, #seccion-impresion-libro * {
                visibility: visible !important;
            }
            #seccion-impresion-libro {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 10px !important;
                background: white !important;
                color: black !important;
                font-family: monospace, sans-serif !important;
                font-size: 10px !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>

    <!-- Barra Lateral de Navegación ERP -->
    <x-barra-lateral moduloActivo="libros_fiscales" />

    <!-- Área de Trabajo Principal -->
    <div class="flex-1 flex flex-col overflow-y-auto">

        <!-- Barra Superior -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-3 flex flex-wrap items-center justify-between shadow-lg relative z-20">
            <div class="flex items-center space-x-3">
                <span class="p-2 bg-emerald-600 rounded-xl text-white font-black text-lg shadow-lg shadow-emerald-600/30">
                    🏛️
                </span>
                <div>
                    <h1 class="text-sm font-bold text-white leading-tight">Libros Fiscales y Retenciones SENIAT</h1>
                    <p class="text-[11px] text-slate-400">Providencia SNAT/2026/00093 • Gaceta Oficial 43.484 • Carga Masiva TXT/XML</p>
                </div>
            </div>

            <!-- Selector de Período y Botones de Acción -->
            <div class="flex flex-wrap items-center gap-2 mt-2 sm:mt-0">
                <div class="flex items-center bg-slate-800 rounded-lg p-1 border border-slate-700 text-xs">
                    <span class="px-2 text-slate-400 font-semibold">Período:</span>
                    <select wire:model.live="mesSeleccionado" class="bg-slate-900 text-white rounded px-2 py-1 border-0 focus:ring-1 focus:ring-emerald-500 text-xs">
                        @foreach ($meses as $num => $nom)
                            <option value="{{ $num }}">{{ $nom }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="anioSeleccionado" class="bg-slate-900 text-white rounded px-2 py-1 border-0 focus:ring-1 focus:ring-emerald-500 text-xs ml-1">
                        @for ($y = now()->year; $y >= now()->year - 4; $y--)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                @if ($pestanaActiva === 'ventas')
                    <button type="button" wire:click="exportarCsvLibroVentas" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold flex items-center space-x-1 shadow transition">
                        <span>📥</span>
                        <span>Exportar Excel (CSV)</span>
                    </button>
                @elseif ($pestanaActiva === 'compras')
                    <button type="button" wire:click="exportarCsvLibroCompras" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold flex items-center space-x-1 shadow transition">
                        <span>📥</span>
                        <span>Exportar Excel (CSV)</span>
                    </button>
                @endif

                <button type="button" @click="imprimirLibro()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-bold flex items-center space-x-1 border border-slate-700 shadow transition">
                    <span>🖨️</span>
                    <span>Imprimir / PDF</span>
                </button>

                <!-- ¿Qué significa cada término? (Glosario SENIAT & Libros Fiscales) -->
                <x-boton-glosario modulo="fiscal" />
            </div>
        </header>

        <!-- Selector de Pestañas -->
        <div class="bg-slate-900/60 border-b border-slate-800 px-4 sm:px-6 py-2 flex flex-wrap gap-2">
            <button type="button" wire:click="cambiarPestana('ventas')"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'ventas' ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-600/30' : 'bg-slate-800 text-slate-400 hover:bg-slate-700 hover:text-white' }}">
                <span>📊</span>
                <span>Libro de Ventas Fiscal</span>
            </button>

            <button type="button" wire:click="cambiarPestana('compras')"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'compras' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-800 text-slate-400 hover:bg-slate-700 hover:text-white' }}">
                <span>🛒</span>
                <span>Libro de Compras Fiscal</span>
            </button>

            <button type="button" wire:click="cambiarPestana('retenciones_iva')"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'retenciones_iva' ? 'bg-purple-600 text-white shadow-lg shadow-purple-600/30' : 'bg-slate-800 text-slate-400 hover:bg-slate-700 hover:text-white' }}">
                <span>📑</span>
                <span>Retenciones de IVA (.TXT SENIAT)</span>
            </button>

            <button type="button" wire:click="cambiarPestana('retenciones_islr')"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'retenciones_islr' ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'bg-slate-800 text-slate-400 hover:bg-slate-700 hover:text-white' }}">
                <span>🏛️</span>
                <span>Retenciones de ISLR (.XML Dec. 1808)</span>
            </button>
        </div>

        <!-- Contenido de las Pestañas -->
        <main class="flex-1 p-4 sm:p-6 space-y-6">

            <!-- PESTAÑA 1: LIBRO DE VENTAS -->
            @if ($pestanaActiva === 'ventas')
                <!-- Tarjetas de Resumen Fiscal -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 shadow">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">Total Ventas Facturadas</span>
                        <span class="text-base font-black text-emerald-400">{{ number_format($totalesVentas['total_con_iva'] ?? 0, 2, ',', '.') }} Bs.</span>
                        <span class="text-[10px] text-slate-500 block mt-0.5">{{ $totalesVentas['cantidad_facturas'] ?? 0 }} comprobantes</span>
                    </div>
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 shadow">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">Ventas Exentas (E)</span>
                        <span class="text-base font-black text-slate-200">{{ number_format($totalesVentas['exento'] ?? 0, 2, ',', '.') }} Bs.</span>
                    </div>
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 shadow">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">Base General (16%)</span>
                        <span class="text-base font-black text-indigo-400">{{ number_format($totalesVentas['base_general'] ?? 0, 2, ',', '.') }} Bs.</span>
                        <span class="text-[10px] text-indigo-300 block">IVA: {{ number_format($totalesVentas['iva_general'] ?? 0, 2, ',', '.') }} Bs.</span>
                    </div>
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 shadow">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">Base Reducida (8%)</span>
                        <span class="text-base font-black text-amber-400">{{ number_format($totalesVentas['base_reducida'] ?? 0, 2, ',', '.') }} Bs.</span>
                        <span class="text-[10px] text-amber-300 block">IVA: {{ number_format($totalesVentas['iva_reducido'] ?? 0, 2, ',', '.') }} Bs.</span>
                    </div>
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 shadow">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">IVA Suntuario (+15%)</span>
                        <span class="text-base font-black text-pink-400">{{ number_format($totalesVentas['iva_suntuario'] ?? 0, 2, ',', '.') }} Bs.</span>
                    </div>
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 shadow">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">IGTF Percibido (3%)</span>
                        <span class="text-base font-black text-emerald-300">{{ number_format($totalesVentas['igtf'] ?? 0, 2, ',', '.') }} Bs.</span>
                    </div>
                </div>

                <!-- Tabla Reglamentaria de Ventas -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl" id="seccion-impresion-libro">
                    <div class="p-4 border-b border-slate-800 flex justify-between items-center bg-slate-900/80">
                        <div>
                            <h2 class="text-sm font-bold text-white uppercase">{{ $empresa->nombre_razon_social ?? 'EMPRESA' }} — RIF: {{ $empresa->identificacion_fiscal ?? '' }}</h2>
                            <p class="text-xs text-slate-400">LIBRO DE VENTAS FISCAL • MES: {{ $meses[$mesSeleccionado] }} {{ $anioSeleccionado }}</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-[11px] whitespace-nowrap">
                            <thead class="bg-slate-800/80 text-slate-300 uppercase tracking-wider font-semibold border-b border-slate-700">
                                <tr>
                                    <th class="py-2.5 px-3 text-center">N° Op</th>
                                    <th class="py-2.5 px-3">Fecha</th>
                                    <th class="py-2.5 px-3">RIF / C.I.</th>
                                    <th class="py-2.5 px-3">Nombre / Razón Social</th>
                                    <th class="py-2.5 px-3 text-center">Tipo</th>
                                    <th class="py-2.5 px-3">N° Factura</th>
                                    <th class="py-2.5 px-3">N° Control</th>
                                    <th class="py-2.5 px-3">Fact. Afectada</th>
                                    <th class="py-2.5 px-3 text-right">Total Factura (Bs)</th>
                                    <th class="py-2.5 px-3 text-right">Exento (Bs)</th>
                                    <th class="py-2.5 px-3 text-right">Base 16% (Bs)</th>
                                    <th class="py-2.5 px-3 text-right">IVA 16% (Bs)</th>
                                    <th class="py-2.5 px-3 text-right">Base 8% (Bs)</th>
                                    <th class="py-2.5 px-3 text-right">IVA 8% (Bs)</th>
                                    <th class="py-2.5 px-3 text-right">IVA Suntuario (Bs)</th>
                                    <th class="py-2.5 px-3 text-right text-emerald-400">IGTF 3% (Bs)</th>
                                    <th class="py-2.5 px-3 text-center">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800 text-slate-300">
                                @forelse ($libroVentas as $v)
                                    <tr class="hover:bg-slate-800/50 transition {{ $v['estado'] === 'ANULADA' ? 'opacity-40 line-through' : '' }}">
                                        <td class="py-2 px-3 text-center font-mono text-slate-500">{{ $v['operacion_nro'] }}</td>
                                        <td class="py-2 px-3 font-mono">{{ $v['fecha'] }}</td>
                                        <td class="py-2 px-3 font-mono font-bold">{{ $v['rif_cliente'] }}</td>
                                        <td class="py-2 px-3 max-w-xs truncate">{{ $v['nombre_cliente'] }}</td>
                                        <td class="py-2 px-3 text-center">
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $v['tipo_documento'] === 'NOTA_CREDITO' ? 'bg-red-500/20 text-red-400' : 'bg-emerald-500/20 text-emerald-400' }}">
                                                {{ $v['tipo_documento'] === 'NOTA_CREDITO' ? 'NC' : ($v['tipo_documento'] === 'NOTA_DEBITO' ? 'ND' : 'FAC') }}
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 font-mono font-bold text-white">{{ $v['numero_factura'] }}</td>
                                        <td class="py-2 px-3 font-mono text-slate-400">{{ $v['numero_control'] }}</td>
                                        <td class="py-2 px-3 font-mono text-slate-500">{{ $v['factura_afectada'] ?: '-' }}</td>
                                        <td class="py-2 px-3 text-right font-mono font-bold text-white">{{ number_format($v['total_ventas_con_iva'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono">{{ number_format($v['ventas_exentas'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono">{{ number_format($v['base_general'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono text-indigo-400">{{ number_format($v['iva_general'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono">{{ number_format($v['base_reducida'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono text-amber-400">{{ number_format($v['iva_reducido'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono text-pink-400">{{ number_format($v['iva_suntuario'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono font-bold text-emerald-300">{{ number_format($v['igtf_percibido'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-center font-bold text-[10px]">
                                            @if ($v['estado'] === 'ANULADA')
                                                <span class="text-rose-400">ANULADA</span>
                                            @else
                                                <span class="text-emerald-400">VÁLIDA</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="17" class="py-8 text-center text-slate-500">
                                            No hay operaciones de venta registradas para el período {{ $meses[$mesSeleccionado] }} {{ $anioSeleccionado }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- PESTAÑA 2: LIBRO DE COMPRAS -->
            @elseif ($pestanaActiva === 'compras')
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 shadow">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">Total Compras con IVA</span>
                        <span class="text-base font-black text-indigo-400">{{ number_format($totalesCompras['total_con_iva'] ?? 0, 2, ',', '.') }} Bs.</span>
                    </div>
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 shadow">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">Compras Exentas</span>
                        <span class="text-base font-black text-slate-200">{{ number_format($totalesCompras['exento'] ?? 0, 2, ',', '.') }} Bs.</span>
                    </div>
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 shadow">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">Base General (16%)</span>
                        <span class="text-base font-black text-emerald-400">{{ number_format($totalesCompras['base_general'] ?? 0, 2, ',', '.') }} Bs.</span>
                        <span class="text-[10px] text-emerald-300 block">Crédito Fiscal: {{ number_format($totalesCompras['credito_general'] ?? 0, 2, ',', '.') }} Bs.</span>
                    </div>
                    <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 shadow">
                        <span class="text-[10px] text-slate-400 font-bold uppercase block">Base Reducida (8%)</span>
                        <span class="text-base font-black text-amber-400">{{ number_format($totalesCompras['base_reducida'] ?? 0, 2, ',', '.') }} Bs.</span>
                        <span class="text-[10px] text-amber-300 block">Crédito Fiscal: {{ number_format($totalesCompras['credito_reducido'] ?? 0, 2, ',', '.') }} Bs.</span>
                    </div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl" id="seccion-impresion-libro">
                    <div class="p-4 border-b border-slate-800 flex justify-between items-center bg-slate-900/80">
                        <div>
                            <h2 class="text-sm font-bold text-white uppercase">{{ $empresa->nombre_razon_social ?? 'EMPRESA' }} — RIF: {{ $empresa->identificacion_fiscal ?? '' }}</h2>
                            <p class="text-xs text-slate-400">LIBRO DE COMPRAS FISCAL • MES: {{ $meses[$mesSeleccionado] }} {{ $anioSeleccionado }}</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-[11px] whitespace-nowrap">
                            <thead class="bg-slate-800/80 text-slate-300 uppercase tracking-wider font-semibold border-b border-slate-700">
                                <tr>
                                    <th class="py-2.5 px-3 text-center">N° Op</th>
                                    <th class="py-2.5 px-3">Fecha Emisión</th>
                                    <th class="py-2.5 px-3">Fecha Registro</th>
                                    <th class="py-2.5 px-3">RIF Proveedor</th>
                                    <th class="py-2.5 px-3">Nombre Proveedor</th>
                                    <th class="py-2.5 px-3">N° Factura</th>
                                    <th class="py-2.5 px-3">N° Control</th>
                                    <th class="py-2.5 px-3 text-right">Total Factura (Bs)</th>
                                    <th class="py-2.5 px-3 text-right">Exento (Bs)</th>
                                    <th class="py-2.5 px-3 text-right">Base 16% (Bs)</th>
                                    <th class="py-2.5 px-3 text-right text-emerald-400">Crédito IVA 16% (Bs)</th>
                                    <th class="py-2.5 px-3 text-right">Base 8% (Bs)</th>
                                    <th class="py-2.5 px-3 text-right text-amber-400">Crédito IVA 8% (Bs)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800 text-slate-300">
                                @forelse ($libroCompras as $c)
                                    <tr class="hover:bg-slate-800/50 transition">
                                        <td class="py-2 px-3 text-center font-mono text-slate-500">{{ $c['operacion_nro'] }}</td>
                                        <td class="py-2 px-3 font-mono">{{ $c['fecha_emision'] }}</td>
                                        <td class="py-2 px-3 font-mono text-slate-400">{{ $c['fecha_registro'] }}</td>
                                        <td class="py-2 px-3 font-mono font-bold">{{ $c['rif_proveedor'] }}</td>
                                        <td class="py-2 px-3 max-w-xs truncate">{{ $c['nombre_proveedor'] }}</td>
                                        <td class="py-2 px-3 font-mono font-bold text-white">{{ $c['numero_factura'] }}</td>
                                        <td class="py-2 px-3 font-mono text-slate-400">{{ $c['numero_control'] }}</td>
                                        <td class="py-2 px-3 text-right font-mono font-bold text-white">{{ number_format($c['total_compras_con_iva'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono">{{ number_format($c['compras_exentas'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono">{{ number_format($c['base_general'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono text-emerald-400 font-bold">{{ number_format($c['credito_iva_general'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono">{{ number_format($c['base_reducida'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono text-amber-400 font-bold">{{ number_format($c['credito_iva_reducido'], 2, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="13" class="py-8 text-center text-slate-500">
                                            No hay compras registradas para el período {{ $meses[$mesSeleccionado] }} {{ $anioSeleccionado }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- PESTAÑA 3: RETENCIONES DE IVA (TXT SENIAT) -->
            @elseif ($pestanaActiva === 'retenciones_iva')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl max-w-3xl mx-auto space-y-6">
                    <div class="flex items-start space-x-4">
                        <span class="p-3 bg-purple-600 rounded-2xl text-white text-2xl shadow-lg shadow-purple-600/30">
                            📑
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-white">Generación de Archivo TXT para Portal SENIAT</h2>
                            <p class="text-xs text-slate-400 mt-1">
                                Cumple con la estructura requerida por la Providencia SNAT/2015/0049 para Sujetos Pasivos Especiales. Permite cargar masivamente las retenciones practicadas a proveedores durante el período.
                            </p>
                        </div>
                    </div>

                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-4 font-mono text-xs text-slate-300 space-y-2">
                        <div class="text-slate-500 font-semibold uppercase text-[10px]">Formato Técnico Generado:</div>
                        <p class="text-slate-400">RIFAgente \t Período(AAAAMM) \t Fecha \t Operación(C) \t TipoDoc(01) \t RIFProveedor \t NumFactura \t NumControl \t MontoTotal \t BaseImponible \t MontoRetenido \t NumDocAfectado \t NumComprobante \t Exento \t Alícuota \t NumExpediente</p>
                    </div>

                    <div class="flex items-center justify-between pt-4 border-t border-slate-800">
                        <div class="text-xs text-slate-400">
                            Período activo: <span class="text-white font-bold">{{ sprintf('%04d-%02d', $anioSeleccionado, $mesSeleccionado) }}</span>
                        </div>
                        <button type="button" wire:click="descargarTxtRetencionesIva" class="px-5 py-2.5 bg-purple-600 hover:bg-purple-500 text-white rounded-xl text-xs font-bold flex items-center space-x-2 shadow-lg shadow-purple-600/30 transition">
                            <span>📥</span>
                            <span>Generar y Descargar Archivo TXT (.txt)</span>
                        </button>
                    </div>
                </div>

            <!-- PESTAÑA 4: RETENCIONES DE ISLR (XML SENIAT) -->
            @elseif ($pestanaActiva === 'retenciones_islr')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl max-w-3xl mx-auto space-y-6">
                    <div class="flex items-start space-x-4">
                        <span class="p-3 bg-blue-600 rounded-2xl text-white text-2xl shadow-lg shadow-blue-600/30">
                            🏛️
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-white">Generación de Archivo XML para Retenciones de ISLR</h2>
                            <p class="text-xs text-slate-400 mt-1">
                                Estructura oficial según Decreto 1.808 para la carga masiva en el portal del SENIAT de retenciones de Impuesto Sobre la Renta (ISLR) aplicadas a personas jurídicas y naturales.
                            </p>
                        </div>
                    </div>

                    <div class="bg-slate-950 border border-slate-800 rounded-xl p-4 font-mono text-xs text-slate-300 space-y-2">
                        <div class="text-slate-500 font-semibold uppercase text-[10px]">Estructura XML de Salida:</div>
                        <p class="text-blue-400">&lt;RelacionRetencionesISLR RifAgente="J..." Periodo="AAAAMM"&gt;</p>
                        <p class="text-slate-400 pl-4">&lt;DetalleRetencion&gt;...&lt;/DetalleRetencion&gt;</p>
                        <p class="text-blue-400">&lt;/RelacionRetencionesISLR&gt;</p>
                    </div>

                    <div class="flex items-center justify-between pt-4 border-t border-slate-800">
                        <div class="text-xs text-slate-400">
                            Período activo: <span class="text-white font-bold">{{ sprintf('%04d-%02d', $anioSeleccionado, $mesSeleccionado) }}</span>
                        </div>
                        <button type="button" wire:click="descargarXmlRetencionesIslr" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold flex items-center space-x-2 shadow-lg shadow-blue-600/30 transition">
                            <span>📥</span>
                            <span>Generar y Descargar Archivo XML (.xml)</span>
                        </button>
                    </div>
                </div>
            @endif

        </main>
    </div>
</div>
