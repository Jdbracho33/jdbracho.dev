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
    <x-barra-lateral moduloActivo="categorias" />

    <!-- Área de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>🏷️</span>
                    <span>Categorías y Clasificación de Productos</span>
                </h1>
                <p class="text-xs text-slate-400">Familias comerciales, departamentos de inventario y líneas de producto</p>
            </div>

            <div class="flex items-center space-x-3">
                <!-- ¿Qué significa cada término? (Glosario Categorías & Clasificación) -->
                <x-boton-glosario modulo="categorias" />

                <button type="button" 
                        wire:click="abrirModalCrear" 
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-indigo-600/30 transition">
                    <span>+</span>
                    <span>CREAR NUEVA CATEGORÍA</span>
                </button>
            </div>
        </header>

        <main class="p-6 max-w-7xl mx-auto w-full space-y-6">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 shadow-sm">
                <div class="relative w-full max-w-md">
                    <input type="text" 
                           wire:model.live.debounce.300ms="busqueda"
                           placeholder="Buscar categoría por nombre o código..."
                           class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div class="text-xs text-slate-400">
                    Total Categorías: <strong class="text-white">{{ $categorias->total() }}</strong>
                </div>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-x-auto shadow-xl">
                <table class="w-full min-w-[650px] text-left border-collapse text-xs">
                    <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase font-semibold">
                        <tr>
                            <th class="py-3 px-4">Código</th>
                            <th class="py-3 px-4">Nombre de Categoría</th>
                            <th class="py-3 px-4">Descripción</th>
                            <th class="py-3 px-4 text-center">Productos Vinculados</th>
                            <th class="py-3 px-4 text-center">Estado</th>
                            <th class="py-3 px-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse($categorias as $cat)
                            <tr class="hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4 font-mono font-bold text-indigo-400">{{ $cat->codigo }}</td>
                                <td class="py-3 px-4 font-bold text-white">{{ $cat->nombre }}</td>
                                <td class="py-3 px-4 text-slate-400">{{ $cat->descripcion ?? 'Sin descripción' }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 border border-slate-700 text-slate-300">
                                        {{ $cat->productos_count }} ítems
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <button type="button" 
                                            wire:click="alternarEstado({{ $cat->id }})"
                                            class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border transition {{ $cat->activo ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : 'bg-rose-950 text-rose-300 border-rose-800' }}">
                                        {{ $cat->activo ? 'ACTIVO' : 'INACTIVO' }}
                                    </button>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <button type="button" 
                                            wire:click="abrirModalEditar({{ $cat->id }})"
                                            class="px-3 py-1 bg-slate-800 hover:bg-indigo-600 text-slate-300 hover:text-white rounded-lg text-xs font-semibold border border-slate-700 transition">
                                        Editar
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-500">
                                    No se encontraron categorías registradas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                    {{ $categorias->links() }}
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Crear/Editar Categoría -->
    @if($mostrarModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-md overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center">
                    <h3 class="text-base font-bold text-white">
                        {{ $categoriaIdEdicion ? 'Editar Categoría' : 'Nueva Categoría' }}
                    </h3>
                    <button wire:click="$set('mostrarModal', false)" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="guardarCategoria" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Código de Categoría:</label>
                        <input type="text" wire:model="codigo" placeholder="Ej: CAT-ALIM"
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500 font-mono">
                        @error('codigo') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Nombre de la Categoría:</label>
                        <input type="text" wire:model="nombre" placeholder="Ej: Alimentos y Víveres Secos"
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                        @error('nombre') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Descripción (Opcional):</label>
                        <textarea wire:model="descripcion" rows="3" placeholder="Detalles de los productos contenidos en esta categoría..."
                                  class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-xs text-white focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>

                    <div class="flex items-center space-x-2 pt-1">
                        <label class="flex items-center space-x-2 cursor-pointer text-slate-300">
                            <input type="checkbox" wire:model="activo" class="rounded bg-slate-950 border-slate-800 text-indigo-600 focus:ring-indigo-500">
                            <span>Categoría Activa para Ventas e Inventario</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-slate-800 flex justify-end space-x-3">
                        <button type="button" wire:click="$set('mostrarModal', false)"
                                class="px-4 py-2 bg-slate-800 text-slate-300 hover:text-white rounded-xl font-semibold">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-600/30">
                            {{ $categoriaIdEdicion ? 'Actualizar Categoría' : 'Guardar Categoría' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
