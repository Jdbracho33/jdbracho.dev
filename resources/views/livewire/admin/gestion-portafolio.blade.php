<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="inline-flex p-1 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 w-fit">
            <button type="button" wire:click="cambiarPestana('proyectos')"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $pestana === 'proyectos' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                Proyectos ({{ $proyectos->total() }})
            </button>
            <button type="button" wire:click="cambiarPestana('servicios')"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $pestana === 'servicios' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                Servicios de Agencia ({{ $servicios->total() }})
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input type="search" wire:model.live.debounce.300ms="busqueda" aria-label="Buscar en portafolio o servicios" placeholder="Buscar..."
                   class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
            @if($puedeGestionar)
                @if($pestana === 'proyectos')
                    <button type="button" wire:click="abrirModalCrearProyecto" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer">
                        + Nuevo proyecto
                    </button>
                @else
                    <button type="button" wire:click="abrirModalCrearServicio" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer">
                        + Nuevo servicio
                    </button>
                @endif
            @endif
        </div>
    </div>

    @if($pestana === 'proyectos')
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] uppercase text-slate-500 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <x-th-ordenable columna="titulo" pagina="pag_proyectos" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Proyecto</x-th-ordenable>
                            <x-th-ordenable columna="categoria" pagina="pag_proyectos" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Categoría / Cliente</x-th-ordenable>
                            <th class="px-4 py-3">Tecnologías</th>
                            <x-th-ordenable columna="estado_id" pagina="pag_proyectos" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Estado</x-th-ordenable>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($proyectos as $item)
                            <tr wire:key="proy-admin-{{ $item->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <p class="font-bold text-slate-900 dark:text-white">{{ $item->titulo }}</p>
                                        @if($item->destacado) <x-ui.badge color="amber">Destacado</x-ui.badge> @endif
                                    </div>
                                    <p class="text-[11px] font-mono text-slate-500">/portafolio/{{ $item->slug }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-800 dark:text-slate-200">{{ $item->categoria }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $item->cliente ?: 'Proyecto propio' }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach(array_slice($item->tecnologias_json ?? [], 0, 3) as $techIdx => $tech)
                                            <span wire:key="proy-{{ $item->id }}-tech-{{ $techIdx }}"><x-ui.badge color="slate">{{ $tech }}</x-ui.badge></span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :color="$item->estado_id->color()">{{ $item->estado_id->etiqueta() }}</x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                    <a href="{{ route('portafolio.mostrar', ['slug' => $item->slug]) }}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Ver ↗</a>
                                    @if($puedeGestionar)
                                        <button type="button" wire:click="abrirModalEditarProyecto({{ $item->id }})" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-bold cursor-pointer">Editar</button>
                                        <button type="button" wire:click="eliminarProyecto({{ $item->id }})" wire:confirm="¿Eliminar este proyecto?" class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-semibold cursor-pointer">Eliminar</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">No hay proyectos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($proyectos->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">{{ $proyectos->links() }}</div>
            @endif
        </div>
    @else
        <div class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse($servicios as $serv)
                    <div wire:key="serv-admin-{{ $serv->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $serv->nombre }}</h3>
                                <x-ui.badge :color="$serv->activo ? 'emerald' : 'rose'">{{ $serv->activo ? 'Activo' : 'Inactivo' }}</x-ui.badge>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-400">{{ $serv->descripcion_corta }}</p>
                            @if($serv->precio_desde_usd !== null)
                                <p class="text-sm font-black text-indigo-600 dark:text-indigo-400">
                                    Desde ${{ number_format((float) $serv->precio_desde_usd, 2) }}
                                    @if($serv->periodo_facturacion) <span class="text-xs font-medium text-slate-500">/ {{ $serv->periodo_facturacion }}</span> @endif
                                </p>
                            @endif
                        </div>
                        @if($puedeGestionar)
                            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800 text-xs">
                                <button type="button" wire:click="abrirModalEditarServicio({{ $serv->id }})" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-bold cursor-pointer">Editar</button>
                                <button type="button" wire:click="eliminarServicio({{ $serv->id }})" wire:confirm="¿Eliminar este servicio?" class="px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-semibold cursor-pointer">Eliminar</button>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="col-span-full rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                        No hay servicios registrados.
                    </div>
                @endforelse
            </div>
            @if($servicios->hasPages())
                <div class="pt-1">{{ $servicios->links() }}</div>
            @endif
        </div>
    @endif

    {{-- Modal Proyecto --}}
    @if($mostrarModalProyecto)
        <div role="dialog" aria-modal="true" aria-label="{{ $proyectoIdEdicion ? 'Editar proyecto' : 'Nuevo proyecto de portafolio' }}"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalProyecto', false)"
             @keydown.escape.window="if (!$wire.mostrarPickerMedia) $wire.set('mostrarModalProyecto', false)">
            <div class="w-full {{ count($etapasMultimedia) > 0 ? 'max-w-3xl' : 'max-w-2xl' }} rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto transition-all">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $proyectoIdEdicion ? 'Editar proyecto' : 'Nuevo proyecto de portafolio' }}</h3>
                    <button type="button" wire:click="$set('mostrarModalProyecto', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>
                <form wire:submit="guardarProyecto" class="space-y-3 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Título</label>
                            <input type="text" wire:model.live="proyecto_titulo" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('proyecto_titulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Slug</label>
                            <input type="text" wire:model="proyecto_slug" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono">
                            @error('proyecto_slug') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Categoría</label>
                            <input type="text" wire:model="proyecto_categoria" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('proyecto_categoria') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Cliente (opcional)</label>
                            <input type="text" wire:model="proyecto_cliente" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('proyecto_cliente') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Resumen</label>
                            <textarea rows="2" wire:model="proyecto_resumen" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white"></textarea>
                            @error('proyecto_resumen') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Descripción detallada (Markdown)</label>
                            <textarea rows="4" wire:model="proyecto_descripcion_markdown" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono"></textarea>
                            @error('proyecto_descripcion_markdown') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <div class="flex items-center justify-between">
                                <label class="block font-bold text-slate-700 dark:text-slate-300">Imagen de portada (URL o ruta /storage/...)</label>
                                <button type="button" wire:click="abrirPickerMedia" class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">
                                    Elegir de Biblioteca Media
                                </button>
                            </div>
                            <input type="text" wire:model="proyecto_imagen_portada" placeholder="https://... o /storage/media/..." class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('proyecto_imagen_portada') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Tecnologías (separadas por coma)</label>
                            <input type="text" wire:model="proyecto_tecnologias_texto" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">URL Demo</label>
                            <input type="url" wire:model="proyecto_url_demo" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('proyecto_url_demo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">URL Repositorio</label>
                            <input type="url" wire:model="proyecto_url_repositorio" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('proyecto_url_repositorio') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Estado</label>
                            <select wire:model="proyecto_estado_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                @foreach($estados as $id => $etiqueta)
                                    <option value="{{ $id }}">{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                            @error('proyecto_estado_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex flex-wrap items-end pb-2 gap-4 text-slate-700 dark:text-slate-300">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model="proyecto_destacado" class="rounded text-indigo-600">
                                <span>Destacado en portada</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model="proyecto_comentarios_habilitados" class="rounded text-emerald-600">
                                <span>Permitir comentarios</span>
                            </label>
                        </div>
                    </div>

                    <x-admin.constructor-multimedia
                        :etapas="$etapasMultimedia"
                        :archivos-imagen="$archivosEtapaImagen"
                        :archivos-video="$archivosEtapaVideo"
                        titulo="Temario Multimedia del Proyecto (Foto, Video, Texto, Enlace)"
                        descripcion="Combina capturas, videos demostrativos, explicaciones técnicas y enlaces por etapas." />

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('mostrarModalProyecto', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarProyecto,archivosEtapaImagen,archivosEtapaVideo" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarProyecto,archivosEtapaImagen,archivosEtapaVideo">Guardar proyecto</span>
                            <span wire:loading wire:target="guardarProyecto,archivosEtapaImagen,archivosEtapaVideo">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Servicio --}}
    @if($mostrarModalServicio)
        <div role="dialog" aria-modal="true" aria-label="{{ $servicioIdEdicion ? 'Editar servicio' : 'Nuevo servicio de agencia' }}"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalServicio', false)"
             @keydown.escape.window="$wire.set('mostrarModalServicio', false)">
            <div class="w-full {{ count($etapasMultimedia) > 0 ? 'max-w-3xl' : 'max-w-xl' }} rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto transition-all">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $servicioIdEdicion ? 'Editar servicio' : 'Nuevo servicio de agencia' }}</h3>
                    <button type="button" wire:click="$set('mostrarModalServicio', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>
                <form wire:submit="guardarServicio" class="space-y-3 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Nombre del servicio</label>
                            <input type="text" wire:model.live="servicio_nombre" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('servicio_nombre') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Slug</label>
                            <input type="text" wire:model="servicio_slug" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono">
                            @error('servicio_slug') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Descripción corta</label>
                            <textarea rows="2" wire:model="servicio_descripcion_corta" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white"></textarea>
                            @error('servicio_descripcion_corta') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Precio desde (USD)</label>
                            <input type="number" step="0.01" wire:model="servicio_precio_desde_usd" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('servicio_precio_desde_usd') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Período</label>
                            <input type="text" wire:model="servicio_periodo_facturacion" placeholder="proyecto / mes / hora" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('servicio_periodo_facturacion') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Características (una por línea)</label>
                            <textarea rows="3" wire:model="servicio_caracteristicas_texto" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white"></textarea>
                        </div>
                    </div>
                    <div class="flex gap-4 text-slate-700 dark:text-slate-300">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="servicio_destacado" class="rounded text-indigo-600">
                            <span>Destacado</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="servicio_activo" class="rounded text-indigo-600">
                            <span>Activo</span>
                        </label>
                    </div>

                    <x-admin.constructor-multimedia
                        :etapas="$etapasMultimedia"
                        :archivos-imagen="$archivosEtapaImagen"
                        :archivos-video="$archivosEtapaVideo"
                        titulo="Contenido Multimedia del Servicio (Foto, Video, Texto, Enlace)"
                        descripcion="Agrega fotos, videos explicativos o pasos detallados para presentar mejor este servicio." />

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('mostrarModalServicio', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarServicio,archivosEtapaImagen,archivosEtapaVideo" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarServicio,archivosEtapaImagen,archivosEtapaVideo">Guardar servicio</span>
                            <span wire:loading wire:target="guardarServicio,archivosEtapaImagen,archivosEtapaVideo">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Selector Visual de Biblioteca Media --}}
    @if($mostrarPickerMedia)
        <div role="dialog" aria-modal="true" aria-label="Seleccionar imagen de portada"
             class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs"
             @click.self="$wire.set('mostrarPickerMedia', false)"
             @keydown.escape.window="$wire.set('mostrarPickerMedia', false)">
            <div class="w-full max-w-3xl rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[85vh] flex flex-col">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Biblioteca Media · Portada de Proyecto</h3>
                    <button type="button" wire:click="$set('mostrarPickerMedia', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar selector">&times;</button>
                </div>
                <input type="search" wire:model.live.debounce.250ms="busquedaMedia" aria-label="Buscar imagen en Biblioteca Media" placeholder="Buscar imagen..."
                       class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 overflow-y-auto pr-1">
                    @forelse($archivosMediaPicker as $mediaItem)
                        <button type="button"
                                wire:key="portafolio-media-{{ $mediaItem->id }}"
                                wire:click="seleccionarMedia({{ $mediaItem->id }})"
                                class="group rounded-2xl border border-slate-200 dark:border-slate-800 hover:border-indigo-500 overflow-hidden bg-slate-50 dark:bg-slate-950 text-left transition cursor-pointer">
                            <div class="h-24 bg-slate-200/70 dark:bg-slate-900 overflow-hidden">
                                <img src="{{ $mediaItem->url() }}" alt="{{ $mediaItem->alt_texto ?: $mediaItem->nombre_original }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition">
                            </div>
                            <p class="p-2 text-[11px] font-bold text-slate-800 dark:text-slate-200 truncate">{{ $mediaItem->nombre_original }}</p>
                        </button>
                    @empty
                        <p class="col-span-full py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                            No hay imágenes en la Biblioteca Media. Súbelas desde Explorador CMS → Biblioteca Media.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
