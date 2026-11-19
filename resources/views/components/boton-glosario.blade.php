@props([
    'modulo' => 'general',
    'texto' => '¿QUÉ SIGNIFICA CADA TÉRMINO?',
    'icono' => '🔍',
    'clase' => '',
])

@php
    $todosLosTerminos = \App\Support\GlosarioTerminos::todos();
    $modulosGlosario = \App\Support\GlosarioTerminos::modulos();
    $moduloActual = array_key_exists($modulo, $modulosGlosario) ? $modulo : 'todos';
@endphp

<div x-data="{
        abierto: false,
        moduloDefault: '{{ $moduloActual }}',
        pestanaModulo: '{{ $moduloActual }}',
        terminoSeleccionado: 'todos',
        busqueda: '',
        terminos: {{ Js::from($todosLosTerminos) }},
        modulos: {{ Js::from($modulosGlosario) }},
        
        abrir(termino = 'todos', mod = null) {
            this.pestanaModulo = mod || this.moduloDefault;
            this.terminoSeleccionado = termino || 'todos';
            this.busqueda = '';
            this.abierto = true;
        },

        cerrar() {
            this.abierto = false;
        },

        get terminosModuloActual() {
            if (this.pestanaModulo === 'todos') {
                return this.terminos;
            }
            return this.terminos.filter(t => t.modulo === this.pestanaModulo);
        },

        get terminosFiltrados() {
            const q = this.busqueda.trim().toLowerCase();
            return this.terminos.filter(t => {
                const coincideModulo = (this.pestanaModulo === 'todos') || (t.modulo === this.pestanaModulo);
                const coincideTermino = (this.terminoSeleccionado === 'todos') || (t.clave === this.terminoSeleccionado);
                const coincideBusqueda = !q || 
                    t.titulo.toLowerCase().includes(q) || 
                    t.que_es.toLowerCase().includes(q) || 
                    t.como_funciona.toLowerCase().includes(q) || 
                    t.base_legal_o_tip.toLowerCase().includes(q) ||
                    t.badge.toLowerCase().includes(q);

                return coincideModulo && coincideTermino && coincideBusqueda;
            });
        }
    }"
    @abrir-glosario.window="
        if ($event.detail?.termino) {
            abrir($event.detail.termino, $event.detail.modulo || null);
        } else if ($event.detail?.modulo) {
            abrir('todos', $event.detail.modulo);
        } else {
            abrir('todos');
        }
    "
    @keydown.escape.window="cerrar()"
    class="inline-flex items-center">

    <!-- Botón Principal: ¿QUÉ SIGNIFICA CADA TÉRMINO? -->
    <button type="button" 
            @click="abrir('todos', '{{ $moduloActual }}')"
            title="Consulte la explicación sencilla y legal de cada término de este módulo"
            class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-indigo-300 hover:text-white font-bold rounded-xl text-xs flex items-center space-x-1.5 border border-indigo-500/30 transition transform active:scale-95 cursor-pointer shadow-sm hover:shadow-indigo-500/10 {{ $clase }}">
        <span class="text-sm">{{ $icono }}</span>
        <span class="tracking-wide">{{ $texto }}</span>
    </button>

    <!-- Modal Educativo de Términos (Backdrop y Ventana Flotante) -->
    <div x-show="abierto" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-slate-950/80 backdrop-blur-sm"
         style="display: none;">
        
        <div @click.away="cerrar()"
             x-show="abierto"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 transform scale-95"
             x-transition:enter-end="opacity-100 transform scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 transform scale-100"
             x-transition:leave-end="opacity-0 transform scale-95"
             class="bg-slate-900 border border-slate-700 rounded-3xl max-w-4xl w-full p-4 sm:p-6 shadow-2xl space-y-4 max-h-[92vh] flex flex-col text-slate-100">
            
            <!-- Encabezado del Glosario -->
            <div class="flex items-center justify-between pb-3 border-b border-slate-800 flex-shrink-0">
                <div class="flex items-center space-x-3">
                    <span class="p-2.5 bg-gradient-to-tr from-indigo-600 to-blue-600 text-white rounded-2xl text-xl shadow-lg shadow-indigo-600/30 flex-shrink-0">
                        🔍
                    </span>
                    <div>
                        <div class="flex items-center space-x-2">
                            <h3 class="text-base sm:text-lg font-black text-white tracking-tight">Guía de Términos del Sistema</h3>
                            <span class="px-2 py-0.5 bg-indigo-500/20 text-indigo-400 font-bold rounded text-[10px] uppercase border border-indigo-500/30 hidden sm:inline-block">
                                SENIAT & Leyes Venezolanas
                            </span>
                        </div>
                        <p class="text-xs text-slate-400">Explicaciones claras en palabras sencillas con ejemplos y base tributaria</p>
                    </div>
                </div>

                <button type="button" 
                        @click="cerrar()" 
                        class="text-slate-400 hover:text-white text-2xl font-black p-1 hover:bg-slate-800 rounded-xl transition cursor-pointer"
                        title="Cerrar ventana">&times;</button>
            </div>

            <!-- Buscador Rápido y Selector de Módulo -->
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 flex-shrink-0">
                <!-- Buscador por texto -->
                <div class="sm:col-span-7 relative">
                    <input type="text" 
                           x-model="busqueda"
                           placeholder="Buscar término (ej. IGTF, FEFO, Costo CPP, BCV, Arqueo)..."
                           class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span x-show="busqueda" 
                          @click="busqueda = ''"
                          class="absolute right-3 top-2.5 text-slate-400 hover:text-white cursor-pointer text-xs font-bold">✕</span>
                </div>

                <!-- Selector de Módulo -->
                <div class="sm:col-span-5">
                    <select x-model="pestanaModulo" 
                            @change="terminoSeleccionado = 'todos'"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-xs text-indigo-300 font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                        <option value="todos">📚 Todos los Módulos del ERP</option>
                        <template x-for="(nombre, clave) in modulos" :key="clave">
                            <option :value="clave" x-text="'📌 ' + nombre" :selected="clave === pestanaModulo"></option>
                        </template>
                    </select>
                </div>
            </div>

            <!-- Píldoras de Términos Rápidos (Filtros en 1 clic) -->
            <div class="flex flex-wrap gap-1.5 pb-2 border-b border-slate-800/80 flex-shrink-0 max-h-24 overflow-y-auto">
                <button type="button" 
                        @click="terminoSeleccionado = 'todos'"
                        :class="terminoSeleccionado === 'todos' ? 'bg-indigo-600 text-white shadow-md' : 'bg-slate-800/80 text-slate-400 hover:text-white'"
                        class="px-2.5 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                    Ver Todos (<span x-text="terminosModuloActual.length"></span>)
                </button>

                <template x-for="t in terminosModuloActual" :key="t.clave">
                    <button type="button" 
                            @click="terminoSeleccionado = t.clave"
                            :class="terminoSeleccionado === t.clave ? 'bg-indigo-600 text-white shadow-md' : 'bg-slate-800/80 text-slate-400 hover:text-white'"
                            class="px-2.5 py-1 rounded-lg text-xs font-medium transition cursor-pointer truncate max-w-[200px]"
                            x-text="t.titulo">
                    </button>
                </template>
            </div>

            <!-- Lista de Tarjetas de Explicación -->
            <div class="space-y-3 overflow-y-auto flex-1 pr-1.5">
                <template x-for="item in terminosFiltrados" :key="item.clave">
                    <div class="p-4 bg-slate-950 rounded-2xl border border-slate-800 hover:border-slate-700 transition space-y-2 shadow-sm">
                        
                        <!-- Encabezado de la Tarjeta -->
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center space-x-2">
                                <span class="px-2.5 py-0.5 rounded text-[11px] font-black uppercase tracking-wider bg-indigo-500/10 text-indigo-400 border border-indigo-500/20"
                                      x-text="item.badge"></span>
                                <h4 class="text-sm font-black text-white" x-text="item.titulo"></h4>
                            </div>
                            <span class="text-[10px] font-mono text-slate-500 px-2 py-0.5 bg-slate-900 rounded border border-slate-800"
                                  x-text="item.modulo_nombre"></span>
                        </div>

                        <!-- ¿Qué es? -->
                        <div class="text-xs text-slate-300 leading-relaxed">
                            <strong class="text-white">¿Qué es?</strong> 
                            <span x-text="item.que_es"></span>
                        </div>

                        <!-- ¿Cómo funciona / Ejemplo? -->
                        <div class="text-[11px] text-slate-400 leading-relaxed bg-slate-900/60 p-2.5 rounded-xl border border-slate-800/80">
                            <strong class="text-indigo-300">¿Cómo funciona / Ejemplo:</strong> 
                            <span x-text="item.como_funciona"></span>
                        </div>

                        <!-- Base Legal SENIAT / Tip Empresarial -->
                        <div class="text-[10px] text-emerald-400/90 leading-tight flex items-center space-x-1.5">
                            <span class="text-xs">⚖️</span>
                            <span class="font-medium" x-text="item.base_legal_o_tip"></span>
                        </div>
                    </div>
                </template>

                <div x-show="terminosFiltrados.length === 0" class="p-8 text-center text-slate-500 space-y-2">
                    <span class="text-3xl block">🔍</span>
                    <p class="text-xs">No se encontraron términos para la búsqueda actual.</p>
                    <button type="button" @click="busqueda = ''; terminoSeleccionado = 'todos'; pestanaModulo = 'todos'" 
                            class="text-xs text-indigo-400 hover:underline font-bold">
                        Limpiar filtros y ver todos los términos
                    </button>
                </div>
            </div>

            <!-- Pie del Modal -->
            <div class="pt-3 border-t border-slate-800 flex items-center justify-between flex-shrink-0">
                <span class="text-[11px] text-slate-500 hidden sm:inline">
                    Presione <kbd class="px-1.5 py-0.5 bg-slate-800 text-slate-300 rounded text-[10px] font-mono border border-slate-700">ESC</kbd> para cerrar
                </span>

                <button type="button" 
                        @click="cerrar()"
                        class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    Entendido / Cerrar Guía
                </button>
            </div>
        </div>
    </div>
</div>
