<div class="space-y-6">
    {{-- Cabecera + Acciones Rápidas --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                <button type="button" wire:click="seleccionarCarpeta(null)" class="font-bold hover:text-indigo-600 dark:hover:text-indigo-400 cursor-pointer">
                    Raíz CMS
                </button>
                @foreach($migas as $miga)
                    <span wire:key="miga-sep-{{ $miga->id }}">/</span>
                    <button type="button" wire:key="miga-{{ $miga->id }}" wire:click="seleccionarCarpeta({{ $miga->id }})" class="font-semibold hover:text-indigo-600 dark:hover:text-indigo-400 cursor-pointer">
                        {{ $miga->nombre }}
                    </button>
                @endforeach
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Ruta activa: <code class="px-1.5 py-0.5 rounded bg-slate-200/70 dark:bg-slate-800 text-indigo-700 dark:text-indigo-300">/{{ $carpetaActual?->ruta_completa ?? '' }}</code>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($carpetaActual)
                <a href="{{ url('/'.$carpetaActual->ruta_completa) }}" target="_blank" rel="noopener noreferrer"
                   class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 text-xs font-bold hover:border-indigo-400 transition">
                    Ver índice público ↗
                </a>
            @endif
            @if($puedeGestionar)
                <button type="button" wire:click="abrirModalCrearCarpeta"
                        class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white text-xs font-bold transition cursor-pointer">
                    + Nueva carpeta
                </button>
                <button type="button" wire:click="abrirModalCrearPagina"
                        class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    + Nueva página
                </button>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Árbol Lateral Recursivo de Carpetas --}}
        <aside class="lg:col-span-4 xl:col-span-3 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 space-y-3 h-fit">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Árbol de Carpetas</h2>
                <span class="text-[11px] font-semibold text-slate-400">{{ $arbolPlano->count() }}</span>
            </div>

            <div class="space-y-1 max-h-[520px] overflow-y-auto pr-1">
                <button type="button"
                        wire:click="seleccionarCarpeta(null)"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $carpetaActualId === null ? 'bg-indigo-600 text-white' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span>Raíz del Sitio</span>
                    <span class="text-[10px] opacity-80">/</span>
                </button>

                @foreach($arbolPlano as $nodo)
                    @php
                        $carpeta = $nodo['carpeta'];
                        $nivel = min($nodo['nivel'], 6);
                        $seleccionada = $carpetaActualId === $carpeta->id;
                    @endphp
                    <div wire:key="arbol-carpeta-{{ $carpeta->id }}" style="padding-left: {{ $nivel * 12 }}px">
                        <button type="button"
                                wire:click="seleccionarCarpeta({{ $carpeta->id }})"
                                class="w-full flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl text-xs font-semibold transition cursor-pointer {{ $seleccionada ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            <span class="truncate flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $carpeta->activa ? 'bg-emerald-400' : 'bg-slate-400' }}"></span>
                                <span class="truncate">{{ $carpeta->nombre }}</span>
                            </span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded {{ $seleccionada ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                {{ $carpeta->paginas_count }}
                            </span>
                        </button>
                    </div>
                @endforeach
            </div>
        </aside>

        {{-- Espacio Principal del Explorador --}}
        <div class="lg:col-span-8 xl:col-span-9 space-y-5">
            {{-- Pestañas + Buscador --}}
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-950 w-fit">
                    <button type="button" wire:click="cambiarPestana('contenido')"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $pestana === 'contenido' ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-300 shadow-xs' : 'text-slate-600 dark:text-slate-400' }}">
                        Carpetas y Páginas
                    </button>
                    <button type="button" wire:click="cambiarPestana('media')"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $pestana === 'media' ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-300 shadow-xs' : 'text-slate-600 dark:text-slate-400' }}">
                        Biblioteca Media ({{ $archivosMedia->count() }})
                    </button>
                </div>

                <input type="search"
                       wire:model.live.debounce.300ms="busqueda"
                       aria-label="Filtrar carpetas, páginas o archivos"
                       placeholder="Filtrar carpetas, páginas o archivos..."
                       class="sm:w-72 px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            @if($pestana === 'contenido')
                {{-- Subcarpetas --}}
                <div class="space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Subcarpetas ({{ $subcarpetas->count() }})
                    </h3>
                    @if($subcarpetas->isEmpty())
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-6 text-center text-xs text-slate-500">
                            No hay subcarpetas en esta ubicación.
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                            @foreach($subcarpetas as $item)
                                <div wire:key="subcarpeta-{{ $item->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 flex flex-col justify-between gap-3 hover:border-indigo-400/60 transition">
                                    <div class="space-y-2">
                                        <div class="flex items-start justify-between gap-2">
                                            <button type="button" wire:click="seleccionarCarpeta({{ $item->id }})" class="text-left group cursor-pointer min-w-0">
                                                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 truncate">
                                                    {{ $item->nombre }}
                                                </h4>
                                                <p class="text-[11px] font-mono text-slate-500 truncate">/{{ $item->ruta_completa }}</p>
                                            </button>
                                            <x-ui.badge :color="$item->visibilidad_id->color()">{{ $item->visibilidad_id->etiqueta() }}</x-ui.badge>
                                        </div>

                                        <div class="flex flex-wrap gap-1.5 text-[10px]">
                                            <x-ui.badge color="slate">{{ $item->subcarpetas_count }} subcarpetas</x-ui.badge>
                                            <x-ui.badge color="slate">{{ $item->paginas_count }} páginas</x-ui.badge>
                                            @if($item->mostrar_en_menu) <x-ui.badge color="indigo">En menú</x-ui.badge> @endif
                                            @if(! $item->activa) <x-ui.badge color="rose">Inactiva</x-ui.badge> @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                                        <a href="{{ url('/'.$item->ruta_completa) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Abrir ↗</a>
                                        @if($puedeGestionar)
                                            <div class="flex items-center gap-2">
                                                <button type="button" wire:click="abrirModalEditarCarpeta({{ $item->id }})" class="font-semibold text-slate-600 dark:text-slate-300 hover:text-indigo-600 cursor-pointer">Editar</button>
                                                <button type="button" wire:click="eliminarCarpeta({{ $item->id }})" wire:confirm="¿Eliminar la carpeta '{{ $item->nombre }}'?" class="font-semibold text-rose-600 hover:underline cursor-pointer">Eliminar</button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Páginas --}}
                <div class="space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Páginas ({{ $paginas->count() }})
                    </h3>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] uppercase text-slate-500 border-b border-slate-200 dark:border-slate-800">
                                    <tr>
                                        <x-th-ordenable columna="titulo" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Página / Ruta</x-th-ordenable>
                                        <x-th-ordenable columna="estado_id" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Estado</x-th-ordenable>
                                        <th class="px-4 py-3">Visibilidad</th>
                                        <th class="px-4 py-3 text-center">Bloques</th>
                                        <x-th-ordenable columna="vistas" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" align="center" class="px-4 py-3">Vistas</x-th-ordenable>
                                        <th class="px-4 py-3 text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse($paginas as $pagina)
                                        <tr wire:key="pagina-{{ $pagina->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                            <td class="px-4 py-3">
                                                <p class="font-bold text-slate-900 dark:text-white">{{ $pagina->titulo }}</p>
                                                <p class="text-[11px] font-mono text-slate-500">/{{ $pagina->ruta_completa }} · {{ $pagina->plantilla }}</p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <x-ui.badge :color="$pagina->estado_id->color()">{{ $pagina->estado_id->etiqueta() }}</x-ui.badge>
                                            </td>
                                            <td class="px-4 py-3">
                                                <x-ui.badge :color="$pagina->visibilidad_id->color()">{{ $pagina->visibilidad_id->etiqueta() }}</x-ui.badge>
                                            </td>
                                            <td class="px-4 py-3 text-center font-bold">{{ $pagina->bloques_count }}</td>
                                            <td class="px-4 py-3 text-center text-slate-500">{{ number_format($pagina->vistas) }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                                <a href="{{ url('/'.$pagina->ruta_completa) }}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 font-semibold">Ver ↗</a>
                                                @if($puedeGestionar)
                                                    <a href="{{ route('admin.paginas.editar', ['pagina' => $pagina->id]) }}" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white hover:bg-indigo-500 font-bold">Bloques</a>
                                                    <button type="button" wire:click="abrirModalMoverPagina({{ $pagina->id }})" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-semibold cursor-pointer">Mover</button>
                                                    <button type="button" wire:click="duplicarPagina({{ $pagina->id }})" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-semibold cursor-pointer">Duplicar</button>
                                                    <button type="button" wire:click="eliminarPagina({{ $pagina->id }})" wire:confirm="¿Eliminar la página '{{ $pagina->titulo }}' y todos sus bloques?" class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-semibold cursor-pointer">Eliminar</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">No hay páginas en esta carpeta.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @else
                {{-- Biblioteca Media --}}
                <div class="space-y-5">
                    @if($puedeGestionar)
                        <form wire:submit="subirMedia" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <div class="md:col-span-5 space-y-1">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Archivo (JPG, PNG, WEBP, GIF, PDF, ZIP, TXT, MD — máx. 10 MB)</label>
                                <input type="file" wire:model="archivoSubida" class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-500/20 file:text-indigo-700 dark:file:text-indigo-300">
                                @error('archivoSubida') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-5 space-y-1">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Texto alternativo / descripción</label>
                                <input type="text" wire:model="media_alt_texto" placeholder="Ej. Portada de guía Laravel"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                @error('media_alt_texto') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" wire:loading.attr="disabled" wire:target="subirMedia,archivoSubida"
                                        class="w-full px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                                    <span wire:loading.remove wire:target="subirMedia,archivoSubida">Subir</span>
                                    <span wire:loading wire:target="subirMedia,archivoSubida">Subiendo...</span>
                                </button>
                            </div>
                        </form>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                        @forelse($archivosMedia as $archivo)
                            <div wire:key="media-{{ $archivo->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col justify-between">
                                <div class="h-36 bg-slate-100 dark:bg-slate-950 flex items-center justify-center overflow-hidden">
                                    @if($archivo->esImagen())
                                        <img src="{{ $archivo->url() }}" alt="{{ $archivo->alt_texto ?: $archivo->nombre_original }}" loading="lazy" class="w-full h-full object-cover">
                                    @else
                                        <div class="text-center p-4">
                                            <span class="text-xs font-black uppercase px-2.5 py-1 rounded-lg bg-indigo-500/15 text-indigo-600 dark:text-indigo-300">
                                                {{ strtoupper(pathinfo($archivo->nombre_original, PATHINFO_EXTENSION) ?: 'FILE') }}
                                            </span>
                                            <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">{{ $archivo->tamanoFormateado() }}</p>
                                        </div>
                                    @endif
                                </div>
                                <div class="p-3.5 space-y-2">
                                    <p class="text-xs font-bold text-slate-900 dark:text-white truncate" title="{{ $archivo->nombre_original }}">{{ $archivo->nombre_original }}</p>
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-slate-500 dark:text-slate-400">{{ $archivo->tamanoFormateado() }}</span>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ $archivo->url() }}" target="_blank" rel="noopener noreferrer" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">URL ↗</a>
                                            @if($puedeGestionar)
                                                <button type="button" wire:click="eliminarMedia({{ $archivo->id }})" wire:confirm="¿Eliminar el archivo '{{ $archivo->nombre_original }}' de forma permanente?" class="font-semibold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">Eliminar</button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                                Aún no hay archivos en la biblioteca media para esta carpeta.
                            </div>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Crear / Editar Carpeta --}}
    @if($mostrarModalCarpeta)
        <div role="dialog" aria-modal="true" aria-label="{{ $carpetaIdEdicion ? 'Editar carpeta' : 'Nueva carpeta' }}"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalCarpeta', false)"
             @keydown.escape.window="$wire.set('mostrarModalCarpeta', false)">
            <div class="w-full max-w-lg rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $carpetaIdEdicion ? 'Editar carpeta' : 'Nueva carpeta' }}</h3>
                    <button type="button" wire:click="$set('mostrarModalCarpeta', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>

                <form wire:submit="guardarCarpeta" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nombre</label>
                            <input type="text" wire:model.live="carpeta_nombre" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                            @error('carpeta_nombre') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label for="carpeta_slug_input" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Slug (URL)</label>
                            <input id="carpeta_slug_input" type="text" wire:model="carpeta_slug" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-mono">
                            @error('carpeta_slug') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label for="carpeta_padre_select" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Carpeta padre</label>
                            <select id="carpeta_padre_select" wire:model="carpeta_padre_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                <option value="">— Raíz del sitio —</option>
                                @foreach(($carpetasPadreOpciones ?? $arbolPlano) as $nodo)
                                    @if($nodo['carpeta']->id !== $carpetaIdEdicion)
                                        <option wire:key="opt-padre-{{ $nodo['carpeta']->id }}" value="{{ $nodo['carpeta']->id }}">{{ str_repeat('— ', $nodo['nivel']) }}{{ $nodo['carpeta']->nombre }} (/{{ $nodo['carpeta']->ruta_completa }})</option>
                                    @endif
                                @endforeach
                            </select>
                            @error('carpeta_padre_id') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label for="carpeta_visibilidad_select" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Visibilidad</label>
                            <select id="carpeta_visibilidad_select" wire:model="carpeta_visibilidad_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                @foreach($visibilidades as $id => $etiqueta)
                                    <option value="{{ $id }}">{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                            @error('carpeta_visibilidad_id') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Color y Orden</label>
                            <div class="flex gap-2">
                                <select wire:model="carpeta_color" class="flex-1 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                    @foreach(['indigo','emerald','sky','amber','violet','rose','slate'] as $col)
                                        <option value="{{ $col }}">{{ ucfirst($col) }}</option>
                                    @endforeach
                                </select>
                                <input type="number" wire:model="carpeta_orden" min="0" class="w-20 px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                            </div>
                            @error('carpeta_orden') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Descripción</label>
                            <textarea rows="2" wire:model="carpeta_descripcion" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white"></textarea>
                            @error('carpeta_descripcion') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-4 text-xs text-slate-700 dark:text-slate-300">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="carpeta_mostrar_en_menu" class="rounded text-indigo-600">
                            <span>Mostrar en menú</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="carpeta_mostrar_en_portada" class="rounded text-indigo-600">
                            <span>Mostrar en portada</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="carpeta_activa" class="rounded text-indigo-600">
                            <span>Activa</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('mostrarModalCarpeta', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarCarpeta" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarCarpeta">Guardar carpeta</span>
                            <span wire:loading wire:target="guardarCarpeta">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Crear Página --}}
    @if($mostrarModalPagina)
        <div role="dialog" aria-modal="true" aria-label="Crear nueva página"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalPagina', false)"
             @keydown.escape.window="$wire.set('mostrarModalPagina', false)">
            <div class="w-full max-w-lg rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Crear nueva página</h3>
                    <button type="button" wire:click="$set('mostrarModalPagina', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>

                <form wire:submit="crearPagina" class="space-y-3.5">
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Título</label>
                        <input type="text" wire:model.live="pagina_titulo" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                        @error('pagina_titulo') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="pagina_slug_input" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Slug (URL)</label>
                            <input id="pagina_slug_input" type="text" wire:model="pagina_slug" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-mono">
                            @error('pagina_slug') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label for="pagina_carpeta_select" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Carpeta</label>
                            <select id="pagina_carpeta_select" wire:model="pagina_carpeta_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                <option value="">— Raíz del sitio —</option>
                                @foreach($arbolPlano as $nodo)
                                    <option wire:key="opt-pag-carp-{{ $nodo['carpeta']->id }}" value="{{ $nodo['carpeta']->id }}">{{ str_repeat('— ', $nodo['nivel']) }}{{ $nodo['carpeta']->nombre }}</option>
                                @endforeach
                            </select>
                            @error('pagina_carpeta_id') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label for="pagina_plantilla_select" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Plantilla</label>
                            <select id="pagina_plantilla_select" wire:model="pagina_plantilla" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                @foreach($plantillas as $clave => $etiqueta)
                                    <option value="{{ $clave }}">{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                            @error('pagina_plantilla') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Estado / Visibilidad</label>
                            <div class="flex gap-2">
                                <select wire:model="pagina_estado_id" class="w-1/2 px-2 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                    @foreach($estados as $id => $etiqueta)
                                        <option value="{{ $id }}">{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                                <select wire:model="pagina_visibilidad_id" class="w-1/2 px-2 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                    @foreach($visibilidades as $id => $etiqueta)
                                        <option value="{{ $id }}">{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('pagina_estado_id') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            @error('pagina_visibilidad_id') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('mostrarModalPagina', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="crearPagina" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="crearPagina">Crear y editar bloques</span>
                            <span wire:loading wire:target="crearPagina">Creando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Mover Página --}}
    @if($mostrarModalMoverPagina)
        <div role="dialog" aria-modal="true" aria-label="Mover página de carpeta"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalMoverPagina', false)"
             @keydown.escape.window="$wire.set('mostrarModalMoverPagina', false)">
            <div class="w-full max-w-md rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Mover página de carpeta</h3>
                    <button type="button" wire:click="$set('mostrarModalMoverPagina', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>
                <form wire:submit="confirmarMoverPagina" class="space-y-4">
                    <select aria-label="Carpeta de destino" wire:model="destinoCarpetaId" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                        <option value="">— Raíz del sitio —</option>
                        @foreach($arbolPlano as $nodo)
                            <option wire:key="opt-mover-{{ $nodo['carpeta']->id }}" value="{{ $nodo['carpeta']->id }}">{{ str_repeat('— ', $nodo['nivel']) }}{{ $nodo['carpeta']->nombre }} (/{{ $nodo['carpeta']->ruta_completa }})</option>
                        @endforeach
                    </select>
                    @error('destinoCarpetaId') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('mostrarModalMoverPagina', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="confirmarMoverPagina" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="confirmarMoverPagina">Confirmar movimiento</span>
                            <span wire:loading wire:target="confirmarMoverPagina">Moviendo...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
