<div class="min-h-screen bg-slate-950 font-sans text-slate-100 flex flex-col"
     x-data="{
        notificacion: null,
        tipoNotificacion: 'info',
        mostrarAlerta(mensaje, tipo = 'info') {
            this.notificacion = mensaje;
            this.tipoNotificacion = tipo;
            setTimeout(() => { this.notificacion = null }, 4500);
        }
     }"
     @alerta.window="mostrarAlerta($event.detail.mensaje, $event.detail.tipo)">

    <!-- Notificación Flotante -->
    <div x-show="notificacion" 
         x-transition
         class="fixed top-5 right-5 z-50 max-w-md px-5 py-3 rounded-2xl shadow-2xl text-white font-medium flex items-center space-x-3 border"
         :class="{
            'bg-emerald-600 border-emerald-500': tipoNotificacion === 'success',
            'bg-rose-600 border-rose-500': tipoNotificacion === 'error',
            'bg-amber-500 border-amber-400': tipoNotificacion === 'warning',
            'bg-indigo-600 border-indigo-500': tipoNotificacion === 'info'
         }"
         style="display: none;">
        <span class="text-xl">👨‍🍳</span>
        <span x-text="notificacion" class="text-sm"></span>
    </div>

    <!-- Barra Lateral -->
    <x-barra-lateral moduloActivo="produccion_cocina" />

    <!-- Contenido Principal -->
    <div class="flex-1 flex flex-col overflow-y-auto pl-0 lg:pl-64">
        
        <!-- HEADER SUPERIOR -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-30 shadow-md">
            <div class="flex items-center space-x-3">
                <a href="{{ route('cocina.monitor') }}" 
                   class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl text-xs font-bold flex items-center space-x-1.5 transition">
                    <span>⬅</span>
                    <span>Monitor KDS</span>
                </a>

                <div>
                    <h1 class="text-lg font-black text-white flex items-center space-x-2">
                        <span>🍲</span>
                        <span>Módulo de Producción de Cocina & Recetas</span>
                    </h1>
                    <p class="text-xs text-slate-400">Reporte de platos elaborados, deducción atómica de ingredientes y control de escandallos</p>
                </div>
            </div>

            <!-- Selector de Depósito y Usuario Activo -->
            <div class="flex items-center space-x-3">
                <div class="flex items-center space-x-2 bg-slate-950 px-3 py-1.5 rounded-xl border border-slate-800">
                    <span class="text-xs text-slate-400 font-medium">📦 Almacén:</span>
                    <select wire:model.live="depositoId" class="bg-transparent text-xs font-bold text-emerald-400 focus:outline-none cursor-pointer">
                        @foreach($depositos as $dep)
                            <option value="{{ $dep->id }}" class="bg-slate-900 text-white">{{ $dep->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="hidden sm:flex items-center space-x-2 bg-slate-800/80 px-3 py-1.5 rounded-xl border border-slate-700">
                    <span class="text-xs text-slate-400">Cocinero:</span>
                    <span class="text-xs font-bold text-amber-400">{{ auth()->user()->nombre ?? 'Personal de Cocina' }}</span>
                </div>
            </div>
        </header>

        <!-- NAVEGACIÓN POR PESTAÑAS -->
        <div class="bg-slate-900/60 border-b border-slate-800/80 px-4 sm:px-6 py-2.5 flex items-center space-x-2 sm:space-x-4">
            <button wire:click="cambiarPestana('reportar')" 
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold flex items-center space-x-2 transition cursor-pointer {{ $pestanaActiva === 'reportar' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700' }}">
                <span>🍳</span>
                <span>Reportar Preparación</span>
            </button>

            <button wire:click="cambiarPestana('recetas')" 
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold flex items-center space-x-2 transition cursor-pointer {{ $pestanaActiva === 'recetas' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700' }}">
                <span>📋</span>
                <span>Gestión de Recetas (CRUD)</span>
            </button>

            <button wire:click="cambiarPestana('historial')" 
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold flex items-center space-x-2 transition cursor-pointer {{ $pestanaActiva === 'historial' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700' }}">
                <span>📜</span>
                <span>Historial de Producción</span>
            </button>
        </div>

        <!-- CUERPO PRINCIPAL SEGÚN PESTAÑA -->
        <div class="p-4 sm:p-6 space-y-6 flex-1">

            <!-- ================================================================= -->
            <!-- PESTAÑA 1: REPORTAR PRODUCCIÓN DE PLATILLOS                      -->
            <!-- ================================================================= -->
            @if($pestanaActiva === 'reportar')
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    
                    <!-- COLUMNA IZQUIERDA: SELECTOR DE PLATILLO / RECETA -->
                    <div class="lg:col-span-4 space-y-4">
                        <div class="bg-slate-900 rounded-2xl border border-slate-800 p-4 shadow-xl">
                            <h2 class="text-sm font-bold text-white mb-2 flex items-center space-x-2">
                                <span>📖</span>
                                <span>Seleccionar Platillo a Preparar</span>
                            </h2>
                            <p class="text-xs text-slate-400 mb-3">Elige la receta para cargar la formulación de insumos requeridos.</p>

                            <!-- Buscador de Platillo -->
                            <div class="relative mb-3">
                                <input type="text" 
                                       wire:model.live.debounce.250ms="busquedaPlato"
                                       placeholder="Buscar platillo..." 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 pl-8 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                                <span class="absolute left-2.5 top-2.5 text-xs text-slate-500">🔍</span>
                            </div>

                            <!-- Lista de Platillos Tipo Receta -->
                            <div class="space-y-2 max-h-[480px] overflow-y-auto pr-1">
                                @forelse($platosReceta as $p)
                                    <div wire:click="seleccionarPlato({{ $p->id }})"
                                         class="p-3 rounded-xl border transition cursor-pointer flex items-center justify-between {{ $productoId === $p->id ? 'bg-indigo-950/60 border-indigo-500 shadow-md ring-1 ring-indigo-500' : 'bg-slate-950 border-slate-800 hover:border-slate-700' }}">
                                        <div>
                                            <h3 class="text-xs font-bold text-white">{{ $p->nombre }}</h3>
                                            <div class="flex items-center space-x-2 mt-1">
                                                <span class="text-[10px] text-slate-400 font-mono">{{ $p->codigo_interno }}</span>
                                                <span class="text-[10px] bg-slate-800 text-amber-300 px-1.5 py-0.5 rounded font-medium">
                                                    Rinde: {{ number_format($p->rendimiento_porciones, 1) }} {{ $p->unidad_receta }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="text-right">
                                            <span class="text-xs font-bold text-emerald-400 block">${{ number_format($p->precio_venta_base, 2) }}</span>
                                            <span class="text-[10px] text-slate-400">{{ $p->receta_count }} insumos</span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center py-8 text-slate-500 text-xs">
                                        No se encontraron platillos tipo receta.
                                        <button wire:click="cambiarPestana('recetas')" class="text-indigo-400 underline block mt-2">Crear nueva receta</button>
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Card de Ejemplo Típico del Negocio -->
                        <div class="bg-indigo-950/40 border border-indigo-800/60 rounded-2xl p-4 text-xs text-indigo-200">
                            <h4 class="font-bold flex items-center space-x-1 mb-1 text-indigo-300">
                                <span>💡</span>
                                <span>Ejemplo de Rendimiento por Lote:</span>
                            </h4>
                            <p class="leading-relaxed text-[11px] text-slate-300">
                                De 1 kg de arroz, 3 kg de mortadela y 1 aceite salen 5 platos de arroz con mortadela. 
                                Al reportar 5 platos preparados, el sistema sugiere exactamente esas cantidades. Si preparas 10 platos, 
                                se duplicará proporcionalmente el consumo de ingredientes.
                            </p>
                        </div>
                    </div>

                    <!-- COLUMNA DERECHA: FORMULARIO DE CONSUMO Y REPORTE -->
                    <div class="lg:col-span-8 space-y-4">
                        @if($platoSeleccionado)
                            <div class="bg-slate-900 rounded-2xl border border-slate-800 p-5 shadow-xl space-y-5">
                                
                                <!-- Encabezado del Platillo Seleccionado -->
                                <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-slate-800">
                                    <div>
                                        <span class="text-[10px] uppercase font-bold tracking-wider text-indigo-400 bg-indigo-950/80 px-2 py-0.5 rounded-md border border-indigo-800">
                                            Formulación Gastronómica
                                        </span>
                                        <h2 class="text-base font-extrabold text-white mt-1">{{ $platoSeleccionado->nombre }}</h2>
                                        <p class="text-xs text-slate-400">
                                            Estación: <span class="text-amber-400 font-bold">{{ $platoSeleccionado->estacion_preparacion }}</span> | 
                                            Rendimiento base de receta: <span class="text-white font-bold">{{ number_format($platoSeleccionado->rendimiento_porciones, 1) }} {{ $platoSeleccionado->unidad_receta }}</span>
                                        </p>
                                    </div>

                                    <!-- Selector de Porciones Preparadas -->
                                    <div class="bg-slate-950 p-3 rounded-2xl border border-slate-800 flex items-center space-x-3">
                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-400 uppercase">Platos Preparados:</label>
                                            <input type="number" 
                                                   step="0.5" 
                                                   min="0.1" 
                                                   wire:model.live.debounce.300ms="porcionesProducidas"
                                                   class="w-28 bg-slate-900 border border-slate-700 rounded-xl px-3 py-1.5 text-base font-black text-amber-400 text-center focus:ring-2 focus:ring-indigo-500">
                                        </div>
                                        <span class="text-xs font-bold text-slate-300">{{ $platoSeleccionado->unidad_receta }}</span>
                                    </div>
                                </div>

                                <!-- Tabla de Materiales Tomados del Inventario -->
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <h3 class="text-xs font-bold text-slate-200 flex items-center space-x-1.5">
                                            <span>🧂</span>
                                            <span>Materiales e Insumos Tomados del Inventario:</span>
                                        </h3>
                                        <span class="text-[11px] text-slate-400">
                                            Solo se descuentan ingredientes aprobados de esta receta
                                        </span>
                                    </div>

                                    <div class="overflow-x-auto rounded-xl border border-slate-800">
                                        <table class="w-full text-left text-xs text-slate-300">
                                            <thead class="bg-slate-950 text-slate-400 uppercase text-[10px] font-bold">
                                                <tr>
                                                    <th class="px-3.5 py-2.5">Ingrediente</th>
                                                    <th class="px-3 py-2.5 text-center">Unidad</th>
                                                    <th class="px-3 py-2.5 text-right">Sugerido Receta</th>
                                                    <th class="px-3 py-2.5 text-right">Stock Disponible</th>
                                                    <th class="px-3.5 py-2.5 text-right w-36">Material Tomado</th>
                                                    <th class="px-3.5 py-2.5 text-right">Subtotal Costo</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-800/80">
                                                @forelse($insumosReporte as $idx => $item)
                                                    <tr class="hover:bg-slate-800/30">
                                                        <td class="px-3.5 py-2.5 font-bold text-white">
                                                            {{ $item['nombre'] }}
                                                            <span class="text-[10px] text-slate-500 block font-mono">{{ $item['codigo_interno'] }}</span>
                                                        </td>
                                                        <td class="px-3 py-2.5 text-center font-mono text-[11px] text-slate-400">
                                                            {{ $item['unidad'] }}
                                                        </td>
                                                        <td class="px-3 py-2.5 text-right font-mono text-slate-300">
                                                            {{ number_format($item['cantidad_sugerida'], 4) }}
                                                        </td>
                                                        <td class="px-3 py-2.5 text-right font-mono">
                                                            @if($item['stock_disponible'] >= $item['cantidad_consumida'])
                                                                <span class="text-emerald-400 font-bold">{{ number_format($item['stock_disponible'], 2) }}</span>
                                                            @else
                                                                <span class="text-rose-400 font-bold bg-rose-950/60 px-1.5 py-0.5 rounded border border-rose-800">
                                                                    {{ number_format($item['stock_disponible'], 2) }} ⚠️
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td class="px-3.5 py-2 text-right">
                                                            <input type="number" 
                                                                   step="0.0001" 
                                                                   min="0.0"
                                                                   wire:change="actualizarCantidadConsumida({{ $idx }}, $event.target.value)"
                                                                   value="{{ $item['cantidad_consumida'] }}"
                                                                   class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1 text-right font-bold text-amber-300 text-xs focus:ring-1 focus:ring-amber-500">
                                                        </td>
                                                        <td class="px-3.5 py-2.5 text-right font-mono font-bold text-slate-200">
                                                            ${{ number_format($item['costo_subtotal'], 2) }}
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">
                                                            Esta receta no posee ingredientes asociados. Por favor configúrelos en la pestaña de gestión de recetas.
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Observaciones e Incidencias de Preparación -->
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Notas u Observaciones de Cocina (Opcional):</label>
                                    <textarea wire:model="observaciones" 
                                              rows="2" 
                                              placeholder="Ej: Se preparó tanda extra para servicio del mediodía. Mortadela en cubos sofrita con ajo."
                                              class="w-full bg-slate-950 border border-slate-700 rounded-xl p-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500"></textarea>
                                </div>

                                <!-- Resumen de Costos y Botón de Acción -->
                                <div class="bg-slate-950 p-4 rounded-2xl border border-slate-800 flex flex-wrap items-center justify-between gap-4">
                                    <div class="flex items-center space-x-6">
                                        <div>
                                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Costo Total de Insumos:</span>
                                            <span class="text-base font-black text-emerald-400">${{ number_format($costoTotalConsumo, 2) }}</span>
                                        </div>

                                        <div>
                                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Costo Unitario por Plato:</span>
                                            <span class="text-base font-black text-amber-400">${{ number_format($costoUnitarioEstimado, 2) }}</span>
                                        </div>

                                        <div>
                                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Platos a Registrar:</span>
                                            <span class="text-base font-black text-white">{{ number_format($porcionesProducidas, 1) }}</span>
                                        </div>
                                    </div>

                                    <button wire:click="reportarProduccion" 
                                            wire:loading.attr="disabled"
                                            class="px-6 py-3 bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white rounded-xl text-xs sm:text-sm font-extrabold flex items-center space-x-2 transition cursor-pointer shadow-lg shadow-emerald-600/30">
                                        <span wire:loading.remove>🍳 Registrar Producción y Descontar Stock</span>
                                        <span wire:loading>⏳ Procesando Kárdex...</span>
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="bg-slate-900 rounded-2xl border border-slate-800 p-12 text-center text-slate-400 space-y-3">
                                <span class="text-4xl block">👨‍🍳</span>
                                <h3 class="text-base font-bold text-white">Selecciona un Platillo para Iniciar el Reporte</h3>
                                <p class="text-xs text-slate-500 max-w-md mx-auto">
                                    Elige un plato en la columna izquierda para desplegar sus ingredientes, calcular el consumo sugerido y registrar los materiales que tomaste del inventario.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- ================================================================= -->
            <!-- PESTAÑA 2: GESTIÓN DE RECETAS (CREAR, MODIFICAR, ELIMINAR)        -->
            <!-- ================================================================= -->
            @if($pestanaActiva === 'recetas')
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-4 bg-slate-900 p-4 rounded-2xl border border-slate-800">
                        <div>
                            <h2 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>📋</span>
                                <span>Catálogo Oficial de Recetas y Escandallos</span>
                            </h2>
                            <p class="text-xs text-slate-400">Crea nuevas recetas con sus ingredientes, ajusta rendimientos o elimina platos en desuso.</p>
                        </div>

                        <button wire:click="abrirModalNuevaReceta" 
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold flex items-center space-x-2 transition cursor-pointer shadow-lg shadow-indigo-600/30">
                            <span>➕</span>
                            <span>Nueva Receta de Platillo</span>
                        </button>
                    </div>

                    <!-- Tabla de Recetas -->
                    <div class="bg-slate-900 rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs text-slate-300">
                                <thead class="bg-slate-950 text-slate-400 uppercase text-[10px] font-bold">
                                    <tr>
                                        <th class="px-4 py-3">Código</th>
                                        <th class="px-4 py-3">Nombre del Platillo</th>
                                        <th class="px-3 py-3 text-center">Estación</th>
                                        <th class="px-3 py-3 text-center">Rendimiento (Lote)</th>
                                        <th class="px-3 py-3 text-center">N° Insumos</th>
                                        <th class="px-4 py-3 text-right">Costo Unit. Teórico</th>
                                        <th class="px-4 py-3 text-right">Precio Venta</th>
                                        <th class="px-4 py-3 text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800">
                                    @forelse($platosReceta as $rec)
                                        <tr class="hover:bg-slate-800/40">
                                            <td class="px-4 py-3 font-mono text-slate-400 font-bold">{{ $rec->codigo_interno }}</td>
                                            <td class="px-4 py-3 font-bold text-white">
                                                {{ $rec->nombre }}
                                                <span class="text-[10px] text-slate-400 block">{{ $rec->categoria?->nombre }}</span>
                                            </td>
                                            <td class="px-3 py-3 text-center">
                                                <span class="text-[10px] bg-slate-800 text-amber-300 px-2 py-0.5 rounded-full font-bold">
                                                    {{ $rec->estacion_preparacion }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-3 text-center font-bold text-indigo-300">
                                                {{ number_format($rec->rendimiento_porciones, 1) }} {{ $rec->unidad_receta }}
                                            </td>
                                            <td class="px-3 py-3 text-center font-mono">
                                                {{ $rec->receta_count }}
                                            </td>
                                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-200">
                                                ${{ number_format($rec->costo_promedio, 2) }}
                                            </td>
                                            <td class="px-4 py-3 text-right font-mono font-bold text-emerald-400">
                                                ${{ number_format($rec->precio_venta_base, 2) }}
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <div class="flex items-center justify-center space-x-2">
                                                    <button wire:click="abrirModalEditarReceta({{ $rec->id }})" 
                                                            class="p-1.5 bg-slate-800 hover:bg-slate-700 text-indigo-400 rounded-lg text-xs transition cursor-pointer" 
                                                            title="Modificar Receta">
                                                        ✏️ Modificar
                                                    </button>
                                                    <button wire:click="eliminarReceta({{ $rec->id }})" 
                                                            wire:confirm="¿Está seguro de eliminar la receta de '{{ $rec->nombre }}'? Los ingredientes serán desvinculados."
                                                            class="p-1.5 bg-slate-800 hover:bg-rose-950 text-rose-400 rounded-lg text-xs transition cursor-pointer" 
                                                            title="Eliminar Receta">
                                                        🗑️ Eliminar
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                                                No hay recetas registradas actualmente. Presiona el botón "Nueva Receta de Platillo" para comenzar.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- ================================================================= -->
            <!-- PESTAÑA 3: HISTORIAL DE PRODUCCIÓN                                -->
            <!-- ================================================================= -->
            @if($pestanaActiva === 'historial')
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-4 bg-slate-900 p-4 rounded-2xl border border-slate-800">
                        <div>
                            <h2 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>📜</span>
                                <span>Historial de Órdenes de Producción Registradas</span>
                            </h2>
                            <p class="text-xs text-slate-400">Auditoría completa de platos preparados, cocinero responsable y materiales descontados de Kárdex.</p>
                        </div>

                        <!-- Buscador en Historial -->
                        <div class="relative w-64">
                            <input type="text" 
                                   wire:model.live.debounce.300ms="busquedaHistorial"
                                   placeholder="Buscar por correlativo o plato..." 
                                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 pl-8 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                            <span class="absolute left-2.5 top-2.5 text-xs text-slate-500">🔍</span>
                        </div>
                    </div>

                    <!-- Tabla de Historial -->
                    <div class="bg-slate-900 rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs text-slate-300">
                                <thead class="bg-slate-950 text-slate-400 uppercase text-[10px] font-bold">
                                    <tr>
                                        <th class="px-4 py-3">Correlativo</th>
                                        <th class="px-4 py-3">Fecha</th>
                                        <th class="px-4 py-3">Platillo</th>
                                        <th class="px-3 py-3 text-center">Porciones</th>
                                        <th class="px-4 py-3">Cocinero</th>
                                        <th class="px-4 py-3">Almacén</th>
                                        <th class="px-4 py-3 text-right">Costo Total</th>
                                        <th class="px-4 py-3 text-right">Costo Unit.</th>
                                        <th class="px-3 py-3 text-center">Detalle</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800">
                                    @forelse($historialProducciones as $hp)
                                        <tr class="hover:bg-slate-800/40">
                                            <td class="px-4 py-3 font-mono font-bold text-amber-400">{{ $hp->correlativo }}</td>
                                            <td class="px-4 py-3 text-slate-400 text-[11px]">{{ $hp->fecha?->format('d/m/Y H:i') }}</td>
                                            <td class="px-4 py-3 font-bold text-white">{{ $hp->producto?->nombre }}</td>
                                            <td class="px-3 py-3 text-center font-bold text-emerald-400">
                                                {{ number_format($hp->porciones_producidas, 1) }}
                                            </td>
                                            <td class="px-4 py-3 text-slate-300">{{ $hp->cocinero?->nombre }}</td>
                                            <td class="px-4 py-3 text-slate-400">{{ $hp->deposito?->nombre }}</td>
                                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-200">
                                                ${{ number_format($hp->costo_total, 2) }}
                                            </td>
                                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-300">
                                                ${{ number_format($hp->costo_unitario, 2) }}
                                            </td>
                                            <td class="px-3 py-3 text-center">
                                                <button wire:click="verDetalleProduccion({{ $hp->id }})"
                                                        class="p-1 px-2.5 bg-slate-800 hover:bg-slate-700 text-indigo-400 rounded-lg text-[11px] font-bold transition cursor-pointer">
                                                    👁️ Ver
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="px-4 py-10 text-center text-slate-500">
                                                No se han registrado producciones de cocina aún.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3 bg-slate-950 border-t border-slate-800">
                            {{ $historialProducciones->links() }}
                        </div>
                    </div>
                </div>
            @endif

        </div>

    </div>

    <!-- ===================================================================== -->
    <!-- MODAL: CREAR / MODIFICAR RECETA                                       -->
    <!-- ===================================================================== -->
    @if($mostrarModalReceta)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm overflow-y-auto">
            <div class="bg-slate-900 border border-slate-700 rounded-3xl max-w-3xl w-full p-6 shadow-2xl space-y-5 my-8 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center space-x-2">
                            <span>📋</span>
                            <span>{{ $recetaEdicionId ? 'Modificar Receta de Platillo' : 'Crear Nueva Receta de Platillo' }}</span>
                        </h3>
                        <p class="text-xs text-slate-400">Define los ingredientes requeridos para el lote y el rendimiento en platos.</p>
                    </div>

                    <button wire:click="$set('mostrarModalReceta', false)" class="text-slate-400 hover:text-white text-lg">✕</button>
                </div>

                <!-- Formulario Cabecera de Receta -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Nombre del Platillo:</label>
                        <input type="text" wire:model="receta_nombre" placeholder="Ej: Plato de Arroz con Mortadela" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                        @error('receta_nombre') <span class="text-[10px] text-rose-400">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Código Interno:</label>
                        <input type="text" wire:model="receta_codigo_interno" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono text-amber-400">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Estación de Cocina:</label>
                        <select wire:model="receta_estacion" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                            <option value="COCINA">👨‍🍳 Cocina Caliente</option>
                            <option value="BARRA">🍹 Barra / Coctelería</option>
                            <option value="POSTRES">🍰 Postres & Repostería</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Rendimiento (Platos por tanda):</label>
                        <input type="number" step="0.5" min="0.1" wire:model="receta_rendimiento" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-amber-400">
                        <span class="text-[10px] text-slate-500 block">Ej: 5 platos por formulación</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Precio Venta al Público ($):</label>
                        <input type="number" step="0.01" min="0.0" wire:model="receta_precio_venta" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-emerald-400">
                    </div>
                </div>

                <!-- SECCIÓN DE INSUMOS DE LA RECETA -->
                <div class="space-y-3 pt-3 border-t border-slate-800">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold text-slate-200 flex items-center space-x-1.5">
                            <span>🧂</span>
                            <span>Ingredientes / Formulación de la Receta:</span>
                        </h4>
                        <span class="text-[10px] text-slate-400">Indica la cantidad requerida para producir los platos indicados</span>
                    </div>

                    <!-- Buscador para Añadir Insumo -->
                    <div class="relative">
                        <input type="text" 
                               wire:model.live.debounce.250ms="busquedaInsumoReceta"
                               placeholder="Buscar ingrediente en inventario para agregar a la receta..." 
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-500">
                        
                        @if(!empty($insumosParaReceta))
                            <div class="absolute top-full left-0 right-0 mt-1 bg-slate-900 border border-slate-700 rounded-xl shadow-2xl z-20 max-h-48 overflow-y-auto">
                                @foreach($insumosParaReceta as $ins)
                                    <div wire:click="agregarInsumoReceta({{ $ins->id }})"
                                         class="px-3.5 py-2 hover:bg-slate-800 flex items-center justify-between cursor-pointer text-xs border-b border-slate-800/60 last:border-0">
                                        <div>
                                            <span class="font-bold text-white">{{ $ins->nombre }}</span>
                                            <span class="text-[10px] text-slate-400 block font-mono">{{ $ins->codigo_interno }} | {{ $ins->unidad_receta ?? $ins->unidadMedida?->abreviatura ?? 'UND' }}</span>
                                        </div>
                                        <span class="text-emerald-400 font-bold">${{ number_format($ins->costo_promedio, 2) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Lista de Ingredientes Agregados -->
                    <div class="space-y-2">
                        @forelse($receta_ingredientes as $idx => $ing)
                            <div class="p-3 bg-slate-950 rounded-xl border border-slate-800 flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-[160px]">
                                    <span class="text-xs font-bold text-white block">{{ $ing['nombre'] }}</span>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $ing['codigo_interno'] }} | Unidad: {{ $ing['unidad'] }}</span>
                                </div>

                                <div class="flex items-center space-x-3">
                                    <div>
                                        <label class="block text-[10px] text-slate-400">Cantidad Lote:</label>
                                        <input type="number" 
                                               step="0.0001" 
                                               min="0.0001"
                                               wire:change="actualizarCantidadIngredienteReceta({{ $idx }}, $event.target.value)"
                                               value="{{ $ing['cantidad_requerida'] }}"
                                               class="w-24 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1 text-right text-xs font-bold text-white">
                                    </div>

                                    <div>
                                        <label class="block text-[10px] text-slate-400">% Merma:</label>
                                        <input type="number" 
                                               step="1" 
                                               min="0" 
                                               max="100"
                                               wire:change="actualizarMermaIngredienteReceta({{ $idx }}, $event.target.value)"
                                               value="{{ $ing['merma_porcentaje'] }}"
                                               class="w-16 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1 text-right text-xs text-slate-300">
                                    </div>

                                    <div>
                                        <label class="block text-[10px] text-slate-400">Subtotal:</label>
                                        <span class="text-xs font-bold text-emerald-400 block py-1">${{ number_format($ing['costo_subtotal'], 2) }}</span>
                                    </div>

                                    <button wire:click="eliminarInsumoReceta({{ $idx }})" class="text-rose-400 hover:text-rose-300 p-1 text-sm mt-3" title="Eliminar Ingrediente">
                                        🗑️
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-6 text-slate-500 text-xs border border-dashed border-slate-800 rounded-xl">
                                No has agregado ingredientes a esta receta aún. Usa el buscador superior para agregar Arroz, Mortadela, Aceite, etc.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Footer del Modal -->
                <div class="flex items-center justify-between pt-4 border-t border-slate-800">
                    <button wire:click="$set('mostrarModalReceta', false)" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold">
                        Cancelar
                    </button>

                    <button wire:click="guardarReceta" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-extrabold shadow-lg shadow-indigo-600/30">
                        💾 Guardar Receta
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ===================================================================== -->
    <!-- MODAL: DETALLES DE UNA PRODUCCIÓN DE HISTORIAL                        -->
    <!-- ===================================================================== -->
    @if($produccionDetalle)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
            <div class="bg-slate-900 border border-slate-700 rounded-3xl max-w-2xl w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center space-x-2">
                            <span>🍲</span>
                            <span>Detalle de Producción: {{ $produccionDetalle->correlativo }}</span>
                        </h3>
                        <p class="text-xs text-slate-400">{{ $produccionDetalle->producto?->nombre }} | {{ $produccionDetalle->fecha?->format('d/m/Y H:i') }}</p>
                    </div>

                    <button wire:click="cerrarDetalleProduccion" class="text-slate-400 hover:text-white text-lg">✕</button>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs bg-slate-950 p-3 rounded-xl border border-slate-800">
                    <div>
                        <span class="text-slate-500 block text-[10px]">Cocinero:</span>
                        <span class="font-bold text-white">{{ $produccionDetalle->cocinero?->nombre }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px]">Porciones:</span>
                        <span class="font-bold text-emerald-400">{{ number_format($produccionDetalle->porciones_producidas, 1) }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px]">Costo Total:</span>
                        <span class="font-bold text-amber-400">${{ number_format($produccionDetalle->costo_total, 2) }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px]">Costo Unitario:</span>
                        <span class="font-bold text-slate-200">${{ number_format($produccionDetalle->costo_unitario, 2) }}</span>
                    </div>
                </div>

                @if(!empty($produccionDetalle->observaciones))
                    <div class="p-2.5 bg-slate-950 rounded-xl border border-slate-800 text-xs text-slate-300">
                        <span class="text-[10px] text-slate-500 block font-bold">Observaciones:</span>
                        {{ $produccionDetalle->observaciones }}
                    </div>
                @endif

                <div>
                    <h4 class="text-xs font-bold text-slate-300 mb-2">Materiales Descontados del Inventario:</h4>
                    <div class="overflow-x-auto rounded-xl border border-slate-800">
                        <table class="w-full text-left text-xs text-slate-300">
                            <thead class="bg-slate-950 text-slate-400 uppercase text-[10px] font-bold">
                                <tr>
                                    <th class="px-3 py-2">Ingrediente</th>
                                    <th class="px-3 py-2 text-right">Cant. Sugerida</th>
                                    <th class="px-3 py-2 text-right">Cant. Consumida</th>
                                    <th class="px-3 py-2 text-right">Costo Unit.</th>
                                    <th class="px-3 py-2 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @foreach($produccionDetalle->detalles as $det)
                                    <tr>
                                        <td class="px-3 py-2 font-bold text-white">{{ $det->insumo?->nombre }}</td>
                                        <td class="px-3 py-2 text-right font-mono text-slate-400">{{ number_format($det->cantidad_sugerida, 4) }}</td>
                                        <td class="px-3 py-2 text-right font-mono font-bold text-amber-300">{{ number_format($det->cantidad_consumida, 4) }}</td>
                                        <td class="px-3 py-2 text-right font-mono">${{ number_format($det->costo_unitario, 2) }}</td>
                                        <td class="px-3 py-2 text-right font-mono font-bold text-emerald-400">${{ number_format($det->subtotal_costo, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="text-right pt-2">
                    <button wire:click="cerrarDetalleProduccion" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
