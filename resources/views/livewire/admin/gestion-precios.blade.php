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
    <x-barra-lateral moduloActivo="precios" />

    <!-- Área de Trabajo Principal -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        
        <!-- Encabezado Superior -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span class="p-1.5 bg-rose-600 rounded-lg text-sm">💲</span>
                    <span>Lista de Precios, Costos y Márgenes</span>
                </h1>
                <p class="text-xs text-slate-400">
                    Estructura de Costeo Promedio Ponderado (CPP), Márgenes de Utilidad y Multimoneda Oficial
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- ¿Qué significa cada término? (Glosario Precios & Márgenes) -->
                <x-boton-glosario modulo="precios" />

                @if($puedeModificar)
                    <button type="button" 
                            wire:click="abrirModalAjusteMasivo"
                            class="px-4 py-2 bg-gradient-to-r from-rose-600 to-indigo-600 hover:from-rose-500 hover:to-indigo-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-rose-600/20 transition">
                        <span>⚡</span>
                        <span>Ajuste Masivo de Precios</span>
                    </button>
                @endif

                <a href="{{ route('admin.productos') }}" 
                   class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl text-xs flex items-center space-x-2 border border-slate-700 transition">
                    <span>🛍️</span>
                    <span>Ir a Catálogo</span>
                </a>
            </div>
        </header>

        <!-- Tarjetas de Métricas y KPIs Superiores -->
        <div class="p-6 pb-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <!-- Tasa Oficial -->
            <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Tasa BCV / Oficial</span>
                    <span class="text-xl font-black text-amber-400 font-mono">{{ number_format($tasaCambio, 2) }} Bs.</span>
                    <span class="text-[10px] text-slate-400 block mt-0.5">Base para cotización en VES</span>
                </div>
                <div class="p-3 bg-amber-500/10 text-amber-400 rounded-xl text-xl">🪙</div>
            </div>

            <!-- Margen Promedio General -->
            <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Margen Promedio</span>
                    <span class="text-xl font-black text-emerald-400 font-mono">{{ $promedioMargen }}%</span>
                    <span class="text-[10px] text-slate-400 block mt-0.5">Rentabilidad sobre costo</span>
                </div>
                <div class="p-3 bg-emerald-500/10 text-emerald-400 rounded-xl text-xl">📈</div>
            </div>

            <!-- Total Productos -->
            <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Total Artículos</span>
                    <span class="text-xl font-black text-white font-mono">{{ $totalProductos }}</span>
                    <span class="text-[10px] text-slate-400 block mt-0.5">En catálogo activo</span>
                </div>
                <div class="p-3 bg-indigo-500/10 text-indigo-400 rounded-xl text-xl">🛍️</div>
            </div>

            <!-- Alerta Margen Crítico -->
            <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Margen Crítico (&le; 15%)</span>
                    <span class="text-xl font-black {{ $productosCriticos > 0 ? 'text-rose-400' : 'text-slate-400' }} font-mono">
                        {{ $productosCriticos }}
                    </span>
                    <span class="text-[10px] text-slate-400 block mt-0.5">Requieren revisión urgente</span>
                </div>
                <div class="p-3 bg-rose-500/10 text-rose-400 rounded-xl text-xl">⚠️</div>
            </div>
        </div>

        <!-- Filtros y Búsqueda -->
        <div class="p-6 pt-2 pb-4">
            <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl flex flex-wrap items-center justify-between gap-4">
                
                <!-- Buscador -->
                <div class="flex-1 min-w-[280px]">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-500">
                            🔍
                        </span>
                        <input type="text" 
                               wire:model.live.debounce.300ms="busqueda"
                               placeholder="Buscar por nombre, código interno o código de barra..." 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-9 pr-4 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 transition">
                    </div>
                </div>

                <!-- Filtro Categoría -->
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filtroCategoria"
                            class="w-full sm:w-48 bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500">
                        <option value="">Todas las Categorías</option>
                        @foreach($categorias as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Filtro Margen -->
                <div class="w-full sm:w-auto">
                    <select wire:model.live="filtroMargen"
                            class="w-full sm:w-48 bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500">
                        <option value="todos">Todos los Márgenes</option>
                        <option value="critico">⚠️ Crítico (&le; 15%)</option>
                        <option value="moderado">🟡 Moderado (15% - 30%)</option>
                        <option value="optimo">🟢 Óptimo (&gt; 30%)</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Tabla Matriz de Precios y Estructura de Costos -->
        <div class="flex-1 px-6 pb-6 overflow-x-auto">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <table class="w-full min-w-[800px] text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-950/80 border-b border-slate-800 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">Producto & Código</th>
                            <th class="py-3 px-4">Categoría</th>
                            <th class="py-3 px-4 text-right">Costo Promedio (CPP)</th>
                            <th class="py-3 px-4 text-center">Margen %</th>
                            <th class="py-3 px-4 text-right">Utilidad Unitaria</th>
                            <th class="py-3 px-4 text-right">Precio Base ($ / Bs)</th>
                            <th class="py-3 px-4 text-center">IVA</th>
                            <th class="py-3 px-4 text-right">Precio Final ($ / Bs)</th>
                            <th class="py-3 px-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 text-xs">
                        @forelse($productos as $prod)
                            @php
                                $costo = (float) $prod->costo_promedio;
                                $precioBase = (float) $prod->precio_venta_base;
                                $margen = $costo > 0 ? round((($precioBase - $costo) / $costo) * 100, 1) : 100.0;
                                $utilidad = round($precioBase - $costo, 2);
                                $precioIva = round($precioBase * (1 + ((float) $prod->alicuota_iva / 100)), 2);
                                
                                // Conversión a Bolívares
                                $costoVES = round($costo * $tasaCambio, 2);
                                $precioBaseVES = round($precioBase * $tasaCambio, 2);
                                $precioIvaVES = round($precioIva * $tasaCambio, 2);
                            @endphp
                            <tr class="hover:bg-slate-850/60 transition group">
                                
                                <!-- Producto y Códigos -->
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-white group-hover:text-rose-300 transition">
                                        {{ $prod->nombre }}
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 text-[10px] text-slate-400 font-mono mt-0.5">
                                        <span class="bg-slate-800 px-1.5 py-0.5 rounded text-slate-300">Cód: {{ $prod->codigo_interno }}</span>
                                        @if($prod->codigo_barras)
                                            <span class="bg-slate-800/80 px-1.5 py-0.5 rounded text-slate-400">EAN: {{ $prod->codigo_barras }}</span>
                                        @endif
                                        @if($prod->es_pesable)
                                            <span class="bg-amber-500/15 text-amber-300 border border-amber-500/30 px-1.5 py-0.5 rounded text-[9px] font-bold">⚖️ Por Peso (4 dec)</span>
                                        @endif
                                        @if($prod->unidades_por_caja > 1)
                                            <span class="bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 px-1.5 py-0.5 rounded text-[9px] font-bold">📦 Caja x{{ (float)$prod->unidades_por_caja }}</span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Categoría -->
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700/60">
                                        {{ $prod->categoria?->nombre ?? 'Sin Categoría' }}
                                    </span>
                                </td>

                                @php $dec = $prod->es_pesable ? 4 : 2; @endphp
                                <!-- Costo Promedio Ponderado -->
                                <td class="py-3.5 px-4 text-right font-mono">
                                    <div class="font-bold text-slate-200">
                                        ${{ number_format($costo, $dec) }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        {{ number_format($costoVES, $dec) }} Bs.
                                    </div>
                                </td>

                                <!-- Margen de Ganancia con Semáforo -->
                                <td class="py-3.5 px-4 text-center">
                                    @if($margen >= 30)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 font-mono">
                                            🟢 {{ $margen }}%
                                        </span>
                                    @elseif($margen >= 15)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30 font-mono">
                                            🟡 {{ $margen }}%
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30 font-mono">
                                            🔴 {{ $margen }}%
                                        </span>
                                    @endif
                                </td>

                                <!-- Utilidad Unitaria Bruta -->
                                <td class="py-3.5 px-4 text-right font-mono">
                                    <div class="font-bold {{ $utilidad > 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                        +${{ number_format($utilidad, $dec) }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        +{{ number_format($utilidad * $tasaCambio, $dec) }} Bs.
                                    </div>
                                </td>

                                <!-- Precio Base Neto (Sin IVA) -->
                                <td class="py-3.5 px-4 text-right font-mono">
                                    <div class="font-bold text-white">
                                        ${{ number_format($precioBase, $dec) }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        {{ number_format($precioBaseVES, $dec) }} Bs.
                                    </div>
                                </td>

                                <!-- Alícuota IVA -->
                                <td class="py-3.5 px-4 text-center">
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">
                                        {{ (int)$prod->alicuota_iva }}%
                                    </span>
                                </td>

                                <!-- Precio Final Fiscal (Con IVA) -->
                                <td class="py-3.5 px-4 text-right font-mono">
                                    <div class="font-black text-amber-300 text-sm">
                                        ${{ number_format($precioIva, $dec) }}
                                    </div>
                                    <div class="text-[10px] font-bold text-emerald-400">
                                        {{ number_format($precioIvaVES, $dec) }} Bs.
                                    </div>
                                </td>

                                <!-- Acciones -->
                                <td class="py-3.5 px-4 text-center">
                                    @if($puedeModificar)
                                        <button type="button" 
                                                wire:click="abrirModalEdicion({{ $prod->id }})"
                                                class="px-2.5 py-1 bg-slate-800 hover:bg-rose-600 text-slate-300 hover:text-white rounded-lg text-[11px] font-semibold border border-slate-700 hover:border-rose-500 transition shadow">
                                            ✏️ Modificar
                                        </button>
                                    @else
                                        <span class="text-[10px] text-slate-500 italic">Sólo Lectura</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-slate-500">
                                    <span class="text-3xl block mb-2">📂</span>
                                    <p class="font-medium">No se encontraron artículos con los criterios seleccionados.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- Paginación -->
                <div class="p-4 bg-slate-950/80 border-t border-slate-800">
                    {{ $productos->links() }}
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL DE EDICIÓN INDIVIDUAL DE PRECIO Y ESTRUCTURA DE COSTOS -->
    @if($mostrarModalEdicion)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Encabezado del Modal -->
                <div class="bg-slate-950 px-6 py-4 flex justify-between items-center border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <span class="p-2 bg-rose-600 rounded-xl text-white text-base">💲</span>
                        <div>
                            <h3 class="text-sm font-bold text-white">Editar Precios y Costeo CPP</h3>
                            <p class="text-[10px] text-slate-400">{{ $productoNombre }} ({{ $productoCodigo }})</p>
                        </div>
                    </div>
                    <button wire:click="cerrarModalEdicion" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <!-- Formulario -->
                <form wire:submit="guardarPrecio" class="p-6 space-y-4 text-xs">
                    
                    <div class="grid grid-cols-2 gap-4">
                        
                        <!-- Costo Promedio Ponderado -->
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">
                                Costo Promedio (CPP en $):
                            </label>
                            <input type="number" step="0.0001" min="0" wire:model.live.debounce.300ms="costo_promedio" 
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono font-bold focus:border-rose-500 focus:outline-none">
                            @error('costo_promedio') <span class="text-rose-400 text-[10px] mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Margen de Ganancia % -->
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">
                                Margen de Utilidad (%):
                            </label>
                            <input type="number" step="0.1" wire:model.live.debounce.300ms="margen_ganancia" 
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-emerald-400 font-mono font-bold focus:border-rose-500 focus:outline-none">
                            @error('margen_ganancia') <span class="text-rose-400 text-[10px] mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Precio de Venta Base (Sin IVA) -->
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">
                                Precio Venta Base ($ Sin IVA):
                            </label>
                            <input type="number" step="0.0001" min="0.0001" wire:model.live.debounce.300ms="precio_venta_base" 
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-amber-300 font-mono font-bold focus:border-rose-500 focus:outline-none">
                            @error('precio_venta_base') <span class="text-rose-400 text-[10px] mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Alícuota de IVA -->
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">
                                Alícuota IVA (%):
                            </label>
                            <select wire:model.live="alicuota_iva"
                                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-bold focus:border-rose-500 focus:outline-none">
                                <option value="16">16% (General)</option>
                                <option value="8">8% (Reducida)</option>
                                <option value="0">0% (Exento)</option>
                            </select>
                            @error('alicuota_iva') <span class="text-rose-400 text-[10px] mt-0.5 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Panel Resumen de Cálculos Automáticos -->
                    <div class="bg-slate-950 border border-slate-800 p-4 rounded-2xl space-y-2 mt-2">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800/80 pb-1">
                            Simulación de Precios Finales (Tasa Oficial: {{ number_format($tasaCambio, 2) }} Bs.)
                        </div>
                        
                        @php $decSim = $es_pesable ? 4 : 2; @endphp
                        <div class="grid grid-cols-2 gap-2 pt-1 font-mono">
                            <div>
                                <span class="text-slate-400 block text-[10px]">Utilidad Bruta por Unidad:</span>
                                <span class="font-bold text-emerald-400">+${{ number_format($utilidad_unitaria, $decSim) }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">Precio Sin IVA en Bs:</span>
                                <span class="font-bold text-slate-200">{{ number_format($precio_ves_sin_iva, $decSim) }} Bs.</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">Precio Final Fiscal ($ con IVA):</span>
                                <span class="font-black text-amber-300">${{ number_format($precio_con_iva, $decSim) }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">Precio Final Fiscal (Bs. con IVA):</span>
                                <span class="font-black text-emerald-400">{{ number_format($precio_ves_con_iva, $decSim) }} Bs.</span>
                            </div>
                        </div>
                    </div>

                    @if(!empty($presentaciones))
                        <div class="bg-slate-950 border border-emerald-900/60 p-3.5 rounded-2xl space-y-2.5">
                            <div class="flex items-center justify-between border-b border-emerald-900/40 pb-1.5">
                                <span class="text-xs font-bold text-emerald-300 flex items-center space-x-1">
                                    <span>📦</span>
                                    <span>Presentaciones Mayoristas Asociadas</span>
                                </span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ count($presentaciones) }} paquetes</span>
                            </div>
                            <div class="space-y-2">
                                @foreach($presentaciones as $idxP => $presItem)
                                    @php
                                        $unids = max(1.0, (float)($presItem['unidades_por_paquete'] ?? 1.0));
                                        $pp = (float)($presItem['precio_paquete_usd'] ?? 0);
                                        $pu = (float)($presItem['precio_unitario_usd'] ?? 0);
                                        $pDetal = (float)$precio_venta_base;
                                        $ahorro = ($pDetal > 0 && $pu < $pDetal) ? round((($pDetal - $pu) / $pDetal) * 100, 1) : 0;
                                    @endphp
                                    <div class="p-2.5 bg-slate-900 border border-slate-800 rounded-xl grid grid-cols-3 gap-2 items-center text-xs">
                                        <div>
                                            <span class="font-bold text-white block">{{ $presItem['nombre'] }}</span>
                                            <span class="text-[10px] text-slate-400 font-mono">x{{ (int)$unids }} unidades</span>
                                            @if($ahorro > 0)
                                                <span class="text-[9px] font-bold text-emerald-400 bg-emerald-950 px-1 rounded font-mono inline-block mt-0.5">
                                                    Ahorra {{ $ahorro }}%
                                                </span>
                                            @endif
                                        </div>
                                        <div>
                                            <label class="text-[9px] text-emerald-400 block font-semibold mb-0.5">Paquete ($):</label>
                                            <input type="number" step="0.01" min="0" 
                                                   value="{{ $presItem['precio_paquete_usd'] }}"
                                                   wire:change="actualizarPrecioPaquetePresentacion({{ $idxP }}, $event.target.value)"
                                                   class="w-full bg-slate-950 border border-emerald-700/60 rounded px-2 py-1 text-emerald-300 font-bold font-mono text-right">
                                        </div>
                                        <div>
                                            <label class="text-[9px] text-slate-400 block font-semibold mb-0.5">Unitario ($ c/u):</label>
                                            <input type="number" step="0.0001" min="0" 
                                                   value="{{ $presItem['precio_unitario_usd'] }}"
                                                   wire:change="actualizarPrecioUnitarioPresentacion({{ $idxP }}, $event.target.value)"
                                                   class="w-full bg-slate-950 border border-slate-700 rounded px-2 py-1 text-slate-200 font-mono text-right">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Botones de Acción -->
                    <div class="pt-2 flex justify-end space-x-3 border-t border-slate-800">
                        <button type="button" 
                                wire:click="cerrarModalEdicion"
                                class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl transition">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 bg-rose-600 hover:bg-rose-500 text-white font-bold rounded-xl shadow-lg shadow-rose-600/30 transition">
                            Guardar Precios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL DE AJUSTE MASIVO DE PRECIOS -->
    @if($mostrarModalAjusteMasivo)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Encabezado del Modal -->
                <div class="bg-slate-950 px-6 py-4 flex justify-between items-center border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <span class="p-2 bg-gradient-to-br from-rose-600 to-indigo-600 rounded-xl text-white text-base">⚡</span>
                        <div>
                            <h3 class="text-sm font-bold text-white">Ajuste Masivo de Precios (Nivel Saint / A2)</h3>
                            <p class="text-[10px] text-slate-400">Actualización en bloque por inflación o lista de proveedores</p>
                        </div>
                    </div>
                    <button wire:click="cerrarModalAjusteMasivo" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <!-- Formulario -->
                <form wire:submit="aplicarAjusteMasivo" class="p-6 space-y-4 text-xs">
                    
                    <!-- Categoría Afectada -->
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">
                            Línea o Categoría a Modificar:
                        </label>
                        <select wire:model="categoriaAfectadaId"
                                class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white focus:border-rose-500 focus:outline-none">
                            <option value="">Todas las Categorías (Catálogo Completo)</option>
                            @foreach($categorias as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Tipo de Ajuste -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">
                                Método de Ajuste:
                            </label>
                            <select wire:model.live="tipoAjuste"
                                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white focus:border-rose-500 focus:outline-none">
                                <option value="porcentaje">Porcentaje Directo (%)</option>
                                <option value="margen_fijo">Fijar Margen de Ganancia (%)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-300 mb-1">
                                Campo a Modificar:
                            </label>
                            <select wire:model="campoAfectar"
                                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white focus:border-rose-500 focus:outline-none">
                                <option value="precio_venta_base">Precio de Venta Base</option>
                                <option value="costo_promedio">Costo Promedio (CPP)</option>
                            </select>
                        </div>
                    </div>

                    @if($tipoAjuste === 'porcentaje')
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">
                                Porcentaje a Aplicar (Ej: 5 para +5%, -10 para -10%):
                            </label>
                            <div class="relative">
                                <input type="number" step="0.1" wire:model="porcentajeAjuste"
                                       class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-amber-400 font-mono font-bold focus:border-rose-500 focus:outline-none">
                                <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 font-bold">%</span>
                            </div>
                            <span class="text-[10px] text-slate-400 mt-1 block">
                                Se multiplicará el precio actual por el factor correspondiente.
                            </span>
                        </div>
                    @else
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">
                                Nuevo Margen de Ganancia Deseado (% sobre Costo):
                            </label>
                            <div class="relative">
                                <input type="number" step="0.5" min="1" wire:model="nuevoMargenFijo"
                                       class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-emerald-400 font-mono font-bold focus:border-rose-500 focus:outline-none">
                                <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 font-bold">%</span>
                            </div>
                            <span class="text-[10px] text-slate-400 mt-1 block">
                                Se recalculará: Precio = Costo * (1 + Margen%).
                            </span>
                        </div>
                    @endif

                    <div class="p-3 bg-amber-500/10 border border-amber-500/20 rounded-xl text-amber-300 text-[11px] flex items-center space-x-2">
                        <span>⚠️</span>
                        <span>Esta operación afectará inmediatamente los precios en el Punto de Venta (POS) y quedará registrada en la bitácora de auditoría.</span>
                    </div>

                    @if(!empty($presentaciones))
                        <div class="bg-slate-950 border border-emerald-900/60 p-3.5 rounded-2xl space-y-2.5">
                            <div class="flex items-center justify-between border-b border-emerald-900/40 pb-1.5">
                                <span class="text-xs font-bold text-emerald-300 flex items-center space-x-1">
                                    <span>📦</span>
                                    <span>Presentaciones Mayoristas Asociadas</span>
                                </span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ count($presentaciones) }} paquetes</span>
                            </div>
                            <div class="space-y-2">
                                @foreach($presentaciones as $idxP => $presItem)
                                    @php
                                        $unids = max(1.0, (float)($presItem['unidades_por_paquete'] ?? 1.0));
                                        $pp = (float)($presItem['precio_paquete_usd'] ?? 0);
                                        $pu = (float)($presItem['precio_unitario_usd'] ?? 0);
                                        $pDetal = (float)$precio_venta_base;
                                        $ahorro = ($pDetal > 0 && $pu < $pDetal) ? round((($pDetal - $pu) / $pDetal) * 100, 1) : 0;
                                    @endphp
                                    <div class="p-2.5 bg-slate-900 border border-slate-800 rounded-xl grid grid-cols-3 gap-2 items-center text-xs">
                                        <div>
                                            <span class="font-bold text-white block">{{ $presItem['nombre'] }}</span>
                                            <span class="text-[10px] text-slate-400 font-mono">x{{ (int)$unids }} unidades</span>
                                            @if($ahorro > 0)
                                                <span class="text-[9px] font-bold text-emerald-400 bg-emerald-950 px-1 rounded font-mono inline-block mt-0.5">
                                                    Ahorra {{ $ahorro }}%
                                                </span>
                                            @endif
                                        </div>
                                        <div>
                                            <label class="text-[9px] text-emerald-400 block font-semibold mb-0.5">Paquete ($):</label>
                                            <input type="number" step="0.01" min="0" 
                                                   value="{{ $presItem['precio_paquete_usd'] }}"
                                                   wire:change="actualizarPrecioPaquetePresentacion({{ $idxP }}, $event.target.value)"
                                                   class="w-full bg-slate-950 border border-emerald-700/60 rounded px-2 py-1 text-emerald-300 font-bold font-mono text-right">
                                        </div>
                                        <div>
                                            <label class="text-[9px] text-slate-400 block font-semibold mb-0.5">Unitario ($ c/u):</label>
                                            <input type="number" step="0.0001" min="0" 
                                                   value="{{ $presItem['precio_unitario_usd'] }}"
                                                   wire:change="actualizarPrecioUnitarioPresentacion({{ $idxP }}, $event.target.value)"
                                                   class="w-full bg-slate-950 border border-slate-700 rounded px-2 py-1 text-slate-200 font-mono text-right">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Botones de Acción -->
                    <div class="pt-2 flex justify-end space-x-3 border-t border-slate-800">
                        <button type="button" 
                                wire:click="cerrarModalAjusteMasivo"
                                class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl transition">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 bg-gradient-to-r from-rose-600 to-indigo-600 hover:from-rose-500 hover:to-indigo-500 text-white font-bold rounded-xl shadow-lg shadow-rose-600/30 transition">
                            Aplicar Ajuste Masivo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
